<?php

/*
 * Pack « Rénovation intérieure et menuiserie » (secteur Artisans et BTP) : 8 pages,
 * en français et en anglais. Esprit « portfolio de chantiers » : mosaïque de photos
 * en accueil, avant/après à curseur, galerie filtrable par métier, études de cas,
 * devis détaillé en ligne et zone d'intervention. Cuisines, salles de bains, sols,
 * cloisons et menuiserie sur mesure. Les textes sont des exemples réalistes à
 * personnaliser ; les liens internes sont écrits sans préfixe de langue.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Artisans et BTP', 'en' => 'Trades and construction'],
        'icon' => 'hammer',
        'keywords' => ['rénovation', 'rénovation intérieure', 'menuiserie', 'menuisier', 'cuisine', 'salle de bain', 'agencement', 'parquet', 'carrelage', 'travaux', 'artisan', 'devis', 'renovation', 'interior renovation', 'carpentry', 'carpenter', 'kitchen remodel', 'bathroom remodel', 'cabinetry', 'flooring', 'contractor', 'home improvement'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $renovation = '/renovation';
        $carpentry = $u('/menuiserie', '/carpentry');
        $projects = $u('/realisations', '/projects');
        $quote = $u('/devis', '/quote');
        $company = $u('/entreprise', '/about-us');
        $advice = $u('/conseils', '/advice');
        $contact = '/contact';
        $p = 'artisan-renovation-';

        // Photos partagées entre plusieurs pages (même emplacement, même texte alternatif).
        $ph = [
            'kitchen' => [$p.'accueil-cuisine', 'chef-hat', $T('Cuisine rénovée lumineuse avec îlot en bois clair, crédence blanche et suspensions', 'Bright renovated kitchen with a light wood island, white backsplash and pendant lights')],
            'carpenter' => [$p.'accueil-menuisier', 'hammer', $T('Menuisier ponçant une planche de chêne sur un établi dans son atelier', 'Carpenter sanding an oak board on a workbench in his workshop')],
            'bath' => [$p.'accueil-salle-de-bain', 'droplet', $T('Salle de bain moderne avec douche à l’italienne et carrelage grand format', 'Modern bathroom with a walk-in shower and large-format tiles')],
            'team' => [$p.'entreprise', 'users', $T('Équipe d’artisans en tenue de travail discutant d’un plan dans une maison en travaux', 'Team of tradespeople in work clothes discussing a plan inside a house under renovation')],
        ];
        $gallery = [
            [$p.'galerie-1', 'chef-hat', $T('Cuisine en U avec façades vert sauge et plan de travail en bois massif', 'U-shaped kitchen with sage green cabinets and a solid wood countertop'), $T('Cuisine', 'Kitchen'), $T('Cuisine sur mesure, façades laquées', 'Custom kitchen, lacquered fronts')],
            [$p.'galerie-2', 'chef-hat', $T('Cuisine ouverte sur le séjour avec îlot central et tabourets hauts', 'Kitchen open to the living room with a central island and bar stools'), $T('Cuisine', 'Kitchen'), $T('Cuisine ouverte avec îlot', 'Open kitchen with island')],
            [$p.'galerie-3', 'chef-hat', $T('Petite cuisine optimisée avec étagères ouvertes et carreaux de ciment', 'Compact kitchen with open shelving and cement tiles'), $T('Cuisine', 'Kitchen'), $T('Petite cuisine optimisée', 'Space-saving small kitchen')],
            [$p.'galerie-4', 'droplet', $T('Salle de bain avec vasque en pierre, meuble en chêne et miroir rond', 'Bathroom with a stone basin, oak vanity and round mirror'), $T('Salle de bain', 'Bathroom'), $T('Meuble vasque en chêne', 'Oak vanity unit')],
            [$p.'galerie-5', 'droplet', $T('Douche à l’italienne avec paroi vitrée et faïence zellige verte', 'Walk-in shower with a glass panel and green zellige tiles'), $T('Salle de bain', 'Bathroom'), $T('Douche à l’italienne', 'Walk-in shower')],
            [$p.'galerie-6', 'droplet', $T('Baignoire îlot blanche dans une salle de bain aux murs en béton ciré', 'White freestanding bathtub in a bathroom with polished plaster walls'), $T('Salle de bain', 'Bathroom'), $T('Baignoire îlot et béton ciré', 'Freestanding tub and polished plaster')],
            [$p.'galerie-7', 'hammer', $T('Escalier en bois massif avec garde-corps à barreaux fins dans une maison', 'Solid wood staircase with a slim-spindle railing in a house'), $T('Menuiserie', 'Carpentry'), $T('Escalier en chêne massif', 'Solid oak staircase')],
            [$p.'galerie-8', 'hammer', $T('Dressing sur mesure en bois clair sous une pente de toit', 'Custom light wood walk-in closet under a sloped ceiling'), $T('Menuiserie', 'Carpentry'), $T('Dressing sous combles', 'Attic walk-in closet')],
            [$p.'galerie-9', 'hammer', $T('Bibliothèque murale en bois intégrée autour d’une fenêtre', 'Built-in wooden bookcase framing a window'), $T('Menuiserie', 'Carpentry'), $T('Bibliothèque intégrée', 'Built-in bookcase')],
        ];
        $filters = ['filters' => true, 'all' => $T('Tous les chantiers', 'All projects')];

        $trades = [
            [$p.'metier-cuisine', 'chef-hat', $T('Cuisines', 'Kitchens'), $T('Conception, dépose de l’existant, plomberie, électricité et pose de cuisines équipées ou sur mesure.', 'Design, removal, plumbing, electrical and installation of fitted or custom kitchens.'), $renovation],
            [$p.'metier-salle-de-bain', 'droplet', $T('Salles de bain', 'Bathrooms'), $T('Douche à l’italienne, baignoire, faïence, meuble vasque et accessibilité pour les seniors.', 'Walk-in showers, tubs, tiling, vanity units and accessible bathrooms for seniors.'), $renovation],
            [$p.'metier-menuiserie', 'hammer', $T('Menuiserie sur mesure', 'Custom carpentry'), $T('Dressings, bibliothèques, escaliers et placards fabriqués dans notre atelier.', 'Closets, bookcases, staircases and cabinets built in our own workshop.'), $carpentry],
            [$p.'metier-sols', 'layers', $T('Sols et parquets', 'Floors and hardwood'), $T('Parquet massif ou contrecollé, carrelage, ponçage et vitrification de parquets anciens.', 'Solid or engineered hardwood, tile, sanding and refinishing of old floors.'), $renovation],
            [$p.'metier-peinture', 'paintbrush', $T('Peinture et finitions', 'Painting and finishes'), $T('Préparation des supports, enduits, peinture, papier peint et boiseries.', 'Surface prep, skim coating, painting, wallpaper and trim work.'), $renovation],
            [$p.'metier-cloisons', 'layout-grid', $T('Cloisons et isolation', 'Partitions and insulation'), $T('Redistribution des pièces, plâtrerie, faux plafonds et isolation phonique ou thermique.', 'Room layout changes, drywall, drop ceilings, and sound or thermal insulation.'), $renovation],
        ];
        $reviews = [
            [$T('Cuisine livrée en trois semaines comme prévu, chantier propre chaque soir. Le chef d’équipe nous envoyait une photo de l’avancement tous les jours.', 'Kitchen delivered in three weeks as planned, site cleaned every evening. The crew lead sent us a progress photo every day.'), '[Prénom Nom]', $T('Rénovation de cuisine', 'Kitchen remodel')],
            [$T('Notre salle de bain des années 80 est méconnaissable. Le devis était détaillé ligne par ligne, et il n’a pas bougé d’un euro.', 'Our 1980s bathroom is unrecognizable. The quote was itemized line by line, and it didn’t change by a single dollar.'), '[Prénom Nom]', $T('Salle de bain complète', 'Full bathroom remodel')],
            [$T('Le dressing sous la pente du toit a été dessiné au millimètre. On gagne enfin de la place dans la chambre.', 'The closet under the sloped ceiling was designed to the millimeter. We finally have room to breathe in the bedroom.'), '[Prénom Nom]', $T('Menuiserie sur mesure', 'Custom carpentry')],
            [$T('Appartement entier rénové pendant notre déménagement : un seul interlocuteur pour tous les corps de métier, c’est un vrai soulagement.', 'Whole apartment renovated while we were moving: one point of contact for every trade is a real relief.'), '[Prénom Nom]', $T('Rénovation complète', 'Whole-home renovation')],
        ];
        $zoneList = ['[Ville 1]', '[Ville 2]', '[Ville 3]', '[Ville 4]', '[Quartier nord]', '[Quartier sud]', '[Quartier est]', '[Commune voisine 1]', '[Commune voisine 2]', '[Commune voisine 3]'];
        $cta = ['title' => $T('Votre projet mérite un devis précis', 'Your project deserves a precise quote'), 'text' => $T('Décrivez vos travaux en deux minutes : visite technique offerte et devis détaillé sous 48 heures.', 'Describe your project in two minutes: free on-site visit and itemized quote within 48 hours.'),
            'buttons' => [[$T('Demander un devis', 'Request a quote'), $quote, 'accent'], [$T('Voir les réalisations', 'See our projects'), $projects, 'outline-light']]];

        $pages = [];

        // ─── Accueil ────────────────────────────────────────────────────
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Rénovation intérieure et menuiserie sur mesure : cuisines, salles de bain, sols, dressings. Avant/après, réalisations et devis détaillé sous 48 h.', 'Interior renovation and custom carpentry: kitchens, bathrooms, floors and closets. Before and after photos, projects and itemized quotes in 48 hours.'),
            'sections' => [
                L::heroMosaic($theme, [
                    'eyebrow' => $T('Rénovation intérieure et menuiserie', 'Interior renovation and carpentry'),
                    'title' => $T('Des intérieurs transformés, des chantiers tenus', 'Homes transformed, projects delivered on time'),
                    'text' => $T('Cuisines, salles de bain, sols et agencements sur mesure : une seule équipe, du premier croquis au dernier coup de pinceau, avec un planning et un prix tenus.', 'Kitchens, bathrooms, floors and custom built-ins: one team from the first sketch to the final coat of paint, on schedule and on budget.'),
                    'buttons' => [[$T('Demander un devis', 'Request a quote'), $quote], [$T('Nos réalisations', 'Our projects'), $projects]],
                    'badges' => [['star', $T('4,9/5 de nos clients', 'Rated 4.9/5 by clients')], ['shield-check', $T('Garantie décennale', '10-year warranty')], ['timer', $T('Devis sous 48 h', 'Quote within 48 hours')]],
                    'photos' => [$ph['kitchen'], $ph['carpenter'], $ph['bath']],
                ]),
                L::statsLine($theme, ['items' => [
                    [18, $T(' ans', ' yrs'), $T('de métier dans la rénovation', 'in the renovation trade')],
                    [640, '+', $T('chantiers livrés', 'projects delivered')],
                    [96, ' %', $T('livrés dans les délais', 'delivered on time')],
                    [48, ' h', $T('pour recevoir votre devis', 'to receive your quote')],
                ]]),
                L::beforeAfter($theme, [
                    'eyebrow' => $T('Avant / après', 'Before / after'),
                    'title' => $T('Faites glisser le curseur', 'Drag the slider'),
                    'intro' => $T('Deux chantiers récents, photographiés au même endroit avant les travaux et le jour de la livraison.', 'Two recent projects, photographed from the same spot before work began and on handover day.'),
                    'before' => $T('Avant', 'Before'), 'after' => $T('Après', 'After'),
                    'items' => [
                        [$p.'avant-1', $p.'apres-1', 'chef-hat', $T('Cuisine fermée et vieillissante transformée en cuisine ouverte avec îlot', 'Dated closed-off kitchen turned into an open kitchen with an island'), $T('Cuisine de 14 m², ouverte sur le séjour', '150 sq ft kitchen opened to the living room'), $T('Cloison abattue, réseaux refaits, cuisine sur mesure et parquet continu : cinq semaines de travaux.', 'Wall removed, plumbing and wiring redone, custom kitchen and continuous flooring: five weeks of work.')],
                        [$p.'avant-2', $p.'apres-2', 'droplet', $T('Salle de bain avec baignoire ancienne transformée en salle d’eau avec douche à l’italienne', 'Bathroom with an old tub turned into a shower room with a walk-in shower'), $T('Salle de bain accessible', 'Accessible bathroom'), $T('Baignoire remplacée par une douche de plain-pied, barre d’appui et sol antidérapant.', 'Tub replaced by a curbless shower, grab bar and slip-resistant flooring.')],
                    ],
                ]),
                B::cards($theme, ['eyebrow' => $T('Nos métiers', 'What we do'), 'title' => $T('Tous les corps de métier sous un même toit', 'Every trade under one roof'), 'more' => $T('En savoir plus', 'Learn more'), 'items' => $trades]),
                B::steps($theme, ['eyebrow' => $T('Comment ça se passe', 'How it works'), 'title' => $T('Un chantier sans mauvaise surprise', 'A project with no bad surprises'), 'bg' => 'light', 'items' => [
                    [$T('Visite technique', 'On-site visit'), $T('Nous mesurons, vérifions les réseaux et écoutons vos envies, gratuitement.', 'We measure, check plumbing and wiring, and listen to your ideas, free of charge.')],
                    [$T('Devis détaillé', 'Itemized quote'), $T('Chaque poste chiffré, avec plans et choix de matériaux, sous 48 heures.', 'Every line item priced, with plans and material choices, within 48 hours.')],
                    [$T('Chantier suivi', 'Managed project'), $T('Un chef d’équipe unique, un planning partagé et une photo par jour.', 'One crew lead, a shared schedule and a daily progress photo.')],
                    [$T('Réception', 'Handover'), $T('Visite de fin de travaux, réserves levées et garanties remises par écrit.', 'Final walkthrough, punch list completed and warranties handed over in writing.')],
                ]]),
                L::masonry($theme, $filters + [
                    'eyebrow' => $T('Portfolio', 'Portfolio'),
                    'title' => $T('Nos derniers chantiers', 'Our latest projects'),
                    'photos' => array_slice($gallery, 0, 8),
                ]),
                L::testimonialSlider($theme, ['eyebrow' => $T('Avis clients', 'Client reviews'), 'title' => $T('Ils nous ont ouvert leur porte', 'They opened their doors to us'), 'items' => $reviews]),
                L::zones($theme, [
                    'eyebrow' => $T('Zone d’intervention', 'Service area'),
                    'title' => $T('Nous intervenons près de chez vous', 'We work near you'),
                    'intro' => $T('Notre atelier et nos équipes rayonnent autour de [Ville 1]. Au-delà, contactez-nous : nous étudions chaque projet.', 'Our workshop and crews cover the area around [City 1]. Farther out? Contact us: we look at every project.'),
                    'radius' => [30, ' km', $T('autour de notre atelier', 'around our workshop')],
                    'note' => $T('Visite technique gratuite dans toute la zone.', 'Free on-site visit anywhere in the area.'),
                    'zones' => $zoneList,
                    'buttons' => [[$T('Demander une visite', 'Book a visit'), $quote]],
                ]),
            ]];

        // ─── Rénovation ─────────────────────────────────────────────────
        $pages[] = ['key' => 'renovation', 'slug' => 'renovation', 'title' => $T('Rénovation', 'Renovation'),
            'description' => $T('Rénovation de cuisines, salles de bain, sols, peintures et cloisons : un seul interlocuteur, des prix indicatifs au m² et des garanties écrites.', 'Kitchen, bathroom, flooring, painting and partition renovation: one point of contact, guide prices per square foot and written warranties.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Rénovation intérieure', 'Interior renovation'), 'title' => $T('Une pièce ou toute la maison', 'One room or the whole house'), 'intro' => $T('Nous coordonnons tous les corps de métier : démolition, plomberie, électricité, plâtrerie, sols et finitions.', 'We coordinate every trade: demolition, plumbing, electrical, drywall, flooring and finishes.')]),
                L::numbered($theme, [
                    'eyebrow' => $T('Nos prestations', 'Our services'),
                    'title' => $T('Ce que nous rénovons', 'What we renovate'),
                    'intro' => $T('Chaque prestation peut être commandée seule ou intégrée à une rénovation complète.', 'Each service can be ordered on its own or as part of a full renovation.'),
                    'buttons' => [[$T('Demander un devis', 'Request a quote'), $quote]],
                    'items' => [
                        [$T('Cuisines', 'Kitchens'), $T('Plans 3D, dépose, reprise des réseaux, pose des meubles, plan de travail et électroménager encastré.', '3D plans, removal, new plumbing and wiring, cabinet installation, countertops and built-in appliances.')],
                        [$T('Salles de bain', 'Bathrooms'), $T('Douche à l’italienne, étanchéité sous carrelage, faïence, meuble vasque, sèche-serviettes et ventilation.', 'Walk-in showers, waterproofing under tile, wall tiling, vanity units, towel warmers and ventilation.')],
                        [$T('Sols', 'Floors'), $T('Parquet massif ou contrecollé, carrelage, sol vinyle, ragréage et rénovation de parquets anciens.', 'Solid or engineered hardwood, tile, vinyl plank, leveling and refinishing of old hardwood.')],
                        [$T('Murs et plafonds', 'Walls and ceilings'), $T('Cloisons, faux plafonds, isolation phonique, enduits et peinture finition soignée.', 'Partitions, drop ceilings, soundproofing, skim coating and fine-finish painting.')],
                        [$T('Rénovation complète', 'Whole-home renovation'), $T('Appartement ou maison : redistribution des pièces et coordination de tout le chantier.', 'Apartment or house: new floor plan and coordination of the whole project.')],
                    ],
                ]),
                L::overlap($theme, [
                    'photo' => [$p.'renovation-chantier', 'hard-hat', $T('Artisan posant du carrelage au sol dans une pièce en rénovation, niveau laser au mur', 'Tradesperson laying floor tiles in a room under renovation, laser level on the wall')],
                    'eyebrow' => $T('Un seul interlocuteur', 'One point of contact'),
                    'title' => $T('Votre chef d’équipe connaît chaque détail', 'Your crew lead knows every detail'),
                    'html' => '<p>'.e($T('Pas de sous-traitants qui se renvoient la balle : nos plombiers, électriciens, carreleurs et menuisiers travaillent ensemble depuis des années. Votre chef d’équipe orchestre leur passage et vous tient informé chaque jour.', 'No subcontractors passing the buck: our plumbers, electricians, tilers and carpenters have worked together for years. Your crew lead schedules each trade and keeps you posted every day.')).'</p>',
                    'bullets' => [$T('Planning partagé dès la signature', 'Shared schedule from day one'), $T('Protection des sols et des meubles', 'Floors and furniture protected'), $T('Évacuation et tri des gravats', 'Debris removal and sorting'), $T('Nettoyage en fin de journée', 'Site cleaned every evening')],
                    'bg' => 'light',
                ]),
                M::table($theme, ['eyebrow' => $T('Prix indicatifs', 'Guide prices'), 'title' => $T('Combien coûtent vos travaux ?', 'What will your project cost?'), 'rows' => [
                    [$T('Prestation', 'Service'), $T('Durée moyenne', 'Typical duration'), $T('À partir de', 'From')],
                    [$T('Cuisine équipée posée (5 m linéaires)', 'Installed fitted kitchen (16 linear ft)'), $T('2 à 3 semaines', '2 to 3 weeks'), $T('8 500 €', '$9,200')],
                    [$T('Salle de bain complète (5 m²)', 'Full bathroom (55 sq ft)'), $T('2 semaines', '2 weeks'), $T('7 900 €', '$8,500')],
                    [$T('Parquet contrecollé posé', 'Installed engineered hardwood'), $T('1 jour pour 20 m²', '1 day per 215 sq ft'), $T('65 € / m²', '$7 / sq ft')],
                    [$T('Peinture murs et plafond', 'Wall and ceiling painting'), $T('3 jours par pièce', '3 days per room'), $T('28 € / m²', '$3 / sq ft')],
                    [$T('Cloison en plaques de plâtre isolée', 'Insulated drywall partition'), $T('2 jours', '2 days'), $T('75 € / m²', '$8 / sq ft')],
                ], 'note' => $T('Prix hors taxes, fournitures standard comprises. Le devis définitif est établi après visite technique gratuite.', 'Prices before tax, standard materials included. Final quote issued after a free on-site visit.')]),
                L::flipCards($theme, ['eyebrow' => $T('Nos garanties', 'Our guarantees'), 'title' => $T('Des engagements écrits dans le devis', 'Commitments written into the quote'), 'bg' => 'light', 'items' => [
                    ['shield-check', $T('Garantie décennale', '10-year warranty'), $T('Les gros travaux couverts dix ans.', 'Structural work covered for ten years.'), $T('Attestation d’assurance jointe à chaque devis, valable pour les travaux de structure et d’étanchéité.', 'Insurance certificate attached to every quote, covering structural and waterproofing work.')],
                    ['calendar-check', $T('Délais tenus', 'Deadlines kept'), $T('Une date de fin écrite.', 'A written completion date.'), $T('Le planning est contractuel : en cas de retard de notre fait, une remise est appliquée sur la facture.', 'The schedule is contractual: if we cause a delay, a discount is applied to the invoice.')],
                    ['receipt', $T('Prix ferme', 'Fixed price'), $T('Pas de supplément caché.', 'No hidden extras.'), $T('Le prix signé ne bouge pas, sauf modification que vous demandez et validez par écrit.', 'The signed price stays put, unless you request and approve a change in writing.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        // ─── Menuiserie ─────────────────────────────────────────────────
        $pages[] = ['key' => 'carpentry', 'slug' => $u('menuiserie', 'carpentry'), 'title' => $T('Menuiserie', 'Carpentry'),
            'description' => $T('Menuiserie sur mesure fabriquée dans notre atelier : dressings, escaliers, bibliothèques, placards et cuisines en bois massif ou panneaux.', 'Custom carpentry built in our workshop: walk-in closets, staircases, bookcases, cabinets and kitchens in solid wood or panels.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Menuiserie sur mesure', 'Custom carpentry'), 'title' => $T('Dessiné pour votre intérieur, fabriqué à l’atelier', 'Designed for your home, built in our workshop'), 'intro' => $T('Chaque meuble est conçu au millimètre pour les recoins, les pentes et les murs qui ne sont jamais tout à fait droits.', 'Every piece is designed to the millimeter for nooks, slopes and walls that are never quite straight.')]),
                L::imageAccordion($theme, [
                    'eyebrow' => $T('Nos fabrications', 'What we build'),
                    'title' => $T('Du placard à l’escalier', 'From cabinets to staircases'),
                    'items' => [
                        [$gallery[6][0], $gallery[6][1], $gallery[6][2], $T('Escaliers', 'Staircases'), $T('Droits, quart tournant ou suspendus, en chêne, hêtre ou frêne.', 'Straight, quarter-turn or floating, in oak, beech or ash.'), $projects],
                        [$gallery[7][0], $gallery[7][1], $gallery[7][2], $T('Dressings', 'Walk-in closets'), $T('Sous combles, en niche ou dans une chambre, avec éclairage intégré.', 'Under the eaves, in an alcove or in a bedroom, with built-in lighting.'), $projects],
                        [$gallery[8][0], $gallery[8][1], $gallery[8][2], $T('Bibliothèques', 'Bookcases'), $T('Murales, autour d’une porte ou d’une fenêtre, avec banquette.', 'Wall-to-wall, around a door or window, with a window seat.'), $projects],
                        [$p.'menuiserie-placard', 'hammer', $T('Menuisier ajustant une porte de placard sur mesure dans un couloir', 'Carpenter fitting a custom cabinet door in a hallway'), $T('Placards et agencements', 'Cabinets and built-ins'), $T('Entrées, couloirs, sous-escaliers : chaque centimètre utile.', 'Entryways, hallways, under-stair spaces: every inch put to use.'), $quote],
                    ],
                ]),
                B::split($theme, [
                    'eyebrow' => $T('L’atelier', 'The workshop'),
                    'title' => $T('Du croquis au meuble posé', 'From sketch to installed piece'),
                    'html' => '<p>'.e($T('Après le relevé de cotes chez vous, nous dessinons le meuble en 3D et vous le validez avant la découpe. Tout est fabriqué et vérifié à l’atelier, puis posé en une ou deux journées, sans poussière de ponçage chez vous.', 'After measuring on site, we model the piece in 3D and you approve it before any cutting. Everything is built and checked in the workshop, then installed in one or two days, with no sanding dust in your home.')).'</p>',
                    'bullets' => [$T('Plans 3D et échantillons de bois', '3D drawings and wood samples'), $T('Fabrication sur machines à commande numérique', 'Built on CNC machinery'), $T('Finitions huilées, vernies ou laquées', 'Oiled, varnished or lacquered finishes'), $T('Pose et réglages par le menuisier qui a fabriqué', 'Installed by the carpenter who built it')],
                    'buttons' => [[$T('Parler de mon projet', 'Discuss my project'), $quote]],
                    'photo' => [$p.'menuiserie-atelier', 'hammer', $T('Atelier de menuiserie avec établis, scie à panneaux et planches de bois empilées', 'Woodworking shop with workbenches, a panel saw and stacked lumber')],
                    'reverse' => true,
                ]),
                B::features($theme, ['eyebrow' => $T('Matériaux', 'Materials'), 'title' => $T('Des bois et des finitions choisis avec vous', 'Woods and finishes chosen with you'), 'bg' => 'light', 'items' => [
                    ['tree-pine', $T('Chêne massif', 'Solid oak'), $T('Robuste et chaleureux, idéal pour les escaliers et les plans de travail.', 'Sturdy and warm, ideal for staircases and countertops.')],
                    ['leaf', $T('Bois issus de forêts gérées', 'Responsibly sourced wood'), $T('Essences certifiées et fournisseurs que nous connaissons.', 'Certified species from suppliers we know.')],
                    ['layers', $T('Panneaux plaqués', 'Veneered panels'), $T('L’aspect du bois massif, plus stable pour les grandes façades.', 'The look of solid wood, more stable for large fronts.')],
                    ['palette', $T('Laque sur mesure', 'Custom lacquer'), $T('Toutes les teintes, en finition mate, satinée ou brillante.', 'Any color, in matte, satin or gloss.')],
                ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur la menuiserie', 'Carpentry questions'), 'items' => [
                    [$T('Quel délai pour un meuble sur mesure ?', 'How long does a custom piece take?'), $T('Comptez quatre à six semaines entre la validation des plans et la pose, selon la charge de l’atelier et le bois choisi.', 'Allow four to six weeks between plan approval and installation, depending on workshop load and the wood chosen.')],
                    [$T('Le sur-mesure coûte-t-il beaucoup plus cher ?', 'Is custom much more expensive?'), $T('Souvent 20 à 30 % de plus qu’un meuble standard, mais sans espace perdu ni pièces à recouper, et pour des décennies.', 'Often 20 to 30% more than a standard unit, but with no wasted space or trimmed parts, and built to last decades.')],
                    [$T('Pouvez-vous reprendre un meuble existant ?', 'Can you rework an existing piece?'), $T('Oui : nous modifions, réparons ou complétons des meubles anciens pour les intégrer au nouvel agencement.', 'Yes: we modify, repair or extend older pieces so they fit the new layout.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        // ─── Réalisations ───────────────────────────────────────────────
        $pages[] = ['key' => 'projects', 'slug' => $u('realisations', 'projects'), 'title' => $T('Réalisations', 'Projects'),
            'description' => $T('Nos réalisations en rénovation et menuiserie : avant/après, galerie filtrable de cuisines, salles de bain et agencements, études de cas chiffrées.', 'Our renovation and carpentry projects: before and after, filterable gallery of kitchens, bathrooms and built-ins, and detailed case studies.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Réalisations', 'Projects'), 'title' => $T('Nos chantiers parlent pour nous', 'Our work speaks for itself'), 'intro' => $T('Des photos prises par nos équipes, sans retouche, avant et après les travaux.', 'Photos taken by our crews, unretouched, before and after the work.')]),
                L::beforeAfter($theme, [
                    'title' => $T('Avant / après', 'Before / after'),
                    'before' => $T('Avant', 'Before'), 'after' => $T('Après', 'After'),
                    'items' => [
                        [$p.'avant-3', $p.'apres-3', 'layers', $T('Séjour à la moquette usée transformé en pièce lumineuse avec parquet en chêne clair', 'Living room with worn carpet turned into a bright room with light oak flooring'), $T('Séjour de 32 m²', '345 sq ft living room'), $T('Moquette déposée, chape reprise, parquet contrecollé et peinture : huit jours.', 'Carpet removed, subfloor leveled, engineered hardwood and paint: eight days.')],
                        [$p.'avant-4', $p.'apres-4', 'house', $T('Combles bruts transformés en chambre mansardée avec dressing intégré', 'Unfinished attic turned into a sloped-ceiling bedroom with a built-in closet'), $T('Aménagement de combles', 'Attic conversion'), $T('Isolation, plancher, fenêtre de toit et dressing sur mesure sous la pente.', 'Insulation, flooring, a skylight and a custom closet under the slope.')],
                    ],
                ]),
                L::masonry($theme, $filters + [
                    'eyebrow' => $T('Galerie', 'Gallery'),
                    'title' => $T('Filtrez par métier', 'Filter by trade'),
                    'photos' => $gallery,
                    'captions' => true,
                    'bg' => 'light',
                ]),
                L::caseStudies($theme, [
                    'eyebrow' => $T('Études de cas', 'Case studies'),
                    'title' => $T('Trois chantiers en détail', 'Three projects in detail'),
                    'items' => [
                        [$p.'cas-1', 'house', $T('Appartement ancien rénové avec moulures conservées, parquet en point de Hongrie et cuisine ouverte', 'Older apartment renovated with preserved moldings, herringbone flooring and an open kitchen'), $T('Rénovation complète', 'Whole-home renovation'), $T('Un appartement de 85 m² remis à neuf en dix semaines', 'An 900 sq ft apartment fully renovated in ten weeks'), $T('Électricité et plomberie refaites, cloisons déplacées pour ouvrir la cuisine, parquet restauré et moulures conservées. Les propriétaires ont emménagé à la date prévue.', 'Rewired and replumbed, walls moved to open the kitchen, hardwood restored and moldings preserved. The owners moved in on the planned date.'), [['10', $T('semaines de chantier', 'weeks of work')], ['6', $T('corps de métier coordonnés', 'trades coordinated')]]],
                        [$p.'cas-2', 'droplet', $T('Salle d’eau compacte avec douche vitrée, vasque suspendue et carrelage terrazzo', 'Compact shower room with a glass shower, wall-hung basin and terrazzo tiles'), $T('Salle de bain', 'Bathroom'), $T('Une salle d’eau de 3 m² qui paraît deux fois plus grande', 'A 32 sq ft shower room that feels twice the size'), $T('Douche à l’italienne, WC suspendu, niche maçonnée et miroir éclairé : chaque centimètre a été pensé avant la première découpe.', 'Walk-in shower, wall-hung toilet, built-in niche and a lit mirror: every inch was planned before the first cut.'), [['9', $T('jours de travaux', 'days of work')], [$T('0 €', '$0'), $T('de supplément au devis', 'in extras on the quote')]]],
                        [$p.'cas-3', 'hammer', $T('Cuisine en chêne massif avec étagères ouvertes et plan de travail en bois huilé', 'Solid oak kitchen with open shelving and an oiled wood countertop'), $T('Menuiserie', 'Carpentry'), $T('Une cuisine en chêne fabriquée à l’atelier', 'An oak kitchen built in our workshop'), $T('Façades, étagères et plan de travail taillés dans le même lot de chêne pour un veinage continu. Pose en deux jours, finition huile naturelle.', 'Fronts, shelves and countertop cut from the same batch of oak for continuous grain. Installed in two days with a natural oil finish.'), [['2', $T('jours de pose', 'days to install')], [$T('100 %', '100%'), $T('fabriqué à l’atelier', 'built in-house')]]],
                    ],
                ]),
                B::cta($theme, $cta),
            ]];

        // ─── Devis ──────────────────────────────────────────────────────
        $pages[] = ['key' => 'quote', 'slug' => $u('devis', 'quote'), 'title' => $T('Devis', 'Quote'),
            'description' => $T('Demandez un devis de rénovation ou de menuiserie : type de travaux, surface, budget et délai. Visite technique gratuite, réponse sous 48 heures.', 'Request a renovation or carpentry quote: type of work, area, budget and timeline. Free on-site visit, reply within 48 hours.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Devis gratuit', 'Free quote'), 'title' => $T('Parlez-nous de vos travaux', 'Tell us about your project'), 'intro' => $T('Plus votre description est précise, plus notre premier chiffrage le sera aussi. Réponse sous 48 heures ouvrées.', 'The more detail you give, the more accurate our first estimate. Reply within two business days.')]),
                L::formSection($theme, [
                    'eyebrow' => $T('Votre demande', 'Your request'),
                    'title' => $T('Un devis détaillé, poste par poste', 'An itemized quote, line by line'),
                    'intro' => $T('Après votre demande, un conducteur de travaux vous rappelle pour fixer la visite technique.', 'After your request, a project manager calls you back to schedule the on-site visit.'),
                    'items' => [
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ],
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('8 h – 18 h', '8 am – 6 pm')], [$T('Samedi', 'Saturday'), $T('9 h – 12 h, sur rendez-vous', '9 am – noon, by appointment')]],
                    'form_title' => $T('Décrivez votre projet', 'Describe your project'),
                    'form_name' => $T('Demande de devis', 'Quote request'),
                    'fields' => [
                        ['select', $T('Type de travaux', 'Type of work'), 'travaux', true, '50', [$T('Cuisine', 'Kitchen'), $T('Salle de bain', 'Bathroom'), $T('Sols et parquet', 'Floors and hardwood'), $T('Peinture et finitions', 'Painting and finishes'), $T('Menuiserie sur mesure', 'Custom carpentry'), $T('Rénovation complète', 'Whole-home renovation')]],
                        ['number', $T('Surface concernée (m²)', 'Area (sq ft)'), 'surface', false, '50', null, $T('Ex. : 12', 'e.g. 130')],
                        ['select', $T('Budget envisagé', 'Estimated budget'), 'budget', false, '50', [$T('Moins de 5 000 €', 'Under $5,000'), $T('5 000 à 15 000 €', '$5,000 to $15,000'), $T('15 000 à 40 000 €', '$15,000 to $40,000'), $T('Plus de 40 000 €', 'Over $40,000'), $T('Je ne sais pas encore', 'Not sure yet')]],
                        ['select', $T('Délai souhaité', 'Desired timeline'), 'delai', false, '50', [$T('Dès que possible', 'As soon as possible'), $T('Dans 1 à 3 mois', 'In 1 to 3 months'), $T('Dans 3 à 6 mois', 'In 3 to 6 months'), $T('Pas de date fixée', 'No set date')]],
                        ['text', $T('Code postal du chantier', 'Project ZIP code'), 'code-postal', true, '33'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '33'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '33'],
                        ['email', $T('E-mail', 'Email'), 'email', true],
                        ['textarea', $T('Description des travaux', 'Project description'), 'description', true, '100', null, $T('État actuel, ce que vous souhaitez changer, contraintes d’accès…', 'Current state, what you want to change, access constraints…')],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ma demande.', 'I agree to be contacted about my request.'), 'consentement', true],
                    ],
                    'button' => $T('Envoyer ma demande de devis', 'Send my quote request'),
                    'success' => $T('Merci ! Nous vous rappelons sous 48 heures ouvrées pour fixer la visite technique.', 'Thank you! We will call you back within two business days to schedule the on-site visit.'),
                ]),
                B::pillars($theme, ['eyebrow' => $T('Nos engagements', 'Our commitments'), 'title' => $T('Ce que contient votre devis', 'What your quote includes'), 'items' => [
                    ['clipboard-check', $T('Chaque poste détaillé', 'Every line itemized'), $T('Main-d’œuvre, fournitures et quantités, séparées pour pouvoir comparer.', 'Labor, materials and quantities listed separately so you can compare.')],
                    ['calendar-days', $T('Un planning', 'A schedule'), $T('Dates de début et de fin, durée de chaque étape.', 'Start and end dates, and the duration of each phase.')],
                    ['file-text', $T('Valable trois mois', 'Valid for three months'), $T('Le temps de réfléchir, de comparer et de demander des aides.', 'Time to think it over, compare and apply for grants.')],
                ]]),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Avant de demander un devis', 'Before you request a quote'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'bg' => 'light', 'items' => [
                    [$T('La visite technique est-elle payante ?', 'Is the on-site visit free?'), $T('Non, elle est gratuite et sans engagement dans toute notre zone d’intervention.', 'Yes, it is free and with no obligation anywhere in our service area.')],
                    [$T('Faut-il un acompte ?', 'Is a deposit required?'), $T('Un acompte de 30 % est demandé à la signature pour commander les fournitures ; le solde est réglé à la réception des travaux.', 'A 30% deposit is due at signing to order materials; the balance is paid at handover.')],
                    [$T('Comment puis-je payer ?', 'How can I pay?'), $T('Par carte bancaire, virement ou paiement mobile. Un échéancier peut être prévu pour les chantiers importants.', 'By card, bank transfer or mobile payment. A payment schedule can be arranged for larger projects.')],
                    [$T('Puis-je fournir moi-même les matériaux ?', 'Can I supply my own materials?'), $T('Oui pour le carrelage ou les sanitaires, à condition de les valider ensemble ; la garantie ne couvre alors que la pose.', 'Yes for tiles or fixtures, provided we approve them together; the warranty then covers installation only.')],
                    [$T('Peut-on habiter le logement pendant les travaux ?', 'Can we live at home during the work?'), $T('Le plus souvent oui : nous isolons la zone de chantier et gardons une pièce d’eau en service.', 'Usually yes: we seal off the work area and keep one bathroom working.')],
                    [$T('Travaillez-vous avec les aides à la rénovation ?', 'Do you work with renovation grants?'), $T('Nous fournissons les devis et attestations demandés par les organismes et vous aidons à constituer le dossier.', 'We provide the quotes and certificates required by grant programs and help you prepare the application.')],
                ]]),
            ]];

        // ─── Entreprise ─────────────────────────────────────────────────
        $pages[] = ['key' => 'company', 'slug' => $u('entreprise', 'about-us'), 'title' => $T('L’entreprise', 'About us'),
            'description' => $T('Notre entreprise de rénovation et de menuiserie : histoire, atelier, équipe de compagnons, assurances et qualifications. Un savoir-faire transmis.', 'Our renovation and carpentry company: history, workshop, team of skilled tradespeople, insurance and certifications. Craftsmanship passed on.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('L’entreprise', 'About us'), 'title' => $T('Des compagnons, pas des intermédiaires', 'Craftspeople, not middlemen'), 'intro' => $T('Une entreprise familiale qui emploie ses propres artisans et fabrique dans son propre atelier.', 'A family business that employs its own tradespeople and builds in its own workshop.')]),
                L::statement($theme, [
                    'eyebrow' => $T('Notre conviction', 'What we believe'),
                    'before' => $T('Un beau chantier, c’est d’abord un chantier', 'A great project is above all one that is'),
                    'highlight' => $T('bien organisé', 'well organized'),
                    'after' => $T('.', '.'),
                    'text' => $T('Le savoir-faire compte, mais ce qui fait la différence, c’est un planning réaliste, des artisans qui se parlent et un client informé à chaque étape.', 'Skill matters, but what makes the difference is a realistic schedule, tradespeople who talk to each other and a client kept informed at every step.'),
                ]),
                B::split($theme, [
                    'eyebrow' => $T('Notre équipe', 'Our team'),
                    'title' => $T('Douze artisans salariés', 'Twelve employed tradespeople'),
                    'html' => '<p>'.e($T('Plombiers, électriciens, carreleurs, plaquistes, peintres et menuisiers : ils sont formés chez nous, connaissent nos méthodes et travaillent ensemble depuis des années. Nous accueillons chaque année deux apprentis.', 'Plumbers, electricians, tilers, drywallers, painters and carpenters: they were trained with us, know our methods and have worked together for years. Every year we take on two apprentices.')).'</p>',
                    'photo' => $ph['team'],
                    'reverse' => true,
                ]),
                M::timeline($theme, ['eyebrow' => $T('Notre histoire', 'Our story'), 'title' => $T('De l’établi à l’entreprise', 'From workbench to company'), 'bg' => 'light', 'items' => [
                    ['2008', $T('L’atelier', 'The workshop'), $T('Un menuisier s’installe à son compte dans un petit atelier de quartier.', 'A carpenter sets up on his own in a small neighborhood workshop.')],
                    ['2013', $T('Premières salles de bain', 'First bathrooms'), $T('Arrivée d’un plombier et d’un carreleur : l’entreprise rénove des pièces entières.', 'A plumber and a tiler join: the company starts renovating whole rooms.')],
                    ['2018', $T('Nouvel atelier', 'New workshop'), $T('Installation dans un atelier de 400 m² équipé de machines à commande numérique.', 'Move into a 4,300 sq ft workshop equipped with CNC machinery.')],
                    ['2024', $T('Rénovation complète', 'Whole-home renovation'), $T('Douze artisans salariés et un conducteur de travaux pour les chantiers d’envergure.', 'Twelve employed tradespeople and a project manager for larger projects.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Vos interlocuteurs', 'Your contacts'), 'title' => $T('Ceux que vous verrez sur le chantier', 'The people you’ll see on site'), 'items' => [
                    ['[Prénom Nom]', $T('Fondateur, menuisier', 'Founder, carpenter'), $p.'equipe-1'],
                    ['[Prénom Nom]', $T('Conductrice de travaux', 'Project manager'), $p.'equipe-2'],
                    ['[Prénom Nom]', $T('Chef d’équipe plomberie', 'Plumbing crew lead'), $p.'equipe-3'],
                    ['[Prénom Nom]', $T('Carrelage et faïence', 'Tile setter'), $p.'equipe-4'],
                ]]),
                B::features($theme, ['eyebrow' => $T('Assurances et qualifications', 'Insurance and certifications'), 'title' => $T('Travailler en toute sérénité', 'Peace of mind, in writing'), 'bg' => 'light', 'cols' => 4, 'items' => [
                    ['shield-check', $T('Garantie décennale', '10-year warranty'), $T('Attestation remise avec chaque devis.', 'Certificate provided with every quote.')],
                    ['shield', $T('Responsabilité civile', 'Liability insurance'), $T('Dommages causés pendant le chantier couverts.', 'Damage during the work fully covered.')],
                    ['award', $T('Artisans qualifiés', 'Qualified tradespeople'), $T('Diplômes et qualifications de métier à jour.', 'Up-to-date trade diplomas and certifications.')],
                    ['recycle', $T('Gestion des déchets', 'Waste management'), $T('Gravats triés et déposés en filière agréée.', 'Debris sorted and taken to approved facilities.')],
                ]]),
            ]];

        // ─── Conseils (blog) ────────────────────────────────────────────
        $pages[] = ['key' => 'advice', 'slug' => $u('conseils', 'advice'), 'title' => $T('Conseils', 'Advice'),
            'description' => $T('Conseils de nos artisans pour préparer vos travaux : budget d’une rénovation, choix du parquet, salle de bain accessible et entretien du bois.', 'Advice from our tradespeople to prepare your project: renovation budgets, choosing hardwood, accessible bathrooms and caring for wood.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Conseils', 'Advice'), 'title' => $T('Préparer ses travaux comme un pro', 'Plan your project like a pro'), 'intro' => $T('Ce que nos artisans expliquent chaque semaine à leurs clients, écrit noir sur blanc.', 'What our tradespeople explain to clients every week, written down.')]),
                M::terms($theme, []),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire le conseil', 'Read more')]),
                B::cta($theme, $cta),
            ]];

        // ─── Contact ────────────────────────────────────────────────────
        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez notre entreprise de rénovation et de menuiserie : téléphone, e-mail, horaires de l’atelier et du showroom. Réponse sous 48 heures.', 'Contact our renovation and carpentry company: phone, email, workshop and showroom hours. Reply within 48 hours.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => 'Contact', 'title' => $T('Passez à l’atelier ou écrivez-nous', 'Visit the workshop or write to us'), 'intro' => $T('Pour une question, un conseil ou un rendez-vous au showroom. Pour un chiffrage, utilisez plutôt le formulaire de devis.', 'For a question, advice or a showroom appointment. For a price estimate, please use the quote form.')]),
                B::contact($theme, [
                    'title' => $T('Nos coordonnées', 'Get in touch'),
                    'intro' => $T('Nous répondons à tous les messages sous 48 heures ouvrées.', 'We answer every message within two business days.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                    ],
                    'social' => ['instagram', 'facebook', 'pinterest'],
                    'subject' => true,
                    'button' => $T('Envoyer le message', 'Send message'),
                    'bg' => 'white',
                ]),
                L::hours($theme, [
                    'photo' => $ph['carpenter'],
                    'eyebrow' => $T('Atelier et showroom', 'Workshop and showroom'),
                    'title' => $T('Venez toucher le bois', 'Come and see the wood'),
                    'intro' => $T('Échantillons de bois, de carrelage et de façades de cuisine à découvrir sur place.', 'Wood, tile and cabinet front samples to see in person.'),
                    'hours' => [
                        [$T('Lundi – vendredi', 'Monday – Friday'), $T('8 h – 18 h', '8 am – 6 pm')],
                        [$T('Samedi', 'Saturday'), $T('9 h – 12 h, showroom sur rendez-vous', '9 am – noon, showroom by appointment'), true],
                        [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
                    ],
                    'buttons' => [[$T('Demander un devis', 'Request a quote'), $quote]],
                    'bg' => 'light',
                ]),
                B::faq($theme, ['title' => $T('Questions pratiques', 'Practical questions'), 'items' => [
                    [$T('Intervenez-vous pour de petits travaux ?', 'Do you take on small jobs?'), $T('Oui, à partir d’une demi-journée de travail, de préférence regroupée avec d’autres interventions dans votre secteur.', 'Yes, from half a day of work, ideally grouped with other jobs in your area.')],
                    [$T('Faites-vous du dépannage ?', 'Do you handle emergency repairs?'), $T('Nous sommes spécialisés dans la rénovation planifiée ; pour une urgence, nous vous orientons vers un partenaire de confiance.', 'We specialize in planned renovation; for emergencies we refer you to a trusted partner.')],
                    [$T('Peut-on visiter un chantier en cours ?', 'Can we visit a project in progress?'), $T('Avec l’accord de nos clients, nous organisons régulièrement des visites de chantiers terminés ou en cours.', 'With our clients’ consent, we regularly arrange visits to finished or ongoing projects.')],
                ]]),
            ]];

        $blogData = [
            'base' => $u('conseils', 'advice'),
            'title' => $T('Conseils', 'Advice'),
            'categories' => ['budget' => $T('Budget et devis', 'Budget and quotes'), 'materiaux' => $T('Matériaux', 'Materials'), 'amenagement' => $T('Aménagement', 'Home design')],
            'posts' => [
                ['key' => 'budget', 'slug' => $u('budget-renovation-cuisine', 'kitchen-remodel-budget'), 'category' => 'budget', 'tags' => [$T('Cuisine', 'Kitchen')],
                    'title' => $T('Quel budget pour rénover sa cuisine ?', 'How much does a kitchen remodel cost?'),
                    'excerpt' => $T('Meubles, plan de travail, réseaux et pose : où part l’argent, et où l’on peut économiser sans regret.', 'Cabinets, countertops, plumbing and labor: where the money goes, and where you can save without regret.'),
                    'photo' => [$p.'article-budget', 'calculator', $T('Plan de cuisine, nuancier et calculatrice posés sur une table en bois', 'Kitchen floor plan, color swatches and a calculator on a wooden table')],
                    'heading' => $T('Les trois postes qui pèsent le plus', 'The three biggest cost items'),
                    'body' => [
                        $T('Dans une rénovation de cuisine, les meubles représentent en moyenne 40 % du budget, la pose et les réseaux 30 %, l’électroménager et le plan de travail le reste.', 'In a kitchen remodel, cabinets average 40% of the budget, installation and utilities 30%, and appliances and countertops the rest.'),
                        $T('Garder l’emplacement de l’évier et de la plaque évite de déplacer les arrivées d’eau et l’évacuation : c’est souvent la plus grosse économie possible.', 'Keeping the sink and cooktop where they are avoids moving water lines and drains: it is often the biggest saving you can make.'),
                        $T('Prévoyez enfin une marge de 10 % pour les imprévus, surtout dans un logement ancien où l’on découvre les réseaux en démolissant.', 'Finally, set aside a 10% contingency, especially in an older home where you discover the wiring and plumbing during demolition.'),
                    ]],
                ['key' => 'parquet', 'slug' => $u('choisir-son-parquet', 'choosing-hardwood-floors'), 'category' => 'materiaux', 'tags' => [$T('Sols', 'Floors')],
                    'title' => $T('Parquet massif ou contrecollé : comment choisir ?', 'Solid or engineered hardwood: how to choose?'),
                    'excerpt' => $T('Épaisseur, chauffage au sol, pièces humides : les bons critères pour un sol qui dure.', 'Thickness, radiant heating, damp rooms: the right criteria for a floor that lasts.'),
                    'photo' => [$p.'article-parquet', 'layers', $T('Gros plan sur des lames de parquet en chêne en cours de pose avec cales et maillet', 'Close-up of oak floorboards being installed with spacers and a mallet')],
                    'quote' => $T('« Un bon parquet se ponce plusieurs fois : c’est l’épaisseur de la couche d’usure qui fait sa durée de vie. »', '“Good hardwood can be sanded many times: the wear layer’s thickness is what determines its lifespan.”'),
                    'body' => [
                        $T('Le parquet massif est taillé d’un seul bloc de bois : il se ponce de nombreuses fois et dure plusieurs générations, mais il est plus sensible aux variations d’humidité.', 'Solid hardwood is cut from a single piece of wood: it can be sanded many times and lasts generations, but it reacts more to changes in humidity.'),
                        $T('Le contrecollé associe une couche de bois noble à un support stable. Il convient au chauffage par le sol et se pose plus vite, souvent en pose flottante.', 'Engineered hardwood bonds a layer of fine wood to a stable core. It works with radiant heating and installs faster, often as a floating floor.'),
                        $T('Pour une pièce de vie très passante, visez une couche d’usure d’au moins 4 mm et une finition vitrifiée ou huilée selon l’entretien que vous acceptez.', 'For a busy living area, aim for a wear layer of at least 4 mm and choose a sealed or oiled finish based on the upkeep you’re willing to do.'),
                    ]],
                ['key' => 'accessible', 'slug' => $u('salle-de-bain-accessible', 'accessible-bathroom'), 'category' => 'amenagement', 'tags' => [$T('Salle de bain', 'Bathroom')],
                    'title' => $T('Adapter sa salle de bain pour vieillir chez soi', 'Adapting your bathroom to age in place'),
                    'excerpt' => $T('Douche de plain-pied, barres d’appui, éclairage : les aménagements qui changent le quotidien.', 'Curbless shower, grab bars, lighting: the changes that make daily life easier.'),
                    'photo' => [$p.'article-accessible', 'accessibility', $T('Douche de plain-pied avec siège rabattable et barre d’appui dans une salle de bain claire', 'Curbless shower with a fold-down seat and grab bar in a bright bathroom')],
                    'heading' => $T('Penser l’accessibilité dès maintenant', 'Plan for accessibility now'),
                    'body' => [
                        $T('Remplacer une baignoire par une douche de plain-pied est le changement le plus demandé : il supprime l’enjambement, première cause de chute dans la salle de bain.', 'Replacing a tub with a curbless shower is the most requested change: it removes the step-over, the leading cause of bathroom falls.'),
                        $T('Ajoutez des renforts dans les cloisons pendant les travaux, même si les barres d’appui ne sont posées que plus tard.', 'Add blocking inside the walls during the work, even if the grab bars are only installed later.'),
                        $T('Un sol antidérapant, une porte plus large et un éclairage sans zone d’ombre complètent l’aménagement sans lui donner un air médical.', 'Slip-resistant flooring, a wider door and shadow-free lighting complete the design without making it look clinical.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Rénovation', 'Renovation'), 'url' => $renovation],
                    ['label' => $T('Menuiserie', 'Carpentry'), 'url' => $carpentry],
                    ['label' => $T('Réalisations', 'Projects'), 'url' => $projects],
                    ['label' => $T('L’entreprise', 'About us'), 'url' => $company],
                    ['label' => $T('Conseils', 'Advice'), 'url' => $advice],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Devis sous 48 h', 'Quote in 48 hours'),
                'cta_url' => $quote,
                'footer_text' => $T('Rénovation intérieure et menuiserie sur mesure : cuisines, salles de bain, sols et agencements, réalisés par nos propres artisans avec garantie décennale.', 'Interior renovation and custom carpentry: kitchens, bathrooms, floors and built-ins, delivered by our own tradespeople with a 10-year warranty.'),
                'footer_links' => [
                    ['label' => $T('Réalisations', 'Projects'), 'url' => $projects],
                    ['label' => $T('Demander un devis', 'Request a quote'), 'url' => $quote],
                    ['label' => $T('Conseils', 'Advice'), 'url' => $advice],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
