<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Unit;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catégories de produits et unités de base, sur un même écran. */
class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.shop.categories', [
            'categories' => Category::query()->with('parent')->withCount('products')->orderBy('position')->orderBy('name')->get(),
            'units' => Unit::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return back()->with('status', __('Catégorie ajoutée.'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);
        $category->update($data);

        return back()->with('status', __('Catégorie enregistrée.'));
    }

    /** Les produits de la catégorie restent, sans catégorie ; ses sous-catégories remontent d'un niveau. */
    public function destroy(Category $category)
    {
        Category::query()->where('parent_id', $category->id)->update(['parent_id' => $category->parent_id]);
        $category->delete();

        return back()->with('status', __('Catégorie supprimée.'));
    }

    public function storeUnit(Request $request)
    {
        Unit::create($this->unitData($request));

        return back()->with('status', __('Unité ajoutée.'));
    }

    public function updateUnit(Request $request, Unit $unit)
    {
        $unit->update($this->unitData($request));

        return back()->with('status', __('Unité enregistrée.'));
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', Rule::exists('shop_categories', 'id'), Rule::notIn(array_filter([$category?->id]))],
            'description' => ['nullable', 'string', 'max:1000'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        // Pas de boucle : le parent ne peut pas être une sous-catégorie de celle-ci.
        for ($p = isset($data['parent_id']) ? Category::find($data['parent_id']) : null, $i = 0; $category && $p && $i < 50; $p = $p->parent, $i++) {
            if ($p->id === $category->id) {
                $data['parent_id'] = $category->parent_id;
                break;
            }
        }

        return ['name' => trim($data['name']), 'parent_id' => $data['parent_id'] ?? null, 'description' => trim((string) ($data['description'] ?? '')) ?: null]
            + (Commerce::feature('commissions') ? ['commission_rate' => $data['commission_rate'] ?? null] : []);
    }

    private function unitData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'symbol' => ['required', 'string', 'max:20'],
            'decimals' => ['required', 'integer', 'min:0', 'max:3'],
        ]);
    }
}
