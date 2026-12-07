<?php

namespace App\Templates;

use App\Templates\Kit as K;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Boutiques en ligne des modèles : produits de démonstration (shop()) et blocs qui les montrent
 * (grilles, catégories, produit vedette, look à acheter…). Un pack déclare d'abord sa boutique,
 * puis désigne ses produits et catégories par leur clé ; les numéros sont les mêmes en français
 * et en anglais. Voir TemplateBuilder (shop.json), DemoShop et App\Transfer\ShopImporter.
 */
final class ShopBlocks
{
    private const NONE = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

    private static string $lang = 'fr';

    /** @var array<string, int> */
    private static array $products = [];

    /** @var array<string, array{0: int, 1: string}> clé → [numéro, adresse] */
    private static array $categories = [];

    // ─── Produits de démonstration ──────────────────────────────────────

    /**
     * Boutique d'un pack dans une langue. $d :
     *  - categories [clé => [nom, description, photo]] ;
     *  - products [clé => [nom, catégorie, prix, description, photo, options]] ; options facultatives :
     *    compare (prix barré), featured, gallery [photos], options [nom => [valeurs]], prices [valeur => prix] ;
     *  - delivery [[nom, frais, gratuit dès, précision]], pickup [nom, adresse] ;
     *  - ratio (forme des photos sur les pages de la boutique : 1:1, 4:3, 3:4), prefix (références).
     *
     * Prix en euros en français, en dollars en anglais. Une photo est [emplacement, icône, texte alternatif].
     */
    public static function shop(Theme $t, string $lang, array $d): array
    {
        self::$lang = $lang;
        self::$products = self::$categories = [];
        $categories = [];
        foreach ($d['categories'] as $key => [$name, $description, $photo]) {
            $id = count($categories) + 1;
            self::$categories[$key] = [$id, Str::slug($name)];
            $categories[] = ['id' => $id, 'name' => $name, 'slug' => Str::slug($name), 'description' => $description, 'media_id' => K::photoFields(...$photo)['media_id']];
        }
        $products = [];
        foreach ($d['products'] as $key => $p) {
            [$name, $category, $price, $description, $photo] = $p;
            $o = $p[5] ?? [];
            $id = count($products) + 1;
            self::$products[$key] = $id;
            $products[] = array_filter([
                'id' => $id,
                'category_id' => self::category($category),
                'name' => $name,
                'slug' => Str::slug($name),
                'sku' => ($d['prefix'] ?? 'REF').'-'.str_pad((string) $id, 3, '0', STR_PAD_LEFT),
                'price' => $price,
                'compare_price' => $o['compare'] ?? null,
                'description' => $description,
                'media_id' => K::photoFields(...$photo)['media_id'],
                'gallery' => array_map(fn ($g) => K::photoFields(...$g)['media_id'], $o['gallery'] ?? []),
                'featured' => $o['featured'] ?? false,
                'options' => array_map(fn ($name, $values) => ['name' => $name, 'values' => $values], array_keys($o['options'] ?? []), $o['options'] ?? []),
                'prices' => $o['prices'] ?? [],
            ], fn ($v) => $v !== null && $v !== [] && $v !== false);
        }

        return [
            'currency' => $lang === 'fr' ? 'EUR' : 'USD',
            'categories' => $categories,
            'products' => $products,
            'delivery_methods' => array_map(fn ($m) => ['name' => $m[0], 'fee' => $m[1], 'free_over' => $m[2] ?? 0, 'note' => $m[3] ?? ''], $d['delivery'] ?? []),
            'pickup' => isset($d['pickup']) ? ['name' => $d['pickup'][0], 'address' => $d['pickup'][1]] : null,
            'look' => ['style' => self::style($t), 'ratio' => $d['ratio'] ?? '1:1', 'radius' => min(28, $t->radius)],
        ];
    }

    public static function product(string $key): int
    {
        return self::$products[$key] ?? throw new InvalidArgumentException("Produit de démonstration inconnu : {$key}");
    }

    public static function category(string $key): int
    {
        return self::$categories[$key][0] ?? throw new InvalidArgumentException("Catégorie de démonstration inconnue : {$key}");
    }

