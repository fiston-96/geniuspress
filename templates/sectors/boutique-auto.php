<?php

/*
 * Pack « Mécanique et pièces de rechange » (secteur Boutiques en ligne) : 8 pages, en
 * français et en anglais, et une boutique de démonstration (18 pièces et outils, 6 rayons).
 * Esprit magasin de pièces : recherche en grand dès l'accueil, rayons par organe du
 * véhicule, aide à l'identification, montage au garage, carnet d'entretien, compte pro.
 * Les textes sont des exemples réalistes à personnaliser. Les liens internes sont écrits
 * avec les adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\LayoutBlocks as Y;
use App\Templates\MediaBlocks as M;
use App\Templates\ShopBlocks as S;
use App\Templates\StructureBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Boutiques en ligne', 'en' => 'Online stores'],
        'icon' => 'shopping-bag',
        'keywords' => ['pièces de rechange', 'pièces auto', 'mécanique', 'garage', 'moto', 'camion', 'pneus', 'huile', 'outillage', 'spare parts', 'car parts', 'mechanics', 'tyres', 'tools'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'wrench') => ['boutique-auto-'.$slot, $icon, $T($fr, $en)];

        $shop = S::shop($theme, $lang, [
            'prefix' => 'PCE', 'ratio' => '1:1',
            'categories' => [
                'freinage' => [$T('Freinage', 'Brakes'), $T('Plaquettes, disques et liquide de frein.', 'Pads, discs and brake fluid.'), $ph('rayon-freinage', 'Disque de frein d’une voiture', 'Car brake disc', 'target')],
                'moteur' => [$T('Moteur et filtration', 'Engine and filters'), $T('Filtres, bougies et courroies.', 'Filters, spark plugs and belts.'), $ph('rayon-moteur', 'Moteur de voiture vu de près', 'Car engine close up', 'settings')],
                'huiles' => [$T('Huiles et liquides', 'Oils and fluids'), $T('La bonne viscosité pour chaque moteur.', 'The right grade for every engine.'), $ph('rayon-huiles', 'Huile versée dans un moteur', 'Oil being poured into an engine', 'droplet')],
                'electricite' => [$T('Batterie et éclairage', 'Battery and lighting'), $T('Batteries, ampoules et essuie-glaces.', 'Batteries, bulbs and wipers.'), $ph('rayon-electricite', 'Phare de voiture allumé', 'Lit car headlight', 'zap')],
                'roues' => [$T('Pneus et suspension', 'Tires and suspension'), $T('Pneus, amortisseurs et roulements.', 'Tires, shock absorbers and bearings.'), $ph('rayon-roues', 'Pneus alignés dans un atelier', 'Tires lined up in a workshop', 'car')],
                'outillage' => [$T('Outillage', 'Tools'), $T('Pour l’atelier et le coffre.', 'For the workshop and the trunk.'), $ph('rayon-outillage', 'Clés et outils de mécanicien', 'Mechanic’s wrenches and tools', 'wrench')],
            ],
            'products' => [
                'ampoules' => [$T('Ampoules H7, la paire', 'H7 bulbs, pair'), 'electricite', 14, $T("Faisceau 30 % plus long que l’origine.\nHomologuées route.", "Beam 30% longer than standard.\nRoad-legal."), $ph('produit-ampoules', 'Ampoule de phare de voiture', 'Car headlight bulb', 'lightbulb')],
                'liquide' => [$T('Liquide de frein DOT 4, 500 ml', 'DOT 4 brake fluid, 500 ml'), 'freinage', 9, $T("À remplacer tous les deux ans.\nCompatible ABS.", "Replace every two years.\nABS-compatible."), $ph('produit-liquide', 'Bidon de liquide pour voiture', 'Car fluid bottle', 'droplet')],
                'essuie' => [$T('Balais d’essuie-glace, la paire', 'Wiper blades, pair'), 'electricite', 24, $T("Sans armature, silencieux, montés en une minute.\nLongueurs indiquées sur la notice.", "Frameless, silent, fitted in a minute.\nLengths listed in the leaflet."), $ph('produit-essuie', 'Essuie-glace sur un pare-brise mouillé', 'Wiper on a wet windshield', 'cloud-rain'), ['options' => [$T('Longueur', 'Length') => ['60 + 45 cm', '65 + 50 cm']]]],
                'air' => [$T('Filtre à air', 'Air filter'), 'moteur', 17, $T("À changer tous les 20 000 km, plus tôt sur piste.\nDimensions identiques à l’origine.", "Change every 20,000 km, sooner on dirt roads.\nSame dimensions as the original."), $ph('produit-air', 'Filtre à air de voiture', 'Car air filter', 'layers')],
                'filtre' => [$T('Filtre à huile', 'Oil filter'), 'moteur', 9, $T("À remplacer à chaque vidange.\nJoint fourni.", "Replace at every oil change.\nGasket included."), $ph('produit-filtre', 'Filtre à huile neuf', 'New oil filter', 'layers')],
                'bougies' => [$T('Bougies d’allumage, jeu de 4', 'Spark plugs, set of 4'), 'moteur', 32, $T("Électrode iridium, 60 000 km.\nÉcartement réglé en usine.", "Iridium electrode, 60,000 km.\nFactory-set gap."), $ph('produit-bougies', 'Bougies d’allumage', 'Spark plugs', 'zap')],
                'cric' => [$T('Cric hydraulique 2 tonnes', '2-ton hydraulic jack'), 'outillage', 69, $T("Levée de 13 à 38 cm, roues pivotantes.\nLivré avec deux chandelles.", "Lifts from 13 to 38 cm, swivel wheels.\nComes with two axle stands."), $ph('produit-cric', 'Voiture levée dans un atelier', 'Car raised in a workshop', 'car')],
                'douilles' => [$T('Coffret de 94 douilles', '94-piece socket set'), 'outillage', 89, $T("Acier chrome-vanadium, deux cliquets.\nChaque pièce est remplaçable à l’unité.", "Chrome vanadium steel, two ratchets.\nEvery piece can be replaced individually."), $ph('produit-douilles', 'Coffret de douilles et cliquet', 'Socket set with a ratchet', 'wrench'), ['featured' => true, 'compare' => 109]],
                'diagnostic' => [$T('Lecteur de diagnostic OBD', 'OBD diagnostic scanner'), 'outillage', 59, $T("Lit et efface les codes d’erreur.\nFonctionne sur les véhicules d’après 2001.", "Reads and clears fault codes.\nWorks on vehicles from 2001 on."), $ph('produit-diagnostic', 'Diagnostic électronique d’une voiture', 'Electronic car diagnostics', 'activity'), ['featured' => true]],
                'roulement' => [$T('Roulement de roue, kit complet', 'Wheel bearing, full kit'), 'roues', 46, $T("Roulement, circlips et écrou.\nAvant gauche ou droit.", "Bearing, circlip and nut.\nFront left or right."), $ph('produit-roulement', 'Roulement mécanique en acier', 'Steel mechanical bearing', 'settings')],
                'amortisseurs' => [$T('Amortisseurs avant, la paire', 'Front shock absorbers, pair'), 'roues', 119, $T("À gaz, tarés pour routes difficiles.\nToujours à changer par deux.", "Gas-charged, tuned for rough roads.\nAlways replace in pairs."), $ph('produit-amortisseurs', 'Amortisseur et ressort d’un véhicule', 'Vehicle shock absorber and spring', 'activity')],
                'courroie' => [$T('Kit de distribution', 'Timing belt kit'), 'moteur', 139, $T("Courroie, galets et pompe à eau.\nÀ changer à la date prévue, pas après.", "Belt, tensioners and water pump.\nChange it on schedule, not after."), $ph('produit-courroie', 'Courroie et poulies d’un moteur', 'Engine belt and pulleys', 'settings'), ['compare' => 165]],
                'disques' => [$T('Disques de frein avant, la paire', 'Front brake discs, pair'), 'freinage', 78, $T("Ventilés, traités contre la rouille.\nÀ monter avec des plaquettes neuves.", "Vented, rust-proofed.\nFit with new pads."), $ph('produit-disques', 'Disque de frein neuf', 'New brake disc', 'target'), ['options' => [$T('Diamètre', 'Diameter') => ['260 mm', '280 mm']], 'prices' => ['280 mm' => 88]]],
                'pneu' => [$T('Pneu toutes saisons', 'All-season tire'), 'roues', 74, $T("Bonne tenue sous la pluie, 50 000 km.\nMontage et équilibrage possibles à l’atelier.", "Good wet grip, 50,000 km.\nFitting and balancing available in our workshop."), $ph('produit-pneu', 'Pneu de voiture vu de près', 'Car tire close up', 'car'), ['featured' => true, 'options' => [$T('Taille', 'Size') => ['185/65 R15', '195/65 R15', '205/55 R16']], 'prices' => ['195/65 R15' => 79, '205/55 R16' => 92]]],
                'batterie' => [$T('Batterie 12 V', '12 V battery'), 'electricite', 95, $T("Sans entretien, livrée chargée, garantie trois ans.\nReprise de l’ancienne.", "Maintenance-free, delivered charged, three-year warranty.\nOld battery taken back."), $ph('produit-batterie', 'Batterie de voiture et ses câbles', 'Car battery and cables', 'zap'), ['featured' => true, 'options' => [$T('Capacité', 'Capacity') => ['60 Ah', '70 Ah']], 'prices' => ['70 Ah' => 112]]],
                'huile' => [$T('Huile moteur 5W-30', '5W-30 engine oil'), 'huiles', 12, $T("Synthèse, essence et diesel.\nVérifiez la norme dans votre carnet d’entretien.", "Synthetic, for gasoline and diesel.\nCheck the specification in your service book."), $ph('produit-huile', 'Bidon d’huile moteur', 'Engine oil container', 'droplet'), ['featured' => true, 'options' => [$T('Contenance', 'Volume') => ['1 L', '5 L']], 'prices' => ['5 L' => 46]]],
                'refroidissement' => [$T('Liquide de refroidissement, 5 L', 'Coolant, 5 L'), 'huiles', 18, $T("Prêt à l’emploi, protège du gel et de la surchauffe.\nNe pas mélanger les couleurs.", "Ready to use, protects against frost and overheating.\nDon’t mix colors."), $ph('produit-refroidissement', 'Remplissage d’un liquide sous le capot', 'Topping up fluid under the hood', 'thermometer')],
                'plaquettes' => [$T('Plaquettes de frein avant', 'Front brake pads'), 'freinage', 34, $T("Jeu de quatre, témoin d’usure inclus.\nFreinage silencieux, peu de poussière.", "Set of four, wear indicator included.\nQuiet braking, low dust."), $ph('produit-plaquettes', 'Plaquettes de frein neuves', 'New brake pads', 'target'), ['featured' => true, 'compare' => 42, 'gallery' => [$ph('produit-plaquettes-montage', 'Montage de plaquettes de frein', 'Fitting brake pads', 'wrench')]]],
            ],
            'delivery' => [
                [$T('Livraison à domicile ou au garage', 'Delivery to home or garage'), 6, 120, $T('24 à 48 heures', '24 to 48 hours')],
                [$T('Coursier le jour même', 'Same-day courier'), 12, 0, $T('En ville, commande avant 13 h', 'In town, order by 1 pm')],
            ],
            'pickup' => [$T('Comptoir du magasin', 'Store counter'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $find = $u('/trouver-sa-piece', '/find-your-part');
        $fitting = $u('/montage-au-garage', '/workshop-fitting');
        $service = $u('/carnet-entretien', '/maintenance-schedule');
        $pro = $u('/compte-pro', '/trade-account');
        $help = $u('/livraison-et-retours', '/shipping-and-returns');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Pièces de rechange et outillage pour voitures, motos et utilitaires : recherche rapide, livraison en 24 à 48 heures, montage à l’atelier.', 'Spare parts and tools for cars, motorcycles and vans: quick search, 24 to 48-hour delivery, workshop fitting.'),
            'sections' => [
                S::heroFinder($theme, [
                    'photo' => $ph('accueil', 'Mécanicien travaillant sous le capot d’une voiture', 'Mechanic working under a car hood'), 'eyebrow' => $T('Voitures · motos · utilitaires', 'Cars · motorcycles · vans'),
                    'title' => $T('La bonne pièce, du premier coup', 'The right part, first time'), 'text' => $T('Cherchez par nom ou par référence. Si vous hésitez, nous vérifions avec votre numéro de châssis avant l’envoi.', 'Search by name or reference. If in doubt, we check against your VIN before shipping.'),
                    'placeholder' => $T('Plaquettes, filtre, référence…', 'Brake pads, filter, reference…'), 'button' => $T('Chercher', 'Search'), 'hint' => $T('Souvent demandés :', 'Often searched:'),
                    'links' => [[$T('Freinage', 'Brakes'), S::url('freinage')], [$T('Batteries', 'Batteries'), S::url('electricite')], [$T('Huiles', 'Oils'), S::url('huiles')], [$T('Pneus', 'Tires'), S::url('roues')]],
                ]),
                S::perks($theme, ['items' => [
                    ['clipboard-check', $T('Compatibilité vérifiée', 'Fit checked'), $T('Avec le numéro de châssis', 'Against your VIN')],
                    ['truck', $T('24 à 48 heures', '24 to 48 hours'), $T('Offert dès 120 €', 'Free over $120')],
                    ['wrench', $T('Montage sur place', 'Fitting on site'), $T('Sur rendez-vous', 'By appointment')],
                    ['refresh-cw', $T('Retour 30 jours', '30-day returns'), $T('Pièce non montée', 'Unfitted parts')],
                ]]),
                S::categories($theme, ['title' => $T('Par où ça coince ?', 'Where’s the trouble?'), 'align' => 'left', 'count' => 6, 'cols' => 3, 'cols_tablet' => 3, 'ratio' => '4:3', 'gap' => 16]),
                S::products($theme, ['title' => $T('Les pièces les plus demandées', 'Most requested parts'), 'more' => [$T('Tout le catalogue', 'Full catalog'), $all], 'products' => ['plaquettes', 'huile', 'batterie', 'pneu', 'bougies', 'filtre', 'essuie', 'disques'], 'cols' => 4, 'bg' => 'light', 'show_category' => true]),
                L::heroSplit($theme, ['eyebrow' => $T('L’atelier', 'The workshop'), 'title' => $T('Achetez la pièce, nous la montons', 'Buy the part, we’ll fit it'), 'text' => $T('Prix du montage affiché à l’avance, véhicule rendu le jour même dans neuf cas sur dix.', 'Fitting price shown upfront, vehicle back the same day nine times out of ten.'), 'photo' => $ph('atelier', 'Voiture sur un pont dans un garage', 'Car on a lift in a garage', 'car'), 'tone' => 'primary', 'reverse' => true, 'buttons' => [[$T('Voir les tarifs', 'See prices'), $fitting], [$T('Prendre rendez-vous', 'Book a slot'), $fitting.'#rendez-vous']]]),
                S::editorial($theme, ['photo' => $ph('outils', 'Outils accrochés dans un atelier', 'Tools hanging in a workshop'), 'eyebrow' => $T('Outillage', 'Tools'), 'title' => $T('Des outils qui ne lâchent pas', 'Tools that won’t let go'), 'text' => $T('Ceux que nos mécaniciens utilisent toute la journée.', 'The ones our mechanics use all day.'), 'buttons' => [[$T('Tout l’outillage', 'All tools'), S::url('outillage')]], 'products' => ['douilles', 'diagnostic', 'cric', 'roulement'], 'reverse' => true]),
                B::posts($theme, ['bg' => 'light', 'title' => $T('Conseils de mécano', 'Mechanic’s tips'), 'source' => 'latest', 'count' => 3, 'cols' => 3]),
                B::cta($theme, ['title' => $T('Vous tenez un garage ?', 'Do you run a garage?'), 'text' => $T('Tarifs professionnels, livraison deux fois par jour et facture mensuelle.', 'Trade prices, two deliveries a day and a monthly invoice.'), 'buttons' => [[$T('Ouvrir un compte pro', 'Open a trade account'), $pro, 'accent']]]),
            ]];

        $pages[] = ['key' => 'find', 'slug' => $u('trouver-sa-piece', 'find-your-part'), 'title' => $T('Trouver sa pièce', 'Find your part'),
            'description' => $T('Numéro de châssis, référence gravée ou photo : trois façons d’identifier la bonne pièce, et notre équipe pour confirmer.', 'VIN, engraved reference or photo: three ways to identify the right part, and our team to confirm.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Identification', 'Identification'), 'title' => $T('Trouver la bonne pièce', 'Find the right part'), 'intro' => $T('Trois indices suffisent, n’importe lequel.', 'Any one of three clues is enough.')], 'giant'),
                L::numbered($theme, ['bg' => 'white', 'title' => $T('Où regarder', 'Where to look'), 'items' => [
                    [$T('Le numéro de châssis', 'The VIN'), $T('Dix-sept caractères, sur la carte grise et en bas du pare-brise. C’est le plus fiable.', 'Seventeen characters, on the registration papers and at the base of the windshield. It’s the most reliable.')],
                    [$T('La référence gravée', 'The engraved reference'), $T('Nettoyez l’ancienne pièce : la référence y est presque toujours.', 'Clean the old part: the reference is nearly always on it.')],
                    [$T('Une photo', 'A photo'), $T('De face et de profil, avec une règle à côté. Nous reconnaissons neuf pièces sur dix.', 'Front and side, with a ruler next to it. We recognize nine parts out of ten.')],
                ]]),
                L::formSection($theme, ['anchor' => 'demande', 'bg' => 'light', 'title' => $T('Nous cherchons pour vous', 'We’ll find it for you'), 'intro' => $T('Réponse en moins d’une heure pendant l’ouverture, avec prix et délai.', 'We reply within an hour during opening times, with price and lead time.'), 'items' => [['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['package', $T('Pièces rares commandées sous 5 jours', 'Rare parts ordered within 5 days')], ['shield-check', $T('Erreur de notre part : échange gratuit', 'Our mistake: free exchange')]],
                    'form_name' => $T('Recherche de pièce', 'Part request'),
                    'fields' => [['text', $T('Nom', 'Name'), 'nom', true, '50'], ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'], ['text', $T('Marque, modèle et année', 'Make, model and year'), 'vehicule', true, '50'], ['text', $T('Numéro de châssis', 'VIN'), 'chassis', false, '50'], ['textarea', $T('Pièce recherchée', 'Part needed'), 'message', true, '100']],
                    'button' => $T('Envoyer', 'Send'), 'success' => $T('Merci ! Nous vous répondons avec le prix et le délai.', 'Thank you! We’ll reply with the price and lead time.')]),
            ]];

        $pages[] = ['key' => 'fitting', 'slug' => $u('montage-au-garage', 'workshop-fitting'), 'title' => $T('Montage', 'Fitting'),
            'description' => $T('Tarifs de montage affichés : vidange, freins, batterie, pneus, distribution. Rendez-vous en ligne.', 'Fitting prices listed: oil change, brakes, battery, tires, timing belt. Book online.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('L’atelier', 'The workshop'), 'title' => $T('Le prix avant la clé', 'The price before the wrench'), 'intro' => $T('Main-d’œuvre seule, pour une pièce achetée chez nous.', 'Labor only, for parts bought from us.')], 'giant'),
                L::priceMenu($theme, ['title' => $T('Tarifs de montage', 'Fitting prices'), 'bg' => 'white', 'groups' => [
                    [$T('Entretien', 'Maintenance'), [[$T('Vidange et filtre', 'Oil and filter'), $T('35 €', '$35'), $T('30 minutes', '30 minutes')], [$T('Bougies', 'Spark plugs'), $T('30 €', '$30'), $T('30 minutes', '30 minutes')], [$T('Batterie', 'Battery'), $T('offert', 'free'), $T('10 minutes', '10 minutes')], [$T('Distribution', 'Timing belt'), $T('dès 240 €', 'from $240'), $T('La journée', 'One day')]]],
                    [$T('Roues et freins', 'Wheels and brakes'), [[$T('Plaquettes avant', 'Front pads'), $T('45 €', '$45'), $T('45 minutes', '45 minutes')], [$T('Disques et plaquettes', 'Discs and pads'), $T('75 €', '$75'), $T('1 h 30', '1 h 30')], [$T('Pneu, équilibrage compris', 'Tire, balancing included'), $T('12 €', '$12'), $T('Par roue', 'Per wheel')], [$T('Amortisseurs, la paire', 'Shock absorbers, pair'), $T('110 €', '$110'), $T('2 heures', '2 hours')]]],
                ], 'note' => $T('Si un problème apparaît pendant le montage, nous appelons avant de continuer.', 'If something comes up during the job, we call before going on.')]),
                L::formSection($theme, ['anchor' => 'rendez-vous', 'bg' => 'light', 'title' => $T('Prendre rendez-vous', 'Book a slot'), 'intro' => $T('Nous confirmons par message le jour même.', 'We confirm by message the same day.'), 'items' => [['clock', $T('Lundi – samedi, 8 h – 18 h', 'Monday – Saturday, 8 am – 6 pm')], ['car', $T('Véhicule de prêt sur demande', 'Courtesy vehicle on request')]],
                    'form_name' => $T('Rendez-vous atelier', 'Workshop booking'),
                    'fields' => [['text', $T('Nom', 'Name'), 'nom', true, '50'], ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'], ['text', $T('Véhicule', 'Vehicle'), 'vehicule', true, '50'], ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'], ['textarea', $T('Travaux à faire', 'Work needed'), 'message', true, '100']],
                    'button' => $T('Demander ce créneau', 'Request this slot'), 'success' => $T('Merci ! Nous confirmons votre rendez-vous aujourd’hui.', 'Thank you! We’ll confirm your booking today.')]),
            ]];

        $pages[] = ['key' => 'service', 'slug' => $u('carnet-entretien', 'maintenance-schedule'), 'title' => $T('Carnet d’entretien', 'Maintenance schedule'),
            'description' => $T('Quand changer l’huile, les filtres, les freins ou la distribution : le tableau à garder dans la boîte à gants.', 'When to change oil, filters, brakes or the timing belt: the table to keep in your glove box.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Entretien', 'Maintenance'), 'title' => $T('Quoi changer, et quand', 'What to change, and when'), 'intro' => $T('Des repères généraux : le carnet de votre véhicule a toujours le dernier mot.', 'General guidelines: your vehicle’s own service book always has the last word.')], 'giant'),
                M::table($theme, ['title' => $T('Le calendrier', 'The schedule'), 'bg' => 'white', 'rows' => [
                    [$T('Pièce', 'Part'), $T('Usage normal', 'Normal use'), $T('Pistes, ville, chaleur', 'Dirt roads, city, heat'), $T('Signe d’alerte', 'Warning sign')],
                    [$T('Huile et filtre', 'Oil and filter'), '15 000 km', '7 500 km', $T('Niveau bas, huile noire', 'Low level, black oil')],
                    [$T('Filtre à air', 'Air filter'), '20 000 km', '10 000 km', $T('Consommation en hausse', 'Higher fuel use')],
                    [$T('Plaquettes avant', 'Front pads'), '35 000 km', '20 000 km', $T('Sifflement au freinage', 'Squeal when braking')],
                    [$T('Liquide de frein', 'Brake fluid'), $T('2 ans', '2 years'), $T('2 ans', '2 years'), $T('Pédale molle', 'Soft pedal')],
                    [$T('Amortisseurs', 'Shock absorbers'), '80 000 km', '50 000 km', $T('La voiture rebondit', 'The car bounces')],
                    [$T('Distribution', 'Timing belt'), $T('6 ans ou 120 000 km', '6 years or 120,000 km'), $T('5 ans ou 90 000 km', '5 years or 90,000 km'), $T('Aucun : respectez la date', 'None: stick to the date')],
                ]]),
                S::routine($theme, ['title' => $T('La vidange en trois gestes', 'An oil change in three steps'), 'bg' => 'light', 'items' => [
                    [$T('Vidanger à chaud', 'Drain it warm'), $T('Roulez dix minutes, puis levez l’avant sur chandelles.', 'Drive for ten minutes, then raise the front on axle stands.'), 'cric'],
                    [$T('Changer le filtre', 'Change the filter'), $T('Huilez le joint neuf et serrez à la main.', 'Oil the new gasket and tighten by hand.'), 'filtre'],
                    [$T('Remplir et contrôler', 'Fill and check'), $T('Versez, attendez cinq minutes, lisez la jauge.', 'Pour, wait five minutes, read the dipstick.'), 'huile'],
                ]]),
                B::cta($theme, ['title' => $T('Pas envie de vous salir les mains ?', 'Rather keep your hands clean?'), 'text' => $T('L’atelier s’en occupe en trente minutes.', 'The workshop does it in thirty minutes.'), 'buttons' => [[$T('Prendre rendez-vous', 'Book a slot'), $fitting, 'accent']]]),
            ]];

        $pages[] = ['key' => 'pro', 'slug' => $u('compte-pro', 'trade-account'), 'title' => $T('Compte pro', 'Trade account'),
            'description' => $T('Garages, flottes et taxis : tarifs remisés, deux livraisons par jour et facture mensuelle.', 'Garages, fleets and taxis: discounted prices, two deliveries a day and a monthly invoice.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Garages · flottes · taxis', 'Garages · fleets · taxis'), 'title' => $T('Votre pont n’attend plus', 'No more waiting on the lift'), 'text' => $T('Commandez avant 11 h, vous montez la pièce l’après-midi.', 'Order by 11 am, fit the part that afternoon.'), 'photo' => $ph('pro', 'Garagiste dans son atelier', 'Garage owner in the workshop', 'hard-hat'), 'tone' => 'dark', 'buttons' => [[$T('Ouvrir un compte', 'Open an account'), '/contact']]]),
                B::features($theme, ['bg' => 'white', 'title' => $T('Ce que change le compte pro', 'What a trade account changes'), 'items' => [
                    ['percent', $T('Jusqu’à 25 % de remise', 'Up to 25% off'), $T('Selon le volume du mois précédent.', 'Based on the previous month’s volume.')],
                    ['truck', $T('Deux tournées par jour', 'Two rounds a day'), $T('11 h et 16 h, retours repris au passage.', '11 am and 4 pm, returns collected on the way.')],
                    ['receipt', $T('Une facture par mois', 'One invoice a month'), $T('Payable à trente jours.', 'Payable within thirty days.')],
                    ['phone', $T('Une ligne directe', 'A direct line'), $T('Un mécanicien répond, pas un standard.', 'A mechanic answers, not a switchboard.')],
                ], 'cols' => 4]),
                L::statsLine($theme, ['items' => [[180, '+', $T('garages livrés', 'garages supplied')], [25000, '', $T('références disponibles', 'part numbers available')], [97, ' %', $T('de pièces justes du premier coup', 'right first time')]]]),
            ]];

        $pages[] = ['key' => 'help', 'slug' => $u('livraison-et-retours', 'shipping-and-returns'), 'title' => $T('Livraison et retours', 'Shipping and returns'),
            'description' => $T('Délais, frais, retours sous 30 jours et garantie des pièces.', 'Times, costs, 30-day returns and parts warranty.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Service', 'Service'), 'title' => $T('Livraison et retours', 'Shipping and returns')], 'giant'),
                L::tabs($theme, ['align' => 'center', 'bg' => 'white', 'title' => $T('L’essentiel', 'The essentials'), 'items' => [
                    [$T('Livraison', 'Shipping'), '<p>'.e($T('24 à 48 heures pour 6 €, offert dès 120 €. En ville, un coursier livre le jour même pour 12 € si vous commandez avant 13 h. Le retrait au comptoir est gratuit.', '24 to 48 hours for $6, free over $120. In town, a same-day courier costs $12 if you order by 1 pm. Counter pickup is free.')).'</p>'],
                    [$T('Retours', 'Returns'), '<p>'.e($T('Trente jours, pièce non montée et dans sa boîte. Si l’erreur vient de nous, l’échange et le transport sont gratuits.', 'Thirty days, unfitted and in its box. If the mistake is ours, the exchange and shipping are free.')).'</p>'],
                    [$T('Garantie', 'Warranty'), '<p>'.e($T('Deux ans sur les pièces, trois ans sur les batteries. Gardez la facture : elle suffit.', 'Two years on parts, three years on batteries. Keep the invoice: that’s all you need.')).'</p>'],
                    [$T('Anciennes pièces', 'Old parts'), '<p>'.e($T('Rapportez batteries, huiles et pneus usagés : nous les faisons recycler sans frais.', 'Bring back old batteries, oil and tires: we have them recycled for free.')).'</p>'],
                ]]),
                B::faq($theme, ['title' => $T('Questions fréquentes', 'Frequent questions'), 'items' => [
                    [$T('Pièce d’origine ou équivalente ?', 'Original or equivalent?'), $T('Les deux, quand elles existent. L’équivalente vient souvent de la même usine, sans le logo.', 'Both, when available. The equivalent often comes from the same factory, without the logo.')],
                    [$T('Avez-vous des pièces pour motos ?', 'Do you have motorcycle parts?'), $T('Oui : freinage, transmission, filtres et pneus. Indiquez le modèle et la cylindrée.', 'Yes: brakes, transmission, filters and tires. Tell us the model and engine size.')],
                    [$T('Et si la pièce ne va pas ?', 'What if the part doesn’t fit?'), $T('Ne forcez pas. Envoyez une photo, nous trouvons la bonne et reprenons l’autre.', 'Don’t force it. Send a photo: we’ll find the right one and take the other back.')],
                ]]),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('le-magasin', 'our-store'), 'title' => $T('Le magasin', 'Our store'),
            'description' => $T('Un comptoir, un stock et un atelier tenus par des mécaniciens.', 'A counter, a warehouse and a workshop run by mechanics.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Le magasin', 'Our store'), 'title' => $T('Des mécanos derrière le comptoir', 'Mechanics behind the counter')], 'giant'),
                L::hours($theme, ['photo' => $ph('magasin', 'Rayonnages de pièces détachées', 'Shelves of spare parts', 'warehouse'), 'title' => $T('Comptoir et atelier', 'Counter and workshop'), 'hours' => [
                    [$T('Lundi – vendredi', 'Monday – Friday'), $T('7 h 30 – 18 h', '7:30 am – 6 pm'), true], [$T('Samedi', 'Saturday'), $T('8 h – 16 h', '8 am – 4 pm')], [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                M::timeline($theme, ['title' => $T('Vingt ans de cambouis', 'Twenty years of grease'), 'items' => [
                    ['2006', $T('Un garage de quartier', 'A neighborhood garage'), $T('Deux ponts, trois mécaniciens, et déjà trop de pièces en réserve.', 'Two lifts, three mechanics, and already too many parts in stock.')],
                    ['2014', $T('Le comptoir', 'The counter'), $T('Les autres garages viennent se fournir chez nous.', 'Other garages start buying from us.')],
                    ['2021', $T('La vente en ligne', 'Online sales'), $T('Le même stock, les mêmes conseils, livrés partout.', 'The same stock, the same advice, delivered anywhere.')],
                ]]),
                B::testimonials($theme, ['title' => $T('Ils roulent', 'They’re on the road'), 'items' => [
                    [$T('La pièce commandée ailleurs n’allait pas. Ici, ils ont demandé le châssis et c’était bon.', 'The part I’d ordered elsewhere didn’t fit. Here they asked for the VIN and got it right.'), 'Idriss L.', $T('Chauffeur de taxi', 'Taxi driver')],
                    [$T('Je reçois à 11 h ce que je commande à 9 h. Mon pont tourne.', 'What I order at 9 arrives at 11. My lift keeps moving.'), 'Paul V.', $T('Garagiste', 'Garage owner')],
                    [$T('J’ai changé mes plaquettes seule, avec leur fiche. Fierté totale.', 'I changed my brake pads myself with their guide. So proud.'), 'Inès D.', $T('Conductrice', 'Driver')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une pièce, un montage, un compte pro : appelez le comptoir ou écrivez-nous.', 'A part, a fitting, a trade account: call the counter or write to us.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Parlez à un mécanicien', 'Talk to a mechanic'), 'intro' => $T('Indiquez le véhicule et l’année, nous gagnerons du temps.', 'Tell us the vehicle and year, it saves time.'), 'items' => [
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('conseils', 'advice'), 'title' => $T('Conseils', 'Advice'),
                'categories' => ['entretien' => $T('Entretien', 'Maintenance'), 'panne' => $T('Pannes', 'Breakdowns')],
                'posts' => [
                    ['key' => 'freins', 'slug' => $u('freins-qui-sifflent', 'squealing-brakes'), 'category' => 'panne', 'title' => $T('Freins qui sifflent : faut-il s’inquiéter ?', 'Squealing brakes: should you worry?'), 'excerpt' => $T('Trois bruits, trois causes, une seule urgence.', 'Three noises, three causes, only one emergency.'),
                        'photo' => $ph('article-freins', 'Contrôle d’un disque de frein', 'Checking a brake disc', 'target'), 'heading' => $T('Écoutez bien', 'Listen closely'),
                        'body' => [$T('Un sifflement aigu au petit matin vient souvent de l’humidité : il disparaît après deux freinages.', 'A high squeal early in the morning is often just moisture: it goes away after braking twice.'), $T('S’il dure, le témoin d’usure touche le disque. Il reste quelques centaines de kilomètres.', 'If it lasts, the wear indicator is touching the disc. You have a few hundred kilometers left.'), $T('Un bruit de métal qui racle, lui, ne se discute pas : arrêtez-vous et changez plaquettes et disques.', 'A grinding metal sound is not up for debate: stop, and replace pads and discs.')]],
                    ['key' => 'batterie', 'slug' => $u('batterie-a-plat', 'flat-battery'), 'category' => 'panne', 'title' => $T('Batterie à plat : redémarrer sans danger', 'Flat battery: a safe jump start'), 'excerpt' => $T('L’ordre des pinces, et ce qu’il faut vérifier ensuite.', 'The order of the clamps, and what to check next.'),
                        'photo' => $ph('article-batterie', 'Câbles de démarrage branchés sur une batterie', 'Jumper cables on a battery', 'zap'), 'quote' => $T('« Rouge sur le plus, noir sur le métal nu, jamais sur le moins de la batterie vide. »', '“Red on the plus, black on bare metal, never on the flat battery’s minus.”'),
                        'body' => [$T('Coupez les deux moteurs. Reliez les bornes positives, puis le négatif de la bonne batterie à une masse du véhicule en panne.', 'Switch off both engines. Connect the positive terminals, then the good battery’s negative to bare metal on the dead vehicle.'), $T('Démarrez, attendez trois minutes, retirez les câbles dans l’ordre inverse.', 'Start, wait three minutes, then remove the cables in reverse order.'), $T('Si cela recommence dans la semaine, faites tester la batterie et l’alternateur : c’est gratuit au comptoir.', 'If it happens again within the week, have the battery and alternator tested: it’s free at our counter.')]],
                    ['key' => 'pneus', 'slug' => $u('lire-un-pneu', 'reading-a-tire'), 'category' => 'entretien', 'title' => $T('Lire un pneu en une minute', 'Reading a tire in one minute'), 'excerpt' => $T('205/55 R16 91V : ce que disent les chiffres.', '205/55 R16 91V: what the numbers say.'),
                        'photo' => $ph('article-pneus', 'Profil de la bande de roulement d’un pneu', 'Tire tread profile', 'car'), 'heading' => $T('De gauche à droite', 'From left to right'),
                        'body' => [$T('205 est la largeur en millimètres, 55 la hauteur du flanc en pourcentage, 16 le diamètre de la jante en pouces.', '205 is the width in millimeters, 55 the sidewall height as a percentage, 16 the rim diameter in inches.'), $T('91 est la charge maximale et V la vitesse. Ne descendez jamais en dessous de ceux d’origine.', '91 is the maximum load and V the speed rating. Never go below the original ones.'), $T('Enfin, quatre chiffres dans un ovale donnent la semaine et l’année de fabrication. Au-delà de dix ans, changez-le.', 'Last, four digits in an oval give the week and year of manufacture. Past ten years, replace it.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Pièces', 'Parts'), 'url' => $all], ['label' => $T('Trouver sa pièce', 'Find your part'), 'url' => $find], ['label' => $T('Montage', 'Fitting'), 'url' => $fitting],
                    ['label' => $T('Entretien', 'Maintenance'), 'url' => $service], ['label' => $T('Compte pro', 'Trade account'), 'url' => $pro],
                ],
                'cta_label' => $T('Voir les pièces', 'Shop parts'), 'cta_url' => $all,
                'footer_text' => $T('Pièces, outils et montage, par des mécaniciens.', 'Parts, tools and fitting, by mechanics.'),
                'footer_links' => [
                    ['label' => $T('Livraison et retours', 'Shipping and returns'), 'url' => $help], ['label' => $T('Conseils', 'Advice'), 'url' => $u('/conseils', '/advice')],
                    ['label' => $T('Le magasin', 'Our store'), 'url' => $u('/le-magasin', '/our-store')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
