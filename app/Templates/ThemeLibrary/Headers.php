<?php

namespace App\Templates\ThemeLibrary;

use App\Templates\Kit as K;

/** Modèles d'en-têtes du thème. */
final class Headers
{
    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: \Closure}> */
    public static function items(Parts $p): array
    {
        $T = $p->t(...);
        $Z = Parts::ZERO;
        $line = ['border_style' => 'solid', 'border_width' => $p->edge('b'), 'border_color' => Parts::LINE];

        return [
            ['header-classic', $T('En-tête classique', 'Classic header'), $T('Logo à gauche, menu et bouton à droite, collé en haut au défilement.', 'Logo on the left, menu and button on the right, sticky on scroll.'), fn () => [
                $p->bar([$p->row([$p->logo(), $p->menu()])], $line),
            ]],

            ['header-centered', $T('En-tête centré', 'Centered header'), $T('Logo au centre, menu en dessous : élégant pour une marque ou un média.', 'Centered logo with the menu below: elegant for a brand or a magazine.'), fn () => [
                $p->bar([$p->inner([
                    $p->logo(['height' => 56, 'height_mobile' => 40, 'align' => 'center', 'align_mobile' => 'left', 'font_size' => 26, 'font_size_mobile' => 20]),
                    // Le menu a toute la largeur sous le logo : replié seulement sur mobile, sur la ligne du logo.
                    $p->menu(['collapse' => 'mobile', 'align' => 'center', 'show_cta' => false, 'gap' => 32, 'cta_color' => null]),
                ], ['gap' => 14, 'align' => 'center', 'direction_mobile' => 'row', 'justify_mobile' => 'between'])], $line + ['padding' => $p->pad(22), 'padding_mobile' => ['t' => 12, 'b' => 12]], false),
            ]],

            ['header-topbar', $T('En-tête avec barre d’infos', 'Header with info bar'), $T('Téléphone, e-mail et réseaux au-dessus du menu : idéal pour une entreprise ou une ONG.', 'Phone, email and social links above the menu: ideal for a business or an NGO.'), fn () => [
                K::box([$p->row([
                    K::w('icon-list', ['items' => [['icon' => 'lucide:phone', 'text' => '+000 000 000 000'], ['icon' => 'lucide:mail', 'text' => 'contact@exemple.org']], 'layout' => 'horizontal', 'icon_color' => 'global:accent', 'icon_size' => 14, 'text_color' => 'rgba(255,255,255,0.88)', 'gap' => 22, 'hide_mobile' => true]),
                    $p->social(['size' => 13, 'color_mode' => 'custom', 'color' => '#ffffff', 'shape' => 'none', 'align' => 'right']),
                ])], ['background_color' => 'global:secondary', 'padding' => $p->pad(8)]),
                $p->bar([$p->row([$p->logo(), $p->menu(['cta_color' => 'global:accent'])])], ['box_shadow' => ['x' => 0, 'y' => 1, 'blur' => 0, 'spread' => 0, 'color' => 'rgba(0,0,0,0.08)']]),
            ]],

            ['header-dark', $T('En-tête sombre', 'Dark header'), $T('Fond de la couleur secondaire, texte clair et bouton contrasté.', 'Secondary colour background, light text and a contrasting button.'), fn () => [
                $p->bar([$p->row([
                    $p->logo(['color' => '#ffffff']),
                    $p->menu(['color' => '#ffffff', 'color_hover' => 'global:accent', 'cta_color' => 'global:accent']),
                ])], ['background_color' => 'global:secondary', 'padding' => $p->pad(16)]),
            ]],

            ['header-transparent', $T('En-tête transparent sur la photo', 'Transparent header over the photo'), $T('Posé sur la grande photo du haut de page, texte blanc ; il prend la couleur secondaire au défilement.', 'Sits on the large photo at the top of the page, white text; it takes the secondary colour on scroll.'), fn () => [
                $p->bar([$p->row([
                    $p->logo(['color' => '#ffffff']),
                    $p->menu(['color' => '#ffffff', 'color_hover' => 'global:accent', 'cta_color' => 'global:accent']),
                ])], [
                    'background_color' => null, 'padding' => $p->pad(22), 'padding_mobile' => ['t' => 14, 'b' => 14],
                    // La page remonte sous l'en-tête : la photo du haut passe derrière lui.
                    'margin' => ['t' => 0, 'r' => 0, 'b' => -88, 'l' => 0], 'margin_mobile' => ['b' => -64],
                    'background_type' => 'gradient', 'gradient_from' => 'rgba(0,0,0,0.45)', 'gradient_to' => 'rgba(0,0,0,0)', 'gradient_angle' => 180,
                    'sticky_bg' => 'global:secondary', 'text_color' => '#ffffff',
                ]),
            ]],

            ['header-announcement', $T('En-tête avec barre d’annonce', 'Header with announcement bar'), $T('Un message court et son lien au-dessus du menu : nouveauté, promotion, événement.', 'A short message and its link above the menu: news, a promotion, an event.'), fn () => [
                K::box([$p->inner([K::p('<p><strong>'.$T('Nouveau', 'New').'</strong> — '.$T('Découvrez nos offres de la saison.', 'Discover this season’s offers.').' <a href="/blog" rel="noopener noreferrer">'.$T('En savoir plus', 'Learn more').' →</a></p>', [
                    'align' => 'center', 'font_size' => 14, 'font_weight' => '500', 'color' => 'global:secondary', 'link_color' => 'global:secondary',
                ])])], ['background_color' => 'global:accent', 'padding' => $p->pad(10)]),
                $p->bar([$p->row([$p->logo(), $p->menu()])], $line),
            ]],

            ['header-logo-center', $T('Menu à gauche, logo au centre', 'Menu on the left, logo in the centre'), $T('Menu à gauche, logo au milieu, réseaux et bouton à droite : l’allure d’une boutique ou d’un hôtel.', 'Menu on the left, logo in the middle, social links and button on the right: the look of a boutique or a hotel.'), fn () => [
                $p->bar([$p->row([
                    $p->group([$p->menu(['align' => 'left', 'show_cta' => false, 'show_languages' => false, 'gap' => 26, 'cta_color' => null])], ['width' => '40%', 'width_mobile' => '30%', 'order_mobile' => 2, 'align_mobile' => 'end']),
                    $p->group([$p->logo(['align' => 'center', 'align_mobile' => 'left', 'height' => 52, 'font_size' => 22])], ['width' => '20%', 'width_mobile' => '70%', 'align' => 'center', 'align_mobile' => 'start']),
                    $p->group([
                        $p->social(['color_mode' => 'custom', 'color' => 'global:texte', 'color_hover' => 'global:primary', 'shape' => 'none', 'size' => 16, 'hide_tablet' => true]),
                        $p->button($T('Réserver', 'Book now'), '/contact', 'primary', ['size' => 'md']),
                    ], ['width' => '40%', 'direction' => 'row', 'justify' => 'end', 'align' => 'center', 'gap' => 20, 'hide_mobile' => true]),
                ])], $line + ['padding' => $p->pad(18)]),
            ]],

            ['header-phone', $T('En-tête avec bouton d’appel', 'Header with call button'), $T('Numéro de téléphone bien visible et bouton « Demander un devis » : pour les artisans et les services.', 'A clearly visible phone number and a “Get a quote” button: for trades and services.'), fn () => [
                $p->bar([$p->row([
                    $p->logo(),
                    $p->menu(['align' => 'center', 'show_cta' => false, 'show_languages' => false, 'cta_color' => null, 'grow' => true]),
                    $p->group([
                        K::w('icon-box', [
                            'icon' => 'lucide:phone', 'title' => $T('Appelez-nous', 'Call us'), 'text' => '<p><a href="tel:&#43;000000000000" rel="noopener noreferrer">&#43;000 000 000 000</a></p>', 'position' => 'left', 'title_tag' => 'p',
                            'icon_size' => 18, 'icon_color' => '#ffffff', 'icon_bg_color' => 'global:primary', 'icon_shape' => 'circle', 'icon_box' => 12,
                            'title_size' => 13, 'title_color' => 'global:doux', 'text_color' => 'global:secondary', 'hide_tablet' => true,
                        ]),
                        $p->button($T('Demander un devis', 'Get a quote'), '/contact', 'accent', ['size' => 'md']),
                    // Largeur de son contenu : sans elle, le menu qui remplit la ligne écrase le numéro et le bouton.
                    ], ['width' => 'auto', 'direction' => 'row', 'align' => 'center', 'gap' => 24, 'hide_mobile' => true]),
                ])], $line + ['padding' => $p->pad(16)]),
            ]],

            ['header-search', $T('En-tête avec recherche', 'Header with search'), $T('Logo, menu et champ de recherche toujours visible : pour un média, un blog ou un centre de ressources.', 'Logo, menu and an always-visible search field: for a magazine, a blog or a resource centre.'), fn () => [
                $p->bar([$p->row([
                    $p->logo(),
                    $p->menu(['align' => 'center', 'show_cta' => false, 'cta_color' => null, 'grow' => true]),
                    $p->group([$p->searchForm(['button_text' => 'OK', 'radius' => 40])], ['width' => '300px', 'hide_tablet' => true, 'hide_mobile' => true]),
                ])], $line),
            ]],

            ['header-double', $T('En-tête sur deux lignes', 'Two-row header'), $T('Logo, coordonnées et bouton en haut, menu sur un bandeau coloré en dessous : pour une institution ou une grande organisation.', 'Logo, contact details and button on top, menu on a coloured band below: for an institution or a large organisation.'), fn () => [
                K::box([$p->row([
                    $p->logo(['height' => 52, 'font_size' => 22]),
                    $p->group([
                        K::w('icon-list', ['items' => [['icon' => 'lucide:phone', 'text' => '+000 000 000 000'], ['icon' => 'lucide:clock', 'text' => $T('Lun – ven : 8 h – 18 h', 'Mon – Fri: 8am – 6pm')], ['icon' => 'lucide:map-pin', 'text' => $T('Votre adresse, Ville', 'Your address, City')]], 'layout' => 'horizontal', 'icon_color' => 'global:primary', 'icon_size' => 16, 'text_color' => 'global:texte', 'gap' => 24, 'hide_tablet' => true]),
                        $p->button($T('Nous contacter', 'Contact us'), '/contact', 'primary', ['size' => 'md']),
                    ], ['width' => 'auto', 'direction' => 'row', 'align' => 'center', 'gap' => 28, 'hide_mobile' => true]),
                ])], ['background_color' => '#ffffff', 'padding' => $p->pad(18)]),
                $p->bar([$p->row([
                    $p->menu(['align' => 'left', 'show_cta' => false, 'color' => '#ffffff', 'color_hover' => 'global:accent', 'cta_color' => null, 'gap' => 32]),
                    $p->social(['color_mode' => 'custom', 'color' => '#ffffff', 'shape' => 'none', 'size' => 15, 'align' => 'right', 'hide_mobile' => true]),
                ])], ['background_color' => 'global:primary', 'padding' => $p->pad(12)]),
            ]],

            ['header-pill', $T('Menu en capsule', 'Pill menu'), $T('Logo, menu et bouton dans une capsule blanche arrondie qui flotte au défilement : moderne et léger.', 'Logo, menu and button in a rounded white pill that floats on scroll: modern and light.'), fn () => [
                $p->bar([K::box([$p->row([
                    $p->logo(['height' => 38, 'height_mobile' => 32, 'font_size' => 18]),
                    $p->menu(['gap' => 24, 'font_size' => 15]),
                ])], [
                    'content_width' => 'boxed', 'max_width' => 1100, 'background_color' => '#ffffff', 'border_radius' => $p->corners(999),
                    'padding' => ['t' => 10, 'r' => 14, 'b' => 10, 'l' => 24], 'box_shadow' => $p->shadow(8, 30, 0.1),
                    'border_style' => 'solid', 'border_width' => $p->corners(1), 'border_color' => Parts::LINE,
                ])], ['background_color' => 'global:clair', 'padding' => $p->pad(14, 16), 'sticky_bg' => 'transparent', 'sticky_shadow' => false]),
            ]],

            ['header-social', $T('En-tête avec réseaux sociaux', 'Header with social links'), $T('Fin liseré coloré, logo à gauche, menu au centre et réseaux à droite : pour un créateur ou une association.', 'A thin coloured line, logo on the left, menu in the centre and social links on the right: for a creator or an association.'), fn () => [
                $p->bar([$p->row([
                    $p->group([$p->logo()], ['width' => '25%', 'width_mobile' => '70%']),
                    $p->group([$p->menu(['align' => 'center', 'show_cta' => false, 'cta_color' => null])], ['width' => '50%', 'width_mobile' => '30%', 'align' => 'center', 'align_mobile' => 'end']),
                    $p->group([$p->social(['color_mode' => 'brand', 'shape' => 'circle', 'size' => 15, 'align' => 'right'], ['facebook', 'instagram', 'tiktok', 'youtube'])], ['width' => '25%', 'align' => 'end', 'hide_mobile' => true]),
                ])], ['border_style' => 'solid', 'border_width' => $p->edge('t', 4), 'border_color' => 'global:primary', 'box_shadow' => ['x' => 0, 'y' => 1, 'blur' => 0, 'spread' => 0, 'color' => 'rgba(0,0,0,0.08)'], 'padding' => $p->pad(16)]),
            ]],

            // ─── Boutiques en ligne : le panier remplace le bouton d'appel (rien ne s'affiche si la vente en ligne est fermée).
            ['header-shop', $T('En-tête de boutique', 'Shop header'), $T('Barre d’annonce, logo, menu et panier avec le nombre d’articles : pour vendre en ligne.', 'Announcement bar, logo, menu and cart with its item count: for selling online.'), fn () => [
                K::box([$p->inner([K::p('<p><strong>'.$T('Livraison offerte', 'Free delivery').'</strong> — '.$T('dès 80 € d’achat.', 'on orders over $80.').' <a href="/blog" rel="noopener noreferrer">'.$T('En savoir plus', 'Learn more').' →</a></p>', [
                    'align' => 'center', 'font_size' => 14, 'font_weight' => '500', 'color' => '#ffffff', 'link_color' => '#ffffff',
                ])])], ['background_color' => 'global:secondary', 'padding' => $p->pad(9)]),
                $p->bar([$p->row([
                    $p->logo(),
                    $p->group([$p->menu(['show_cta' => false, 'cta_color' => null]), $p->cart()], ['width' => 'auto', 'direction' => 'row', 'direction_mobile' => 'row', 'align' => 'center', 'justify' => 'end', 'gap' => 28, 'gap_mobile' => 18]),
                ])], $line + ['padding' => $p->pad(16)]),
            ]],

            ['header-shop-center', $T('Boutique, logo au centre', 'Shop, centred logo'), $T('Menu à gauche, logo au milieu, réseaux et panier à droite : l’allure d’une marque de mode ou de bijoux.', 'Menu on the left, logo in the middle, social links and cart on the right: the look of a fashion or jewellery brand.'), fn () => [
                $p->bar([$p->row([
                    $p->group([$p->menu(['align' => 'left', 'show_cta' => false, 'show_languages' => false, 'gap' => 20, 'cta_color' => null, 'custom_css' => 'selector .gp-menu__burger { margin-left: 0; }'])], ['width' => '44%', 'width_mobile' => '20%']),
                    $p->group([$p->logo(['align' => 'center', 'height' => 48, 'font_size' => 24, 'font_size_mobile' => 19])], ['width' => '16%', 'width_mobile' => '60%', 'align' => 'center']),
                    $p->group([
                        $p->social(['color_mode' => 'custom', 'color' => 'global:texte', 'color_hover' => 'global:primary', 'shape' => 'none', 'size' => 16, 'hide_tablet' => true, 'hide_mobile' => true], ['instagram', 'facebook', 'pinterest']),
                        $p->cart(),
                    ], ['width' => '40%', 'width_mobile' => '20%', 'direction' => 'row', 'direction_mobile' => 'row', 'justify' => 'end', 'align' => 'center', 'gap' => 22]),
                ], ['max_width' => 1560])], $line + ['max_width' => 1560, 'padding' => $p->pad(20), 'padding_mobile' => ['t' => 12, 'b' => 12]]),
            ]],

            ['header-shop-search', $T('Boutique avec recherche de produits', 'Shop with product search'), $T('Logo, grande recherche de produits et panier, puis les rayons sur un bandeau coloré : pour un catalogue fourni.', 'Logo, large product search and cart, then the aisles on a coloured band: for a large catalogue.'), fn () => [
                K::box([$p->row([
                    $p->logo(['height' => 46, 'font_size' => 22]),
                    $p->group([$p->searchForm(['scope' => 'shop', 'placeholder' => $T('Rechercher un produit', 'Search for a product'), 'button_text' => 'OK', 'radius' => 40])], ['width' => '50%', 'hide_mobile' => true]),
                    $p->cart(['show_label' => true]),
                ])], ['background_color' => '#ffffff', 'padding' => $p->pad(16)]),
                $p->bar([$p->row([
                    $p->menu(['align' => 'left', 'show_cta' => false, 'color' => '#ffffff', 'color_hover' => 'global:accent', 'cta_color' => null, 'gap' => 30]),
                    K::w('icon-list', ['items' => [['icon' => 'lucide:truck', 'text' => $T('Livraison rapide', 'Fast delivery')], ['icon' => 'lucide:phone', 'text' => '+000 000 000 000']], 'layout' => 'horizontal', 'icon_color' => 'global:accent', 'icon_size' => 16, 'text_color' => '#ffffff', 'gap' => 22, 'hide_tablet' => true, 'hide_mobile' => true]),
                ])], ['background_color' => 'global:primary', 'padding' => $p->pad(12)]),
            ]],

            ['header-shop-dark', $T('En-tête de boutique sombre', 'Dark shop header'), $T('Logo, menu centré et panier sur fond sombre : pour l’électronique, le sport ou l’automobile.', 'Logo, centred menu and cart on a dark background: for electronics, sports or cars.'), fn () => [
                $p->bar([$p->row([
                    $p->logo(['color' => '#ffffff']),
                    $p->menu(['align' => 'center', 'show_cta' => false, 'color' => '#ffffff', 'color_hover' => 'global:accent', 'cta_color' => null, 'grow' => true]),
                    $p->cart(['color' => '#ffffff', 'color_hover' => 'global:accent']),
                ])], ['background_color' => 'global:secondary', 'padding' => $p->pad(18)]),
            ]],

            ['header-shop-color', $T('En-tête de boutique coloré', 'Colourful shop header'), $T('Bandeau de la couleur d’accent : logo et menu à gauche, panier à droite. Pour une marque de mode urbaine, de sport ou pour enfants.', 'Accent-coloured band: logo and menu on the left, cart on the right. For a streetwear, sports or kids’ brand.'), fn () => [
                $p->bar([$p->row([
                    $p->group([$p->logo(['color' => 'global:secondary', 'font_size' => 26, 'font_size_mobile' => 20])], ['width' => 'auto']),
                    $p->menu(['align' => 'left', 'show_cta' => false, 'color' => 'global:secondary', 'color_hover' => 'global:primary', 'cta_color' => null, 'gap' => 28, 'grow' => true]),
                    $p->cart(['color' => 'global:secondary', 'color_hover' => 'global:primary']),
                ], ['gap' => 40, 'gap_mobile' => 16])], ['background_color' => 'global:accent', 'padding' => $p->pad(18)]),
            ]],
        ];
    }
}
