<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Blocks;
use App\Templates\Kit as K;

/** Modèles de page introuvable (erreur 404) du thème. */
final class NotFound
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $label = fn (string $style) => $T('Page introuvable', 'Page not found').' — '.$style;
        $home = fn (string $variant = 'primary', array $s = []) => $p->button($T('Retour à l’accueil', 'Back to home'), '/', $variant, $s);
        $message = fn (array $s = []) => K::p('<p>'.$T('Le lien est peut-être ancien ou l’adresse mal saisie. Pas d’inquiétude : voici de quoi retrouver votre chemin.', 'The link may be old or the address mistyped. Don’t worry: here is how to find your way.').'</p>', $s + ['align' => 'center', 'font_size' => 18, 'color' => 'global:doux']);
        $giant = fn (array $s = []) => K::h('404', 'p', $s + ['font_size' => 160, 'font_size_tablet' => 130, 'font_size_mobile' => 96, 'font_weight' => '900', 'line_height' => '1', 'letter_spacing' => '-0.04em', 'align' => 'center', 'color' => 'global:primary']);
        $full = ['min_height' => '70vh', 'justify' => 'center'];

        return [
            ['404-simple', $T('Page introuvable', 'Page not found'), $T('Grand « 404 », message rassurant, retour à l’accueil et recherche.', 'Big “404”, a reassuring message, a way home and a search.'), fn () => [
                K::section($p->theme('split'), [$p->narrow([
                    K::h('404', 'p', ['font_size' => 120, 'font_size_mobile' => 84, 'font_weight' => '800', 'color' => 'global:primary', 'align' => 'center', 'line_height' => '1']),
                    K::h($T('Cette page n’existe pas ou a été déplacée', 'This page does not exist or has moved'), 'h1', ['font_size' => 32, 'font_size_mobile' => 24, 'font_weight' => '700', 'align' => 'center']),
                    K::p('<p>'.$T('Vérifiez l’adresse, ou cherchez ce qui vous intéresse :', 'Check the address, or search for what you need:').'</p>', ['align' => 'center', 'color' => 'global:doux']),
                    $p->searchForm(),
                    K::buttons([$home()], 'center'),
                ])], ['padding' => $p->pad(120), 'padding_mobile' => ['t' => 72, 'b' => 72]]),
            ]],

            ['404-posts', $T('Page introuvable avec articles', 'Page not found with posts'), $T('Message sur fond sombre et derniers articles pour garder le visiteur.', 'A message on a dark background and the latest posts to keep the visitor.'), fn () => [
                K::section($p->theme('center'), [$p->narrow([
                    K::h($T('Oups, page introuvable', 'Oops, page not found'), 'h1', ['font_size' => 44, 'font_size_mobile' => 30, 'font_weight' => '800', 'align' => 'center', 'color' => '#ffffff']),
                    K::p('<p>'.$T('Le lien est peut-être ancien. Voici de quoi continuer la visite.', 'The link may be old. Here is something to keep you going.').'</p>', ['align' => 'center', 'color' => 'rgba(255,255,255,0.82)']),
                    K::buttons([$home('accent')], 'center'),
                ])], ['background_color' => 'global:secondary']),
                Blocks::posts($p->theme('center'), ['title' => $T('Derniers articles', 'Latest posts'), 'source' => 'latest', 'count' => 3, 'more' => $T('Lire la suite', 'Read more')]),
            ]],

            ['404-dark', $label($T('sombre plein écran', 'dark full screen')), $T('Un « 404 » géant et translucide sur la couleur secondaire, plein écran, avec deux boutons.', 'A giant translucent “404” on the secondary colour, full screen, with two buttons.'), fn () => [
                $p->section([$p->narrow([
                    $giant(['color' => 'rgba(255,255,255,0.16)']),
                    K::h($T('Vous vous êtes égaré', 'You seem to be lost'), 'h1', ['font_size' => 40, 'font_size_mobile' => 28, 'font_weight' => '800', 'align' => 'center', 'color' => '#ffffff', 'margin' => ['t' => -24, 'r' => 0, 'b' => 0, 'l' => 0]]),
                    $message(['color' => 'rgba(255,255,255,0.8)']),
                    K::buttons([$home('accent'), $p->button($T('Nous contacter', 'Contact us'), '/contact', 'outline-light')], 'center'),
                ])], $full + ['background_color' => 'global:secondary', 'text_color' => '#ffffff'], 96),
            ]],

            ['404-gradient', $label($T('dégradé', 'gradient')), $T('Message et recherche en blanc sur un dégradé des couleurs du site.', 'Message and search in white on a gradient of the site colours.'), fn () => [
                $p->section([$p->narrow([
                    K::eyebrow($T('Erreur 404', 'Error 404'), ['align' => 'center', 'color' => 'rgba(255,255,255,0.82)']),
                    K::h($T('Cette page s’est perdue en chemin', 'This page got lost along the way'), 'h1', ['font_size' => 52, 'font_size_tablet' => 42, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.1', 'align' => 'center', 'color' => '#ffffff']),
                    $message(['color' => 'rgba(255,255,255,0.86)']),
                    $p->searchForm(['button_color' => 'global:secondary', 'radius' => 40]),
                    K::buttons([$home('light')], 'center'),
                ], ['max_width' => 720])], $full + ['background_type' => 'gradient', 'gradient_from' => 'global:primary', 'gradient_to' => 'global:secondary', 'gradient_angle' => 135, 'text_color' => '#ffffff'], 96),
            ]],

            ['404-split', $label($T('illustration', 'illustration')), $T('Une grande boussole à gauche, le message, la recherche et les boutons à droite.', 'A large compass on the left, the message, search and buttons on the right.'), fn () => [
                $p->section([$p->inner([K::row([
                    $p->group([K::w('icon', ['icon' => 'lucide:compass', 'size' => 150, 'size_tablet' => 120, 'size_mobile' => 90, 'color' => 'global:primary', 'bg_color' => '#ffffff', 'shape' => 'circle', 'box' => 200, 'align' => 'center'])], ['width' => '40%', 'align' => 'center']),
                    $p->group([
                        K::eyebrow($T('Erreur 404', 'Error 404'), ['color' => 'global:primary']),
                        K::h($T('Impossible de trouver cette page', 'We can’t find this page'), 'h1', ['font_size' => 44, 'font_size_mobile' => 30, 'font_weight' => '800', 'line_height' => '1.15']),
                        $message(['align' => 'left', 'align_mobile' => 'center']),
                        $p->searchForm(),
                        K::buttons([$home(), $p->button($T('Nos services', 'Our services'), '/services', 'outline')]),
                    ], ['width' => '60%', 'gap' => 18]),
                ], ['gap' => 56, 'align' => 'center'])], ['max_width' => 1080])], ['background_color' => 'global:clair'], 112),
            ]],

            ['404-links', $label($T('liens utiles', 'useful links')), $T('Le message puis quatre cartes vers les pages clés du site : accueil, services, actualités, contact.', 'The message then four cards to the key pages of the site: home, services, news, contact.'), fn () => [
                $p->section([
                    $p->narrow([
                        $giant(['font_size' => 110, 'font_size_tablet' => 96, 'font_size_mobile' => 72]),
                        K::h($T('Page introuvable', 'Page not found'), 'h1', ['font_size' => 36, 'font_size_mobile' => 26, 'font_weight' => '800', 'align' => 'center']),
                        $message(),
                    ]),
                    $p->inner([K::grid(array_map(fn ($c) => $p->card([K::w('icon-box', [
                        'icon' => $c[0], 'title' => $c[1], 'text' => '<p>'.$c[2].'</p>', 'link' => $c[3], 'link_text' => $T('Y aller', 'Go'), 'title_tag' => 'h3', 'align' => 'left',
                        'icon_size' => 24, 'icon_color' => 'global:primary', 'icon_bg_color' => 'global:clair', 'icon_shape' => 'rounded', 'icon_box' => 16, 'title_size' => 20,
                    ])]), [
                        ['lucide:house', $T('Accueil', 'Home'), $T('Repartir du début.', 'Start again from the beginning.'), '/'],
                        ['lucide:briefcase', $T('Services', 'Services'), $T('Ce que nous faisons.', 'What we do.'), '/services'],
                        ['lucide:newspaper', $T('Actualités', 'News'), $T('Nos derniers articles.', 'Our latest posts.'), '/blog'],
                        ['lucide:mail', 'Contact', $T('Une question ? Écrivez-nous.', 'A question? Write to us.'), '/contact'],
                    ]), 4)]),
                ], [], 96, 96),
            ]],

            ['404-minimal', $label($T('minimal', 'minimal')), $T('Quelques mots alignés à gauche et un lien de retour : discret et élégant.', 'A few left-aligned words and a link back: discreet and elegant.'), fn () => [
                $p->section([K::box([
                    K::h('404', 'p', ['font_size' => 15, 'font_weight' => '700', 'letter_spacing' => '0.2em', 'color' => 'global:primary']),
                    K::h($T('Cette page n’existe pas.', 'This page does not exist.'), 'h1', ['font_size' => 56, 'font_size_tablet' => 46, 'font_size_mobile' => 34, 'font_weight' => '700', 'line_height' => '1.1', 'letter_spacing' => '-0.02em']),
                    K::p('<p>'.$T('Elle a peut-être été déplacée ou supprimée.', 'It may have been moved or deleted.').' <a href="/" rel="noopener noreferrer">'.$T('Revenir à l’accueil', 'Go back home').' →</a></p>', ['font_size' => 19, 'color' => 'global:doux', 'link_color' => 'global:primary']),
                ], ['content_width' => 'boxed', 'max_width' => 760, 'padding' => Parts::ZERO, 'gap' => 20])], $full, 120),
            ]],

            ['404-categories', $label($T('recherche et catégories', 'search and categories')), $T('Recherche, catégories et étiquettes du blog pour que le visiteur trouve un autre chemin.', 'Search, blog categories and tags so the visitor finds another way.'), fn () => [
                $p->section([$p->narrow([
                    K::h($T('Page introuvable', 'Page not found'), 'h1', ['font_size' => 44, 'font_size_mobile' => 30, 'font_weight' => '800', 'align' => 'center']),
                    $message(),
                    $p->searchForm(['radius' => 12]),
                ], ['max_width' => 680])], ['background_color' => 'global:clair'], 96, 72),
                $p->section([$p->inner([K::row([
                    $p->card([$p->widgetTitle($T('Parcourir les catégories', 'Browse categories')), $p->terms('category', ['layout' => 'inline', 'show_count' => false])], ['width' => '50%']),
                    $p->card([$p->widgetTitle($T('Sujets populaires', 'Popular topics')), $p->terms('tag', ['order' => 'count', 'limit' => 15])], ['width' => '50%']),
                ], ['gap' => 28, 'align' => 'stretch'])], ['max_width' => 1000])], [], 56, 88),
            ]],

            ['404-carousel', $label($T('avec carrousel', 'with carousel')), $T('Un message court puis un carrousel des derniers articles pour prolonger la visite.', 'A short message then a carousel of the latest posts to extend the visit.'), fn () => [
                $p->section([$p->narrow([
                    $giant(['font_size' => 120, 'font_size_tablet' => 100, 'font_size_mobile' => 76]),
                    K::h($T('Cette page a pris des vacances', 'This page has gone on holiday'), 'h1', ['font_size' => 36, 'font_size_mobile' => 26, 'font_weight' => '800', 'align' => 'center']),
                    $message(),
                    K::buttons([$home()], 'center'),
                ])], [], 96, 56),
                $p->section([
                    K::h($T('En attendant, à lire', 'Meanwhile, worth reading'), 'h2', ['font_size' => 28, 'font_size_mobile' => 24, 'font_weight' => '800', 'align' => 'center']),
                    $p->inner([$p->posts(['source' => 'latest', 'count' => 6, 'layout' => 'carousel', 'columns_tablet' => 2, 'pagination' => false, 'show_excerpt' => false, 'autoplay' => true, 'interval' => 5, 'arrows' => true, 'dots' => true])]),
                ], ['background_color' => 'global:clair', 'gap' => 32], 72, 88),
            ]],

            ['404-animated', $label($T('titre animé', 'animated heading')), $T('Un titre qui change de mot (« égarée », « envolée »…) et deux boutons : une touche d’humour.', 'A heading that swaps words (“wandered off”, “flown away”…) and two buttons: a touch of humour.'), fn () => [
                $p->section([$p->narrow([
                    K::w('icon', ['icon' => 'lucide:sparkles', 'size' => 40, 'color' => 'global:accent', 'align' => 'center']),
                    K::w('animated-heading', [
                        'before' => $T('Oups ! Cette page s’est', 'Oops! This page has'), 'words' => $T("égarée\nenvolée\ncachée", "wandered off\nflown away\ngone hiding"), 'after' => '',
                        'effect' => 'rotate', 'tag' => 'h1', 'align' => 'center', 'font_size' => 52, 'font_size_tablet' => 42, 'font_size_mobile' => 30, 'font_weight' => '800', 'words_color' => 'global:primary', 'loop' => true,
                    ]),
                    $message(),
                    K::w('dual-button', ['text_1' => $T('Retour à l’accueil', 'Back to home'), 'url_1' => '/', 'text_2' => $T('Nous contacter', 'Contact us'), 'url_2' => '/contact', 'middle' => $T('ou', 'or'), 'align' => 'center', 'color_1' => 'global:primary', 'color_2' => 'global:secondary', 'text_color_1' => '#ffffff', 'text_color_2' => '#ffffff', 'radius' => 10]),
                ], ['max_width' => 820])], $full, 104),
            ]],

            ['404-card', $label($T('en carte', 'card')), $T('Une carte blanche centrée sur fond clair, avec une icône, le message, la recherche et le retour à l’accueil.', 'A white card centred on a light background, with an icon, the message, search and a way home.'), fn () => [
                $p->section([$p->card([
                    K::w('icon', ['icon' => 'lucide:search', 'size' => 30, 'color' => '#ffffff', 'bg_color' => 'global:primary', 'shape' => 'circle', 'box' => 72, 'align' => 'center']),
                    K::h($T('Erreur 404', 'Error 404'), 'p', ['font_size' => 14, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.12em', 'color' => 'global:primary', 'align' => 'center']),
                    K::h($T('Nous n’avons pas trouvé cette page', 'We couldn’t find this page'), 'h1', ['font_size' => 34, 'font_size_mobile' => 26, 'font_weight' => '800', 'align' => 'center']),
                    $message(['font_size' => 16]),
                    $p->searchForm(),
                    K::buttons([$home()], 'center'),
                ], [
                    'content_width' => 'boxed', 'max_width' => 640, 'align' => 'center', 'gap' => 18, 'padding' => $p->pad(56, 48), 'padding_mobile' => $p->pad(32, 22),
                    'border_radius' => $p->corners(24), 'box_shadow' => $p->shadow(20, 60, 0.1), 'border_style' => null, 'border_width' => null, 'border_color' => null,
                ])], $full + ['background_color' => 'global:clair'], 96),
            ]],

            ['404-contact', $label($T('avec coordonnées', 'with contact details')), $T('Le message à gauche, les coordonnées et un bouton WhatsApp à droite : le visiteur peut vous joindre tout de suite.', 'The message on the left, contact details and a WhatsApp button on the right: the visitor can reach you right away.'), fn () => [
                $p->section([$p->inner([K::row([
                    $p->group([
                        $giant(['align' => 'left', 'align_mobile' => 'center', 'font_size' => 120, 'font_size_mobile' => 80]),
                        K::h($T('Page introuvable', 'Page not found'), 'h1', ['font_size' => 40, 'font_size_mobile' => 28, 'font_weight' => '800', 'align_mobile' => 'center']),
                        $message(['align' => 'left', 'align_mobile' => 'center']),
                        K::buttons([$home()]),
                    ], ['width' => '55%', 'gap' => 16]),
                    $p->card([
                        $p->widgetTitle($T('Besoin d’aide ? Contactez-nous', 'Need help? Contact us')),
                        $p->contact('global:texte', ['icon_color' => 'global:primary', 'gap' => 14]),
                        K::w('button', ['text' => $T('Écrire sur WhatsApp', 'Message us on WhatsApp'), 'url' => 'https://wa.me/', 'new_tab' => true, 'variant' => 'filled', 'size' => 'md', 'bg_color' => 'global:secondary', 'text_color' => '#ffffff', 'border_radius' => 10, 'align' => 'full']),
                    ], ['width' => '45%', 'padding' => $p->pad(32, 32), 'gap' => 18, 'box_shadow' => $p->shadow(12, 40, 0.08)]),
                ], ['gap' => 56, 'align' => 'center'])], ['max_width' => 1080])], $full, 96),
            ]],
        ];
    }
}
