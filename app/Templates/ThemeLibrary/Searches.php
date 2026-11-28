<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Kit as K;

/** Modèles de pages de résultats de recherche du thème. */
final class Searches
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $Z = Parts::ZERO;
        $label = fn (string $style) => $T('Résultats de recherche', 'Search results').' — '.$style;
        $title = fn (array $s = []) => $p->archiveTitle($s + ['show_description' => null, 'font_size' => 40, 'font_size_tablet' => 34, 'font_size_mobile' => 28]);
        $big = fn (array $s = []) => $p->searchForm($s + ['radius' => 12]);

        return [
            ['search-classic', $T('Résultats de recherche', 'Search results'), $T('Titre, nouvelle recherche et résultats en grille.', 'Title, a new search and results in a grid.'), fn () => [
                K::section($p->theme('split'), [$p->narrow([
                    K::w('archive-title', ['tag' => 'h1', 'align' => 'center', 'font_size' => 40, 'font_size_mobile' => 30, 'font_weight' => '800']),
                    $p->searchForm(),
                ])], ['background_color' => 'global:clair']),
                K::section($p->theme('split'), [K::w('posts', ['source' => 'current', 'columns' => 3, 'columns_tablet' => 2, 'columns_mobile' => 1, 'style' => 'border', 'accent' => 'global:primary', 'pagination' => true, 'show_excerpt' => true])]),
            ]],

            ['search-list', $label($T('liste', 'list')), $T('Grande barre de recherche centrée, résultats en liste avec image et résumé.', 'A large centred search bar, results in a list with image and excerpt.'), fn () => [
                $p->section([$p->narrow([$title(), $big()], ['max_width' => 720])], ['background_color' => 'global:clair'], 72, 56),
                $p->section([K::box([$p->postList(['gap' => 36])], ['content_width' => 'boxed', 'max_width' => 900, 'padding' => $Z])], [], 56, 80),
            ]],

            ['search-sidebar', $label($T('barre latérale', 'sidebar')), $T('Résultats à gauche, barre latérale à droite avec catégories et articles récents pour rebondir.', 'Results on the left, a sidebar on the right with categories and recent posts to explore further.'), fn () => [
                $p->section([$p->inner([$title(['align' => 'left'])])], ['background_color' => 'global:clair'], 56, 48),
                $p->section([$p->inner([K::row([
                    K::col([$p->postList(['gap' => 32, 'title_size' => 22])], '68%'),
                    K::col($p->sidebar(['search', 'categories', 'recent']), '32%', ['tag' => 'aside', 'gap' => 24]),
                ], ['gap' => 48, 'align' => 'start'])])], [], 48, 80),
            ]],

            ['search-dark', $label($T('sombre', 'dark')), $T('Recherche sur la couleur secondaire, résultats en grille de cartes en dessous.', 'Search on the secondary colour, results in a card grid below.'), fn () => [
                $p->section([$p->narrow([
                    $title(['color' => '#ffffff']),
                    $big(['button_color' => 'global:accent']),
                ], ['max_width' => 720])], ['background_color' => 'global:secondary', 'text_color' => '#ffffff'], 88, 80),
                $p->section([$p->inner([$p->posts(['style' => 'shadow'])])], [], 64, 80),
            ]],

            ['search-gradient', $label($T('dégradé', 'gradient')), $T('Titre et recherche sur un dégradé des couleurs du site, résultats sur fond clair.', 'Title and search on a gradient of the site colours, results on a light background.'), fn () => [
                $p->section([$p->narrow([
                    K::eyebrow($T('Recherche', 'Search'), ['align' => 'center', 'color' => 'rgba(255,255,255,0.82)']),
                    $title(['color' => '#ffffff']),
                    $big(['button_color' => 'global:secondary', 'radius' => 40]),
                ], ['max_width' => 720])], ['background_type' => 'gradient', 'gradient_from' => 'global:primary', 'gradient_to' => 'global:secondary', 'gradient_angle' => 135, 'text_color' => '#ffffff'], 96, 88),
                $p->section([$p->inner([$p->posts(['style' => 'flat'])])], ['background_color' => 'global:clair'], 64, 80),
            ]],

            ['search-minimal', $label($T('minimal', 'minimal')), $T('Titre aligné à gauche et liste de résultats sans images : rapide et sobre.', 'A left-aligned title and a list of results without images: fast and clean.'), fn () => [
                $p->section([K::box([
                    $title(['align' => 'left', 'font_size' => 34]),
                    $p->searchForm(['button_text' => 'OK', 'radius' => 4]),
                    K::w('divider', ['color' => Parts::LINE]),
                    $p->postList(['show_image' => false, 'ratio' => null, 'title_size' => 22, 'gap' => 28]),
                ], ['content_width' => 'boxed', 'max_width' => 760, 'padding' => $Z, 'gap' => 24])], [], 72, 88),
            ]],

            ['search-compact', $label($T('grille compacte', 'compact grid')), $T('Barre de recherche en ligne avec le titre, résultats sur quatre colonnes.', 'A search bar in line with the title, results in four columns.'), fn () => [
                $p->section([$p->inner([$p->row([
                    $title(['align' => 'left', 'font_size' => 32, 'font_size_mobile' => 26]),
                    $p->group([$p->searchForm(['button_text' => 'OK'])], ['width' => '360px', 'width_mobile' => '100%']),
                ], ['direction_mobile' => 'column', 'align_mobile' => 'stretch'])])], ['background_color' => 'global:clair'], 48, 40),
                $p->section([$p->inner([$p->posts(['columns' => 4, 'columns_tablet' => 2, 'count' => 12, 'style' => 'border', 'ratio' => '4:3', 'show_excerpt' => false, 'show_more' => false, 'title_size' => 17, 'gap' => 20])])], [], 48, 72),
            ]],

            ['search-help', $label($T('centre d’aide', 'help centre')), $T('Recherche façon centre d’aide, résultats en liste et bandeau « Vous ne trouvez pas ? Contactez-nous ».', 'Help-centre style search, results in a list and a “Can’t find it? Contact us” band.'), fn () => [
                $p->section([$p->narrow([
                    K::w('icon', ['icon' => 'lucide:circle-help', 'size' => 34, 'color' => '#ffffff', 'bg_color' => 'rgba(255,255,255,0.16)', 'shape' => 'circle', 'box' => 72, 'align' => 'center']),
                    $title(['color' => '#ffffff']),
                    $big(['button_color' => 'global:secondary', 'placeholder' => $T('Posez votre question…', 'Ask your question…')]),
                ], ['max_width' => 720])], ['background_color' => 'global:primary', 'text_color' => '#ffffff'], 80, 72),
                $p->section([K::box([$p->postList(['show_image' => false, 'ratio' => null, 'style' => 'border', 'title_size' => 20, 'gap' => 16])], ['content_width' => 'boxed', 'max_width' => 860, 'padding' => $Z])], [], 56, 56),
                $p->section([$p->card([$p->row([
                    $p->group([
                        K::h($T('Vous ne trouvez pas votre réponse ?', 'Can’t find your answer?'), 'h2', ['font_size' => 26, 'font_size_mobile' => 22, 'font_weight' => '800']),
                        K::p('<p>'.$T('Notre équipe vous répond rapidement, du lundi au vendredi.', 'Our team answers quickly, Monday to Friday.').'</p>', ['color' => 'global:doux']),
                    ], ['gap' => 6]),
                    $p->button($T('Nous contacter', 'Contact us'), '/contact', 'primary', ['size' => 'md']),
                ], ['direction_mobile' => 'column', 'align_mobile' => 'start'])], ['background_color' => 'global:clair', 'border_style' => null, 'border_width' => null, 'border_color' => null, 'padding' => $p->pad(32, 40), 'padding_mobile' => $p->pad(24, 20), 'content_width' => 'boxed', 'max_width' => 860])], [], 0, 80),
            ]],

            ['search-topics', $label($T('avec sujets populaires', 'with popular topics')), $T('Recherche, catégories et étiquettes les plus utilisées pour guider le visiteur, puis les résultats.', 'Search, most used categories and tags to guide the visitor, then the results.'), fn () => [
                $p->section([$p->narrow([
                    $title(),
                    $big(),
                    K::h($T('Sujets populaires', 'Popular topics'), 'p', ['font_size' => 13, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.1em', 'color' => 'global:doux', 'align' => 'center']),
                    $p->terms('tag', ['layout' => 'cloud', 'order' => 'count', 'limit' => 12, 'align' => 'center']),
                ], ['max_width' => 760])], ['background_color' => 'global:clair'], 80, 64),
                $p->section([$p->inner([K::row([
                    K::col([$p->widgetTitle($T('Catégories', 'Categories')), $p->terms('category', ['order' => 'count'])], '25%', ['tag' => 'aside']),
                    K::col([$p->posts(['columns' => 3, 'style' => 'border', 'show_excerpt' => false])], '75%'),
                ], ['gap' => 40, 'align' => 'start'])])], [], 56, 80),
            ]],

            ['search-two-columns', $label($T('grandes cartes', 'large cards')), $T('Deux grands résultats par rangée, image large et résumé : très lisible.', 'Two large results per row, a wide image and an excerpt: very readable.'), fn () => [
                $p->section([$p->narrow([$title(['font_size' => 46]), $big(['radius' => 40])], ['max_width' => 680])], [], 88, 40),
                $p->section([$p->inner([$p->posts(['columns' => 2, 'columns_tablet' => null, 'style' => 'flat', 'ratio' => '16:9', 'title_size' => 26, 'gap' => 40])])], [], 24, 88),
            ]],

            ['search-split', $label($T('titre et recherche côte à côte', 'title beside the search')), $T('Titre et conseil à gauche, recherche à droite dans une carte, puis la grille des résultats.', 'Title and a tip on the left, search on the right in a card, then the results grid.'), fn () => [
                $p->section([$p->inner([K::row([
                    $p->group([
                        $title(['align' => 'left']),
                        K::p('<p>'.$T('Astuce : essayez un mot plus court ou plus général.', 'Tip: try a shorter or more general word.').'</p>', ['color' => 'global:doux']),
                    ], ['width' => '50%', 'gap' => 10]),
                    $p->group([$p->card([$p->searchForm()], ['box_shadow' => $p->shadow(10, 30, 0.08)])], ['width' => '50%']),
                ], ['gap' => 48, 'align' => 'center'])])], ['background_color' => 'global:clair'], 64, 56),
                $p->section([$p->inner([$p->posts(['style' => 'shadow'])])], [], 56, 80),
            ]],

            ['search-latest', $label($T('avec derniers articles', 'with latest posts')), $T('Résultats en grille puis un carrousel des derniers articles, utile quand la recherche ne donne rien.', 'Results in a grid then a carousel of the latest posts, useful when the search finds nothing.'), fn () => [
                $p->section([$p->narrow([$title(), $big()], ['max_width' => 720])], [], 72, 40),
                $p->section([$p->inner([$p->posts(['style' => 'border'])])], [], 24, 64),
                $p->section([
                    K::h($T('Nos derniers articles', 'Our latest posts'), 'h2', ['font_size' => 30, 'font_size_mobile' => 24, 'font_weight' => '800', 'align' => 'center']),
                    $p->inner([$p->posts(['source' => 'latest', 'count' => 8, 'layout' => 'carousel', 'columns' => 4, 'columns_tablet' => 2, 'pagination' => false, 'show_excerpt' => false, 'autoplay' => true, 'interval' => 5, 'arrows' => true, 'dots' => false, 'title_size' => 18])]),
                ], ['background_color' => 'global:clair', 'gap' => 32], 72, 80),
            ]],
        ];
    }
}
