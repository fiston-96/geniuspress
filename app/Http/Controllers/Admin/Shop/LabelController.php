<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Barcode;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\Product;
use App\Commerce\Money;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Étiquettes code-barres : choix des produits (et conditionnements), nombre d'étiquettes,
 * planche A4 ou rouleau ; codes internes EAN-13 pour les produits qui n'en ont pas.
 */
class LabelController extends Controller
{
    /** Formats : [colonnes, lignes, largeur mm, hauteur mm] ; rouleau : une étiquette par page. */
    public const FORMATS = ['a4-24' => [3, 8, 70, 37.1], 'a4-40' => [4, 10, 52.5, 29.7], 'roll' => [1, 1, 50, 30]];

    public function index(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->query('produits', [])));
        if ($request->integer('produit')) {
            $ids[] = $request->integer('produit');
        }
        $products = $ids ? Product::query()->with('packagings')->whereIn('id', $ids)->orderBy('name')->get() : collect();

        return view('admin.shop.labels.index', [
            'items' => $products->map(fn (Product $p) => ['product' => $p->id, 'name' => $p->name, 'packaging' => null, 'count' => 1,
                'packagings' => $p->packagings->map(fn ($k) => ['id' => $k->id, 'name' => $k->name])->values()])->values(),
            'formats' => self::formatLabels(),
        ]);
    }

    /** Donne un code-barres interne (EAN-13 « 20… ») aux produits choisis qui n'en ont pas. */
    public function generate(Request $request)
    {
        $data = $request->validate(['products' => ['required', 'array', 'max:500'], 'products.*' => ['integer']]);
        $done = 0;
        foreach (Product::query()->sellable()->whereIn('id', $data['products'])->whereNull('barcode')->get() as $product) {
            $product->forceFill(['barcode' => Barcode::internal($product->id)])->saveQuietly();
            $done++;
        }

        return back()->withInput()->with('status', trans_choice('{0} Tous les produits choisis ont déjà un code-barres.|{1} Un code-barres interne créé.|[2,*] :count codes-barres internes créés.', $done, ['count' => $done]));
    }

    public function print(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:200'],
            'items.*.product' => ['required', 'integer'],
            'items.*.packaging' => ['nullable', 'integer'],
            'items.*.count' => ['required', 'integer', 'min:1', 'max:500'],
            'format' => ['required', Rule::in(array_keys(self::FORMATS))],
            'price' => ['nullable', 'boolean'],
        ]);
        $products = Product::query()->with('packagings')->whereIn('id', array_column($data['items'], 'product'))->get()->keyBy('id');
        $labels = [];
        $missing = [];
        foreach ($data['items'] as $item) {
            $product = $products[$item['product']] ?? null;
            if (! $product) {
                continue;
            }
            /** @var Packaging|null $packaging */
            $packaging = ! empty($item['packaging']) ? $product->packagings->firstWhere('id', (int) $item['packaging']) : null;
            $code = $packaging?->barcode ?: ($packaging ? null : ($product->barcode ?: $product->sku));
            if (! $code) {
                $missing[] = $packaging ? $product->name.' — '.$packaging->name : $product->name;

                continue;
            }
            $label = [
                'name' => $packaging ? $product->name.' — '.$packaging->name : $product->name,
                'code' => $code, 'svg' => Barcode::svg($code),
                'price' => $request->boolean('price') ? Money::format($packaging ? $packaging->price() : $product->sale_price) : null,
            ];
            for ($i = 0; $i < min(500, (int) $item['count']); $i++) {
                $labels[] = $label;
            }
        }
        if ($labels === [] && $missing === []) {
            return back()->withErrors(['items' => __('Choisissez au moins un produit.')]);
        }

        return view('admin.shop.print.labels', [
            'labels' => array_slice($labels, 0, 2000), 'missing' => $missing,
            'format' => $data['format'], 'size' => self::FORMATS[$data['format']],
        ]);
    }

    public static function formatLabels(): array
    {
        return [
            'a4-24' => __('Planche A4, 24 étiquettes (70 × 37 mm)'),
            'a4-40' => __('Planche A4, 40 étiquettes (52,5 × 30 mm)'),
            'roll' => __('Rouleau, une étiquette de 50 × 30 mm'),
        ];
    }
}
