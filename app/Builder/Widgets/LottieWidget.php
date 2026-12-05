<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/**
 * Animation Lottie (fichier .json de la médiathèque ou adresse https) : jouée par site.js
 * ([data-gp-lottie]) avec le lecteur léger de lottie-web, chargé seulement sur les pages
 * qui en contiennent. Le lecteur léger n'exécute aucune expression : un fichier piégé ne lance rien.
 */
class LottieWidget extends Widget
{
    public function type(): string { return 'lottie'; }

    public function label(): string { return __('Animation Lottie'); }

    public function rules(): array
    {
        return [
            'url' => 'url',
            'media_id' => 'int:0:2147483647',
            'alt' => 'string:200',
            'trigger' => 'enum:view,load,hover,click',
            'loop' => 'bool',
            'speed' => 'int:25:300',
            'max_width' => 'int:40:1600@r',
            'align' => 'enum:left,center,right@r',
            'link' => 'url',
        ];
    }

    public function translatable(): array { return ['alt']; }

    public function aiExcluded(): array { return ['url', 'media_id', 'link']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $src = $ctx->media($s['media_id'] ?? null)?->url ?? ($s['url'] ?? null);
        if (! $src) {
            return '';
        }
        $ctx->responsive($id, $s, 'align', fn ($v) => ['justify-content' => ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$v]], ' .gp-lottie-wrap');
        $ctx->responsive($id, $s, 'max_width', fn ($v) => ['max-width' => $v.'px'], ' .gp-lottie');

        $alt = trim((string) ($s['alt'] ?? ''));
        $player = '<div class="gp-lottie" data-gp-lottie data-src="'.e($src).'" data-trigger="'.e($s['trigger'] ?? 'view').'"'
            .' data-loop="'.(($s['loop'] ?? true) ? '1' : '0').'" data-speed="'.round(($s['speed'] ?? 100) / 100, 2).'"'
            .($alt !== '' ? ' role="img" aria-label="'.e($alt).'"' : ' aria-hidden="true"').'></div>';
        if (! empty($s['link'])) {
            $player = '<a class="gp-lottie-link" href="'.e($s['link']).'"'.($alt === '' ? '' : ' aria-label="'.e($alt).'"').'>'.$player.'</a>';
        }

        return '<div class="gp-lottie-wrap">'.$player.'</div>';
    }
}
