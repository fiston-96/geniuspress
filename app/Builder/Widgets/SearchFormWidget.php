<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Commerce\Online\Storefront;
use App\Site\Permalinks;

/** Formulaire de recherche dans les articles du site, ou dans les produits de la boutique en ligne. */
class SearchFormWidget extends ThemeWidget
{
    public function type(): string { return 'search-form'; }

    public function label(): string { return __('Recherche'); }

    public function rules(): array
    {
        return [
            'scope' => 'enum:posts,shop',
            'placeholder' => 'string:80',
            'button_text' => 'string:40',
            'button_color' => 'color',
            'radius' => 'int:0:40',
        ];
    }

    public function translatable(): array { return ['placeholder', 'button_text']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $locale = $this->locale($ctx);
        $ctx->rule($id, ['background' => $s['button_color'] ?? null], false, ' button');
        if (isset($s['radius'])) {
            $ctx->rule($id, ['border-radius' => $s['radius'].'px'], false, ' input');
            $ctx->rule($id, ['border-radius' => $s['radius'].'px'], false, ' button');
        }
        $label = __('Rechercher', [], $locale);

        // Boutique fermée : la recherche porte sur les articles, plutôt que de mener à une page introuvable.
        $shop = ($s['scope'] ?? 'posts') === 'shop' && Storefront::open();
        $action = $shop ? Permalinks::shop($locale) : Permalinks::search($locale);
        $value = $shop ? ($ctx->site?->shop['search'] ?? '') : ($ctx->site?->search ?? '');
        $hint = $shop ? __('Rechercher un produit', [], $locale) : __('Rechercher dans le site…', [], $locale);

        return '<form class="gp-search-form" role="search" action="'.e($action).'" method="get">'
            .'<label class="gp-sr-only" for="s-'.e($id).'">'.e($label).'</label>'
            .'<input id="s-'.e($id).'" type="search" name="'.($shop ? 'q' : 's').'" value="'.e($value).'" placeholder="'.e($s['placeholder'] ?? $hint).'" maxlength="100" required>'
            .'<button type="submit">'.e($s['button_text'] ?? $label).'</button></form>';
    }
}
