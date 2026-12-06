<?php

/*
 * Pack « Transport et automobile » — entreprise de déménagement : 8 pages, en
 * français et en anglais. Déménagement de particuliers et d'entreprises,
 * garde-meubles, déménagement international, devis détaillé et conseils.
 * Composition propre au pack : devis express dans le héros, formules en cartes
 * retournables, réseau de partenaires sur une carte du monde, FAQ avec recherche.
 * Les textes sont des exemples réalistes à personnaliser (l'assistant IA les
 * réécrit à partir de la présentation de l'entreprise). Les liens internes sont
 * écrits avec les adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Transport et automobile', 'en' => 'Transport and automotive'],
        'icon' => 'truck',
        'keywords' => ['déménagement', 'déménageur', 'garde-meubles', 'stockage', 'transfert de bureaux', 'déménagement international', 'monte-meuble', 'cartons', 'emballage', 'moving', 'movers', 'moving company', 'relocation', 'office move', 'storage', 'self storage', 'international move', 'packing'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $homeMoves = $u('/particuliers', '/home-moves');
        $office = $u('/entreprises', '/office-moves');
        $storage = $u('/garde-meubles', '/storage');
        $intl = '/international';
        $quote = $u('/devis', '/quote');
        $tips = $u('/conseils', '/moving-tips');
        $contact = '/contact';
        $cur = $T('€', '$');

        $worldMap = ['transport-demenagement-carte-monde', 'globe', $T('Carte du monde vue par satellite, avec tous les continents', 'Satellite view of the world map showing every continent')];
        $housing = [$T('Studio', 'Studio'), $T('2 pièces', '1 bedroom'), $T('3 pièces', '2 bedrooms'), $T('4 pièces et plus', '3+ bedrooms'), $T('Maison', 'House'), $T('Bureaux', 'Office')];

        $testimonials = ['eyebrow' => $T('Avis clients', 'Customer reviews'), 'title' => $T('Ils ont déménagé avec nous', 'They moved with us'), 'items' => [
            [$T('Équipe ponctuelle, meubles emballés avec un soin incroyable et pas une rayure à l’arrivée. Nous avons dormi dans nos lits montés le soir même.', 'The crew was on time, our furniture was wrapped with amazing care and not a scratch on arrival. We slept in our reassembled beds that same night.'), '[Prénom Nom]', $T('Déménagement d’une maison familiale', 'Family house move')],
            [$T('Quarante postes de travail transférés un week-end : le lundi à 8 h, tout le monde avait son bureau, son écran et son téléphone.', 'Forty workstations moved over one weekend: on Monday at 8 am, everyone had their desk, screen and phone.'), '[Prénom Nom]', $T('Responsable des services généraux', 'Facilities manager')],
            [$T('Notre conteneur a traversé l’océan sans souci. Le conseiller nous a guidés pour chaque formulaire de douane.', 'Our container crossed the ocean without a hitch. Our advisor guided us through every customs form.'), '[Prénom Nom]', $T('Expatriation en famille', 'Family relocation abroad')],
            [$T('Le devis était clair et n’a pas bougé d’un centime, même avec le monte-meuble ajouté pour le piano.', 'The quote was clear and did not change by a cent, even with the furniture lift added for the piano.'), '[Prénom Nom]', $T('Déménagement d’un appartement en étage', 'Upper-floor apartment move')],
        ]];
        $cta = ['title' => $T('Prêt à faire vos cartons ?', 'Ready to start packing?'), 'text' => $T('Visite technique gratuite, chez vous ou en vidéo, et devis ferme sous 24 heures.', 'Free on-site or video survey, and a fixed quote within 24 hours.'),
            'buttons' => [[$T('Demander mon devis', 'Get my quote'), $quote, 'accent'], [$T('Nous appeler', 'Call us'), 'tel:+000000000000', 'outline-light']]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Déménagement de particuliers et d’entreprises, garde-meubles et international : devis express gratuit, équipes formées et assurance incluse.', 'Home and office moves, storage and international relocation: free express quote, trained crews and insurance included.'),
            'sections' => [
                L::heroForm($theme, [
                    'eyebrow' => $T('Déménagement particuliers et entreprises', 'Home and office moving'),
                    'title' => $T('Votre déménagement, chiffré en 24 heures', 'Your move, priced within 24 hours'),
                    'text' => $T('De la première boîte au dernier meuble remonté, une seule équipe s’occupe de tout. Indiquez votre trajet : nous vous rappelons avec un prix ferme.', 'From the first box to the last piece of furniture reassembled, one crew handles everything. Tell us your route: we call you back with a fixed price.'),
                    'badges' => [
                        ['shield-check', $T('Assurance de vos biens incluse', 'Insurance for your belongings included')],
                        ['package', $T('Cartons et protections fournis', 'Boxes and padding supplied')],
                        ['calendar-check', $T('Date garantie par écrit', 'Moving date guaranteed in writing')],
                    ],
                    'photo' => ['transport-demenagement-accueil', 'truck', $T('Deux déménageurs en uniforme chargeant des cartons dans un camion de déménagement', 'Two uniformed movers loading boxes into a moving truck')],
                    'form' => [
                        'title' => $T('Devis express gratuit', 'Free express quote'),
                        'text' => $T('Réponse sous 24 heures, sans engagement.', 'Reply within 24 hours, no obligation.'),
                        'form_name' => $T('Devis express', 'Express quote'),
                        'fields' => [
                            ['text', $T('Ville de départ', 'Moving from'), 'depart', true, '50', null, $T('[Ville]', '[City]')],
                            ['text', $T('Ville d’arrivée', 'Moving to'), 'arrivee', true, '50', null, $T('[Ville]', '[City]')],
                            ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                            ['select', $T('Type de logement', 'Type of home'), 'logement', true, '50', $housing],
                            ['tel', $T('Téléphone', 'Phone'), 'telephone', true],
                        ],
                        'button' => $T('Recevoir mon devis', 'Get my quote'),
                        'success' => $T('Merci ! Un conseiller vous rappelle sous 24 heures avec votre devis.', 'Thank you! An advisor will call you back within 24 hours with your quote.'),
                    ],
                    'shape' => 'tilt',
                ]),
                L::statsLine($theme, ['items' => [
                    [12000, '+', $T('déménagements réalisés', 'moves completed')],
                    [98, ' %', $T('de clients satisfaits', 'satisfied customers')],
                    [40, '+', $T('pays desservis avec nos partenaires', 'countries served with our partners')],
                    [24, ' h', $T('pour recevoir votre devis', 'to receive your quote')],
                ]]),
                L::flipCards($theme, ['eyebrow' => $T('Nos formules', 'Our packages'), 'title' => $T('Vous choisissez ce que vous faites, nous faisons le reste', 'You choose what you do, we do the rest'), 'cols' => 4, 'bg' => 'light', 'items' => [
                    ['box', $T('Économique', 'Economy'), $T('Vous emballez, nous portons, chargeons et transportons.', 'You pack, we carry, load and transport.'), $T('À partir de 390 € pour un studio. Démontage des gros meubles et couvertures de protection inclus.', 'From $420 for a studio. Large furniture disassembly and protective blankets included.'), $T('Demander un devis', 'Get a quote'), $quote],
                    ['truck', $T('Standard', 'Standard'), $T('Nous emballons le fragile, vous gardez le reste.', 'We pack the fragile items, you handle the rest.'), $T('À partir de 690 € pour un 2 pièces. Vaisselle, cadres et objets fragiles emballés par nos soins.', 'From $750 for a one-bedroom. Dishes, frames and fragile items packed by our crew.'), $T('Demander un devis', 'Get a quote'), $quote],
                    ['key', $T('Clé en main', 'Full service'), $T('Vous n’ouvrez pas un carton : nous nous occupons de tout.', 'You won’t touch a single box: we take care of everything.'), $T('À partir de 1 190 € pour un 2 pièces. Emballage, déballage, remontage et rangement complets.', 'From $1,290 for a one-bedroom. Full packing, unpacking, reassembly and setup.'), $T('Demander un devis', 'Get a quote'), $quote],
                    ['warehouse', $T('Garde-meubles', 'Storage'), $T('Entre deux logements, vos biens restent à l’abri.', 'Between two homes, your belongings stay safe.'), $T('À partir de 59 € par mois pour 5 m³. Box fermé, surveillé et assuré, au mois.', 'From $65 per month for 175 cu ft. Locked, monitored and insured unit, month to month.'), $T('Voir le garde-meubles', 'See storage'), $storage],
                ]]),
                B::steps($theme, ['eyebrow' => $T('Le jour J', 'Moving day'), 'title' => $T('Comment se passe votre déménagement', 'How your moving day unfolds'), 'items' => [
                    [$T('Arrivée et protection', 'Arrival and protection'), $T('L’équipe arrive à l’heure convenue, protège sols, portes et cage d’escalier.', 'The crew arrives at the agreed time and protects floors, doors and stairwells.')],
                    [$T('Démontage et chargement', 'Disassembly and loading'), $T('Meubles démontés, couverts et chargés selon un plan précis.', 'Furniture is disassembled, wrapped and loaded according to a set plan.')],
                    [$T('Transport suivi', 'Tracked transport'), $T('Votre chef d’équipe vous tient informé jusqu’à l’arrivée.', 'Your crew leader keeps you posted until arrival.')],
                    [$T('Livraison et remontage', 'Delivery and reassembly'), $T('Chaque meuble est placé dans la bonne pièce et remonté.', 'Each piece goes to the right room and is reassembled.')],
                ]]),
                L::hotspots($theme, ['eyebrow' => $T('Réseau international', 'International network'), 'title' => $T('Des partenaires sur tous les continents', 'Partners on every continent'), 'intro' => $T('Pour un déménagement à l’étranger, nos correspondants agréés prennent le relais à l’arrivée : dédouanement, livraison et installation.', 'For a move abroad, our accredited partners take over on arrival: customs clearance, delivery and setup.'), 'bg' => 'white', 'photo' => $worldMap, 'spots' => [
                    [22, 34, $T('Amérique du Nord', 'North America'), $T('Correspondants dans les principaux ports et aéroports.', 'Partners in major ports and airports.')],
                    [32, 68, $T('Amérique du Sud', 'South America'), $T('Groupage maritime mensuel.', 'Monthly sea groupage.')],
                    [48, 28, $T('Europe de l’Ouest', 'Western Europe'), $T('Départs par route chaque semaine.', 'Weekly road departures.')],
                    [59, 55, $T('Afrique de l’Est', 'East Africa'), $T('Conteneurs dédiés et dédouanement sur place.', 'Dedicated containers and local customs clearance.')],
                    [63, 40, $T('Moyen-Orient', 'Middle East'), $T('Fret aérien express pour les effets urgents.', 'Express air freight for urgent belongings.')],
                    [80, 51, $T('Asie du Sud-Est', 'Southeast Asia'), $T('Livraison et installation porte à porte.', 'Door-to-door delivery and setup.')],
                ]]),
                L::testimonialSlider($theme, $testimonials + ['bg' => 'light']),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Vos questions avant de déménager', 'Your questions before moving'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Combien de temps à l’avance faut-il réserver ?', 'How far in advance should I book?'), $T('Idéalement six à huit semaines, et trois mois pour un départ entre juin et septembre ou en fin de mois.', 'Ideally six to eight weeks, and three months for a move between June and September or at the end of a month.')],
                    [$T('Le devis peut-il changer le jour du déménagement ?', 'Can the quote change on moving day?'), $T('Non : le devis est ferme dès lors que le volume et les accès déclarés correspondent à la réalité.', 'No: the quote is fixed as long as the declared volume and access match reality.')],
                    [$T('Mes biens sont-ils assurés ?', 'Are my belongings insured?'), $T('Oui, une garantie contractuelle est incluse ; vous pouvez déclarer une valeur plus élevée pour les objets précieux.', 'Yes, contractual coverage is included; you can declare a higher value for valuable items.')],
                    [$T('Fournissez-vous les cartons ?', 'Do you supply boxes?'), $T('Oui, cartons standard, cartons penderie et papier bulle sont livrés chez vous avant le jour J.', 'Yes, standard boxes, wardrobe boxes and bubble wrap are delivered to you before moving day.')],
                    [$T('Et s’il n’y a pas d’ascenseur ?', 'What if there is no elevator?'), $T('Nous prévoyons un porteur de plus ou un monte-meuble extérieur, indiqué clairement dans le devis.', 'We plan an extra mover or an exterior furniture lift, clearly shown in the quote.')],
                    [$T('Comment se fait le paiement ?', 'How do I pay?'), $T('Acompte de 30 % à la réservation, solde à la livraison, par carte bancaire, virement ou paiement mobile.', '30% deposit when booking, balance on delivery, by card, bank transfer or mobile payment.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'home-moves', 'slug' => $u('particuliers', 'home-moves'), 'title' => $T('Particuliers', 'Home moves'),
            'description' => $T('Déménagement de particuliers : studio, appartement ou maison. Volumes types, emballage, options monte-meuble et piano, devis gratuit.', 'Home moves for studios, apartments and houses: typical volumes, packing, furniture lift and piano options, free quote.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Particuliers', 'Home moves'), 'title' => $T('Un nouveau chez-vous, sans le stress', 'A new home, without the stress'), 'intro' => $T('Du studio à la maison familiale, une équipe dédiée et un prix fixé à l’avance.', 'From a studio to a family house, a dedicated crew and a price set in advance.'),
                    'photo' => ['transport-demenagement-particuliers', 'house', $T('Couple souriant portant un carton dans le salon de leur nouvel appartement', 'Smiling couple carrying a box in the living room of their new apartment')]]),
                L::overlap($theme, [
                    'photo' => ['transport-demenagement-emballage', 'package', $T('Déménageuse emballant de la vaisselle dans du papier avant de la ranger dans un carton', 'Mover wrapping dishes in paper before placing them in a box')],
                    'eyebrow' => $T('Emballage', 'Packing'),
                    'title' => $T('Nous emballons comme si c’était à nous', 'We pack as if it were our own'),
                    'html' => '<p>'.e($T('Vaisselle, livres, vêtements, écrans : chaque objet a sa protection. Les cartons sont numérotés par pièce, pour que tout trouve sa place à l’arrivée.', 'Dishes, books, clothes, screens: each item has its own protection. Boxes are numbered by room, so everything finds its place on arrival.')).'</p>',
                    'bullets' => [$T('Cartons penderie pour vos vêtements', 'Wardrobe boxes for your clothes'), $T('Housses matelassées pour les meubles', 'Padded covers for furniture'), $T('Caisses sur mesure pour les objets d’art', 'Custom crates for artwork')],
                    'buttons' => [[$T('Demander un devis', 'Get a quote'), $quote]],
                    'bg' => 'white',
                ]),
                M::table($theme, ['eyebrow' => $T('Volumes types', 'Typical volumes'), 'title' => $T('Quel volume pour votre logement ?', 'How much volume is your home?'), 'bg' => 'light', 'rows' => [
                    [$T('Logement', 'Home'), $T('Volume moyen', 'Average volume'), $T('Véhicule', 'Vehicle'), $T('Équipe', 'Crew'), $T('Durée', 'Duration')],
                    [$T('Studio', 'Studio'), $T('10 à 15 m³', '350 to 530 cu ft'), $T('Fourgon 20 m³', '20 m³ van'), $T('2 déménageurs', '2 movers'), $T('Une demi-journée', 'Half a day')],
                    [$T('2 pièces', '1 bedroom'), $T('20 à 25 m³', '700 to 880 cu ft'), $T('Camion 30 m³', '30 m³ truck'), $T('3 déménageurs', '3 movers'), $T('Une journée', 'One day')],
                    [$T('3 pièces', '2 bedrooms'), $T('30 à 40 m³', '1,060 to 1,410 cu ft'), $T('Camion 40 m³', '40 m³ truck'), $T('3 à 4 déménageurs', '3 to 4 movers'), $T('Une journée', 'One day')],
                    [$T('4 pièces', '3 bedrooms'), $T('45 à 55 m³', '1,590 to 1,940 cu ft'), $T('Camion 50 m³', '50 m³ truck'), $T('4 déménageurs', '4 movers'), $T('Un à deux jours', 'One to two days')],
                    [$T('Maison', 'House'), $T('60 m³ et plus', '2,100 cu ft and up'), $T('Semi-remorque', 'Tractor-trailer'), $T('5 déménageurs et plus', '5+ movers'), $T('Deux jours', 'Two days')],
                ], 'note' => $T('Volumes indicatifs : le volume exact est mesuré lors de la visite technique gratuite.', 'Indicative volumes: the exact volume is measured during the free survey.')]),
                B::features($theme, ['eyebrow' => $T('Options', 'Add-ons'), 'title' => $T('Les options à la carte', 'Optional services'), 'cols' => 3, 'items' => [
                    ['building', $T('Monte-meuble', 'Furniture lift'), $T('Pour les étages élevés, les escaliers étroits ou les meubles volumineux.', 'For high floors, narrow stairs or bulky furniture.')],
                    ['music', $T('Piano et objets lourds', 'Pianos and heavy items'), $T('Matériel adapté et équipe formée pour pianos, coffres-forts et billards.', 'Proper equipment and trained crew for pianos, safes and pool tables.')],
                    ['wrench', $T('Démontage et remontage', 'Disassembly and reassembly'), $T('Lits, armoires, cuisines équipées et luminaires.', 'Beds, wardrobes, fitted kitchens and light fixtures.')],
                    ['sparkles', $T('Nettoyage de fin de bail', 'Move-out cleaning'), $T('Un logement rendu propre pour récupérer votre dépôt de garantie.', 'A clean home handed back to get your deposit returned.')],
                    ['file-text', $T('Autorisation de stationnement', 'Parking permit'), $T('Nous faisons la demande auprès de la mairie pour le camion.', 'We apply to the city for the truck parking permit.')],
                    ['recycle', $T('Débarras', 'Junk removal'), $T('Évacuation et recyclage de ce que vous ne gardez pas.', 'Removal and recycling of what you don’t keep.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'office', 'slug' => $u('entreprises', 'office-moves'), 'title' => $T('Entreprises', 'Office moves'),
            'description' => $T('Transfert de bureaux et déménagement d’entreprise : planification, étiquetage, transfert le week-end et réinstallation des postes de travail.', 'Office relocation and business moves: planning, labeling, weekend transfer and workstation reinstallation.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Entreprises', 'Office moves'), 'title' => $T('Vos bureaux transférés, votre activité continue', 'Your offices moved, your business keeps running'), 'intro' => $T('Bureaux, commerces, archives et matériel informatique : un chef de projet dédié et un planning tenu à l’heure près.', 'Offices, stores, archives and IT equipment: a dedicated project manager and a schedule kept to the hour.'),
                    'photo' => ['transport-demenagement-entreprises', 'building-2', $T('Open space vide avec des cartons étiquetés et des chaises empilées avant un transfert de bureaux', 'Empty open-plan office with labeled boxes and stacked chairs before an office move')]]),
                B::pillars($theme, ['eyebrow' => $T('Nos engagements', 'Our commitments'), 'title' => $T('Ce qui compte pour une entreprise', 'What matters to a business'), 'items' => [
                    ['clock', $T('Zéro jour perdu', 'No lost workdays'), $T('Transfert le soir ou le week-end, équipes prêtes le lundi.', 'Evening or weekend moves, teams ready on Monday.')],
                    ['lock', $T('Confidentialité', 'Confidentiality'), $T('Archives scellées, conteneurs fermés et traçabilité.', 'Sealed archives, locked containers and full traceability.')],
                    ['monitor', $T('Informatique', 'IT equipment'), $T('Débranchement, transport antistatique et rebranchement.', 'Disconnection, anti-static transport and reconnection.')],
                    ['recycle', $T('Mobilier usagé', 'Old furniture'), $T('Reprise, don ou recyclage du mobilier que vous ne gardez pas.', 'Buy-back, donation or recycling of furniture you don’t keep.')],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Méthode', 'Method'), 'title' => $T('Un transfert de bureaux en cinq temps', 'An office move in five stages'), 'intro' => $T('De la première visite au premier café dans vos nouveaux locaux.', 'From the first site visit to the first coffee in your new premises.'), 'bg' => 'dark',
                    'buttons' => [[$T('Planifier une visite', 'Schedule a site visit'), $quote]], 'items' => [
                        [$T('Audit des locaux', 'Site audit'), $T('Inventaire du mobilier, du matériel et des archives, contraintes d’accès des deux sites.', 'Inventory of furniture, equipment and archives, access constraints at both sites.')],
                        [$T('Plan d’implantation', 'Floor plan'), $T('Chaque poste reçoit un code couleur et un numéro qui correspondent au nouveau plan.', 'Each workstation gets a color code and number matching the new floor plan.')],
                        [$T('Préparation des équipes', 'Team preparation'), $T('Kits de cartons et consignes remis à chaque collaborateur une semaine avant.', 'Box kits and instructions given to each employee a week before.')],
                        [$T('Transfert', 'Transfer'), $T('Déménagement de nuit ou le week-end, avec un chef de projet sur chaque site.', 'Overnight or weekend move, with a project manager at each site.')],
                        [$T('Réinstallation', 'Reinstallation'), $T('Mobilier remonté, postes rebranchés et tournée de vérification avant le retour des équipes.', 'Furniture reassembled, workstations reconnected and a final check before teams return.')],
                    ]]),
                B::split($theme, [
                    'eyebrow' => $T('Archives et informatique', 'Archives and IT'),
                    'title' => $T('Ce qui ne peut pas se perdre', 'What cannot get lost'),
                    'html' => '<p>'.e($T('Serveurs, écrans, dossiers clients : nous utilisons des caisses fermées à clé, des chariots antistatiques et un inventaire signé au départ comme à l’arrivée.', 'Servers, screens, client files: we use lockable crates, anti-static trolleys and an inventory signed at both departure and arrival.')).'</p>',
                    'bullets' => [$T('Caisses de transport verrouillables', 'Lockable transport crates'), $T('Inventaire contradictoire signé', 'Jointly signed inventory'), $T('Destruction certifiée des archives périmées', 'Certified destruction of outdated records')],
                    'photo' => ['transport-demenagement-archives', 'folder', $T('Déménageur poussant un chariot de caisses de transport fermées dans un couloir de bureaux', 'Mover pushing a trolley of sealed transport crates down an office corridor')],
                    'bg' => 'white',
                ]),
                B::testimonials($theme, ['eyebrow' => $T('Références', 'References'), 'title' => $T('Ils nous ont confié leurs locaux', 'They trusted us with their premises'), 'bg' => 'light', 'items' => [
                    [$T('Un chef de projet joignable à toute heure et un planning respecté à la minute.', 'A project manager reachable at any time and a schedule kept to the minute.'), '[Prénom Nom]', $T('Directrice administrative, cabinet de conseil', 'Administrative director, consulting firm')],
                    [$T('Notre magasin a rouvert dans ses nouveaux locaux en deux jours seulement.', 'Our store reopened in its new premises in just two days.'), '[Prénom Nom]', $T('Gérant, commerce de détail', 'Manager, retail store')],
                    [$T('Archives et serveurs transférés sans un dossier égaré.', 'Archives and servers moved without a single misplaced file.'), '[Prénom Nom]', $T('Responsable informatique, PME', 'IT manager, small business')],
                ]]),
                B::cta($theme, ['title' => $T('Un transfert de locaux en vue ?', 'Planning an office move?'), 'text' => $T('Visite des deux sites et proposition détaillée sous cinq jours ouvrés.', 'Visit of both sites and a detailed proposal within five business days.'),
                    'buttons' => [[$T('Planifier une visite', 'Schedule a site visit'), $quote, 'accent'], [$T('Nous écrire', 'Write to us'), $contact, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'storage', 'slug' => $u('garde-meubles', 'storage'), 'title' => $T('Garde-meubles', 'Storage'),
            'description' => $T('Garde-meubles sécurisé : box fermés de 5 à 20 m³, surveillance permanente, assurance et accès sur rendez-vous, au mois et sans engagement.', 'Secure storage: locked units from 175 to 700 cu ft, round-the-clock monitoring, insurance and access by appointment, month to month.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Garde-meubles', 'Storage'), 'title' => $T('Vos meubles à l’abri, le temps qu’il faut', 'Your furniture kept safe, for as long as you need'), 'intro' => $T('Entre deux logements, pendant des travaux ou une expatriation : stockage au mois, enlèvement et livraison compris.', 'Between homes, during renovations or a stay abroad: monthly storage, with pickup and delivery included.'),
                    'photo' => ['transport-demenagement-garde-meubles', 'warehouse', $T('Allée d’un entrepôt de garde-meubles avec des portes de box numérotées', 'Aisle of a storage facility with numbered unit doors')]]),
                B::pricing($theme, ['eyebrow' => $T('Tarifs', 'Rates'), 'title' => $T('Choisissez la taille de votre box', 'Choose your unit size'), 'intro' => $T('Prix mensuels, assurance comprise. Le premier mois est offert pour tout déménagement réalisé avec nous.', 'Monthly prices, insurance included. First month free with any move booked with us.'), 'url' => $quote, 'bg' => 'white', 'items' => [
                    [$T('Box 5 m³', 'Unit 175 cu ft'), '59', $cur, $T('/ mois', '/ month'), $T('Un studio ou des cartons et quelques meubles.', 'A studio or boxes and a few pieces of furniture.'), [$T('Box fermé individuel', 'Individual locked unit'), $T('Assurance incluse', 'Insurance included'), $T('Accès sur rendez-vous', 'Access by appointment'), '-'.$T('Enlèvement à domicile', 'Home pickup')], $T('Réserver', 'Book')],
                    [$T('Box 10 m³', 'Unit 350 cu ft'), '99', $cur, $T('/ mois', '/ month'), $T('Le contenu d’un 2 pièces.', 'The contents of a one-bedroom.'), [$T('Box fermé individuel', 'Individual locked unit'), $T('Assurance incluse', 'Insurance included'), $T('Accès sur rendez-vous', 'Access by appointment'), $T('Enlèvement à domicile inclus', 'Home pickup included')], $T('Réserver', 'Book'), true, $T('Le plus demandé', 'Most popular')],
                    [$T('Box 20 m³', 'Unit 700 cu ft'), '179', $cur, $T('/ mois', '/ month'), $T('Une maison ou un stock professionnel.', 'A house or business inventory.'), [$T('Box fermé individuel', 'Individual locked unit'), $T('Assurance incluse', 'Insurance included'), $T('Accès sur rendez-vous', 'Access by appointment'), $T('Enlèvement et livraison inclus', 'Pickup and delivery included')], $T('Réserver', 'Book')],
                ]]),
                L::hours($theme, ['eyebrow' => $T('Accès au centre', 'Facility access'), 'title' => $T('Venez chercher un carton quand vous en avez besoin', 'Pick up a box whenever you need it'),
                    'photo' => ['transport-demenagement-entrepot', 'shield-check', $T('Box de stockage ouvert avec des meubles emballés sous housse et des cartons étiquetés', 'Open storage unit with furniture under covers and labeled boxes')],
                    'hours' => [
                        [$T('Lundi – vendredi', 'Monday – Friday'), $T('8 h – 19 h', '8 am – 7 pm')],
                        [$T('Samedi', 'Saturday'), $T('9 h – 17 h', '9 am – 5 pm'), true],
                        [$T('Dimanche', 'Sunday'), $T('Sur rendez-vous', 'By appointment')],
                    ],
                    'items' => [
                        ['shield', $T('Vidéosurveillance et alarme reliées 24 h/24', 'CCTV and alarm monitored 24/7')],
                        ['thermometer', $T('Bâtiment sec, ventilé et hors gel', 'Dry, ventilated, frost-free building')],
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ],
                    'buttons' => [[$T('Réserver un box', 'Book a unit'), $quote]],
                    'bg' => 'light',
                ]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur le garde-meubles', 'Storage questions'), 'items' => [
                    [$T('Y a-t-il une durée minimale ?', 'Is there a minimum term?'), $T('Un mois. Ensuite, le contrat se prolonge de mois en mois et se résilie avec quinze jours de préavis.', 'One month. After that, the contract renews monthly and can be ended with fifteen days’ notice.')],
                    [$T('Puis-je accéder à mes affaires ?', 'Can I access my belongings?'), $T('Oui, sur rendez-vous aux horaires du centre ; nous pouvons aussi vous livrer un carton précis.', 'Yes, by appointment during opening hours; we can also deliver a specific box to you.')],
                    [$T('Que ne peut-on pas stocker ?', 'What can’t be stored?'), $T('Denrées périssables, produits inflammables, animaux et objets illicites.', 'Perishable food, flammable products, animals and illegal items.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'international', 'slug' => 'international', 'title' => 'International',
            'description' => $T('Déménagement international : groupage, conteneur dédié ou fret aérien, formalités douanières, rétroplanning et livraison porte à porte.', 'International relocation: groupage, dedicated container or air freight, customs formalities, planning and door-to-door delivery.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => 'International', 'title' => $T('Changer de pays, pas de déménageur', 'Change countries, not movers'), 'intro' => $T('Un interlocuteur unique du départ à l’arrivée, et des partenaires agréés dans plus de quarante pays.', 'One point of contact from departure to arrival, and accredited partners in more than forty countries.'),
                    'photo' => ['transport-demenagement-international', 'globe', $T('Conteneurs maritimes empilés sur un quai de port au coucher du soleil', 'Shipping containers stacked on a port quay at sunset')]]),
                L::tabs($theme, ['eyebrow' => $T('Modes de transport', 'Shipping options'), 'title' => $T('La bonne solution selon votre volume et votre délai', 'The right option for your volume and timing'), 'bg' => 'white',
                    'photo' => ['transport-demenagement-conteneur', 'box', $T('Déménageurs chargeant des meubles emballés dans un conteneur maritime ouvert', 'Movers loading wrapped furniture into an open shipping container')],
                    'items' => [
                        [$T('Groupage', 'Groupage'), '<p>'.e($T('Vos biens partagent un conteneur avec d’autres déménagements. Idéal de 5 à 20 m³ : le plus économique, avec un délai un peu plus long.', 'Your belongings share a container with other moves. Ideal for 175 to 700 cu ft: the most economical, with slightly longer transit.')).'</p>'],
                        [$T('Conteneur dédié', 'Dedicated container'), '<p>'.e($T('Un conteneur de 20 ou 40 pieds rien que pour vous, chargé chez vous et scellé jusqu’à destination.', 'A 20 or 40-foot container just for you, loaded at your home and sealed until destination.')).'</p>'],
                        [$T('Fret aérien', 'Air freight'), '<p>'.e($T('Pour quelques cartons urgents : vêtements, dossiers, matériel de travail livrés en une à deux semaines.', 'For a few urgent boxes: clothes, files and work equipment delivered in one to two weeks.')).'</p>'],
                        [$T('Route', 'Road'), '<p>'.e($T('Pour les pays voisins : camion direct, sans rupture de charge, avec une date de livraison garantie.', 'For neighboring countries: direct truck, no transshipment, with a guaranteed delivery date.')).'</p>'],
                    ]]),
                M::timeline($theme, ['eyebrow' => $T('Rétroplanning', 'Countdown'), 'title' => $T('Votre déménagement international, semaine après semaine', 'Your international move, week by week'), 'bg' => 'light', 'items' => [
                    [$T('3 mois avant', '3 months before'), $T('Visite et devis', 'Survey and quote'), $T('Inventaire, choix du mode de transport et réservation.', 'Inventory, choice of shipping option and booking.')],
                    [$T('2 mois avant', '2 months before'), $T('Formalités', 'Paperwork'), $T('Liste de colisage, documents de douane et assurance « valeur déclarée ».', 'Packing list, customs documents and declared-value insurance.')],
                    [$T('Jour du départ', 'Departure day'), $T('Emballage export', 'Export packing'), $T('Emballage renforcé, caisses bois si besoin, chargement et scellé.', 'Reinforced packing, wooden crates if needed, loading and sealing.')],
                    [$T('Transit', 'In transit'), $T('Suivi', 'Tracking'), $T('Votre conseiller vous informe à chaque étape du voyage.', 'Your advisor updates you at every stage of the journey.')],
                    [$T('Arrivée', 'Arrival'), $T('Livraison', 'Delivery'), $T('Dédouanement par notre partenaire, livraison, déballage et remontage.', 'Customs clearance by our partner, delivery, unpacking and reassembly.')],
                ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Partir à l’étranger', 'Moving abroad'), 'buttons' => [[$T('Parler à un conseiller', 'Talk to an advisor'), $contact, 'outline']], 'items' => [
                    [$T('Combien de temps dure le transport ?', 'How long does shipping take?'), $T('De quelques jours par la route à six à dix semaines par la mer selon la destination ; l’aérien prend une à deux semaines.', 'From a few days by road to six to ten weeks by sea depending on the destination; air freight takes one to two weeks.')],
                    [$T('Dois-je payer des droits de douane ?', 'Will I pay customs duties?'), $T('Dans la plupart des pays, les effets personnels d’un changement de résidence sont exonérés sous conditions. Nous vous indiquons les règles du pays d’arrivée.', 'In most countries, personal effects for a change of residence are exempt under conditions. We explain the rules of your destination country.')],
                    [$T('Puis-je emporter ma voiture ?', 'Can I bring my car?'), $T('Oui, en conteneur ou en roulier ; nous vérifions d’abord les règles d’importation du pays.', 'Yes, by container or roll-on/roll-off; we first check the country’s import rules.')],
                ]]),
                B::cta($theme, ['title' => $T('Un projet d’expatriation ?', 'Planning to relocate abroad?'), 'text' => $T('Recevez une estimation pour votre destination et un rétroplanning personnalisé.', 'Get an estimate for your destination and a personalized countdown.'),
                    'buttons' => [[$T('Demander une estimation', 'Request an estimate'), $quote, 'accent']]]),
            ]];

        $pages[] = ['key' => 'quote', 'slug' => $u('devis', 'quote'), 'title' => $T('Devis', 'Quote'),
            'description' => $T('Demande de devis de déménagement détaillé : adresses, accès, volume, formule et options. Visite technique gratuite et prix ferme sous 24 heures.', 'Detailed moving quote request: addresses, access, volume, package and add-ons. Free survey and fixed price within 24 hours.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Devis gratuit', 'Free quote'), 'title' => $T('Votre devis détaillé, ferme et sans surprise', 'Your detailed quote, fixed and with no surprises'), 'intro' => $T('Plus vos informations sont précises, plus le prix l’est aussi. Comptez cinq minutes.', 'The more precise your details, the more precise the price. It takes five minutes.'),
                    'photo' => ['transport-demenagement-devis', 'clipboard', $T('Conseiller en déménagement mesurant un meuble avec une tablette à la main lors d’une visite', 'Moving advisor measuring furniture with a tablet in hand during a home survey')]]),
                L::formSection($theme, ['eyebrow' => $T('Votre projet', 'Your move'), 'title' => $T('Décrivez votre déménagement', 'Describe your move'), 'intro' => $T('Un conseiller vous rappelle pour fixer une visite technique gratuite, chez vous ou en vidéo.', 'An advisor calls you back to set up a free survey, at your home or by video.'), 'bg' => 'light',
                    'form_title' => $T('Demande de devis', 'Quote request'), 'form_name' => $T('Devis détaillé', 'Detailed quote'), 'anchor' => 'devis',
                    'items' => [
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['circle-check', $T('Devis gratuit et sans engagement', 'Free, no-obligation quote')],
                    ],
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('8 h – 19 h', '8 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('9 h – 13 h', '9 am – 1 pm')]],
                    'fields' => [
                        ['text', $T('Nom et prénom', 'Full name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true],
                        ['text', $T('Adresse de départ', 'Moving from (address)'), 'adresse-depart', true],
                        ['select', $T('Étage au départ', 'Floor at origin'), 'etage-depart', false, '50', [$T('Rez-de-chaussée', 'Ground floor'), $T('1er ou 2e étage', '1st or 2nd floor'), $T('3e étage et plus', '3rd floor and up')]],
                        ['select', $T('Ascenseur au départ', 'Elevator at origin'), 'ascenseur-depart', false, '50', [$T('Oui', 'Yes'), $T('Non', 'No')]],
                        ['text', $T('Adresse d’arrivée', 'Moving to (address)'), 'adresse-arrivee', true],
                        ['select', $T('Étage à l’arrivée', 'Floor at destination'), 'etage-arrivee', false, '50', [$T('Rez-de-chaussée', 'Ground floor'), $T('1er ou 2e étage', '1st or 2nd floor'), $T('3e étage et plus', '3rd floor and up')]],
                        ['select', $T('Ascenseur à l’arrivée', 'Elevator at destination'), 'ascenseur-arrivee', false, '50', [$T('Oui', 'Yes'), $T('Non', 'No')]],
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['select', $T('Logement', 'Home'), 'logement', true, '50', $housing],
                        ['radio', $T('Formule', 'Package'), 'formule', true, '100', [$T('Économique', 'Economy'), 'Standard', $T('Clé en main', 'Full service')]],
                        ['checkboxes', $T('Options', 'Add-ons'), 'options', false, '100', [$T('Garde-meubles', 'Storage'), $T('Monte-meuble', 'Furniture lift'), $T('Piano ou objet lourd', 'Piano or heavy item'), $T('Nettoyage', 'Cleaning')]],
                        ['textarea', $T('Précisions (objets fragiles, accès, stationnement…)', 'Details (fragile items, access, parking…)'), 'message', false],
                    ],
                    'button' => $T('Envoyer ma demande de devis', 'Send my quote request'),
                    'success' => $T('Merci ! Votre demande est bien reçue : un conseiller vous rappelle sous 24 heures.', 'Thank you! Your request has been received: an advisor will call you back within 24 hours.'),
                ]),
                L::numbered($theme, ['eyebrow' => $T('Transparence', 'Transparency'), 'title' => $T('Ce qui fait le prix de votre déménagement', 'What determines your moving price'), 'items' => [
                    [$T('Le volume', 'Volume'), $T('Mesuré pièce par pièce lors de la visite : il détermine le véhicule et la taille de l’équipe.', 'Measured room by room during the survey: it sets the vehicle and crew size.')],
                    [$T('La distance', 'Distance'), $T('Kilomètres parcourus, péages et, au-delà d’une journée de route, nuit de l’équipe.', 'Miles driven, tolls and, beyond one day on the road, the crew’s overnight stay.')],
                    [$T('Les accès', 'Access'), $T('Étages, ascenseur, distance de portage et stationnement aux deux adresses.', 'Floors, elevator, carrying distance and parking at both addresses.')],
                    [$T('La formule et les options', 'Package and add-ons'), $T('Ce que nous emballons pour vous, monte-meuble, garde-meubles ou nettoyage.', 'What we pack for you, furniture lift, storage or cleaning.')],
                ]]),
            ]];

        $pages[] = ['key' => 'tips', 'slug' => $u('conseils', 'moving-tips'), 'title' => $T('Conseils', 'Moving tips'),
            'description' => $T('Conseils pour bien déménager : rétroplanning, emballage des objets fragiles, démarches administratives et déménagement à l’étranger.', 'Tips for a smooth move: countdown checklist, packing fragile items, change-of-address tasks and moving abroad.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Conseils', 'Moving tips'), 'title' => $T('Bien préparer son déménagement', 'Getting ready for your move'), 'intro' => $T('Les astuces de nos chefs d’équipe, testées sur des milliers de déménagements.', 'Tips from our crew leaders, tested on thousands of moves.'),
                    'photo' => ['transport-demenagement-conseils', 'lightbulb', $T('Femme écrivant au feutre sur un carton dans un appartement en cours de déménagement', 'Woman writing with a marker on a box in an apartment mid-move')]]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire le conseil', 'Read the tip')]),
                B::schedule($theme, ['eyebrow' => $T('Aide-mémoire', 'Checklist'), 'title' => $T('À ne pas oublier', 'Don’t forget'), 'groups' => [
                    [$T('Un mois avant', 'One month before'), [
                        ['file-text', $T('Prévenir votre propriétaire ou votre syndic', 'Notify your landlord or building manager')],
                        ['zap', $T('Transférer électricité, internet et assurance habitation', 'Transfer utilities, internet and home insurance')],
                        ['mail', $T('Faire suivre votre courrier', 'Set up mail forwarding')],
                    ]],
                    [$T('La veille', 'The day before'), [
                        ['droplet', $T('Dégivrer et vider le réfrigérateur', 'Defrost and empty the fridge')],
                        ['briefcase', $T('Préparer un sac avec papiers, chargeurs et médicaments', 'Pack a bag with documents, chargers and medicine')],
                        ['key', $T('Rassembler toutes les clés', 'Gather all the keys')],
                    ]],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez notre entreprise de déménagement : questions, visite technique, garde-meubles ou international. Réponse sous 24 heures ouvrées.', 'Contact our moving company about questions, a home survey, storage or international moves. Reply within one business day.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => 'Contact', 'title' => $T('Parlons de votre déménagement', 'Let’s talk about your move'), 'intro' => $T('Une question, un conseil, une visite à planifier ? Notre équipe vous répond du lundi au samedi.', 'A question, some advice, a survey to schedule? Our team answers Monday through Saturday.'),
                    'photo' => ['transport-demenagement-contact', 'headphones', $T('Conseillère avec un casque téléphonique souriant dans un bureau lumineux', 'Smiling advisor wearing a headset in a bright office')]]),
                B::contact($theme, [
                    'title' => $T('Écrivez-nous', 'Write to us'), 'intro' => $T('Pour un devis chiffré, utilisez plutôt notre formulaire détaillé.', 'For a priced quote, please use our detailed form instead.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Lundi – vendredi 8 h – 19 h, samedi 9 h – 13 h', 'Monday – Friday 8 am – 7 pm, Saturday 9 am – 1 pm')],
                    ],
                    'social' => ['facebook', 'instagram', 'whatsapp'],
                    'subject' => true,
                    'button' => $T('Envoyer mon message', 'Send my message'),
                    'bg' => 'white',
                ]),
                L::zones($theme, ['eyebrow' => $T('Nos agences', 'Our branches'), 'title' => $T('Près de chez vous', 'Close to you'), 'intro' => $T('Visite technique gratuite dans toute la zone couverte par nos agences.', 'Free survey anywhere within the area covered by our branches.'), 'bg' => 'light',
                    'radius' => [150, ' km', $T('autour de chaque agence pour la visite gratuite', 'around each branch for the free survey')],
                    'note' => $T('Au-delà, visite technique en vidéo.', 'Further away, we survey by video.'),
                    'zones' => ['[Ville 1]', '[Ville 2]', '[Ville 3]', '[Ville 4]', '[Ville 5]', '[Ville 6]', '[Ville 7]', '[Ville 8]'],
                    'buttons' => [[$T('Demander un devis', 'Get a quote'), $quote]]]),
                B::faq($theme, ['title' => $T('Avant de nous contacter', 'Before you contact us'), 'items' => [
                    [$T('Sous quel délai répondez-vous ?', 'How quickly do you reply?'), $T('Sous 24 heures ouvrées, par téléphone ou par e-mail selon votre préférence.', 'Within one business day, by phone or email as you prefer.')],
                    [$T('La visite technique est-elle payante ?', 'Is the survey charged?'), $T('Non, elle est gratuite et sans engagement, sur place ou en vidéo.', 'No, it is free and without obligation, on site or by video.')],
                    [$T('Peut-on modifier la date après réservation ?', 'Can I change the date after booking?'), $T('Oui, sans frais jusqu’à quinze jours avant, selon nos disponibilités.', 'Yes, free of charge up to fifteen days before, subject to availability.')],
                ]]),
            ]];

        $blogData = [
            'base' => $u('conseils', 'moving-tips'),
            'title' => $T('Conseils', 'Moving tips'),
            'categories' => ['preparation' => $T('Préparation', 'Planning'), 'emballage' => $T('Emballage', 'Packing'), 'international' => 'International'],
            'posts' => [
                ['key' => 'retroplanning', 'slug' => $u('retroplanning-demenagement', 'moving-countdown'), 'category' => 'preparation', 'tags' => [$T('Organisation', 'Organization')],
                    'title' => $T('Le rétroplanning d’un déménagement réussi', 'The countdown to a successful move'),
                    'excerpt' => $T('Huit semaines, quatre étapes : ce qu’il faut faire et quand, pour arriver serein au jour J.', 'Eight weeks, four stages: what to do and when, to reach moving day stress-free.'),
                    'photo' => ['transport-demenagement-article-planning', 'calendar-days', $T('Calendrier mural annoté à côté de cartons de déménagement empilés', 'Annotated wall calendar next to stacked moving boxes')],
                    'heading' => $T('Commencer par trier', 'Start by sorting'),
                    'body' => [
                        $T('Huit semaines avant, réservez votre déménageur et faites le tri : chaque objet donné ou vendu, c’est du volume en moins sur le devis.', 'Eight weeks before, book your mover and declutter: every item you give away or sell is volume off your quote.'),
                        $T('Un mois avant, lancez les démarches : bail, énergie, internet, assurance, réexpédition du courrier et changement d’adresse auprès des organismes.', 'One month before, start the paperwork: lease, utilities, internet, insurance, mail forwarding and change of address with organizations.'),
                        $T('La dernière semaine, emballez pièce par pièce en commençant par celles que vous utilisez le moins, et gardez un sac « premier soir ».', 'In the last week, pack room by room starting with the ones you use least, and keep a “first night” bag.'),
                    ]],
                ['key' => 'fragile', 'slug' => $u('emballer-objets-fragiles', 'packing-fragile-items'), 'category' => 'emballage', 'tags' => [$T('Astuces', 'Tips')],
                    'title' => $T('Emballer la vaisselle et les objets fragiles', 'Packing dishes and fragile items'),
                    'excerpt' => $T('Papier, position des assiettes, cartons pleins : les gestes des déménageurs professionnels.', 'Paper, plate position, full boxes: the techniques of professional movers.'),
                    'photo' => ['transport-demenagement-article-fragile', 'package', $T('Mains emballant des verres à pied dans du papier de soie au-dessus d’un carton', 'Hands wrapping stemmed glasses in tissue paper above a box')],
                    'quote' => $T('« Un carton à moitié vide est un carton qui s’écrase. »', '“A half-empty box is a box that gets crushed.”'),
                    'body' => [
                        $T('Utilisez des petits cartons pour le lourd et le fragile : un carton de vaisselle ne devrait pas dépasser quinze kilos.', 'Use small boxes for heavy and fragile items: a box of dishes shouldn’t exceed thirty pounds.'),
                        $T('Placez les assiettes sur la tranche, jamais à plat, chacune emballée dans du papier, et calez les vides avec du papier froissé.', 'Stand plates on their edge, never flat, each wrapped in paper, and fill gaps with crumpled paper.'),
                        $T('Écrivez « fragile » et le sens du carton sur plusieurs faces, ainsi que la pièce de destination.', 'Write “fragile” and an arrow showing which way up on several sides, plus the destination room.'),
                    ]],
                ['key' => 'expatriation', 'slug' => $u('demenager-a-l-etranger', 'moving-abroad'), 'category' => 'international', 'tags' => [$T('Douane', 'Customs')],
                    'title' => $T('Déménager à l’étranger : les formalités à anticiper', 'Moving abroad: the paperwork to plan for'),
                    'excerpt' => $T('Liste de colisage, documents de résidence, objets interdits : ce que demande la douane.', 'Packing list, residence documents, prohibited items: what customs requires.'),
                    'photo' => ['transport-demenagement-article-international', 'plane', $T('Passeport et documents de voyage posés sur un carton de déménagement', 'Passport and travel documents lying on a moving box')],
                    'heading' => $T('La liste de colisage', 'The packing list'),
                    'body' => [
                        $T('Chaque pays a ses règles, mais tous demandent une liste de colisage détaillée : contenu de chaque carton et valeur estimée.', 'Every country has its rules, but all require a detailed packing list: contents of each box and estimated value.'),
                        $T('Rassemblez tôt les justificatifs de votre changement de résidence : contrat de travail, bail ou titre de séjour selon le pays.', 'Gather proof of your change of residence early: employment contract, lease or residence permit depending on the country.'),
                        $T('Renseignez-vous sur les objets soumis à autorisation, comme les plantes, certains aliments ou les médicaments.', 'Check which items require authorization, such as plants, certain foods or medicines.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Particuliers', 'Home moves'), 'url' => $homeMoves],
                    ['label' => $T('Entreprises', 'Office moves'), 'url' => $office],
                    ['label' => $T('Garde-meubles', 'Storage'), 'url' => $storage],
                    ['label' => 'International', 'url' => $intl],
                    ['label' => $T('Conseils', 'Tips'), 'url' => $tips],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Devis gratuit', 'Free quote'),
                'cta_url' => $quote,
                'footer_text' => $T('Déménagement de particuliers et d’entreprises, garde-meubles et international : une équipe, un prix ferme et vos biens assurés.', 'Home and office moves, storage and international relocation: one crew, a fixed price and your belongings insured.'),
                'footer_links' => [
                    ['label' => $T('Devis gratuit', 'Free quote'), 'url' => $quote],
                    ['label' => $T('Garde-meubles', 'Storage'), 'url' => $storage],
                    ['label' => $T('Conseils', 'Tips'), 'url' => $tips],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
