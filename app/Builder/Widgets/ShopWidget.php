<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Storefront;
use App\Site\Permalinks;

/**
 * Base des widgets de la boutique en ligne (grille de produits, catégories, fiche produit,
 * bouton d'achat, panier). Toujours enregistrés pour que le contenu ne soit jamais perdu ;
 * ils n'affichent rien tant que la vente en ligne est fermée.
 */
abstract class ShopWidget extends Widget
{
    protected function open(): bool
    {
        return Storefront::open();
    }

    protected function locale(RenderContext $ctx): string
    {
        return $ctx->site?->locale ?? Permalinks::defaultLocale();
    }

    /** Formulaire « ajouter au panier » (marche sans script ; site.js l'envoie sans recharger). */
    protected function addForm(int $productId, string $locale, string $text, string $class = 'gp-btn gp-btn-md', bool $quantity = false): string
    {
        return '<form class="gp-shop-buybtn" method="post" action="'.e(Storefront::cartAction()).'" data-gp-cart-form>'
            .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="action" value="add">'
            .'<input type="hidden" name="product" value="'.$productId.'">'
            .'<input type="hidden" name="locale" value="'.e($locale).'">'
            .($quantity ? '<label class="gp-shop-qty"><span class="gp-sr-only">'.e(__('Quantité', [], $locale)).'</span><input type="number" name="quantity" value="1" min="1" step="1" inputmode="numeric"></label>' : '<input type="hidden" name="quantity" value="1">')
            .'<button type="submit" class="'.e($class).'">'.e($text).'</button></form>';
    }

    /** Colonnes par appareil (variable CSS lue par .gp-shop-grid / .gp-shop-cats-grid). */
    protected function columns(RenderContext $ctx, string $id, array $s, string $scope, int $default, int $tablet, int $mobile): void
    {
        $cols = (int) ($s['columns'] ?? $default);
        $ctx->rule($id, ['--gp-shop-cols' => (string) $cols], false, $scope);
        $ctx->rule($id, ['--gp-shop-cols' => (string) ($s['columns_tablet'] ?? min($cols, $tablet))], 'tablet', $scope);
        $ctx->rule($id, ['--gp-shop-cols' => (string) ($s['columns_mobile'] ?? min($cols, $mobile))], 'mobile', $scope);
    }
}
