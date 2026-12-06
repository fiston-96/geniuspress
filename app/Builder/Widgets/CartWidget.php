<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Cart;
use App\Site\Permalinks;

/** Lien vers le panier avec le nombre d'articles (en-tête du site) ; site.js le tient à jour. */
class CartWidget extends ShopWidget
{
    /** Icône (Lucide « shopping-bag »). */
    public const ICON = '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>';

    public function type(): string { return 'cart'; }

    public function label(): string { return __('Panier'); }

    public function rules(): array
    {
        return [
            'label' => 'string:40',
            'show_label' => 'bool',
            'size' => 'int:14:48',
            'align' => 'enum:left,center,right@r',
            'color' => 'color@h',
            'badge_color' => 'color',
        ];
    }

    public function translatable(): array { return ['label']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        if (! $this->open()) {
            return '';
        }
        $locale = $this->locale($ctx);
        $ctx->responsive($id, $s, 'align', fn ($v) => ['text-align' => $v]);
        $ctx->rule($id, [
            '--gp-cart-color' => $s['color'] ?? null,
            '--gp-cart-size' => isset($s['size']) ? $s['size'].'px' : null,
            '--gp-cart-badge' => $s['badge_color'] ?? null,
        ], false, ' .gp-shop-cartlink');
        $ctx->rule($id, ['--gp-cart-color' => $s['color_hover'] ?? null], false, ' .gp-shop-cartlink:hover');

        $label = trim((string) ($s['label'] ?? '')) ?: __('Panier', [], $locale);
        $count = Cart::count();

        return '<a class="gp-shop-cartlink" href="'.e(Permalinks::cart($locale)).'" aria-label="'.e(__('Panier (:count article(s))', ['count' => $count], $locale)).'">'
            .'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.self::ICON.'</svg>'
            .'<span class="gp-shop-cartlink__count" data-gp-cart-count data-count="'.$count.'">'.$count.'</span>'
            .(($s['show_label'] ?? false) ? '<span>'.e($label).'</span>' : '').'</a>';
    }
}
