<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Kit as K;

/** Modèles de pages des articles (blog, catégories, étiquettes) du thème. */
final class Archives
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $label = fn (string $style) => $T('Page des articles', 'Blog page').' — '.$style;
        $grid = $T('Grille des articles avec recherche. ', 'Post grid with search. ');
        $search = fn (array $s = []) => $p->searchForm($s + ['placeholder' => $T('Rechercher un article…', 'Search posts…')]);
        $hero = fn (array $children, array $s = [], int $top = 80, int $bottom = 72) => $p->section([$p->narrow($children, ['max_width' => 720, 'gap' => 20])], $s + ['background_color' => 'global:clair'], $top, $bottom);

        return [
            ['archive-light', $label($T('clair', 'light')), $grid.$T('Titre sur fond clair, lecture aérée.', 'Title on a light background, airy reading.'), fn () => $p->blogKit('split', 'archive')],
            ['archive-dark', $label($T('sombre', 'dark')), $grid.$T('Titre sur la couleur secondaire, texte blanc.', 'Title on the secondary colour, white text.'), fn () => $p->blogKit('center', 'archive')],
            ['archive-gradient', $label($T('dégradé', 'gradient')), $grid.$T('Titre sur un dégradé des couleurs du site.', 'Title on a gradient of the site colours.'), fn () => $p->blogKit('gradient', 'archive')],

            ['archive-list', $label($T('liste et barre latérale', 'list and sidebar')), $T('Articles en liste, image à gauche et résumé à droite, avec une barre latérale.', 'Posts in a list, image on the left and summary on the right, with a sidebar.'), fn () => [
                $hero([$p->archiveTitle(['show_prefix' => true])], [], 64, 56),
                $p->section([$p->inner([K::row([
                    K::col([$p->postList(['gap' => 40])], '68%'),
                    K::col($p->sidebar(), '32%', ['tag' => 'aside', 'gap' => 24]),
                ], ['gap' => 48, 'align' => 'start'])])], [], 56, 80),
            ]],

            ['archive-magazine', $label('magazine'), $T('Deux articles à la une en grand, puis tous les articles en grille : l’allure d’un magazine.', 'Two featured posts in large format, then all posts in a grid: the look of a magazine.'), fn () => [
                $p->section([$p->inner([$p->row([
                    $p->archiveTitle(['align' => 'left', 'show_description' => false, 'font_size' => 56, 'font_size_tablet' => 44, 'font_size_mobile' => 34, 'letter_spacing' => '-0.02em']),
                    $p->group([$search(['radius' => 40])], ['width' => '360px', 'hide_mobile' => true]),
                ], ['padding' => ['t' => 0, 'r' => 0, 'b' => 24, 'l' => 0], 'border_style' => 'solid', 'border_width' => $p->edge('b', 3), 'border_color' => 'global:secondary'])])], [], 64, 32),
                $p->section([$p->inner([$p->posts(['source' => 'latest', 'count' => 2, 'columns' => 2, 'columns_tablet' => null, 'pagination' => false, 'style' => 'flat', 'ratio' => '3:2', 'title_size' => 30])])], [], 0, 40),
                $p->section([
                    K::eyebrow($T('Tous les articles', 'All posts'), ['color' => 'global:primary']),
                    $p->inner([$p->posts(['style' => 'flat', 'show_excerpt' => false, 'ratio' => '4:3', 'title_size' => 19])]),
                ], ['gap' => 24], 32, 80),
            ]],

            ['archive-carousel', $label($T('carrousel à la une', 'featured carousel')), $T('Un carrousel des derniers articles qui défile tout seul, puis la grille complète.', 'A carousel of the latest posts that scrolls by itself, then the full grid.'), fn () => [
                $hero([$p->archiveTitle(['color' => '#ffffff']), $search(['button_color' => 'global:accent'])], ['background_color' => 'global:secondary', 'text_color' => '#ffffff'], 80, 64),
                $p->section([
                    K::h($T('À la une', 'Featured'), 'h2', ['font_size' => 28, 'font_weight' => '800']),
                    $p->inner([$p->posts(['source' => 'latest', 'count' => 6, 'layout' => 'carousel', 'columns_tablet' => 2, 'pagination' => false, 'autoplay' => true, 'interval' => 5, 'arrows' => true, 'dots' => true, 'show_excerpt' => false])]),
                ], ['background_color' => 'global:clair', 'gap' => 28], 56),
                $p->section([
                    K::h($T('Tous les articles', 'All posts'), 'h2', ['font_size' => 28, 'font_weight' => '800']),
                    $p->inner([$p->posts(['style' => 'border'])]),
                ], ['gap' => 28], 64, 80),
            ]],

            ['archive-categories', $label($T('filtre par catégorie', 'category filter')), $T('Les catégories en boutons au-dessus de la grille, pour trier les articles d’un clic.', 'Categories as buttons above the grid, to sort posts in one click.'), fn () => [
                $hero([
                    K::eyebrow($T('Le blog', 'The blog'), ['align' => 'center', 'color' => 'global:primary']),
                    $p->archiveTitle(),
                    $p->terms('category', ['layout' => 'inline', 'show_count' => false, 'align' => 'center', 'font_size' => 15]),
                ]),
                $p->section([$p->inner([$p->posts(['style' => 'shadow', 'show_category' => true])])], [], 64, 80),
            ]],

            ['archive-two-columns', $label($T('grandes cartes', 'large cards')), $T('Deux grandes cartes par rangée avec de belles images : pour un blog photo ou de voyage.', 'Two large cards per row with beautiful images: for a photo or travel blog.'), fn () => [
                $p->section([$p->narrow([$p->archiveTitle(['font_size' => 52]), $search(['radius' => 40])], ['max_width' => 680])], [], 88, 40),
                $p->section([$p->inner([$p->posts(['columns' => 2, 'columns_tablet' => null, 'style' => 'flat', 'ratio' => '3:2', 'title_size' => 26, 'gap' => 40])])], [], 24, 88),
            ]],

            ['archive-compact', $label($T('grille compacte', 'compact grid')), $T('Quatre articles par rangée, sans résumé : beaucoup d’articles d’un coup d’œil.', 'Four posts per row, without excerpts: many posts at a glance.'), fn () => [
                $p->section([$p->inner([$p->row([
                    $p->archiveTitle(['align' => 'left', 'font_size' => 36, 'font_size_mobile' => 28, 'show_description' => false]),
                    $p->group([$search(['button_text' => 'OK'])], ['width' => '320px', 'hide_mobile' => true]),
                ])])], ['background_color' => 'global:clair'], 48, 40),
                $p->section([$p->inner([$p->posts(['columns' => 4, 'columns_tablet' => 2, 'count' => 12, 'style' => 'border', 'ratio' => '1:1', 'show_excerpt' => false, 'show_more' => false, 'title_size' => 17, 'gap' => 20])])], [], 48, 72),
            ]],

            ['archive-editorial', $label($T('liste éditoriale', 'editorial list')), $T('Une liste de titres sans images, avec date et résumé : sobre et rapide à parcourir.', 'A list of titles without images, with date and excerpt: clean and quick to browse.'), fn () => [
                $p->section([K::box([
                    $p->archiveTitle(['align' => 'left', 'font_size' => 52, 'font_size_mobile' => 34]),
                    K::w('divider', ['color' => 'global:secondary', 'thickness' => 2]),
                ], ['content_width' => 'boxed', 'max_width' => 820, 'padding' => Parts::ZERO, 'gap' => 20])], [], 88, 24),
                $p->section([K::box([$p->postList(['show_image' => false, 'style' => 'flat', 'title_size' => 28, 'gap' => 36, 'ratio' => null])], ['content_width' => 'boxed', 'max_width' => 820, 'padding' => Parts::ZERO])], [], 24, 88),
            ]],

            ['archive-newsletter', $label($T('avec newsletter', 'with newsletter')), $T('Titre centré, grille des articles puis un bandeau d’inscription à la newsletter.', 'A centred title, the post grid, then a newsletter sign-up band.'), fn () => [
                $hero([$p->archiveTitle(), $search()], ['background_type' => 'gradient', 'gradient_from' => 'global:clair', 'gradient_to' => '#ffffff', 'gradient_angle' => 180]),
                $p->section([$p->inner([$p->posts(['style' => 'shadow'])])], [], 48, 72),
                $p->newsletterBand(),
            ]],

            ['archive-split', $label($T('titre à gauche', 'title on the left')), $T('Titre et catégories dans une colonne fixe à gauche, articles en grille à droite.', 'Title and categories in a fixed column on the left, posts in a grid on the right.'), fn () => [
                $p->section([$p->inner([K::row([
                    K::col([
                        $p->breadcrumbs(),
                        $p->archiveTitle(['align' => 'left', 'font_size' => 40, 'font_size_mobile' => 30]),
                        $search(['button_text' => 'OK']),
                        $p->widgetTitle($T('Catégories', 'Categories')),
                        $p->terms('category', ['layout' => 'list']),
                    ], '30%', ['gap' => 20, 'sticky' => 'top', 'sticky_offset' => 110, 'sticky_devices' => 'desktop']),
                    K::col([$p->posts(['columns' => 2, 'columns_tablet' => null, 'style' => 'border', 'ratio' => '16:9'])], '70%'),
                ], ['gap' => 56, 'align' => 'start'])])], [], 72, 88),
            ]],
        ];
    }
}
