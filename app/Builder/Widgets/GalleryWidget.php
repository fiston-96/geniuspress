<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use Illuminate\Support\Str;

/**
 * Grille ou mosaïque de photos, avec agrandissement au clic et, si les photos ont une
 * catégorie, des filtres (site.js : [data-gp-lightbox], [data-gp-filters]).
 */
class GalleryWidget extends Widget
{
    public function type(): string { return 'gallery'; }

    public function label(): string { return __('Galerie'); }

    public function rules(): array
    {
        return [
            'images' => 'list:60:url=url;media_id=int:0:2147483647;alt=string:300;caption=string:300;category=string:60',
            'layout' => 'enum:grid,masonry',
            'filters' => 'bool',
            'all_label' => 'string:40',
            'columns' => 'int:1:8@r',
            'gap' => 'int:0:80',
            'ratio' => 'enum:auto,1:1,4:3,3:2,16:9,3:4',
            'radius' => 'int:0:100',
            'lightbox' => 'bool',
            'captions' => 'bool',
        ];
    }

    public function translatable(): array { return ['images.*.alt', 'images.*.caption', 'images.*.category', 'all_label']; }

    public function aiExcluded(): array { return ['images']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $images = array_values(array_filter(array_map(function ($img) use ($ctx) {
            $media = $ctx->media($img['media_id'] ?? null);
            $src = $media?->url ?? ($img['url'] ?? null);

            $category = trim((string) ($img['category'] ?? ''));

            return $src ? ['src' => $src, 'alt' => $img['alt'] ?? $media?->alt ?? '', 'caption' => $img['caption'] ?? null, 'category' => $category] : null;
        }, $s['images'] ?? [])));
        if (! $images) {
            return '';
        }

        // Mosaïque : colonnes de photos à leur format d'origine, les unes sous les autres.
        $masonry = ($s['layout'] ?? 'grid') === 'masonry';
        $gap = ($s['gap'] ?? 12).'px';
        $columns = fn ($n) => $masonry ? ['column-count' => (string) $n] : ['grid-template-columns' => 'repeat('.$n.', minmax(0, 1fr))'];
        $ctx->rule($id, $columns($s['columns'] ?? 3) + ($masonry ? ['column-gap' => $gap] : ['gap' => $gap]), false, ' .gp-gallery__grid');
        foreach (['tablet', 'mobile'] as $device) {
            if (isset($s['columns_'.$device])) {
                $ctx->rule($id, $columns($s['columns_'.$device]), $device, ' .gp-gallery__grid');
            }
        }
        if ($masonry) {
            $ctx->rule($id, ['margin-bottom' => $gap], false, ' .gp-gallery__grid figure');
        }
        $ctx->rule($id, [
            // « auto » = format d'origine des photos (annule le carré par défaut).
            'aspect-ratio' => $masonry || ($s['ratio'] ?? '1:1') === 'auto' ? 'auto' : str_replace(':', ' / ', $s['ratio'] ?? '1:1'),
            'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null,
        ], false, ' .gp-gallery__grid img');

        // Filtres : une catégorie au moins, sinon rien à filtrer. Sans script, ils restent cachés.
        $categories = array_values(array_unique(array_filter(array_column($images, 'category'))));
        $filters = ! empty($s['filters']) && $categories;
        $locale = $ctx->site?->locale ?? app()->getLocale();
        $html = '';
        if ($filters) {
            $html .= '<div class="gp-gallery__filters" role="group" aria-label="'.e(__('Filtrer les photos', [], $locale)).'" data-gp-filters="gp-'.e($id).'" hidden>'
                .'<button type="button" aria-pressed="true" data-filter="">'.e(trim((string) ($s['all_label'] ?? '')) ?: __('Tout', [], $locale)).'</button>';
            foreach ($categories as $category) {
                $html .= '<button type="button" aria-pressed="false" data-filter="'.e(Str::slug($category)).'">'.e($category).'</button>';
            }
            $html .= '</div>';
        }

        $lightbox = $s['lightbox'] ?? true;
        $html .= '<div class="gp-gallery__grid'.($masonry ? ' gp-gallery__grid--masonry' : '').'"'.($lightbox ? ' data-gp-lightbox' : '').'>';
        foreach ($images as $img) {
            $tag = '<img src="'.e($img['src']).'" alt="'.e($img['alt']).'" loading="lazy" decoding="async">';
            $tag = $lightbox ? '<a href="'.e($img['src']).'">'.$tag.'</a>' : $tag;
            $caption = ! empty($s['captions']) && $img['caption'] ? '<figcaption>'.e($img['caption']).'</figcaption>' : '';
            $cat = $filters && $img['category'] !== '' ? ' data-category="'.e(Str::slug($img['category'])).'"' : '';
            $html .= "<figure{$cat}>{$tag}{$caption}</figure>";
        }

        return $html.'</div>';
    }
}
