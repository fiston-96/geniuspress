<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Kit as K;

/** Modèles de gabarits d'article du thème. */
final class Singles
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $Z = Parts::ZERO;
        $label = fn (string $style) => $T('Article', 'Post').' — '.$style;
        $more = fn (string $title = '', string $bg = 'global:clair') => $p->section([
            K::h($title ?: $T('À lire aussi', 'Keep reading'), 'h2', ['font_size' => 32, 'font_size_mobile' => 26, 'font_weight' => '800', 'align' => 'center']),
            $p->inner([$p->posts(['source' => 'latest', 'count' => 3, 'pagination' => false, 'columns_tablet' => null])]),
        ], ['background_color' => $bg]);
        $end = fn () => [$p->tags(), $p->share(), K::w('divider', ['color' => Parts::LINE]), K::w('post-nav', ['show_titles' => true])];
        $body = fn (array $s = []) => K::box(array_merge([K::w('post-content', [])], $end()), $s + ['content_width' => 'boxed', 'max_width' => 760, 'padding' => $Z, 'gap' => 28]);

        return [
            ['single-light', $label($T('clair', 'light')), $T('Titre sur fond clair, lecture aérée.', 'Title on a light background, airy reading.'), fn () => $p->blogKit('split', 'single')],
            ['single-dark', $label($T('sombre', 'dark')), $T('Titre sur la couleur secondaire, texte blanc.', 'Title on the secondary colour, white text.'), fn () => $p->blogKit('center', 'single')],
            ['single-gradient', $label($T('dégradé', 'gradient')), $T('Titre sur un dégradé des couleurs du site.', 'Title on a gradient of the site colours.'), fn () => $p->blogKit('gradient', 'single')],

            ['single-sidebar', $label($T('barre latérale', 'sidebar')), $T('Article à gauche, barre latérale à droite : recherche, catégories, articles récents et étiquettes.', 'Post on the left, sidebar on the right: search, categories, recent posts and tags.'), fn () => [
                $p->section([$p->inner([
                    $p->breadcrumbs(),
                    $p->postTitle(['font_size' => 44]),
                    $p->meta(),
                ], ['gap' => 16])], ['background_color' => 'global:clair'], 64, 56),
                $p->section([$p->inner([K::row([
                    K::col(array_merge([K::w('post-image', ['ratio' => '16:9', 'radius' => 14]), K::w('post-content', [])], $end()), '68%', ['gap' => 28]),
                    K::col($p->sidebar(), '32%', ['tag' => 'aside', 'gap' => 24]),
                ], ['gap' => 48, 'align' => 'start'])])], [], 56, 80),
            ]],

            ['single-hero-image', $label($T('image plein écran', 'full-width image')), $T('L’image de l’article sur toute la largeur, le titre dans une carte qui la chevauche.', 'The post image across the full width, the title in a card overlapping it.'), fn () => [
                K::box([K::w('post-image', ['ratio' => '21:9'])], ['content_width' => 'full', 'padding' => $Z, 'gap' => 0]),
                $p->section([K::box([
                    $p->category(['align' => 'center']),
                    $p->postTitle(['align' => 'center', 'font_size' => 48]),
                    $p->meta(['align' => 'center', 'show_category' => false]),
                ], [
                    'content_width' => 'boxed', 'max_width' => 920, 'background_color' => '#ffffff', 'align' => 'center', 'gap' => 16,
                    'padding' => $p->pad(48, 56), 'padding_mobile' => $p->pad(28, 22), 'border_radius' => $p->corners(20), 'box_shadow' => $p->shadow(20, 60, 0.14),
                    'margin' => ['t' => -150, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_tablet' => ['t' => -100], 'margin_mobile' => ['t' => -40],
                ])], [], 0, 24),
                $p->section([$body()], [], 32, 72),
                $more(),
            ]],

            ['single-title-over-image', $label($T('titre sur l’image', 'title over the image')), $T('Le titre en blanc posé sur le bas de l’image, sur un voile sombre : un style de couverture.', 'The title in white on the bottom of the image, over a dark veil: a cover style.'), fn () => [
                $p->section([K::box([
                    K::w('post-image', ['ratio' => '21:9']),
                    K::box([
                        $p->category(['link_color' => 'global:accent']),
                        $p->postTitle(['color' => '#ffffff', 'font_size' => 52, 'font_size_mobile' => 28]),
                        $p->meta(['show_category' => false, 'color' => 'rgba(255,255,255,0.82)', 'link_color' => '#ffffff']),
                    ], [
                        'gap' => 12, 'z_index' => 2, 'padding' => ['t' => 120, 'r' => 48, 'b' => 44, 'l' => 48], 'padding_tablet' => ['t' => 80, 'r' => 36, 'b' => 36, 'l' => 36], 'padding_mobile' => $p->pad(28, 22),
                        'margin' => ['t' => -300, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_tablet' => ['t' => -200], 'margin_mobile' => ['t' => 0],
                        'background_type' => 'gradient', 'gradient_from' => 'rgba(0,0,0,0)', 'gradient_to' => 'rgba(0,0,0,0.85)', 'gradient_angle' => 180, 'text_color' => '#ffffff',
                    ]),
                ], ['content_width' => 'boxed', 'max_width' => 1200, 'padding' => $Z, 'gap' => 0, 'background_color' => 'global:secondary', 'border_radius' => $p->corners(20), 'overflow' => 'hidden'])], [], 32, 24),
                $p->section([$body()], [], 40, 72),
                $more(),
            ]],

            ['single-magazine', $label('magazine'), $T('Grand titre aligné à gauche, chapô, image large et boutons de partage qui suivent la lecture.', 'A large left-aligned title, a standfirst, a wide image and share buttons that follow the reading.'), fn () => [
                $p->section([$p->inner([
                    $p->category(['text_transform' => null]),
                    $p->postTitle(['font_size' => 60, 'font_size_tablet' => 46, 'font_size_mobile' => 32, 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
                    K::w('post-excerpt', ['length' => 220, 'font_size' => 22, 'font_size_mobile' => 18, 'line_height' => '1.5', 'color' => 'global:doux']),
                    $p->meta(['show_category' => false]),
                ], ['gap' => 18, 'max_width' => 1000])], [], 72, 32),
                $p->section([$p->inner([K::w('post-image', ['ratio' => '3:2', 'radius' => 4])])], [], 0, 40),
                $p->section([$p->inner([K::row([
                    $p->group([K::h($T('Partager', 'Share'), 'p', ['font_size' => 12, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.1em', 'color' => 'global:doux']), $p->share(['label' => null, 'style' => 'outline', 'size' => 40, 'copy' => true, 'telegram' => false])], [
                        'width' => '90px', 'sticky' => 'top', 'sticky_offset' => 120, 'sticky_devices' => 'desktop', 'hide_mobile' => true,
                    ]),
                    K::box([K::w('post-content', ['font_size' => 19]), $p->tags(), $p->share(['hide_desktop' => true, 'hide_tablet' => true]), K::w('divider', ['color' => Parts::LINE]), K::w('post-nav', ['show_titles' => true])], ['padding' => $Z, 'gap' => 28, 'max_width' => 760, 'content_width' => 'boxed', 'grow' => true]),
                ], ['direction_mobile' => 'column', 'gap' => 40, 'align' => 'start', 'max_width' => 900])])], [], 0, 72),
                $more($T('Dans la même rubrique', 'In the same section'), 'global:clair'),
            ]],

            ['single-reading', $label($T('lecture confortable', 'comfortable reading')), $T('Barre de progression de lecture, colonne étroite et grand texte : idéal pour les longs articles.', 'Reading progress bar, a narrow column and large text: ideal for long reads.'), fn () => [
                K::w('reading-progress', ['color' => 'global:primary', 'height' => 4, 'position' => 'top']),
                $p->section([$p->narrow([
                    $p->category(['align' => 'center']),
                    $p->postTitle(['align' => 'center', 'font_size' => 50]),
                    $p->meta(['align' => 'center', 'show_category' => false]),
                ], ['max_width' => 720, 'gap' => 18])], [], 88, 40),
                $p->section([$p->inner([K::w('post-image', ['ratio' => '16:9', 'radius' => 18])], ['max_width' => 1000])], [], 0, 48),
                $p->section([K::box([K::w('post-content', ['font_size' => 20, 'font_size_mobile' => 18]), ...$end()], ['content_width' => 'boxed', 'max_width' => 680, 'padding' => $Z, 'gap' => 32])], [], 0, 80),
                K::w('back-to-top', ['position' => 'right', 'bg_color' => 'global:primary', 'color' => '#ffffff', 'shape' => 'circle']),
            ]],

            ['single-split', $label($T('titre et image côte à côte', 'title beside the image')), $T('Titre, chapô et auteur à gauche, image à droite, sur fond clair.', 'Title, standfirst and author on the left, image on the right, on a light background.'), fn () => [
                $p->section([$p->inner([K::row([
                    $p->group([
                        $p->breadcrumbs(),
                        $p->postTitle(['font_size' => 46]),
                        K::w('post-excerpt', ['length' => 180, 'font_size' => 18, 'color' => 'global:doux', 'line_height' => '1.6']),
                        $p->meta(),
                    ], ['width' => '50%', 'gap' => 18, 'justify' => 'center']),
                    $p->group([K::w('post-image', ['ratio' => '4:3', 'radius' => 20])], ['width' => '50%']),
                ], ['gap' => 56, 'align' => 'center'])])], ['background_color' => 'global:clair'], 72),
                $p->section([$body()], [], 56, 72),
                $more('', '#ffffff'),
            ]],

            ['single-card', $label($T('en carte', 'card')), $T('Bandeau dégradé avec le titre, puis l’article dans une grande carte blanche sur fond clair.', 'A gradient band with the title, then the post in a large white card on a light background.'), fn () => [
                $p->section([$p->narrow([
                    $p->breadcrumbs(['align' => 'center', 'color' => Parts::WHITE, 'link_color' => '#ffffff']),
                    $p->postTitle(['align' => 'center', 'color' => '#ffffff']),
                    $p->meta(['align' => 'center', 'color' => Parts::WHITE, 'link_color' => '#ffffff']),
                ], ['max_width' => 860, 'gap' => 16])], ['background_type' => 'gradient', 'gradient_from' => 'global:primary', 'gradient_to' => 'global:secondary', 'gradient_angle' => 135, 'text_color' => '#ffffff'], 88, 168),
                $p->section([K::box([
                    K::w('post-image', ['ratio' => '16:9', 'radius' => 14]),
                    K::w('post-content', []),
                    ...$end(),
                ], [
                    'content_width' => 'boxed', 'max_width' => 900, 'background_color' => '#ffffff', 'gap' => 28, 'padding' => $p->pad(48, 56), 'padding_mobile' => $p->pad(24, 18),
                    'border_radius' => $p->corners(20), 'box_shadow' => $p->shadow(16, 50, 0.1), 'margin' => ['t' => -140, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_mobile' => ['t' => -90],
                ])], ['background_color' => 'global:clair'], 0, 80),
                $more('', '#ffffff'),
            ]],

            ['single-minimal', $label($T('minimal', 'minimal')), $T('Sans image ni décor : titre, date et texte dans une colonne sobre, pour une chronique ou un communiqué.', 'No image, no decoration: title, date and text in a clean column, for a column or a press release.'), fn () => [
                $p->section([K::box([
                    K::w('post-meta', ['show_date' => true, 'show_author' => false, 'show_category' => true, 'show_reading' => false, 'icons' => false, 'color' => 'global:doux', 'link_color' => 'global:primary', 'font_size' => 14]),
                    $p->postTitle(['font_size' => 42, 'font_weight' => '700']),
                    K::w('divider', ['color' => 'global:primary', 'thickness' => 3, 'width' => 10, 'align' => 'left']),
                    K::w('post-content', ['font_size' => 18]),
                    $p->tags(),
                    K::w('divider', ['color' => Parts::LINE]),
                    K::w('post-nav', ['show_titles' => true]),
                ], ['content_width' => 'boxed', 'max_width' => 700, 'padding' => $Z, 'gap' => 24])], [], 88, 88),
            ]],

            ['single-news', $label($T('actualité', 'news')), $T('Fil d’Ariane, titre, image légendée par l’extrait et encadré « Les plus récents » : le style d’un journal.', 'Breadcrumbs, title, an image captioned by the excerpt and a “Latest” box: a newspaper style.'), fn () => [
                $p->section([$p->inner([
                    $p->breadcrumbs(),
                    $p->postTitle(['font_size' => 42, 'font_weight' => '700', 'line_height' => '1.2']),
                    $p->meta(['icons' => false, 'show_reading' => false, 'font_size' => 14]),
                    $p->share(['label' => null, 'size' => 34, 'shape' => 'rounded']),
                ], ['gap' => 14, 'padding' => ['t' => 0, 'r' => 0, 'b' => 24, 'l' => 0], 'border_style' => 'solid', 'border_width' => $p->edge('b'), 'border_color' => Parts::LINE])], [], 48, 24),
                $p->section([$p->inner([K::row([
                    K::col([
                        K::w('post-image', ['ratio' => '16:9', 'radius' => 0]),
                        K::w('post-excerpt', ['length' => 200, 'font_size' => 15, 'color' => 'global:doux', 'font_style' => 'italic']),
                        K::w('post-content', ['font_size' => 18]),
                        $p->tags(),
                        K::w('post-nav', ['show_titles' => true]),
                    ], '70%', ['gap' => 24]),
                    K::col([
                        K::box([$p->widgetTitle($T('Les plus récents', 'Latest'))], ['padding' => ['t' => 0, 'r' => 0, 'b' => 10, 'l' => 0], 'border_style' => 'solid', 'border_width' => $p->edge('b', 3), 'border_color' => 'global:primary']),
                        $p->postList(['source' => 'latest', 'count' => 5, 'pagination' => false, 'show_excerpt' => false, 'show_image' => false, 'show_more' => false, 'more_text' => null, 'title_size' => 17, 'gap' => 18]),
                        $p->sidebar(['newsletter'])[0],
                    ], '30%', ['tag' => 'aside', 'gap' => 20]),
                ], ['gap' => 48, 'align' => 'start'])])], [], 32, 80),
            ]],
        ];
    }
}
