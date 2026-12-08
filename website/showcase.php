<?php

/*
 * Pages vitrines de geniuspress.site au format 2 (conteneurs et widgets) :
 * accueil, fonctionnalités et catalogue des modèles. Elles utilisent les blocs
 * des modèles de sites (App\Templates\Blocks) avec un thème aux couleurs de
 * GeniusPress, et les aperçus de modèles de App\Website\Showcase.
 *
 * Renvoie fn (string $lang, callable $u, string $repo) => [clé => [title, meta_title, meta_description, elements]].
 */

use App\Providers\AppServiceProvider;
use App\Templates\Blocks as B;
use App\Templates\Kit as K;
use App\Templates\Theme;
use App\Website\Showcase as S;

return function (string $lang, callable $u, string $repo, Theme $theme): array {
    $t = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
    $catalog = S::catalog();
    $sectors = S::sectors();
    $widgets = count(AppServiceProvider::CORE_WIDGETS);
    $templates = count($catalog);
    $pagesPerLang = $templates * 8;
    // Ce que la plateforme sait vraiment faire au moment de construire la vitrine (paiements, domaines,
    // modèles payants) : rien n'est annoncé avant d'être ouvert. Relancer la construction après un changement.
    $facts = \App\Platform\Availability::facts();
    $free = $templates - $facts['paid_templates'];
    $pay = $facts['cards'] ? $t('Mobile Money ou carte bancaire', 'Mobile Money or bank card') : 'Mobile Money';
    $where = $facts['countries'] ? $t(' dans '.$facts['countries'].' pays d’Afrique', ' in '.$facts['countries'].' African countries') : '';
    // Ventes ouvertes ou en pause, et types d'offres réellement en vente : une offre absente n'est pas décrite.
    $sales = $facts['sales'];
    $facts['domains'] = $facts['domains'] && $sales;
    $sells = fn (string ...$kinds) => (bool) array_intersect($kinds, $facts['kinds']);
    $start = $facts['web_start'];
    $trialDays = (int) config('hosting.trial.days', 14);
    $graceDays = (int) config('hosting.trial.grace_days', 30);
    $list = function (array $items) use ($t): string {
        $items = array_values(array_filter($items));
        $last = array_pop($items);

        return $items ? implode(', ', $items).$t(' et ', ' and ').$last : (string) $last;
    };
    $pause = $t('Les offres payantes ouvrent bientôt. L’essai gratuit de '.$trialDays.' jours, lui, est ouvert.', 'Paid plans are opening soon. The free '.$trialDays.'-day trial is already open.');
    $pick = fn (array $ids) => array_map(fn ($id) => S::card($id, $catalog[$id], $lang), $ids);

    // Palette des widgets du builder (icône, nom).
    $palette = [
        ['heading', $t('Titre', 'Heading')], ['file-text', $t('Texte', 'Text')], ['image', 'Image'], ['play', $t('Vidéo', 'Video')],
        ['arrow-right', $t('Bouton', 'Button')], ['star', $t('Icône', 'Icon')], ['layout-grid', $t('Boîte d’icône', 'Icon box')], ['frame', $t('Boîte d’image', 'Image box')],
        ['list-checks', $t('Liste d’icônes', 'Icon list')], ['list', $t('Liste de liens', 'Link list')], ['quote', $t('Témoignage', 'Testimonial')], ['trending-up', $t('Compteur', 'Counter')],
        ['chart-column', $t('Progression', 'Progress bar')], ['chevron-down', $t('Accordéon', 'Accordion')], ['layers', $t('Onglets', 'Tabs')], ['camera', $t('Galerie', 'Gallery')],
        ['tag', $t('Tarifs', 'Pricing')], ['user-round', $t('Membre d’équipe', 'Team member')], ['share-2', $t('Réseaux sociaux', 'Social icons')], ['map-pin', $t('Carte', 'Map')],
        ['timer', $t('Compte à rebours', 'Countdown')], ['mail', $t('Formulaire de contact', 'Contact form')], ['move-vertical', $t('Espace', 'Spacer')], ['minus', $t('Séparateur', 'Divider')],
    ];
    $palette = array_map(fn ($w) => $w[0] === 'heading' ? ['pencil', $w[1]] : ($w[0] === 'move-vertical' ? ['sliders-horizontal', $w[1]] : $w), $palette);
    $tiles = fn (int $n = 0) => array_map(fn ($w) => S::widgetTile($w[0], $w[1]), $n ? array_slice($palette, 0, $n) : $palette);

    $pages = [];

    // ─── Accueil (refonte éditoriale : crème, Playfair Display, terracotta, nuit indigo) ───
    $creme = 'global:clair';
    $sable = '#f3ece1';
    $encre = '#1c1917';
    $doux = '#57534e';
    $bord = '#e7e0d4';
    $zero = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];
    $corners = fn (int $r) => ['t' => $r, 'r' => $r, 'b' => $r, 'l' => $r];
    // Titre de section : sur-titre, grand titre en Playfair, introduction.
    $intro = fn (string $eyebrow, string $title, ?string $text = null, string $align = 'center', bool $dark = false) => K::box(array_filter([
        K::eyebrow($eyebrow, ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary', 'font_size' => 13, 'font_family' => 'global:body']),
        K::h($title, 'h2', ['align' => $align, 'font_size' => 50, 'font_size_tablet' => 42, 'font_size_mobile' => 32, 'font_weight' => '400', 'line_height' => '1.12', 'letter_spacing' => '-0.015em', 'color' => $dark ? '#ffffff' : $encre]),
        $text ? K::p('<p>'.$text.'</p>', ['align' => $align, 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.7', 'color' => $dark ? 'rgba(255,255,255,0.78)' : $doux]) : null,
    ]), ['gap' => 18, 'content_width' => 'boxed', 'max_width' => $align === 'center' ? 780 : 1140, 'padding' => $zero]);
    // Carte claire, bordure chaude.
    $card = fn (array $children, array $s = []) => K::box($children, $s + [
        'gap' => 12, 'background_color' => '#ffffff', 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 1, 'b' => 1, 'l' => 1], 'border_color' => $bord,
        'border_radius' => $corners(14), 'padding' => ['t' => 32, 'r' => 30, 'b' => 32, 'l' => 30], 'padding_mobile' => ['t' => 26, 'r' => 22, 'b' => 26, 'l' => 22],
    ]);
    $feature = fn (string $icon, string $title, string $text) => $card([
        K::w('icon', ['icon' => 'lucide:'.$icon, 'shape' => 'rounded', 'size' => 22, 'box' => 13, 'color' => 'global:primary', 'bg_color' => '#f6e9e1', 'align' => 'left']),
        K::h($title, 'h3', ['font_size' => 24, 'font_weight' => '400', 'line_height' => '1.25', 'color' => $encre, 'margin' => ['t' => 6, 'r' => 0, 'b' => 0, 'l' => 0]]),
        K::p('<p>'.$text.'</p>', ['font_size' => 16, 'line_height' => '1.65', 'color' => $doux]),
    ]);
    // En-tête des pages intérieures : crème, grand titre en Playfair.
    $pageHead = fn (string $eyebrow, string $title, string $text) => K::section($theme, [K::box([
        K::eyebrow($eyebrow, ['align' => 'center', 'color' => 'global:primary', 'font_size' => 13, 'font_family' => 'global:body']),
        K::h($title, 'h1', ['align' => 'center', 'font_size' => 64, 'font_size_tablet' => 52, 'font_size_mobile' => 38, 'font_weight' => '400', 'line_height' => '1.08', 'letter_spacing' => '-0.02em', 'color' => $encre]),
        K::p('<p>'.$text.'</p>', ['align' => 'center', 'font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.7', 'color' => $doux]),
    ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 820, 'padding' => $zero])], ['background_color' => $creme, 'padding' => ['t' => 104, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 48]]);
    $sectorWords = $t("ONG\nécole\nradio\néglise\nentreprise\nmairie\ntélévision\nclinique", "NGO\nschool\nradio station\nchurch\nbusiness\ntown hall\nTV channel\nclinic");

    $pages['home'] = [
        'title' => $t('Accueil', 'Home'),
        'meta_title' => $t('GeniusPress · Le CMS libre qui donne à votre organisation un site élégant', 'GeniusPress · The free CMS that gives your organization an elegant website'),
        'meta_description' => $t(
            'Créez le site de votre ONG, école, église, radio ou entreprise : '.$templates.' modèles prêts en français et en anglais, un éditeur visuel et un assistant IA. Libre et gratuit.',
            'Build the website of your NGO, school, church, radio station or business: '.$templates.' ready-made templates in French and English, a visual editor and an AI assistant. Free and open source.'
        ),
        'elements' => [
            // 1. Ouverture : titre animé, promesse, deux boutons, trois vraies captures de modèles.
            K::section($theme, [
                K::box([
                    K::eyebrow($t('Libre et gratuit · en français et en anglais', 'Free and open source · in French and English'), ['align' => 'center', 'font_size' => 13, 'color' => 'global:primary', 'font_family' => 'global:body']),
                    K::w('animated-heading', [
                        // Mot animé en fin de phrase : aucune place réservée, aucun décalage, quelle que soit la largeur.
                        'before' => $t('Un site élégant pour votre', 'An elegant website for your'), 'words' => $sectorWords, 'after' => '',
                        'effect' => 'typing', 'speed' => 6, 'pause' => 2000, 'tag' => 'h1', 'align' => 'center',
                        'font_size' => 76, 'font_size_tablet' => 58, 'font_size_mobile' => 40, 'font_weight' => '400', 'line_height' => '1.06', 'letter_spacing' => '-0.02em',
                        'color' => $encre, 'words_color' => 'global:primary',
                    ]),
                    K::p($t(
                        '<p>Partez d’un des <strong>'.$templates.' modèles</strong> conçus pour les entreprises, les ONG, les écoles et les institutions, laissez l’assistant IA écrire vos textes, puis modifiez tout vous-même. Sans savoir coder.</p>',
                        '<p>Start from one of <strong>'.$templates.' templates</strong> designed for businesses, NGOs, schools and institutions, let the AI assistant write your text, then edit everything yourself. No coding needed.</p>'
                    ), ['align' => 'center', 'font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.7', 'color' => $doux]),
                    K::buttons([
                        K::btn($theme, $t('Voir les '.$templates.' modèles', 'See the '.$templates.' templates'), $u('templates')),
                        K::btn($theme, $t('Télécharger GeniusPress', 'Download GeniusPress'), $u('download'), 'outline'),
                    ], 'center'),
                    K::p($t('Gratuit · sans abonnement · vos données restent à vous', 'Free · no subscription · your data stays yours'), ['align' => 'center', 'font_size' => 14, 'color' => '#6f6862']),
                ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 940, 'padding' => $zero]),
                K::row([
                    // Sur tablette et téléphone, seule la capture centrale reste, élargie.
                    K::col([S::screen('medias-journal-quotidien', $lang)], '27%', ['margin' => ['t' => 90, 'r' => 0, 'b' => 0, 'l' => 0], 'hide_tablet' => true, 'hide_mobile' => true]),
                    K::col([S::screen('ong-horizon', $lang)], '46%', ['width_tablet' => '86%']),
                    K::col([S::screen('restaurant-lac', $lang)], '27%', ['margin' => ['t' => 90, 'r' => 0, 'b' => 0, 'l' => 0], 'hide_tablet' => true, 'hide_mobile' => true]),
                ], ['gap' => 24, 'gap_tablet' => 16, 'align' => 'start', 'justify' => 'center', 'content_width' => 'boxed', 'max_width' => 1240]),
            ], ['background_color' => $creme, 'padding' => ['t' => 104, 'r' => 20, 'b' => 56, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 40], 'gap' => 64, 'gap_mobile' => 40]),

            // 3. Manifeste et chiffres.
            K::section($theme, [K::row([
                K::col([
                    K::eyebrow($t('Pourquoi GeniusPress', 'Why GeniusPress'), ['font_size' => 13, 'color' => 'global:primary', 'font_family' => 'global:body']),
                    K::h($t('Un site professionnel ne devrait pas coûter un budget d’agence.', 'A professional website shouldn’t cost an agency budget.'), 'h2', [
                        'font_size' => 46, 'font_size_tablet' => 40, 'font_size_mobile' => 31, 'font_weight' => '400', 'line_height' => '1.14', 'letter_spacing' => '-0.015em', 'color' => $encre]),
                ], '52%', ['gap' => 18]),
                K::col([
                    K::p($t(
                        '<p>Les ONG, les écoles, les églises, les radios et les entreprises ont besoin d’un site soigné, en plusieurs langues, qu’elles peuvent modifier elles-mêmes. GeniusPress réunit tout ce qu’il faut dans un seul logiciel libre : pas d’extension à acheter, pas d’abonnement obligatoire, et vos données restent à vous.</p>',
                        '<p>NGOs, schools, churches, radio stations and businesses need a polished website, in several languages, that they can edit themselves. GeniusPress brings everything together in a single free software: no add-ons to buy, no mandatory subscription, and your data stays yours.</p>'
                    ), ['font_size' => 18, 'line_height' => '1.75', 'color' => $doux]),
                ], '48%', ['justify' => 'center']),
            ], ['gap' => 64, 'gap_tablet' => 40, 'align' => 'center']),
                K::grid(array_map(fn ($n) => K::box([K::w('counter', [
                    'number' => $n[0], 'label' => $n[1], 'separator' => 'space', 'duration' => 1600, 'align' => 'left',
                    'number_color' => 'global:primary', 'number_size' => 60, 'number_size_mobile' => 40, 'label_color' => $doux,
                ])], ['padding' => ['t' => 22, 'r' => 0, 'b' => 0, 'l' => 0], 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => $bord, 'width_mobile' => '46%']), [
                    [$templates, $t('modèles de sites, 8 pages chacun', 'website templates, 8 pages each')],
                    [$templates * 16, $t('pages prêtes, en français et en anglais', 'ready pages, in French and English')],
                    [$widgets, $t('blocs prêts à l’emploi', 'ready-made building blocks')],
                    [count($sectors), $t('secteurs d’activité', 'business sectors')],
                ]), 4, ['gap' => 32, 'gap_mobile' => 16, 'direction_mobile' => 'row']),
            ], ['background_color' => $creme, 'gap' => 64]),

            // 3 bis. Le builder lui-même : démonstration du glisser-déposer, que le visiteur peut essayer.
            K::section($theme, [
                $intro($t('L’éditeur visuel', 'The visual editor'), $t('Vous voyez la page telle qu’elle sera publiée', 'You see the page exactly as it will be published'),
                    $t('Glissez un bloc dans la page, cliquez dessus et réglez-le : textes, couleurs, tailles, marges, animations. Essayez ci-dessous, puis créez votre site avec le même éditeur.', 'Drag a block onto the page, click it and adjust it: text, colors, sizes, spacing, animations. Try it below, then build your website with the same editor.')),
                K::w('platform-builder-demo', ['site_name' => $t('Coopérative du lac', 'Lakeside Cooperative'), 'try_url' => '/compte/inscription']),
                K::grid(array_map(fn ($p) => K::box([
                    K::w('icon', ['icon' => 'lucide:'.$p[0], 'shape' => 'rounded', 'size' => 20, 'box' => 11, 'color' => 'global:primary', 'bg_color' => '#ffffff', 'align' => 'left']),
                    K::h($p[1], 'h3', ['font_size' => 21, 'font_weight' => '400', 'line_height' => '1.3', 'color' => $encre, 'margin' => ['t' => 4, 'r' => 0, 'b' => 0, 'l' => 0]]),
                    K::p('<p>'.$p[2].'</p>', ['font_size' => 16, 'line_height' => '1.65', 'color' => $doux]),
                ], ['gap' => 10, 'padding' => $zero]), [
                    ['layers', $t('Cliquez, glissez, déposez', 'Click, drag, drop'), $t($widgets.' blocs (titres, photos, vidéos, formulaires, cartes…) à placer où vous voulez.', $widgets.' blocks (headings, photos, videos, forms, maps…) to place wherever you like.')],
                    ['smartphone', $t('Réglé pour chaque écran', 'Tuned for every screen'), $t('Tailles, marges et visibilité par appareil : ordinateur, tablette et téléphone.', 'Sizes, spacing and visibility per device: desktop, tablet and phone.')],
                    ['history', $t('Rien n’est perdu', 'Nothing gets lost'), $t('Annuler, historique des versions et brouillon séparé de la version en ligne.', 'Undo, version history and a draft kept apart from the live version.')],
                ]), 3, ['gap' => 40, 'gap_mobile' => 28]),
            ], ['background_color' => $sable, 'gap' => 56, 'gap_mobile' => 40, 'padding' => ['t' => 112, 'r' => 20, 'b' => 112, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72]]),

            // 4. Tout est inclus.
            K::section($theme, [
                $intro($t('Tout est inclus', 'Everything included'), $t('Tout ce qu’un vrai site demande, sans extension payante', 'Everything a real website needs, with no paid add-ons'),
                    $t('Ce que d’autres vendent en options est livré avec GeniusPress, dès l’installation.', 'What others sell as options ships with GeniusPress, from the first install.')),
                K::grid([
                    $feature('search', $t('Bien trouvé sur Google', 'Easy to find on Google'), $t('Adresses claires, plan du site pour les moteurs de recherche et bel aperçu quand on partage un lien sur WhatsApp ou Facebook.', 'Clean addresses, a sitemap for search engines and a neat preview when a link is shared on WhatsApp or Facebook.')),
                    $feature('sparkles', $t('Animations soignées', 'Polished animations'), $t('Des éléments qui apparaissent en douceur, des titres animés, un menu toujours à portée de main et des passages fluides d’une page à l’autre.', 'Elements that fade in smoothly, animated headings, a menu always within reach and smooth transitions from one page to the next.')),
                    $feature('palette', $t('Un style pour tout le site', 'One style for the whole site'), $t('Dessinez une fois l’en-tête, le pied de page et la présentation des articles : toutes les pages suivent.', 'Design the header, the footer and the article layout once: every page follows.')),
                    $feature('newspaper', $t('Blog et actualités', 'Blog and news'), $t('Publiez vos nouvelles, classez-les par thème et laissez vos lecteurs les partager sur WhatsApp en un geste.', 'Publish your news, sort it by topic and let your readers share it on WhatsApp in one tap.')),
                    $feature('languages', $t('Français et anglais', 'French and English'), $t('Chaque page existe dans chaque langue et le visiteur passe de l’une à l’autre en un clic. L’administration aussi est traduite.', 'Each page exists in every language and visitors switch between them in one click. The admin is translated too.')),
                    $feature('package', $t('Vos données vous appartiennent', 'Your data belongs to you'), $t('Exportez tout le site dans un seul fichier et installez-le ailleurs quand vous voulez. Vous n’êtes jamais prisonnier d’une plateforme.', 'Export the whole site into a single file and move it elsewhere whenever you like. You are never locked into a platform.')),
                ], 3, ['gap' => 24, 'gap_mobile' => 16]),
            ], ['background_color' => $creme, 'gap' => 56, 'padding' => ['t' => 112, 'r' => 20, 'b' => 112, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72]]),

            // 5. Assistant IA, sur fond nuit.
            K::section($theme, [K::row([
                K::col([
                    $intro($t('Assistant IA', 'AI assistant'), $t('Décrivez votre organisation. L’assistant écrit le reste.', 'Describe your organization. The assistant writes the rest.'),
                        $t('Il pose quelques questions, propose les modèles qui vous correspondent et rédige chaque page. Il n’invente ni chiffres ni contacts : il laisse des espaces à compléter.', 'It asks a few questions, suggests the templates that fit you and writes every page. It never makes up figures or contact details: it leaves placeholders for you.'),
                        'left', true),
                    K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:check', 'text' => $b], [
                        $t('Textes adaptés à votre secteur et à votre public', 'Text tailored to your sector and audience'),
                        $t('Traduction d’une page en gardant sa mise en page', 'Page translation that keeps the layout'),
                        $t('Relecture de vos pages pour Google et pour l’accessibilité', 'Review of your pages for Google and for accessibility'),
                        $t('Tout reste modifiable, rien n’est publié sans vous', 'Everything stays editable, nothing goes live without you'),
                    ]), 'icon_color' => 'global:accent', 'text_color' => 'rgba(255,255,255,0.85)', 'gap' => 12]),
                ], '50%', ['gap' => 28]),
                K::col([
                    K::p($t('Exemple de conversation', 'Sample conversation'), ['font_size' => 13, 'color' => 'rgba(255,255,255,0.6)']),
                    K::box([K::p($t('<p>Nous sommes une ONG d’éducation. Nous voulons présenter nos écoles et recevoir des dons.</p>', '<p>We are an education NGO. We want to present our schools and receive donations.</p>'), ['font_size' => 16, 'line_height' => '1.6', 'color' => $encre])],
                        ['background_color' => '#ffffff', 'border_radius' => ['t' => 16, 'r' => 16, 'b' => 4, 'l' => 16], 'padding' => ['t' => 16, 'r' => 20, 'b' => 16, 'l' => 20], 'width' => '86%', 'align_self' => 'end']),
                    K::box([
                        K::p($t('<p>Je vous propose <strong>Horizon</strong> : grande photo d’accueil, programmes en cartes et dons mis en avant. J’ai rédigé vos 8 pages, en français et en anglais.</p>', '<p>I suggest <strong>Horizon</strong>: large welcome photo, programs as cards and donations front and center. I’ve written your 8 pages, in French and English.</p>'), ['font_size' => 16, 'line_height' => '1.6', 'color' => '#ffffff']),
                        S::screen('ong-horizon', $lang, ['box_shadow' => null]),
                    ], ['gap' => 14, 'background_color' => 'rgba(255,255,255,0.08)', 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 1, 'b' => 1, 'l' => 1], 'border_color' => 'rgba(255,255,255,0.14)',
                        'border_radius' => ['t' => 16, 'r' => 16, 'b' => 16, 'l' => 4], 'padding' => ['t' => 18, 'r' => 18, 'b' => 18, 'l' => 18], 'width' => '92%']),
                ], '50%', ['gap' => 16]),
            ], ['gap' => 64, 'gap_tablet' => 40, 'align' => 'center'])], ['background_color' => 'global:secondary', 'padding' => ['t' => 112, 'r' => 20, 'b' => 112, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72]]),

            // 6. Modèles : carrousel de vraies captures.
            K::section($theme, [
                $intro($t($templates.' modèles', $templates.' templates'), $t('Partez d’un site déjà conçu pour votre secteur', 'Start from a website already designed for your sector'),
                    $t('Chaque modèle compte 8 pages en français et en anglais, avec de vraies photos, un blog et des animations. Ouvrez la démonstration : rien à installer.', 'Each template has 8 pages in French and English, with real photos, a blog and animations. Open the demo: nothing to install.')),
                K::w('carousel', [
                    'items' => array_map(fn ($id) => K::photoFields(S::captureSlot($id, $lang) ?? 'capture-'.$id, 'layout-template', $catalog[$id]['name'][$lang]) + [
                        'title' => $catalog[$id]['name'][$lang], 'text' => $sectors[$catalog[$id]['sector']]['name'][$lang] ?? '', 'link' => S::demoUrl($id, $lang),
                    ], ['ong-horizon', 'boutique-mobile-comptoir', 'medias-tv-ecran', 'ecole-excellence', 'eglise-grace', 'boutique-chaussures-foulee', 'restaurant-lac', 'medias-radio-onde', 'hopital-soin', 'tech-nova', 'boutique-auto-piston', 'gouvernement-republique', 'commerce-elegance', 'art-deco-wax', 'cabinet-justice']),
                    'per_view' => 3, 'per_view_tablet' => 2, 'per_view_mobile' => 1, 'gap' => 24, 'ratio' => '16:9', 'card' => true, 'autoplay' => true, 'interval' => 5,
                    'arrows' => true, 'dots' => true, 'radius' => 10, 'title_color' => $encre,
                ]),
                K::buttons([K::btn($theme, $t('Voir les '.$templates.' modèles', 'See all '.$templates.' templates'), $u('templates'))], 'center'),
            ], ['background_color' => '#ffffff', 'gap' => 48]),

            // 7. Comparaison.
            K::section($theme, [
                $intro($t('Comparaison', 'Comparison'), $t('Tout en un, plutôt qu’une pile d’extensions', 'All in one, instead of a pile of add-ons'),
                    $t('Avec la plupart des logiciels de site, chaque fonction s’ajoute par une extension, souvent payante. Avec GeniusPress, elle est déjà là.', 'With most website software, every feature comes as an add-on, often a paid one. With GeniusPress, it is already there.')),
                K::box([K::w('data-table', [
                    'data' => implode("\n", [
                        $t(' | GeniusPress | Logiciel classique + extensions', ' | GeniusPress | Classic software + add-ons'),
                        $t('Éditeur visuel | Inclus | Extension, souvent payante', 'Visual editor | Included | Add-on, often paid'),
                        $t('Animations, carrousels, titres animés | Inclus | Version payante de l’éditeur', 'Animations, carousels, animated headings | Included | Paid version of the editor'),
                        $t('En-tête, pied de page et articles sur mesure | Inclus | Version payante de l’éditeur', 'Custom header, footer and article layout | Included | Paid version of the editor'),
                        $t('Site en plusieurs langues | Inclus | Extension payante', 'Multilingual website | Included | Paid add-on'),
                        $t('Assistant IA qui rédige vos pages | Intégré, payé à l’usage | Extension', 'AI assistant that writes your pages | Built in, pay as you go | Add-on'),
                        $t('Modèles prêts par secteur d’activité | '.$templates.', en français et en anglais'.($free < $templates ? ', dont '.$free.' gratuits' : '').' | Rares', 'Ready-made templates by sector | '.$templates.', in French and English'.($free < $templates ? ', '.$free.' of them free' : '').' | Rare'),
                        $t('Export complet en un fichier | Inclus | Extension', 'Full export in one file | Included | Add-on'),
                    ]),
                    'header' => true, 'striped' => true, 'header_bg' => 'global:secondary', 'header_color' => '#ffffff', 'border_color' => $bord, 'font_size' => 16, 'font_size_mobile' => 14,
                ])], ['content_width' => 'boxed', 'max_width' => 940, 'padding' => $zero]),
            ], ['background_color' => $creme, 'gap' => 48]),

            // 8. Fait pour tous les terrains (connexion faible, mobile, WhatsApp, paiement en ligne).
            K::section($theme, [
                $intro($t('Partout dans le monde', 'Anywhere in the world'), $t('Pensé pour la réalité du terrain', 'Designed for real conditions on the ground')),
                K::grid([
                    $feature('laptop', $t('Même sans Internet', 'Even without Internet'), $t('Installez GeniusPress sur un ordinateur et travaillez hors ligne. Quand la connexion revient, exportez le site et importez-le en ligne.', 'Install GeniusPress on a computer and work offline. When the connection is back, export the site and import it online.')),
                    $feature('smartphone', $t('Léger sur mobile', 'Light on mobile'), $t('Des sites rapides, lisibles et faciles à toucher sur téléphone, même avec une petite connexion.', 'Fast, readable, easy-to-tap websites on phones, even on a weak connection.')),
                    $feature('message-circle', $t('WhatsApp et appel', 'WhatsApp and calls'), $t('Bouton WhatsApp flottant, appel en un geste, partage des articles sur WhatsApp.', 'Floating WhatsApp button, one-tap calling, article sharing on WhatsApp.')),
                    $sales ? $feature('wallet', $t('Paiement en ligne', 'Online payment'), $t('Nos offres se paient en ligne par '.$pay.$where.', dans la monnaie du pays.', 'Our plans are paid online by '.$pay.$where.', in the local currency.'))
                        : $feature('wallet', $t('Paiement en ligne', 'Online payment'), $t('Installé chez vous, GeniusPress ouvre votre boutique : carte, Mobile Money ou paiement à la livraison, avec votre propre compte.', 'Installed on your own hosting, GeniusPress runs your store: card, Mobile Money or cash on delivery, with your own account.')),
                ], 4, ['gap' => 20, 'gap_mobile' => 16]),
            ], ['background_color' => $sable, 'gap' => 48]),

            // Annonce : GeniusPress hébergeur.
            K::section($theme, [K::box([
                K::eyebrow($t('Nouveau', 'New'), ['align' => 'center', 'color' => 'global:accent', 'font_size' => 13, 'font_family' => 'global:body']),
                K::h($t('GeniusPress est désormais hébergeur', 'GeniusPress is now a hosting provider'), 'h2', ['align' => 'center', 'font_size' => 44, 'font_size_mobile' => 30, 'font_weight' => '400', 'line_height' => '1.15', 'color' => '#ffffff']),
                K::p('<p>'.($sales ? $list([
                    $t('Votre site sur geniuspress.site, à essayer 14 jours sans payer', 'Your website on geniuspress.site, free to try for 14 days'),
                    $facts['domains'] ? $t('nom de domaine à votre nom', 'a domain name in your name') : null,
                    $sells('web_hosting') ? $t('hébergement web', 'web hosting') : null,
                    $sells('mail') ? $t('mail pro', 'business email') : null,
                    $sells('storage') ? $t('stockage en ligne', 'online storage') : null,
                ]).$t(' : tout se commande depuis votre espace client et se paie en ligne par ', ': everything is ordered from your account and paid online by ').$pay.$where.'.'
                    : $t('Créez votre site sur geniuspress.site et publiez-le tout de suite, sans moyen de paiement. ', 'Build your website on geniuspress.site and publish it right away, with no payment details. ').$pause).'</p>',
                    ['align' => 'center', 'font_size' => 18, 'line_height' => '1.7', 'color' => 'rgba(255,255,255,0.8)']),
                K::buttons($sales ? [K::btn($theme, $t('Voir les offres', 'See the offers'), $u('hosting'), 'accent'), K::btn($theme, $t('Essayer 14 jours', 'Try it for 14 days'), '/compte/inscription', 'outline-light')]
                    : [K::btn($theme, $t('Essayer 14 jours', 'Try it for 14 days'), '/compte/inscription', 'accent'), K::btn($theme, $t('En savoir plus', 'Learn more'), $u('hosting'), 'outline-light')], 'center'),
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 820, 'padding' => $zero])], ['background_color' => 'global:secondary', 'padding' => ['t' => 88, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 56]]),

            // 9. Questions fréquentes.
            B::faq($theme, [
                'eyebrow' => 'FAQ',
                'title' => $t('Questions fréquentes', 'Frequently asked questions'),
                'intro' => $t('Une autre question ? La documentation est ouverte à tous, et vous pouvez nous écrire en français ou en anglais.', 'Another question? The documentation is open to everyone, and you can write to us in French or English.'),
                'buttons' => [[$t('Lire la documentation', 'Read the documentation'), $u('docs')], [$t('Nous écrire', 'Write to us'), $u('contact')]],
                'items' => [
                    [$t('GeniusPress est-il vraiment gratuit ?', 'Is GeniusPress really free?'), $t('Oui. Il est publié sous licence AGPL-3.0 : vous pouvez l’installer, l’utiliser et le modifier librement. Deux choses sont payantes : l’assistant IA, qui s’appuie sur un service d’IA payé à l’usage, et une partie des modèles (chaque secteur a au moins un modèle gratuit). Tout le reste fonctionne sans eux.', 'Yes. It is released under the AGPL-3.0 license: you can install, use and modify it freely. Two things are paid: the AI assistant, which relies on a pay-as-you-go AI service, and some of the templates (every sector has at least one free template). Everything else works without them.')],
                    [$t('Faut-il savoir coder ?', 'Do I need to know how to code?'), $t('Non. Choisissez un modèle, laissez l’assistant rédiger, puis cliquez sur ce que vous voulez changer dans l’éditeur visuel.', 'No. Pick a template, let the assistant write, then click whatever you want to change in the visual editor.')],
                    [$t('Puis-je utiliser les modèles et leurs photos ?', 'Can I use the templates and their photos?'), $t('Oui. Les photos viennent de Pixabay, sous une licence qui autorise l’usage commercial. Remplacez-les par les vôtres quand vous voulez.', 'Yes. The photos come from Pixabay, under a license that allows commercial use. Replace them with your own whenever you like.')],
                    [$t('Où mon site est-il hébergé ?', 'Where is my website hosted?'), $t('Où vous voulez : chez nous, chez un autre hébergeur, sur votre propre serveur ou sur un ordinateur du bureau. Vous pouvez tout exporter et déménager à tout moment.', 'Wherever you want: with us, with another web host, on your own server or on an office computer. You can export everything and move at any time.')],
                    [$t('Mon site peut-il être en plusieurs langues ?', 'Can my site be in several languages?'), $t('Oui : chaque page a une version par langue, et l’assistant peut traduire une page en gardant sa mise en page.', 'Yes: each page has one version per language, and the assistant can translate a page while keeping its layout.')],
                ],
            ]),

            // 9 bis. Newsletter de GeniusPress (widget du cœur, double confirmation par e-mail).
            K::section($theme, [K::box([
                K::eyebrow($t('Newsletter', 'Newsletter'), ['align' => 'center', 'font_size' => 13, 'color' => 'global:primary', 'font_family' => 'global:body']),
                K::h($t('Suivez l’aventure GeniusPress', 'Follow the GeniusPress journey'), 'h2', [
                    'align' => 'center', 'font_size' => 40, 'font_size_tablet' => 36, 'font_size_mobile' => 30, 'font_weight' => '400', 'line_height' => '1.15', 'color' => $encre]),
                K::p('<p>'.$t('Un e-mail quand il y a du nouveau : modèles, fonctions et conseils pour votre site.', 'An email when there is something new: templates, features and tips for your website.').'</p>',
                    ['align' => 'center', 'font_size' => 18, 'font_size_mobile' => 16, 'line_height' => '1.7', 'color' => $doux]),
                K::w('newsletter', [
                    'layout' => 'inline',
                    'button_text' => $t('Je m’abonne', 'Subscribe'),
                    'email_label' => $t('Votre adresse e-mail', 'Your email address'),
                    'consent_text' => $t('Désinscription en un clic, à tout moment. Votre adresse n’est jamais partagée.', 'Unsubscribe in one click, at any time. Your address is never shared.'),
                    'success_message' => $t('Merci ! Ouvrez l’e-mail que nous venons de vous envoyer pour confirmer votre inscription.', 'Thank you! Open the email we just sent you to confirm your subscription.'),
                    'field_radius' => 8,
                ]),
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 640, 'padding' => $zero])], ['background_color' => $sable, 'padding' => ['t' => 96, 'r' => 20, 'b' => 96, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 64]]),

            // 10. Dernier appel, en terracotta.
            K::section($theme, [K::box([
                K::h($t('Votre organisation mérite mieux qu’un site générique.', 'Your organization deserves better than a generic website.'), 'h2', [
                    'align' => 'center', 'font_size' => 52, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '400', 'line_height' => '1.12', 'color' => '#ffffff']),
                K::p($t('<p>Choisissez un modèle, laissez l’assistant écrire, publiez. Le reste vous appartient.</p>', '<p>Pick a template, let the assistant write, publish. The rest is yours.</p>'), ['align' => 'center', 'font_size' => 19, 'color' => 'rgba(255,255,255,0.88)']),
                K::buttons([
                    K::btn($theme, $t('Choisir un modèle', 'Choose a template'), $u('templates'), 'light'),
                    K::btn($theme, $t('Télécharger', 'Download'), $u('download'), 'outline-light'),
                ], 'center'),
            ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 860, 'padding' => $zero])], ['background_color' => 'global:primary', 'padding' => ['t' => 112, 'r' => 20, 'b' => 112, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72]]),
        ],
    ];

    // ─── Fonctionnalités ─────────────────────────────────────────────────
    $li = fn (array $items) => '<ul>'.implode('', array_map(fn ($i) => '<li>'.$i.'</li>', $items)).'</ul>';
    $pages['features'] = [
        'title' => $t('Fonctionnalités', 'Features'),
        'meta_title' => $t('Fonctionnalités · GeniusPress', 'Features · GeniusPress'),
        'meta_description' => $t(
            'Page builder visuel, '.$widgets.' widgets, '.$templates.' modèles, assistant IA, multilingue, plugins, export complet : tout ce que fait GeniusPress.',
            'Visual page builder, '.$widgets.' widgets, '.$templates.' templates, AI assistant, multilingual, plugins, full export: everything GeniusPress does.'
        ),
        'elements' => [
            $pageHead($t('Version 0.1', 'Version 0.1'), $t('Fonctionnalités', 'Features'),
                $t('Ce que GeniusPress sait déjà faire, et ce qui arrive ensuite.', 'What GeniusPress already does, and what comes next.')),

            K::section($theme, [
                K::box([
                    K::h($t('En un coup d’œil', 'At a glance'), 'h2', ['align' => 'center', 'font_size' => 36, 'font_size_mobile' => 28, 'font_weight' => '800']),
                ], ['content_width' => 'boxed', 'max_width' => 760, 'padding' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
                K::w('tabs', ['style' => 'pills', 'accent' => 'global:primary', 'items' => [
                    ['title' => $t('Éditeur visuel', 'Visual editor'), 'html' => $li([
                        $t('Conteneurs imbriqués en ligne ou en colonne, avec retour à la ligne, alignements et espacements.', 'Nested row or column containers, with wrapping, alignment and spacing.'),
                        $t('Réglages par appareil (ordinateur, tablette, mobile) et au survol.', 'Per-device settings (desktop, tablet, mobile) and hover settings.'),
                        $t('Fonds en couleur, en dégradé ou en image avec superposition ; bordures, arrondis, ombres.', 'Color, gradient or image backgrounds with overlay; borders, radius, shadows.'),
                        $t('Navigateur de structure, annuler et rétablir, raccourcis clavier, historique des versions.', 'Structure navigator, undo and redo, keyboard shortcuts, version history.'),
                        $t('Brouillon séparé de la version en ligne : rien ne change avant la publication.', 'Drafts kept apart from the live version: nothing changes until you publish.'),
                    ])],
                    ['title' => $t('Blocs', 'Blocks'), 'html' => '<p>'.$t($widgets.' blocs (widgets) livrés avec GeniusPress, et d’autres avec les plugins. Parmi eux :', $widgets.' blocks (widgets) ship with GeniusPress, and more come with plugins. Among them:').'</p>'.$li([
                        $t('Contenu : titre, texte, image, vidéo, bouton, icône, liste de liens, espace, séparateur.', 'Content: heading, text, image, video, button, icon, link list, spacer, divider.'),
                        $t('Mise en valeur : boîtes d’icône et d’image, liste d’icônes, compteur, barre de progression, témoignage.', 'Highlights: icon and image boxes, icon list, counter, progress bar, testimonial.'),
                        $t('Organisation : accordéon (avec données structurées FAQ), onglets, galerie avec visionneuse.', 'Organization: accordion (with FAQ structured data), tabs, gallery with lightbox.'),
                        $t('Activité : tarifs, membre d’équipe, réseaux sociaux, carte, compte à rebours, formulaire de contact.', 'Business: pricing, team member, social icons, map, countdown, contact form.'),
                    ])],
                    ['title' => $t('Assistant IA', 'AI assistant'), 'html' => $li([
                        $t('Questionnaire sur votre organisation, puis propositions de modèles adaptés.', 'A questionnaire about your organization, then template suggestions that fit.'),
                        $t('Rédaction des pages d’un modèle à partir de votre présentation.', 'Writes a template’s pages from your own description.'),
                        $t('Création d’une page à partir d’une description ; réécriture, correction, changement de ton.', 'Creates a page from a description; rewrites, proofreads, changes the tone.'),
                        $t('Traduction d’une page en gardant la mise en page ; relecture pour Google et pour l’accessibilité.', 'Translates a page while keeping the layout; review for Google and for accessibility.'),
                        $t('Basé sur Claude ; la clé API reste chiffrée sur votre serveur.', 'Powered by Claude; the API key stays encrypted on your server.'),
                    ])],
                    ['title' => $t('Modèles', 'Templates'), 'html' => $li([
                        $t($templates.' modèles dans '.count($sectors).' secteurs, 8 pages chacun, en français et en anglais.', $templates.' templates in '.count($sectors).' sectors, 8 pages each, in French and English.'),
                        $t('Démonstration en direct, sans installation.', 'Live demo, nothing to install.'),
                        $t('Installation en un clic : pages, menus, couleurs et polices du modèle.', 'One-click install: the template’s pages, menus, colors and fonts.'),
                        $t('Couleurs globales : changez une couleur, tout le site suit.', 'Global colors: change one color, the whole site follows.'),
                    ])],
                    ['title' => $t('Site et données', 'Site and data'), 'html' => $li([
                        $t('Pages, médiathèque, référencement par page, messages du formulaire de contact.', 'Pages, media library, per-page SEO, contact form messages.'),
                        $t('En-tête, menus et pied de page par langue ; administration en français et en anglais.', 'Header, menus and footer per language; admin in French and English.'),
                        $t('Export et import complets du site dans un seul fichier.', 'Full site export and import in a single file.'),
                        $t('Plugins : widgets, routes, hooks, traductions ; un plugin défaillant est désactivé tout seul.', 'Plugins: widgets, routes, hooks, translations; a faulty plugin is switched off automatically.'),
                        $t('Installation par navigateur, ligne de commande, paquet zip ou Docker.', 'Install from the browser, the command line, a zip package or Docker.'),
                    ])],
                    ['title' => $t('Boutique et caisse', 'Store and point of sale'), 'html' => $li([
                        $t('Boutique en ligne : rayons, variantes, panier, livraison et retrait, suivi des commandes.', 'Online store: departments, variants, cart, delivery and pickup, order tracking.'),
                        $t('Paiement à la livraison, par carte ou Mobile Money, avec votre propre compte Stripe, Flutterwave ou Monerails'.($facts['cinetpay'] ? ', ou par CinetPay avec GeniusPress après acceptation de votre demande' : '').'.', 'Cash on delivery, card or Mobile Money, with your own Stripe, Flutterwave or Monerails account'.($facts['cinetpay'] ? ', or CinetPay through GeniusPress once your request is accepted' : '').'.'),
                        $t('Caisse, tickets, factures, devis et avoirs ; clients, acomptes et dettes.', 'Point of sale, receipts, invoices, quotes and credit notes; customers, deposits and balances.'),
                        $t('Un seul stock pour la boutique en ligne et les magasins ; fournisseurs et achats.', 'One stock for the online store and your shops; suppliers and purchases.'),
                        $t('Comptes, dépenses et rapports : ventes, marge, dettes, trésorerie et résultat, exportables en CSV.', 'Accounts, expenses and reports: sales, margin, debts, cash flow and profit, with CSV export.'),
                        $t('Codes-barres, lots et péremption, numéros de série, tarifs par client : activés seulement si vous en avez besoin.', 'Barcodes, batches and expiry dates, serial numbers, customer pricing: switched on only if you need them.'),
                    ])],
                ]]),
            ], ['gap' => 32]),

            K::section($theme, [
                K::box([
                    K::eyebrow($t('Les blocs de l’éditeur', 'The editor’s blocks'), ['align' => 'center']),
                    K::h($t($widgets.' blocs pour composer vos pages', $widgets.' blocks to compose your pages'), 'h2', ['align' => 'center', 'font_size' => 38, 'font_size_mobile' => 28, 'font_weight' => '800']),
                    K::p($t('Voici les plus utilisés. Chacun a ses réglages de contenu et de style, pour chaque appareil.', 'Here are the most used. Each has its own content and style settings, for each device.'), ['align' => 'center', 'font_size' => 18, 'color' => 'global:doux']),
                ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => 760, 'padding' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
                (function () use ($tiles) {
                    $g = K::grid($tiles(), 6, ['gap' => 14, 'gap_mobile' => 10]);
                    foreach ($g['children'] as &$c) {
                        $c['settings']['width_tablet'] = '25%';
                        $c['settings']['width_mobile'] = '50%';
                    }
                    $g['settings']['direction_mobile'] = 'row';

                    return $g;
                })(),
            ], ['background_color' => 'global:clair']),

            K::section($theme, [K::row([
                K::col([
                    K::eyebrow($t('Assistant IA', 'AI assistant')),
                    K::h($t('Un assistant qui connaît votre secteur', 'An assistant that knows your sector'), 'h2', ['font_size' => 38, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
                    K::p($t(
                        'L’assistant s’appuie sur une base de connaissances par secteur : ce qu’une église, une école ou un hôpital doit montrer sur son site, et comment le dire. Il rédige dans le ton de votre organisation, en français ou en anglais.',
                        'The assistant relies on a knowledge base for each sector: what a church, a school or a hospital should show on its website, and how to say it. It writes in your organization’s tone, in French or English.'
                    ), ['font_size' => 17, 'color' => 'global:doux', 'line_height' => '1.7']),
                    K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:sparkles', 'text' => $b], [
                        $t('Jamais de chiffres, de noms ni de contacts inventés', 'Never makes up figures, names or contact details'),
                        $t('Une version de la page est gardée avant chaque rédaction', 'A version of the page is kept before each rewrite'),
                        $t('Vous gardez la main : tout reste modifiable', 'You stay in control: everything remains editable'),
                    ]), 'icon_color' => 'global:accent', 'gap' => 12]),
                ], '55%', ['gap' => 18, 'justify' => 'center']),
                K::col([
                    K::w('counter', ['number' => count($sectors), 'label' => $t('secteurs connus de l’assistant', 'sectors known to the assistant'), 'number_color' => 'global:primary', 'number_size' => 64, 'number_size_mobile' => 40, 'align' => 'center']),
                    K::w('counter', ['number' => $pagesPerLang * 2, 'label' => $t('pages de modèles qu’il peut rédiger pour vous', 'template pages it can write for you'), 'number_color' => 'global:primary', 'number_size' => 64, 'number_size_mobile' => 40, 'align' => 'center', 'separator' => 'space']),
                ], '45%', $theme->card(['gap' => 28, 'justify' => 'center', 'padding' => ['t' => 48, 'r' => 32, 'b' => 48, 'l' => 32]])),
            ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], ['css_id' => 'ia']),

            B::features($theme, [
                'eyebrow' => $t('Partout', 'Anywhere'),
                'title' => $t('S’installe là où vous êtes', 'Runs where you are'),
                'bg' => 'light', 'cols' => 4,
                'items' => [
                    ['server', $t('Hébergement mutualisé', 'Shared hosting'), $t('Un paquet zip, sans Composer ni Node.js.', 'A zip package, no Composer or Node.js needed.')],
                    ['cloud', 'VPS & Docker', $t('GeniusPress et MariaDB en une commande.', 'GeniusPress and MariaDB in one command.')],
                    ['laptop', $t('Hors ligne', 'Offline'), $t('Sur un ordinateur, avec SQLite, sans Internet.', 'On a computer, with SQLite, without Internet.')],
                    ['download', $t('Export complet', 'Full export'), $t('Votre site entier dans un fichier, à importer ailleurs.', 'Your whole site in one file, to import elsewhere.')],
                ],
            ]),

            B::split($theme, [
                'eyebrow' => $t('Pour les ONG', 'For NGOs'),
                'title' => $t('Racontez votre impact, dans toutes vos langues', 'Tell your impact story, in all your languages'),
                'html' => $t(
                    '<p>Pages de projets, chiffres d’impact, appels aux dons, contenus en plusieurs langues pour vos partenaires et vos bénéficiaires. '.count(S::bySector('ong')).' modèles sont conçus pour les ONG et associations.</p><p>Le plugin officiel de dons, par carte bancaire, Mobile Money et autres moyens de paiement, est prévu dans une prochaine phase.</p>',
                    '<p>Project pages, impact figures, calls for donations, content in several languages for your partners and the people you serve. '.count(S::bySector('ong')).' templates are designed for NGOs and nonprofits.</p><p>The official donations plugin, with card, Mobile Money and other payment methods, is planned for a later phase.</p>'
                ),
                'buttons' => [[$t('Modèles pour ONG', 'NGO templates'), $u('templates', 'ong')]],
                'photo' => ['ong-equipe-terrain', 'users', $t('Équipe de terrain avec des habitants', 'Field team with residents')],
                'reverse' => true,
            ]) + [],

            B::split($theme, [
                'eyebrow' => $t('Pour les commerçants', 'For merchants'),
                'title' => $t('Vendez en ligne et en magasin, avec un seul stock', 'Sell online and in store, with a single stock'),
                'html' => $t(
                    '<p>Partez d’un modèle de boutique déjà garni de produits : mode, épicerie, téléphones, pièces auto, bijoux… Ouvrez la démonstration, remplissez le panier, puis remplacez les produits par les vôtres.</p><p>La caisse, les factures et le stock utilisent les mêmes produits que la boutique en ligne.</p>',
                    '<p>Start from a store template already stocked with products: fashion, groceries, phones, car parts, jewelry… Open the demo, fill the cart, then swap in your own products.</p><p>The point of sale, invoices and stock use the same products as the online store.</p>'
                ),
                'buttons' => [[$t('Modèles de boutiques', 'Store templates'), $u('templates', 'boutique')]],
                'photo' => ['boutique-mobile-accueil', 'shopping-cart', $t('Bureau avec ordinateur portable et téléphone', 'Desk with a laptop and a phone')],
                'bg' => 'light',
            ]),

            B::cta($theme, [
                'title' => $t('Essayez un modèle maintenant', 'Try a template now'),
                'text' => $t('Ouvrez une démonstration : pas d’inscription, rien à installer.', 'Open a demo: no sign-up, nothing to install.'),
                'buttons' => [[$t('Voir les modèles', 'See the templates'), $u('templates')], [$t('Télécharger', 'Download'), $u('download')]],
            ]),
        ],
    ];
    // Ancre conservée pour les anciens liens (#ngo).
    $pages['features']['elements'][5]['settings']['css_id'] = 'ngo';

    // ─── Modèles ─────────────────────────────────────────────────────────
    $sectorNav = K::box(array_map(fn ($key, $s) => K::w('button', [
        'text' => $s['name'][$lang], 'url' => '#'.$key, 'size' => 'sm', 'variant' => 'outline', 'bg_color' => 'global:primary', 'bg_color_hover' => 'global:primary', 'text_color_hover' => '#ffffff', 'border_radius' => 999,
    ]), array_keys($sectors), $sectors), ['direction' => 'row', 'wrap' => 'wrap', 'justify' => 'center', 'gap' => 8, 'content_width' => 'boxed', 'max_width' => 980, 'padding' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]);

    $sectorSections = [];
    $n = 0;
    foreach ($sectors as $key => $s) {
        $sectorSections[] = K::section($theme, [
            K::box([
                K::w('icon', ['icon' => 'lucide:'.$s['icon'], 'size' => 30, 'color' => 'global:primary', 'align' => 'left']),
                K::h($s['name'][$lang], 'h2', ['font_size' => 32, 'font_size_mobile' => 26, 'font_weight' => '800']),
                K::p($t(count(S::bySector($key)).' modèles · 8 pages chacun · français et anglais', count(S::bySector($key)).' templates · 8 pages each · French and English'), ['color' => 'global:doux']),
            ], ['gap' => 8, 'padding' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
            K::grid(array_map(fn ($id) => S::card($id, $catalog[$id], $lang), array_keys(S::bySector($key))), 3),
        ], ['css_id' => $key, 'gap' => 32, 'padding' => ['t' => 72, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 48]] + ($n++ % 2 ? ['background_color' => 'global:clair'] : []));
    }

    $pages['templates'] = [
        'title' => $t('Modèles', 'Templates'),
        'meta_title' => $t($templates.' modèles de sites · GeniusPress', $templates.' website templates · GeniusPress'),
        'meta_description' => $t(
            $templates.' modèles de sites pour églises, écoles, ONG, hôpitaux, boutiques en ligne, restaurants et plus, dont un gratuit dans chaque secteur : 8 pages chacun, en français et en anglais, avec démonstration en direct.',
            $templates.' website templates for churches, schools, NGOs, hospitals, online stores, restaurants and more, including a free one in every sector: 8 pages each, in French and English, with a live demo.'
        ),
        'elements' => [
            $pageHead($t(($templates * 16).' pages prêtes, en français et en anglais', ($templates * 16).' ready pages, in French and English'),
                $t($templates.' modèles de sites, prêts à l’emploi', $templates.' website templates, ready to use'),
                $t('Choisissez votre secteur, ouvrez la démonstration, puis installez le modèle en un clic depuis votre administration. L’assistant IA peut ensuite rédiger tous les textes pour votre organisation.',
                    'Choose your sector, open the demo, then install the template in one click from your admin. The AI assistant can then write all the text for your organization.')),

            K::section($theme, [$sectorNav], ['padding' => ['t' => 32, 'r' => 20, 'b' => 8, 'l' => 20]]),
            ...$sectorSections,

            B::steps($theme, [
                'eyebrow' => $t('Mode d’emploi', 'How it works'),
                'title' => $t('Utiliser un modèle', 'Using a template'),
                'bg' => 'light',
                'items' => [
                    [$t('Installez GeniusPress', 'Install GeniusPress'), $t('Chez un hébergeur, sur un serveur ou en local.', 'On shared hosting, a server or locally.')],
                    [$t('Ouvrez « Modèles »', 'Open “Templates”'), $t('Dans l’administration, répondez au questionnaire ou parcourez les modèles.', 'In the admin, answer the questionnaire or browse the templates.')],
                    [$t('Installez en un clic', 'Install in one click'), $t('Choisissez les langues ; pages, menus, couleurs et polices sont posés.', 'Choose the languages; pages, menus, colors and fonts are set up.')],
                    [$t('Personnalisez', 'Customize'), $t('Laissez l’IA rédiger, ou modifiez tout vous-même dans l’éditeur visuel.', 'Let the AI write, or edit everything yourself in the visual editor.')],
                ],
            ]),
            K::section($theme, [
                K::p($t(
                    '<p>Photos : <a href="https://pixabay.com/">Pixabay</a>, sous la <a href="https://pixabay.com/service/license-summary/">licence Pixabay</a> (usage libre, y compris commercial). Les noms des photographes figurent dans chaque modèle.</p>',
                    '<p>Photos: <a href="https://pixabay.com/">Pixabay</a>, under the <a href="https://pixabay.com/service/license-summary/">Pixabay license</a> (free to use, including commercially). Photographers are credited in each template.</p>'
                ), ['align' => 'center', 'font_size' => 14, 'color' => 'global:doux']),
            ], ['padding' => ['t' => 8, 'r' => 20, 'b' => 8, 'l' => 20]]),
            B::cta($theme, [
                'title' => $t('Prêt à construire votre site ?', 'Ready to build your website?'),
                'text' => $t('Installez GeniusPress, choisissez un modèle et publiez dès aujourd’hui.', 'Install GeniusPress, pick a template and publish today.'),
                'buttons' => [[$t('Télécharger GeniusPress', 'Download GeniusPress'), $u('download')], [$t('Lire la documentation', 'Read the documentation'), $u('docs')]],
            ]),
        ],
    ];

    // ─── Hébergement : présentation en bandeaux (héros, recherche de domaine, atouts numérotés,
    // offres en direct depuis la console, parcours de commande, questions), comme les hébergeurs locaux ───
    $offers = \App\Platform\Website\OffersWidget::TYPE;
    $check = fn (array $items, string $color = 'global:primary', ?string $text = null) => K::w('icon-list', array_filter([
        'items' => array_map(fn ($b) => ['icon' => 'lucide:check'] + (is_array($b) ? ['text' => $b[0], 'url' => $b[1]] : ['text' => $b]), $items), 'icon_color' => $color, 'icon_size' => 18, 'gap' => 12, 'text_color' => $text,
    ]));
    // Atout numéroté : « 01 », titre, texte.
    $point = fn (string $n, string $title, string $text) => K::box([
        K::h($n, 'p', ['font_size' => 15, 'font_family' => 'global:body', 'font_weight' => '700', 'letter_spacing' => '0.08em', 'color' => 'global:primary']),
        K::h($title, 'h3', ['font_size' => 26, 'font_size_mobile' => 22, 'font_weight' => '400', 'line_height' => '1.25', 'color' => $encre]),
        K::p('<p>'.$text.'</p>', ['font_size' => 16, 'line_height' => '1.7', 'color' => $doux]),
    ], ['gap' => 10, 'padding' => ['t' => 26, 'r' => 0, 'b' => 8, 'l' => 0], 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => $bord]);
    // Catégorie d'hébergement : numéro, titre, texte, liens vers les offres.
    $kind = fn (string $n, string $title, string $text, array $links) => $card([
        K::h($n, 'p', ['font_size' => 15, 'font_family' => 'global:body', 'font_weight' => '700', 'letter_spacing' => '0.08em', 'color' => 'global:primary']),
        K::h($title, 'h3', ['font_size' => 23, 'font_weight' => '400', 'line_height' => '1.25', 'color' => $encre]),
        K::p('<p>'.$text.'</p>', ['font_size' => 15, 'line_height' => '1.65', 'color' => $doux]),
        K::w('icon-list', ['items' => array_map(fn ($l) => ['icon' => 'lucide:arrow-right', 'text' => $l[0], 'url' => $l[1]], $links), 'icon_color' => 'global:primary', 'icon_size' => 16, 'gap' => 8, 'text_color' => $encre]),
    ], ['gap' => 12, 'padding' => ['t' => 28, 'r' => 26, 'b' => 28, 'l' => 26]]);

    // Catégories d'offres en vente, pour s'orienter.
    $choices = array_values(array_filter([
        $sells('hosting') ? [$t('Site GeniusPress', 'GeniusPress website'), $t('Le site de votre organisation avec l’éditeur visuel, les modèles et l’assistant IA, sans rien installer.', 'Your organization’s website with the visual editor, templates and AI assistant, nothing to install.'),
            [[$t('Voir les offres de site', 'See website plans'), '#offres-hosting'], [$t('Voir les modèles', 'See the templates'), $u('templates')]]] : null,
        $sells('web_hosting') ? [$t('Hébergement web', 'Web hosting'), $t('Un espace complet sur votre nom de domaine : fichiers, bases de données, e-mails, WordPress ou GeniusPress.', 'A complete space on your domain name: files, databases, email, WordPress or GeniusPress.'),
            [[$t('Voir l’hébergement web', 'See web hosting'), '#offres-web_hosting']]] : null,
        $sells('mail') ? [$t('Mail pro', 'Business email'), $t('Des adresses à votre nom (contact@votre-organisation.org) sur ordinateur et téléphone, pour inspirer confiance.', 'Addresses in your name (contact@your-organization.org) on computer and phone, to inspire trust.'),
            [[$t('Voir le mail pro', 'See business email'), '#offres-mail']]] : null,
        $sells('storage') ? [$t('Stockage en ligne', 'Online storage'), $t('Un espace partagé pour les documents de votre équipe, synchronisé sur ordinateur et téléphone.', 'A shared space for your team’s documents, synced on computer and phone.'),
            [[$t('Voir le stockage', 'See storage'), '#offres-storage']]] : null,
        $sales && $facts['domains'] ? [$t('Nom de domaine', 'Domain name'), $t('Votre adresse sur internet, enregistrée à votre nom et reliée à votre site en un clic.', 'Your address on the internet, registered in your name and connected to your website in one click.'),
            [[$t('Chercher mon domaine', 'Search my domain'), '#domaine']]] : null,
    ]));

    // Prix de départ du site GeniusPress (offre Essentiel réglée dans la console), relu à chaque construction de la vitrine.
    $essential = rescue(fn () => \App\Platform\Models\Plan::query()->where('slug', 'site-essentiel')->where('active', true)->value('price'), null, false);
    $essential = $essential ? rtrim(rtrim(number_format($essential / 100, 2, '.', ''), '0'), '.') : '24';

    $pages['hosting'] = [
        'title' => $t('Hébergement', 'Hosting'),
        'meta_title' => ($sales ? $list([
            $t('Site GeniusPress', 'GeniusPress website'),
            $sells('web_hosting') ? $t('hébergement web', 'web hosting') : null,
            $facts['domains'] ? $t('noms de domaine', 'domain names') : null,
            $sells('mail') ? $t('mail pro', 'business email') : null,
        ]) : $t('Hébergement de votre site, essai gratuit de '.$trialDays.' jours', 'Hosting for your website, free '.$trialDays.'-day trial')).' · GeniusPress',
        'meta_description' => $sales ? $list([
            $t('Site GeniusPress', 'GeniusPress website'),
            $sells('web_hosting') ? $t('hébergement web', 'web hosting') : null,
            $facts['domains'] ? $t('nom de domaine à votre nom', 'a domain name in your name') : null,
            $sells('mail') ? $t('adresses e-mail professionnelles', 'professional email addresses') : null,
        ]).$t(' : des offres claires, payées en ligne par ', ': clear plans, paid online by ').$pay.$where.'.'
            : $t('Créez le site de votre organisation et publiez-le en ligne pendant '.$trialDays.' jours, sans moyen de paiement. Les offres payantes ouvrent bientôt.', 'Build your organization’s website and publish it online for '.$trialDays.' days, with no payment details. Paid plans are opening soon.'),
        'elements' => [
            // 1. Héros : promesse, deux boutons, trois assurances ; aperçu d'un site en ligne ; puis la recherche de domaine.
            K::section($theme, [
                K::row([
                    K::col([
                        K::p($t('<p><a href="/">Accueil</a>  /  Hébergement</p>', '<p><a href="/en">Home</a>  /  Hosting</p>'), ['font_size' => 14, 'color' => $doux]),
                        K::h($t('Hébergement web pour votre organisation. Une maison solide pour votre site.', 'Web hosting for your organization. A solid home for your website.'), 'h1', [
                            'font_size' => 54, 'font_size_tablet' => 46, 'font_size_mobile' => 36, 'font_weight' => '400', 'line_height' => '1.08', 'letter_spacing' => '-0.02em', 'color' => $encre]),
                        K::p(! $sales ? $t(
                            '<p>Choisissez un modèle, mettez vos textes dans l’éditeur visuel et publiez votre site sur votre-site.geniuspress.site. Nous nous occupons du serveur, du certificat HTTPS et des sauvegardes.</p>',
                            '<p>Pick a template, add your text in the visual editor and publish your website on your-site.geniuspress.site. We take care of the server, the HTTPS certificate and the backups.</p>'
                        ) : $t(
                            '<p>Du premier site de votre association à la plateforme d’une grande organisation, choisissez l’hébergement qui vous ressemble. Comparez nos offres, '.($facts['domains'] ? 'trouvez votre nom de domaine' : 'reliez votre nom de domaine').' et payez en ligne.</p>',
                            '<p>From your association’s first website to a large organization’s platform, choose the hosting that fits you. Compare our plans, '.($facts['domains'] ? 'find your domain name' : 'connect your domain name').' and pay online.</p>'
                        ), ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.7', 'color' => $doux]),
                        // Ventes en pause : dit tout de suite, avant de parler d'offres.
                        ...($sales ? [] : [K::w('alert', ['kind' => 'note', 'bg_color' => '#f6e9e1', 'color' => $encre, 'accent' => 'global:primary', 'title' => $t('Les offres payantes ouvrent bientôt', 'Paid plans are opening soon'),
                            'text' => '<p>'.$t('L’essai gratuit de '.$trialDays.' jours est ouvert : créez et publiez votre site dès maintenant.', 'The free '.$trialDays.'-day trial is open: build and publish your website right now.').'</p>'])]),
                        K::buttons([
                            $sales ? K::btn($theme, $t('Comparer les offres →', 'Compare the plans →'), '#offres') : K::btn($theme, $t('Essayer 14 jours →', 'Try it for 14 days →'), '/compte/inscription'),
                            K::btn($theme, $t('Découvrir les détails ↓', 'Explore the details ↓'), '#details', 'outline'),
                        ]),
                        K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:check', 'text' => $b], [
                            $sales ? $pay.$where : $t('Sans moyen de paiement', 'No payment details needed'),
                            $t('14 jours d’essai pour votre site', '14-day trial for your website'),
                            $t('Une équipe qui vous répond en français et en anglais', 'A team that answers you in French and English'),
                        ]), 'layout' => 'horizontal', 'icon_color' => 'global:primary', 'icon_size' => 16, 'gap' => 14, 'text_color' => $doux]),
                    ], '58%', ['gap' => 22]),
                    K::col([S::screen('ong-horizon', $lang)], '42%', ['hide_mobile' => true]),
                ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center', 'content_width' => 'boxed', 'max_width' => 1180]),
                K::box([K::w($offers, ['part' => 'domains'])], ['content_width' => 'boxed', 'max_width' => 1180, 'padding' => $zero]),
            ], ['background_color' => $creme, 'gap' => 56, 'gap_mobile' => 36, 'padding' => ['t' => 56, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 36, 'b' => 48]]),

            // 2. Pourquoi nous : quatre atouts numérotés, puis la liste de ce qui est compris.
            K::section($theme, [
                K::row([
                    K::col([
                        K::eyebrow($t('Proche de vous. Des solutions concrètes.', 'Close to you. Practical solutions.'), ['font_size' => 13, 'color' => 'global:primary', 'font_family' => 'global:body']),
                        K::h($t('Pourquoi héberger votre site chez GeniusPress ?', 'Why host your website with GeniusPress?'), 'h2', [
                            'font_size' => 46, 'font_size_tablet' => 40, 'font_size_mobile' => 31, 'font_weight' => '400', 'line_height' => '1.14', 'letter_spacing' => '-0.015em', 'color' => $encre]),
                    ], '45%', ['gap' => 16]),
                    K::col([K::p(! $sales ? $t(
                        '<p>Votre site est en ligne dès que vous le publiez, sans serveur à louer ni logiciel à installer. Et il reste à vous : vous pouvez l’exporter en un fichier et l’emporter ailleurs.</p>',
                        '<p>Your website is online as soon as you publish it, with no server to rent and no software to install. And it stays yours: you can export it in one file and take it elsewhere.</p>'
                    ) : $t(
                        '<p>GeniusPress réunit au même endroit ce dont votre organisation a besoin pour exister en ligne : '.$list(['le site', $facts['domains'] ? 'le nom de domaine' : null, $sells('mail', 'web_hosting') ? 'les adresses e-mail' : null, 'l’hébergement']).'. Un seul espace client, et des paiements que vous pouvez faire depuis votre téléphone.</p>',
                        '<p>GeniusPress brings together what your organization needs to exist online: '.$list(['the website', $facts['domains'] ? 'the domain name' : null, $sells('mail', 'web_hosting') ? 'the email addresses' : null, 'the hosting']).'. One account, and payments you can make from your phone.</p>'
                    ), ['font_size' => 18, 'line_height' => '1.75', 'color' => $doux])], '55%'),
                ], ['gap' => 56, 'gap_tablet' => 28, 'align' => 'end', 'content_width' => 'boxed', 'max_width' => 1180]),
                K::grid([
                    $point('01', $t('Un hébergement fiable', 'Reliable hosting'), $t(
                        'Certificat HTTPS gratuit et sauvegarde automatique chaque jour'.($sells('web_hosting') ? ', sur les sites GeniusPress comme sur l’hébergement web.' : ' pour votre site GeniusPress.'),
                        'Free HTTPS certificate and automatic daily backup'.($sells('web_hosting') ? ', on GeniusPress websites and on web hosting alike.' : ' for your GeniusPress website.'))),
                    ! $sales ? $point('02', $t('Un essai sans engagement', 'A trial with no commitment'), $t(
                        'Pendant '.$trialDays.' jours, votre site est public, sans publicité et sans moyen de paiement. Seul l’assistant IA est réservé aux offres payantes.',
                        'For '.$trialDays.' days, your website is public, with no ads and no payment details. Only the AI assistant is reserved for paid plans.')) : $point('02', $t('Payé depuis votre téléphone', 'Paid from your phone'), $t(
                        $pay.$where.', dans la monnaie du pays. '.($start ? 'Votre site GeniusPress et l’hébergement Web Start sont activés' : 'Votre site GeniusPress est activé').' automatiquement après le paiement'.($sells('mail', 'storage') ? ' ; le mail pro et le stockage sont préparés par notre équipe.' : '.'),
                        $pay.$where.', in the local currency. Your GeniusPress website '.($start ? 'and Web Start hosting are' : 'is').' activated automatically after payment'.($sells('mail', 'storage') ? '; business email and storage are set up by our team.' : '.'))),
                    $point('03', $sells('mail', 'web_hosting') ? $t('Site et e-mails au même endroit', 'Website and email in one place') : $t('Votre nom de domaine', 'Your own domain name'), $t(
                        'Créez votre site avec l’éditeur visuel'.($sales ? ', les modèles par secteur et l’assistant IA' : ' et les modèles par secteur').'. Pour relier votre nom de domaine, votre espace client vous donne les réglages exacts à recopier.',
                        'Build your website with the visual editor'.($sales ? ', sector templates and the AI assistant' : ' and sector templates').'. To connect your domain name, your account gives you the exact settings to copy.')),
                    ! $start ? $point('04', $t('Votre site vous appartient', 'Your website belongs to you'), $t(
                        'Exportez tout votre site en un fichier, à tout moment, et installez-le chez un autre hébergeur. GeniusPress est un logiciel libre : rien ne vous retient ici.',
                        'Export your whole website in one file, at any time, and install it with another web host. GeniusPress is open source: nothing locks you in.')) : $point('04', $t('Installation et déménagement sans histoires', 'Hassle-free setup and moves'), $t(
                        'Avec Web Start, votre site GeniusPress s’installe sur votre hébergement depuis votre espace client, et l’ancien contenu est mis de côté, jamais supprimé. Vous suivez chaque étape à l’écran.',
                        'With Web Start, your GeniusPress website installs on your hosting from your account, and the old content is set aside, never deleted. You follow every step on screen.')),
                ], 2, ['gap' => 36, 'gap_tablet' => 28, 'content_width' => 'boxed', 'max_width' => 1180]),
                K::row([
                    K::col([$check(array_values(array_filter([
                        $t('Certificat HTTPS gratuit sur chaque site', 'Free HTTPS certificate on every website'),
                        $t('Sauvegardes automatiques chaque jour', 'Automatic daily backups'),
                        $start ? $t('cPanel ouvert en un clic avec Web Start', 'cPanel opened in one click with Web Start') : null,
                        $sells('mail', 'web_hosting') ? $t('Adresses e-mail à votre nom de domaine', 'Email addresses on your domain name') : $t('Site en plusieurs langues', 'Website in several languages'),
                    ])))], '50%'),
                    K::col([$check(array_values(array_filter([
                        $sells('web_hosting') ? $t('PHP, MySQL, WordPress et GeniusPress', 'PHP, MySQL, WordPress and GeniusPress') : $t('Export complet en un fichier', 'Full export in one file'),
                        $sales ? $t('Paiement en ligne par '.$pay, 'Online payment by '.$pay) : null,
                        $t('Rappels avant chaque échéance', 'Reminders before each renewal'),
                        [$t('Une question ? Écrivez-nous en français ou en anglais', 'A question? Write to us in French or English'), $u('contact')],
                    ])))], '50%'),
                ], ['gap' => 32, 'content_width' => 'boxed', 'max_width' => 1180, 'padding' => ['t' => 8, 'r' => 0, 'b' => 0, 'l' => 0]]),
            ], ['css_id' => 'details', 'gap' => 48, 'gap_mobile' => 32, 'padding' => ['t' => 96, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 56]]),

            // 3. Les offres, lues en direct depuis la console (prix, contenu), rangées par catégorie.
            K::section($theme, [
                K::box([
                    K::h(! $sales ? $t('Essayez maintenant, choisissez plus tard.', 'Try it now, choose later.') : ($sells('mail', 'web_hosting') ? $t('Des offres claires pour votre site et vos e-mails.', 'Clear plans for your website and your email.') : $t('Des offres claires pour votre site.', 'Clear plans for your website.')), 'h2', [
                        'font_size' => 44, 'font_size_tablet' => 38, 'font_size_mobile' => 30, 'font_weight' => '400', 'line_height' => '1.15', 'letter_spacing' => '-0.015em', 'color' => $encre]),
                    K::p(! $sales ? '<p>'.$pause.' '.$t('Voici le prix prévu après l’essai.', 'Here is the planned price after the trial.').'</p>' : $t(
                        '<p>'.($facts['domains'] ? 'Le nom de domaine se commande à part' : 'Le nom de domaine n’est pas compris : utilisez celui que vous avez déjà').' ; le total s’affiche avant le paiement.</p>',
                        '<p>'.($facts['domains'] ? 'The domain name is ordered separately' : 'The domain name is not included: use the one you already own').'; the total is shown before payment.</p>'
                    ), ['font_size' => 17, 'line_height' => '1.7', 'color' => $doux]),
                ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => 1180, 'padding' => $zero]),
                K::box([K::w($offers, [
                    'kinds' => $sales ? 'hosting,web_hosting,mail,storage' : 'hosting', 'show_domains' => false,
                    'button_text' => $t('Choisir', 'Choose'),
                    'empty_text' => $t('Les offres arrivent très bientôt. Essayez déjà votre site pendant 14 jours depuis votre espace client.', 'Offers are coming very soon. Try your website for 14 days from your account in the meantime.'),
                ])], ['content_width' => 'boxed', 'max_width' => 1180, 'padding' => $zero]),
            ], ['css_id' => 'offres', 'background_color' => '#fbf8f3', 'gap' => 40, 'padding' => ['t' => 88, 'r' => 20, 'b' => 96, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 64]]),

            // 4. Trouver l'hébergement adapté : les catégories en vente (aucune section s'il n'y a rien à comparer).
            ...(count($choices) < 2 ? [] : [K::section($theme, [
                $intro($t('Trouvez ce qu’il vous faut', 'Find what you need'), $t('Votre projet, bien hébergé.', 'Your project, properly hosted.'),
                    $t('Partez de ce que vous voulez mettre en ligne. Vous hésitez ? <a href="'.$u('contact').'">Écrivez-nous</a>.', 'Start from what you want to put online. Not sure? <a href="'.$u('contact').'">Write to us</a>.')),
                K::grid(array_map(fn ($c, $i) => $kind(sprintf('%02d', $i + 1), ...$c), $choices, array_keys($choices)), count($choices) === 5 ? 3 : count($choices), ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 1180]),
            ], ['gap' => 48, 'padding' => ['t' => 96, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 56]])]),

            // 4 bis. GeniusPress ou Wix : seulement des faits vérifiables, sources datées sous le tableau.
            K::section($theme, [
                $intro($t('Comparaison', 'Comparison'), $t('GeniusPress ou Wix ?', 'GeniusPress or Wix?'),
                    $t('Pour un site soigné à votre nom, GeniusPress coûte bien moins cher, et votre site vous appartient : vous pouvez l’emporter quand vous voulez.', 'For a polished website in your own name, GeniusPress costs far less, and your website belongs to you: you can take it with you whenever you like.')),
                K::box([
                    K::w('data-table', [
                        'data' => implode("\n", [
                            $t(' | GeniusPress | Wix', ' | GeniusPress | Wix'),
                            $t('Site à votre nom de domaine, dès | '.$essential.' $ par an'.($sales ? '' : ' (ouverture bientôt)').' | 204 $ par an (17 $ par mois)', 'Website on your domain name, from | $'.$essential.' per year'.($sales ? '' : ' (opening soon)').' | $204 per year ($17 per month)'),
                            $t('Pour commencer | Essai de 14 jours, sans publicité | Forfait gratuit avec publicités Wix', 'To get started | 14-day trial, no ads | Free plan with Wix ads'),
                            $t('Emporter son site ailleurs | Export complet en un fichier, installable sur tout hébergement | Impossible : le site reste sur les serveurs de Wix', 'Moving your website elsewhere | Full export in one file, installable on any hosting | Not possible: the website stays on Wix servers'),
                            $t('Logiciel | Libre (AGPL), installable chez vous | Propriétaire, en ligne seulement', 'Software | Open source (AGPL), installable on your own server | Proprietary, online only'),
                            $t('Modèles | '.$templates.' par secteur, 8 pages déjà rédigées en français et en anglais | Plus de 2 000, généralistes', 'Templates | '.$templates.' by sector, 8 pages already written in French and English | Over 2,000, general-purpose'),
                        ]),
                        'header' => true, 'striped' => true, 'header_bg' => 'global:secondary', 'header_color' => '#ffffff', 'border_color' => $bord, 'font_size' => 16, 'font_size_mobile' => 14,
                    ]),
                    K::p($t(
                        '<p>Prix publics de Wix relevés en décembre 2026 : forfait Light payé à l’année, hors taxes. Hébergement hors de Wix : <a href="https://support.wix.com/en/article/exporting-or-embedding-your-wix-site-elsewhere" target="_blank" rel="noopener">centre d’aide Wix</a>. Wix est une marque de Wix.com Ltd., sans lien avec GeniusPress.</p>',
                        '<p>Wix public prices as of December 2026: Light plan billed yearly, before tax. Hosting outside Wix: <a href="https://support.wix.com/en/article/exporting-or-embedding-your-wix-site-elsewhere" target="_blank" rel="noopener">Wix Help Center</a>. Wix is a trademark of Wix.com Ltd., not affiliated with GeniusPress.</p>'
                    ), ['font_size' => 13, 'line_height' => '1.6', 'color' => $doux, 'align' => 'center']),
                ], ['gap' => 16, 'content_width' => 'boxed', 'max_width' => 940, 'padding' => $zero]),
            ], ['background_color' => $creme, 'gap' => 48, 'padding' => ['t' => 88, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 56]]),

            // 5. Commander sans histoires : le parcours en quatre étapes.
            B::steps($theme, [
                'eyebrow' => $sales ? $t('Une commande claire', 'A clear order') : $t('Commencer', 'Getting started'),
                'title' => $sales ? $t('De la commande à votre site en ligne', 'From order to your website online') : $t('De l’inscription à votre site en ligne', 'From sign-up to your website online'),
                'bg' => 'light',
                'items' => ! $sales ? [
                    [$t('Inscrivez-vous', 'Sign up'), $t('Avec votre adresse e-mail, sans moyen de paiement.', 'With your email address, no payment details.')],
                    [$t('Créez votre site', 'Create your website'), $t('Choisissez son nom et son adresse sur geniuspress.site.', 'Choose its name and its address on geniuspress.site.')],
                    [$t('Personnalisez', 'Customize'), $t('Prenez un modèle, puis mettez vos textes et vos photos.', 'Pick a template, then add your text and photos.')],
                    [$t('Publiez', 'Publish'), $t('Votre site est en ligne, et vous pouvez y relier votre nom de domaine.', 'Your website is online, and you can connect your domain name to it.')],
                ] : [
                    [$t('Choisissez', 'Choose'), $facts['domains'] ? $t('Une offre et votre nom de domaine, nouveau ou déjà à vous.', 'A plan and your domain name, new or already yours.') : $t('Une offre, et le nom de domaine que vous avez déjà.', 'A plan, and the domain name you already own.')],
                    [$t('Payez', 'Pay'), $t('En ligne, par '.$pay.', dans la monnaie de votre pays.', 'Online, by '.$pay.', in your country’s currency.')],
                    [$t('C’est prêt', 'It’s ready'), $t('Vous êtes prévenu par e-mail dès que votre service est en place.', 'You are notified by email as soon as your service is in place.')],
                    [$t('Publiez', 'Publish'), $t('Choisissez un modèle, mettez vos textes et reliez votre domaine depuis votre espace.', 'Pick a template, add your text and connect your domain from your account.')],
                ],
            ]),

            // 6. Questions fréquentes.
            B::faq($theme, [
                'eyebrow' => $t('Questions fréquentes', 'Frequently asked questions'),
                'title' => $t('Héberger son site chez GeniusPress', 'Hosting your website with GeniusPress'),
                'items' => [
                    [$t('Puis-je essayer avant de payer ?', 'Can I try before paying?'), $t('Oui : pendant 14 jours, créez et publiez votre site sur votre-site.geniuspress.site, sans moyen de paiement. '.($sales ? 'Choisissez ensuite une offre pour le garder en ligne.' : 'Les offres pour le garder en ligne ouvrent bientôt.').' L’assistant IA n’est pas compris dans l’essai : les offres payantes ont des crédits IA.', 'Yes: for 14 days, build and publish your website on your-site.geniuspress.site, with no payment details. '.($sales ? 'Then choose a plan to keep it online.' : 'Plans to keep it online are opening soon.').' The AI assistant is not part of the trial: paid plans come with AI credits.')],
                    [$t('Que devient mon site à la fin de l’essai ?', 'What happens to my website when the trial ends?'), $t('Sans offre, il n’est plus visible du public. Vous pouvez encore le consulter et l’exporter pendant '.$graceDays.' jours ; ensuite, il est supprimé.', 'Without a plan, it is no longer visible to the public. You can still view and export it for '.$graceDays.' days; after that, it is deleted.')],
                    [$t('Comment payer ?', 'How do I pay?'), ! $sales ? $t('Il n’y a rien à payer pour le moment : les offres payantes ne sont pas encore ouvertes.', 'There is nothing to pay for now: paid plans are not open yet.') : $t('En ligne, depuis votre espace client, par '.$pay.$where.'.'.($facts['cards'] ? '' : ' La carte bancaire n’est pas encore acceptée.').' Le montant dans la monnaie du pays s’affiche avant de payer.', 'Online, from your account, by '.$pay.$where.'.'.($facts['cards'] ? '' : ' Bank cards are not accepted yet.').' The amount in the local currency is shown before you pay.')],
                    [$t('Puis-je utiliser mon propre nom de domaine ?', 'Can I use my own domain name?'), $facts['domains'] ? $t('Oui. Achetez-le dans votre espace client ou utilisez celui que vous avez déjà, puis reliez-le à votre site ou à votre hébergement.', 'Yes. Buy it from your account or use the one you already have, then connect it to your website or your hosting.')
                        : $t('Oui, celui que vous avez déjà : votre espace client vous guide pour le relier à votre site. Nous ne vendons pas encore de noms de domaine.', 'Yes, the one you already own: your account guides you to connect it to your website. We do not sell domain names yet.')],
                    [$t('Mon site GeniusPress peut-il aller sur mon hébergement ?', 'Can my GeniusPress website go on my hosting?'), ! $start ? $t('Oui. Installez GeniusPress sur votre hébergement, exportez votre site en un fichier et importez-le : pages, médias et réglages suivent.', 'Yes. Install GeniusPress on your hosting, export your website in one file and import it: pages, media and settings come along.') : $t('Oui, avec un hébergement Web Start : depuis votre espace, « Installer sur mon hébergement » copie votre site, ses pages, médias et réglages, étape par étape. Ce qui s’y trouvait est mis de côté, jamais supprimé.', 'Yes, with Web Start hosting: from your account, “Install on my hosting” copies your website, its pages, media and settings, step by step. Whatever was there is set aside, never deleted.')],
                    ...($facts['hosted_shop'] ? [] : [[$t('Puis-je ouvrir une boutique en ligne ?', 'Can I open an online store?'), $t('Oui, en installant GeniusPress sur votre propre hébergement. La boutique et la caisse ne sont pas comprises dans les offres « Site GeniusPress ».', 'Yes, by installing GeniusPress on your own hosting. The store and the point of sale are not part of the “GeniusPress website” plans.')]]),
                    ...($start || $sells('mail') ? [[$t('Combien de temps pour avoir mes adresses e-mail ?', 'How long until I get my email addresses?'), implode(' ', array_filter([
                        $start ? $t('Avec Web Start, vous créez vos adresses vous-même dans cPanel dès que l’hébergement est en place.', 'With Web Start, you create your addresses yourself in cPanel as soon as the hosting is in place.') : null,
                        $sells('mail') ? $t('Le mail pro est préparé à la main par notre équipe après le paiement ; un e-mail vous prévient quand il est prêt.', 'Business email is set up by hand by our team after payment; an email tells you when it is ready.') : null,
                    ]))]] : []),
                ],
            ]),

            // 7. Votre nom, votre adresse.
            K::section($theme, [K::box([
                K::eyebrow($t('votre-organisation.org', 'your-organization.org'), ['align' => 'center', 'font_size' => 14, 'color' => 'global:accent', 'font_family' => 'global:body', 'text_transform' => 'none', 'letter_spacing' => '0.02em']),
                K::h($t('Votre nom. Votre adresse sur internet.', 'Your name. Your own address online.'), 'h2', ['align' => 'center', 'font_size' => 46, 'font_size_mobile' => 31, 'font_weight' => '400', 'line_height' => '1.15', 'color' => '#ffffff']),
                K::p($facts['domains'] ? $t('<p>Cherchez un nouveau nom de domaine ou reliez celui que vous avez déjà.</p>', '<p>Search for a new domain name or connect one you already own.</p>')
                    : $t('<p>Commencez sur votre-site.geniuspress.site, puis reliez le nom de domaine que vous avez déjà.</p>', '<p>Start on your-site.geniuspress.site, then connect the domain name you already own.</p>'), ['align' => 'center', 'font_size' => 18, 'color' => 'rgba(255,255,255,0.78)']),
                K::buttons([$facts['domains'] ? K::btn($theme, $t('Trouver mon domaine ↑', 'Find my domain ↑'), '#domaine', 'accent') : ($sales ? K::btn($theme, $t('Voir les offres ↑', 'See the plans ↑'), '#offres', 'accent') : K::btn($theme, $t('Nous écrire', 'Write to us'), $u('contact'), 'accent')), K::btn($theme, $t('Essayer 14 jours', 'Try it for 14 days'), '/compte/inscription', 'outline-light')], 'center'),
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 760, 'padding' => $zero])], ['background_color' => 'global:secondary', 'padding' => ['t' => 96, 'r' => 20, 'b' => 96, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 64]]),
        ],
    ];

    return $pages;
};
