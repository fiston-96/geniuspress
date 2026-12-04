<?php

namespace App\Templates;

use App\Builder\ElementStyle;

/**
 * Règles d'affichage sur tablette et mobile des contenus fournis avec GeniusPress (modèles de
 * sites, bibliothèque de thème, sections) : les causes des défauts mesurés sur les démonstrations
 * (scripts/responsive/audit.mjs), vérifiées sur les réglages pour qu'elles ne reviennent pas.
 *
 * Tablette = 768 à 1024 px (800 px en portrait), mobile = jusqu'à 767 px (390 px).
 */
final class ResponsiveRules
{
    /** Taille de texte (px) au-delà de laquelle une valeur plus petite est exigée, par appareil. */
    public const MAX_TEXT = ['tablet' => 56, 'mobile' => 40];

    /** Réglages de taille de texte des widgets. */
    private const TEXT_SIZES = ['font_size', 'number_size', 'title_size', 'price_size'];

    /**
     * @param  list<array>  $elements  arbre au format 2
     * @return list<string> problèmes trouvés (vide si tout va bien)
     */
    public static function problems(array $elements, string $where = ''): array
    {
        $problems = [];
        self::walk($elements, null, $where, $problems);

        return $problems;
    }

    private static function walk(array $nodes, ?array $parent, string $where, array &$problems): void
    {
        foreach ($nodes as $node) {
            $s = $node['settings'] ?? [];
            $label = trim($where.' '.$node['type'].' '.$node['id']);
            $hidden = ! empty($s['hide_mobile']) && ! empty($s['hide_tablet']);

            // 1. Textes trop grands : une grande taille exige une valeur pour la tablette et le mobile
            //    (sauf un texte décoratif dans un cadre qui le coupe exprès : nom géant d'un pied de page).
            //    Un texte de quatre caractères au plus (« 404 », numéro d'étape) tient toujours sur l'écran.
            $clipped = ($parent['settings']['overflow'] ?? null) === 'hidden';
            $short = isset($s['text']) && is_string($s['text']) && mb_strlen(trim($s['text'])) <= 4;
            foreach ($clipped || $short ? [] : self::TEXT_SIZES as $key) {
                foreach (self::MAX_TEXT as $device => $max) {
                    $value = ElementStyle::at($s, $key, $device);
                    if (is_int($value) && $value > $max && ! ($device === 'mobile' && ! empty($s['hide_mobile']))) {
                        $problems[] = "{$label} : {$key} de {$value} px sur {$device} (maximum {$max}, ajouter {$key}_{$device})";
                    }
                }
            }

            // 6. Le fond d'une icône (icon_box) est une marge autour d'elle, pas sa taille : 42 donnait un rond de 102 px.
            if (isset($s['icon_box']) && is_int($s['icon_box']) && $s['icon_box'] > 30) {
                $problems[] = "{$label} : icon_box de {$s['icon_box']} px (marge autour de l'icône, pas sa taille)";
            }

            if ($node['type'] === 'container' && ! $hidden) {
                $children = $node['children'] ?? [];
                $row = str_starts_with((string) ($s['direction'] ?? 'column'), 'row');

                // 2. Une ligne de plusieurs éléments dit ce qu'elle devient sur mobile : colonne, retour
                //    à la ligne, ou ligne voulue (logo et menu), écrite explicitement.
                if ($row && count($children) >= 2 && empty($s['hide_mobile'])
                    && ! isset($s['direction_mobile']) && ! isset($s['direction_tablet']) && ElementStyle::at($s, 'wrap', 'mobile') !== 'wrap') {
                    $problems[] = "{$label} : ligne de ".count($children).' éléments sans réglage mobile (direction_mobile ou wrap)';
                }

                // 3. Trois colonnes ou plus ne restent pas côte à côte sur une tablette de 800 px.
                if (str_starts_with((string) (ElementStyle::at($s, 'direction', 'tablet') ?? 'column'), 'row') && empty($s['hide_tablet'])) {
                    $narrow = 0;
                    foreach ($children as $child) {
                        $width = ElementStyle::at($child['settings'] ?? [], 'width', 'tablet');
                        if (empty($child['settings']['hide_tablet']) && is_string($width) && str_ends_with($width, '%') && (float) $width < 40) {
                            $narrow++;
                        }
                    }
                    if ($narrow >= 3 && $narrow === count($children)) {
                        $problems[] = "{$label} : {$narrow} colonnes de moins de 40 % sur tablette (width_tablet ou direction_tablet)";
                    }
                }

                // 4. Marges verticales : jamais plus grandes sur un écran plus petit.
                $previous = null;
                foreach (['desktop' => 'padding', 'tablet' => 'padding_tablet', 'mobile' => 'padding_mobile'] as $device => $key) {
                    $current = [];
                    foreach (['t', 'b'] as $side) {
                        $value = null;
                        foreach (['padding', 'padding_tablet', 'padding_mobile'] as $k) {
                            if (isset($s[$k][$side])) {
                                $value = $s[$k][$side];
                            }
                            if ($k === $key) {
                                break;
                            }
                        }
                        if ($previous !== null && isset($previous[$side], $value) && $value > $previous[$side] + 4) {
                            $problems[] = "{$label} : marge {$side} de {$value} px sur {$device}, plus grande que sur l'écran plus large ({$previous[$side]} px)";
                        }
                        $current[$side] = $value;
                    }
                    $previous = $current;
                }

                // 5. Marges latérales de plus de 60 px : une valeur mobile (390 px de large).
                foreach (['r', 'l'] as $side) {
                    $value = ElementStyle::at(array_map(fn ($v) => is_array($v) ? ($v[$side] ?? null) : null, array_intersect_key($s, array_flip(['padding', 'padding_tablet', 'padding_mobile']))), 'padding', 'mobile');
                    if (is_int($value) && $value > 60) {
                        $problems[] = "{$label} : marge latérale de {$value} px sur mobile";
                    }
                }

                self::walk($children, $node, $where, $problems);
            }
        }
    }
}
