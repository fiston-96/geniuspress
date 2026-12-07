<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\BlogKit;
use App\Templates\Kit as K;
use App\Templates\Theme;

/**
 * Pièces communes des modèles de thème (en-têtes, pieds de page, articles…) dans une langue.
 * Comme les blocs des modèles de sites, elles n'utilisent que les couleurs globales, du blanc
 * et des transparences de blanc ou de noir : les modèles prennent les couleurs du site.
 * Chaque appel crée de nouveaux éléments (identifiants propres à chaque modèle).
 */
final class Parts
{
    public const ZERO = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

    /** Filet discret sur fond clair. */
    public const LINE = 'rgba(0,0,0,0.08)';

    /** Filet discret sur fond sombre. */
    public const LINE_DARK = 'rgba(255,255,255,0.14)';

    /** Texte secondaire sur fond sombre. */
    public const WHITE = 'rgba(255,255,255,0.78)';

    public function __construct(public readonly string $lang = 'fr') {}

    public function t(string $fr, string $en): string
    {
        return $this->lang === 'en' ? $en : $fr;
    }

    /** Identité neutre : seules ses formes servent (les couleurs sont globales). */
    public function theme(string $hero = 'split'): Theme
    {
        return new Theme(['primary' => '#000000', 'secondary' => '#000000', 'accent' => '#000000', 'light' => '#ffffff', 'text' => '#000000', 'muted' => '#000000'], hero: $hero, space: 72);
    }

    // ─── Mise en page ───────────────────────────────────────────────────

    public function pad(int $v, int $h = 20): array
    {
        return ['t' => $v, 'r' => $h, 'b' => $v, 'l' => $h];
    }

    public function corners(int $r): array
    {
        return ['t' => $r, 'r' => $r, 'b' => $r, 'l' => $r];
    }

    /** Filet d'un seul côté (« t », « b »…). */
    public function edge(string $side, int $width = 1): array
    {
        return [$side => $width] + self::ZERO;
    }

    /** Conteneur centré de 1200 px sans marges intérieures. */
    public function inner(array $children, array $s = []): array
    {
        return K::box($children, $s + ['content_width' => 'boxed', 'max_width' => 1200, 'padding' => self::ZERO]);
    }

    /** Ligne qui reste en ligne sur mobile (logo et menu…). */
    public function row(array $children, array $s = []): array
    {
        return $this->inner($children, $s + ['direction' => 'row', 'direction_mobile' => 'row', 'justify' => 'between', 'align' => 'center', 'gap' => 24, 'wrap' => 'nowrap']);
    }

    /** Colonne étroite et centrée (titres, recherche, page 404). */
    public function narrow(array $children, array $s = []): array
    {
        return K::box($children, $s + ['content_width' => 'boxed', 'max_width' => 760, 'gap' => 20, 'padding' => self::ZERO, 'align' => 'center']);
    }

    /** Groupe sans marges (colonne de widgets). */
    public function group(array $children, array $s = []): array
    {
        return K::box($children, $s + ['padding' => self::ZERO, 'gap' => 12]);
    }

    /** Section de premier niveau avec ses marges haut/bas, réduites sur tablette et mobile. */
    public function section(array $children, array $s = [], int $top = 72, ?int $bottom = null): array
    {
        $bottom ??= $top;

        return K::section($this->theme(), $children, $s + [
            'padding' => ['t' => $top, 'r' => 20, 'b' => $bottom, 'l' => 20],
            'padding_tablet' => ['t' => (int) round($top * 0.8), 'b' => (int) round($bottom * 0.8)],
            'padding_mobile' => ['t' => (int) round($top * 0.6), 'b' => (int) round($bottom * 0.6)],
        ]);
    }

    /** Carte (barre latérale, encadré). */
    public function card(array $children, array $s = []): array
    {
        // Un réglage à null retire celui par défaut (carte sans bordure…).
        return K::box($children, array_filter($s + [
            'background_color' => '#ffffff', 'padding' => $this->pad(24, 24), 'border_radius' => $this->corners(14), 'gap' => 14,
            'border_style' => 'solid', 'border_width' => $this->corners(1), 'border_color' => self::LINE,
        ], fn ($v) => $v !== null));
    }

