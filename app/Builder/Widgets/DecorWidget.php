<?php

namespace App\Builder\Widgets;

use App\Builder\Decor;
use App\Builder\RenderContext;

/** Forme décorative (cercle, vague, points, tache…) : couleur ou dégradé, taille, rotation, opacité. */
class DecorWidget extends Widget
{
    public function type(): string { return 'decor'; }

    public function label(): string { return __('Forme décorative'); }

    public function rules(): array
    {
        return [
            'shape' => 'enum:'.implode(',', Decor::names()),
            'color' => 'color',
            'color_2' => 'color',
            'size' => 'int:8:1600@r',
            'rotate' => 'int:-180:180',
            'opacity' => 'int:5:100',
            'flip' => 'bool',
            'align' => 'enum:left,center,right@r',
        ];
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $shape = $s['shape'] ?? 'blob-1';
        $gradient = isset($s['color'], $s['color_2']);
        $ctx->responsive($id, $s, 'align', fn ($v) => ['justify-content' => ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$v]], ' .gp-deco');
        $ctx->responsive($id, $s, 'size', fn ($v) => ['width' => $v.'px'], ' .gp-deco svg');
        $transform = trim((! empty($s['rotate']) ? 'rotate('.$s['rotate'].'deg) ' : '').(! empty($s['flip']) ? 'scaleX(-1)' : ''));
        $ctx->rule($id, [
            'color' => $gradient ? null : ($s['color'] ?? null),
            'opacity' => isset($s['opacity']) ? (string) ($s['opacity'] / 100) : null,
            'transform' => $transform !== '' ? $transform : null,
        ], false, ' .gp-deco svg');
        if ($gradient) {
            $ctx->rule($id, ['--gp-deco-from' => $s['color'], '--gp-deco-to' => $s['color_2']], false, ' .gp-deco');
        }

        return '<div class="gp-deco">'.Decor::svg($shape, $gradient ? 'g-'.$id : null).'</div>';
    }
}
