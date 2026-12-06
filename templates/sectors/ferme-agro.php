<?php

/*
 * Pack « Agro-industrie » (secteur Agriculture et alimentation) : 8 pages, en français et en anglais.
 * Structure propre, ton d'entreprise et données : accueil panoramique (grande photo de champs et
 * chiffres clés qui la chevauchent), solutions en onglets à côté d'une photo, graphique des
 * résultats d'essais, accompagnement agronomique numéroté, filières en grille « bento », fiches
 * techniques PDF, engagements qui défilent ; solutions par culture, filières, conseil avec demande
 * de visite, essais, réseau de distributeurs, ressources, contact.
 * Chiffres, résultats et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Agriculture et alimentation', 'en' => 'Farming and food'],
        'icon' => 'tractor',
        'keywords' => ['agro-industrie', 'agrofourniture', 'semences', 'engrais', 'nutrition des plantes', 'irrigation', 'conseil agronomique', 'distributeurs agricoles', 'agribusiness', 'seeds', 'crop nutrition', 'fertilizer', 'irrigation systems', 'agronomy', 'crop protection', 'ag dealers'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $solutions = $u('/solutions', '/solutions');
        $crops = $u('/filieres', '/crops');
        $agronomy = $u('/conseil-agronomique', '/agronomy-services');
        $trials = $u('/essais-et-resultats', '/field-trials');
        $network = $u('/reseau-de-distribution', '/dealer-network');
        $resources = $u('/ressources', '/resources');
        $contact = '/contact';
        $y = (int) now()->format('Y');

        $p = fn (string $slot, string $icon, string $fr, string $en) => ['ferme-agro-'.$slot, $icon, $T($fr, $en)];
        $cereals = $p('cereales', 'wheat', 'Moissonneuse-batteuse récoltant un champ de blé doré', 'Combine harvester working a golden wheat field');
        $vegetables = $p('maraichage', 'sprout', 'Rangs de salades et de légumes sous irrigation goutte-à-goutte', 'Rows of lettuce and vegetables under drip irrigation');
        $orchards = $p('arboriculture', 'tree-pine', 'Verger de pommiers palissés avec filets anti-grêle', 'Trellised apple orchard with hail nets');
        $coffee = $p('cafe', 'leaf', 'Branches de caféier chargées de cerises rouges et vertes', 'Coffee branches loaded with red and green cherries');

        // Fiches techniques (PDF fabriqués à la construction) : [fichier, titre, description, édition, lignes].
        $sheet = fn (string $file, string $title, string $text, array $lines) => ['ferme-agro-'.$file, $title, $text, $T('Édition ', 'Edition ').$y, [['h', $title], ...$lines, ['p', $T('Document d’exemple : valeurs indicatives à adapter à chaque parcelle.', 'Sample document: indicative values to adapt to each field.')]]];
        $sheets = [
            $sheet('fiche-mais-hybride', $T('Maïs hybride : fiche variétés', 'Hybrid corn: variety sheet'), $T('Précocité, densité de semis, potentiel et tolérances.', 'Maturity, seeding rate, yield potential and tolerances.'), [['li', $T('Densité : 75 000 à 90 000 grains/ha', 'Seeding rate: 30,000 to 36,000 seeds/acre')], ['li', $T('Tolérance à la sécheresse : bonne', 'Drought tolerance: good')], ['li', $T('Cycle : 110 à 125 jours', 'Maturity: 110 to 125 days')]]),
            $sheet('guide-fertilisation-ble', $T('Guide de fertilisation du blé', 'Wheat fertility guide'), $T('Doses d’azote fractionnées selon le stade et l’objectif.', 'Split nitrogen rates by growth stage and yield goal.'), [['li', $T('Apport 1 : tallage', 'Pass 1: tillering')], ['li', $T('Apport 2 : épi 1 cm', 'Pass 2: jointing')], ['li', $T('Apport 3 : dernière feuille', 'Pass 3: flag leaf')]]),
            $sheet('fiche-goutte-a-goutte', $T('Irrigation goutte-à-goutte', 'Drip irrigation'), $T('Dimensionnement, filtration, entretien et pilotage.', 'Design, filtration, maintenance and scheduling.'), [['li', $T('Débit des goutteurs : 1 à 2 l/h', 'Emitter flow: 0.25 to 0.5 gal/h')], ['li', $T('Filtration à 120 mesh minimum', 'Filtration at 120 mesh minimum')], ['li', $T('Rinçage des lignes chaque mois', 'Flush lines monthly')]]),
            $sheet('programme-biostimulant', $T('Programme biostimulant', 'Biostimulant program'), $T('Positionnement, compatibilités et résultats d’essais.', 'Timing, tank-mix compatibility and trial results.'), [['li', $T('Deux passages : levée et floraison', 'Two passes: emergence and bloom')], ['li', $T('Compatible avec la plupart des engrais foliaires', 'Compatible with most foliar fertilizers')]]),
            $sheet('catalogue-semences-maraicheres', $T('Catalogue semences maraîchères', 'Vegetable seed catalog'), $T('Tomate, oignon, chou, piment : variétés et résistances.', 'Tomato, onion, cabbage, pepper: varieties and resistances.'), [['li', $T('42 variétés hybrides et fixées', '42 hybrid and open-pollinated varieties')], ['li', $T('Résistances indiquées pour chaque variété', 'Resistances listed for each variety')]]),
            $sheet('charte-qualite', $T('Charte qualité et traçabilité', 'Quality and traceability charter'), $T('Contrôle des lots, germination, stockage et rappels.', 'Lot testing, germination, storage and recalls.'), [['li', $T('Test de germination sur chaque lot', 'Germination test on every lot')], ['li', $T('Numéro de lot sur chaque sac', 'Lot number on every bag')], ['li', $T('Échantillons conservés deux ans', 'Samples kept for two years')]]),
        ];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Semences, nutrition des plantes, irrigation et conseil agronomique pour les agriculteurs et les filières, avec un réseau de distributeurs agréés.', 'Seeds, crop nutrition, irrigation and agronomy services for growers and value chains, backed by a network of authorized dealers.'),
            'sections' => [
                L::panoramaHero($theme, [
                    'eyebrow' => $T('Semences · Nutrition · Irrigation · Conseil', 'Seeds · Nutrition · Irrigation · Agronomy'),
                    'title' => $T('Des rendements mesurés, parcelle par parcelle', 'Measured yields, field by field'),
                    'text' => $T('Nous fournissons aux agriculteurs et aux filières les intrants, les équipements et l’accompagnement agronomique qui font la différence à la récolte, preuves d’essais à l’appui.', 'We supply growers and value chains with the inputs, equipment and agronomy support that make a difference at harvest, backed by trial data.'),
                    'buttons' => [[$T('Nos solutions', 'Our solutions'), $solutions], [$T('Demander un agronome', 'Request an agronomist'), $agronomy]],
                    'photo' => $p('accueil', 'mountain', 'Vue panoramique de grandes parcelles cultivées sous un ciel dégagé', 'Panoramic view of large cultivated fields under a clear sky'),
                    'items' => [
                        ['sprout', '120+', $T('variétés de semences certifiées', 'certified seed varieties')],
                        ['users', '18 000', $T('agriculteurs accompagnés', 'growers supported')],
                        ['globe', $T('14 pays', '14 countries'), $T('couverts par nos distributeurs', 'covered by our dealers')],
                        ['trending-up', '+21 %', $T('de rendement moyen en essais', 'average yield gain in trials')],
                    ],
                ]),
                L::tabs($theme, ['eyebrow' => $T('Solutions', 'Solutions'), 'title' => $T('Quatre métiers, un même programme', 'Four businesses, one program'), 'intro' => $T('Chaque solution se combine avec les autres dans un programme de culture construit avec votre agronome.', 'Each solution works with the others in a crop program built with your agronomist.'),
                    'photo' => $p('solutions', 'package', 'Sacs de semences empilés sur des palettes dans un entrepôt propre', 'Seed bags stacked on pallets in a clean warehouse'),
                    'items' => [
                        [$T('Semences', 'Seeds'), L::listHtml($T('Des variétés testées dans vos conditions avant d’entrer au catalogue.', 'Varieties tested in your conditions before they enter the catalog.'), [[$T('Maïs et sorgho hybrides', 'Hybrid corn and sorghum'), $T('précocités adaptées à chaque zone', 'maturities matched to each zone')], [$T('Blé et riz', 'Wheat and rice'), $T('tolérance à la sécheresse et à la verse', 'drought and lodging tolerance')], [$T('Maraîchage', 'Vegetables'), $T('tomate, oignon, chou, piment', 'tomato, onion, cabbage, pepper')]])],
                        [$T('Nutrition', 'Nutrition'), L::listHtml($T('Une fertilisation calculée à partir de l’analyse de sol, pas d’un tarif.', 'Fertility based on soil analysis, not on a price list.'), [[$T('Engrais de fond', 'Base fertilizers'), $T('formules NPK sur mesure', 'custom NPK blends')], [$T('Biostimulants', 'Biostimulants'), $T('enracinement et tolérance au stress', 'rooting and stress tolerance')], [$T('Oligo-éléments', 'Micronutrients'), $T('zinc, bore, soufre selon les carences', 'zinc, boron, sulfur based on deficiencies')]])],
                        [$T('Irrigation', 'Irrigation'), L::listHtml($T('Apporter l’eau juste nécessaire, au bon moment.', 'Deliver just the water needed, at the right time.'), [[$T('Goutte-à-goutte', 'Drip'), $T('maraîchage et arboriculture', 'vegetables and orchards')], [$T('Pivots et enrouleurs', 'Pivots and travelers'), $T('grandes cultures', 'row crops')], [$T('Capteurs d’humidité', 'Soil moisture probes'), $T('pilotage depuis le téléphone', 'scheduling from your phone')]])],
                        [$T('Protection', 'Protection'), L::listHtml($T('Une protection intégrée : observer d’abord, traiter seulement si nécessaire.', 'Integrated management: scout first, treat only when needed.'), [[$T('Biocontrôle', 'Biocontrols'), $T('auxiliaires et produits d’origine naturelle', 'beneficials and naturally derived products')], [$T('Outils d’aide à la décision', 'Decision tools'), $T('modèles de risque et seuils d’intervention', 'risk models and action thresholds')], [$T('Bonnes pratiques', 'Stewardship'), $T('doses homologuées et équipements de protection', 'labeled rates and protective equipment')]])],
                    ]]),
                M::chart($theme, ['bg' => 'light', 'eyebrow' => $T('Essais au champ', 'Field trials'), 'title' => $T('Témoin contre programme', 'Grower practice vs. program'),
                    'html' => $T('Trois campagnes d’essais en bandes chez des agriculteurs partenaires : la parcelle témoin suit la pratique habituelle, la parcelle voisine notre programme complet (variété, nutrition, irrigation pilotée).', 'Three seasons of strip trials with partner growers: the control strip follows usual practice, the neighboring strip our full program (variety, nutrition, scheduled irrigation).'),
                    'bullets' => [$T('Récolte et pesée par un organisme indépendant', 'Harvest and weighing by an independent body'), $T('Résultats publiés, y compris les moins bons', 'Results published, including the weaker ones')],
                    'buttons' => [[$T('Tous les résultats', 'All results'), $trials]],
                    'chart' => ['kind' => 'bar', 'title' => $T('Rendement moyen (t/ha)', 'Average yield (t/ha)'), 'series' => [$T('Témoin', 'Control'), $T('Programme', 'Program')],
                        'rows' => [[$T('Maïs', 'Corn'), '7.2', '9.0'], [$T('Blé', 'Wheat'), '6.4', '7.6'], [$T('Riz', 'Rice'), '5.1', '6.3'], [$T('Soja', 'Soybeans'), '2.8', '3.4']]],
                ]),
                L::numbered($theme, ['eyebrow' => $T('Accompagnement agronomique', 'Agronomy support'), 'title' => $T('Un agronome à vos côtés toute la campagne', 'An agronomist with you all season'), 'items' => [
                    [$T('Diagnostic de parcelle', 'Field diagnosis'), $T('Analyse de sol, historique des rendements et contraintes d’eau, avant de proposer quoi que ce soit.', 'Soil analysis, yield history and water constraints, before we recommend anything.')],
                    [$T('Programme de culture', 'Crop program'), $T('Variété, densité, plan de fertilisation et calendrier d’irrigation, chiffrés à l’hectare.', 'Variety, seeding rate, fertility plan and irrigation schedule, costed per hectare.')],
                    [$T('Suivi en saison', 'In-season follow-up'), $T('Visites aux stades clés, capteurs connectés et alertes météo ou ravageurs.', 'Visits at key growth stages, connected sensors and weather or pest alerts.')],
                    [$T('Bilan de campagne', 'Season review'), $T('Rendement, marge et ajustements pour la saison suivante, chiffres à l’appui.', 'Yield, margin and adjustments for next season, backed by numbers.')],
                ]]),
                L::bento($theme, ['bg' => 'light', 'eyebrow' => $T('Filières', 'Value chains'), 'title' => $T('Spécialistes de vos cultures', 'Specialists in your crops'), 'rows' => [
                    [['photo', 58, $cereals, $T('Céréales et oléagineux', 'Grains and oilseeds'), $T('Maïs, blé, riz, sorgho, soja, tournesol.', 'Corn, wheat, rice, sorghum, soybeans, sunflower.')], ['stat', 42, '6', $T('filières suivies par des équipes dédiées', 'value chains served by dedicated teams'), 'primary']],
                    [['photo', 34, $vegetables, $T('Maraîchage', 'Vegetables'), $T('Plein champ et sous abri.', 'Open field and protected.')], ['photo', 33, $orchards, $T('Arboriculture', 'Orchards'), $T('Fruits à pépins et à noyau.', 'Pome and stone fruit.')], ['photo', 33, $coffee, $T('Cultures pérennes', 'Perennial crops'), $T('Café, cacao, agrumes.', 'Coffee, cocoa, citrus.')]],
                    [['color', 50, 'factory', $T('Contrats de production', 'Contract farming'), $T('Pour les transformateurs : semences, cahier des charges et suivi des producteurs.', 'For processors: seed, specifications and grower monitoring.'), 'dark'], ['color', 50, 'tractor', $T('Grandes exploitations', 'Large operations'), $T('Achats groupés, livraison sur site et agronome attitré.', 'Volume purchasing, on-farm delivery and a dedicated agronomist.'), 'accent']],
                ]]),
                C::documents($theme, ['eyebrow' => $T('Fiches techniques', 'Technical sheets'), 'title' => $T('Télécharger la documentation', 'Download the documentation'), 'intro' => $T('Nos fiches en PDF, mises à jour à chaque campagne.', 'Our PDF sheets, updated every season.'), 'layout' => 'grid', 'cols' => 3, 'bg' => 'white', 'button' => $T('Télécharger', 'Download'), 'items' => $sheets]),
                C::marquee($theme, ['items' => [$T('Semences certifiées', 'Certified seed'), 'ISO 9001', 'ISO 14001', $T('Traçabilité lot par lot', 'Lot-by-lot traceability'), $T('Essais indépendants', 'Independent trials'), $T('Emballages recyclables', 'Recyclable packaging'), $T('Conseil séparé de la vente', 'Advice separate from sales')], 'tone' => 'light', 'separator' => 'dot', 'speed' => 35]),
                B::cta($theme, ['title' => $T('Préparons votre prochaine campagne', 'Let’s plan your next season'), 'text' => $T('Un agronome de votre région vous rappelle sous 48 heures pour organiser une visite de parcelle.', 'An agronomist from your region calls you back within 48 hours to set up a field visit.'), 'buttons' => [[$T('Demander une visite', 'Request a visit'), $agronomy, 'accent'], [$T('Trouver un distributeur', 'Find a dealer'), $network, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'solutions', 'slug' => $u('solutions', 'solutions'), 'title' => $T('Solutions', 'Solutions'),
            'description' => $T('Semences certifiées, nutrition des plantes, irrigation goutte-à-goutte et pivots, protection intégrée : nos gammes et des programmes par culture.', 'Certified seed, crop nutrition, drip and pivot irrigation, integrated protection: our product lines and crop-by-crop programs.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Solutions', 'Solutions'), 'title' => $T('Des gammes pensées pour travailler ensemble', 'Product lines built to work together'), 'intro' => $T('Choisissez une gamme, ou laissez votre agronome composer le programme complet.', 'Choose a product line, or let your agronomist build the full program.')]),
                L::flip($theme, ['eyebrow' => $T('Gammes', 'Product lines'), 'title' => $T('Nos quatre gammes', 'Our four lines'), 'items' => [
                    ['sprout', $T('Semences', 'Seeds'), $T('120 variétés certifiées', '120 certified varieties'), $T('Testées chez vous', 'Tested where you farm'), $T('Chaque variété passe deux saisons d’essais dans la zone avant d’entrer au catalogue. Germination contrôlée sur chaque lot.', 'Every variety goes through two seasons of local trials before entering the catalog. Germination checked on every lot.'), $T('Voir les essais', 'See the trials'), $trials],
                    ['flask-conical', $T('Nutrition', 'Nutrition'), $T('Engrais, biostimulants, oligo-éléments', 'Fertilizers, biostimulants, micronutrients'), $T('Selon l’analyse de sol', 'Based on soil tests'), $T('Formules sur mesure, fractionnement des apports et suivi des carences en cours de saison.', 'Custom blends, split applications and in-season deficiency monitoring.'), $T('Demander une analyse', 'Request a soil test'), $agronomy],
                    ['droplet', $T('Irrigation', 'Irrigation'), $T('Goutte-à-goutte, pivots, capteurs', 'Drip, pivots, probes'), $T('Jusqu’à 40 % d’eau en moins', 'Up to 40% less water'), $T('Étude, installation, mise en service et formation de vos équipes, puis pilotage par capteurs.', 'Design, installation, commissioning and crew training, then sensor-based scheduling.'), $T('Parler à un technicien', 'Talk to a technician'), $agronomy],
                    ['shield-check', $T('Protection', 'Protection'), $T('Protection intégrée', 'Integrated management'), $T('Observer avant de traiter', 'Scout before you spray'), $T('Biocontrôle, modèles de risque et seuils d’intervention pour traiter moins et mieux, dans le respect des doses homologuées.', 'Biocontrols, risk models and action thresholds to treat less and better, within labeled rates.'), $T('Nos ressources', 'Our resources'), $resources],
                ]]),
                L::tabs($theme, ['bg' => 'light', 'eyebrow' => $T('Par culture', 'By crop'), 'title' => $T('Programmes types', 'Sample programs'), 'intro' => $T('Exemples de programmes, ajustés ensuite à chaque parcelle par votre agronome.', 'Sample programs, then fine-tuned to each field by your agronomist.'), 'style' => 'line', 'items' => [
                    [$T('Maïs', 'Corn'), L::tableHtml([[$T('Stade', 'Stage'), $T('Solution', 'Solution'), $T('Objectif', 'Goal')], [$T('Semis', 'Planting'), $T('Hybride adapté et engrais starter', 'Matched hybrid and starter fertilizer'), $T('Levée rapide et homogène', 'Fast, even emergence')], [$T('6 feuilles', 'V6'), $T('Azote fractionné et zinc', 'Split nitrogen and zinc'), $T('Potentiel de grains', 'Kernel potential')], [$T('Floraison', 'Tasseling'), $T('Irrigation pilotée par capteurs', 'Probe-scheduled irrigation'), $T('Éviter le stress hydrique', 'Avoid water stress')]])],
                    [$T('Blé', 'Wheat'), L::tableHtml([[$T('Stade', 'Stage'), $T('Solution', 'Solution'), $T('Objectif', 'Goal')], [$T('Semis', 'Planting'), $T('Variété tolérante à la verse', 'Lodging-tolerant variety'), $T('Peuplement régulier', 'Uniform stand')], [$T('Tallage', 'Tillering'), $T('Premier apport d’azote et soufre', 'First nitrogen pass with sulfur'), $T('Nombre d’épis', 'Head count')], [$T('Dernière feuille', 'Flag leaf'), $T('Biostimulant et surveillance des maladies', 'Biostimulant and disease scouting'), $T('Remplissage du grain', 'Grain fill')]])],
                    [$T('Tomate', 'Tomato'), L::tableHtml([[$T('Stade', 'Stage'), $T('Solution', 'Solution'), $T('Objectif', 'Goal')], [$T('Plantation', 'Transplanting'), $T('Hybride résistant et goutte-à-goutte', 'Resistant hybrid and drip'), $T('Reprise rapide', 'Quick establishment')], [$T('Floraison', 'Flowering'), $T('Fertirrigation calcium et potassium', 'Calcium and potassium fertigation'), $T('Nouaison', 'Fruit set')], [$T('Récolte', 'Harvest'), $T('Biocontrôle et pièges', 'Biocontrols and traps'), $T('Fruits sains, sans résidus inutiles', 'Healthy fruit, no unnecessary residues')]])],
                    [$T('Café', 'Coffee'), L::tableHtml([[$T('Période', 'Period'), $T('Solution', 'Solution'), $T('Objectif', 'Goal')], [$T('Après récolte', 'Post-harvest'), $T('Taille et engrais organo-minéral', 'Pruning and organo-mineral fertilizer'), $T('Régénérer les plants', 'Regenerate the trees')], [$T('Floraison', 'Flowering'), $T('Bore et zinc foliaires', 'Foliar boron and zinc'), $T('Fécondation', 'Pollination')], [$T('Grossissement', 'Bean fill'), $T('Irrigation d’appoint', 'Supplemental irrigation'), $T('Calibre des cerises', 'Cherry size')]])],
                ]]),
                L::beforeAfter($theme, ['eyebrow' => $T('Irrigation', 'Irrigation'), 'title' => $T('La même parcelle, une saison plus tard', 'The same field, one season later'),
                    'html' => $T('Passage d’une irrigation à la raie à un goutte-à-goutte piloté par capteurs : 35 % d’eau en moins et une culture homogène sur toute la parcelle.', 'Switching from furrow irrigation to sensor-scheduled drip: 35% less water and an even crop across the whole field.'),
                    'before' => $p('avant', 'droplet', 'Parcelle de légumes irrégulière avec des zones sèches', 'Patchy vegetable field with dry areas'),
                    'after' => $p('apres', 'sprout', 'Parcelle de légumes verte et régulière avec des lignes de goutte-à-goutte', 'Lush, even vegetable field with drip lines'),
                    'labels' => [$T('Avant', 'Before'), $T('Après', 'After')], 'buttons' => [[$T('Étudier mon projet', 'Assess my project'), $agronomy]]]),
            ]];

        $pages[] = ['key' => 'crops', 'slug' => $u('filieres', 'crops'), 'title' => $T('Filières', 'Value chains'),
            'description' => $T('Céréales et oléagineux, maraîchage, arboriculture et cultures pérennes : des équipes spécialisées par filière, des contrats de production aux grandes exploitations.', 'Grains and oilseeds, vegetables, orchards and perennial crops: teams specialized by value chain, from contract farming to large operations.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Filières', 'Value chains'), 'title' => $T('Une équipe par filière', 'One team per value chain'), 'intro' => $T('Agronomes, chefs de produit et logisticiens qui parlent la langue de votre culture.', 'Agronomists, product managers and logistics staff who speak your crop’s language.')]),
                L::strips($theme, ['items' => [
                    [...$cereals, $T('Grandes cultures', 'Row crops'), $T('Céréales et oléagineux', 'Grains and oilseeds'), $T('Hybrides de maïs et de sorgho, blés et riz adaptés, nutrition fractionnée et pivots : un programme pensé pour le rendement et la marge à l’hectare.', 'Corn and sorghum hybrids, adapted wheat and rice, split nutrition and pivots: a program built for yield and margin per hectare.'), $T('Voir les essais', 'See the trials'), $trials],
                    [...$vegetables, $T('Cultures spécialisées', 'Specialty crops'), $T('Maraîchage', 'Vegetables'), $T('Semences hybrides résistantes, fertirrigation et biocontrôle pour des récoltes régulières, en plein champ comme sous abri.', 'Resistant hybrid seed, fertigation and biocontrols for steady harvests, in open fields and under cover.'), $T('Demander un agronome', 'Request an agronomist'), $agronomy],
                    [...$orchards, $T('Cultures pérennes', 'Perennial crops'), $T('Arboriculture, café et cacao', 'Orchards, coffee and cocoa'), $T('Nutrition des arbres, irrigation localisée et conseils de taille, sur des cycles longs qui demandent un suivi dans la durée.', 'Tree nutrition, micro-irrigation and pruning advice, on long cycles that call for long-term follow-up.'), $T('Trouver un distributeur', 'Find a dealer'), $network],
                ]]),
                L::accordion($theme, ['tag' => 'h2', 'bg' => 'light', 'eyebrow' => $T('Cultures', 'Crops'), 'title' => $T('Cinq cultures, cinq programmes', 'Five crops, five programs'),
                    'text' => $T('Survolez une culture pour découvrir ce que nous y apportons.', 'Hover over a crop to see what we bring to it.'),
                    'items' => [
                        [...$p('mais', 'wheat', 'Épis de maïs mûrs dans un champ en fin d’été', 'Ripe corn ears in a field in late summer'), $T('Maïs', 'Corn'), $T('Hybrides, starter, azote fractionné.', 'Hybrids, starter, split nitrogen.'), $solutions],
                        [...$p('ble', 'wheat', 'Épis de blé dorés balancés par le vent', 'Golden wheat ears swaying in the wind'), $T('Blé', 'Wheat'), $T('Variétés tolérantes, soufre, suivi des maladies.', 'Tolerant varieties, sulfur, disease scouting.'), $solutions],
                        [...$p('tomate', 'sprout', 'Grappes de tomates mûrissant sur des plants palissés', 'Tomato clusters ripening on staked plants'), $T('Tomate', 'Tomato'), $T('Hybrides résistants et fertirrigation.', 'Resistant hybrids and fertigation.'), $solutions],
                        [...$p('pomme-de-terre', 'package', 'Pommes de terre fraîchement récoltées dans la terre', 'Freshly harvested potatoes in the soil'), $T('Pomme de terre', 'Potato'), $T('Plants certifiés, potasse, irrigation pilotée.', 'Certified seed, potash, scheduled irrigation.'), $solutions],
                        [...$coffee, $T('Café', 'Coffee'), $T('Taille, nutrition foliaire, irrigation d’appoint.', 'Pruning, foliar nutrition, supplemental irrigation.'), $solutions],
                    ]]),
                B::cta($theme, ['tone' => 'dark', 'title' => $T('Votre culture n’est pas dans la liste ?', 'Your crop isn’t listed?'), 'text' => $T('Nos agronomes travaillent sur plus de trente cultures. Décrivez-nous la vôtre.', 'Our agronomists work on more than thirty crops. Tell us about yours.'), 'buttons' => [[$T('Nous écrire', 'Write to us'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'agronomy', 'slug' => $u('conseil-agronomique', 'agronomy-services'), 'title' => $T('Conseil agronomique', 'Agronomy services'),
            'description' => $T('Demandez la visite d’un technicien : diagnostic de parcelle, analyse de sol, programme de culture chiffré, suivi en saison et bilan de campagne.', 'Request a technician visit: field diagnosis, soil testing, costed crop program, in-season follow-up and season review.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Conseil agronomique', 'Agronomy services'), 'title' => $T('Le conseil d’abord, le produit ensuite', 'Advice first, products second'), 'intro' => $T('Nos agronomes ne sont pas rémunérés au volume vendu : leur objectif, c’est votre marge.', 'Our agronomists are not paid on sales volume: their goal is your margin.')]),
                L::overlap($theme, [
                    'photo' => $p('agronome', 'clipboard-check', 'Agronome avec une tablette examinant des plants de maïs avec un agriculteur', 'Agronomist with a tablet checking corn plants with a farmer'),
                    'eyebrow' => $T('Sur le terrain', 'In the field'), 'title' => $T('Quarante agronomes, au plus près des parcelles', 'Forty agronomists, close to your fields'),
                    'html' => $T('Chaque agronome suit un territoire et un nombre limité d’exploitations, pour connaître vos sols, votre matériel et vos objectifs.', 'Each agronomist covers one territory and a limited number of farms, so they know your soils, your equipment and your goals.'),
                    'bullets' => [$T('Analyse de sol en laboratoire partenaire', 'Soil analysis at a partner lab'), $T('Programme chiffré à l’hectare', 'Program costed per hectare'), $T('Compte rendu écrit après chaque visite', 'Written report after every visit')],
                ]),
                L::numbered($theme, ['bg' => 'light', 'eyebrow' => $T('La visite', 'The visit'), 'title' => $T('Comment se passe une première visite', 'How a first visit works'), 'items' => [
                    [$T('Prise de rendez-vous', 'Scheduling'), $T('Le technicien de votre zone vous appelle sous 48 heures.', 'The technician for your area calls you within 48 hours.')],
                    [$T('Tour de plaine', 'Field walk'), $T('Observation des cultures, profils de sol et prélèvements.', 'Crop observation, soil pits and sampling.')],
                    [$T('Analyse', 'Analysis'), $T('Résultats de laboratoire sous dix jours.', 'Lab results within ten days.')],
                    [$T('Proposition', 'Recommendation'), $T('Programme de culture et budget, sans obligation d’achat.', 'Crop program and budget, with no obligation to buy.')],
                ]]),
                C::form($theme, ['eyebrow' => $T('Demande de visite', 'Visit request'), 'title' => $T('Faire venir un technicien', 'Book a technician'), 'intro' => $T('Décrivez votre exploitation : le technicien de votre zone vous rappelle sous 48 heures.', 'Describe your farm: the technician for your area calls you back within 48 hours.'),
                    'bullets' => [$T('Première visite gratuite', 'First visit free of charge'), $T('Sans engagement d’achat', 'No purchase obligation'), $T('Données de l’exploitation confidentielles', 'Farm data kept confidential')],
                    'name' => $T('Demande de visite', 'Visit request'), 'button' => $T('Demander une visite', 'Request a visit'), 'success' => $T('Merci ! Le technicien de votre zone vous rappelle sous 48 heures.', 'Thank you! The technician for your area will call you within 48 hours.'), 'subject' => $T('Demande de visite d’un technicien', 'Technician visit request'),
                    'fields' => [
                        ['text', $T('Nom de l’exploitation', 'Farm name'), 'exploitation', true, '50'],
                        ['text', $T('Région ou pays', 'Region or country'), 'region', true, '50'],
                        ['select', $T('Culture principale', 'Main crop'), 'culture', true, '50', [$T('Maïs', 'Corn'), $T('Blé', 'Wheat'), $T('Riz', 'Rice'), $T('Soja', 'Soybeans'), $T('Maraîchage', 'Vegetables'), $T('Arboriculture', 'Orchards'), $T('Café ou cacao', 'Coffee or cocoa'), $T('Autre', 'Other')]],
                        ['number', $T('Surface (ha)', 'Area (ha)'), 'surface', true, '50'],
                        ['checkboxes', $T('Sujets à aborder', 'Topics to cover'), 'sujets', false, '100', [$T('Semences', 'Seeds'), $T('Fertilisation', 'Fertility'), $T('Irrigation', 'Irrigation'), $T('Protection des cultures', 'Crop protection')]],
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', false, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                        ['textarea', $T('Votre situation', 'Your situation'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ma demande.', 'I agree to be contacted about my request.'), 'consentement', true],
                    ]]),
                B::team($theme, ['eyebrow' => $T('Nos agronomes', 'Our agronomists'), 'title' => $T('Quelques visages de l’équipe', 'Some of the team'), 'items' => [
                    ['[Prénom Nom]', $T('Responsable agronomie, grandes cultures', 'Head of agronomy, row crops'), 'ferme-agro-equipe-1'],
                    ['[Prénom Nom]', $T('Agronome maraîchage', 'Vegetable agronomist'), 'ferme-agro-equipe-2'],
                    ['[Prénom Nom]', $T('Ingénieure irrigation', 'Irrigation engineer'), 'ferme-agro-equipe-3'],
                ]]),
            ]];

        $pages[] = ['key' => 'trials', 'slug' => $u('essais-et-resultats', 'field-trials'), 'title' => $T('Essais et résultats', 'Field trials'),
            'description' => $T('Résultats de nos essais au champ : rendements témoin et programme par culture et par zone, protocole en bandes, pesées indépendantes et résultats publiés.', 'Our field trial results: control vs. program yields by crop and zone, strip-trial protocol, independent weighing and published results.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Essais', 'Trials'), 'title' => $T('Nos chiffres, tous nos chiffres', 'Our numbers, all of them'), 'intro' => $T('180 essais en trois campagnes, chez des agriculteurs partenaires, dans des conditions réelles.', '180 trials over three seasons, with partner growers, under real conditions.')]),
                M::chart($theme, ['eyebrow' => $T('Synthèse', 'Summary'), 'title' => $T('Gain de rendement par culture', 'Yield gain by crop'), 'reverse' => true,
                    'html' => $T('Écart moyen entre la bande « programme » et la bande témoin voisine, toutes zones confondues, sur trois campagnes.', 'Average difference between the program strip and the neighboring control strip, across all zones, over three seasons.'),
                    'bullets' => [$T('Les écarts varient fortement selon la pluviométrie', 'Gains vary widely with rainfall'), $T('Marge nette calculée pour chaque essai', 'Net margin calculated for every trial')],
                    'chart' => ['kind' => 'hbar', 'suffix' => '%', 'series' => [$T('Gain de rendement', 'Yield gain')],
                        'rows' => [[$T('Tomate', 'Tomato'), '27'], [$T('Maïs', 'Corn'), '25'], [$T('Riz', 'Rice'), '24'], [$T('Soja', 'Soybeans'), '21'], [$T('Blé', 'Wheat'), '19'], [$T('Pomme de terre', 'Potato'), '18']]],
                ]),
                M::table($theme, ['bg' => 'light', 'eyebrow' => $T('Détail', 'Details'), 'title' => $T('Résultats par zone', 'Results by zone'), 'rows' => [
                    [$T('Culture', 'Crop'), $T('Zone', 'Zone'), $T('Essais', 'Trials'), $T('Témoin (t/ha)', 'Control (t/ha)'), $T('Programme (t/ha)', 'Program (t/ha)'), $T('Écart', 'Gain')],
                    [$T('Maïs', 'Corn'), $T('[Zone irriguée]', '[Irrigated zone]'), '34', '8,1', '10,2', '+26 %'],
                    [$T('Maïs', 'Corn'), $T('[Zone pluviale]', '[Rain-fed zone]'), '28', '6,3', '7,7', '+22 %'],
                    [$T('Blé', 'Wheat'), $T('[Plaine]', '[Plains]'), '30', '6,4', '7,6', '+19 %'],
                    [$T('Riz', 'Rice'), $T('[Vallée]', '[Valley]'), '26', '5,1', '6,3', '+24 %'],
                    [$T('Soja', 'Soybeans'), $T('[Plateau]', '[Upland]'), '22', '2,8', '3,4', '+21 %'],
                    [$T('Tomate', 'Tomato'), $T('[Zone maraîchère]', '[Vegetable belt]'), '40', '48', '61', '+27 %'],
                ], 'note' => $T('Résultats d’exemple. Protocole complet et données brutes sur demande.', 'Sample results. Full protocol and raw data available on request.')]),
                L::statement($theme, ['bg' => 'dark', 'eyebrow' => $T('Notre méthode', 'Our method'),
                    'text' => $T('Bandes côte à côte, même semis, même sol : seule la conduite change. Les pesées sont faites par un organisme indépendant et nous publions aussi les essais décevants.', 'Side-by-side strips, same planting date, same soil: only the management changes. Weighing is done by an independent body and we publish the disappointing trials too.'),
                    'source' => $T('[Prénom Nom], responsable des essais', '[First Last], trials manager'),
                    'buttons' => [[$T('Demander le protocole', 'Request the protocol'), $contact]]]),
            ]];

        $pages[] = ['key' => 'network', 'slug' => $u('reseau-de-distribution', 'dealer-network'), 'title' => $T('Réseau de distribution', 'Dealer network'),
            'description' => $T('Trouvez un distributeur agréé près de chez vous : semences, engrais et matériel d’irrigation en stock, conseil de proximité et livraison sur l’exploitation.', 'Find an authorized dealer near you: seed, fertilizer and irrigation equipment in stock, local advice and on-farm delivery.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Réseau', 'Network'), 'title' => $T('Un distributeur à moins d’une heure', 'A dealer within an hour'), 'intro' => $T('Des points de vente agréés, formés à nos gammes et approvisionnés chaque semaine.', 'Authorized outlets, trained on our lines and restocked every week.')]),
                L::bento($theme, ['eyebrow' => $T('Logistique', 'Logistics'), 'title' => $T('Le bon produit, au bon moment', 'The right product, at the right time'), 'rows' => [
                    [['stat', 34, '260', $T('points de vente agréés', 'authorized outlets'), 'primary'], ['photo', 66, $p('entrepot', 'warehouse', 'Entrepôt logistique avec palettes d’engrais et chariot élévateur', 'Logistics warehouse with fertilizer pallets and a forklift'), $T('Quatre plateformes régionales', 'Four regional hubs'), $T('Stocks tampons avant chaque saison de semis.', 'Buffer stock ahead of every planting season.')]],
                    [['photo', 50, $p('livraison', 'truck', 'Camion livrant des sacs de semences dans une cour de ferme', 'Truck delivering seed bags to a farmyard'), $T('Livraison sur l’exploitation', 'On-farm delivery'), $T('Sous 72 heures en pleine saison.', 'Within 72 hours in peak season.')], ['color', 25, 'graduation-cap', $T('Vendeurs formés', 'Trained staff'), $T('Formation technique deux fois par an.', 'Technical training twice a year.'), 'light'], ['color', 25, 'shield-check', $T('Produits authentiques', 'Genuine products'), $T('Sacs scellés, lot vérifiable.', 'Sealed bags, verifiable lot.'), 'dark']],
                ]]),
                M::table($theme, ['bg' => 'light', 'eyebrow' => $T('Trouver un distributeur', 'Find a dealer'), 'title' => $T('Distributeurs par région', 'Dealers by region'), 'rows' => [
                    [$T('Région', 'Region'), $T('Distributeur agréé', 'Authorized dealer'), $T('Ville', 'City'), $T('Téléphone', 'Phone')],
                    [$T('[Région Nord]', '[North region]'), $T('[Nom du distributeur]', '[Dealer name]'), $T('[Ville]', '[City]'), '+00 0 00 00 00 00'],
                    [$T('[Région Centre]', '[Central region]'), $T('[Nom du distributeur]', '[Dealer name]'), $T('[Ville]', '[City]'), '+00 0 00 00 00 00'],
                    [$T('[Région Sud]', '[South region]'), $T('[Nom du distributeur]', '[Dealer name]'), $T('[Ville]', '[City]'), '+00 0 00 00 00 00'],
                    [$T('[Région Est]', '[East region]'), $T('[Nom du distributeur]', '[Dealer name]'), $T('[Ville]', '[City]'), '+00 0 00 00 00 00'],
                    [$T('[Région Ouest]', '[West region]'), $T('[Nom du distributeur]', '[Dealer name]'), $T('[Ville]', '[City]'), '+00 0 00 00 00 00'],
                    [$T('Export', 'Export'), $T('Service export', 'Export desk'), $T('[Ville du siège]', '[Head office city]'), '+00 0 00 00 00 00'],
                ], 'note' => $T('Liste d’exemple : remplacez-la par vos distributeurs agréés.', 'Sample list: replace it with your authorized dealers.')]),
                L::splitScreen($theme, ['tag' => 'h2', 'tone' => 'primary', 'photo' => $p('distributeur', 'store', 'Comptoir d’un magasin agricole avec sacs de semences et conseiller', 'Farm supply store counter with seed bags and a sales advisor'),
                    'eyebrow' => $T('Devenir distributeur', 'Become a dealer'), 'title' => $T('Rejoignez le réseau', 'Join the network'),
                    'text' => $T('Vous tenez un magasin agricole ou une coopérative ? Accédez à nos gammes, à la formation technique et au soutien de nos agronomes sur votre zone.', 'Do you run a farm supply store or a cooperative? Get access to our lines, technical training and support from our agronomists in your area.'),
                    'buttons' => [[$T('Devenir distributeur', 'Become a dealer'), $contact]]]),
            ]];

        $pages[] = ['key' => 'resources', 'slug' => $u('ressources', 'resources'), 'title' => $T('Ressources', 'Resources'),
            'description' => $T('Ressources agronomiques : articles techniques sur la fertilisation, l’irrigation et le semis, fiches produits et guides à télécharger en PDF.', 'Agronomy resources: technical articles on fertility, irrigation and planting, product sheets and guides to download as PDFs.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Ressources', 'Resources'), 'title' => $T('Le savoir agronomique, en accès libre', 'Agronomy know-how, freely available'), 'intro' => $T('Articles de nos agronomes et documentation technique à télécharger.', 'Articles from our agronomists and technical documentation to download.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read more')]),
                C::documents($theme, ['side' => true, 'eyebrow' => $T('Documentation', 'Documentation'), 'title' => $T('Fiches et guides PDF', 'PDF sheets and guides'), 'intro' => $T('À consulter sur le terrain ou à imprimer pour vos équipes.', 'To read in the field or print for your crews.'), 'button' => $T('Télécharger', 'Download'), 'buttons' => [[$T('Demander un document', 'Request a document'), $contact]], 'items' => $sheets]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez-nous : service commercial, demande de visite d’un agronome, devenir distributeur, export. Horaires du siège et de l’assistance technique.', 'Contact us: sales, agronomist visit requests, becoming a dealer, export. Head office and technical support hours.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Parlons de vos cultures', 'Let’s talk about your crops'), 'intro' => $T('Commercial, agronomie, distribution ou export : votre demande arrive au bon service.', 'Sales, agronomy, distribution or export: your request reaches the right team.')]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Précisez votre région et votre culture principale pour une réponse plus rapide.', 'Mention your region and main crop for a faster answer.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['id-card', $T('Immatriculation [N° d’entreprise]', 'Company registration [Registration no.]')],
                    ], 'social' => ['facebook', 'youtube', 'whatsapp'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['bg' => 'light', 'eyebrow' => $T('Disponibilités', 'Availability'), 'title' => $T('Siège et assistance technique', 'Head office and technical support'),
                    'photo' => $p('siege', 'building-2', 'Bâtiment de bureaux moderne entouré de parcelles d’essais', 'Modern office building surrounded by trial plots'),
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('8 h – 17 h 30', '8 am – 5:30 pm')], [$T('Samedi', 'Saturday'), $T('8 h – 12 h (saison de semis)', '8 am – noon (planting season)')], [$T('Assistance agronomique', 'Agronomy hotline'), $T('7 j / 7 en pleine saison', '7 days a week in peak season'), true]],
                    'items' => [['truck', $T('Commandes et livraisons : service client', 'Orders and deliveries: customer service')], ['handshake', $T('Distribution et export : service commercial', 'Distribution and export: sales team')], ['credit-card', $T('Paiement par carte bancaire, virement ou paiement mobile', 'Payment by card, bank transfer or mobile payment')]]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions fréquentes', 'Frequently asked questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Vendez-vous directement aux agriculteurs ?', 'Do you sell directly to growers?'), $T('Les grandes exploitations peuvent commander en direct ; les autres achètent chez nos distributeurs agréés, aux mêmes conditions techniques.', 'Large operations can order directly; others buy from our authorized dealers, with the same technical support.')],
                    [$T('Quel est le délai de livraison ?', 'What are delivery times?'), $T('Sous 72 heures en saison depuis nos plateformes régionales, plus pour les équipements d’irrigation sur mesure.', 'Within 72 hours in season from our regional hubs, longer for custom irrigation equipment.')],
                    [$T('Comment vérifier qu’un sac est authentique ?', 'How can I check a bag is genuine?'), $T('Chaque sac porte un numéro de lot et un code à vérifier auprès du service client.', 'Every bag carries a lot number and a code you can check with customer service.')],
                    [$T('Exportez-vous ?', 'Do you export?'), $T('Oui, via notre service export, dans le respect des règles phytosanitaires de chaque pays.', 'Yes, through our export desk, in line with each country’s plant health rules.')],
                ]]),
            ]];

        $blog = [
            'base' => $u('ressources', 'resources'),
            'title' => $T('Ressources', 'Resources'),
            'categories' => [
                'fertilisation' => [$T('Fertilisation', 'Fertility'), $T('Analyses de sol, doses et fractionnement.', 'Soil tests, rates and split applications.')],
                'irrigation' => [$T('Irrigation', 'Irrigation'), $T('Économiser l’eau sans perdre de rendement.', 'Saving water without losing yield.')],
                'semis' => [$T('Semis et variétés', 'Planting and varieties'), $T('Choisir, semer, réussir la levée.', 'Choosing, planting, getting a good stand.')],
            ],
            'posts' => [
                ['key' => 'sol', 'slug' => $u('lire-une-analyse-de-sol', 'reading-a-soil-test'), 'category' => 'fertilisation', 'tags' => [$T('Analyse de sol', 'Soil testing')],
                    'title' => $T('Lire une analyse de sol en cinq minutes', 'Reading a soil test in five minutes'),
                    'excerpt' => $T('pH, matière organique, phosphore, potasse : les quatre lignes qui décident de votre fertilisation.', 'pH, organic matter, phosphorus, potassium: the four lines that drive your fertility plan.'),
                    'photo' => ['ferme-agro-article-sol', 'flask-conical', $T('Mains tenant une poignée de terre au-dessus d’un champ labouré', 'Hands holding a handful of soil above a plowed field')],
                    'heading' => $T('Commencer par le pH', 'Start with pH'),
                    'body' => [
                        $T('Un pH trop acide bloque le phosphore : avant d’ajouter de l’engrais, corrigez le sol.', 'A pH that is too acidic locks up phosphorus: correct the soil before adding fertilizer.'),
                        $T('La matière organique dit beaucoup de la réserve en eau et de la vie du sol.', 'Organic matter tells you a lot about water-holding capacity and soil life.'),
                        $T('Comparez toujours avec l’analyse précédente : c’est la tendance qui compte.', 'Always compare with the previous test: the trend is what matters.'),
                    ]],
                ['key' => 'irrigation', 'slug' => $u('piloter-son-irrigation', 'scheduling-irrigation'), 'category' => 'irrigation', 'tags' => [$T('Capteurs', 'Sensors')],
                    'title' => $T('Piloter son irrigation avec des capteurs d’humidité', 'Scheduling irrigation with soil moisture probes'),
                    'excerpt' => $T('Arroser quand la plante en a besoin, pas quand le calendrier le dit.', 'Water when the crop needs it, not when the calendar says so.'),
                    'photo' => ['ferme-agro-article-irrigation', 'droplet', $T('Ligne de goutte-à-goutte arrosant de jeunes plants au pied', 'Drip line watering young plants at the base')],
                    'quote' => $T('« Le meilleur litre d’eau est celui qu’on n’a pas eu besoin d’apporter. »', '“The best gallon of water is the one you didn’t need to apply.”'),
                    'body' => [
                        $T('Placez deux sondes par parcelle, à deux profondeurs : l’une dans les racines, l’autre juste en dessous.', 'Place two probes per field at two depths: one in the root zone, one just below.'),
                        $T('Déclenchez l’irrigation quand la sonde haute atteint le seuil, arrêtez avant que la sonde basse ne bouge.', 'Start irrigating when the upper probe hits the threshold, stop before the lower probe moves.'),
                        $T('Sur nos essais, cette règle simple économise 25 à 40 % d’eau.', 'In our trials, this simple rule saves 25 to 40% of water.'),
                    ]],
                ['key' => 'semis', 'slug' => $u('reussir-son-semis-de-mais', 'getting-corn-planting-right'), 'category' => 'semis', 'tags' => [$T('Maïs', 'Corn')],
                    'title' => $T('Réussir son semis de maïs : densité, profondeur, date', 'Getting corn planting right: rate, depth, timing'),
                    'excerpt' => $T('Une levée régulière vaut plusieurs quintaux à la récolte. Les trois réglages à soigner.', 'An even stand is worth bushels at harvest. The three settings to get right.'),
                    'photo' => ['ferme-agro-article-semis', 'tractor', $T('Tracteur et semoir au travail dans un champ préparé', 'Tractor and planter at work in a prepared field')],
                    'heading' => $T('La régularité avant tout', 'Uniformity first'),
                    'body' => [
                        $T('Semez dans un sol réchauffé : une levée lente expose les graines aux maladies et aux ravageurs.', 'Plant into warm soil: slow emergence exposes seeds to disease and pests.'),
                        $T('Visez une profondeur de 4 à 5 cm, constante sur toute la parcelle.', 'Aim for a depth of 1.5 to 2 inches, consistent across the field.'),
                        $T('Adaptez la densité au potentiel de la parcelle et à la réserve en eau, pas à l’habitude.', 'Match seeding rate to the field’s potential and water reserves, not to habit.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Solutions', 'Solutions'), 'url' => $solutions],
                    ['label' => $T('Filières', 'Value chains'), 'url' => $crops],
                    ['label' => $T('Conseil agronomique', 'Agronomy'), 'url' => $agronomy],
                    ['label' => $T('Essais', 'Trials'), 'url' => $trials],
                    ['label' => $T('Distributeurs', 'Dealers'), 'url' => $network],
                    ['label' => $T('Ressources', 'Resources'), 'url' => $resources],
                ],
                'cta_label' => $T('Demander une visite', 'Request a visit'),
                'cta_url' => $agronomy,
                'announcement' => [$T('Campagne', 'Season'), $T('Les résultats d’essais de la dernière campagne sont en ligne.', 'Results from last season’s field trials are now online.'), $T('Voir les résultats', 'See the results'), $trials],
                'footer_text' => $T('Semences, nutrition des plantes, irrigation et conseil agronomique pour les agriculteurs, les coopératives et les filières. Chiffres et résultats présentés à titre d’exemple.', 'Seeds, crop nutrition, irrigation and agronomy services for growers, cooperatives and value chains. Figures and results shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Essais et résultats', 'Field trials'), 'url' => $trials],
                    ['label' => $T('Devenir distributeur', 'Become a dealer'), 'url' => $network],
                    ['label' => $T('Ressources', 'Resources'), 'url' => $resources],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
