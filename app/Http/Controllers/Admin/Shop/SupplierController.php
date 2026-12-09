<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Models\Purchase;
use App\Commerce\Models\Supplier;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Fournisseurs : coordonnées, achats et montant dû. */
class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));

        return view('admin.shop.suppliers.index', [
            'suppliers' => Supplier::query()
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('contact_name', 'like', "%{$term}%")))
                ->withCount('purchases')
                ->addSelect(['due' => Purchase::query()->selectRaw('COALESCE(SUM(total - returned_total - unreceived_total - paid_total), 0)')->whereColumn('supplier_id', 'shop_suppliers.id')
                    ->whereIn('status', [Purchase::PARTIAL, Purchase::RECEIVED])])
                ->orderByDesc('is_active')->orderBy('name')->paginate(30)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.shop.suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($this->validated($request) + ['is_active' => true]);

        return $request->boolean('return_to_purchase')
            ? redirect()->route('admin.shop.purchases.create', ['fournisseur' => $supplier->id])
            : redirect()->route('admin.shop.suppliers.edit', $supplier)->with('status', __('Fournisseur ajouté : :name.', ['name' => $supplier->name]));
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.shop.suppliers.form', [
            'supplier' => $supplier,
            'purchases' => $supplier->purchases()->with('location')->limit(20)->get(),
            'balance' => $supplier->balance(),
        ]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Fournisseur enregistré.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        return array_map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v, $data);
    }
}