    /** Adresse de la boutique, ou d'une de ses catégories (sans préfixe de langue, ajouté par TemplateBuilder). */
    public static function url(?string $category = null): string
    {
        $fr = self::$lang === 'fr';
        $base = $fr ? '/boutique' : '/shop';
        if ($category === null) {
            return $base;
        }
        self::category($category);

        return $base.($fr ? '/categorie/' : '/category/').self::$categories[$category][1];
    }

    /** Adresses valables d'une boutique (contrôle des liens d'un pack). @return list<string> */
    public static function paths(string $lang, array $shop): array
    {
        [$base, $word] = $lang === 'fr' ? ['/boutique', 'categorie'] : ['/shop', 'category'];

        return [$base, $lang === 'fr' ? '/panier' : '/cart',
            ...array_map(fn ($c) => $base.'/'.$word.'/'.$c['slug'], $shop['categories']),
            ...array_map(fn ($p) => $base.'/'.$p['slug'], $shop['products'])];
    }

    // ─── Éléments communs ───────────────────────────────────────────────

    private static function corners(int $r): array
    {
        return ['t' => $r, 'r' => $r, 'b' => $r, 'l' => $r];
    }

    private static function style(Theme $t): string
    {
        return ['shadow' => 'shadow', 'border' => 'border'][$t->cards] ?? 'flat';
    }

    private static function bg(string $tone): array
    {
        return match ($tone) {
            'light' => ['background_color' => 'global:clair'],
            'dark' => ['background_color' => 'global:secondary', 'text_color' => '#ffffff'],
            'primary' => ['background_color' => 'global:primary', 'text_color' => '#ffffff'],
            'accent' => ['background_color' => 'global:accent', 'text_color' => 'global:secondary'],
            default => ['background_color' => '#ffffff'],
        };
    }

    private static function dark(string $tone): bool
    {
        return in_array($tone, ['dark', 'primary'], true);
    }

