<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Loyalty;
use App\Commerce\Models\Category;
use App\Commerce\Models\Location;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\Payment;
use App\Commerce\Models\PriceList;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\Sale;
use App\Commerce\Money;
use App\Commerce\Pricing;
use App\Commerce\Registers;
use App\Commerce\SaleException;
use App\Commerce\Sales;
use App\Commerce\Serials;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Caisse plein écran (resources/js/pos) : ouverture d'une caisse avec son fond, catalogue du
 * magasin, vente en une fois (JSON, idempotente grâce à l'identifiant créé par l'appareil).
 */
class PosController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $session = Registers::current($user);
        if (! $session) {
            return view('admin.shop.pos.open', ['registers' => $this->registers($user)]);
        }
        $session->load('register.location');

        return view('admin.shop.pos.app', ['boot' => [
            'csrf' => csrf_token(),
            'locale' => str_replace('_', '-', app()->getLocale()),
            'currency' => Commerce::currency(),
            'decimals' => Money::decimals(),
            'shop' => Commerce::identity(),
            'user' => ['id' => $user->id, 'name' => $user->name, 'manager' => $user->can('shop.manage')],
            'session' => [
                'id' => $session->id, 'register' => $session->register->name, 'location' => $session->register->location->name,
                'location_id' => $session->register->location_id, 'opened_at' => $session->opened_at->toIso8601String(), 'mine' => $session->user_id === $user->id,
            ],
            'settings' => [
                'prices_include_tax' => Commerce::pricesIncludeTax(), 'max_discount' => Commerce::maxDiscount(),
                'negative_stock' => Commerce::allowNegativeStock(),
            ],
            'pricing' => $this->pricing(),
            // Double devise : la seconde devise de la session (taux du jour figé à l'ouverture de l'écran).
            'second' => ($second = Commerce::secondCurrency()) && $session->foreign_currency === $second
                ? ['code' => $second, 'rate' => Commerce::exchangeRate(), 'decimals' => Money::decimals($second)] : null,
            'loyalty' => Loyalty::active() ? ['amount' => Loyalty::amount(), 'value' => Loyalty::value(), 'min' => Loyalty::minimum(), 'prefix' => Loyalty::PREFIX] : null,
            'methods' => Payment::methodLabels(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'urls' => [
                'products' => route('admin.shop.pos.products'),
                'sale' => route('admin.shop.pos.sale'),
                'customers' => route('admin.shop.customers.search'),
                'customer' => route('admin.shop.customers.quick'),
                'print' => route('admin.shop.sales.print', ['sale' => '__ID__']),
                'session' => route('admin.shop.registers.session', $session),
                'sales' => $user->can('shop.sales') ? route('admin.shop.sales.index') : null,
                'exit' => route('admin.shop.dashboard'),
            ],
        ]]);
    }

    public function open(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'register_id' => ['required', 'integer', Rule::in($this->registers($user)->pluck('id')->all())],
            'opening_cash' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'opening_foreign' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ], [], ['register_id' => __('caisse')]);
        try {
            Registers::open(Register::query()->findOrFail($data['register_id']), $user, (float) ($data['opening_cash'] ?? 0), (float) ($data['opening_foreign'] ?? 0));
        } catch (SaleException $e) {
            return back()->withErrors(['register_id' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.pos');
    }

    /** Tarifs actifs pour la caisse (pricing.js) ; null sans l'option. */
    private function pricing(): ?array
    {
        if (! Commerce::feature('price_lists')) {
            return null;
        }
        $lists = PriceList::query()->with('items')->where('is_active', true)->get();

        return [
            'default_id' => $lists->firstWhere('is_default', true)?->id,
            'lists' => (object) $lists->mapWithKeys(fn (PriceList $l) => [$l->id => Pricing::forClient($l)])->all(),
        ];
    }

    /** Catalogue du magasin de la session : prix, conditionnements, stock, image. */
    public function products(Request $request)
    {
        $session = Registers::current($request->user());
        abort_unless($session, 409, __('Aucune caisse ouverte.'));
        $location = $session->register->location_id;
        $products = Product::query()->active()->sellable()->with(['unit', 'packagings', 'media'])
            ->withSum(['stocks as on_hand' => fn ($q) => $q->where('location_id', $location)], 'quantity')
            ->search($request->query('q'))->orderBy('name')->limit($request->filled('q') ? 50 : 1000)->get();

        return response()->json($products->map(fn (Product $p) => [
            'id' => $p->id, 'parent_id' => $p->parent_id, 'name' => $p->name, 'sku' => $p->sku, 'barcode' => $p->barcode, 'category_id' => $p->category_id,
            'unit' => $p->unit?->symbol, 'decimals' => $p->unit?->decimals ?? 0, 'price' => (float) $p->sale_price,
            'tax_rate' => (float) $p->tax_rate, 'track_stock' => (bool) $p->track_stock, 'stock' => round((float) $p->on_hand, 3), 'serials' => Serials::tracked($p),
            'image' => $p->media?->url,
            'packagings' => $p->packagings->map(fn (Packaging $k) => ['id' => $k->id, 'name' => $k->name, 'quantity' => (float) $k->quantity, 'price' => $k->price(), 'barcode' => $k->barcode])->values(),
        ]));
    }

    /** Vente en caisse : lignes, client, remise, règlements → ticket ou facture validés. */
    public function sale(Request $request)
    {
        $user = $request->user();
        $session = Registers::current($user);
        if (! $session) {
            return response()->json(['message' => __('Aucune caisse ouverte : ouvrez une caisse pour vendre.')], 409);
        }
        $data = $request->validate([
            'uuid' => ['required', 'uuid'],
            'customer_id' => ['nullable', 'integer', Rule::exists('shop_customers', 'id')],
            'invoice' => ['nullable', 'boolean'],
            'force_credit' => ['nullable', 'boolean'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'points' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:300'],
            'lines.*.product_id' => ['nullable', 'integer'],
            'lines.*.label' => ['nullable', 'string', 'max:190'],
            'lines.*.packaging_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lines.*.serials' => ['nullable', 'array', 'max:1000'],
            'lines.*.serials.*' => ['nullable', 'string', 'max:100'],
            'payments' => ['nullable', 'array', 'max:10'],
            'payments.*.method' => ['required', Rule::in(Payment::METHODS)],
            'payments.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:80'],
            'payments.*.currency' => ['nullable', 'string', 'size:3'],
            'change_currency' => ['nullable', 'string', 'size:3'],
        ]);
        try {
            $result = Sales::pos($data, $user, $session);
        } catch (SaleException|StockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        $sale = $result['sale'];

        return response()->json([
            'id' => $sale->id, 'number' => $sale->number, 'type' => $sale->type, 'total' => (float) $sale->total, 'currency' => Commerce::currency(),
            'paid' => (float) $sale->paid_total, 'due' => $sale->due(), 'change' => $result['change'], 'created' => $result['created'],
            'loyalty' => ($summary = Loyalty::summary($sale)) ? $summary + ['name' => $sale->customer?->name] : null,
            'change_out' => $result['change_out'] ?? $result['change'], 'change_currency' => $result['change_currency'] ?? Commerce::currency(),
            'print' => route('admin.shop.sales.print', array_filter(['sale' => $sale->id, 'format' => $sale->type === Sale::TICKET ? 'ticket' : null, 'auto' => 1,
                'rendu' => ($result['change_out'] ?? $result['change']) ?: null, 'devise' => ($result['change_currency'] ?? null) !== Commerce::currency() ? ($result['change_currency'] ?? null) : null])),
        ], $result['created'] ? 201 : 200);
    }

    /** Caisses que l'utilisateur peut ouvrir ; une caisse est créée pour un magasin qui n'en a pas. */
    private function registers($user)
    {
        $location = Commerce::locationOf($user);
        $locations = Location::query()->active()->where('type', Location::STORE)->when($location, fn ($q, $id) => $q->whereKey($id))->get();
        if ($locations->isEmpty() && $location) {
            $locations = Location::query()->active()->whereKey($location)->get();
        }
        foreach ($locations as $place) {
            if (! Register::query()->where('location_id', $place->id)->exists()) {
                Register::create(['location_id' => $place->id, 'name' => __('Caisse 1'), 'is_active' => true]);
            }
        }

        return Register::query()->where('is_active', true)->whereIn('location_id', $locations->pluck('id'))
            ->with(['location', 'openSession.user'])->orderBy('location_id')->orderBy('name')->get();
    }
}
