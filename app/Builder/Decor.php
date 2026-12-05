<?php

namespace App\Builder;

/**
 * Formes décoratives du widget « decor » (resources/builder/decor.json, partagé avec le builder).
 * Chaque forme : une boîte SVG (viewBox) et son tracé, où « FILL » devient la couleur ou le dégradé.
 */
class Decor
{
    private static ?array $shapes = null;

    /** @return array<string, array{box: string, svg: string}> */
    public static function shapes(): array
    {
        if (self::$shapes === null) {
            $all = json_decode((string) file_get_contents(resource_path('builder/decor.json')), true) ?: [];
            unset($all['_doc']);
            self::$shapes = $all;
        }

        return self::$shapes;
    }

    public static function names(): array
    {
        return array_keys(self::shapes());
    }

    /**
     * SVG de la forme, peinte avec la couleur du texte (currentColor) ou, avec $gradientId, un
     * dégradé entre les variables CSS --gp-deco-from et --gp-deco-to (couleurs globales comprises).
     */
    public static function svg(string $name, ?string $gradientId = null): string
    {
        $shape = self::shapes()[$name] ?? null;
        if (! $shape) {
            return '';
        }
        $defs = '';
        $fill = 'currentColor';
        if ($gradientId) {
            $defs = '<defs><linearGradient id="'.e($gradientId).'" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color:var(--gp-deco-from)"/><stop offset="1" style="stop-color:var(--gp-deco-to)"/></linearGradient></defs>';
            $fill = 'url(#'.e($gradientId).')';
        }

        return '<svg viewBox="'.e($shape['box']).'" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">'.$defs.str_replace('FILL', $fill, $shape['svg']).'</svg>';
    }
}
