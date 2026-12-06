<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Catalog;

/** Fiche produit mise en avant : image, nom, prix, description, bouton d'achat. */
class ProductCardWidget extends ShopWidget
{
    public function type(): string { return 'product-card'; }

    public function label(): string { return __('Fiche produit'); }

    public function rules(): array
    {
        return [
            'product' => 'int:0:2147483647',
            'layout' => 'enum:side,stack',
            'show_description' => 'bool',
            'button_text' => 'string:40',
            'radius' => 'int:0:40',
            'title_size' => 'int:12:80@r',
        ];
    }

    public function translatable(): array { return ['button_text']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        if (! $this->open() || empty($s['product'])) {
            return '';
        }
        $product = Catalog::query()->with('category')->find((int) $s['product']);
        if (! $product) {
            return '';
        }
        $locale = $this->locale($ctx);
        $card = Catalog::card($product);
        $ctx->rule($id, ['--gp-shop-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-shop-feature');
        $ctx->responsive($id, $s, 'title_size', fn ($v) => ['font-size' => $v.'px'], ' .gp-shop-feature__title');

        $button = trim((string) ($s['button_text'] ?? '')) ?: __('Ajouter au panier', [], $locale);
        $action = ! $card['in_stock']
            ? '<p class="gp-shop-stock is-out">'.e(__('Épuisé', [], $locale)).'</p>'
            : ($card['has_variants']
                ? '<a class="gp-btn gp-btn-md" href="'.e($card['url']).'">'.e(__('Choisir', [], $locale)).'</a>'
                : $this->addForm($product->id, $locale, $button, 'gp-btn gp-btn-md', true));

        return '<div class="gp-shop-feature'.(($s['layout'] ?? 'side') === 'stack' ? ' gp-shop-feature--stack' : '').'">'
            .'<a class="gp-shop-feature__media" href="'.e($card['url']).'" tabindex="-1" aria-hidden="true">'
            .($card['image'] ? '<img src="'.e($card['image']).'" alt="" loading="lazy">' : '<span class="gp-shop-card__placeholder"></span>').'</a>'
            .'<div class="gp-shop-feature__body">'
            .($card['category'] ? '<p class="gp-shop-card__category">'.e($card['category']).'</p>' : '')
            .'<h3 class="gp-shop-feature__title"><a href="'.e($card['url']).'">'.e($card['name']).'</a></h3>'
            .'<p class="gp-shop-price gp-shop-price--lg">'.($card['from'] ? '<span class="gp-shop-price__from">'.e(__('À partir de', [], $locale)).'</span>' : '')
            .'<span class="gp-shop-price__now">'.e($card['price']).'</span>'.($card['compare'] ? '<del class="gp-shop-price__was">'.e($card['compare']).'</del>' : '').'</p>'
            .(($s['show_description'] ?? true) !== false && $card['excerpt'] ? '<p class="gp-shop-feature__text">'.e($card['excerpt']).'</p>' : '')
            .$action.'</div></div>';
    }
}
