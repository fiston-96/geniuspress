<?php

namespace App\Commerce;

use App\Commerce\Models\Category;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import et export des produits en CSV (séparateur « ; », UTF-8 avec BOM : s'ouvre tel quel dans
 * un tableur). À l'import, un produit est retrouvé par sa référence, sinon par son code-barres ;
 * sinon il est créé. Catégories (« Parent > Enfant ») créées au besoin, unité par symbole ou nom.
 */
final class ProductCsv
{
    public const COLUMNS = ['nom', 'reference', 'code_barres', 'categorie', 'unite', 'prix_vente', 'cout', 'taxe', 'suivi_stock', 'seuil_alerte', 'actif', 'description', 'stock'];

    public const MAX_ROWS = 5000;

    /** En-têtes acceptés (français, anglais, variantes d'écriture) → colonne. */
    private const ALIASES = [
        'nom' => 'nom', 'name' => 'nom', 'produit' => 'nom', 'product' => 'nom',
        'reference' => 'reference', 'ref' => 'reference', 'sku' => 'reference',
        'code_barres' => 'code_barres', 'codebarres' => 'code_barres', 'barcode' => 'code_barres', 'ean' => 'code_barres',
        'categorie' => 'categorie', 'category' => 'categorie',
        'unite' => 'unite', 'unit' => 'unite',
        'prix_vente' => 'prix_vente', 'prix' => 'prix_vente', 'price' => 'prix_vente', 'sale_price' => 'prix_vente',
        'cout' => 'cout', 'cost' => 'cout', 'cout_achat' => 'cout', 'cost_price' => 'cout',
        'taxe' => 'taxe', 'tax' => 'taxe', 'tva' => 'taxe', 'tax_rate' => 'taxe',
        'suivi_stock' => 'suivi_stock', 'track_stock' => 'suivi_stock',
        'seuil_alerte' => 'seuil_alerte', 'seuil' => 'seuil_alerte', 'min_stock' => 'seuil_alerte',
        'actif' => 'actif', 'active' => 'actif',
        'description' => 'description',
        'stock' => 'stock', 'quantite' => 'stock', 'quantity' => 'stock',
    ];

