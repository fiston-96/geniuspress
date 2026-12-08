<?php

namespace App\Site;

use App\Models\Post;
use App\Models\Setting;
use App\Models\Term;

/**
 * Adresses publiques des articles et des archives.
 *
 *   /blog                         liste des articles (ou la page dont l'adresse est « blog »)
 *   /blog/mon-article             article
 *   /blog/categorie/actualites    catégorie (« category » en anglais)
 *   /blog/etiquette/sante         étiquette (« tag » en anglais)
 *   /blog/rss                     flux RSS
 *   /?s=mot                       recherche
 *
 * Dans les autres langues que la langue principale, tout est préfixé : /en/blog/…
 * L'adresse du blog (« blog ») se règle par langue dans le réglage « blog ».
 */
final class Permalinks
{
    /** Racine des adresses (démonstration d'un modèle : /catalogue/{modèle}) ; null = le site. */
    private static ?string $root = null;

    public static function useRoot(?string $root): void
    {
        self::$root = $root ? rtrim($root, '/') : null;
    }

    private static function url(string $path): string
    {
        return self::$root !== null ? self::$root.($path === '' || $path === '/' ? '' : '/'.ltrim($path, '/')) : url($path);
    }

    /** Mots des archives, par langue (anglais par défaut). */
    private const WORDS = [
        'fr' => ['category' => 'categorie', 'tag' => 'etiquette', 'shop' => 'boutique', 'cart' => 'panier', 'checkout' => 'commande', 'favorites' => 'favoris', 'compare' => 'comparer'],
        'en' => ['category' => 'category', 'tag' => 'tag', 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'favorites' => 'favorites', 'compare' => 'compare'],
    ];

    public static function defaultLocale(): string
    {
        return ((array) Setting::read('locales', ['fr']))[0] ?? 'fr';
    }

    /** « » pour la langue principale, « en/ » pour les autres. */
    public static function prefix(string $locale): string
    {
        return $locale === self::defaultLocale() ? '' : $locale.'/';
    }

    public static function blogBase(string $locale): string
    {
        $base = ((array) Setting::read('blog'))['locales'][$locale]['base'] ?? null;

        return is_string($base) && $base !== '' ? $base : 'blog';
    }

    public static function blogTitle(string $locale): string
    {
        $title = ((array) Setting::read('blog'))['locales'][$locale]['title'] ?? null;

        return is_string($title) && $title !== '' ? $title : 'Blog';
    }

    public static function perPage(): int
    {
        return max(1, min(48, (int) (((array) Setting::read('blog'))['per_page'] ?? 9)));
    }

    /** Mot d'adresse : « categorie », « etiquette », « boutique », « panier », « commande »… */
    public static function word(string $locale, string $taxonomy): string
    {
        return (self::WORDS[$locale] ?? self::WORDS['en'])[$taxonomy];
    }

    public static function blog(string $locale): string
    {
        return self::url(self::prefix($locale).self::blogBase($locale));
    }

    public static function post(Post $post): string
    {
        return self::url(self::prefix($post->locale).self::blogBase($post->locale).'/'.$post->slug);
    }

    public static function term(Term $term): string
    {
        return self::url(self::prefix($term->locale).self::blogBase($term->locale).'/'.self::word($term->locale, $term->taxonomy).'/'.$term->slug);
    }

    public static function feed(string $locale): string
    {
        return self::url(self::prefix($locale).self::blogBase($locale).'/rss');
    }

    public static function search(string $locale, ?string $query = null): string
    {
        $home = self::url(rtrim(self::prefix($locale), '/') ?: '/');

        return $query === null ? $home : $home.'?'.http_build_query(['s' => $query]);
    }

    /** Boutique en ligne : /boutique, /boutique/{produit}, /boutique/categorie/{slug}, /panier, /commande. */
    public static function shop(?string $locale = null, array $query = []): string
    {
        $locale ??= self::defaultLocale();
        $url = self::url(self::prefix($locale).self::word($locale, 'shop'));

        return $query ? $url.'?'.http_build_query($query) : $url;
    }

    public static function product(\App\Commerce\Models\Product $product, ?string $locale = null): string
    {
        $locale ??= self::defaultLocale();
        $slug = $product->parent_id ? ($product->parent?->slug ?? $product->slug) : $product->slug;
        $url = self::url(self::prefix($locale).self::word($locale, 'shop').'/'.$slug);

        return $product->parent_id ? $url.'?'.http_build_query(['variante' => $product->id]) : $url;
    }

    public static function shopCategory(\App\Commerce\Models\Category $category, ?string $locale = null): string
    {
        $locale ??= self::defaultLocale();

        return self::url(self::prefix($locale).self::word($locale, 'shop').'/'.self::word($locale, 'category').'/'.$category->slug);
    }

    /** Favoris ou comparaison du visiteur (App\Commerce\Online\Lists). */
    public static function shopList(string $list, ?string $locale = null): string
    {
        $locale ??= self::defaultLocale();

        return self::url(self::prefix($locale).self::word($locale, 'shop').'/'.self::word($locale, $list));
    }

    public static function cart(?string $locale = null): string
    {
        $locale ??= self::defaultLocale();

        return self::url(self::prefix($locale).self::word($locale, 'cart'));
    }

    public static function checkout(?string $locale = null): string
    {
        $locale ??= self::defaultLocale();

        return self::url(self::prefix($locale).self::word($locale, 'checkout'));
    }

    public static function order(\App\Commerce\Models\Order $order): string
    {
        return self::url(self::prefix($order->locale).self::word($order->locale, 'checkout').'/'.$order->token);
    }

    public static function home(string $locale): string
    {
        return self::url(rtrim(self::prefix($locale), '/') ?: '/');
    }
}
