<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Catalog;

/** Bouton d'achat d'un produit choisi (avec son prix) : ajoute au panier, n'importe où sur le site. */
class BuyButtonWidget extends ShopWidget
{
    public function type(): string { return 'buy-button'; }

    public function label(): string { return __('Bouton d’achat'); }

    public function rules(): array
    {
        return [
            'product' => 'int:0:2147483647',
            'text' => 'string:60',
            'show_price' => 'bool',
            'size' => 'enum:sm,md,lg',
            'align' => 'enum:left,center,right@r',
            'bg_color' => 'color@h',
            'text_color' => 'color@h',
            'border_radius' => 'int:0:60',
        ];
    }

    public function translatable(): array { return ['text']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        if (! $this->open() || empty($s['product'])) {
            return '';
        }
        $product = Catalog::query()->find((int) $s['product']);
        if (! $product) {
            return '';
        }
        $locale = $this->locale($ctx);
        $card = Catalog::card($product);
        $ctx->responsive($id, $s, 'align', fn ($v) => ['justify-content' => ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$v] ?? null], ' .gp-shop-buybtn');
        $ctx->rule($id, ['background' => $s['bg_color'] ?? null, 'border-color' => $s['bg_color'] ?? null, 'color' => $s['text_color'] ?? null,
            'border-radius' => isset($s['border_radius']) ? $s['border_radius'].'px' : null], false, ' .gp-shop-buybtn .gp-btn');
        $ctx->rule($id, ['background' => $s['bg_color_hover'] ?? null, 'border-color' => $s['bg_color_hover'] ?? null, 'color' => $s['text_color_hover'] ?? null], false, ' .gp-shop-buybtn .gp-btn:hover');

        $text = trim((string) ($s['text'] ?? '')) ?: __('Acheter', [], $locale);
        if (($s['show_price'] ?? true) !== false) {
            $text .= ' · '.$card['price'];
        }
        $class = 'gp-btn gp-btn-'.($s['size'] ?? 'md');
        if (! $card['in_stock']) {
            return '<div class="gp-shop-buybtn"><span class="'.e($class).'" aria-disabled="true" style="opacity:.55">'.e(__('Épuisé', [], $locale)).'</span></div>';
        }
        if ($card['has_variants']) {
            return '<div class="gp-shop-buybtn"><a class="'.e($class).'" href="'.e($card['url']).'">'.e($text).'</a></div>';
        }

        return $this->addForm($product->id, $locale, $text, $class);
    }
}