    /** Titre de section ; avec $d['more'] [texte, lien], un bouton discret est aligné à droite sur la même ligne. */
    private static function title(Theme $t, array $d, bool $dark = false): ?array
    {
        if (empty($d['title'])) {
            return null;
        }
        $more = $d['more'] ?? null;
        $align = $more ? 'left' : ($d['align'] ?? 'center');
        $size = $d['title_size'] ?? 40;
        $head = K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : (($d['bg'] ?? null) === 'accent' ? 'global:secondary' : 'global:primary')]) : null,
            K::h($d['title'], 'h2', ['align' => $align, 'font_size' => $size, 'font_size_tablet' => min(34, $size), 'font_size_mobile' => min(28, $size), 'font_weight' => $d['weight'] ?? '700', 'line_height' => '1.15']),
            ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 17, 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux', 'line_height' => '1.65']) : null,
        ], ['gap' => 10, 'padding' => self::NONE] + ($more ? ['width' => '70%', 'width_mobile' => '100%'] : ($align === 'center' ? ['content_width' => 'boxed', 'max_width' => 720] : [])));
        if (! $more) {
            return $head;
        }

        return K::row([
            $head,
            K::box([K::btn($t, $more[0], $more[1], $dark ? 'outline-light' : 'outline', ['size' => 'sm', 'align' => 'right', 'align_mobile' => 'left'])],
                ['width' => '30%', 'width_mobile' => '100%', 'padding' => self::NONE, 'justify' => 'end']),
        ], ['align' => 'end', 'gap' => 24, 'gap_mobile' => 12, 'padding' => self::NONE]);
    }

    private static function buttons(Theme $t, array $buttons, string $align = 'left', bool $dark = false): ?array
    {
        if (! $buttons) {
            return null;
        }
        $out = [];
        foreach (array_values($buttons) as $i => $b) {
            $out[] = K::btn($t, $b[0], $b[1], $b[2] ?? ($i === 0 ? ($dark ? 'accent' : 'primary') : ($dark ? 'outline-light' : 'outline')));
        }

        return K::buttons($out, $align);
    }

    /** Photo qui couvre un cadre d'une hauteur donnée, avec un contenu éventuel par-dessus. $h = [ordinateur, tablette, mobile]. */
    private static function tile(Theme $t, array $photo, array $h, array $children = [], array $s = []): array
    {
        return K::box($children, $s + [
            'background_image' => K::photoUrl(...$photo), 'background_size' => 'cover', 'background_position' => 'center',
            'min_height' => $h[0].'px', 'min_height_tablet' => $h[1].'px', 'min_height_mobile' => $h[2].'px', 'overflow' => 'hidden', 'justify' => 'end',
        ] + ($t->radius ? ['border_radius' => self::corners($t->radius)] : []) + ($children ? [
            'overlay_color' => 'global:secondary', 'overlay_opacity' => 42, 'text_color' => '#ffffff', 'padding' => ['t' => 28, 'r' => 28, 'b' => 28, 'l' => 28], 'gap' => 8,
        ] : ['padding' => self::NONE]));
    }

    /** Widget « Grille de produits » : products [clés], category (clé) ou source (latest | featured). */
    private static function gridWidget(Theme $t, array $d): array
    {
        $source = match (true) {
            isset($d['products']) => ['source' => 'selected', 'products' => array_map(fn ($k) => ['id' => self::product($k)], $d['products'])],
            isset($d['category']) => ['source' => 'category', 'category' => self::category($d['category']), 'count' => $d['count'] ?? 4],
            default => ['source' => $d['source'] ?? 'latest', 'count' => $d['count'] ?? 8],
        };
        $cols = $d['cols'] ?? 4;

        return K::w('product-grid', $source + [
            'columns' => $cols, 'columns_tablet' => $d['cols_tablet'] ?? ($cols === 3 ? 3 : min(2, $cols)), 'columns_mobile' => $d['cols_mobile'] ?? (empty($d['excerpt']) ? min(2, $cols) : 1),
            'gap' => $d['gap'] ?? 24, 'style' => $d['style'] ?? self::style($t), 'ratio' => $d['ratio'] ?? '1:1', 'radius' => min(28, $t->radius),
            'show_category' => $d['show_category'] ?? false, 'show_excerpt' => $d['excerpt'] ?? false, 'show_button' => $d['button'] ?? true,
            'button_text' => $d['button_text'] ?? null, 'card_bg' => $d['card_bg'] ?? null,
        ]);
    }

    /** Colonne sans marges intérieures : les bords des photos, textes et grilles restent alignés. */
    private static function col(array $children, string $width, array $s = []): array
    {
        // Toute la largeur sur mobile : une colonne qui ne contient qu'une photo de fond n'a pas de largeur propre.
        return K::col($children, $width, $s + ['width_mobile' => '100%', 'padding' => self::NONE]);
    }

    private static function buy(Theme $t, array $d, bool $dark): array
    {
        return K::w('buy-button', [
            'product' => self::product($d['product']), 'text' => $d['buy'], 'size' => 'lg', 'bg_color' => $dark ? 'global:accent' : 'global:primary',
            'text_color' => $dark ? 'global:secondary' : '#ffffff', 'border_radius' => min(60, $t->buttonRadius()),
        ]);
    }

    // ─── Accueil ────────────────────────────────────────────────────────

    /**
     * Produit vedette en tête de page : texte et bouton d'achat d'un côté, grande photo de l'autre.
     * $d : eyebrow, title, text, product (clé), buy (texte du bouton), buttons, photo, facts [[icône, texte]], tone, size.
     */
    public static function heroProduct(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'dark';
        $dark = self::dark($tone);
        $strong = $tone === 'accent' ? 'global:secondary' : 'global:primary';
        $size = $d['size'] ?? 68;

        return K::section($t, [K::row([
            self::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], $dark ? [] : ['color' => $strong]) : null,
                K::h($d['title'], 'h1', ['font_size' => $size, 'font_size_tablet' => min(46, $size), 'font_size_mobile' => 36, 'font_weight' => '800', 'line_height' => '1.04', 'letter_spacing' => '-0.02em']),
                K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.8)' : ($tone === 'accent' ? 'global:secondary' : 'global:doux')]),
                K::box([
                    self::buy($t, $d, $dark),
                    ...array_map(fn ($b) => K::btn($t, $b[0], $b[1], $b[2] ?? ($dark ? 'outline-light' : 'outline')), $d['buttons'] ?? []),
                ], ['direction' => 'row', 'wrap' => 'wrap', 'align' => 'center', 'gap' => 12, 'padding' => ['t' => 8, 'r' => 0, 'b' => 0, 'l' => 0]]),
                ! empty($d['facts']) ? K::w('icon-list', ['items' => array_map(fn ($f) => ['icon' => 'lucide:'.$f[0], 'text' => $f[1]], $d['facts']), 'layout' => 'horizontal', 'icon_color' => $dark ? 'global:accent' : $strong, 'icon_size' => 18, 'gap' => 22, 'text_color' => $dark ? 'rgba(255,255,255,0.85)' : 'global:texte']) : null,
            ], '46%', ['gap' => 20, 'justify' => 'center']),
            self::col([self::tile($t, $d['photo'], [600, 440, 340])], '54%'),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'stretch', 'padding' => self::NONE])], self::bg($tone) + ['padding' => ['t' => 72, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 40, 'b' => 40]]);
    }

    /**
     * Campagne de la saison : photo sur tout l'écran, titre, phrase et boutons alignés en bas (ou au centre).
     * $d : photo, eyebrow, title, text, buttons, align (left | center), size, weight, overlay (opacité du voile), position.
     */
    public static function heroCover(Theme $t, array $d): array
    {
        $align = $d['align'] ?? 'left';
        $center = $align === 'center';
        $size = $d['size'] ?? 84;

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => '#ffffff', 'align' => $align]) : null,
            K::h($d['title'], 'h1', ['font_size' => $size, 'font_size_tablet' => min(56, $size), 'font_size_mobile' => min(40, $size), 'font_weight' => $d['weight'] ?? '500', 'line_height' => '1.02', 'align' => $align, 'color' => '#ffffff']),
            K::box([! empty($d['text']) ? K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.55', 'color' => '#ffffff', 'align' => $align]) : null],
                ['padding' => self::NONE, 'width' => $center ? '100%' : '46%', 'width_tablet' => '70%', 'width_mobile' => '100%']),
            self::buttons($t, $d['buttons'] ?? [], $align, true),
        ], ['gap' => 20, 'content_width' => 'boxed', 'max_width' => $center ? 820 : 1200, 'padding' => self::NONE] + ($center ? ['align' => 'center'] : []))], [
            'background_image' => K::photoUrl(...$d['photo']), 'background_size' => 'cover', 'background_position' => $d['position'] ?? 'center',
            'overlay_color' => 'global:secondary', 'overlay_opacity' => $d['overlay'] ?? 40, 'text_color' => '#ffffff',
            'min_height' => '86vh', 'min_height_tablet' => '70vh', 'min_height_mobile' => '80vh', 'justify' => $center ? 'center' : 'end',
            'padding' => ['t' => 96, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 44],
        ]);
    }

    /**
     * Vitrine en tuiles : une grande photo avec le titre de la page et, à côté, deux ou trois rayons.
     * $d : photo, eyebrow, title, text, buttons, tiles [[photo, titre, lien, texte?]], bg.
     */
    public static function heroTiles(Theme $t, array $d): array
    {
        $count = count($d['tiles']);
        $height = fn (int $total) => intdiv($total - 20 * ($count - 1), $count);

        return K::section($t, [K::row([
            self::col([self::tile($t, $d['photo'], [620, 460, 420], [
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
                K::h($d['title'], 'h1', ['font_size' => 56, 'font_size_tablet' => 40, 'font_size_mobile' => 34, 'font_weight' => '700', 'line_height' => '1.08']),
                ! empty($d['text']) ? K::p($d['text'], ['font_size' => 18, 'color' => 'rgba(255,255,255,0.9)', 'line_height' => '1.6']) : null,
                self::buttons($t, $d['buttons'] ?? [], 'left', true),
            ], ['padding' => ['t' => 48, 'r' => 48, 'b' => 48, 'l' => 48], 'padding_mobile' => ['t' => 28, 'r' => 24, 'b' => 28, 'l' => 24], 'overlay_opacity' => 48])], '66%', ['width_tablet' => '60%']),
            self::col(array_map(fn ($tile) => self::link($t, $tile, [$height(620), $height(460), 190]), $d['tiles']), '34%', ['width_tablet' => '40%', 'gap' => 20]),
        ], ['gap' => 20, 'gap_mobile' => 16, 'align' => 'stretch', 'padding' => self::NONE])], self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 24, 'r' => 20, 'b' => 48, 'l' => 20], 'padding_mobile' => ['t' => 16, 'b' => 32]]);
    }

    /**
     * Comptoir d'un magasin au catalogue fourni : liste des rayons à gauche, grande offre au milieu, deux promotions à droite.
     * $d : menu_title, menu [[icône, rayon, lien]], photo, eyebrow, title, text, buttons, offers [[photo, titre, lien, prix ou précision]] (2), bg.
     */
    public static function heroMarket(Theme $t, array $d): array
    {
        $frame = $t->radius ? ['border_radius' => self::corners($t->radius), 'overflow' => 'hidden'] : [];
        $menu = K::box([
            K::box([K::h($d['menu_title'], 'p', ['font_size' => 17, 'font_weight' => '700', 'color' => '#ffffff'])], ['background_color' => 'global:secondary', 'padding' => ['t' => 16, 'r' => 20, 'b' => 16, 'l' => 20]]),
            K::box([K::w('icon-list', ['items' => array_map(fn ($m) => ['icon' => 'lucide:'.$m[0], 'text' => $m[1], 'url' => $m[2]], $d['menu']), 'layout' => 'vertical', 'icon_color' => 'global:primary', 'icon_size' => 20, 'gap' => 20, 'text_color' => 'global:texte', 'text_color_hover' => 'global:primary'])],
                ['padding' => ['t' => 22, 'r' => 20, 'b' => 22, 'l' => 20]]),
        ], $frame + ['background_color' => '#ffffff', 'gap' => 0, 'padding' => self::NONE, 'grow' => true]);

        return K::section($t, [K::row([
            // Sur tablette et mobile, les rayons sont déjà dans le menu de l'en-tête.
            self::col([$menu], '24%', ['hide_tablet' => true, 'hide_mobile' => true]),
            self::col([self::tile($t, $d['photo'], [540, 440, 400], [
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
                K::h($d['title'], 'h1', ['font_size' => 46, 'font_size_tablet' => 38, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.08']),
                ! empty($d['text']) ? K::p($d['text'], ['font_size' => 17, 'color' => 'rgba(255,255,255,0.9)', 'line_height' => '1.55']) : null,
                self::buttons($t, $d['buttons'] ?? [], 'left', true),
            ], ['padding' => ['t' => 36, 'r' => 36, 'b' => 36, 'l' => 36], 'padding_mobile' => ['t' => 24, 'r' => 22, 'b' => 24, 'l' => 22], 'overlay_opacity' => 52, 'grow' => true])], '50%', ['width_tablet' => '62%']),
            self::col(array_map(fn ($o) => self::link($t, $o, [260, 210, 200]), $d['offers']), '26%', ['width_tablet' => '38%', 'gap' => 20, 'gap_mobile' => 14]),
        ], ['gap' => 20, 'gap_mobile' => 14, 'align' => 'stretch', 'padding' => self::NONE])], self::bg($d['bg'] ?? 'light') + ['padding' => ['t' => 24, 'r' => 20, 'b' => 40, 'l' => 20], 'padding_mobile' => ['t' => 16, 'b' => 28]]);
    }

    /**
     * Recherche d'un produit en tête de page (pièces, références) : grand champ sur une photo, et recherches fréquentes.
     * $d : photo, eyebrow, title, text, placeholder, button, hint (texte avant les liens), links [[texte, lien]], overlay, position.
     */
    public static function heroFinder(Theme $t, array $d): array
    {
        $r = min(28, $t->radius);

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
            K::h($d['title'], 'h1', ['font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 36, 'font_weight' => '800', 'line_height' => '1.05', 'color' => '#ffffff']),
            K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => 'rgba(255,255,255,0.88)']),
            K::box([K::w('search-form', [
                'scope' => 'shop', 'placeholder' => $d['placeholder'], 'button_text' => $d['button'], 'button_color' => 'global:primary', 'radius' => $r,
                'custom_css' => 'selector .gp-search-form { gap: 8px; } selector input { min-width: 0; min-height: 58px; padding: 0 18px; font-size: 17px; color: #111; background: #fff; border: 0; } selector button { min-height: 58px; padding: 0 28px; font-size: 16px; }',
            ])], ['background_color' => 'rgba(255,255,255,0.16)', 'padding' => ['t' => 10, 'r' => 10, 'b' => 10, 'l' => 10], 'border_radius' => self::corners($r ? $r + 6 : 0)]),
            K::box([
                ! empty($d['hint']) ? K::p($d['hint'], ['font_size' => 15, 'color' => 'rgba(255,255,255,0.8)', 'width' => 'auto']) : null,
                ...array_map(fn ($l) => K::btn($t, $l[0], $l[1], 'outline-light', ['size' => 'sm']), $d['links'] ?? []),
            ], ['direction' => 'row', 'direction_mobile' => 'row', 'wrap' => 'wrap', 'align' => 'center', 'gap' => 10, 'padding' => self::NONE]),
        ], ['gap' => 20, 'width' => '64%', 'width_tablet' => '86%', 'width_mobile' => '100%', 'padding' => self::NONE])], [
            'background_image' => K::photoUrl(...$d['photo']), 'background_size' => 'cover', 'background_position' => $d['position'] ?? 'center',
            'overlay_color' => 'global:secondary', 'overlay_opacity' => $d['overlay'] ?? 70, 'text_color' => '#ffffff', 'min_height' => '620px', 'min_height_tablet' => '520px', 'min_height_mobile' => '480px', 'justify' => 'center',
            'padding' => ['t' => 80, 'r' => 20, 'b' => 80, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 48],
        ]);
    }

    /** Tuile photo d'un rayon, avec son bouton : [photo, titre, lien, texte?]. */
    private static function link(Theme $t, array $tile, array $h): array
    {
        return self::tile($t, $tile[0], $h, [
            K::h($tile[1], 'h3', ['font_size' => 24, 'font_size_mobile' => 21, 'font_weight' => '700', 'line_height' => '1.2']),
            ! empty($tile[3]) ? K::p($tile[3], ['font_size' => 15, 'color' => 'rgba(255,255,255,0.9)']) : null,
            K::btn($t, self::$lang === 'fr' ? 'Voir le rayon' : 'Shop now', $tile[2], 'light', ['size' => 'sm']),
        ], ['hover_effect' => 'lift']);
    }

    // ─── Sections ───────────────────────────────────────────────────────

    /**
     * Grille de produits avec son titre. $d : eyebrow, title, intro, more [texte, lien], align, bg,
     * products [clés] | category (clé) | source, count, cols, ratio, style, button, excerpt, show_category.
     */
    public static function products(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';

        return K::section($t, [self::title($t, $d, self::dark($tone)), self::gridWidget($t, $d)], self::bg($tone) + ['gap' => 36]);
    }

    /** Rayons de la boutique (widget Catégories) : eyebrow, title, intro, more, count, cols, ratio, bg, radius, round (pastilles rondes). */
    public static function categories(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';

        return K::section($t, [self::title($t, $d, self::dark($tone)), K::w('product-categories', [
            'count' => $d['count'] ?? 4, 'columns' => $d['cols'] ?? 4, 'columns_tablet' => $d['cols_tablet'] ?? 2, 'columns_mobile' => $d['cols_mobile'] ?? 2,
            'gap' => $d['gap'] ?? 20, 'ratio' => ! empty($d['round']) ? '1:1' : ($d['ratio'] ?? '3:4'), 'radius' => $d['radius'] ?? min(28, $t->radius),
            // Pastilles rondes : nom du rayon au centre de la photo, légèrement assombrie.
        ] + (! empty($d['round']) ? ['custom_css' => 'selector .gp-shop-cat { border-radius: 50%; } selector .gp-shop-cat__label { inset: 0; display: grid; place-items: center; padding: 16px; text-align: center; background: rgba(0, 0, 0, 0.34); }'] : []))], self::bg($tone) + ['gap' => 36]);
    }

    /** Rayons en grandes tuiles asymétriques : items [[photo, titre, lien, texte?]] (4), height. */
    public static function aisles(Theme $t, array $d): array
    {
        [$a, $b, $c, $e] = $d['items'];
        $h = [$d['height'] ?? 360, 280, 220];
        $row = fn ($x, $y, $w) => K::row([self::col([self::link($t, $x, $h)], $w[0]), self::col([self::link($t, $y, $h)], $w[1])], ['gap' => 20, 'gap_mobile' => 14, 'padding' => self::NONE]);

        return K::section($t, [
            self::title($t, $d, self::dark($d['bg'] ?? 'white')),
            K::box([$row($a, $b, ['60%', '40%']), $row($c, $e, ['40%', '60%'])], ['gap' => 20, 'gap_mobile' => 14, 'padding' => self::NONE]),
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 36]);
    }

    /** Un seul produit mis en avant (widget Fiche produit). $d : product (clé), button, eyebrow, title, intro, bg. */
    public static function spotlight(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';

        return K::section($t, [self::title($t, $d, self::dark($tone)), K::box([K::w('product-card', [
            'product' => self::product($d['product']), 'layout' => 'side', 'button_text' => $d['button'] ?? null, 'radius' => min(28, $t->radius), 'title_size' => 38, 'title_size_mobile' => 26,
        ])], ['content_width' => 'boxed', 'max_width' => 1040, 'padding' => self::NONE])], self::bg($tone) + ['gap' => 36]);
    }

    /**
     * Gestes dans l'ordre (rituel, recette, installation), chacun avec le produit à utiliser :
     * items [[titre, texte, clé du produit]] (3 ou 4). $d : eyebrow, title, intro, button, bg.
     */
    public static function routine(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';
        $items = array_map(fn ($i, $n) => K::box([
            K::h(str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT), 'p', ['font_size' => 44, 'font_size_mobile' => 36, 'font_weight' => '400', 'line_height' => '1', 'color' => 'global:primary', 'font_family' => 'global:heading']),
            K::h($i[0], 'h3', ['font_size' => 22, 'font_weight' => '600', 'line_height' => '1.25']),
            K::p($i[1], ['font_size' => 16, 'line_height' => '1.6', 'color' => 'global:doux']),
            K::w('product-grid', ['source' => 'selected', 'products' => [['id' => self::product($i[2])]], 'columns' => 1, 'columns_tablet' => 1, 'columns_mobile' => 1, 'style' => 'flat', 'ratio' => $d['ratio'] ?? '1:1', 'radius' => min(28, $t->radius), 'show_button' => true, 'show_category' => false]),
        ], ['gap' => 12, 'padding' => ['t' => 24, 'r' => 22, 'b' => 20, 'l' => 22], 'background_color' => '#ffffff', 'border_radius' => self::corners($t->radius)]), $d['items'], array_keys($d['items']));

        return K::section($t, [self::title($t, $d, self::dark($tone)), K::grid($items, count($items), ['gap' => 20])], self::bg($tone) + ['gap' => 36]);
    }

    /**
     * Grande photo d'un côté, quatre produits de l'autre. $d : photo, eyebrow, title, text, buttons (sur la photo),
     * products [clés], ratio, reverse (photo à droite), bg.
     */
    public static function editorial(Theme $t, array $d): array
    {
        $photo = self::col([self::tile($t, $d['photo'], [720, 420, 400], [
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
            K::h($d['title'], 'h2', ['font_size' => 38, 'font_size_tablet' => 34, 'font_size_mobile' => 28, 'font_weight' => '700', 'line_height' => '1.12']),
            ! empty($d['text']) ? K::p($d['text'], ['font_size' => 17, 'color' => 'rgba(255,255,255,0.9)', 'line_height' => '1.6']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', true),
        ], ['background_position' => $d['position'] ?? 'center', 'padding' => ['t' => 40, 'r' => 36, 'b' => 40, 'l' => 36], 'padding_mobile' => ['t' => 28, 'r' => 22, 'b' => 28, 'l' => 22], 'grow' => true])], '46%', ['width_tablet' => '100%']);
        $grid = self::col([self::gridWidget($t, $d + ['cols' => 2])], '54%', ['justify' => 'center', 'width_tablet' => '100%']);

        return K::section($t, [K::row(! empty($d['reverse']) ? [$grid, $photo] : [$photo, $grid], ['gap' => 36, 'align' => 'stretch', 'direction_tablet' => 'column', 'padding' => self::NONE])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Le look ou la pièce à acheter : photo avec des points sur les articles, et ces articles à côté.
     * $d : photo, spots [[x, y, titre, texte?]], eyebrow, title, intro, products [clés], bg, ratio.
     */
    public static function look(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';

        return K::section($t, [K::row([
            self::col([K::w('hotspots', K::photoFields(...$d['photo']) + [
                'spots' => array_map(fn ($s) => array_filter(['x' => $s[0], 'y' => $s[1], 'title' => $s[2], 'text' => $s[3] ?? null]), $d['spots']), 'dot_color' => 'global:primary', 'radius' => $t->radius,
                // Cadre imposé : la photo garde la même forme quelle que soit celle du fichier, et les points restent dessus.
                'custom_css' => 'selector .gp-spots__img { aspect-ratio: '.($d['frame'] ?? '4 / 5').'; width: 100%; object-fit: cover; }',
            ])], $d['width'] ?? '50%', ['width_tablet' => '100%']),
            self::col([self::title($t, $d + ['align' => 'left', 'title_size' => 36], self::dark($tone)), self::gridWidget($t, $d + ['cols' => 2, 'gap' => 20])], '50%', ['gap' => 24, 'justify' => 'center', 'width_tablet' => '100%']),
        ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'center', 'direction_tablet' => 'column', 'padding' => self::NONE])], self::bg($tone));
    }

    /**
     * Offre à durée limitée : texte, compte à rebours et bouton d'achat à côté de la photo du produit.
     * $d : eyebrow, title, text, date, repeat (weekly : la date avance chaque semaine), labels [jours, heures, minutes, secondes], expired, product, buy, photo, tone, reverse.
     */
    public static function deal(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'primary';
        $dark = self::dark($tone);
        $text = self::col([
            K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']),
            K::h($d['title'], 'h2', ['font_size' => 44, 'font_size_tablet' => 36, 'font_size_mobile' => 30, 'font_weight' => '800', 'line_height' => '1.1']),
            K::p($d['text'], ['font_size' => 18, 'color' => $dark ? 'rgba(255,255,255,0.88)' : ($tone === 'accent' ? 'global:texte' : 'global:doux'), 'line_height' => '1.6']),
            K::w('countdown', ['date' => $d['date'], 'repeat' => $d['repeat'] ?? 'weekly', 'days_label' => $d['labels'][0], 'hours_label' => $d['labels'][1], 'minutes_label' => $d['labels'][2], 'seconds_label' => $d['labels'][3], 'expired_text' => $d['expired'],
                'number_color' => $dark ? 'global:secondary' : '#ffffff', 'label_color' => $dark ? 'global:secondary' : '#ffffff', 'box_color' => $dark ? '#ffffff' : 'global:secondary', 'align' => 'left']),
            self::buy($t, $d, $dark),
        ], '52%', ['gap' => 20, 'justify' => 'center']);
        $photo = self::col([self::tile($t, $d['photo'], [460, 380, 300])], '48%');

        return K::section($t, [K::row(! empty($d['reverse']) ? [$photo, $text] : [$text, $photo], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center', 'padding' => self::NONE])], self::bg($tone));
    }

    /** Garanties de la boutique en une ligne : items [[icône, titre, texte]] ; style line (filets) | tiles (cartes) | dark. */
    public static function perks(Theme $t, array $d): array
    {
        $style = $d['style'] ?? 'line';
        $dark = $style === 'dark';
        $items = array_map(fn ($i) => K::box([K::w('icon-box', [
            'icon' => 'lucide:'.$i[0], 'title' => $i[1], 'text' => '<p>'.e($i[2]).'</p>', 'position' => 'left', 'title_tag' => 'h3', 'title_size' => 17, 'icon_size' => 26,
            'icon_color' => $dark ? 'global:accent' : 'global:primary', 'title_color' => $dark ? '#ffffff' : 'global:texte', 'text_color' => $dark ? 'rgba(255,255,255,0.78)' : 'global:doux',
        ])], $style === 'tiles' ? ['background_color' => '#ffffff', 'padding' => ['t' => 22, 'r' => 20, 'b' => 22, 'l' => 20], 'border_radius' => self::corners($t->radius)] : ['padding' => self::NONE]), $d['items']);

        return K::section($t, [K::grid($items, count($items), ['gap' => 28, 'gap_mobile' => 20])], self::bg($dark ? 'dark' : ($style === 'tiles' ? 'light' : 'white')) + [
            'padding' => ['t' => 36, 'r' => 20, 'b' => 36, 'l' => 20],
        ] + ($style === 'line' ? ['border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => 'rgba(0,0,0,0.08)'] : []));
    }
}
