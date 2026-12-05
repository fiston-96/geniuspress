<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/**
 * Parallaxe à couches : des images (PNG détourés, illustrations) posées les unes sur les autres,
 * qui bougent à des vitesses différentes au défilement et/ou avec la souris (site.js,
 * [data-gp-layers]). Profondeur négative : la couche part dans l'autre sens. Mouvement réduit : immobile.
 */
class ParallaxLayersWidget extends Widget
{
    public function type(): string { return 'parallax-layers'; }

    public function label(): string { return __('Parallaxe à couches'); }

    public function rules(): array
    {
        return [
            'layers' => 'list:8:url=url;media_id=int:0:2147483647;depth=int:-100:100;x=int:0:100;y=int:0:100;width=int:5:150',
            'trigger' => 'enum:scroll,mouse,both',
            'height' => 'int:120:1400@r',
            'bg_color' => 'color',
            'radius' => 'int:0:60',
            'alt' => 'string:200',
        ];
    }

    public function translatable(): array { return ['alt']; }

    public function aiExcluded(): array { return ['layers']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $layers = [];
        foreach ($s['layers'] ?? [] as $layer) {
            $src = $ctx->media($layer['media_id'] ?? null)?->url ?? ($layer['url'] ?? null);
            if ($src) {
                $layers[] = ['src' => $src] + $layer;
            }
        }
        if (! $layers) {
            return '';
        }
        $ctx->responsive($id, $s + ['height' => 480], 'height', fn ($v) => ['height' => $v.'px'], ' .gp-layers');
        $ctx->rule($id, ['background' => $s['bg_color'] ?? null, 'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-layers');

        $alt = trim((string) ($s['alt'] ?? ''));
        $html = '<div class="gp-layers" data-gp-layers="'.e($s['trigger'] ?? 'scroll').'"'.($alt !== '' ? ' role="img" aria-label="'.e($alt).'"' : ' aria-hidden="true"').'>';
        foreach ($layers as $i => $layer) {
            // Nombres seulement (règles int) : le style en ligne ne peut rien contenir d'autre.
            $style = 'left:'.($layer['x'] ?? 50).'%;top:'.($layer['y'] ?? 50).'%;width:'.($layer['width'] ?? 60).'%;--d:'.($layer['depth'] ?? ($i * 20)).';z-index:'.($i + 1);
            $html .= '<img class="gp-layers__item" src="'.e($layer['src']).'" alt="" style="'.$style.'" loading="lazy" decoding="async" draggable="false">';
        }

        return $html.'</div>';
    }
}
