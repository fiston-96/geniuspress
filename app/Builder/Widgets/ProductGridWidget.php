<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Models\Category;
use App\Commerce\Online\Catalog;
use App\Site\SiteContext;

/**
 * Grille de produits de la boutique en ligne. Source « current » : sur la page boutique, la liste
 * paginée (catégorie, recherche, tri) ; ailleurs, les derniers produits.
 */
class ProductGridWidget extends ShopWidget
{
    public function type(): string { return 'product-grid'; }

    public function label(): string { return __('Grille de produits'); }

    public function rules(): array
    {
        return [
            'source' => 'enum:current,latest,featured,category,selected',
            'category' => 'int:0:2147483647',
            'products' => 'list:24:id=int:1:2147483647',
            'count' => 'int:1:24',
            'columns' => 'int:1:6@r',
            'gap' => 'int:0:80',
            'style' => 'enum:shadow,border,flat',
            'ratio' => 'enum:1:1,4:3,3:4,16:9',
            'radius' => 'int:0:40',
            'show_category' => 'bool',
            'show_excerpt' => 'bool',
            'show_button' => 'bool',
            'button_text' => 'string:40',
            'pagination' => 'bool',
            'card_bg' => 'color',
            'price_color' => 'color',
        ];
    }

    public function translatable(): array { return ['button_text']; }

    public function aiHint(): ?string
    {
        return 'Grid of the online shop products (settings: source "latest" or "featured", count 8, columns 4). Use it on a shop home page.';
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        if (! $this->open()) {
            return '';
        }
        $locale = $this->locale($ctx);
        $source = $s['source'] ?? 'current';
        $count = (int) ($s['count'] ?? 8);
        $paginator = null;
        if ($source === 'current' && $ctx->site?->kind === SiteContext::SHOP && isset($ctx->site->shop['products'])) {
            $paginator = $ctx->site->shop['products'];
            $products = collect($paginator->items());
        } else {
            $query = Catalog::query()->with('category');
            match ($source) {
                'featured' => $query->where('featured', true)->orderByDesc('id'),
                'category' => $query->whereIn('category_id', Category::query()->where('parent_id', (int) ($s['category'] ?? 0))->pluck('id')->push((int) ($s['category'] ?? 0)))->orderByDesc('id'),
                'selected' => $query->whereIn('id', array_column($s['products'] ?? [], 'id')),
                default => $query->orderByDesc('featured')->orderByDesc('id'),
            };
            $products = $query->limit($source === 'selected' ? 24 : $count)->get();
            if ($source === 'selected') {
                $order = array_column($s['products'] ?? [], 'id');
                $products = $products->sortBy(fn ($p) => array_search($p->id, $order))->values();
            }
        }
        if ($products->isEmpty()) {
            return '';
        }

        $this->columns($ctx, $id, $s, ' .gp-shop-grid', 4, 3, 2);
        $ratio = str_replace(':', ' / ', $s['ratio'] ?? '1:1');
        $ctx->rule($id, [
            '--gp-shop-gap' => isset($s['gap']) ? $s['gap'].'px' : null,
            '--gp-shop-ratio' => $ratio,
            '--gp-shop-radius' => isset($s['radius']) ? $s['radius'].'px' : null,
            '--gp-shop-card-bg' => $s['card_bg'] ?? null,
            '--gp-shop-price' => $s['price_color'] ?? null,
        ], false, ' .gp-shop-grid');

        $options = [
            'style' => $s['style'] ?? 'shadow',
            'show_category' => ($s['show_category'] ?? true) !== false,
            'show_excerpt' => (bool) ($s['show_excerpt'] ?? false),
            'show_button' => ($s['show_button'] ?? true) !== false,
            'button_text' => trim((string) ($s['button_text'] ?? '')),
        ];
        $html = '<div class="gp-shop-grid">';
        foreach ($products as $product) {
            $html .= view('public.shop.partials.card', ['card' => Catalog::card($product), 'locale' => $locale, 'options' => $options])->render();
        }
        $html .= '</div>';
        if ($paginator && ($s['pagination'] ?? true) !== false && $paginator->hasPages()) {
            $html .= view('public.partials.pagination', ['paginator' => $paginator])->render();
        }

        return $html;
    }
}
