<?php

namespace App\Commerce;

use App\Commerce\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Variantes (option « variants ») : un modèle (« T-shirt », options Taille et Couleur) n'est ni
 * vendu ni stocké ; chaque combinaison est un produit à part entière (référence, code-barres,
 * prix, stock), nommé « T-shirt — M / Rouge ». Les champs communs suivent le modèle.
 */
final class Variants
{
    public const MAX_OPTIONS = 3;

    public const MAX_VALUES = 30;

    public const MAX_COMBINATIONS = 200;

    /** Champs recopiés du modèle vers ses variantes. */
    public const SHARED = ['category_id', 'unit_id', 'tax_rate', 'description', 'track_stock', 'track_lots', 'track_serials', 'online'];

    /**
     * Lignes du formulaire [{name, values: "S, M, L"}] → [{name, values[]}] (vides ignorées).
     *
     * @return array<int, array{name: string, values: array<int, string>}>
     */
    public static function parseOptions(array $rows): array
    {
        $options = [];
        foreach ($rows as $row) {
            $name = mb_substr(trim((string) ($row['name'] ?? '')), 0, 40);
            $raw = is_array($row['values'] ?? null) ? $row['values'] : preg_split('/[,;\n]/u', (string) ($row['values'] ?? ''));
            $values = array_values(array_unique(array_filter(array_map(fn ($v) => mb_substr(trim((string) $v), 0, 40), $raw), fn ($v) => $v !== '')));
            if ($name === '' && ! $values) {
                continue;
            }
            if ($name === '' || ! $values) {
                throw new \InvalidArgumentException(__('Chaque option a un nom et au moins une valeur.'));
            }
            if (count($values) > self::MAX_VALUES) {
                throw new \InvalidArgumentException(__('Au plus :max valeurs par option.', ['max' => self::MAX_VALUES]));
            }
            if (collect($options)->contains(fn ($o) => mb_strtolower($o['name']) === mb_strtolower($name))) {
                throw new \InvalidArgumentException(__('Deux options portent le même nom : :name.', ['name' => $name]));
            }
            $options[] = ['name' => $name, 'values' => $values];
        }
        if (count($options) > self::MAX_OPTIONS) {
            throw new \InvalidArgumentException(__('Au plus :max options (taille, couleur, matière…).', ['max' => self::MAX_OPTIONS]));
        }
        if ($options && self::count($options) > self::MAX_COMBINATIONS) {
            throw new \InvalidArgumentException(__('Trop de combinaisons (:count) : au plus :max variantes.', ['count' => self::count($options), 'max' => self::MAX_COMBINATIONS]));
        }

        return $options;
    }

    public static function count(array $options): int
    {
        return array_product(array_map(fn ($o) => count($o['values']), $options));
    }

    /** Combinaisons dans l'ordre des options : [[Taille => S, Couleur => Rouge], …]. */
    public static function combinations(array $options): array
    {
        $result = [[]];
        foreach ($options as $option) {
            $next = [];
            foreach ($result as $partial) {
                foreach ($option['values'] as $value) {
                    $next[] = $partial + [$option['name'] => $value];
                }
            }
            $result = $next;
        }

        return $result;
    }

    public static function name(string $model, array $values): string
    {
        return mb_substr($model.' — '.implode(' / ', $values), 0, 190);
    }

    private static function key(array $values): string
    {
        return mb_strtolower(implode("\u{1F}", array_map(fn ($k, $v) => $k.'='.$v, array_keys($values), $values)));
    }

    /**
     * Enregistre les options d'un modèle et crée les variantes manquantes (au prix du modèle) ;
     * celles qui ne correspondent plus à aucune combinaison sont désactivées, jamais supprimées.
     *
     * @return array{created: int, disabled: int}
     */
    public static function sync(Product $model, array $options): array
    {
        if ($model->parent_id) {
            throw new \InvalidArgumentException(__('Une variante ne peut pas avoir ses propres variantes.'));
        }
        if (! $options) {
            if ($model->variants()->exists()) {
                throw new \InvalidArgumentException(__('Ce modèle a des variantes : désactivez-les plutôt que de retirer les options.'));
            }
            $model->update(['variant_options' => null]);

            return ['created' => 0, 'disabled' => 0];
        }
        if (! $model->isModel() && (abs($model->stockAt()) > 0.0005 || $model->movements()->exists())) {
            throw new \InvalidArgumentException(__('« :name » a déjà du stock ou des mouvements : créez plutôt un nouveau produit pour le modèle à variantes.', ['name' => $model->name]));
        }

        return DB::transaction(function () use ($model, $options) {
            $model->update(['variant_options' => $options, 'variant_values' => null]);
            $existing = $model->variants()->withTrashed()->get()->keyBy(fn (Product $v) => self::key((array) $v->variant_values));
            $wanted = [];
            $created = 0;
            foreach (self::combinations($options) as $values) {
                $key = self::key($values);
                $wanted[] = $key;
                $variant = $existing->get($key);
                if ($variant) {
                    if ($variant->trashed()) {
                        $variant->restore();
                    }
                    $variant->update(['variant_values' => $values, 'name' => self::name($model->name, $values)]);

                    continue;
                }
                Product::create([
                    'parent_id' => $model->id, 'variant_values' => $values, 'name' => self::name($model->name, $values),
                    'sale_price' => $model->sale_price, 'is_active' => $model->is_active, 'media_id' => $model->media_id,
                ] + $model->only(self::SHARED));
                $created++;
            }
            $disabled = 0;
            foreach ($existing as $key => $variant) {
                if (! in_array($key, $wanted, true) && $variant->is_active && ! $variant->trashed()) {
                    $variant->update(['is_active' => false]);
                    $disabled++;
                }
            }

            return ['created' => $created, 'disabled' => $disabled];
        });
    }

    /** Après modification du modèle : champs communs et noms recopiés sur les variantes. */
    public static function propagate(Product $model): void
    {
        if (! $model->isModel()) {
            return;
        }
        foreach ($model->variants as $variant) {
            $variant->update($model->only(self::SHARED) + ['name' => self::name($model->name, (array) $variant->variant_values)]
                + ($variant->media_id ? [] : ['media_id' => $model->media_id]));
        }
    }
}
