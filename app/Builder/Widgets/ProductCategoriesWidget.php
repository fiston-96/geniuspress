<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Catalog;
use App\Site\Permalinks;

/** Catégories de la boutique en ligne : tuiles avec image, vers la page de chaque catégorie. */
class ProductCategoriesWidget extends ShopWidget
{
    public function type(): string { return 'product-categories'; }

    public function label(): string { return __('Catégories de produits'); }

    public function rules(): array
    {
        return [
            'count' => 'int:1:24',
            'columns' => 'int:1:6@r',
            'gap' => 'int:0:80',
            'ratio' => 'enum:1:1,4:3,3:4,16:9',
            'radius' => 'int:0:40',
        ];
    }

    public function aiHint(): ?string
    {
        return 'Tiles of the online shop categories (count 4, columns 4). Use it under a shop hero.';
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        if (! $this->open()) {
            return '';
        }
        $categories = Catalog::categories()->load('media')->whereNull('parent_id')->take((int) ($s['count'] ?? 8));
        if ($categories->isEmpty()) {
            return '';
        }
        $locale = $this->locale($ctx);
        $this->columns($ctx, $id, $s, ' .gp-shop-cats-grid', 4, 3, 2);
        $ctx->rule($id, [
            '--gp-shop-gap' => isset($s['gap']) ? $s['gap'].'px' : null,
            '--gp-shop-ratio' => str_replace(':', ' / ', $s['ratio'] ?? '4:3'),
            '--gp-shop-radius' => isset($s['radius']) ? $s['radius'].'px' : null,
        ], false, ' .gp-shop-cats-grid');

        $html = '<div class="gp-shop-cats-grid">';
        foreach ($categories as $category) {
            $html .= '<a class="gp-shop-cat" href="'.e(Permalinks::shopCategory($category, $locale)).'">'
                .($category->media?->url ? '<img src="'.e($category->media->url).'" alt="" loading="lazy">' : '')
                .'<span class="gp-shop-cat__label">'.e($category->name).'</span></a>';
        }

        return $html.'</div>';
    }
}
