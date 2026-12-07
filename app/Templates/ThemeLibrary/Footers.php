<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Kit as K;

/** Modèles de pieds de page du thème. */
final class Footers
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $W = Parts::WHITE;
        $white = ['color' => '#ffffff'];
        $tagline = fn (string $color = Parts::WHITE) => K::p('<p>{{site.tagline}}</p>', ['color' => $color, 'font_size' => 15]);
        $list = fn (array $items, string $color = Parts::WHITE) => K::w('links', ['items' => $items, 'layout' => 'vertical', 'color' => $color]);
        $socialDark = fn (array $s = []) => $p->social($s + ['color_mode' => 'custom', 'color' => '#ffffff', 'bg_color' => 'rgba(255,255,255,0.12)']);

        return [
            ['footer-columns', $T('Pied de page en colonnes', 'Footer with columns'), $T('Présentation, liens, coordonnées et newsletter sur fond sombre.', 'About, links, contact details and newsletter on a dark background.'), fn () => [
                $p->footer([
                    $p->inner([$p->columns([
                        [[$p->logo(['height_mobile' => null] + $white), $tagline(), $socialDark()], '30%', 'brand'],
                        [[$p->heading($T('Navigation', 'Navigation'), $white), $list($p->pages())], '18%', 'links'],
                        [[$p->heading($T('Nous joindre', 'Get in touch'), $white), $p->contact()], '24%', 'wide'],
                        [[$p->heading('Newsletter', $white), K::p('<p>'.$T('Nos nouvelles, une fois par mois.', 'Our news, once a month.').'</p>', ['color' => $W, 'font_size' => 15]), K::w('newsletter', ['layout' => 'stacked', 'button_text' => $T('Je m’inscris', 'Subscribe'), 'button_color' => 'global:accent', 'field_radius' => 8, 'custom_css' => 'selector .gp-news .gp-btn { color: var(--gp-secondary); }'])], '28%', 'wide'],
                    ])]),
                    $p->bottom(),
                ]),
            ]],

            ['footer-centered', $T('Pied de page centré', 'Centered footer'), $T('Logo, liens et réseaux au centre, sur fond clair.', 'Logo, links and social icons centred, on a light background.'), fn () => [
                K::box([$p->inner([
                    $p->logo(['align' => 'center', 'height_mobile' => null]),
                    K::w('links', ['items' => $p->pages(), 'layout' => 'horizontal', 'color' => 'global:texte', 'custom_css' => 'selector ul { justify-content: center; }']),
                    $p->social(['align' => 'center', 'color_mode' => 'custom', 'color' => 'global:primary', 'shape' => 'none', 'size' => 18]),
                    $p->copyright(['color' => 'global:doux', 'align' => 'center']),
                ], ['gap' => 20, 'align' => 'center'])], ['background_color' => 'global:clair', 'padding' => $p->pad(56)]),
            ]],

            ['footer-cta', $T('Appel à l’action et pied de page', 'Call to action and footer'), $T('Un bandeau « Parlons de votre projet » au-dessus d’un pied de page complet.', 'A “Let’s talk about your project” band above a full footer.'), fn () => [
                K::box([$p->row([
                    $p->group([K::h($T('Parlons de votre projet', 'Let’s talk about your project'), 'h2', ['font_size' => 32, 'font_size_mobile' => 26, 'font_weight' => '800', 'color' => '#ffffff']), K::p('<p>'.$T('Une question, un partenariat, un devis ? Nous répondons sous 24 heures.', 'A question, a partnership, a quote? We answer within 24 hours.').'</p>', ['color' => 'rgba(255,255,255,0.88)'])], ['gap' => 8]),
                    $p->button($T('Nous contacter', 'Contact us'), '/contact', 'light'),
                ], ['wrap' => 'wrap', 'direction_mobile' => 'column', 'align_mobile' => 'start'])], ['background_color' => 'global:primary', 'padding' => $p->pad(48)]),
                $p->footer([
                    $p->inner([$p->columns([
                        [[$p->logo(['height' => 40, 'height_mobile' => null] + $white), $tagline()], '40%', 'brand'],
                        [[$p->heading($T('Liens', 'Links'), $white), $list($p->pages())], '25%', 'links'],
                        [[$p->heading('Contact', $white), $p->contact(), $socialDark()], '35%', 'wide'],
                    ])]),
                    $p->bottom(),
                ], ['padding' => ['t' => 64, 'r' => 20, 'b' => 28, 'l' => 20], 'padding_mobile' => null, 'gap' => 44]),
            ]],

            ['footer-minimal', $T('Pied de page minimal', 'Minimal footer'), $T('Une seule ligne : droits d’auteur à gauche, liens à droite.', 'A single line: copyright on the left, links on the right.'), fn () => [
                K::box([$p->row([
                    $p->copyright(['color' => 'global:doux']),
                    K::w('links', ['items' => $p->legal(), 'layout' => 'horizontal', 'color' => 'global:doux']),
                ], ['wrap' => 'wrap', 'direction_mobile' => 'column'])], ['background_color' => '#ffffff', 'padding' => $p->pad(24), 'border_style' => 'solid', 'border_width' => $p->edge('t'), 'border_color' => Parts::LINE]),
            ]],

            ['footer-light', $T('Pied de page clair à 4 colonnes', 'Light 4-column footer'), $T('Présentation, services, entreprise et coordonnées sur fond clair, sobre et lisible.', 'About, services, company and contact details on a light background, clean and readable.'), fn () => [
                $p->footer([
                    $p->inner([$p->columns([
                        [[$p->logo(), $tagline('global:doux'), $p->social(['color_mode' => 'custom', 'color' => 'global:secondary', 'color_hover' => 'global:primary', 'bg_color' => '#ffffff'])], '34%', 'brand'],
                        [[$p->heading($T('Services', 'Services'), ['color' => 'global:secondary']), $list($p->services(), 'global:texte')], '22%', 'links'],
                        [[$p->heading($T('L’entreprise', 'Company'), ['color' => 'global:secondary']), $list($p->company(), 'global:texte')], '22%', 'links'],
                        [[$p->heading('Contact', ['color' => 'global:secondary']), $p->contact('global:texte', ['icon_color' => 'global:primary'])], '22%', 'wide'],
                    ])]),
                    $p->bottom('global:doux', Parts::LINE),
                ], ['background_color' => 'global:clair', 'text_color' => null, 'border_style' => 'solid', 'border_width' => $p->edge('t'), 'border_color' => Parts::LINE]),
            ]],

            ['footer-five', $T('Pied de page à 5 colonnes', '5-column footer'), $T('Présentation, trois listes de liens et coordonnées : complet, pour un site riche en contenus.', 'About, three link lists and contact details: complete, for a content-rich site.'), fn () => [
                $p->footer([
                    $p->inner([$p->columns([
                        // Listes à 16 % : « Accompagnement » tient encore sur un portable de 1280 px.
                        [[$p->logo($white), $tagline(), $socialDark()], '24%', 'brand'],
                        [[$p->heading($T('Navigation', 'Navigation'), $white), $list($p->pages())], '16%', 'links'],
                        [[$p->heading($T('Services', 'Services'), $white), $list($p->services())], '16%', 'links'],
                        [[$p->heading($T('Ressources', 'Resources'), $white), $list($p->resources())], '16%', 'links'],
                        [[$p->heading('Contact', $white), $p->contact()], '28%', 'wide'],
                    ], 32)]),
                    $p->bottom(),
                ]),
            ]],

            ['footer-newsletter', $T('Pied de page avec newsletter', 'Footer with newsletter'), $T('Un grand encadré d’inscription à la newsletter, puis logo, liens et réseaux.', 'A large newsletter sign-up box, then logo, links and social icons.'), fn () => [
                $p->footer([
                    $p->inner([K::row([
                        $p->group([
                            K::h($T('Recevez nos nouvelles', 'Get our news'), 'h2', ['font_size' => 30, 'font_size_mobile' => 24, 'font_weight' => '800', 'color' => '#ffffff']),
                            K::p('<p>'.$T('Actualités, conseils et invitations, une fois par mois. Désinscription en un clic.', 'News, tips and invitations, once a month. Unsubscribe in one click.').'</p>', ['color' => 'rgba(255,255,255,0.88)']),
                        ], ['width' => '50%', 'gap' => 8]),
                        $p->group([K::w('newsletter', ['layout' => 'inline', 'button_text' => $T('Je m’inscris', 'Subscribe'), 'button_color' => 'global:secondary', 'field_radius' => 8])], ['width' => '50%']),
                    ], ['align' => 'center', 'gap' => 40])], ['background_color' => 'global:primary', 'border_radius' => $p->corners(20), 'padding' => $p->pad(44, 48), 'padding_mobile' => $p->pad(32, 24)]),
                    $p->inner([$p->columns([
                        [[$p->logo($white), $tagline()], '40%', 'brand'],
                        [[$p->heading($T('Navigation', 'Navigation'), $white), $list($p->pages())], '20%', 'links'],
                        [[$p->heading($T('Ressources', 'Resources'), $white), $list($p->resources())], '20%', 'links'],
                        [[$p->heading($T('Suivez-nous', 'Follow us'), $white), $socialDark()], '20%', 'wide'],
                    ])]),
                    $p->bottom(),
                ], ['padding' => ['t' => 56, 'r' => 20, 'b' => 28, 'l' => 20]]),
            ]],

            ['footer-map', $T('Pied de page avec carte', 'Footer with map'), $T('Coordonnées et réseaux à côté d’une carte : pour un commerce, un cabinet ou un lieu à visiter.', 'Contact details and social links next to a map: for a shop, a practice or a place to visit.'), fn () => [
                $p->footer([
                    $p->inner([K::row([
                        K::col([
                            $p->logo($white), $tagline(),
                            $p->heading($T('Nous trouver', 'Find us'), $white + ['margin' => ['t' => 8, 'r' => 0, 'b' => 0, 'l' => 0]]),
                            $p->contact(),
                            $socialDark(),
                        ], '40%'),
                        K::col([K::w('map', ['address' => $T('Votre adresse, Ville', 'Your address, City'), 'zoom' => 15, 'height' => 340, 'height_mobile' => 260, 'radius' => 16, 'grayscale' => true])], '60%'),
                    ], ['gap' => 48, 'align' => 'center'])]),
                    $p->bottom(),
                ]),
            ]],

            ['footer-hours', $T('Pied de page avec horaires', 'Footer with opening hours'), $T('Présentation, horaires d’ouverture et adresse avec bouton d’itinéraire : pour un restaurant ou une boutique.', 'About, opening hours and address with a directions button: for a restaurant or a shop.'), fn () => [
                $p->footer([
                    $p->inner([$p->columns([
                        [[$p->logo($white), $tagline(), $socialDark()], '34%', 'brand'],
                        [[$p->heading($T('Horaires', 'Opening hours'), $white), $p->hours(['color' => $W, 'hours_color' => '#ffffff', 'highlight_color' => 'global:accent'])], '33%', 'wide'],
                        [[
                            $p->heading($T('Adresse', 'Address'), $white),
                            $p->contact(),
                            $p->button($T('Itinéraire', 'Get directions'), 'https://www.google.com/maps', 'accent', ['size' => 'md', 'new_tab' => true]),
                        ], '33%', 'wide'],
                    ], 48)]),
                    $p->bottom(),
                ], ['background_color' => 'global:texte']),
            ]],

            ['footer-big-cta', $T('Grand appel à l’action', 'Big call to action'), $T('Un grand titre et deux boutons sur un dégradé des couleurs du site, puis une ligne de liens.', 'A big heading and two buttons on a gradient of the site colours, then a row of links.'), fn () => [
                K::box([
                    $p->narrow([
                        K::eyebrow($T('Prêt à commencer ?', 'Ready to start?'), ['align' => 'center']),
                        K::h($T('Construisons ensemble votre prochain projet', 'Let’s build your next project together'), 'h2', ['font_size' => 52, 'font_size_tablet' => 42, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.1', 'align' => 'center', 'color' => '#ffffff']),
                        K::p('<p>'.$T('Un premier échange est gratuit et sans engagement.', 'A first conversation is free and with no commitment.').'</p>', ['align' => 'center', 'font_size' => 18, 'color' => 'rgba(255,255,255,0.88)']),
                        K::buttons([$p->button($T('Prendre rendez-vous', 'Book a meeting'), '/contact', 'light'), $p->button($T('Voir nos services', 'See our services'), '/services', 'outline-light')], 'center'),
                    ], ['max_width' => 860]),
                    $p->inner([$p->row([
                        $p->logo($white + ['height' => 36, 'height_mobile' => null]),
                        K::w('links', ['items' => $p->pages(), 'layout' => 'horizontal', 'color' => $W, 'hide_mobile' => true]),
                        $p->social(['color_mode' => 'custom', 'color' => '#ffffff', 'shape' => 'none', 'size' => 16, 'align' => 'right']),
                    ])], ['padding' => ['t' => 40, 'r' => 0, 'b' => 0, 'l' => 0], 'border_style' => 'solid', 'border_width' => $p->edge('t'), 'border_color' => 'rgba(255,255,255,0.2)']),
                    $p->copyright(['color' => $W, 'align' => 'center', 'font_size' => 13]),
                ], ['background_type' => 'gradient', 'gradient_from' => 'global:primary', 'gradient_to' => 'global:secondary', 'gradient_angle' => 135, 'text_color' => '#ffffff', 'padding' => ['t' => 104, 'r' => 20, 'b' => 28, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 24], 'gap' => 72, 'gap_mobile' => 48]),
            ]],

            ['footer-giant', $T('Pied de page au logo géant', 'Giant logo footer'), $T('Liens en colonnes et le nom du site en lettres géantes tout en bas : un style affirmé, éditorial.', 'Links in columns and the site name in giant letters at the very bottom: a bold, editorial style.'), fn () => [
                $p->footer([
                    $p->inner([$p->columns([
                        [[K::h($T('Une idée, un projet ? Écrivez-nous.', 'An idea, a project? Write to us.'), 'p', ['font_size' => 28, 'font_size_mobile' => 22, 'font_weight' => '700', 'line_height' => '1.3', 'color' => '#ffffff']), K::w('button', ['text' => 'contact@exemple.org', 'url' => 'mailto:contact@exemple.org', 'variant' => 'outline', 'size' => 'md', 'bg_color' => '#ffffff', 'text_color' => '#ffffff', 'border_radius' => 100])], '46%', 'brand'],
                        [[$p->heading($T('Plan du site', 'Sitemap'), ['color' => $W]), $list($p->pages(), '#ffffff')], '18%', 'links'],
                        [[$p->heading($T('Ressources', 'Resources'), ['color' => $W]), $list($p->resources(), '#ffffff')], '18%', 'links'],
                        [[$p->heading($T('Réseaux', 'Social'), ['color' => $W]), $socialDark(['shape' => 'rounded'])], '18%', 'wide'],
                    ])]),
                    $p->inner([K::h('{{site.name}}', 'p', ['font_size' => 160, 'font_size_tablet' => 110, 'font_size_mobile' => 56, 'font_weight' => '900', 'line_height' => '1.3', 'letter_spacing' => '-0.04em', 'align' => 'center', 'color' => 'rgba(255,255,255,0.14)', 'custom_css' => 'selector p { margin: 0; }'])], ['overflow' => 'hidden']),
                    $p->bottom(),
                ], ['background_color' => 'global:texte', 'gap' => 40]),
            ]],

            ['footer-contact-cards', $T('Pied de page avec cartes de contact', 'Footer with contact cards'), $T('Téléphone, e-mail et adresse en trois cartes, puis logo, liens et réseaux.', 'Phone, email and address in three cards, then logo, links and social icons.'), fn () => [
                $p->footer([
                    $p->inner([K::row(array_map(fn ($c, $i) => $p->group([K::w('icon-box', [
                        'icon' => $c[0], 'title' => $c[1], 'text' => '<p>'.$c[2].'</p>', 'position' => 'left', 'title_tag' => 'p', 'align' => 'left',
                        'icon_size' => 22, 'icon_color' => 'global:secondary', 'icon_bg_color' => 'global:accent', 'icon_shape' => 'circle', 'icon_box' => 15,
                        'title_size' => 14, 'title_color' => $W, 'text_color' => '#ffffff', 'custom_css' => 'selector a { color: #ffffff; }',
                    // Sur tablette : deux cartes, puis la troisième sur toute la ligne.
                    ])], ['width' => '33.333%', 'width_tablet' => $i === 2 ? '100%' : '50%', 'padding' => $p->pad(22, 24), 'background_color' => 'rgba(255,255,255,0.06)', 'border_radius' => $p->corners(16), 'border_style' => 'solid', 'border_width' => $p->corners(1), 'border_color' => Parts::LINE_DARK]), [
                        ['lucide:phone', $T('Appelez-nous', 'Call us'), '<a href="tel:&#43;000000000000" rel="noopener noreferrer">&#43;000 000 000 000</a>'],
                        ['lucide:mail', $T('Écrivez-nous', 'Email us'), '<a href="mailto:contact&#64;exemple.org" rel="noopener noreferrer">contact&#64;exemple.org</a>'],
                        ['lucide:map-pin', $T('Venez nous voir', 'Visit us'), $T('Votre adresse, Ville', 'Your address, City')],
                    ], [0, 1, 2]), ['gap' => 24, 'wrap_tablet' => 'wrap'])]),
                    $p->inner([$p->row([
                        $p->logo($white + ['height_mobile' => null]),
                        K::w('links', ['items' => $p->pages(), 'layout' => 'horizontal', 'color' => $W]),
                        $socialDark(['align' => 'right']),
                    ], ['wrap' => 'wrap', 'direction_mobile' => 'column', 'align_mobile' => 'start'])]),
                    $p->bottom(),
                ]),
            ]],
        ];
    }
}