    public function shadow(int $y = 12, int $blur = 40, float $alpha = 0.12): array
    {
        return ['x' => 0, 'y' => $y, 'blur' => $blur, 'spread' => 0, 'color' => 'rgba(0,0,0,'.$alpha.')'];
    }

    // ─── En-têtes et pieds de page ──────────────────────────────────────

    public function logo(array $s = []): array
    {
        return K::w('site-logo', $s + ['show_logo' => true, 'show_name' => true, 'height' => 44, 'height_mobile' => 36, 'font_size' => 20]);
    }

    public function menu(array $s = []): array
    {
        // Replié derrière le bouton ☰ dès la tablette : logo, liens, langues et bouton ne tiennent pas sur une ligne de 800 px.
        return K::w('nav-menu', $s + ['collapse' => 'tablet', 'align' => 'right', 'show_languages' => true, 'show_cta' => true, 'color' => 'global:texte', 'color_hover' => 'global:primary', 'font_size' => 15, 'gap' => 28, 'cta_color' => 'global:primary']);
    }

    /** Panier de la boutique en ligne, avec le nombre d'articles. */
    public function cart(array $s = []): array
    {
        return K::w('cart', $s + ['size' => 24, 'align' => 'right', 'color' => 'global:texte', 'color_hover' => 'global:primary']);
    }

    /** Barre d'en-tête (le site l'enveloppe déjà dans <header>), collée en haut au défilement si $sticky. */
    public function bar(array $children, array $s = [], bool $sticky = true): array
    {
        // Un réglage à null retire celui par défaut (en-tête sans fond…).
        return K::box($children, array_filter($s + ['background_color' => '#ffffff', 'padding' => $this->pad(14)]
            + ($sticky ? ['sticky' => 'top', 'sticky_shadow' => true, 'z_index' => 50] : []), fn ($v) => $v !== null));
    }

    public function button(string $text, string $url, string $variant = 'primary', array $s = []): array
    {
        return K::btn($this->theme(), $text, $url, $variant, $s);
    }

    public function copyright(array $s = []): array
    {
        return K::p('<p>© {{date.year}} {{site.name}}. '.$this->t('Tous droits réservés.', 'All rights reserved.').'</p>', $s + ['font_size' => 14]);
    }

    public function social(array $s = [], array $brands = ['facebook', 'instagram', 'x', 'youtube']): array
    {
        return K::w('social-icons', $s + ['items' => array_map(fn ($b) => ['icon' => 'brand:'.$b, 'url' => 'https://'], $brands), 'shape' => 'circle', 'size' => 16, 'gap' => 10]);
    }

    public function links(array $pairs): array
    {
        return array_map(fn ($l) => ['label' => $l[0], 'url' => $l[1]], $pairs);
    }

    public function pages(): array
    {
        return $this->links([[$this->t('Accueil', 'Home'), '/'], [$this->t('À propos', 'About'), '/a-propos'], [$this->t('Services', 'Services'), '/services'], [$this->t('Actualités', 'News'), '/blog'], ['Contact', '/contact']]);
    }

    public function services(): array
    {
        return $this->links([[$this->t('Conseil', 'Consulting'), '/services'], [$this->t('Accompagnement', 'Support'), '/services'], [$this->t('Formation', 'Training'), '/services'], [$this->t('Réalisations', 'Our work'), '/realisations']]);
    }

    public function company(): array
    {
        return $this->links([[$this->t('Notre histoire', 'Our story'), '/a-propos'], [$this->t('L’équipe', 'Team'), '/equipe'], [$this->t('Recrutement', 'Careers'), '/recrutement'], ['Contact', '/contact']]);
    }

