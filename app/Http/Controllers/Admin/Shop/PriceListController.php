<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\PriceList;
use App\Commerce\Pricing;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Tarifs (option « tarifs ») : remise sur le catalogue et prix fixés par produit et par quantité. */
class PriceListController extends Controller
{
    public function index()
    {
        abort_unless(Commerce::feature('price_lists'), 404);

        return view('admin.shop.price-lists.index', [
            'lists' => PriceList::query()->withCount(['items', 'customers'])->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Commerce::feature('price_lists'), 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'discount' => ['nullable', 'numeric', 'min:0', 'max:100']]);
        $list = PriceList::create(['name' => trim($data['name']), 'discount' => $data['discount'] ?? null, 'is_active' => true]);

        return redirect()->route('admin.shop.price-lists.edit', $list)->with('status', __('Tarif créé : ajoutez ses prix.'));
    }

    public function edit(PriceList $priceList)
    {
        abort_unless(Commerce::feature('price_lists'), 404);
        $priceList->load(['items.product.packagings', 'items.packaging']);

        return view('admin.shop.price-lists.edit', [
            'list' => $priceList,
            'rows' => $priceList->items->map(fn ($i) => [
                'product' => $i->product_id, 'name' => $i->product?->name, 'packaging' => $i->packaging_id,
                'packagings' => $i->product?->packagings->map(fn (Packaging $k) => ['id' => $k->id, 'name' => $k->name])->values() ?? [],
                'min_quantity' => (float) $i->min_quantity, 'price' => (float) $i->price, 'catalog' => $i->product ? Pricing::catalog($i->product, $i->packaging) : null,
            ])->values(),
        ]);
    }

    public function update(Request $request, PriceList $priceList)
    {
        abort_unless(Commerce::feature('price_lists'), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array', 'max:2000'],
            'items.*.product' => ['required', 'integer', Rule::exists('shop_products', 'id')],
            'items.*.packaging' => ['nullable', 'integer'],
            'items.*.min_quantity' => ['nullable', 'numeric', 'gt:0', 'max:100000000'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ], [], ['items.*.price' => __('prix')]);
        DB::transaction(function () use ($request, $priceList, $data) {
            if ($request->boolean('is_default')) {
                PriceList::query()->whereKeyNot($priceList->id)->update(['is_default' => false]);
            }
            $priceList->update([
                'name' => trim($data['name']), 'discount' => isset($data['discount']) && $data['discount'] !== '' ? round((float) $data['discount'], 2) : null,
                'is_default' => $request->boolean('is_default'), 'is_active' => $request->boolean('is_active'),
            ]);
            $priceList->items()->delete();
            foreach ($data['items'] ?? [] as $item) {
                $packaging = ! empty($item['packaging']) ? Packaging::query()->where('product_id', $item['product'])->find($item['packaging']) : null;
                $priceList->items()->create([
                    'product_id' => (int) $item['product'], 'packaging_id' => $packaging?->id,
                    'min_quantity' => round((float) ($item['min_quantity'] ?? 1) ?: 1, 3), 'price' => round((float) $item['price'], 2),
                ]);
            }
        });
        Pricing::flush();

        return back()->with('status', __('Tarif enregistré.'));
    }

    /** Les clients de ce tarif repassent au prix du catalogue (ou au tarif par défaut). */
    public function destroy(PriceList $priceList)
    {
        $priceList->delete();

        return redirect()->route('admin.shop.price-lists.index')->with('status', __('Tarif supprimé : ses clients repassent au prix normal.'));
    }
}
