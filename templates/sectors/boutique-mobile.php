<?php

/*
 * Pack « Ordinateurs, téléphones et accessoires » (secteur Boutiques en ligne) : 8 pages,
 * en français et en anglais, et une boutique de démonstration (18 articles, 6 rayons).
 * Esprit grand magasin : liste des rayons dès l'accueil, promotions, choix par usage,
 * tableau de compatibilité, paiement en plusieurs fois, équipement des écoles et bureaux.
 * Les textes sont des exemples réalistes à personnaliser. Les liens internes sont écrits
 * avec les adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\MediaBlocks as M;
use App\Templates\ShopBlocks as S;
use App\Templates\StructureBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Boutiques en ligne', 'en' => 'Online stores'],
        'icon' => 'shopping-bag',
        'keywords' => ['ordinateurs', 'téléphones', 'smartphones', 'accessoires', 'informatique', 'tablettes', 'imprimantes', 'coques', 'chargeurs', 'computers', 'phones', 'laptops', 'tablets', 'accessories'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'smartphone') => ['boutique-mobile-'.$slot, $icon, $T($fr, $en)];
        $color = $T('Couleur', 'Color');
        $storage = $T('Stockage', 'Storage');
        $black = $T('Noir', 'Black');
        $white = $T('Blanc', 'White');
        $blue = $T('Bleu', 'Blue');
        $gb = fn (int $n) => $n.$T(' Go', ' GB');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'MOB', 'ratio' => '1:1',
            'categories' => [
                'telephones' => [$T('Téléphones', 'Phones'), $T('Débloqués, double carte, garantis deux ans.', 'Unlocked, dual SIM, two-year warranty.'), $ph('rayon-telephones', 'Téléphones présentés côte à côte', 'Phones side by side')],
                'ordinateurs' => [$T('Ordinateurs portables', 'Laptops'), $T('Pour étudier, travailler ou créer.', 'For studying, working or creating.'), $ph('rayon-ordinateurs', 'Ordinateur portable ouvert sur une table', 'Open laptop on a table', 'laptop')],
                'tablettes' => [$T('Tablettes', 'Tablets'), $T('Pour lire, dessiner et regarder.', 'For reading, drawing and watching.'), $ph('rayon-tablettes', 'Tablette tenue à deux mains', 'Tablet held in both hands', 'monitor')],
                'charge' => [$T('Charge et batteries', 'Charging and power'), $T('Chargeurs, câbles et batteries de secours.', 'Chargers, cables and power banks.'), $ph('rayon-charge', 'Téléphone en charge sur un bureau', 'Phone charging on a desk', 'zap')],
                'protection' => [$T('Coques et protections', 'Cases and protection'), $T('Pour survivre aux chutes.', 'To survive a fall.'), $ph('rayon-protection', 'Coque de protection d’un téléphone', 'Phone protective case', 'shield')],
                'bureau' => [$T('Bureau et stockage', 'Desk and storage'), $T('Imprimantes, souris, disques et réseau.', 'Printers, mice, drives and networking.'), $ph('rayon-bureau', 'Bureau équipé d’accessoires informatiques', 'Desk with computer accessories', 'server')],
            ],
            'products' => [
                'verre' => [$T('Verre trempé, lot de 2', 'Tempered glass, pack of 2'), 'protection', 12, $T("Posé en deux minutes grâce au gabarit fourni.\nGarde la sensibilité de l’écran.", "Applied in two minutes with the included guide.\nKeeps the screen responsive."), $ph('produit-verre', 'Écran de téléphone vu de près', 'Phone screen close up')],
                'support' => [$T('Support pliant en aluminium', 'Foldable aluminum stand'), 'bureau', 19, $T("Pour téléphone ou tablette, angle réglable.\nSe range dans une poche.", "For phones and tablets, adjustable angle.\nFolds into a pocket."), $ph('produit-support', 'Téléphone posé sur un support', 'Phone on a stand')],
                'cle' => [$T('Clé USB double connecteur', 'Dual-connector USB drive'), 'bureau', 15, $T("Passe du téléphone à l’ordinateur sans câble.\nCapuchon rotatif.", "Moves files from phone to computer without a cable.\nSwivel cap."), $ph('produit-cle', 'Clé USB posée sur une table', 'USB flash drive on a table', 'database'), ['options' => [$storage => [$gb(64), $gb(128)]], 'prices' => [$gb(128) => 22]]],
                'cable' => [$T('Câble renforcé, 1,5 m', 'Reinforced cable, 1.5 m'), 'charge', 11, $T("Charge rapide et transfert de données.\nEmbouts renforcés, garantis à vie.", "Fast charging and data transfer.\nReinforced ends, guaranteed for life."), $ph('produit-cable', 'Câble de charge enroulé', 'Coiled charging cable', 'zap')],
                'souris' => [$T('Souris et clavier sans fil', 'Wireless mouse and keyboard'), 'bureau', 35, $T("Un seul récepteur pour les deux.\nPiles fournies.", "One receiver for both.\nBatteries included."), $ph('produit-souris', 'Clavier et souris sans fil', 'Wireless keyboard and mouse', 'laptop')],
                'disque' => [$T('Disque externe SSD', 'Portable SSD'), 'bureau', 89, $T("Dix fois plus rapide qu’un disque classique.\nRésiste à une chute de deux mètres.", "Ten times faster than a regular drive.\nSurvives a two-meter drop."), $ph('produit-disque', 'Disque dur externe et son câble', 'External drive with its cable', 'database'), ['options' => [$storage => [$gb(500), $T('1 To', '1 TB')]], 'prices' => [$T('1 To', '1 TB') => 129]]],
                'routeur' => [$T('Routeur Wi-Fi double bande', 'Dual-band Wi-Fi router'), 'bureau', 59, $T("Couvre un appartement de 120 m².\nInstallation guidée en cinq minutes.", "Covers a 1,300 sq ft home.\nGuided setup in five minutes."), $ph('produit-routeur', 'Routeur Wi-Fi avec ses antennes', 'Wi-Fi router with antennas', 'wifi')],
                'imprimante' => [$T('Imprimante à réservoirs', 'Ink tank printer'), 'bureau', 179, $T("Imprime 6 000 pages sans racheter d’encre.\nScanne et copie, sans fil.", "Prints 6,000 pages without buying ink.\nScans and copies, wirelessly."), $ph('produit-imprimante', 'Imprimante sur un bureau', 'Printer on a desk', 'file-text'), ['compare' => 209]],
                'ecouteurs' => [$T('Écouteurs sans fil Duo', 'Duo wireless earbuds'), 'charge', 39, $T("Vingt-quatre heures avec le boîtier.\nAppels clairs même dans la rue.", "Twenty-four hours with the case.\nClear calls, even in the street."), $ph('produit-ecouteurs', 'Écouteurs sans fil et leur boîtier', 'Wireless earbuds and their case', 'headphones'), ['options' => [$color => [$white, $black]]]],
                'coque' => [$T('Coque antichoc transparente', 'Clear shockproof case'), 'protection', 18, $T("Coins renforcés, ne jaunit pas.\nCompatible avec la charge sans fil.", "Reinforced corners, won’t yellow.\nWorks with wireless charging."), $ph('produit-coque', 'Téléphone dans sa coque de protection', 'Phone in a protective case', 'shield'), ['featured' => true, 'options' => [$T('Taille', 'Size') => [$T('6,1 pouces', '6.1 inch'), $T('6,7 pouces', '6.7 inch')]]]],
                'sacoche' => [$T('Sacoche pour ordinateur 15 pouces', '15-inch laptop bag'), 'protection', 45, $T("Compartiment rembourré et poche pour le chargeur.\nToile déperlante.", "Padded compartment and a charger pocket.\nWater-repellent canvas."), $ph('produit-sacoche', 'Sacoche d’ordinateur portable', 'Laptop bag', 'briefcase')],
                'chargeur' => [$T('Chargeur rapide 65 W, 3 ports', '65 W fast charger, 3 ports'), 'charge', 42, $T("Ordinateur, tablette et téléphone sur la même prise.\nAdaptateurs de voyage inclus.", "Laptop, tablet and phone on a single outlet.\nTravel adapters included."), $ph('produit-chargeur', 'Chargeur branché avec un téléphone', 'Plugged-in charger with a phone', 'zap'), ['featured' => true]],
                'batterie' => [$T('Batterie de secours 20 000 mAh', '20,000 mAh power bank'), 'charge', 49, $T("Quatre charges complètes d’un téléphone.\nAutorisée en cabine d’avion.", "Four full phone charges.\nAllowed in aircraft cabins."), $ph('produit-batterie', 'Batterie externe reliée à un téléphone', 'Power bank connected to a phone', 'zap'), ['featured' => true, 'compare' => 59]],
                'tablette' => [$T('Tablette Page 11', 'Page 11 tablet'), 'tablettes', 279, $T("Écran 11 pouces, stylet inclus, douze heures d’autonomie.\nContrôle parental en un geste.", "11-inch screen, stylus included, twelve-hour battery.\nParental controls in one tap."), $ph('produit-tablette', 'Tablette et stylet sur une table', 'Tablet and stylus on a table', 'monitor'), ['featured' => true, 'options' => [$storage => [$gb(128), $gb(256)]], 'prices' => [$gb(256) => 329]]],
                'etudiant' => [$T('Portable Campus 14', 'Campus 14 laptop'), 'ordinateurs', 449, $T("Léger, silencieux, dix heures d’autonomie.\nSuite bureautique installée.", "Light, silent, ten-hour battery.\nOffice software installed."), $ph('produit-etudiant', 'Ordinateur portable léger pour étudiant', 'Light student laptop', 'laptop'), ['featured' => true, 'compare' => 499]],
                'createur' => [$T('Portable Studio 16', 'Studio 16 laptop'), 'ordinateurs', 1290, $T("Processeur 12 cœurs, carte graphique dédiée, écran calibré.\nPour le montage, le dessin et le jeu.", "12-core processor, dedicated graphics, calibrated screen.\nFor editing, drawing and gaming."), $ph('produit-createur', 'Ordinateur portable puissant à grand écran', 'Powerful large-screen laptop', 'laptop'), ['featured' => true, 'options' => [$T('Mémoire', 'Memory') => [$gb(16), $gb(32)]], 'prices' => [$gb(32) => 1450]]],
                'essentiel' => [$T('Téléphone Simple 4', 'Simple 4 phone'), 'telephones', 159, $T("Grand écran, deux jours d’autonomie, double carte SIM.\nL’essentiel, bien fait.", "Large screen, two-day battery, dual SIM.\nThe essentials, done well."), $ph('produit-essentiel', 'Téléphone tenu en main', 'Phone held in a hand'), ['featured' => true, 'options' => [$color => [$black, $blue]]]],
                'phare' => [$T('Téléphone Vista 8', 'Vista 8 phone'), 'telephones', 649, $T("Triple appareil photo, écran fluide, charge complète en quarante minutes.\nSept ans de mises à jour.", "Triple camera, smooth display, full charge in forty minutes.\nSeven years of updates."), $ph('produit-phare', 'Téléphone haut de gamme vu de dos', 'Premium phone seen from the back'), ['featured' => true, 'compare' => 729, 'options' => [$storage => [$gb(128), $gb(256)]], 'prices' => [$gb(256) => 729], 'gallery' => [$ph('produit-phare-ecran', 'Écran allumé d’un téléphone', 'Phone with its screen on')]]],
            ],
            'delivery' => [
                [$T('Livraison à domicile', 'Home delivery'), 5, 99, $T('1 à 3 jours ouvrés', '1 to 3 business days')],
                [$T('Point relais', 'Pickup point'), 3, 99, $T('2 à 4 jours ouvrés', '2 to 4 business days')],
            ],
            'pickup' => [$T('Retrait au magasin', 'Store pickup'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $choose = $u('/bien-choisir', '/buying-guide');
        $pay = $u('/payer-en-plusieurs-fois', '/pay-in-installments');
        $fit = $u('/compatibilite', '/compatibility');
        $pro = $u('/ecoles-et-entreprises', '/schools-and-businesses');
        $help = $u('/livraison-et-garantie', '/shipping-and-warranty');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Téléphones, ordinateurs portables, tablettes et accessoires : garantie deux ans, paiement en plusieurs fois, livraison rapide ou retrait au magasin.', 'Phones, laptops, tablets and accessories: two-year warranty, installments, fast delivery or store pickup.'),
            'sections' => [
                S::heroMarket($theme, [
                    'menu_title' => $T('Tous les rayons', 'All departments'), 'menu' => [
                        ['smartphone', $T('Téléphones', 'Phones'), S::url('telephones')], ['laptop', $T('Ordinateurs portables', 'Laptops'), S::url('ordinateurs')], ['monitor', $T('Tablettes', 'Tablets'), S::url('tablettes')],
                        ['zap', $T('Charge et batteries', 'Charging and power'), S::url('charge')], ['shield', $T('Coques et protections', 'Cases and protection'), S::url('protection')], ['server', $T('Bureau et stockage', 'Desk and storage'), S::url('bureau')],
                        ['building-2', $T('Écoles et entreprises', 'Schools and businesses'), $pro], ['credit-card', $T('Payer en plusieurs fois', 'Pay in installments'), $pay],
                    ],
                    'photo' => $ph('accueil', 'Bureau avec ordinateur portable et téléphone', 'Desk with a laptop and a phone', 'laptop'),
                    'eyebrow' => $T('La rentrée des appareils', 'Fresh start deals'), 'title' => $T('Votre prochain ordinateur est ici', 'Your next computer is here'), 'text' => $T('Configuré, mis à jour et prêt à servir dès l’ouverture du carton.', 'Set up, updated and ready to use straight out of the box.'),
                    'buttons' => [[$T('Voir les ordinateurs', 'Shop laptops'), S::url('ordinateurs')]],
                    'offers' => [
                        [$ph('offre-telephone', 'Main tenant un téléphone récent', 'Hand holding a recent phone'), 'Vista 8', S::url('telephones'), $T('649 € au lieu de 729 €', '$649 instead of $729')],
                        [$ph('offre-charge', 'Accessoires de charge sur une table', 'Charging accessories on a table', 'zap'), $T('Charge rapide', 'Fast charging'), S::url('charge'), $T('Dès 11 €', 'From $11')],
                    ],
                ]),
                S::perks($theme, ['items' => [
                    ['shield-check', $T('Garantie deux ans', 'Two-year warranty'), $T('Pièces et main-d’œuvre', 'Parts and labor')],
                    ['credit-card', $T('En 3 ou 10 fois', 'In 3 or 10 payments'), $T('Carte, mobile ou virement', 'Card, mobile or transfer')],
                    ['truck', $T('Livré sous 3 jours', 'Delivered in 3 days'), $T('Offert dès 99 €', 'Free over $99')],
                    ['settings', $T('Prêt à l’emploi', 'Ready to use'), $T('Données transférées sur demande', 'Data transferred on request')],
                ]]),
                S::products($theme, ['title' => $T('Téléphones et tablettes', 'Phones and tablets'), 'more' => [$T('Tous les téléphones', 'All phones'), S::url('telephones')], 'products' => ['phare', 'essentiel', 'tablette', 'ecouteurs'], 'cols' => 4, 'show_category' => true, 'title_size' => 32]),
                L::promoGrid($theme, ['bg' => 'light', 'align' => 'center', 'title' => $T('Pour quel usage ?', 'What will you use it for?'), 'items' => [
                    [...$ph('usage-etudier', 'Étudiante travaillant sur un ordinateur portable', 'Student working on a laptop', 'graduation-cap'), $T('Étudier', 'Studying'), $T('Léger, endurant, à petit prix', 'Light, long-lasting, affordable'), $T('Nos portables à moins de 500 €, bureautique comprise.', 'Our laptops under $500, office software included.'), $T('Voir les portables', 'See laptops'), S::url('ordinateurs')],
                    [...$ph('usage-creer', 'Écran affichant un logiciel de création', 'Screen showing creative software', 'palette'), $T('Créer', 'Creating'), $T('De la puissance en réserve', 'Power to spare'), $T('Montage, dessin, jeu.', 'Editing, drawing, gaming.'), $T('Bien choisir', 'Buying guide'), $choose],
                    [...$ph('usage-equiper', 'Équipe réunie autour d’ordinateurs', 'Team gathered around computers', 'building-2'), $T('Équiper', 'Equipping'), $T('Une classe, un bureau', 'A classroom, an office'), $T('Devis sous 24 heures.', 'Quote within 24 hours.'), $T('Demander un devis', 'Get a quote'), $pro],
                ]]),
                S::products($theme, ['title' => $T('Ordinateurs et bureau', 'Computers and desk'), 'more' => [$T('Tous les ordinateurs', 'All laptops'), S::url('ordinateurs')], 'products' => ['etudiant', 'createur', 'imprimante', 'disque'], 'cols' => 4, 'show_category' => true, 'title_size' => 32]),
                S::products($theme, ['title' => $T('Les accessoires qui changent tout', 'Accessories that make the difference'), 'bg' => 'dark', 'more' => [$T('Vérifier la compatibilité', 'Check compatibility'), $fit], 'products' => ['batterie', 'chargeur', 'coque', 'sacoche', 'cable', 'souris'], 'cols' => 6, 'cols_tablet' => 3, 'gap' => 16, 'button' => false, 'card_bg' => '#ffffff', 'style' => 'border', 'title_size' => 32]),
                B::testimonials($theme, ['bg' => 'white', 'title' => $T('Ils sont repartis équipés', 'They left well equipped'), 'items' => [
                    [$T('On a transféré toutes mes photos pendant que je choisissais une coque.', 'They moved all my photos over while I was picking a case.'), 'Nadia B.', $T('Infirmière', 'Nurse')],
                    [$T('Payé en dix fois, livré en deux jours. Mon fils a eu son ordinateur pour la rentrée.', 'Paid in ten installments, delivered in two days. My son had his laptop for the start of term.'), 'Marc T.', $T('Père de famille', 'Father')],
                    [$T('Vingt portables pour notre école, tous préparés de la même façon.', 'Twenty laptops for our school, all set up the same way.'), 'Grace M.', $T('Directrice d’école', 'School principal')],
                ]]),
            ]];

        $pages[] = ['key' => 'choose', 'slug' => $u('bien-choisir', 'buying-guide'), 'title' => $T('Bien choisir', 'Buying guide'),
            'description' => $T('Mémoire, stockage, écran : quel ordinateur et quel téléphone pour votre usage, en clair.', 'Memory, storage, screen: which computer and phone for your needs, in plain words.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Guide', 'Guide'), 'title' => $T('Bien choisir, sans jargon', 'Choose well, without the jargon'), 'intro' => $T('Partez de ce que vous faites chaque jour. Le reste en découle.', 'Start from what you do every day. The rest follows.')]),
                M::table($theme, ['title' => $T('Quel ordinateur ?', 'Which computer?'), 'bg' => 'white', 'rows' => [
                    [$T('Vous…', 'You…'), $T('Mémoire', 'Memory'), $T('Stockage', 'Storage'), $T('Notre choix', 'Our pick')],
                    [$T('étudiez, écrivez, naviguez', 'study, write, browse'), $gb(8), $gb(256), 'Campus 14'],
                    [$T('travaillez au bureau', 'do office work'), $gb(16), $gb(512), 'Campus 14'],
                    [$T('montez des vidéos ou jouez', 'edit video or play games'), $gb(32), $T('1 To', '1 TB'), 'Studio 16'],
                ], 'note' => $T('La mémoire compte plus que le processeur pour la sensation de rapidité.', 'For everyday speed, memory matters more than the processor.')]),
                S::products($theme, ['title' => $T('Les modèles cités', 'The models mentioned'), 'products' => ['etudiant', 'createur'], 'cols' => 2, 'ratio' => '4:3', 'bg' => 'light', 'excerpt' => true]),
                L::numbered($theme, ['title' => $T('Et pour un téléphone ?', 'What about a phone?'), 'items' => [
                    [$T('L’autonomie', 'Battery life'), $T('C’est ce que vous remarquerez chaque soir. Visez deux jours d’usage léger.', 'It’s what you’ll notice every evening. Aim for two days of light use.')],
                    [$T('Les mises à jour', 'Updates'), $T('Demandez pendant combien d’années. C’est la vraie durée de vie de l’appareil.', 'Ask for how many years. That’s the device’s real lifespan.')],
                    [$T('L’appareil photo', 'Camera'), $T('Comparez une photo prise le soir, pas le nombre de mégapixels.', 'Compare a photo taken at night, not the megapixel count.')],
                    [$T('La taille', 'Size'), $T('Prenez-le en main. S’il faut deux mains pour écrire, il est trop grand.', 'Hold it. If you need both hands to type, it’s too big.')],
                ]]),
                B::cta($theme, ['title' => $T('Un conseil en deux minutes ?', 'Advice in two minutes?'), 'text' => $T('Votre usage, votre budget : nous proposons deux modèles, pas vingt.', 'Your needs, your budget: we suggest two models, not twenty.'), 'buttons' => [[$T('Demander conseil', 'Ask for advice'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'pay', 'slug' => $u('payer-en-plusieurs-fois', 'pay-in-installments'), 'title' => $T('Payer en plusieurs fois', 'Pay in installments'),
            'description' => $T('En trois fois sans frais ou en dix fois : conditions, exemples et démarches.', 'Three interest-free payments or ten installments: terms, examples and how to apply.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Paiement', 'Payment'), 'title' => $T('Étalez la dépense, pas l’attente', 'Spread the cost, not the wait'), 'intro' => $T('Vous repartez avec l’appareil dès le premier versement.', 'You take the device home with the first payment.')]),
                B::pricing($theme, ['bg' => 'white', 'url' => '/contact', 'title' => $T('Trois façons de payer', 'Three ways to pay'), 'intro' => $T('Exemple pour un ordinateur à 450 €.', 'Example for a $450 laptop.'), 'items' => [
                    [$T('Comptant', 'In full'), '450', $T('€', '$'), '', $T('Le plus simple.', 'The simplest.'), [$T('Carte, mobile, virement ou espèces', 'Card, mobile, transfer or cash'), $T('Facture immédiate', 'Instant invoice')], $T('Payer comptant', 'Pay in full')],
                    [$T('En 3 fois', '3 payments'), '150', $T('€', '$'), $T('/ mois', '/ month'), $T('Sans frais dès 100 € d’achat.', 'Interest-free from $100.'), [$T('Premier versement à l’achat', 'First payment on purchase'), $T('Accord en cinq minutes', 'Approval in five minutes'), $T('Aucun frais ajouté', 'No added fees')], $T('Payer en 3 fois', 'Pay in 3'), true, $T('Le plus choisi', 'Most popular')],
                    [$T('En 10 fois', '10 payments'), '47', $T('€', '$'), $T('/ mois', '/ month'), $T('470 € au total, frais compris.', '$470 in total, fees included.'), [$T('Dès 300 € d’achat', 'From $300'), $T('Justificatif de revenus demandé', 'Proof of income required'), $T('Remboursement anticipé gratuit', 'Free early repayment')], $T('Faire une demande', 'Apply')],
                ]]),
                B::faq($theme, ['title' => $T('Bon à savoir', 'Good to know'), 'items' => [
                    [$T('Que faut-il fournir ?', 'What do I need to provide?'), $T('Une pièce d’identité et, au-delà de trois fois, un justificatif de revenus de moins de trois mois.', 'An ID and, beyond three payments, proof of income less than three months old.')],
                    [$T('Puis-je solder plus tôt ?', 'Can I pay it off early?'), $T('Oui, quand vous voulez, et les frais restants sont annulés.', 'Yes, whenever you like, and the remaining fees are cancelled.')],
                    [$T('Et si je renvoie l’appareil ?', 'What if I return the device?'), $T('Les versements déjà faits sont remboursés et les suivants s’arrêtent.', 'Payments already made are refunded and the rest stop.')],
                ]]),
            ]];

        $pages[] = ['key' => 'fit', 'slug' => $u('compatibilite', 'compatibility'), 'title' => $T('Compatibilité', 'Compatibility'),
            'description' => $T('Quel chargeur, quel câble, quelle coque pour votre appareil : le tableau pour ne plus se tromper.', 'Which charger, cable and case for your device: the table that ends the guesswork.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Accessoires', 'Accessories'), 'title' => $T('Le bon accessoire, du premier coup', 'The right accessory, first time'), 'intro' => $T('Repérez votre appareil, puis lisez la ligne.', 'Find your device, then read across.')]),
                M::table($theme, ['title' => $T('Charge', 'Charging'), 'bg' => 'white', 'rows' => [
                    [$T('Appareil', 'Device'), $T('Puissance conseillée', 'Recommended power'), $T('Câble', 'Cable'), $T('Temps de charge', 'Charging time')],
                    [$T('Téléphone', 'Phone'), '20 – 45 W', 'USB-C', $T('40 à 80 min', '40 to 80 min')],
                    [$T('Tablette', 'Tablet'), '30 – 45 W', 'USB-C', $T('2 h', '2 h')],
                    [$T('Ordinateur léger', 'Light laptop'), '65 W', 'USB-C, 100 W', $T('2 h', '2 h')],
                    [$T('Ordinateur puissant', 'Powerful laptop'), '140 W', $T('Chargeur d’origine', 'Original charger'), $T('1 h 30', '1 h 30')],
                ], 'note' => $T('Un chargeur plus puissant ne risque pas d’abîmer l’appareil : il ne prend que ce qu’il accepte.', 'A more powerful charger won’t harm your device: it only draws what it can take.')]),
                S::editorial($theme, ['photo' => $ph('kit-charge', 'Sac ouvert avec téléphone, câble et batterie', 'Open bag with a phone, cable and power bank', 'backpack'), 'eyebrow' => $T('Le kit', 'The kit'), 'title' => $T('Tout ce qu’il faut dans le sac', 'Everything you need in your bag'), 'text' => $T('Quatre accessoires qui marchent avec presque tout.', 'Four accessories that work with almost everything.'), 'products' => ['chargeur', 'cable', 'batterie', 'coque'], 'bg' => 'light']),
                B::cta($theme, ['title' => $T('Un doute sur votre modèle ?', 'Not sure about your model?'), 'text' => $T('Envoyez une photo de la prise ou de l’arrière de l’appareil.', 'Send a photo of the port or the back of the device.'), 'buttons' => [[$T('Envoyer une photo', 'Send a photo'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'pro', 'slug' => $u('ecoles-et-entreprises', 'schools-and-businesses'), 'title' => $T('Écoles et entreprises', 'Schools and businesses'),
            'description' => $T('Ordinateurs, tablettes et imprimantes en nombre : devis sous 24 heures, préparation, livraison et suivi.', 'Computers, tablets and printers in bulk: quote within 24 hours, setup, delivery and support.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Écoles et entreprises', 'Schools and businesses'), 'title' => $T('De cinq à cinq cents appareils', 'From five to five hundred devices'), 'text' => $T('Un seul interlocuteur, des appareils préparés à l’identique et livrés le même jour.', 'One contact, devices set up identically and delivered on the same day.'), 'photo' => $ph('classe', 'Élèves utilisant des ordinateurs en classe', 'Students using computers in class', 'school'), 'tone' => 'dark', 'buttons' => [[$T('Demander un devis', 'Get a quote'), '#devis']]]),
                B::steps($theme, ['title' => $T('Comment ça se passe', 'How it works'), 'bg' => 'white', 'items' => [
                    [$T('Vous décrivez', 'You describe'), $T('Le nombre, l’usage, le budget et la date.', 'How many, what for, the budget and the date.')],
                    [$T('Nous préparons', 'We prepare'), $T('Logiciels, comptes et étiquettes d’inventaire.', 'Software, accounts and inventory labels.')],
                    [$T('Nous livrons', 'We deliver'), $T('Et formons une personne sur place en une heure.', 'And train someone on site in an hour.')],
                ]]),
                L::formSection($theme, ['anchor' => 'devis', 'bg' => 'light', 'title' => $T('Votre devis sous 24 heures', 'Your quote within 24 hours'), 'intro' => $T('Plus vous êtes précis, plus le prix est juste.', 'The more detail you give, the more accurate the price.'), 'items' => [['receipt', $T('Facture à 30 jours', '30-day invoicing')], ['percent', $T('Tarif dégressif dès 5 appareils', 'Volume pricing from 5 devices')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']],
                    'form_name' => $T('Devis écoles et entreprises', 'School and business quote'),
                    'fields' => [['text', $T('Organisation', 'Organization'), 'organisation', true, '50'], ['text', $T('Votre nom', 'Your name'), 'nom', true, '50'], ['email', 'E-mail', 'email', true, '50'], ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'], ['textarea', $T('Appareils souhaités et nombre', 'Devices needed and how many'), 'message', true, '100']],
                    'button' => $T('Envoyer la demande', 'Send request'), 'success' => $T('Merci ! Votre devis arrive sous 24 heures.', 'Thank you! Your quote is coming within 24 hours.')]),
            ]];

        $pages[] = ['key' => 'help', 'slug' => $u('livraison-et-garantie', 'shipping-and-warranty'), 'title' => $T('Livraison et garantie', 'Shipping and warranty'),
            'description' => $T('Délais, frais, retours sous 14 jours et garantie deux ans : ce qu’il faut savoir avant d’acheter.', 'Times, costs, 14-day returns and a two-year warranty: what to know before you buy.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Aide', 'Help'), 'title' => $T('Livraison et garantie', 'Shipping and warranty'), 'intro' => $T('Les réponses courtes aux vraies questions.', 'Short answers to real questions.')]),
                B::features($theme, ['bg' => 'white', 'title' => $T('En bref', 'In short'), 'items' => [
                    ['truck', $T('1 à 3 jours', '1 to 3 days'), $T('5 € à domicile, 3 € en point relais, offert dès 99 €.', '$5 to your door, $3 to a pickup point, free over $99.')],
                    ['refresh-cw', $T('14 jours', '14 days'), $T('Pour changer d’avis, même si la boîte est ouverte.', 'To change your mind, even if the box is open.')],
                    ['shield-check', $T('2 ans', '2 years'), $T('De garantie sur les appareils, un an sur les accessoires.', 'Warranty on devices, one year on accessories.')],
                ]]),
                L::faqSearch($theme, ['title' => $T('Questions fréquentes', 'Frequent questions'), 'items' => [
                    [$T('Les téléphones sont-ils débloqués ?', 'Are the phones unlocked?'), $T('Oui, tous. Ils acceptent les cartes SIM de n’importe quel opérateur.', 'Yes, all of them. They take SIM cards from any carrier.')],
                    [$T('Mon appareil tombe en panne, que faire ?', 'My device breaks down, what do I do?'), $T('Écrivez-nous avec le numéro de commande. Nous envoyons une étiquette, réparons ou échangeons sous dix jours.', 'Write to us with your order number. We send a label, then repair or replace it within ten days.')],
                    [$T('L’écran cassé est-il couvert ?', 'Is a broken screen covered?'), $T('Pas par la garantie. Nous le réparons à prix fixe, annoncé avant toute intervention.', 'Not by the warranty. We repair it at a fixed price, agreed before any work.')],
                    [$T('Puis-je commander et retirer au magasin ?', 'Can I order online and pick up in store?'), $T('Oui, c’est gratuit. Un message vous prévient dès que la commande est prête.', 'Yes, for free. We message you as soon as your order is ready.')],
                ]]),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('nos-magasins', 'our-stores'), 'title' => $T('Nos magasins', 'Our stores'),
            'description' => $T('Venez essayer, comparer et repartir avec un appareil prêt à l’emploi.', 'Come and try, compare and leave with a ready-to-use device.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Nos magasins', 'Our stores'), 'title' => $T('Essayez avant d’acheter', 'Try before you buy'), 'intro' => $T('Tous les appareils en vitrine sont allumés et libres d’accès.', 'Every device on display is switched on and free to try.')]),
                L::hours($theme, ['photo' => $ph('magasin', 'Intérieur d’un magasin de téléphones et d’ordinateurs', 'Inside a phone and computer store', 'store'), 'title' => $T('Magasin du centre', 'Downtown store'), 'hours' => [
                    [$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h – 19 h', '9 am – 7 pm'), true], [$T('Samedi', 'Saturday'), $T('9 h – 18 h', '9 am – 6 pm')], [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                B::stats($theme, ['items' => [[12, $T(' ans', ' years'), $T('de conseil', 'of advice')], [40, '+', $T('appareils à essayer', 'devices to try')], [30, ' min', $T('pour transférer vos données', 'to transfer your data')], [2, $T(' ans', ' years'), $T('de garantie', 'of warranty')]]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Un conseil, une commande, une panne : écrivez-nous ou appelez le magasin.', 'Advice, an order, a fault: write to us or call the store.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Comment pouvons-nous aider ?', 'How can we help?'), 'intro' => $T('Réponse en moins de deux heures pendant l’ouverture du magasin.', 'We reply within two hours during store opening times.'), 'items' => [
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('astuces', 'tips'), 'title' => $T('Astuces', 'Tips'),
                'categories' => ['telephone' => $T('Téléphone', 'Phone'), 'ordinateur' => $T('Ordinateur', 'Computer')],
                'posts' => [
                    ['key' => 'transfert', 'slug' => $u('changer-de-telephone-sans-rien-perdre', 'switching-phones-without-losing-anything'), 'category' => 'telephone', 'title' => $T('Changer de téléphone sans rien perdre', 'Switching phones without losing anything'), 'excerpt' => $T('Photos, contacts, messages : l’ordre dans lequel procéder.', 'Photos, contacts, messages: what to do, in order.'),
                        'photo' => $ph('article-transfert', 'Deux téléphones posés côte à côte', 'Two phones side by side'), 'heading' => $T('La sauvegarde d’abord', 'Back up first'),
                        'body' => [$T('Avant toute chose, sauvegardez l’ancien téléphone et vérifiez la date de la sauvegarde. Cinq minutes qui évitent bien des regrets.', 'Before anything else, back up the old phone and check the backup date. Five minutes that save a lot of regret.'), $T('Posez ensuite les deux appareils côte à côte et suivez l’assistant de transfert. Gardez-les branchés.', 'Then put both devices side by side and follow the transfer assistant. Keep them plugged in.'), $T('Attendez une semaine avant d’effacer l’ancien : c’est le temps qu’il faut pour remarquer ce qui manque.', 'Wait a week before wiping the old one: that’s how long it takes to notice what’s missing.')]],
                    ['key' => 'lent', 'slug' => $u('ordinateur-lent-que-faire', 'slow-computer-what-to-do'), 'category' => 'ordinateur', 'title' => $T('Ordinateur lent : trois gestes avant d’en changer', 'Slow computer: three fixes before replacing it'), 'excerpt' => $T('Souvent, une heure et un disque neuf suffisent.', 'Often, an hour and a new drive are enough.'),
                        'photo' => $ph('article-lent', 'Personne devant un ordinateur portable', 'Person in front of a laptop', 'laptop'), 'quote' => $T('« Un ordinateur lent est rarement un ordinateur fini. »', '“A slow computer is rarely a finished one.”'),
                        'body' => [$T('Commencez par les programmes lancés au démarrage : désactivez ceux que vous n’ouvrez jamais.', 'Start with the programs that launch at startup: turn off the ones you never open.'), $T('Libérez ensuite un cinquième du disque. En dessous, le système ralentit.', 'Then free up a fifth of the drive. Below that, the system slows down.'), $T('Enfin, remplacez un disque classique par un SSD. C’est le changement le plus spectaculaire pour le prix.', 'Finally, swap a regular drive for an SSD. It’s the most dramatic upgrade for the money.')]],
                    ['key' => 'mots-de-passe', 'slug' => $u('proteger-son-telephone', 'protecting-your-phone'), 'category' => 'telephone', 'title' => $T('Protéger son téléphone en dix minutes', 'Protecting your phone in ten minutes'), 'excerpt' => $T('Quatre réglages à faire le jour de l’achat.', 'Four settings to change on day one.'),
                        'photo' => $ph('article-securite', 'Téléphone verrouillé tenu en main', 'Locked phone held in a hand', 'lock'), 'heading' => $T('Le jour de l’achat', 'On day one'),
                        'body' => [$T('Choisissez un code à six chiffres et ajoutez votre empreinte. Activez la localisation de l’appareil.', 'Pick a six-digit code and add your fingerprint. Turn on device location.'), $T('Notez le numéro de série et gardez-le avec la facture : il vous sera demandé en cas de vol.', 'Write down the serial number and keep it with the invoice: you’ll need it if it’s stolen.'), $T('Enfin, activez les sauvegardes automatiques, une fois par nuit.', 'Finally, switch on automatic backups, once a night.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Boutique', 'Shop'), 'url' => $all], ['label' => $T('Téléphones', 'Phones'), 'url' => S::url('telephones')], ['label' => $T('Ordinateurs', 'Laptops'), 'url' => S::url('ordinateurs')],
                    ['label' => $T('Bien choisir', 'Buying guide'), 'url' => $choose], ['label' => $T('Compatibilité', 'Compatibility'), 'url' => $fit], ['label' => 'Contact', 'url' => '/contact'],
                ],
                'cta_label' => $T('Voir la boutique', 'Visit the shop'), 'cta_url' => $all,
                'footer_text' => $T('Téléphones, ordinateurs et accessoires, choisis et préparés par une équipe qui répond.', 'Phones, computers and accessories, chosen and set up by a team that answers.'),
                'footer_links' => [
                    ['label' => $T('Payer en plusieurs fois', 'Pay in installments'), 'url' => $pay], ['label' => $T('Livraison et garantie', 'Shipping and warranty'), 'url' => $help], ['label' => $T('Écoles et entreprises', 'Schools and businesses'), 'url' => $pro],
                    ['label' => $T('Astuces', 'Tips'), 'url' => $u('/astuces', '/tips')], ['label' => $T('Nos magasins', 'Our stores'), 'url' => $u('/nos-magasins', '/our-stores')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
