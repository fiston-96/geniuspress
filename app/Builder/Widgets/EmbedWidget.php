<?php

namespace App\Builder\Widgets;

use App\Builder\Embeds;
use App\Builder\RenderContext;

/**
 * Intégration d'un service extérieur (Google Agenda, Forms, Calameo, Spotify, TikTok,
 * Facebook, PDF…) : seulement les services de App\Builder\Embeds, jamais de code libre.
 */
class EmbedWidget extends Widget
{
    public function type(): string { return 'embed'; }

    public function label(): string { return __('Intégration'); }

    public function rules(): array
    {
        return [
            'url' => 'url',
            'title' => 'string:200',
            'height' => 'int:80:2000@r',
            'radius' => 'int:0:60',
        ];
    }

    public function translatable(): array { return ['title']; }

    public function aiExcluded(): array { return ['url']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $embed = Embeds::resolve($s['url'] ?? null);
        if (! $embed) {
            return '';
        }
        $locale = $ctx->site?->locale ?? app()->getLocale();
        $fixed = isset($s['height']) || $embed['ratio'] === null;
        $ctx->rule($id, [
            'max-width' => $embed['max'] ? $embed['max'].'px' : null,
            'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null,
        ], false, ' .gp-embed');
        $ctx->rule($id, $fixed
            ? ['height' => ($s['height'] ?? $embed['height']).'px']
            : ['aspect-ratio' => str_replace(':', ' / ', $embed['ratio'])], false, ' .gp-embed iframe');
        foreach (['tablet', 'mobile'] as $device) {
            if (isset($s['height_'.$device])) {
                $ctx->rule($id, ['height' => $s['height_'.$device].'px', 'aspect-ratio' => 'auto'], $device, ' .gp-embed iframe');
            }
        }
        $title = trim((string) ($s['title'] ?? '')) ?: __('Contenu intégré', [], $locale);

        return '<div class="gp-embed gp-embed--'.e($embed['provider']).'"><iframe src="'.e($embed['src']).'" title="'.e($title).'" loading="lazy"'
            .' allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
    }
}
