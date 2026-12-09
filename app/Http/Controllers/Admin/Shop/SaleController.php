<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Sale;
use App\Commerce\Models\SaleLine;
use App\Commerce\Models\ShopLog;
use App\Commerce\Payments;
use App\Commerce\Registers;
use App\Commerce\SaleException;
use App\Commerce\Sales;
use App\Commerce\Serials;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Ventes : tickets (venus de la caisse), factures, devis et avoirs. Un brouillon se modifie ;
 * validé, un document ne change plus : on l'annule par un avoir. Règlements partiels, devis
 * transformé en facture, impressions (A4, ticket 80 mm, bon de livraison).
 */
class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $type = in_array($request->query('type'), Sale::TYPES, true) ? $request->query('type') : null;
        $unpaid = $request->query('filtre') === 'impayes';
        $term = trim((string) $request->query('q'));
        $location = Commerce::locationOf($user);
        $base = Sale::query()->when($location, fn ($q, $id) => $q->where('location_id', $id));

        return view('admin.shop.sales.index', [
            'sales' => (clone $base)->with(['customer', 'location'])
                ->when($type, fn ($q, $t) => $q->where('type', $t))
                ->when($unpaid, fn ($q) => $this->unpaid($q))
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$term}%")->orWhere('offline_ref', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->search($term))))
                ->orderByRaw('issued_at IS NULL desc')->latest('issued_at')->latest('id')->paginate(30)->withQueryString(),
            'type' => $type,
            'unpaid' => $unpaid,
            'counts' => (clone $base)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
            'unpaidTotal' => (float) $this->unpaid(clone $base)->selectRaw('COALESCE(SUM(total - paid_total - credited_total), 0) as v')->value('v'),
        ]);
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === Sale::QUOTE ? Sale::QUOTE : Sale::INVOICE;
        $sale = new Sale(['type' => $type, 'customer_id' => $request->integer('client') ?: null,
            'location_id' => Commerce::locationOf($request->user()) ?? Location::query()->active()->value('id')]);

        return view('admin.shop.sales.form', $this->formData($sale));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        try {
            $sale = Sales::saveDraft(new Sale, $data, $request->user());
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }

        return $this->afterSave($request, $sale);
    }

    public function show(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        $sale->load(['customer', 'location', 'user', 'parent', 'children', 'session.register', 'lines.product.unit', 'payments.user']);

        return view('admin.shop.sales.show', [
            'sale' => $sale,
            'logs' => ShopLog::query()->with('user')->where('subject_type', 'Sale')->where('subject_id', $sale->id)->latest('id')->get(),
            'refundable' => $sale->isSale() ? Sales::refundable($sale) : 0.0,
            'session' => Registers::current($request->user()),
            'balance' => $sale->customer?->balance(),
        ]);
    }

    public function edit(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        abort_unless($sale->isDraft(), 422, __('Ce document est validé : il ne peut plus être modifié.'));
        $sale->load('lines.product.unit', 'lines.product.packagings');

        return view('admin.shop.sales.form', $this->formData($sale));
    }

    public function update(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        $data = $this->validated($request) + ['type' => $sale->type];
        try {
            $sale = Sales::saveDraft($sale, $data, $request->user());
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }

        return $this->afterSave($request, $sale);
    }

    public function validateSale(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        try {
            Sales::validate($sale, $request->user(), $request->boolean('force_credit'));
        } catch (SaleException|StockException $e) {
            return back()->withErrors(['validate' => $e->getMessage()]);
        }
        $this->applyAdvances($sale->refresh());

        return redirect()->route('admin.shop.sales.show', $sale)->with('status', __(':type :number validé(e).', ['type' => Sale::typeLabels()[$sale->type], 'number' => $sale->number]));
    }

    public function pay(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
            'currency' => ['nullable', 'string', 'size:3'],
        ] + \App\Commerce\Models\Account::choiceRules($request->user()));
        $session = $data['method'] === Payment::CASH ? Registers::current($request->user()) : null;
        try {
            [$amount, $extra, $session] = Payments::inCurrency((float) $data['amount'], $data['currency'] ?? null, $data['method'], $session);
            Payments::forSale($sale, $amount, $data['method'], $request->user(), $session, $data['reference'] ?? null, null,
                isset($data['paid_at']) && ! now()->isSameDay($data['paid_at']) ? $data['paid_at'] : null, $extra, \App\Commerce\Models\Account::find($data['account_id'] ?? null));
        } catch (SaleException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Règlement enregistré.'));
    }

    /** Envoie le document au client par e-mail (lien signé, 60 jours) ; l'adresse peut être corrigée. */
    public function send(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        abort_unless($sale->number && in_array($sale->status, [Sale::VALIDATED, Sale::CONVERTED], true), 422);
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'message' => ['nullable', 'string', 'max:1000']]);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('shop.document', now()->addDays(60), ['sale' => $sale->id]);
        try {
            \Illuminate\Support\Facades\Notification::route('mail', $data['email'])->notify(new \App\Notifications\ShopDocument($sale->load('customer'), $url, trim((string) ($data['message'] ?? '')) ?: null));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Boutique : document non envoyé', ['sale' => $sale->number, 'error' => $e->getMessage()]);

            return back()->withErrors(['email' => __('Le document n’a pas pu être envoyé. Vérifiez les réglages d’envoi des e-mails.')]);
        }
        ShopLog::record('sale.sent', $sale, ['email' => $data['email']]);
        if ($sale->customer && ! $sale->customer->email) {
            $sale->customer->update(['email' => $data['email']]);
        }

        return back()->with('status', __(':number envoyé à :email.', ['number' => $sale->number, 'email' => $data['email']]));
    }

    public function convert(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        try {
            $invoice = Sales::convert($sale->load('lines'), $request->user());
        } catch (SaleException $e) {
            return back()->withErrors(['convert' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.sales.edit', $invoice)->with('status', __('Facture créée depuis le devis :number : vérifiez-la, puis validez-la.', ['number' => $sale->number]));
    }

    /** Annuler : un brouillon ou un devis simplement ; une vente validée par un avoir total (droit « avoirs »). */
    public function cancel(Request $request, Sale $sale)
    {
        $user = $request->user();
        $this->authorizeSale($user, $sale);
        if ($sale->isSale()) {
            abort_unless($user->can('shop.refunds'), 403);
        }
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);
        try {
            $credit = Sales::cancel($sale, $user, $data['note'] ?? null);
        } catch (SaleException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return $credit
            ? redirect()->route('admin.shop.sales.show', $credit)->with('status', __('Vente annulée par l’avoir :number ; la marchandise est remise en stock.', ['number' => $credit->number]))
            : back()->with('status', __('Document annulé.'));
    }

    public function creditForm(Request $request, Sale $sale)
    {
        $this->authorizeSale($request->user(), $sale);
        abort_unless($sale->isSale(), 422, __('Un avoir ne se fait que sur un ticket ou une facture validés.'));
        $sale->load('lines.product.unit', 'customer');

        return view('admin.shop.sales.credit', ['sale' => $sale]);
    }

    /** Avoir partiel : quantités reprises, remise en stock au choix, remboursement du trop-payé au choix. */
    public function credit(Request $request, Sale $sale)
    {
        $user = $request->user();
        $this->authorizeSale($user, $sale);
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
            'restock' => ['nullable', 'boolean'],
            'refund' => ['nullable', 'boolean'],
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $method = $data['refund_method'] ?? Payment::CASH;
        try {
            $credit = Sales::creditNote($sale, array_map('floatval', array_filter($data['quantities'], fn ($v) => $v !== null && $v !== '')),
                $request->boolean('restock'), $user, $data['note'] ?? null,
                $request->boolean('refund') ? ['method' => $method, 'amount' => 9999999999] : null,
                $method === Payment::CASH ? Registers::current($user) : null);
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['quantities' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.sales.show', $credit)->with('status', __('Avoir :number émis.', ['number' => $credit->number]));
    }

    /** Rend au client le trop-perçu d'une vente (après un avoir ou une annulation). */
    public function refund(Request $request, Sale $sale)
    {
        $user = $request->user();
        $this->authorizeSale($user, $sale);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);
        try {
            Payments::refundSale($sale, (float) $data['amount'], $data['method'], $user, $data['method'] === Payment::CASH ? Registers::current($user) : null, $data['reference'] ?? null);
        } catch (SaleException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Remboursement enregistré.'));
    }

    /** Impression : A4 (facture, devis, avoir, ticket), ticket 80 mm, bon de livraison (sans prix). */
    public function print(Request $request, Sale $sale)
    {
        $user = $request->user();
        abort_unless($user->can('shop.sales') || $user->can('shop.pos'), 403);
        $this->authorizeSale($user, $sale);
        $format = in_array($request->query('format'), ['ticket', 'livraison'], true) ? $request->query('format') : 'a4';
        $sale->load(['customer', 'location', 'user', 'parent', 'lines.product.unit', 'payments' => fn ($q) => $q->whereNull('cancelled_at')]);

        return view($format === 'ticket' ? 'admin.shop.print.ticket' : 'admin.shop.print.document', [
            'sale' => $sale, 'delivery' => $format === 'livraison', 'shop' => Commerce::identity(),
            'loyalty' => \App\Commerce\Loyalty::summary($sale),
            'autoprint' => $request->boolean('auto'), 'change' => (float) $request->query('rendu', 0),
            // Monnaie rendue dans la seconde devise (double devise).
            'changeCurrency' => $request->query('devise') === Commerce::secondCurrency() ? Commerce::secondCurrency() : null,
        ]);
    }

    private function afterSave(Request $request, Sale $sale)
    {
        if ($request->input('then') === 'validate') {
            try {
                Sales::validate($sale, $request->user(), $request->boolean('force_credit'));
            } catch (SaleException|StockException $e) {
                return redirect()->route('admin.shop.sales.edit', $sale)->withErrors(['validate' => $e->getMessage()]);
            }
            $this->applyAdvances($sale->refresh());

            return redirect()->route('admin.shop.sales.show', $sale)->with('status', __(':type :number validé(e).', ['type' => Sale::typeLabels()[$sale->type], 'number' => $sale->number]));
        }

        return redirect()->route('admin.shop.sales.show', $sale)->with('status', __('Brouillon enregistré.'));
    }

    /** Une avance du client (règlement non imputé) règle tout de suite la vente validée. */
    private function applyAdvances(Sale $sale): void
    {
        if ($sale->isSale() && $sale->customer_id) {
            Payments::allocate($sale->customer);
            $sale->refresh();
        }
    }

    /** Ventes validées qui ne sont pas soldées. */
    private function unpaid($query)
    {
        return $query->where('status', Sale::VALIDATED)->whereIn('type', [Sale::TICKET, Sale::INVOICE])
            ->whereRaw('total - paid_total - credited_total > 0.004');
    }

    /** Un utilisateur rattaché à un magasin ne voit que les documents de ce magasin. */
    private function authorizeSale(User $user, Sale $sale): void
    {
        $location = Commerce::locationOf($user);
        abort_if($location && $sale->location_id !== $location, 403);
    }

    private function formData(Sale $sale): array
    {
        $customer = $sale->customer_id ? Customer::query()->find($sale->customer_id) : null;

        $old = old('lines');

        return [
            'sale' => $sale,
            'customer' => $customer ? ['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone, 'balance' => $customer->balance()] : null,
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'lines' => is_array($old) ? $this->oldLines($old) : ($sale->exists ? $sale->lines->map(fn (SaleLine $l) => [
                'product_id' => $l->product_id, 'name' => $l->product?->name ?? $l->label, 'label' => $l->product_id ? null : $l->label,
                'unit' => $l->product?->unit?->symbol, 'decimals' => $l->product?->unit?->decimals ?? 3,
                'packaging_id' => $l->packaging_id, 'quantity' => (float) $l->quantity, 'unit_price' => (float) $l->unit_price,
                'discount' => (float) $l->discount, 'tax_rate' => (float) $l->tax_rate, 'price' => (float) ($l->product?->sale_price ?? $l->unit_price),
                'packagings' => $l->product?->packagings->map(fn ($k) => ['id' => $k->id, 'name' => $k->name, 'quantity' => (float) $k->quantity, 'price' => $k->price()])->values() ?? [],
                'serials_tracked' => Serials::tracked($l->product), 'serials' => implode(PHP_EOL, (array) $l->serials),
            ])->values() : collect()),
        ];
    }

    /** Lignes saisies renvoyées après une erreur : reconstruites pour le formulaire. */
    private function oldLines(array $rows)
    {
        $products = \App\Commerce\Models\Product::query()->with(['unit', 'packagings'])->whereIn('id', collect($rows)->pluck('product_id')->filter())->get()->keyBy('id');

        return collect($rows)->map(function ($row) use ($products) {
            $p = $products[$row['product_id'] ?? 0] ?? null;

            return [
                'product_id' => $p?->id, 'name' => $p?->name, 'label' => $p ? null : ($row['label'] ?? ''), 'unit' => $p?->unit?->symbol,
                'packaging_id' => $row['packaging_id'] ?? null, 'quantity' => (float) ($row['quantity'] ?? 1), 'unit_price' => (float) ($row['unit_price'] ?? 0),
                'discount' => (float) ($row['discount'] ?? 0), 'tax_rate' => (float) ($p?->tax_rate ?? $row['tax_rate'] ?? 0), 'price' => (float) ($p?->sale_price ?? 0),
                'packagings' => $p?->packagings->map(fn ($k) => ['id' => $k->id, 'name' => $k->name, 'quantity' => (float) $k->quantity, 'price' => $k->price()])->values() ?? [],
                'serials_tracked' => Serials::tracked($p), 'serials' => (string) ($row['serials'] ?? ''),
            ];
        })->values();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in([Sale::INVOICE, Sale::QUOTE])],
            'customer_id' => ['nullable', 'integer', Rule::exists('shop_customers', 'id')],
            'location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'due_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lines' => ['required', 'array', 'min:1', 'max:300'],
            'lines.*.product_id' => ['nullable', 'integer', Rule::exists('shop_products', 'id')->whereNull('deleted_at')],
            'lines.*.label' => ['nullable', 'required_without:lines.*.product_id', 'string', 'max:190'],
            'lines.*.packaging_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lines.*.serials' => ['nullable', 'string', 'max:20000'], // un numéro par ligne
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], ['customer_id' => __('client'), 'lines' => __('lignes')]);
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $data['location_id'], 403);
        $data['note'] = trim((string) ($data['note'] ?? '')) ?: null;

        return $data;
    }
}
