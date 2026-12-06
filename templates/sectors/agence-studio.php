<?php

/*
 * Pack « Studio créatif » (secteur Agences et studios créatifs) : 8 pages, en
 * français et en anglais. Identité de marque, design, sites et motion, dans
 * l'esprit « manifeste typographique » : titre géant, bandeau défilant, études
 * de cas en grand, index des projets en lignes, peu de cartes. Les textes sont
 * des exemples réalistes à personnaliser. Les liens internes sont écrits avec
 * les adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Agences et studios créatifs', 'en' => 'Agencies and creative studios'],
        'icon' => 'pen-tool',
        'keywords' => ['studio', 'studio créatif', 'design', 'identité de marque', 'branding', 'direction artistique', 'motion design', 'webdesign', 'packaging', 'graphiste', 'creative studio', 'brand identity', 'art direction', 'web design', 'motion', 'design studio', 'typography'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $work = $u('/projets', '/work');
        $capabilities = $u('/expertises', '/capabilities');
        $studio = '/studio';
        $process = $u('/methode', '/process');
        $offers = $u('/offres', '/engagements');
        $journal = '/journal';
        $contact = '/contact';
        $cur = $T('€', '$');
        $list = fn (string $intro, array $items) => '<p>'.e($intro).'</p><ul>'.implode('', array_map(fn ($i) => '<li>'.e($i).'</li>', $items)).'</ul>';

        // Photos réutilisées (même emplacement, même texte alternatif).
        $case1 = ['agence-studio-cas-1', 'coffee', $T('Gobelets, sacs et étiquettes d’une marque de café posés sur une table de studio', 'Coffee brand cups, bags and labels laid out on a studio table')];
        $case2 = ['agence-studio-cas-2', 'monitor-smartphone', $T('Site web d’une marque affiché sur un ordinateur portable et un téléphone, sur un bureau clair', 'Brand website displayed on a laptop and a phone on a bright desk')];
        $case3 = ['agence-studio-cas-3', 'clapperboard', $T('Motion designer animant un logo sur un grand écran dans un studio sombre', 'Motion designer animating a logo on a large screen in a dark studio')];

        $caseItems = [
            [...$case1, $T('Identité de marque', 'Brand identity'), $T('Une torréfaction de quartier devenue marque nationale', 'A neighborhood roaster turned national brand'),
                $T('Nouveau nom de gamme, logotype dessiné sur mesure, système d’étiquettes modulable et packaging recyclable : la marque est passée des marchés locaux aux rayons des épiceries fines.', 'A new range name, a custom-drawn wordmark, a modular label system and recyclable packaging: the brand moved from local markets to specialty grocery shelves.'),
                [['+38 %', $T('de ventes la première année', 'sales in the first year')], ['120', $T('points de vente', 'retail locations')]], $work],
            [...$case2, $T('Site et produit numérique', 'Website and digital product'), $T('Une plateforme de location d’équipement, simple comme un catalogue', 'An equipment rental platform, as simple as a catalog'),
                $T('Recherche des usages, architecture des contenus, design system et site rapide : la réservation se fait désormais en trois écrans, sur mobile comme sur ordinateur.', 'User research, content architecture, a design system and a fast website: booking now takes three screens, on mobile and desktop alike.'),
                [['×2,4', $T('réservations en ligne', 'online bookings')], ['1,2 s', $T('temps de chargement', 'load time')]], $work],
            [...$case3, 'Motion design', $T('Une identité animée pour un festival de musique', 'An animated identity for a music festival'),
                $T('Logo qui réagit au son, déclinaisons pour les écrans de scène, les réseaux et la billetterie : une seule grammaire visuelle, du teaser à la dernière soirée.', 'A logo that reacts to sound, versions for stage screens, social media and ticketing: one visual language, from the teaser to the final night.'),
                [['4,5 M', $T('vues des teasers', 'teaser views')], ['36', $T('formats livrés', 'formats delivered')]], $work],
        ];
        $testimonials = [
            [$T('Le studio a trouvé en trois semaines ce que nous cherchions depuis trois ans : une marque qui nous ressemble et que nos équipes ont envie de porter.', 'The studio found in three weeks what we had been looking for over three years: a brand that feels like us and that our teams are proud to wear.'), '[Prénom Nom]', $T('Fondatrice, torréfaction artisanale', 'Founder, craft coffee roaster')],
            [$T('Des designers qui posent les bonnes questions avant d’ouvrir un logiciel. Le site a été livré à la date prévue, et il se gère sans eux.', 'Designers who ask the right questions before opening any software. The site shipped on the agreed date, and we can run it without them.'), '[Prénom Nom]', $T('Directeur produit, plateforme de location', 'Head of product, rental platform')],
            [$T('Exigeants sur chaque détail, faciles à vivre au quotidien. Notre identité animée a donné le ton de toute l’édition.', 'Demanding about every detail, easy to work with day to day. Our animated identity set the tone for the whole edition.'), '[Prénom Nom]', $T('Directrice de la communication, festival', 'Communications director, festival')],
        ];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Studio créatif indépendant : identité de marque, direction artistique, sites web et motion design pour les marques qui veulent qu’on s’en souvienne.', 'Independent creative studio: brand identity, art direction, websites and motion design for brands that want to be remembered.'),
            'sections' => [
                L::heroGiant($theme, [
                    'tone' => 'white',
                    'eyebrow' => $T('Studio de design indépendant', 'Independent design studio'),
                    'title' => $T('Nous dessinons des marques', 'We design brands that feel'),
                    'words' => $T("audacieuses\nsincères\nmémorables\nvivantes", "bold\nhonest\nmemorable\nalive"),
                    'text' => $T('Identité, sites, motion : une petite équipe de designers et de développeurs qui transforme une idée claire en un système visuel complet.', 'Identity, websites, motion: a small team of designers and developers turning one clear idea into a complete visual system.'),
                    'buttons' => [[$T('Voir les projets', 'See our work'), $work], [$T('Démarrer un projet', 'Start a project'), $contact]],
                    'photo' => ['agence-studio-accueil', 'palette', $T('Designers examinant de grandes affiches de marque épinglées au mur d’un studio lumineux', 'Designers reviewing large brand posters pinned to the wall of a bright studio')],
                ]),
                L::marquee($theme, ['tone' => 'dark', 'style' => 'outline', 'items' => [
                    $T('Identité de marque', 'Brand identity'), $T('Direction artistique', 'Art direction'), $T('Sites web', 'Websites'), 'Motion design', 'Packaging', $T('Typographie', 'Typography'), $T('Édition', 'Editorial design'),
                ]]),
                L::caseStudies($theme, ['eyebrow' => $T('Projets choisis', 'Selected work'), 'title' => $T('Trois histoires récentes', 'Three recent stories'), 'intro' => $T('Chaque projet commence par une question simple : que doit-on ressentir en voyant la marque ?', 'Every project starts with a simple question: what should people feel when they see the brand?'), 'more' => $T('Tous les projets', 'All projects'), 'items' => $caseItems]),
                L::statement($theme, ['bg' => 'light', 'eyebrow' => $T('Manifeste', 'Manifesto'),
                    'before' => $T('Une marque forte tient en', 'A strong brand comes down to'), 'highlight' => $T('une idée simple', 'one simple idea'), 'after' => $T('défendue jusqu’au dernier pixel.', 'defended down to the last pixel.'),
                    'text' => $T('Nous préférons trois décisions justes à trente propositions. Moins de déclinaisons inutiles, plus de cohérence : c’est ce qui rend une marque reconnaissable de loin.', 'We prefer three right decisions to thirty options. Fewer pointless variations, more consistency: that is what makes a brand recognizable from afar.'),
                    'buttons' => [[$T('Découvrir le studio', 'Meet the studio'), $studio]]]),
                L::imageAccordion($theme, ['bg' => 'dark', 'eyebrow' => $T('Expertises', 'Capabilities'), 'title' => $T('Cinq savoir-faire, un seul regard', 'Five crafts, one point of view'), 'items' => [
                    ['agence-studio-expertise-identite', 'pen-tool', $T('Planche de logos et nuancier de couleurs étalés sur une table de travail', 'Logo sketches and color swatches spread on a worktable'), $T('Identité de marque', 'Brand identity'), $T('Plateforme de marque, logotype, typographies, couleurs et charte complète.', 'Brand platform, wordmark, typefaces, colors and complete guidelines.'), $capabilities],
                    ['agence-studio-expertise-web', 'layout-template', $T('Maquettes d’interface imprimées et annotées à côté d’un ordinateur', 'Printed and annotated interface mockups next to a computer'), $T('Sites et produits', 'Websites and products'), $T('Design d’interface, design system et développement de sites rapides.', 'Interface design, design systems and fast website development.'), $capabilities],
                    ['agence-studio-expertise-motion', 'film', $T('Écran de logiciel d’animation montrant une courbe de mouvement', 'Animation software screen showing a motion curve'), 'Motion design', $T('Logos animés, génériques, vidéos pour les réseaux et les écrans.', 'Animated logos, title sequences, videos for social media and screens.'), $capabilities],
                    ['agence-studio-expertise-packaging', 'package', $T('Boîtes et flacons aux couleurs d’une marque alignés sur une étagère', 'Branded boxes and bottles lined up on a shelf'), $T('Packaging et édition', 'Packaging and print'), $T('Emballages, étiquettes, rapports annuels et livres de marque.', 'Packaging, labels, annual reports and brand books.'), $capabilities],
                    ['agence-studio-expertise-direction', 'camera', $T('Photographe dirigeant un shooting de produits sur fond coloré', 'Photographer directing a product shoot on a colored backdrop'), $T('Direction artistique', 'Art direction'), $T('Shootings, campagnes et univers visuels pour chaque lancement.', 'Photo shoots, campaigns and visual worlds for every launch.'), $capabilities],
                ]]),
                L::statsLine($theme, ['items' => [
                    [12, '', $T('années de studio', 'years in business')],
                    [140, '+', $T('marques dessinées', 'brands designed')],
                    [9, '', $T('designers et développeurs', 'designers and developers')],
                    [18, '', $T('prix de design', 'design awards')],
                ]]),
                L::testimonialSlider($theme, ['eyebrow' => $T('Ils en parlent', 'Kind words'), 'title' => $T('Ce que disent nos clients', 'What our clients say'), 'per_view' => 1, 'items' => $testimonials]),
                L::ctaGiant($theme, ['bg' => 'dark', 'eyebrow' => $T('Un projet ?', 'A project?'), 'title' => $T('Parlons de votre prochaine marque.', 'Let’s talk about your next brand.'), 'email' => 'contact@exemple.org',
                    'buttons' => [[$T('Envoyer un brief', 'Send a brief'), $contact], [$T('Nos formats', 'How we engage'), $offers]]]),
            ]];

        $pages[] = ['key' => 'work', 'slug' => $u('projets', 'work'), 'title' => $T('Projets', 'Work'),
            'description' => $T('Les projets du studio : identités de marque, sites web, motion design, packaging et direction artistique pour des marques de tous secteurs.', 'Studio projects: brand identities, websites, motion design, packaging and art direction for brands across every industry.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Projets', 'Work'), 'title' => $T('Le travail parle mieux que nous.', 'The work speaks louder than we do.'), 'intro' => $T('Une sélection de marques, de sites et de films réalisés ces dernières années, de la jeune entreprise à l’institution culturelle.', 'A selection of brands, websites and films from recent years, from young companies to cultural institutions.')]),
                L::workIndex($theme, ['eyebrow' => $T('Index', 'Index'), 'title' => $T('Tous les projets', 'All projects'), 'items' => [
                    [$T('Torréfaction de quartier', 'Neighborhood coffee roaster'), $T('Identité, packaging', 'Identity, packaging'), '2026'],
                    [$T('Plateforme de location', 'Equipment rental platform'), $T('Site, design system', 'Website, design system'), '2026'],
                    [$T('Festival de musique', 'Music festival'), $T('Motion, identité animée', 'Motion, animated identity'), '2025'],
                    [$T('Cabinet d’architectes', 'Architecture firm'), $T('Identité, site', 'Identity, website'), '2025'],
                    [$T('Marque de cosmétiques', 'Skincare brand'), $T('Packaging, direction artistique', 'Packaging, art direction'), '2025'],
                    [$T('Musée d’histoire naturelle', 'Natural history museum'), $T('Signalétique, édition', 'Wayfinding, print'), '2024'],
                    [$T('Application de mobilité', 'Mobility app'), $T('Design produit', 'Product design'), '2024'],
                    [$T('Brasserie artisanale', 'Craft brewery'), $T('Étiquettes, identité', 'Labels, identity'), '2024'],
                    [$T('Fondation pour l’éducation', 'Education foundation'), $T('Rapport annuel, site', 'Annual report, website'), '2023'],
                    [$T('Studio de danse', 'Dance studio'), $T('Identité, motion', 'Identity, motion'), '2023'],
                ]]),
                L::masonry($theme, ['bg' => 'light', 'eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Détails de projets', 'Project details'), 'filters' => true, 'captions' => true, 'all' => $T('Tout', 'All'), 'photos' => [
                    [...$case1, $T('Identité', 'Identity'), $T('Torréfaction de quartier', 'Neighborhood coffee roaster')],
                    [...$case2, 'Web', $T('Plateforme de location', 'Equipment rental platform')],
                    [...$case3, 'Motion', $T('Festival de musique', 'Music festival')],
                    ['agence-studio-projet-4', 'building-2', $T('Carte de visite et papier à en-tête d’un cabinet d’architectes sur du béton', 'Architecture firm business card and letterhead on a concrete surface'), $T('Identité', 'Identity'), $T('Cabinet d’architectes', 'Architecture firm')],
                    ['agence-studio-projet-5', 'sparkles', $T('Flacons de soin aux étiquettes minimalistes posés sur une pierre claire', 'Skincare bottles with minimalist labels on a pale stone'), 'Packaging', $T('Marque de cosmétiques', 'Skincare brand')],
                    ['agence-studio-projet-6', 'landmark', $T('Panneau de signalétique dans le hall lumineux d’un musée', 'Wayfinding sign in the bright entrance hall of a museum'), $T('Édition', 'Print'), $T('Musée d’histoire naturelle', 'Natural history museum')],
                    ['agence-studio-projet-7', 'smartphone', $T('Main tenant un téléphone affichant une application de mobilité colorée', 'Hand holding a phone showing a colorful mobility app'), 'Web', $T('Application de mobilité', 'Mobility app')],
                    ['agence-studio-projet-8', 'beer', $T('Canettes de bière artisanale aux étiquettes illustrées alignées sur un comptoir', 'Craft beer cans with illustrated labels lined up on a bar counter'), 'Packaging', $T('Brasserie artisanale', 'Craft brewery')],
                    ['agence-studio-projet-9', 'book-open', $T('Rapport annuel imprimé ouvert sur une double page de graphiques', 'Printed annual report open on a spread of charts'), $T('Édition', 'Print'), $T('Fondation pour l’éducation', 'Education foundation')],
                ]]),
                L::marquee($theme, ['tone' => 'accent', 'size' => 44, 'separator' => 'slash', 'items' => [
                    $T('Culture', 'Culture'), $T('Alimentation', 'Food and drink'), $T('Technologie', 'Technology'), $T('Mode et beauté', 'Fashion and beauty'), $T('Architecture', 'Architecture'), $T('Éducation', 'Education'), $T('Musique', 'Music'),
                ]]),
                L::ctaGiant($theme, ['bg' => 'primary', 'title' => $T('Le prochain, c’est le vôtre ?', 'Is yours next?'), 'email' => 'contact@exemple.org', 'buttons' => [[$T('Envoyer un brief', 'Send a brief'), $contact]]]),
            ]];

        $pages[] = ['key' => 'expertise', 'slug' => $u('expertises', 'capabilities'), 'title' => $T('Expertises', 'Capabilities'),
            'description' => $T('Identité de marque, sites et produits numériques, motion design, packaging et direction artistique : ce que le studio conçoit et livre.', 'Brand identity, websites and digital products, motion design, packaging and art direction: what the studio designs and delivers.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Expertises', 'Capabilities'), 'title' => $T('De la stratégie au pixel.', 'From strategy to pixel.'), 'intro' => $T('Six disciplines réunies dans une même équipe, pour que votre marque reste cohérente d’un écran à un emballage.', 'Six disciplines in one team, so your brand stays consistent from a screen to a box.')]),
                L::flipCards($theme, ['eyebrow' => $T('Disciplines', 'Disciplines'), 'title' => $T('Ce que nous faisons, et ce que vous recevez', 'What we do, and what you get'), 'intro' => $T('Survolez une carte pour voir les livrables.', 'Hover over a card to see the deliverables.'), 'items' => [
                    ['compass', $T('Stratégie de marque', 'Brand strategy'), $T('Positionnement, promesse et ton de voix.', 'Positioning, promise and tone of voice.'), $T('Ateliers, plateforme de marque, architecture des gammes et guide éditorial.', 'Workshops, brand platform, product architecture and editorial guide.')],
                    ['pen-tool', $T('Identité visuelle', 'Visual identity'), $T('Logotype, couleurs, typographies.', 'Wordmark, colors, typefaces.'), $T('Logo et variantes, système graphique, iconographie, charte et fichiers sources.', 'Logo and variants, graphic system, iconography, guidelines and source files.')],
                    ['layout-grid', $T('Sites web', 'Websites'), $T('Sites vitrines et éditoriaux rapides.', 'Fast marketing and editorial websites.'), $T('Arborescence, maquettes, prototype, développement, mise en ligne et formation.', 'Sitemap, mockups, prototype, development, launch and training.')],
                    ['layers', $T('Design produit', 'Product design'), $T('Applications et interfaces.', 'Apps and interfaces.'), $T('Recherche utilisateur, parcours, design system documenté et tests.', 'User research, user flows, a documented design system and testing.')],
                    ['film', 'Motion design', $T('La marque en mouvement.', 'Your brand in motion.'), $T('Logo animé, génériques, gabarits vidéo pour les réseaux et les écrans.', 'Animated logo, title sequences, video templates for social media and screens.')],
                    ['package', $T('Packaging et édition', 'Packaging and print'), $T('Ce que l’on touche.', 'What people hold.'), $T('Emballages, étiquettes, livres de marque, rapports et suivi de fabrication.', 'Packaging, labels, brand books, reports and print production.')],
                ]]),
                L::tabs($theme, ['bg' => 'light', 'eyebrow' => $T('Livrables', 'Deliverables'), 'title' => $T('Ce qui est inclus, discipline par discipline', 'What is included, discipline by discipline'),
                    'photo' => ['agence-studio-livrables', 'swatch-book', $T('Livre de charte graphique ouvert sur une page de couleurs, à côté d’échantillons de papier', 'Brand guidelines book open on a color page, next to paper samples')],
                    'items' => [
                        [$T('Identité', 'Identity'), $list($T('Une identité livrée prête à l’emploi, pour vos équipes comme pour vos prestataires.', 'An identity delivered ready to use, for your team and your suppliers alike.'), [$T('Logotype et déclinaisons', 'Wordmark and variants'), $T('Palette, typographies et grille', 'Palette, typefaces and grid'), $T('Charte au format PDF et en ligne', 'Guidelines as a PDF and online'), $T('Gabarits de documents et de réseaux', 'Document and social templates')])],
                        ['Web', $list($T('Un site pensé pour être mis à jour sans nous.', 'A website built to be updated without us.'), [$T('Arborescence et contenus clés', 'Sitemap and key content'), $T('Maquettes ordinateur et mobile', 'Desktop and mobile mockups'), $T('Développement et référencement de base', 'Development and baseline SEO'), $T('Formation de vos équipes', 'Training for your team')])],
                        ['Motion', $list($T('Une grammaire du mouvement réutilisable.', 'A reusable motion language.'), [$T('Logo animé et son', 'Animated logo and sound'), $T('Transitions et principes d’animation', 'Transitions and animation principles'), $T('Gabarits pour les réseaux', 'Social media templates'), $T('Fichiers sources organisés', 'Organized source files')])],
                        ['Packaging', $list($T('Du croquis à la première palette.', 'From sketch to the first pallet.'), [$T('Recherche de formes et de matières', 'Shape and material exploration'), $T('Fichiers d’exécution', 'Print-ready artwork'), $T('Bons à tirer et suivi chez l’imprimeur', 'Proofing and press checks'), $T('Conseils sur les matériaux recyclables', 'Advice on recyclable materials')])],
                    ]]),
                L::overlap($theme, ['bg' => 'white', 'reverse' => true,
                    'photo' => ['agence-studio-atelier', 'users', $T('Designers et développeurs travaillant ensemble autour d’une grande table dans un studio aux murs blancs', 'Designers and developers working together around a large table in a white-walled studio')],
                    'eyebrow' => $T('Une seule équipe', 'One team'), 'title' => $T('Designers et développeurs à la même table', 'Designers and developers at the same table'),
                    'html' => $T('Pas de passage de relais entre une agence de création et une agence technique : ceux qui dessinent votre site sont assis à côté de ceux qui le construisent. Les idées restent intactes jusqu’à la mise en ligne.', 'No hand-off between a creative agency and a tech shop: the people who design your site sit next to those who build it. Ideas stay intact all the way to launch.'),
                    'bullets' => [$T('Un directeur de création référent', 'One lead creative director'), $T('Des prototypes testés avant le développement', 'Prototypes tested before development'), $T('Des fichiers sources qui vous appartiennent', 'Source files that belong to you')],
                    'buttons' => [[$T('Notre méthode', 'Our process'), $process]]]),
                L::photoBand($theme, ['photo' => ['agence-studio-bande', 'lamp', $T('Bureau de studio de design en fin de journée, lampes allumées et affiches au mur', 'Design studio desk at the end of the day, lamps on and posters on the wall')],
                    'title' => $T('Une discipline, ou toutes ?', 'One discipline, or all of them?'), 'text' => $T('Nous intervenons sur une mission précise ou sur toute la marque. Dites-nous où vous en êtes.', 'We take on a single assignment or the whole brand. Tell us where you stand.'),
                    'buttons' => [[$T('Voir nos formats', 'See how we engage'), $offers], [$T('Envoyer un brief', 'Send a brief'), $contact]]]),
            ]];

        $pages[] = ['key' => 'studio', 'slug' => 'studio', 'title' => 'Studio',
            'description' => $T('Le studio : notre manifeste, notre histoire depuis la création, l’équipe de designers et de développeurs, et ce en quoi nous croyons.', 'The studio: our manifesto, our story since day one, our team of designers and developers, and what we believe in.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => 'Studio', 'title' => $T('Petit studio, grandes marques.', 'Small studio, big brands.'), 'intro' => $T('Neuf personnes, un atelier lumineux et une conviction : le bon design se voit autant qu’il se ressent.', 'Nine people, a bright workshop and one belief: good design is as much felt as it is seen.')]),
                L::statement($theme, ['bg' => 'dark', 'eyebrow' => $T('Ce que nous défendons', 'What we stand for'),
                    'before' => $T('Nous ne faisons pas du joli. Nous faisons du', 'We don’t make things pretty. We make them'), 'highlight' => $T('juste', 'right'), 'after' => '.', 'style' => 'underline',
                    'text' => $T('Chaque choix de forme, de couleur ou de mot doit servir la marque et les personnes qui la rencontrent. Le reste, nous le retirons.', 'Every choice of shape, color or word must serve the brand and the people who encounter it. Everything else, we take out.')]),
                M::timeline($theme, ['eyebrow' => $T('Repères', 'Milestones'), 'title' => $T('Douze ans de studio', 'Twelve years of studio life'), 'items' => [
                    ['2014', $T('Deux designers, une table', 'Two designers, one table'), $T('Le studio naît dans un atelier partagé, avec une première identité pour une librairie indépendante.', 'The studio starts in a shared workshop, with a first identity for an independent bookstore.')],
                    ['2017', $T('Le web entre au studio', 'Web joins the studio'), $T('Arrivée des premiers développeurs : nous livrons désormais les sites que nous dessinons.', 'Our first developers join: we now build the websites we design.')],
                    ['2020', $T('Le mouvement', 'Motion'), $T('Création du pôle motion design pour accompagner les marques sur les écrans.', 'We launch a motion design team to bring brands to screens.')],
                    ['2023', $T('Un nouvel atelier', 'A new workshop'), $T('Installation dans un ancien atelier d’imprimerie, avec un espace de prises de vue.', 'We move into a former print shop, with a space for photo shoots.')],
                    ['2026', $T('Des clients sur quatre continents', 'Clients on four continents'), $T('Plus de cent quarante marques dessinées, à distance comme sur place.', 'More than one hundred forty brands designed, remotely and in person.')],
                ]]),
                B::team($theme, ['bg' => 'light', 'eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Les mains derrière les marques', 'The hands behind the brands'), 'items' => [
                    ['[Prénom Nom]', $T('Fondatrice, directrice de création', 'Founder, creative director'), 'agence-studio-equipe-1'],
                    ['[Prénom Nom]', $T('Directeur artistique', 'Art director'), 'agence-studio-equipe-2'],
                    ['[Prénom Nom]', $T('Designer produit', 'Product designer'), 'agence-studio-equipe-3'],
                    ['[Prénom Nom]', $T('Développeur front-end', 'Front-end developer'), 'agence-studio-equipe-4'],
                ]]),
                B::pillars($theme, ['eyebrow' => $T('Nos principes', 'Our principles'), 'title' => $T('Trois règles que nous ne négocions pas', 'Three rules we never bend'), 'items' => [
                    ['scissors', $T('Retirer plutôt qu’ajouter', 'Remove rather than add'), $T('Une marque claire se reconnaît à ce qu’elle n’a pas.', 'A clear brand is known by what it leaves out.')],
                    ['message-circle', $T('Dire ce que l’on pense', 'Say what we think'), $T('Un avis franc vaut mieux qu’une validation polie.', 'An honest opinion beats a polite approval.')],
                    ['key', $T('Vous laisser les clés', 'Hand you the keys'), $T('Fichiers, accès et chartes vous appartiennent, sans dépendance.', 'Files, access and guidelines are yours, with no lock-in.')],
                ]]),
            ]];

        $pages[] = ['key' => 'process', 'slug' => $u('methode', 'process'), 'title' => $T('Méthode', 'Process'),
            'description' => $T('La méthode du studio en cinq temps : immersion, stratégie, exploration, conception et lancement. Délais, échanges et réponses à vos questions.', 'The studio’s five-stage process: immersion, strategy, exploration, design and launch. Timelines, check-ins and answers to your questions.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Méthode', 'Process'), 'title' => $T('Lentement au début. Vite ensuite.', 'Slow at first. Fast after.'), 'intro' => $T('Nous passons du temps à comprendre avant de dessiner. C’est ce qui nous permet ensuite de livrer sans détours.', 'We spend time understanding before we draw. That is what lets us deliver without detours afterwards.')]),
                L::numbered($theme, ['eyebrow' => $T('Cinq temps', 'Five stages'), 'title' => $T('Comment se déroule un projet', 'How a project unfolds'), 'intro' => $T('Un rendez-vous de validation à la fin de chaque étape, jamais de surprise sur la facture.', 'A sign-off meeting at the end of each stage, never a surprise on the invoice.'), 'buttons' => [[$T('Envoyer un brief', 'Send a brief'), $contact]], 'items' => [
                    [$T('Immersion', 'Immersion'), $T('Entretiens avec vos équipes et vos clients, visite des lieux, audit de l’existant et de la concurrence.', 'Interviews with your team and customers, site visits, audit of what exists and of competitors.')],
                    [$T('Stratégie', 'Strategy'), $T('Une idée directrice, un positionnement et un ton de voix, résumés sur une page.', 'One guiding idea, a positioning and a tone of voice, summed up on a single page.')],
                    [$T('Exploration', 'Exploration'), $T('Deux ou trois pistes graphiques contrastées, présentées en situation réelle.', 'Two or three contrasting design routes, shown in real-life settings.')],
                    [$T('Conception', 'Design'), $T('La piste choisie est développée sur tous les supports, testée puis ajustée.', 'The chosen route is rolled out across every touchpoint, tested and refined.')],
                    [$T('Lancement', 'Launch'), $T('Fichiers finaux, charte, mise en ligne, formation de vos équipes et suivi pendant trois mois.', 'Final files, guidelines, launch, team training and three months of follow-up.')],
                ]]),
                L::statsLine($theme, ['bg' => 'light', 'eyebrow' => $T('En moyenne', 'On average'), 'title' => $T('Des délais tenus', 'Deadlines we keep'), 'items' => [
                    [3, $T(' sem.', ' wks'), $T('pour un sprint d’identité', 'for an identity sprint')],
                    [10, $T(' sem.', ' wks'), $T('pour une marque complète', 'for a complete brand')],
                    [12, $T(' sem.', ' wks'), $T('pour un site sur mesure', 'for a custom website')],
                    [2, '', $T('allers-retours par étape', 'rounds of feedback per stage')],
                ]]),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions fréquentes', 'Frequently asked questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Combien de pistes graphiques présentez-vous ?', 'How many design routes do you present?'), $T('Deux ou trois, volontairement différentes. Au-delà, le choix devient une question de goût plutôt que de stratégie.', 'Two or three, deliberately different. Beyond that, the choice becomes a matter of taste rather than strategy.')],
                    [$T('Combien d’allers-retours sont inclus ?', 'How many rounds of feedback are included?'), $T('Deux séries de retours par étape. Des ajustements supplémentaires sont possibles, chiffrés à l’avance.', 'Two rounds of feedback per stage. Additional changes are possible and quoted in advance.')],
                    [$T('Qui sera mon interlocuteur ?', 'Who will I work with?'), $T('Un directeur de création suit votre projet du premier atelier au lancement, avec un chef de projet pour le planning.', 'A creative director follows your project from the first workshop to launch, with a project manager for scheduling.')],
                    [$T('Travaillez-vous à distance ?', 'Do you work remotely?'), $T('Oui : la moitié de nos clients sont dans d’autres pays. Les ateliers se tiennent en visioconférence sur un tableau partagé.', 'Yes: half of our clients are in other countries. Workshops run over video calls on a shared whiteboard.')],
                    [$T('À qui appartiennent les créations ?', 'Who owns the work?'), $T('À vous, une fois le projet réglé : droits d’exploitation cédés et fichiers sources remis.', 'You do, once the project is paid: usage rights are transferred and source files handed over.')],
                    [$T('Pouvez-vous reprendre une identité existante ?', 'Can you evolve an existing identity?'), $T('Oui. Une évolution respecte souvent mieux l’histoire d’une marque qu’une rupture complète.', 'Yes. An evolution often respects a brand’s history better than a complete break.')],
                ]]),
                L::ctaGiant($theme, ['bg' => 'accent', 'title' => $T('On commence par un café ?', 'Shall we start with a coffee?'), 'email' => 'contact@exemple.org']),
            ]];

        $pages[] = ['key' => 'offers', 'slug' => $u('offres', 'engagements'), 'title' => $T('Offres', 'Engagements'),
            'description' => $T('Formats d’engagement du studio et prix indicatifs : sprint d’identité, marque complète, studio partenaire au mois, et missions à la carte.', 'Studio engagement formats and indicative prices: identity sprint, complete brand, monthly studio partnership and à la carte projects.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Offres', 'Engagements'), 'title' => $T('Trois façons de travailler ensemble.', 'Three ways to work together.'), 'intro' => $T('Des formats clairs et des prix indicatifs : le devis final dépend de l’étendue du projet, jamais de votre impatience.', 'Clear formats and indicative prices: the final quote depends on project scope, never on how urgent you are.')]),
                B::pricing($theme, ['url' => $contact, 'bg' => 'white', 'items' => [
                    [$T('Sprint d’identité', 'Identity sprint'), $T('6 500', '7,000'), $cur, $T('/ projet', '/ project'), $T('Pour les jeunes marques qui doivent se lancer vite.', 'For young brands that need to launch fast.'), [$T('Atelier de positionnement', 'Positioning workshop'), $T('Logotype et palette', 'Wordmark and palette'), $T('Mini-charte de 12 pages', '12-page mini guidelines'), $T('3 semaines', '3 weeks'), '-'.$T('Site web', 'Website')], $T('Réserver un sprint', 'Book a sprint')],
                    [$T('Marque complète', 'Complete brand'), $T('18 000', '19,500'), $cur, $T('/ projet', '/ project'), $T('Stratégie, identité et premiers supports, réunis.', 'Strategy, identity and first touchpoints, together.'), [$T('Plateforme de marque', 'Brand platform'), $T('Identité visuelle complète', 'Complete visual identity'), $T('Site vitrine jusqu’à 8 pages', 'Website up to 8 pages'), $T('Logo animé', 'Animated logo'), $T('10 à 12 semaines', '10 to 12 weeks')], $T('Demander un devis', 'Request a quote'), true, $T('Le plus demandé', 'Most requested')],
                    [$T('Studio partenaire', 'Studio partner'), $T('3 900', '4,200'), $cur, $T('/ mois', '/ month'), $T('Votre équipe design externe, chaque mois.', 'Your external design team, every month.'), [$T('4 jours de studio par mois', '4 studio days a month'), $T('Direction artistique continue', 'Ongoing art direction'), $T('Campagnes, réseaux et édition', 'Campaigns, social and print'), $T('Point hebdomadaire', 'Weekly check-in'), $T('Engagement de 6 mois', '6-month commitment')], $T('En discuter', 'Let’s discuss')],
                ]]),
                M::table($theme, ['bg' => 'light', 'eyebrow' => $T('À la carte', 'À la carte'), 'title' => $T('Missions ponctuelles', 'One-off projects'), 'rows' => [
                    [$T('Mission', 'Project'), $T('Délai', 'Timeline'), $T('À partir de', 'From')],
                    [$T('Logo animé (5 secondes)', 'Animated logo (5 seconds)'), $T('2 semaines', '2 weeks'), $T('1 800 €', '$1,950')],
                    [$T('Packaging d’un produit', 'Packaging for one product'), $T('4 semaines', '4 weeks'), $T('3 200 €', '$3,500')],
                    [$T('Site une page', 'One-page website'), $T('3 semaines', '3 weeks'), $T('4 500 €', '$4,900')],
                    [$T('Direction artistique d’un shooting', 'Art direction for a photo shoot'), $T('1 semaine', '1 week'), $T('1 500 €', '$1,650')],
                    [$T('Rapport annuel (24 pages)', 'Annual report (24 pages)'), $T('5 semaines', '5 weeks'), $T('5 800 €', '$6,300')],
                ], 'note' => $T('Prix indicatifs hors taxes. Devis détaillé sous cinq jours ouvrés après réception du brief.', 'Indicative prices before taxes. Detailed quote within five business days of receiving your brief.')]),
                B::faq($theme, ['eyebrow' => $T('Bon à savoir', 'Good to know'), 'title' => $T('Paiement et conditions', 'Payment and terms'), 'buttons' => [[$T('Poser une question', 'Ask a question'), $contact, 'outline']], 'items' => [
                    [$T('Comment se règle un projet ?', 'How is a project paid?'), $T('30 % à la commande, 40 % à la validation de la piste graphique, 30 % à la livraison. Par carte bancaire, virement ou paiement mobile.', '30% when you sign, 40% when the design route is approved, 30% on delivery. By card, bank transfer or mobile payment.')],
                    [$T('Les frais d’impression sont-ils inclus ?', 'Are printing costs included?'), $T('Non. Nous sollicitons des devis auprès d’imprimeurs de confiance et suivons la fabrication, mais vous les réglez directement.', 'No. We request quotes from trusted printers and oversee production, but you pay them directly.')],
                    [$T('Peut-on arrêter le studio partenaire ?', 'Can we end the studio partnership?'), $T('Après les six premiers mois, le format se résilie avec un mois de préavis.', 'After the first six months, the partnership can be ended with one month’s notice.')],
                ]]),
                B::cta($theme, ['tone' => 'dark', 'title' => $T('Un budget, une échéance ?', 'A budget, a deadline?'), 'text' => $T('Envoyez-nous votre brief : nous vous proposons le format le plus adapté, même si ce n’est pas le plus cher.', 'Send us your brief: we will suggest the best-fitting format, even if it is not the most expensive one.'),
                    'buttons' => [[$T('Envoyer un brief', 'Send a brief'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => 'journal', 'title' => 'Journal',
            'description' => $T('Le journal du studio : coulisses de projets, réflexions sur l’identité de marque, la typographie et le design de sites web.', 'The studio journal: behind-the-scenes stories, thoughts on brand identity, typography and website design.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => 'Journal', 'title' => $T('Notes d’atelier.', 'Notes from the workshop.'), 'intro' => $T('Ce que nous apprenons en dessinant : méthodes, coulisses et convictions.', 'What we learn while designing: methods, backstories and convictions.')]),
                M::terms($theme, ['taxonomy' => 'category', 'layout' => 'inline']),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                L::statement($theme, ['bg' => 'dark', 'before' => $T('Un sujet que vous aimeriez', 'A topic you would like us'), 'highlight' => $T('nous voir traiter', 'to write about'), 'after' => ' ?',
                    'buttons' => [[$T('Écrire au studio', 'Write to the studio'), $contact]]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Envoyez votre brief au studio : objectifs, budget et délai. Réponse sous deux jours ouvrés avec une proposition de rendez-vous.', 'Send your brief to the studio: goals, budget and timeline. Reply within two business days with a proposed meeting.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => 'Contact', 'title' => $T('Racontez-nous tout.', 'Tell us everything.'), 'intro' => $T('Quelques lignes suffisent pour commencer. Nous revenons vers vous sous deux jours ouvrés.', 'A few lines are enough to start. We get back to you within two business days.')]),
                L::formSection($theme, ['anchor' => 'brief', 'eyebrow' => 'Brief', 'title' => $T('Votre projet en six questions', 'Your project in six questions'), 'intro' => $T('Plus le brief est précis, plus notre première proposition le sera aussi.', 'The more precise your brief, the more precise our first proposal.'),
                    'items' => [
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ],
                    'form_name' => $T('Brief de projet', 'Project brief'), 'form_title' => $T('Envoyer un brief', 'Send a brief'),
                    'fields' => [
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true, '50'],
                        ['text', $T('Société ou organisation', 'Company or organization'), 'societe', false, '100'],
                        ['select', $T('Budget', 'Budget'), 'budget', true, '50', [$T('Moins de 5 000 €', 'Under $5,000'), $T('5 000 à 15 000 €', '$5,000 to $15,000'), $T('15 000 à 40 000 €', '$15,000 to $40,000'), $T('Plus de 40 000 €', 'Over $40,000'), $T('Je ne sais pas encore', 'Not sure yet')]],
                        ['select', $T('Délai souhaité', 'Desired timeline'), 'delai', false, '50', [$T('Moins d’un mois', 'Under a month'), $T('1 à 3 mois', '1 to 3 months'), $T('3 à 6 mois', '3 to 6 months'), $T('Pas de date fixe', 'No fixed date')]],
                        ['textarea', $T('Votre projet', 'Your project'), 'message', true, '100', null, $T('Votre activité, ce que vous voulez changer, vos échéances…', 'Your business, what you want to change, your deadlines…')],
                    ],
                    'button' => $T('Envoyer mon brief', 'Send my brief'), 'success' => $T('Merci ! Votre brief est bien arrivé, nous revenons vers vous sous deux jours ouvrés.', 'Thank you! Your brief has arrived; we will get back to you within two business days.')]),
                L::hours($theme, ['photo' => ['agence-studio-lieu', 'door-open', $T('Entrée vitrée d’un studio de design aménagé dans un ancien atelier', 'Glass entrance of a design studio set in a former workshop')],
                    'eyebrow' => $T('Le studio', 'The studio'), 'title' => $T('Passer nous voir', 'Drop by'),
                    'hours' => [[$T('Lundi – jeudi', 'Monday – Thursday'), $T('9 h – 18 h 30', '9 am – 6:30 pm')], [$T('Vendredi', 'Friday'), $T('9 h – 17 h', '9 am – 5 pm')], [$T('Samedi – dimanche', 'Saturday – Sunday'), $T('Fermé', 'Closed')]],
                    'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['coffee', $T('Sur rendez-vous, café offert', 'By appointment, coffee on us')]]]),
                L::hotspots($theme, ['bg' => 'light', 'eyebrow' => $T('À distance', 'Remote'), 'title' => $T('Des clients sur quatre continents', 'Clients on four continents'), 'intro' => $T('Ateliers en visioconférence, fichiers partagés et rendez-vous calés sur votre fuseau horaire.', 'Video workshops, shared files and meetings scheduled in your time zone.'),
                    'photo' => ['agence-studio-carte', 'globe', $T('Carte du monde stylisée sur fond clair', 'Stylized world map on a light background')],
                    'spots' => [
                        [47, 30, $T('Europe de l’Ouest', 'Western Europe'), $T('Identités et sites pour la culture et l’alimentation.', 'Identities and websites for culture and food brands.')],
                        [24, 36, $T('Amérique du Nord', 'North America'), $T('Design produit pour des jeunes entreprises.', 'Product design for startups.')],
                        [57, 58, $T('Afrique de l’Est', 'East Africa'), $T('Marques et packaging pour l’agroalimentaire.', 'Brands and packaging for food producers.')],
                        [78, 54, $T('Asie du Sud-Est', 'Southeast Asia'), $T('Motion design et campagnes pour la mode.', 'Motion design and campaigns for fashion.')],
                    ]]),
            ]];

        $blogData = [
            'base' => 'journal',
            'title' => 'Journal',
            'categories' => ['identite' => $T('Identité', 'Identity'), 'web' => $T('Web et produit', 'Web and product'), 'atelier' => $T('Atelier', 'Workshop')],
            'posts' => [
                ['key' => 'logo', 'slug' => $u('un-logo-ne-suffit-pas', 'a-logo-is-not-enough'), 'category' => 'identite', 'tags' => [$T('Méthode', 'Method')],
                    'title' => $T('Un logo ne suffit pas à faire une marque', 'A logo is not enough to make a brand'),
                    'excerpt' => $T('Couleurs, typographies, ton, photographie : pourquoi le système compte plus que le symbole.', 'Colors, typefaces, tone, photography: why the system matters more than the symbol.'),
                    'photo' => ['agence-studio-article-1', 'pen-tool', $T('Croquis de logos au crayon dans un carnet ouvert à côté d’une tasse', 'Pencil logo sketches in an open notebook next to a mug')],
                    'heading' => $T('Penser en système', 'Thinking in systems'),
                    'body' => [
                        $T('On demande souvent au studio « un logo ». C’est rarement ce dont une marque a besoin en premier : un symbole isolé ne dit pas comment parler, quelles photos choisir ni comment composer une affiche.', 'The studio is often asked for “a logo.” It is rarely what a brand needs first: a standalone symbol does not say how to speak, which photos to choose or how to lay out a poster.'),
                        $T('Une identité solide est un ensemble de règles simples : deux typographies, une palette resserrée, une grille, une manière de cadrer les images. Appliquées partout, elles rendent la marque reconnaissable même sans logo.', 'A strong identity is a set of simple rules: two typefaces, a tight palette, a grid, a way of framing images. Applied everywhere, they make the brand recognizable even without the logo.'),
                        $T('Commencez par ces règles ; le logo viendra les signer.', 'Start with those rules; the logo will come to sign them.'),
                    ]],
                ['key' => 'typo', 'slug' => $u('choisir-une-typographie', 'choosing-a-typeface'), 'category' => 'identite', 'tags' => [$T('Typographie', 'Typography')],
                    'title' => $T('Choisir une typographie sans se tromper', 'Choosing a typeface without regrets'),
                    'excerpt' => $T('Lisibilité, licences, graisses disponibles : nos critères avant de tomber amoureux d’une police.', 'Legibility, licensing, available weights: our checklist before falling for a font.'),
                    'photo' => ['agence-studio-article-2', 'type', $T('Caractères typographiques en bois rangés dans une casse d’imprimerie', 'Wooden letterpress type arranged in a printer’s case')],
                    'quote' => $T('« Une police se choisit en petit corps, jamais en titre. »', '“Choose a typeface at small sizes, never at headline size.”'),
                    'body' => [
                        $T('Une typographie de titre spectaculaire ne sert à rien si le texte courant devient illisible sur un téléphone. Nous testons toujours une police dans un paragraphe réel avant de la retenir.', 'A spectacular headline typeface is useless if body copy becomes unreadable on a phone. We always test a font in a real paragraph before choosing it.'),
                        $T('Vérifiez aussi la licence : l’usage sur le web, dans une application ou en vidéo n’est pas toujours inclus.', 'Check the license too: use on the web, in an app or in video is not always included.'),
                        $T('Enfin, préférez une famille avec plusieurs graisses : elle vous évitera d’ajouter une troisième police plus tard.', 'Finally, prefer a family with several weights: it will save you from adding a third font later.'),
                    ]],
                ['key' => 'atelier', 'slug' => $u('dans-l-atelier', 'inside-the-workshop'), 'category' => 'atelier', 'tags' => [$T('Coulisses', 'Behind the scenes')],
                    'title' => $T('Une semaine dans l’atelier', 'A week inside the workshop'),
                    'excerpt' => $T('Atelier client, tests d’impression et revue du vendredi : à quoi ressemble une semaine au studio.', 'Client workshop, print tests and the Friday review: what a week at the studio looks like.'),
                    'photo' => ['agence-studio-article-3', 'printer', $T('Épreuves d’impression étalées sur une table lumineuse pendant une revue d’équipe', 'Print proofs spread on a light table during a team review')],
                    'heading' => $T('La revue du vendredi', 'The Friday review'),
                    'body' => [
                        $T('Le lundi, chaque projet en cours tient en une ligne au tableau : où il en est, ce qui bloque, qui décide.', 'On Monday, every active project fits on one line of the board: where it stands, what is blocking it, who decides.'),
                        $T('En milieu de semaine, les maquettes quittent l’écran : nous imprimons, découpons, collons au mur. Beaucoup d’erreurs ne se voient qu’en vrai.', 'Midweek, mockups leave the screen: we print, cut and pin them to the wall. Many mistakes only show up in real life.'),
                        $T('Le vendredi, toute l’équipe critique le travail des autres pendant une heure. C’est notre meilleur outil de qualité.', 'On Friday, the whole team critiques each other’s work for an hour. It is our best quality tool.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Projets', 'Work'), 'url' => $work],
                    ['label' => $T('Expertises', 'Capabilities'), 'url' => $capabilities],
                    ['label' => 'Studio', 'url' => $studio],
                    ['label' => $T('Méthode', 'Process'), 'url' => $process],
                    ['label' => $T('Offres', 'Engagements'), 'url' => $offers],
                    ['label' => 'Journal', 'url' => $journal],
                ],
                'cta_label' => $T('Envoyer un brief', 'Send a brief'),
                'cta_url' => $contact,
                'footer_text' => $T('Studio créatif indépendant : identité de marque, sites web, motion design et packaging, pensés comme un seul système.', 'Independent creative studio: brand identity, websites, motion design and packaging, designed as one system.'),
                'footer_links' => [
                    ['label' => $T('Projets', 'Work'), 'url' => $work],
                    ['label' => $T('Offres', 'Engagements'), 'url' => $offers],
                    ['label' => 'Journal', 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