    public function resources(): array
    {
        return $this->links([[$this->t('Blog', 'Blog'), '/blog'], ['FAQ', '/faq'], [$this->t('Centre d’aide', 'Help centre'), '/aide'], [$this->t('Plan du site', 'Sitemap'), '/plan-du-site']]);
    }

    public function legal(): array
    {
        return $this->links([[$this->t('Mentions légales', 'Legal notice'), '/mentions-legales'], [$this->t('Confidentialité', 'Privacy'), '/confidentialite']]);
    }

    public function contact(string $text = self::WHITE, array $s = []): array
    {
        return K::w('icon-list', $s + ['items' => [
            ['icon' => 'lucide:map-pin', 'text' => $this->t('Votre adresse, Ville', 'Your address, City')],
            ['icon' => 'lucide:phone', 'text' => '+000 000 000 000'],
            ['icon' => 'lucide:mail', 'text' => 'contact@exemple.org'],
        ], 'icon_color' => 'global:accent', 'icon_size' => 18, 'gap' => 10, 'text_color' => $text]);
    }

    public function hours(array $s = []): array
    {
        return K::w('business-hours', $s + ['items' => [
            ['day' => $this->t('Lundi – vendredi', 'Monday – Friday'), 'hours' => '8:00 – 18:00'],
            ['day' => $this->t('Samedi', 'Saturday'), 'hours' => '9:00 – 13:00'],
            ['day' => $this->t('Dimanche', 'Sunday'), 'hours' => $this->t('Fermé', 'Closed'), 'highlight' => true],
        ], 'divider' => true, 'font_size' => 15]);
    }

