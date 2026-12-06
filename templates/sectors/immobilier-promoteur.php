<?php

/*
 * Pack « Promoteur, programme neuf » (secteur Immobilier) : 8 pages, en français et en anglais.
 * Un seul programme mis en valeur (résidence en construction et son bureau de vente) : accueil
 * en écran scindé sur aplat de couleur, chiffres du programme, façade commentée par points
 * d'intérêt, logements en onglets avec tableaux, avant/après du terrain, avancement du chantier
 * en frise, documents PDF, formulaire brochure ou rendez-vous, FAQ ; lots disponibles, quartier,
 * compte à rebours jusqu'à la livraison, investissement, promoteur, actualités du chantier.
 * Programme, prix, dates et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\Kit as K;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Immobilier', 'en' => 'Real estate'],
        'icon' => 'house',
        'keywords' => ['promoteur immobilier', 'programme neuf', 'résidence neuve', 'logement neuf', 'achat sur plan', 'bureau de vente', 'investissement locatif', 'property developer', 'new development', 'new homes', 'off-plan', 'sales office', 'apartments'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $homes = $u('/logements', '/homes');
        $area = $u('/le-quartier', '/the-neighborhood');
        $progress = $u('/avancement-des-travaux', '/construction-progress');
        $invest = $u('/investir', '/invest');
        $developer = $u('/le-promoteur', '/the-developer');
        $news = $u('/actualites-du-chantier', '/site-news');
        $contact = '/contact';

        // Livraison du bâtiment A dans environ trois mois à partir de la construction du modèle : dates jamais figées.
        $delivery = L::soon(95); // deux chiffres : la case du compte à rebours tient mal trois chiffres larges
        $y = (int) substr($delivery, 0, 4);
        $name = $T('Résidence Les Jardins du Parc', 'Parkside Gardens Residence');
        $sq = fn (int $m2) => $T($m2.' m²', number_format((int) round($m2 * 10.764)).' sq ft');
        $floor = fn (int $n) => $n === 0 ? $T('Rez-de-jardin', 'Garden level') : $T($n.($n === 1 ? 'er' : 'e').' étage', ([1 => '1st', 2 => '2nd', 3 => '3rd'][$n] ?? $n.'th').' floor');

        // [slot, icône, titre, étiquette, prix, caractéristiques, lien, lieu]
        $lots = [
            ['immobilier-promoteur-lot-t2', 'key', $T('T2 avec balcon · lot A12', '1-bedroom with balcony · unit A12'), $T('Disponible', 'Available'), $T('229 000 €', '$245,000'), [['bed', $T('1 chambre', '1 bedroom')], ['layout-grid', $sq(45)], ['sun', $T('Balcon 7 m²', '75 sq ft balcony')]], $contact, $T('Bâtiment A, ', 'Building A, ').$floor(1)],
            ['immobilier-promoteur-lot-t3', 'sofa', $T('T3 traversant · lot B21', '2-bedroom dual-aspect · unit B21'), $T('Coup de cœur', 'Featured'), $T('309 000 €', '$329,000'), [['bed', $T('2 chambres', '2 bedrooms')], ['layout-grid', $sq(66)], ['sun', $T('Loggia 10 m²', '110 sq ft loggia')]], $contact, $T('Bâtiment B, ', 'Building B, ').$floor(2)],
            ['immobilier-promoteur-lot-jardin', 'flower-2', $T('T3 avec jardin privatif · lot A02', '2-bedroom with private garden · unit A02'), $T('Rez-de-jardin', 'Garden level'), $T('319 000 €', '$339,000'), [['bed', $T('2 chambres', '2 bedrooms')], ['layout-grid', $sq(64)], ['tree-pine', $T('Jardin 80 m²', '860 sq ft garden')]], $contact, $T('Bâtiment A, ', 'Building A, ').$floor(0)],
            ['immobilier-promoteur-lot-t4', 'house', $T('T4 familial · lot B34', '3-bedroom family home · unit B34'), $T('Dernier disponible', 'Last one left'), $T('399 000 €', '$425,000'), [['bed', $T('3 chambres', '3 bedrooms')], ['layout-grid', $sq(84)], ['car', $T('Parking inclus', 'Parking included')]], $contact, $T('Bâtiment B, ', 'Building B, ').$floor(3)],
            ['immobilier-promoteur-lot-t5', 'building-2', $T('T5 en attique · lot C51', '4-bedroom penthouse · unit C51'), $T('Attique', 'Penthouse'), $T('520 000 €', '$555,000'), [['bed', $T('4 chambres', '4 bedrooms')], ['layout-grid', $sq(108)], ['sun', $T('Terrasse 40 m²', '430 sq ft terrace')]], $contact, $T('Bâtiment C, ', 'Building C, ').$floor(5)],
            ['immobilier-promoteur-lot-duplex', 'layers', $T('T4 en duplex · lot C42', '3-bedroom duplex · unit C42'), $T('Nouveau', 'New'), $T('429 000 €', '$459,000'), [['bed', $T('3 chambres', '3 bedrooms')], ['layout-grid', $sq(92)], ['sun', $T('Deux balcons', 'Two balconies')]], $contact, $T('Bâtiment C, ', 'Building C, ').$floor(4)],
        ];
        $table = fn (array $rows) => L::tableHtml(array_merge([[$T('Lot', 'Unit'), $T('Surface', 'Area'), $T('Étage', 'Floor'), $T('Extérieur', 'Outdoor'), $T('Prix', 'Price')]], $rows));

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Résidence neuve en construction : 86 logements du T2 au T5, jardins partagés, toit-terrasse, label énergétique A. Brochure, prix et rendez-vous au bureau de vente.', 'New residence under construction: 86 homes from one to four bedrooms, shared gardens, rooftop terrace, energy rating A. Brochure, prices and sales-office appointments.'),
            'sections' => [
                L::splitScreen($theme, [
                    'tone' => 'primary',
                    'eyebrow' => $T('Programme neuf · Livraison ', 'New development · Completion ').$y,
                    'title' => $name,
                    'text' => $T('Trois petits bâtiments autour d’un jardin, à deux pas du parc et du tramway. Des appartements lumineux, prolongés d’un balcon, d’une loggia ou d’un jardin.', 'Three low-rise buildings around a garden, a short walk from the park and the tram. Bright apartments, each with a balcony, loggia or garden.'),
                    'photo' => ['immobilier-promoteur-accueil', 'building-2', $T('Résidence neuve de trois étages avec balcons en bois et jardin arboré au premier plan', 'New three-story residence with timber balconies and a leafy garden in the foreground')],
                    'extra' => [K::w('icon-list', ['layout' => 'horizontal', 'icon_color' => 'global:accent', 'icon_size' => 18, 'gap' => 20, 'text_color' => 'rgba(255,255,255,0.9)', 'items' => [
                        ['icon' => 'lucide:building', 'text' => $T('86 logements', '86 homes')],
                        ['icon' => 'lucide:calendar-check', 'text' => $T('Livraison ', 'Completion ').$y],
                        ['icon' => 'lucide:leaf', 'text' => $T('Label énergétique A', 'Energy rating A')],
                    ]])],
                    'buttons' => [[$T('Recevoir la brochure', 'Get the brochure'), '#formulaire'], [$T('Voir les logements', 'View the homes'), $homes]],
                ]),
                L::facts($theme, ['overlap' => false, 'items' => [
                    ['building', '86', $T('logements, du T2 au T5', 'homes, 1 to 4 bedrooms')],
                    ['tree-pine', $sq(2800), $T('de jardins partagés', 'of shared gardens')],
                    ['sun', '100 %', $T('avec balcon, loggia ou jardin', 'with balcony, loggia or garden')],
                    ['bike', '120', $T('places de vélo abritées', 'covered bike spaces')],
                ]]),
                L::hotspots($theme, ['eyebrow' => $T('La résidence', 'The residence'), 'title' => $T('Pensée pour la vie de quartier', 'Designed for neighborhood life'),
                    'intro' => $T('Survolez la façade pour découvrir les espaces partagés.', 'Hover over the facade to discover the shared spaces.'),
                    'photo' => ['immobilier-promoteur-facade', 'building-2', $T('Façade d’un immeuble neuf avec jardins, toit-terrasse végétalisé et commerces au rez-de-chaussée', 'Facade of a new building with gardens, a green rooftop terrace and shops on the ground floor')],
                    'spots' => [
                        [24, 78, $T('Jardins partagés', 'Shared gardens'), $T('Potager, verger et aire de jeux au cœur de l’îlot, réservés aux résidents.', 'Vegetable plots, an orchard and a playground at the heart of the block, for residents only.')],
                        [62, 14, $T('Toit-terrasse', 'Rooftop terrace'), $T('Une terrasse commune plantée de 300 m², avec vue sur le parc.', 'A 3,200 sq ft planted shared terrace overlooking the park.')],
                        [84, 82, $T('Local vélos', 'Bike room'), $T('Cent vingt places sécurisées, bornes de recharge et atelier de réparation.', 'One hundred and twenty secure spaces, charging points and a repair station.')],
                        [46, 86, $T('Commerces en pied d’immeuble', 'Ground-floor shops'), $T('Une boulangerie, une épicerie et une crèche ouvertes sur la rue.', 'A bakery, a grocery store and a daycare opening onto the street.')],
                    ],
                    'buttons' => [[$T('Découvrir le quartier', 'Explore the neighborhood'), $area]]]),
                L::tabs($theme, ['eyebrow' => $T('Les logements', 'The homes'), 'title' => $T('Du T2 au T5, à chacun son plan', 'One to four bedrooms, a layout for everyone'), 'bg' => 'light',
                    'intro' => $T('Prix indicatifs, parking en option sauf mention contraire.', 'Indicative prices, parking optional unless stated.'),
                    'photo' => ['immobilier-promoteur-sejour-t3', 'sofa', $T('Séjour lumineux d’un appartement témoin ouvert sur une loggia', 'Bright living room of a show apartment opening onto a loggia')],
                    'items' => [
                        ['T2', $table([['A12', $sq(45), $floor(1), $T('Balcon 7 m²', '75 sq ft balcony'), $T('229 000 €', '$245,000')], ['B14', $sq(47), $floor(1), $T('Loggia 8 m²', '85 sq ft loggia'), $T('236 000 €', '$252,000')], ['C23', $sq(46), $floor(2), $T('Balcon 6 m²', '65 sq ft balcony'), $T('241 000 €', '$258,000')]])],
                        ['T3', $table([['A02', $sq(64), $floor(0), $T('Jardin 80 m²', '860 sq ft garden'), $T('319 000 €', '$339,000')], ['B21', $sq(66), $floor(2), $T('Loggia 10 m²', '110 sq ft loggia'), $T('309 000 €', '$329,000')], ['C32', $sq(68), $floor(3), $T('Balcon 9 m²', '95 sq ft balcony'), $T('324 000 €', '$346,000')]])],
                        ['T4', $table([['B34', $sq(84), $floor(3), $T('Balcon 12 m²', '130 sq ft balcony'), $T('399 000 €', '$425,000')], ['C42', $sq(92), $floor(4), $T('Deux balcons', 'Two balconies'), $T('429 000 €', '$459,000')]])],
                        ['T5', $table([['C51', $sq(108), $floor(5), $T('Terrasse 40 m²', '430 sq ft terrace'), $T('520 000 €', '$555,000')], ['C52', $sq(112), $floor(5), $T('Terrasse 46 m²', '495 sq ft terrace'), $T('545 000 €', '$582,000')]])],
                    ]]),
                L::beforeAfter($theme, [
                    'before' => ['immobilier-promoteur-terrain-avant', 'construction', $T('Terrain vague en friche avec herbes hautes en bordure de ville', 'Overgrown vacant lot with tall grass at the edge of town')],
                    'after' => ['immobilier-promoteur-residence-apres', 'building-2', $T('Résidence neuve achevée avec jardins et arbres au même endroit', 'Completed new residence with gardens and trees on the same site')],
                    'labels' => [$T('Avant', 'Before'), $T('Demain', 'Tomorrow')],
                    'eyebrow' => $T('Le projet', 'The project'), 'title' => $T('D’une friche à un jardin habité', 'From vacant lot to lived-in garden'),
                    'html' => '<p>'.e($T('L’ancien terrain industriel a été dépollué, puis replanté : 60 % de la parcelle reste en pleine terre, avec 140 arbres et une noue qui recueille l’eau de pluie.', 'The former industrial lot was cleaned up and replanted: 60% of the plot remains open ground, with 140 trees and a swale that collects rainwater.')).'</p>',
                    'buttons' => [[$T('Suivre le chantier', 'Follow construction'), $progress]],
                ]),
                M::timeline($theme, ['eyebrow' => $T('Avancement', 'Progress'), 'title' => $T('Où en est le chantier ?', 'Where is construction at?'), 'bg' => 'light', 'items' => [
                    [(string) ($y - 2), $T('Permis de construire et lancement commercial', 'Building permit and sales launch'), $T('Terminé : le bureau de vente ouvre et les premiers lots sont réservés.', 'Done: the sales office opens and the first units are reserved.')],
                    [(string) ($y - 1), $T('Terrassement et fondations', 'Earthworks and foundations'), $T('Terminé : parking souterrain et fondations des trois bâtiments.', 'Done: underground parking and foundations for all three buildings.')],
                    [$T('En cours', 'Underway'), $T('Gros œuvre', 'Structural work'), $T('Les bâtiments A et B sont hors d’eau, le bâtiment C monte d’un étage par mois.', 'Buildings A and B are weathertight, building C is rising one floor a month.')],
                    [$T('À venir', 'Next'), $T('Second œuvre et jardins', 'Interior finishing and gardens'), $T('Cloisons, menuiseries, plantations et visites de cloisons pour les acquéreurs.', 'Partitions, joinery, planting and walkthrough visits for buyers.')],
                    [(string) $y, $T('Livraison', 'Completion'), $T('Remise des clés, bâtiment par bâtiment, avec visite de livraison.', 'Handover of keys, building by building, with a final inspection.')],
                ]]),
                C::documents($theme, ['side' => true, 'eyebrow' => $T('Documents', 'Documents'), 'title' => $T('Tout le programme, à télécharger', 'The whole development, ready to download'),
                    'intro' => $T('Brochure, plan de masse et notice descriptive : les documents remis au bureau de vente.', 'Brochure, site plan and specifications: the documents handed out at the sales office.'),
                    'button' => $T('Télécharger', 'Download'),
                    'buttons' => [[$T('Prendre rendez-vous', 'Book an appointment'), '#formulaire']], 'items' => [
                        ['immobilier-promoteur-brochure', $T('Brochure de la résidence', 'Residence brochure'), $T('Présentation, quartier, plans types et prestations.', 'Overview, neighborhood, typical layouts and features.'), $T('Édition ', 'Edition ').($y - 1), [$name, $T('86 logements du T2 au T5', '86 homes, 1 to 4 bedrooms'), $T('Livraison prévue en ', 'Planned completion in ').$y, $T('Jardins partagés, toit-terrasse, local vélos', 'Shared gardens, rooftop terrace, bike room'), $T('Document d’exemple', 'Sample document')]],
                        ['immobilier-promoteur-plan-de-masse', $T('Plan de masse', 'Site plan'), $T('Implantation des bâtiments, jardins, accès et stationnements.', 'Building layout, gardens, access and parking.'), $T('Édition ', 'Edition ').($y - 1), [$T('Plan de masse', 'Site plan'), $T('Bâtiments A, B et C', 'Buildings A, B and C'), $T('Jardins en cœur d’îlot', 'Gardens at the heart of the block'), $T('Accès parking par la rue latérale', 'Parking access from the side street'), $T('Document d’exemple', 'Sample document')]],
                        ['immobilier-promoteur-notice-descriptive', $T('Notice descriptive', 'Specifications'), $T('Matériaux, équipements et finitions de chaque logement.', 'Materials, fittings and finishes for every home.'), $T('Édition ', 'Edition ').($y - 1), [$T('Notice descriptive', 'Specifications'), $T('Structure béton, façades bois et enduit', 'Concrete structure, timber and render facades'), $T('Parquet dans les chambres, carrelage grand format', 'Wooden floors in bedrooms, large-format tiles'), $T('Pompe à chaleur collective, ventilation double flux', 'Shared heat pump, heat-recovery ventilation'), $T('Document d’exemple', 'Sample document')]],
                    ]]),
                C::form($theme, ['eyebrow' => $T('Bureau de vente', 'Sales office'), 'title' => $T('Recevoir la brochure ou prendre rendez-vous', 'Get the brochure or book a visit'), 'intro' => $T('Un conseiller vous envoie la brochure et les prix à jour, ou vous reçoit au bureau de vente devant la maquette.', 'An advisor sends you the brochure and current prices, or welcomes you at the sales office in front of the scale model.'),
                    'bullets' => [$T('Grille de prix à jour', 'Up-to-date price list'), $T('Visite de l’appartement témoin', 'Show apartment tour'), $T('Simulation de financement offerte', 'Free financing simulation')],
                    'name' => $T('Brochure et rendez-vous', 'Brochure and appointment'), 'button' => $T('Envoyer ma demande', 'Send my request'), 'success' => $T('Merci ! Votre brochure arrive par e-mail, un conseiller vous rappelle dans la journée.', 'Thank you! Your brochure is on its way by email, and an advisor will call you today.'),
                    'fields' => [
                        ['radio', $T('Je souhaite', 'I would like to'), 'demande', true, '100', [$T('Recevoir la brochure', 'Receive the brochure'), $T('Prendre rendez-vous au bureau de vente', 'Book a visit to the sales office'), $T('Être rappelé', 'Get a call back')]],
                        ['checkboxes', $T('Logements qui m’intéressent', 'Homes I am interested in'), 'types', false, '100', ['T2', 'T3', 'T4', 'T5']],
                        ['select', $T('Mon projet', 'My plan'), 'projet', false, '50', [$T('Résidence principale', 'Main home'), $T('Investissement locatif', 'Rental investment'), $T('Pas encore défini', 'Not decided yet')]],
                        ['date', $T('Date de rendez-vous souhaitée', 'Preferred appointment date'), 'date', false, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de la résidence.', 'I agree to be contacted about the residence.'), 'consentement', true],
                    ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Acheter dans le neuf, simplement', 'Buying new, made simple'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Comment se passe le paiement d’un logement sur plan ?', 'How do payments work when buying off-plan?'), $T('Le prix est versé par étapes, au fil de l’avancement du chantier : réservation, fondations, mise hors d’eau, achèvement, livraison. Les étapes exactes dépendent de la loi du pays.', 'The price is paid in stages as construction progresses: reservation, foundations, weathertight stage, completion, handover. The exact stages depend on local law.')],
                    [$T('Puis-je personnaliser mon logement ?', 'Can I customize my home?'), $T('Oui, jusqu’au démarrage du second œuvre : choix des sols, des faïences et options de cuisine dans notre showroom.', 'Yes, until interior work begins: choose floors, tiles and kitchen options in our showroom.')],
                    [$T('Quelles garanties après la livraison ?', 'What guarantees after completion?'), $T('Les logements sont couverts par les garanties de construction prévues par la loi : réserves levées après la visite de livraison, garantie de bon fonctionnement et garantie décennale ou équivalent.', 'Homes are covered by the construction warranties required by law: snags fixed after the final inspection, equipment warranty and a ten-year structural warranty or equivalent.')],
                    [$T('Que signifie le label énergétique A ?', 'What does energy rating A mean?'), $T('Une consommation très faible grâce à l’isolation renforcée, la pompe à chaleur collective et la ventilation double flux : des charges réduites au quotidien.', 'Very low energy use thanks to reinforced insulation, a shared heat pump and heat-recovery ventilation: lower bills day to day.')],
                    [$T('Le stationnement est-il compris ?', 'Is parking included?'), $T('Une place en sous-sol est incluse dans les T4 et T5, et proposée en option pour les T2 et T3.', 'An underground space is included with three- and four-bedroom homes and optional for smaller ones.')],
                    [$T('Et si la livraison prend du retard ?', 'What if completion is delayed?'), $T('La date de livraison figure au contrat. Nous informons chaque acquéreur de l’avancement tous les trimestres et en cas d’aléa.', 'The completion date is in the contract. We update every buyer on progress each quarter and whenever something unexpected happens.')],
                ]]),
            ]];

        $pages[] = ['key' => 'homes', 'slug' => $u('logements', 'homes'), 'title' => $T('Logements', 'Homes'),
            'description' => $T('Lots disponibles dans la résidence : T2, T3 avec jardin, T4 familiaux, duplex et T5 en attique. Surfaces, étages, extérieurs et prix à jour.', 'Units available in the residence: one-bedroom, two-bedroom with garden, family homes, duplexes and penthouses. Areas, floors, outdoor space and current prices.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Logements', 'Homes'), 'title' => $T('Les lots disponibles', 'Available units'), 'intro' => $T('Grille mise à jour chaque semaine. Réservez un lot au bureau de vente ou par téléphone.', 'Price list updated weekly. Reserve a unit at the sales office or by phone.')]),
                L::listings($theme, ['eyebrow' => $T('Sélection', 'Selection'), 'title' => $T('Six lots à ne pas manquer', 'Six units not to miss'), 'more' => $T('Réserver une visite', 'Book a visit'), 'items' => $lots]),
                M::table($theme, ['eyebrow' => $T('Grille des prix', 'Price list'), 'title' => $T('Tous les lots en un coup d’œil', 'All units at a glance'), 'bg' => 'light',
                    'note' => $T('Prix indicatifs, parking en option sauf T4 et T5. Lots réservés retirés chaque semaine.', 'Indicative prices, parking optional except for 3- and 4-bedroom homes. Reserved units removed weekly.'), 'rows' => [
                        [$T('Lot', 'Unit'), $T('Type', 'Type'), $T('Surface', 'Area'), $T('Étage', 'Floor'), $T('Extérieur', 'Outdoor'), $T('Prix', 'Price')],
                        ['A02', 'T3', $sq(64), $floor(0), $T('Jardin 80 m²', '860 sq ft garden'), $T('319 000 €', '$339,000')],
                        ['A12', 'T2', $sq(45), $floor(1), $T('Balcon 7 m²', '75 sq ft balcony'), $T('229 000 €', '$245,000')],
                        ['B14', 'T2', $sq(47), $floor(1), $T('Loggia 8 m²', '85 sq ft loggia'), $T('236 000 €', '$252,000')],
                        ['B21', 'T3', $sq(66), $floor(2), $T('Loggia 10 m²', '110 sq ft loggia'), $T('309 000 €', '$329,000')],
                        ['C23', 'T2', $sq(46), $floor(2), $T('Balcon 6 m²', '65 sq ft balcony'), $T('241 000 €', '$258,000')],
                        ['C32', 'T3', $sq(68), $floor(3), $T('Balcon 9 m²', '95 sq ft balcony'), $T('324 000 €', '$346,000')],
                        ['B34', 'T4', $sq(84), $floor(3), $T('Balcon 12 m²', '130 sq ft balcony'), $T('399 000 €', '$425,000')],
                        ['C42', 'T4', $sq(92), $floor(4), $T('Deux balcons', 'Two balconies'), $T('429 000 €', '$459,000')],
                        ['C51', 'T5', $sq(108), $floor(5), $T('Terrasse 40 m²', '430 sq ft terrace'), $T('520 000 €', '$555,000')],
                        ['C52', 'T5', $sq(112), $floor(5), $T('Terrasse 46 m²', '495 sq ft terrace'), $T('545 000 €', '$582,000')],
                    ]]),
                B::cta($theme, ['title' => $T('Le lot idéal est déjà réservé ?', 'Your ideal unit already reserved?'), 'text' => $T('Inscrivez-vous sur la liste d’attente : les désistements sont proposés en priorité aux inscrits.', 'Join the waiting list: cancellations are offered to people on the list first.'),
                    'buttons' => [[$T('M’inscrire', 'Sign me up'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'area', 'slug' => $u('le-quartier', 'the-neighborhood'), 'title' => $T('Le quartier', 'The neighborhood'),
            'description' => $T('Le quartier de la résidence : parc à deux minutes, tramway, écoles, marché couvert et pistes cyclables. Distances à pied et à vélo depuis le programme.', 'The residence’s neighborhood: park two minutes away, tram, schools, covered market and bike lanes. Walking and cycling distances from the development.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Le quartier', 'The neighborhood'), 'title' => $T('Tout à pied, ou presque', 'Everything within walking distance, almost'), 'intro' => $T('Un quartier en pleine transformation, entre le parc et le centre-ville.', 'A neighborhood on the move, between the park and downtown.')]),
                L::bento($theme, ['eyebrow' => $T('La vie ici', 'Life here'), 'title' => $T('Parc, marché, tramway', 'Park, market, tram'), 'rows' => [
                    [['photo', 66, ['immobilier-promoteur-quartier-parc', 'tree-pine', $T('Grand parc urbain avec pelouses, allées et familles à vélo', 'Large city park with lawns, paths and families on bikes')], $T('Le parc à deux minutes', 'The park two minutes away'), $T('Douze hectares de pelouses, d’aires de jeux et de terrains de sport.', 'Thirty acres of lawns, playgrounds and sports fields.')], ['stat', 34, '4 min', $T('à pied jusqu’au tramway', 'walk to the tram'), 'primary']],
                    [['color', 34, 'school', $T('Écoles', 'Schools'), $T('Crèche en pied d’immeuble, école et collège à moins de 600 m.', 'Daycare on the ground floor, elementary and middle schools within 650 yards.'), 'light'],
                        ['photo', 33, ['immobilier-promoteur-quartier-marche', 'store', $T('Marché couvert animé avec étals de fruits et légumes', 'Busy covered market with fruit and vegetable stalls')], $T('Le marché couvert', 'The covered market'), $T('Trois matinées par semaine.', 'Three mornings a week.')],
                        ['photo', 33, ['immobilier-promoteur-quartier-velo', 'bike', $T('Piste cyclable bordée d’arbres le long d’un canal', 'Tree-lined bike lane along a canal')], $T('À vélo', 'By bike'), $T('Piste continue jusqu’au centre.', 'A continuous lane to downtown.')]],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Distances', 'Distances'), 'title' => $T('Depuis la porte de la résidence', 'From the residence’s front door'), 'bg' => 'light', 'items' => [
                    [$T('Le parc · 2 min à pied', 'The park · 2-min walk'), $T('L’entrée principale du parc est de l’autre côté de la rue.', 'The park’s main entrance is just across the street.')],
                    [$T('Le tramway · 4 min à pied', 'The tram · 4-min walk'), $T('Station [Nom de la station], centre-ville en 12 minutes, gare en 18 minutes.', '[Station name] stop, downtown in 12 minutes, train station in 18 minutes.')],
                    [$T('Les écoles · 6 min à pied', 'Schools · 6-min walk'), $T('École maternelle et primaire, collège public, crèche intégrée à la résidence.', 'Preschool, elementary and public middle school, with a daycare inside the residence.')],
                    [$T('Le centre-ville · 10 min à vélo', 'Downtown · 10-min bike ride'), $T('Par la piste cyclable du canal, sans croiser une seule grande avenue.', 'Along the canal bike lane, without crossing a single major avenue.')],
                    [$T('L’hôpital et l’université · 15 min à vélo', 'Hospital and university · 15-min bike ride'), $T('Deux grands employeurs du quartier, très demandés par les locataires.', 'Two major local employers, popular with tenants.')],
                ]]),
                B::cta($theme, ['tone' => 'dark', 'title' => $T('Venez voir par vous-même', 'Come and see for yourself'), 'text' => $T('Le bureau de vente est au coin de la rue : visite de l’appartement témoin et tour du quartier à pied.', 'The sales office is just around the corner: show apartment tour and a walk around the neighborhood.'),
                    'buttons' => [[$T('Prendre rendez-vous', 'Book an appointment'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'progress', 'slug' => $u('avancement-des-travaux', 'construction-progress'), 'title' => $T('Avancement des travaux', 'Construction progress'),
            'description' => $T('Suivez le chantier de la résidence : étapes terminées et à venir, photos mises à jour chaque mois et compte à rebours jusqu’à la remise des clés.', 'Follow construction of the residence: completed and upcoming stages, photos updated monthly and a countdown to handover.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Chantier', 'Construction'), 'title' => $T('Le chantier, mois après mois', 'Construction, month by month'), 'intro' => $T('Photos prises chaque mois par notre conducteur de travaux.', 'Photos taken every month by our site manager.')]),
                M::timeline($theme, ['eyebrow' => $T('Étapes', 'Stages'), 'title' => $T('Du permis aux clés', 'From permit to keys'), 'items' => [
                    [(string) ($y - 2), $T('Permis de construire', 'Building permit'), $T('Permis obtenu et purgé de tout recours.', 'Permit granted and free of any appeal.')],
                    [(string) ($y - 1), $T('Dépollution et terrassement', 'Site cleanup and earthworks'), $T('Évacuation des anciennes dalles et creusement du parking.', 'Removal of old slabs and excavation of the parking level.')],
                    [(string) ($y - 1), $T('Fondations', 'Foundations'), $T('Fondations et parking souterrain des trois bâtiments.', 'Foundations and underground parking for the three buildings.')],
                    [$T('En cours', 'Underway'), $T('Gros œuvre et façades', 'Structure and facades'), $T('Bâtiments A et B hors d’eau, pose des bardages bois.', 'Buildings A and B weathertight, timber cladding going up.')],
                    [$T('À venir', 'Next'), $T('Second œuvre, jardins et visites', 'Interiors, gardens and walkthroughs'), $T('Visites de cloisons pour chaque acquéreur, plantation des 140 arbres.', 'Walkthrough visits for every buyer, planting of the 140 trees.')],
                    [(string) $y, $T('Livraison', 'Completion'), $T('Visite de livraison et remise des clés.', 'Final inspection and handover of keys.')],
                ]]),
                C::gallery($theme, ['eyebrow' => $T('Photos du chantier', 'Site photos'), 'title' => $T('En images', 'In pictures'), 'all' => $T('Toutes', 'All'), 'captions' => true, 'cols' => 3, 'bg' => 'light', 'photos' => [
                    ['immobilier-promoteur-chantier-terrassement', 'construction', $T('Pelleteuse creusant le terrain d’un chantier de construction', 'Excavator digging on a construction site'), $T('Terrassement', 'Earthworks')],
                    ['immobilier-promoteur-chantier-fondations', 'hard-hat', $T('Ouvriers en casque coulant du béton dans les fondations', 'Workers in hard hats pouring concrete into foundations'), $T('Fondations', 'Foundations')],
                    ['immobilier-promoteur-chantier-grue', 'construction', $T('Grue de chantier au-dessus d’un immeuble en construction au lever du soleil', 'Tower crane above a building under construction at sunrise'), $T('Gros œuvre', 'Structure')],
                    ['immobilier-promoteur-chantier-gros-oeuvre', 'building', $T('Structure en béton d’un immeuble de quatre étages avec échafaudages', 'Concrete frame of a four-story building with scaffolding'), $T('Gros œuvre', 'Structure')],
                    ['immobilier-promoteur-chantier-facade', 'hammer', $T('Pose de bardage en bois sur la façade d’un immeuble neuf', 'Timber cladding being installed on a new building facade'), $T('Façades', 'Facades')],
                    ['immobilier-promoteur-chantier-visite', 'hard-hat', $T('Futurs acquéreurs en casque visitant un appartement en chantier avec un conducteur de travaux', 'Future buyers in hard hats touring an apartment under construction with a site manager'), $T('Visites', 'Walkthroughs')],
                ]]),
                L::countdown($theme, ['eyebrow' => $T('Remise des clés', 'Handover'), 'title' => $T('Plus que quelques mois avant d’emménager', 'Just a few months until move-in'), 'text' => $T('Date de livraison prévisionnelle du bâtiment A, les bâtiments B et C suivent à un mois d’intervalle.', 'Planned completion date for building A, with buildings B and C following a month apart.'),
                    'date' => $delivery, 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('minutes', 'minutes'), $T('secondes', 'seconds')], 'expired' => $T('Les clés sont remises !', 'Keys are being handed over!'),
                    'buttons' => [[$T('Réserver un lot', 'Reserve a unit'), $homes]]]),
            ]];

        $pages[] = ['key' => 'invest', 'slug' => $u('investir', 'invest'), 'title' => $T('Investir', 'Invest'),
            'description' => $T('Investir dans un logement neuf de la résidence : demande locative du quartier, loyers estimés par type de logement, charges réduites et questions fréquentes.', 'Investing in a new home in the residence: local rental demand, estimated rents by home type, low running costs and frequently asked questions.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Investir', 'Invest'), 'title' => $T('Un placement concret, près d’un parc', 'A tangible investment, next to a park'), 'intro' => $T('Montants indicatifs : faites valider votre projet par un conseiller financier et fiscal.', 'Indicative figures: have your plans checked by a financial and tax advisor.')]),
                L::numbered($theme, ['eyebrow' => $T('Pourquoi ici', 'Why here'), 'title' => $T('Quatre raisons d’investir dans la résidence', 'Four reasons to invest in the residence'), 'items' => [
                    [$T('Une demande locative forte', 'Strong rental demand'), $T('Hôpital, université et tramway à proximité : étudiants, soignants et jeunes actifs cherchent dans le quartier.', 'Hospital, university and tram nearby: students, healthcare workers and young professionals look here.')],
                    [$T('Des charges réduites', 'Low running costs'), $T('Label énergétique A et équipements neufs : peu de travaux pendant de longues années.', 'Energy rating A and brand-new fittings: little maintenance for many years.')],
                    [$T('Un paiement échelonné', 'Staged payments'), $T('Vous payez au rythme du chantier, ce qui allège l’effort avant la mise en location.', 'You pay as construction progresses, easing the outlay before the home is rented.')],
                    [$T('Une gestion clés en main', 'Turnkey management'), $T('Notre partenaire gestionnaire peut trouver le locataire et gérer le bien dès la livraison.', 'Our management partner can find a tenant and manage the home from completion.')],
                ]]),
                M::chart($theme, ['bg' => 'light', 'reverse' => true, 'eyebrow' => $T('Loyers estimés', 'Estimated rents'), 'title' => $T('Ce que rapporte chaque type de logement', 'What each home type can earn'),
                    'html' => '<p>'.e($T('Loyers mensuels hors charges observés dans le quartier pour des logements neufs comparables. Ces chiffres sont des exemples à mettre à jour.', 'Monthly rents excluding charges observed in the area for comparable new homes. These figures are examples to update.')).'</p>',
                    'bullets' => [$T('Rendement brut indicatif de 4 à 4,8 %', 'Indicative gross yield of 4% to 4.8%'), $T('Vacance locative faible dans le quartier', 'Low vacancy in the neighborhood'), $T('Gestion locative possible dès la livraison', 'Property management available from completion')],
                    'chart' => ['kind' => 'bar', 'title' => $T('Loyer mensuel estimé', 'Estimated monthly rent ($)'), 'suffix' => $T(' €', ''), 'rows' => [['T2', $T('890', '950')], ['T3', $T('1150', '1230')], ['T4', $T('1420', '1520')], ['T5', $T('1780', '1900')]]],
                ]),
                C::faq($theme, ['eyebrow' => $T('Investisseurs', 'Investors'), 'title' => $T('Questions d’investisseurs', 'Investor questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Quel type de logement louer ?', 'Which home type rents best?'), $T('Les T2 et T3 sont les plus demandés par les locataires du quartier ; les T4 conviennent à une location familiale de longue durée.', 'One- and two-bedroom homes are in highest demand locally; three-bedroom homes suit long-term family lets.')],
                    [$T('Existe-t-il des avantages fiscaux ?', 'Are there tax incentives?'), $T('Cela dépend de votre pays de résidence fiscale et de la loi en vigueur : demandez conseil à un professionnel avant de réserver.', 'It depends on your country of tax residence and current law: get professional advice before reserving.')],
                    [$T('Puis-je acheter sans apport ?', 'Can I buy with no down payment?'), $T('Certaines banques financent jusqu’à 100 % d’un investissement locatif : nos courtiers partenaires vous font une simulation gratuite.', 'Some banks finance up to 100% of a rental investment: our partner brokers offer a free simulation.')],
                    [$T('Qui s’occupe de la location ?', 'Who handles letting?'), $T('Vous pouvez gérer vous-même ou confier le logement à notre partenaire, qui s’occupe du locataire, des loyers et de l’entretien.', 'You can manage it yourself or hand it to our partner, who takes care of tenants, rent and upkeep.')],
                ]]),
            ]];

        $pages[] = ['key' => 'developer', 'slug' => $u('le-promoteur', 'the-developer'), 'title' => $T('Le promoteur', 'The developer'),
            'description' => $T('Le promoteur de la résidence : promoteur indépendant, résidences à taille humaine, éco-conception et plus de 1 400 logements livrés depuis sa création.', 'The developer behind the residence: an independent developer of human-scale homes, eco-designed, with over 1,400 homes delivered since it was founded.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Le promoteur', 'The developer'), 'title' => $T('Construire moins haut, mieux', 'Building lower, building better'), 'intro' => $T('Un promoteur indépendant qui conçoit des résidences à taille humaine depuis plus de vingt ans.', 'An independent developer designing human-scale residences for over twenty years.')]),
                L::overlap($theme, [
                    'photo' => ['immobilier-promoteur-promoteur-bureau', 'pen-tool', $T('Architectes et chef de projet étudiant une maquette de résidence sur une grande table', 'Architects and a project manager studying a scale model of a residence on a large table')],
                    'eyebrow' => $T('Notre approche', 'Our approach'), 'title' => $T('Chaque résidence commence par un jardin', 'Every residence starts with a garden'),
                    'html' => '<p>'.e($T('Nous dessinons d’abord les espaces extérieurs, puis les logements autour. Nos résidences dépassent rarement cinq étages, utilisent du bois et des matériaux biosourcés, et gardent une large part de pleine terre.', 'We design the outdoor spaces first, then the homes around them. Our residences rarely exceed five stories, use timber and bio-based materials, and keep a large share of open ground.')).'</p>',
                    'bullets' => [$T('Architectes locaux pour chaque projet', 'Local architects for every project'), $T('Matériaux biosourcés et chantiers propres', 'Bio-based materials and clean building sites'), $T('Service après-livraison pendant dix ans', 'Ten years of after-sales service')],
                    'buttons' => [[$T('Nous contacter', 'Contact us'), $contact]],
                ]),
                B::stats($theme, ['bg' => 'primary', 'items' => [[22, $T(' ans', ' years'), $T('d’expérience', 'of experience')], [1400, '+', $T('logements livrés', 'homes delivered')], [31, '', $T('résidences', 'residences')], [96, ' %', $T('d’acquéreurs satisfaits', 'satisfied buyers')]]]),
                L::carousel($theme, ['eyebrow' => $T('Réalisations', 'Past projects'), 'title' => $T('Nos résidences livrées', 'Our completed residences'), 'per_view' => 3, 'ratio' => '4:3', 'items' => [
                    ['immobilier-promoteur-realisation-1', 'building-2', $T('Résidence en bois de quatre étages avec balcons fleuris', 'Four-story timber residence with flowering balconies'), $T('Résidence Les Tilleuls', 'The Linden Residence'), $T('64 logements · livrée il y a 2 ans', '64 homes · completed 2 years ago')],
                    ['immobilier-promoteur-realisation-2', 'building', $T('Petits immeubles blancs autour d’un jardin intérieur', 'Small white buildings around an inner garden'), $T('Le Clos des Vergers', 'Orchard Close'), $T('48 logements · livrée il y a 4 ans', '48 homes · completed 4 years ago')],
                    ['immobilier-promoteur-realisation-3', 'house', $T('Maisons de ville contemporaines alignées le long d’une rue piétonne', 'Contemporary townhouses lined along a pedestrian street'), $T('Les Maisons du Canal', 'Canal Townhouses'), $T('22 maisons · livrées il y a 5 ans', '22 houses · completed 5 years ago')],
                    ['immobilier-promoteur-realisation-4', 'building-2', $T('Immeuble moderne avec toit végétalisé et commerces au rez-de-chaussée', 'Modern building with a green roof and ground-floor shops'), $T('Résidence Horizon', 'Horizon Residence'), $T('90 logements · livrée il y a 7 ans', '90 homes · completed 7 years ago')],
                ]]),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites-du-chantier', 'site-news'), 'title' => $T('Actualités du chantier', 'Site news'),
            'description' => $T('Les actualités de la résidence : étapes du chantier, visites d’acquéreurs, choix des finitions et conseils pour bien préparer son emménagement dans le neuf.', 'News from the residence: construction milestones, buyer walkthroughs, choosing finishes and tips for moving into a new home.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Actualités', 'News'), 'title' => $T('Le journal du chantier', 'The construction journal'), 'intro' => $T('Chaque mois, ce qui a avancé et ce qui arrive.', 'Every month, what has moved forward and what is coming next.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 6, 'more' => $T('Lire l’article', 'Read the article')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Par rubrique', 'By section')]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => $T('Contact', 'Contact'),
            'description' => $T('Bureau de vente de la résidence : appartement témoin, maquette, prix et réservations. Adresse, horaires, téléphone et formulaire de contact.', 'The residence sales office: show apartment, scale model, prices and reservations. Address, opening hours, phone and contact form.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Bureau de vente', 'Sales office'), 'title' => $T('Venez nous rencontrer', 'Come and meet us'), 'intro' => $T('Au coin de la rue du chantier, avec la maquette et l’appartement témoin.', 'Just around the corner from the site, with the scale model and show apartment.')]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Un conseiller dédié à la résidence répond à toutes vos questions.', 'An advisor dedicated to the residence answers all your questions.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['id-card', $T('Permis de construire [N° de permis]', 'Building permit [Permit no.]')],
                    ], 'social' => ['facebook', 'instagram', 'youtube'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('Bureau de vente', 'Sales office'), 'title' => $T('Horaires d’ouverture', 'Opening hours'), 'bg' => 'light',
                    'photo' => ['immobilier-promoteur-bureau-de-vente', 'store', $T('Bureau de vente lumineux avec maquette d’une résidence et conseiller recevant un couple', 'Bright sales office with a residence scale model and an advisor welcoming a couple')],
                    'hours' => [[$T('Mardi – vendredi', 'Tuesday – Friday'), $T('10 h – 13 h, 14 h – 19 h', '10 am – 1 pm, 2 – 7 pm')], [$T('Samedi', 'Saturday'), $T('10 h – 18 h', '10 am – 6 pm'), true], [$T('Dimanche et lundi', 'Sunday and Monday'), $T('Sur rendez-vous', 'By appointment')]],
                    'items' => [['house', $T('Appartement témoin meublé', 'Furnished show apartment')], ['bike', $T('Stationnement vélos et voitures devant le bureau', 'Bike and car parking in front of the office')], ['credit-card', $T('Dépôt de garantie par carte bancaire, virement ou paiement mobile', 'Reservation deposit by card, bank transfer or mobile payment')]]]),
            ]];

        $blog = [
            'base' => $u('actualites-du-chantier', 'site-news'),
            'title' => $T('Actualités du chantier', 'Site news'),
            'categories' => [
                'chantier' => [$T('Chantier', 'Construction'), $T('Étapes, photos et avancement.', 'Milestones, photos and progress.')],
                'acquereurs' => [$T('Acquéreurs', 'Buyers'), $T('Visites, personnalisation et livraison.', 'Walkthroughs, customization and handover.')],
                'quartier' => [$T('Quartier', 'Neighborhood'), $T('Commerces, transports et vie locale.', 'Shops, transport and local life.')],
            ],
            'posts' => [
                ['key' => 'hors-d-eau', 'slug' => $u('batiments-hors-d-eau', 'buildings-weathertight'), 'category' => 'chantier', 'tags' => [$T('Gros œuvre', 'Structure')],
                    'title' => $T('Les bâtiments A et B sont hors d’eau', 'Buildings A and B are weathertight'),
                    'excerpt' => $T('Toitures posées, menuiseries en cours : une étape clé franchie dans les temps.', 'Roofs on, windows going in: a key milestone reached on schedule.'),
                    'photo' => ['immobilier-promoteur-article-hors-d-eau', 'hard-hat', $T('Toiture d’un immeuble neuf en construction avec ouvriers et ciel bleu', 'Roof of a new building under construction with workers and blue sky')],
                    'heading' => $T('Ce que « hors d’eau » veut dire', 'What “weathertight” means'),
                    'body' => [
                        $T('Un bâtiment est hors d’eau quand sa toiture est posée : la pluie ne peut plus entrer, les travaux intérieurs peuvent commencer.', 'A building is weathertight once its roof is on: rain can no longer get in, and interior work can begin.'),
                        $T('Pour les acquéreurs, c’est aussi une étape de l’échéancier de paiement, annoncée par courrier un mois à l’avance.', 'For buyers, it is also a step in the payment schedule, announced by letter a month ahead.'),
                        $T('Prochaine étape : la pose des fenêtres, puis les premières cloisons à la rentrée.', 'Next step: windows go in, followed by the first partitions in the fall.'),
                    ]],
                ['key' => 'visites', 'slug' => $u('visites-de-cloisons', 'walkthrough-visits'), 'category' => 'acquereurs', 'tags' => [$T('Visites', 'Walkthroughs')],
                    'title' => $T('Visites de cloisons : comment s’y préparer', 'Walkthrough visits: how to prepare'),
                    'excerpt' => $T('Prises, rangements, mobilier : profitez de la visite pour vérifier que tout est à sa place.', 'Outlets, storage, furniture: use the visit to check everything is in the right place.'),
                    'photo' => ['immobilier-promoteur-article-visite', 'clipboard-check', $T('Couple avec casques et plan à la main dans un appartement en chantier', 'Couple wearing hard hats holding a floor plan in an apartment under construction')],
                    'quote' => $T('« C’est le moment de se projeter, mètre ruban en main. »', '“It’s the time to picture yourself there, tape measure in hand.”'),
                    'body' => [
                        $T('Apportez votre plan, un mètre ruban et les dimensions de vos meubles principaux.', 'Bring your floor plan, a tape measure and the dimensions of your main furniture.'),
                        $T('Vérifiez l’emplacement des prises et des interrupteurs : de petites modifications sont encore possibles.', 'Check where outlets and switches are placed: small changes are still possible.'),
                        $T('Notez vos questions : le conducteur de travaux y répond sur place ou par écrit sous une semaine.', 'Write down your questions: the site manager answers on the spot or in writing within a week.'),
                    ]],
                ['key' => 'commerces', 'slug' => $u('les-commerces-arrivent', 'shops-coming-soon'), 'category' => 'quartier', 'tags' => [$T('Vie locale', 'Local life')],
                    'title' => $T('Boulangerie, épicerie, crèche : les commerces arrivent', 'Bakery, grocery, daycare: the shops are coming'),
                    'excerpt' => $T('Les trois locaux du rez-de-chaussée ont trouvé preneur, ouverture prévue avec la livraison.', 'All three ground-floor spaces are leased, opening with completion.'),
                    'photo' => ['immobilier-promoteur-article-commerces', 'store', $T('Vitrine de boulangerie de quartier au rez-de-chaussée d’un immeuble neuf', 'Neighborhood bakery storefront on the ground floor of a new building')],
                    'heading' => $T('Un rez-de-chaussée vivant', 'A lively ground floor'),
                    'body' => [
                        $T('Une boulangerie artisanale, une épicerie de produits locaux et une crèche de trente berceaux s’installeront en pied d’immeuble.', 'An artisan bakery, a local grocery store and a thirty-place daycare will open on the ground floor.'),
                        $T('Les résidents bénéficieront d’un accès prioritaire aux places de la crèche.', 'Residents will get priority access to daycare places.'),
                        $T('Ces commerces animent la rue et participent à la valeur des logements dans le temps.', 'These shops bring the street to life and help homes hold their value over time.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Logements', 'Homes'), 'url' => $homes],
                    ['label' => $T('Le quartier', 'Neighborhood'), 'url' => $area],
                    ['label' => $T('Chantier', 'Construction'), 'url' => $progress],
                    ['label' => $T('Investir', 'Invest'), 'url' => $invest],
                    ['label' => $T('Le promoteur', 'Developer'), 'url' => $developer],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Recevoir la brochure', 'Get the brochure'),
                'cta_url' => $contact,
                'announcement' => [$T('Nouveau', 'New'), $T('Les T3 avec jardin du bâtiment A sont disponibles à la réservation.', 'Two-bedroom garden units in building A are now open for reservation.'), $T('Voir les lots', 'View units'), $homes],
                'footer_text' => $T($name.' : 86 logements neufs du T2 au T5 autour d’un jardin, à deux pas du parc et du tramway. Programme, prix et visuels présentés à titre d’exemple.', $name.': 86 new homes, one to four bedrooms, around a garden, a short walk from the park and the tram. Development, prices and visuals shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Lots disponibles', 'Available units'), 'url' => $homes],
                    ['label' => $T('Avancement des travaux', 'Construction progress'), 'url' => $progress],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                    ['label' => $T('Bureau de vente', 'Sales office'), 'url' => $contact],
                ],
            ],
        ];
    },
];
