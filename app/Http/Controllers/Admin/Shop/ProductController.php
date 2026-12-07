<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Lots;
use App\Commerce\Models\Category;
use App\Commerce\Models\Location;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\Product;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Stock;
use App\Commerce\Variants;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Transfer\ShopImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Catalogue : produits et services, conditionnements, stock initial à la création. */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $location = Commerce::locationOf($request->user());
        $term = trim((string) $request->query('q'));
        $products = Product::query()->with(['category', 'unit', 'media'])->withCount('variants')
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($location, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
            ->search($term)
            // Sans recherche, les variantes sont regroupées sous leur modèle.
            ->when($term === '', fn ($q) => $q->whereNull('parent_id'))
            ->when($request->integer('categorie'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('etat') === 'inactifs', fn ($q) => $q->where('is_active', false), fn ($q) => $q->where('is_active', true))
            ->when($request->query('etat') === 'alerte', fn ($q) => $q->where('track_stock', true)->whereNotNull('min_stock')
                ->whereRaw('(select coalesce(sum(quantity), 0) from shop_stocks where shop_stocks.product_id = shop_products.id) <= shop_products.min_stock'))
            ->orderBy('name')->paginate(30)->withQueryString();

        // Modèles à variantes : stock et fourchette de prix de leurs variantes actives.
        $models = $products->getCollection()->filter(fn (Product $p) => $p->isModel())->pluck('id');
        $variantStats = $models->isEmpty() ? collect() : Product::query()->whereIn('parent_id', $models)->where('is_active', true)
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($location, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
            ->get()->groupBy('parent_id')->map(fn ($v) => ['stock' => (float) $v->sum('on_hand'), 'min' => (float) $v->min('sale_price'), 'max' => (float) $v->max('sale_price')]);

        return view('admin.shop.products.index', [
            'products' => $products,
            'variantStats' => $variantStats,
            'categories' => Category::query()->orderBy('name')->get(),
            'demoCount' => Product::query()->whereIn('id', ShopImporter::removable())->whereNull('parent_id')->count(),
        ]);
    }

    /** Retire les produits de démonstration du modèle de site, sauf ceux repris ou vendus par le marchand. */
    public function clearDemo()
    {
        DB::transaction(fn () => ShopImporter::clear());

        return redirect()->route('admin.shop.products.index')->with('status', __('Produits de démonstration supprimés.'));
    }

    public function create()
    {
        $product = new Product(['track_stock' => true, 'is_active' => true, 'unit_id' => Unit::query()->value('id')]);

        return view('admin.shop.products.form', $this->formData($product));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($data['product']);
            $this->syncPackagings($product, $data['packagings']);
            // Stock initial par magasin.
            foreach ((array) $request->input('initial', []) as $locationId => $qty) {
                if (is_numeric($qty) && (float) $qty > 0 && Location::query()->whereKey($locationId)->exists()) {
                    Stock::move($product, (int) $locationId, (float) $qty, StockMovement::INITIAL, null, (float) $request->input('initial_cost', 0) ?: null);
                }
            }
            if (is_numeric($request->input('initial_cost')) && (float) $request->input('initial_cost') > 0) {
                $product->forceFill(['cost_price' => round((float) $request->input('initial_cost'), 4)])->saveQuietly();
            }

            return $product;
        });

        return redirect()->route('admin.shop.products.edit', $product)->with('status', __('Produit ajouté : :name.', ['name' => $product->name]));
    }

    public function edit(Request $request, Product $product)
    {
        $product->load(['packagings', 'stocks.location', 'unit', 'media', 'parent']);
        $variants = $product->isModel() ? $product->variants()->with('stocks')->get() : collect();

        return view('admin.shop.products.form', $this->formData($product) + [
            'variants' => $variants,
            'movements' => $request->user()->can('shop.stock') ? $product->movements()->with(['location', 'user'])->limit(15)->get() : collect(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        DB::transaction(function () use ($product, $data) {
            $product->update($data['product']);
            $this->syncPackagings($product, $data['packagings']);
            Variants::propagate($product->fresh('variants'));
            // Suivi par lot activé : le stock déjà là devient le lot « sans numéro ».
            foreach ($product->isModel() ? $product->variants : [$product] as $item) {
                Lots::reconcileProduct($item);
            }
        });

        return back()->with('status', __('Produit enregistré.'));
    }

    /** Mis à la corbeille : il disparaît du catalogue, l'historique le garde. */
    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);
        $product->delete();
        $product->variants()->update(['is_active' => false]);
        $product->variants()->delete();

        return redirect()->route('admin.shop.products.index')->with('status', __('Produit supprimé du catalogue : :name.', ['name' => $product->name]));
    }

    /** Recherche pour les lignes d'achat, de transfert et la caisse (JSON). */
    public function search(Request $request)
    {
        $location = $request->integer('magasin') ?: null;
        $products = Product::query()->active()->with(['unit', 'packagings'])
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($location, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
            // Les modèles à variantes ne sont proposés que là où ils ont un sens (tarifs).
            ->when(! $request->boolean('models'), fn ($q) => $q->sellable())
            ->search($request->query('q'))->orderBy('name')->limit(20)->get();

        return response()->json($products->map(fn (Product $p) => [
            'id' => $p->id, 'parent_id' => $p->parent_id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit?->symbol,
            'decimals' => $p->unit?->decimals ?? 0, 'price' => (float) $p->sale_price, 'cost' => round((float) $p->cost_price, 2),
            'tax_rate' => (float) $p->tax_rate, 'track_stock' => $p->track_stock, 'stock' => round((float) $p->on_hand, 3),
            'serials' => \App\Commerce\Serials::tracked($p),
            'packagings' => $p->packagings->map(fn (Packaging $k) => [
                'id' => $k->id, 'name' => $k->name, 'quantity' => (float) $k->quantity, 'price' => $k->price(),
                'purchase' => $k->is_purchase_default, 'sale' => $k->is_sale_default,
            ])->values(),
        ]));
    }

    /**
     * Variantes d'un modèle : options (taille, couleur…) et, pour chaque variante, référence,
     * code-barres, prix et état. Les combinaisons manquantes sont créées.
     */
    public function variants(Request $request, Product $product)
    {
        abort_unless(Commerce::feature('variants') || $product->isModel(), 404);
        $data = $request->validate([
            'options' => ['nullable', 'array', 'max:'.(Variants::MAX_OPTIONS + 2)],
            'options.*.name' => ['nullable', 'string', 'max:40'],
            'options.*.values' => ['nullable', 'string', 'max:2000'],
            'variants' => ['nullable', 'array', 'max:'.Variants::MAX_COMBINATIONS],
            'variants.*.sku' => ['nullable', 'string', 'max:64'],
            'variants.*.barcode' => ['nullable', 'string', 'max:64'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'variants.*.is_active' => ['nullable', 'boolean'],
        ]);
        try {
            $options = Variants::parseOptions($data['options'] ?? []);
            $result = DB::transaction(function () use ($product, $data, $options) {
                $children = $product->variants()->get()->keyBy('id');
                foreach ($data['variants'] ?? [] as $id => $row) {
                    $variant = $children->get((int) $id);
                    if (! $variant) {
                        continue;
                    }
                    $sku = trim((string) ($row['sku'] ?? '')) ?: null;
                    if ($sku && Product::withTrashed()->where('sku', $sku)->whereKeyNot($variant->id)->exists()) {
                        throw new \InvalidArgumentException(__('Référence déjà utilisée : :sku.', ['sku' => $sku]));
                    }
                    $variant->update([
                        'sku' => $sku, 'barcode' => trim((string) ($row['barcode'] ?? '')) ?: null,
                        'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== '' ? round((float) $row['sale_price'], 2) : $variant->sale_price,
                        'is_active' => ! empty($row['is_active']),
                    ]);
                }

                return Variants::sync($product, $options);
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['options' => $e->getMessage()]);
        }
        $message = $result['created'] ? trans_choice(':count variante créée.|:count variantes créées.', $result['created']) : __('Variantes enregistrées.');
        if ($result['disabled']) {
            $message .= ' '.trans_choice(':count variante désactivée (combinaison retirée).|:count variantes désactivées (combinaisons retirées).', $result['disabled']);
        }

        return back()->with('status', $message);
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'units' => Unit::query()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'taxes' => Commerce::taxes(),
            // 60 dernières images, plus celles déjà choisies (sinon elles seraient perdues à l'enregistrement).
            'images' => Media::query()->where('mime_type', 'like', 'image/%')->latest('id')->limit(60)->get()
                ->merge(Media::query()->whereIn('id', array_filter(array_merge([(int) $product->media_id], array_map('intval', (array) $product->gallery))))->get())
                ->unique('id')->values(),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('shop_products', 'sku')->ignore($product?->id)],
            'barcode' => ['nullable', 'string', 'max:64'],
            'category_id' => ['nullable', 'integer', Rule::exists('shop_categories', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('shop_units', 'id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'track_stock' => ['nullable', 'boolean'],
            'track_lots' => ['nullable', 'boolean'],
            'track_serials' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'online' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'compare_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['integer'],
            'packagings' => ['nullable', 'array', 'max:20'],
            'packagings.*.id' => ['nullable', 'integer'],
            'packagings.*.name' => ['nullable', 'string', 'max:80'],
            'packagings.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'packagings.*.barcode' => ['nullable', 'string', 'max:64'],
            'packagings.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'packagings.*.is_purchase_default' => ['nullable', 'boolean'],
            'packagings.*.is_sale_default' => ['nullable', 'boolean'],
            'initial' => ['nullable', 'array'],
            'initial.*' => ['nullable', 'numeric', 'min:0'],
            'initial_cost' => ['nullable', 'numeric', 'min:0'],
        ], [], ['packagings.*.quantity' => __('quantité du conditionnement')]);
        if ($request->filled('media_id') && ! str_starts_with((string) Media::query()->whereKey($data['media_id'])->value('mime_type'), 'image/')) {
            $data['media_id'] = null;
        }
        // Galerie : seulement des images existantes de la médiathèque, sans doublon ni l'image principale.
        $gallery = array_values(array_unique(array_map('intval', $data['gallery'] ?? [])));
        $gallery = $gallery ? Media::query()->whereIn('id', $gallery)->where('mime_type', 'like', 'image/%')->pluck('id')
            ->sortBy(fn ($id) => array_search($id, $gallery))->reject(fn ($id) => $id === (int) ($data['media_id'] ?? 0))->values()->all() : [];
        $packagings = collect($data['packagings'] ?? [])->filter(fn ($p) => trim((string) ($p['name'] ?? '')) !== '' && is_numeric($p['quantity'] ?? null))->values()->all();

        return [
            'product' => [
                'name' => trim($data['name']),
                'sku' => trim((string) ($data['sku'] ?? '')) ?: null,
                'barcode' => trim((string) ($data['barcode'] ?? '')) ?: null,
                'category_id' => $data['category_id'] ?? null,
                'unit_id' => $data['unit_id'],
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'media_id' => $data['media_id'] ?? null,
                'sale_price' => round((float) $data['sale_price'], 2),
                'tax_rate' => round((float) ($data['tax_rate'] ?? 0), 2),
                'min_stock' => isset($data['min_stock']) && $data['min_stock'] !== '' ? round((float) $data['min_stock'], 3) : null,
                'track_stock' => $request->boolean('track_stock'),
                'is_active' => $request->boolean('is_active'),
                'online' => $request->boolean('online'),
                'featured' => $request->boolean('featured'),
                'compare_price' => isset($data['compare_price']) && $data['compare_price'] !== '' ? round((float) $data['compare_price'], 2) : null,
                'gallery' => $gallery ?: null,
            ]
            // Options désactivées : le réglage du produit est gardé tel quel.
            + (Commerce::feature('lots') ? ['track_lots' => $request->boolean('track_lots')] : [])
            + (Commerce::feature('serials') ? ['track_serials' => $request->boolean('track_serials')] : []),
            'packagings' => $packagings,
        ];
    }

    /** Remplace les conditionnements : ceux qui restent sont mis à jour, les autres supprimés. */
    private function syncPackagings(Product $product, array $rows): void
    {
        $keep = [];
        foreach ($rows as $row) {
            $values = [
                'name' => trim($row['name']),
                'quantity' => round((float) $row['quantity'], 3),
                'barcode' => trim((string) ($row['barcode'] ?? '')) ?: null,
                'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== '' ? round((float) $row['sale_price'], 2) : null,
                'is_purchase_default' => ! empty($row['is_purchase_default']),
                'is_sale_default' => ! empty($row['is_sale_default']),
            ];
            $existing = ! empty($row['id']) ? $product->packagings()->whereKey($row['id'])->first() : null;
            $keep[] = $existing ? tap($existing)->update($values)->id : $product->packagings()->create($values)->id;
        }
        $product->packagings()->whereNotIn('id', $keep ?: [0])->delete();
    }
}