    /** Titre de colonne de pied de page. */
    public function heading(string $text, array $s = []): array
    {
        return K::h($text, 'p', $s + ['font_size' => 15, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.08em']);
    }

    /**
     * Colonnes d'un pied de page : côte à côte sur ordinateur, puis elles passent à la ligne au lieu
     * de s'écraser (tablette) ou de toutes s'empiler (mobile). $cols : [[enfants, largeur, rôle]].
     * Rôles : « brand » (présentation, pleine largeur sur tablette et mobile), « links » (liste de liens
     * courts, deux par ligne sur mobile), « wide » (coordonnées, newsletter, horaires : pleine largeur sur mobile).
     */
    public function columns(array $cols, int $gap = 40): array
    {
        $rest = array_keys(array_filter($cols, fn ($c) => $c[2] !== 'brand'));
        $links = array_keys(array_filter($cols, fn ($c) => $c[2] === 'links'));
        $children = [];
        foreach ($cols as $i => [$content, $width, $role]) {
            // Tablette : deux par ligne ; la dernière d'un nombre impair prend toute la ligne.
            $full = $role === 'brand' || (count($rest) % 2 && $i === end($rest));
            // Mobile : les listes de liens vont par deux ; une liste seule (ou la dernière d'un nombre impair) prend toute la ligne.
            $pair = $role === 'links' && count($links) >= 2 && ! (count($links) % 2 && $i === end($links));
            // Sans marges propres (l'écart entre colonnes suffit) : sur mobile, une liste de deux par
            // ligne garde la place d'un mot long (« Accompagnement »).
            $children[] = K::col($content, $width, [
                'width_tablet' => $full ? '100%' : '50%',
                'width_mobile' => $pair ? '50%' : '100%',
                'padding' => self::ZERO,
            ]);
        }

        return K::box($children, ['direction' => 'row', 'wrap' => 'nowrap', 'wrap_tablet' => 'wrap', 'gap' => $gap, 'gap_tablet' => 32, 'gap_mobile' => 28, 'align' => 'start', 'padding' => self::ZERO]);
    }

    /** Dernière ligne d'un pied de page : droits d'auteur et mentions légales. */
    public function bottom(string $color = self::WHITE, string $line = self::LINE_DARK): array
    {
        return $this->inner([$this->row([
            $this->copyright(['color' => $color]),
            K::w('links', ['items' => $this->legal(), 'layout' => 'horizontal', 'color' => $color]),
        ], ['wrap' => 'wrap', 'direction_mobile' => 'column'])], ['padding' => ['t' => 24, 'r' => 0, 'b' => 0, 'l' => 0], 'border_style' => 'solid', 'border_width' => $this->edge('t'), 'border_color' => $line]);
    }

    /** Pied de page sur fond sombre (le site l'enveloppe déjà dans <footer>). */
    public function footer(array $children, array $s = []): array
    {
        return K::box($children, array_filter($s + ['background_color' => 'global:secondary', 'text_color' => '#ffffff', 'padding' => ['t' => 72, 'r' => 20, 'b' => 28, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 24], 'gap' => 48], fn ($v) => $v !== null));
    }

    // ─── Articles, archives et recherche ────────────────────────────────

    public function searchForm(array $s = []): array
    {
        return K::w('search-form', $s + ['placeholder' => $this->t('Rechercher…', 'Search…'), 'button_text' => $this->t('Rechercher', 'Search'), 'button_color' => 'global:primary', 'radius' => 10]);
    }

    public function posts(array $s = []): array
    {
        return K::w('posts', $s + [
            'source' => 'current', 'columns' => 3, 'columns_tablet' => 2, 'columns_mobile' => 1, 'style' => 'shadow', 'accent' => 'global:primary',
            'pagination' => true, 'show_excerpt' => true, 'more_text' => $this->t('Lire la suite', 'Read more'), 'title_size' => 21,
        ]);
    }

    /** Liste d'articles (une colonne, image à côté du texte). */
    public function postList(array $s = []): array
    {
        return $this->posts($s + ['layout' => 'list', 'columns' => null, 'columns_tablet' => null, 'columns_mobile' => null, 'style' => 'flat', 'ratio' => '4:3', 'title_size' => 24, 'title_size_tablet' => 21, 'title_size_mobile' => 17]);
    }

    public function archiveTitle(array $s = []): array
    {
        return K::w('archive-title', $s + ['tag' => 'h1', 'align' => 'center', 'show_description' => true, 'font_size' => 44, 'font_size_tablet' => 38, 'font_size_mobile' => 30, 'font_weight' => '800']);
    }

    public function postTitle(array $s = []): array
    {
        return K::w('post-title', $s + ['tag' => 'h1', 'font_size' => 46, 'font_size_tablet' => 38, 'font_size_mobile' => 30, 'font_weight' => '800', 'line_height' => '1.15']);
    }

    /** Date, auteur, catégorie et temps de lecture. */
    public function meta(array $s = []): array
    {
        return K::w('post-meta', $s + ['show_date' => true, 'show_author' => true, 'show_category' => true, 'show_reading' => true, 'icons' => true, 'color' => 'global:doux', 'link_color' => 'global:primary']);
    }

    /** Catégorie seule, en petites capitales au-dessus du titre. */
    public function category(array $s = []): array
    {
        return K::w('post-meta', $s + ['show_date' => false, 'show_author' => false, 'show_category' => true, 'show_reading' => false, 'icons' => false, 'link_color' => 'global:primary', 'font_size' => 13]);
    }

    public function tags(array $s = []): array
    {
        return K::w('post-meta', $s + ['show_date' => false, 'show_author' => false, 'show_category' => false, 'show_reading' => false, 'show_tags' => true, 'icons' => true, 'link_color' => 'global:primary']);
    }

    public function share(array $s = []): array
    {
        return K::w('share-buttons', $s + ['whatsapp' => true, 'facebook' => true, 'x' => true, 'telegram' => true, 'email' => true, 'copy' => true, 'label' => $this->t('Partager', 'Share'), 'style' => 'brand', 'shape' => 'circle', 'size' => 40]);
    }

    public function breadcrumbs(array $s = []): array
    {
        return K::w('breadcrumbs', $s + ['color' => 'global:doux', 'link_color' => 'global:primary', 'font_size' => 14]);
    }

    public function terms(string $taxonomy = 'category', array $s = []): array
    {
        return K::w('terms-list', $s + ['taxonomy' => $taxonomy, 'layout' => $taxonomy === 'tag' ? 'cloud' : 'list', 'show_count' => $taxonomy === 'category', 'hide_empty' => true, 'color' => 'global:texte', 'accent' => 'global:primary']);
    }

    /** Petit titre d'encadré de barre latérale. */
    public function widgetTitle(string $text): array
    {
        return K::h($text, 'h3', ['font_size' => 18, 'font_weight' => '700', 'color' => 'global:secondary']);
    }

    /**
     * Barre latérale : recherche, catégories, articles récents, étiquettes, newsletter.
     * @param  list<string>  $parts
     */
    public function sidebar(array $parts = ['search', 'categories', 'recent', 'tags'], array $card = []): array
    {
        $blocks = [
            'search' => fn () => $this->card([$this->searchForm(['placeholder' => $this->t('Rechercher un article…', 'Search posts…'), 'button_text' => 'OK'])], $card),
            'categories' => fn () => $this->card([$this->widgetTitle($this->t('Catégories', 'Categories')), $this->terms('category')], $card),
            'recent' => fn () => $this->card([$this->widgetTitle($this->t('Articles récents', 'Recent posts')), $this->postList([
                'source' => 'latest', 'count' => 4, 'pagination' => false, 'show_excerpt' => false, 'show_category' => false, 'show_more' => false, 'ratio' => '1:1', 'title_size' => 16, 'gap' => 16, 'more_text' => null,
            ])], $card),
            'tags' => fn () => $this->card([$this->widgetTitle($this->t('Étiquettes', 'Tags')), $this->terms('tag', ['limit' => 20])], $card),
            'newsletter' => fn () => $this->card([
                $this->widgetTitle($this->t('Restez informé', 'Stay informed')),
                K::p('<p>'.$this->t('Nos nouveaux articles, directement dans votre boîte mail.', 'Our new posts, straight to your inbox.').'</p>', ['font_size' => 15, 'color' => 'global:doux']),
                K::w('newsletter', ['layout' => 'stacked', 'button_text' => $this->t('Je m’inscris', 'Subscribe'), 'button_color' => 'global:primary', 'field_radius' => 8]),
            ], $card + ['background_color' => 'global:clair', 'border_style' => null, 'border_width' => null, 'border_color' => null]),
        ];

        return array_map(fn ($part) => $blocks[$part](), $parts);
    }

    /** Gabarit « Article » ou « Archive » des modèles de sites (BlogKit), dans le style du haut de page $hero. */
    public function blogKit(string $hero, string $type): array
    {
        foreach (BlogKit::layouts($this->theme($hero), $this->t(...)) as $layout) {
            if ($layout['type'] === $type) {
                // Le filet gris de BlogKit devient une transparence de noir (aucune couleur en dur).
                return json_decode(str_replace('"#e2e8f0"', '"'.self::LINE.'"', json_encode($layout['content']['elements'])), true);
            }
        }

        return [];
    }

    /** Bandeau d'inscription à la newsletter (fond de la couleur principale). */
    public function newsletterBand(array $s = []): array
    {
        return $this->section([$this->inner([K::row([
            $this->group([
                K::h($this->t('Ne manquez aucun article', 'Never miss a post'), 'h2', ['font_size' => 32, 'font_size_mobile' => 26, 'font_weight' => '800', 'color' => '#ffffff']),
                K::p('<p>'.$this->t('Un e-mail par mois avec nos meilleures publications. Désinscription en un clic.', 'One email a month with our best posts. Unsubscribe in one click.').'</p>', ['color' => 'rgba(255,255,255,0.88)']),
            ], ['width' => '50%', 'gap' => 8]),
            $this->group([K::w('newsletter', ['layout' => 'inline', 'button_text' => $this->t('Je m’inscris', 'Subscribe'), 'button_color' => 'global:secondary', 'field_radius' => 8])], ['width' => '50%']),
        ], ['align' => 'center', 'gap' => 40])])], $s + ['background_color' => 'global:primary'], 56);
    }
}