    public static function export(?int $locationId): StreamedResponse
    {
        $name = 'produits-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($locationId) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, ';');
            Product::query()->with(['category.parent', 'unit'])->whereNull('variant_options')
                ->withSum(['stocks as on_hand' => fn ($q) => $q->when($locationId, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
                ->orderBy('name')->chunk(500, function ($products) use ($out) {
                    foreach ($products as $p) {
                        fputcsv($out, [
                            $p->name, $p->sku, $p->barcode, $p->category ? str_replace(' › ', ' > ', $p->category->path()) : null, $p->unit?->symbol,
                            self::number((float) $p->sale_price), self::number(round((float) $p->cost_price, 2)), self::number((float) $p->tax_rate),
                            $p->track_stock ? 'oui' : 'non', $p->min_stock !== null ? self::number((float) $p->min_stock) : '',
                            $p->is_active ? 'oui' : 'non', $p->description,
                            $p->track_stock ? self::number(round((float) $p->on_hand, 3)) : '',
                        ], ';');
                    }
                });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{created: int, updated: int, errors: array<int, string>}
     */
    public static function import(string $path, ?Location $location, bool $setStock): array
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
        $header = array_map(fn ($h) => self::ALIASES[self::key((string) $h)] ?? null, str_getcsv($first, $delimiter));
        if (! in_array('nom', $header, true) && ! in_array('reference', $header, true)) {
            fclose($handle);

            return ['created' => 0, 'updated' => 0, 'errors' => [1 => __('En-tête non reconnu : la première ligne doit nommer les colonnes (nom, reference, prix_vente…).')]];
        }
        $result = ['created' => 0, 'updated' => 0, 'errors' => []];
        $units = Unit::query()->get();
        $line = 1;
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if ($line > self::MAX_ROWS + 1) {
                $result['errors'][$line] = __('Fichier trop long : seules les :max premières lignes sont lues.', ['max' => self::MAX_ROWS]);
                break;
            }
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $column) {
                if ($column && ! isset($row[$column])) {
                    $row[$column] = trim((string) ($cells[$i] ?? ''));
                }
            }
            try {
                $created = DB::transaction(fn () => self::importRow($row, $units, $location, $setStock));
                $result[$created ? 'created' : 'updated']++;
            } catch (\InvalidArgumentException|StockException $e) {
                $result['errors'][$line] = $e->getMessage();
            }
        }
        fclose($handle);

        return $result;
    }

    /** Une ligne : true si le produit a été créé, false s'il a été mis à jour. */
    private static function importRow(array $row, $units, ?Location $location, bool $setStock): bool
    {
        $sku = Str::limit($row['reference'] ?? '', 64, '');
        $barcode = Str::limit($row['code_barres'] ?? '', 64, '');
        $product = ($sku !== '' ? Product::query()->where('sku', $sku)->first() : null)
            ?? ($barcode !== '' ? Product::query()->where('barcode', $barcode)->first() : null);
        $name = Str::limit($row['nom'] ?? '', 190, '');
        if (! $product && $name === '') {
            throw new \InvalidArgumentException(__('Nom manquant pour un nouveau produit.'));
        }
        if ($product?->variant_options) {
            throw new \InvalidArgumentException(__('« :name » a des variantes : importez plutôt chaque variante par sa référence.', ['name' => $product->name]));
        }
        $values = [];
        if ($name !== '') {
            $values['name'] = $name;
        }
        if ($sku !== '') {
            $values['sku'] = $sku;
        }
        if ($barcode !== '') {
            $values['barcode'] = $barcode;
        }
        if (array_key_exists('categorie', $row)) {
            $values['category_id'] = $row['categorie'] !== '' ? self::category($row['categorie'])->id : null;
        }
        if (($row['unite'] ?? '') !== '') {
            $wanted = mb_strtolower($row['unite']);
            $unit = $units->first(fn ($u) => mb_strtolower($u->symbol) === $wanted || mb_strtolower($u->name) === $wanted);
            if (! $unit) {
                throw new \InvalidArgumentException(__('Unité inconnue : :unit. Créez-la d’abord dans Catégories et unités.', ['unit' => $row['unite']]));
            }
            $values['unit_id'] = $unit->id;
        }
        foreach (['prix_vente' => 'sale_price', 'taxe' => 'tax_rate', 'seuil_alerte' => 'min_stock'] as $column => $field) {
            if (array_key_exists($column, $row)) {
                $values[$field] = $row[$column] === '' ? ($field === 'min_stock' ? null : 0) : self::parseNumber($row[$column], $column);
            }
        }
        if (isset($values['tax_rate']) && ($values['tax_rate'] < 0 || $values['tax_rate'] > 100)) {
            throw new \InvalidArgumentException(__('Taxe invalide : entre 0 et 100 %.'));
        }
        foreach (['suivi_stock' => 'track_stock', 'actif' => 'is_active'] as $column => $field) {
            if (($row[$column] ?? '') !== '') {
                $values[$field] = self::parseBool($row[$column], $column);
            }
        }
        if (array_key_exists('description', $row)) {
            $values['description'] = Str::limit($row['description'], 5000, '') ?: null;
        }
        $created = ! $product;
        if ($created) {
            $product = Product::create($values + ['unit_id' => $units->first()?->id, 'sale_price' => 0, 'track_stock' => true, 'is_active' => true]);
            if (($row['cout'] ?? '') !== '') {
                $product->forceFill(['cost_price' => round(max(0, self::parseNumber($row['cout'], 'cout')), 4)])->saveQuietly();
            }
        } else {
            $product->update($values);
        }
        if ($setStock && $location && ($row['stock'] ?? '') !== '' && $product->track_stock) {
            $qty = self::parseNumber($row['stock'], 'stock');
            Stock::set($product, $location->id, $qty, $created ? StockMovement::INITIAL : StockMovement::ADJUSTMENT, null, __('Import CSV'));
        }

        return $created;
    }

    /** Catégorie « Parent > Enfant », créée au besoin. */
    private static function category(string $path): Category
    {
        $parent = null;
        foreach (array_filter(array_map('trim', preg_split('/[>›]/u', $path)), fn ($p) => $p !== '') as $name) {
            $name = Str::limit($name, 120, '');
            $parent = Category::query()->where('parent_id', $parent?->id)->where('name', $name)->first()
                ?? Category::create(['name' => $name, 'parent_id' => $parent?->id]);
        }
        if (! $parent) {
            throw new \InvalidArgumentException(__('Catégorie invalide.'));
        }

        return $parent;
    }

    /** « 1 234,50 », « 1234.5 », « 1,234.50 » → nombre. */
    public static function parseNumber(string $value, string $column): float
    {
        $v = str_replace(["\u{00A0}", "\u{202F}", ' '], '', $value);
        if (str_contains($v, ',') && str_contains($v, '.')) {
            $v = strrpos($v, ',') > strrpos($v, '.') ? str_replace(['.', ','], ['', '.'], $v) : str_replace(',', '', $v);
        } else {
            $v = str_replace(',', '.', $v);
        }
        if (! is_numeric($v)) {
            throw new \InvalidArgumentException(__('Nombre invalide dans « :column » : :value.', ['column' => $column, 'value' => $value]));
        }

        return (float) $v;
    }

    private static function parseBool(string $value, string $column): bool
    {
        $v = mb_strtolower(trim($value));
        if (in_array($v, ['1', 'oui', 'o', 'yes', 'y', 'vrai', 'true', 'x'], true)) {
            return true;
        }
        if (in_array($v, ['0', 'non', 'n', 'no', 'faux', 'false'], true)) {
            return false;
        }
        throw new \InvalidArgumentException(__('Valeur oui/non invalide dans « :column » : :value.', ['column' => $column, 'value' => $value]));
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, ',', ''), '0'), ',');
    }

    private static function key(string $header): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($header))), '_');
    }
}
