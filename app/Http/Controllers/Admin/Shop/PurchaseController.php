<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Account;
use App\Commerce\Models\Location;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\Supplier;
use App\Commerce\Money;
use App\Commerce\Payments;
use App\Commerce\SaleException;
use App\Commerce\Sequence;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Commerce\SupplierReturns;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Achats fournisseurs : brouillon → commandé → réception (partielle ou totale) dans un magasin.
 * Montants recalculés côté serveur ; une fois quelque chose reçu, les lignes ne changent plus.
 */
class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('statut'), Purchase::STATUSES, true) ? $request->query('statut') : null;

        return view('admin.shop.purchases.index', [
            'purchases' => Purchase::query()->with(['supplier', 'location'])
                ->when($status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->integer('fournisseur'), fn ($q, $id) => $q->where('supplier_id', $id))
                ->latest('id')->paginate(30)->withQueryString(),
            'status' => $status,
            'counts' => Purchase::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.shop.purchases.form', $this->formData(new Purchase([
            'supplier_id' => $request->integer('fournisseur') ?: null,
            'location_id' => Commerce::locationOf($request->user()) ?? Location::query()->active()->value('id'),
            'ordered_at' => now(),
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $purchase = DB::transaction(function () use ($data, $request) {
            $purchase = Purchase::create($data['purchase'] + ['number' => Sequence::next('purchase'), 'status' => Purchase::DRAFT, 'user_id' => $request->user()->id]);
            $this->saveLines($purchase, $data['lines']);

            return $purchase;
        });
        if ($request->input('then') === 'order') {
            $purchase->update(['status' => Purchase::ORDERED]);
        }

        return redirect()->route('admin.shop.purchases.show', $purchase)->with('status', __('Achat :number enregistré.', ['number' => $purchase->number]));
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'location', 'user', 'lines.product.unit', 'returns.lines', 'returns.user']);

        return view('admin.shop.purchases.show', [
            'purchase' => $purchase,
            'payments' => Payment::query()->where('purchase_id', $purchase->id)->with('user')->orderBy('id')->get(),
        ]);
    }

    public function edit(Purchase $purchase)
    {
        abort_unless($purchase->isEditable(), 422, __('Cet achat ne peut plus être modifié.'));
        $purchase->load('lines.product.packagings', 'lines.product.unit');

        return view('admin.shop.purchases.form', $this->formData($purchase));
    }

    public function update(Request $request, Purchase $purchase)
    {
        abort_unless($purchase->isEditable(), 422, __('Cet achat ne peut plus être modifié.'));
        $data = $this->validated($request);
        DB::transaction(function () use ($purchase, $data) {
            $purchase->update($data['purchase']);
            $purchase->lines()->delete();
            $this->saveLines($purchase, $data['lines']);
        });
        if ($request->input('then') === 'order' && $purchase->status === Purchase::DRAFT) {
            $purchase->update(['status' => Purchase::ORDERED, 'ordered_at' => $purchase->ordered_at ?? now()]);
        }

        return redirect()->route('admin.shop.purchases.show', $purchase)->with('status', __('Achat enregistré.'));
    }

    public function order(Purchase $purchase)
    {
        abort_unless($purchase->status === Purchase::DRAFT, 422);
        $purchase->update(['status' => Purchase::ORDERED, 'ordered_at' => $purchase->ordered_at ?? now()]);

        return back()->with('status', __('Achat marqué comme commandé.'));
    }

    /** Réception : quantités reçues par ligne (« all » : tout le reste). */
    public function receive(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'received' => ['nullable', 'array'], 'received.*' => ['nullable', 'numeric', 'min:0'], 'all' => ['nullable', 'boolean'],
            'lots' => ['nullable', 'array'], 'lots.*.number' => ['nullable', 'string', 'max:60'], 'lots.*.expires_at' => ['nullable', 'date'],
            'serials' => ['nullable', 'array'], 'serials.*' => ['nullable', 'string', 'max:20000'],
        ]);
        $received = $request->boolean('all')
            ? $purchase->lines->mapWithKeys(fn ($l) => [$l->id => $l->remaining()])->all()
            : array_map('floatval', array_filter($data['received'] ?? [], fn ($v) => $v !== null && $v !== ''));
        try {
            Stock::receive($purchase, $received, $data['lots'] ?? [], $data['serials'] ?? []);
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['receive' => $e->getMessage()]);
        }

        return back()->with('status', $purchase->fresh()->status === Purchase::RECEIVED ? __('Achat reçu en totalité : le stock est à jour.') : __('Réception enregistrée : le stock est à jour.'));
    }

    public function cancel(Purchase $purchase)
    {
        abort_unless($purchase->isEditable(), 422, __('Un achat déjà reçu (même en partie) ne peut pas être annulé.'));
        $purchase->update(['status' => Purchase::CANCELLED]);

        return back()->with('status', __('Achat annulé.'));
    }

    /** Achat livré en partie, le fournisseur ne livrera plus le reste : clôturé, dette réduite d'autant. */
    public function close(Request $request, Purchase $purchase)
    {
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== $purchase->location_id, 403);
        try {
            $value = Stock::closePurchase($purchase);
        } catch (StockException $e) {
            return back()->withErrors(['receive' => $e->getMessage()]);
        }

        return back()->with('status', __('Achat clôturé : :amount non livrés retirés de la dette du fournisseur.', ['amount' => Money::format($value)]));
    }

    /** Paiement du fournisseur (acompte compris) : le reste dû de l'achat diminue. */
    public function pay(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
        ] + Account::choiceRules($request->user()));
        try {
            Payments::toSupplier($purchase, (float) $data['amount'], $data['method'], $request->user(), $data['reference'] ?? null, null, Account::find($data['account_id'] ?? null));
        } catch (SaleException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Paiement du fournisseur enregistré.'));
    }

    /** Retour au fournisseur : quantités rendues par ligne reçue. */
    public function returnGoods(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'returned' => ['required', 'array'], 'returned.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== $purchase->location_id, 403);
        try {
            $return = SupplierReturns::create($purchase, array_map('floatval', array_filter($data['returned'], fn ($v) => $v !== null && $v !== '')), $request->user(), trim((string) ($data['reason'] ?? '')) ?: null);
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['returned' => $e->getMessage()]);
        }

        return back()->with('status', __('Retour :number enregistré : le stock et la dette du fournisseur sont à jour.', ['number' => $return->number]));
    }

    /** Remboursement reçu du fournisseur, après un retour sur un achat déjà payé. */
    public function refund(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
        ] + Account::choiceRules($request->user()));
        try {
            Payments::fromSupplier($purchase, (float) $data['amount'], $data['method'], $request->user(), $data['reference'] ?? null, Account::find($data['account_id'] ?? null));
        } catch (SaleException $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }

        return back()->with('status', __('Remboursement du fournisseur enregistré.'));
    }

    private function formData(Purchase $purchase): array
    {
        return [
            'purchase' => $purchase,
            'suppliers' => Supplier::query()->where('is_active', true)->orWhere('id', $purchase->supplier_id)->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'lines' => $purchase->exists ? $purchase->lines->map(fn ($l) => [
                'product_id' => $l->product_id, 'name' => $l->product?->name, 'unit' => $l->product?->unit?->symbol,
                'packaging_id' => $l->packaging_id, 'quantity' => (float) $l->quantity, 'unit_cost' => (float) $l->unit_cost, 'tax_rate' => (float) $l->tax_rate,
                'packagings' => $l->product?->packagings->map(fn ($k) => ['id' => $k->id, 'name' => $k->name, 'quantity' => (float) $k->quantity])->values() ?? [],
            ])->values() : collect(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('shop_suppliers', 'id')],
            'location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'ordered_at' => ['nullable', 'date'],
            'expected_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'supplier_reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer', Rule::exists('shop_products', 'id')->whereNull('deleted_at')],
            'lines.*.packaging_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], ['supplier_id' => __('fournisseur'), 'lines' => __('produits')]);
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $data['location_id'], 403);

        return [
            'purchase' => [
                'supplier_id' => $data['supplier_id'], 'location_id' => $data['location_id'],
                'ordered_at' => $data['ordered_at'] ?? null, 'expected_at' => $data['expected_at'] ?? null, 'due_at' => $data['due_at'] ?? null,
                'supplier_reference' => trim((string) ($data['supplier_reference'] ?? '')) ?: null, 'note' => trim((string) ($data['note'] ?? '')) ?: null,
            ],
            'lines' => $data['lines'],
        ];
    }

    /** Lignes : libellé et facteur du conditionnement figés, totaux recalculés. */
    private function saveLines(Purchase $purchase, array $rows): void
    {
        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($rows as $row) {
            $product = Product::query()->sellable()->with('unit')->findOrFail($row['product_id']);
            $packaging = ! empty($row['packaging_id']) ? Packaging::query()->where('product_id', $product->id)->find($row['packaging_id']) : null;
            $qty = round((float) $row['quantity'], 3);
            $cost = round((float) $row['unit_cost'], 2);
            $rate = round((float) ($row['tax_rate'] ?? 0), 2);
            $total = Money::round($qty * $cost);
            $subtotal += $total;
            $tax += $total * $rate / 100;
            $purchase->lines()->create([
                'product_id' => $product->id, 'packaging_id' => $packaging?->id,
                'label' => $packaging ? $product->name.' — '.$packaging->name : $product->name,
                'factor' => $packaging ? (float) $packaging->quantity : 1, 'quantity' => $qty,
                'unit_cost' => $cost, 'tax_rate' => $rate, 'total' => $total,
            ]);
        }
        $subtotal = Money::round($subtotal);
        $tax = Money::round($tax);
        $purchase->update(['subtotal' => $subtotal, 'tax_total' => $tax, 'total' => Money::round($subtotal + $tax)]);
    }
}
