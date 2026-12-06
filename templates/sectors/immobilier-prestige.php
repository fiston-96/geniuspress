<?php

/*
 * Pack « Immobilier de prestige » (secteur Immobilier) : 8 pages, en français et en anglais.
 * Agence haut de gamme internationale, ton éditorial et discret : accueil en carrousel plein
 * écran sur photo sombre (en-tête transparent possible), manifeste, propriétés en bandes
 * alternées, collections en accordéon d'images, villa commentée par points d'intérêt, lieux
 * en texte défilant ; catalogue filtrable, fiche d'une villa, collections, vente confidentielle,
 * agence, journal. Biens, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Immobilier', 'en' => 'Real estate'],
        'icon' => 'house',
        'keywords' => ['immobilier de prestige', 'immobilier de luxe', 'propriétés d’exception', 'villa', 'chalet', 'hôtel particulier', 'vente confidentielle', 'luxury real estate', 'luxury homes', 'prestige properties', 'off-market', 'estate agency', 'villas'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $properties = $u('/proprietes', '/properties');
        $property = $u('/villa-face-a-la-mer', '/seafront-villa');
        $collections = $u('/collections', '/collections');
        $sell = $u('/vendre-en-toute-discretion', '/sell-discreetly');
        $agency = $u('/agence', '/the-agency');
        $journal = $u('/journal', '/journal');
        $contact = '/contact';

        $sq = fn (int $m2) => $T(number_format($m2, 0, ',', ' ').' m²', number_format((int) round($m2 * 10.764)).' sq ft');
        $onRequest = $T('Prix sur demande', 'Price on request');
        // Modèle « Riviera » : même pack, mais une page d'accueil construite autrement que « Signature ».
        $riviera = ($o['layout'] ?? null) === 'riviera';

        // [slot, icône, titre, étiquette, prix, caractéristiques, lien, lieu]
        $villa = ['immobilier-prestige-villa-mer', 'waves', $T('Villa contemporaine face à la mer', 'Contemporary seafront villa'), $T('Exclusivité', 'Exclusive'), $onRequest,
            [['bed', $T('6 suites', '6 suites')], ['layout-grid', $sq(480)], ['waves', $T('Accès à la mer', 'Sea access')]], $property, $T('Riviera, [Pays]', 'Riviera, [Country]')];
        $chalet = ['immobilier-prestige-chalet', 'mountain', $T('Chalet d’altitude skis aux pieds', 'Ski-in, ski-out alpine chalet'), $T('Nouveau', 'New'), $T('7 800 000 €', '$8,400,000'),
            [['bed', $T('5 suites', '5 suites')], ['layout-grid', $sq(420)], ['flame', $T('Spa et hammam', 'Spa and steam room')]], $property, $T('Alpes, [Pays]', 'Alps, [Country]')];
        $mansion = ['immobilier-prestige-hotel-particulier', 'landmark', $T('Hôtel particulier et son jardin', 'Private mansion with a walled garden'), $T('Hors marché', 'Off-market'), $onRequest,
            [['bed', $T('7 chambres', '7 bedrooms')], ['layout-grid', $sq(650)], ['tree-pine', $T('Jardin de 800 m²', '8,600 sq ft garden')]], $property, $T('Centre historique, [Ville]', 'Historic center, [City]')];
        $penthouse = ['immobilier-prestige-penthouse', 'building-2', $T('Penthouse et terrasse panoramique', 'Penthouse with a panoramic terrace'), $T('Vue dégagée', 'Open view'), $T('5 200 000 €', '$5,600,000'),
            [['bed', $T('4 chambres', '4 bedrooms')], ['layout-grid', $sq(310)], ['sun', $T('Terrasse de 200 m²', '2,150 sq ft terrace')]], $property, $T('Quartier des ambassades, [Ville]', 'Embassy district, [City]')];
        $estate = ['immobilier-prestige-domaine-vignoble', 'sprout', $T('Domaine viticole et sa bastide', 'Wine estate with a stone manor house'), $T('Rare', 'Rare'), $onRequest,
            [['bed', $T('9 chambres', '9 bedrooms')], ['layout-grid', $T('32 hectares', '79 acres')], ['leaf', $T('18 ha de vignes', '44 acres of vines')]], $property, $T('Campagne viticole, [Pays]', 'Wine country, [Country]')];
        $lakehouse = ['immobilier-prestige-maison-architecte', 'gem', $T('Maison d’architecte au bord du lac', 'Architect-designed lakeside house'), $T('Signature', 'Signature'), $T('3 950 000 €', '$4,250,000'),
            [['bed', $T('4 chambres', '4 bedrooms')], ['layout-grid', $sq(360)], ['waves', $T('Ponton privé', 'Private dock')]], $property, $T('Rive du lac, [Ville]', 'Lakeshore, [City]')];
        $hillside = ['immobilier-prestige-villa-colline', 'sun', $T('Villa sur les hauteurs, vue mer', 'Hilltop villa with sea views'), $T('Vue mer', 'Sea view'), $T('4 650 000 €', '$4,990,000'),
            [['bed', $T('5 chambres', '5 bedrooms')], ['layout-grid', $sq(390)], ['droplet', $T('Piscine chauffée', 'Heated pool')]], $property, $T('À 10 minutes de la villa', '10 minutes from the villa')];
        $beach = ['immobilier-prestige-maison-plage', 'waves', $T('Maison de plage les pieds dans le sable', 'Beach house right on the sand'), $T('Hors marché', 'Off-market'), $onRequest,
            [['bed', $T('4 chambres', '4 bedrooms')], ['layout-grid', $sq(280)], ['sun', $T('Plage privée', 'Private beach')]], $property, $T('Même baie, côté plage', 'Same bay, beach side')];
        $olive = ['immobilier-prestige-propriete-oliveraie', 'leaf', $T('Propriété au milieu des oliviers', 'Estate among the olive groves'), $T('Nouveau', 'New'), $T('3 200 000 €', '$3,450,000'),
            [['bed', $T('6 chambres', '6 bedrooms')], ['layout-grid', $T('4 hectares', '10 acres')], ['droplet', $T('Piscine et pool house', 'Pool and pool house')]], $property, $T('Arrière-pays, à 15 minutes', 'Hinterland, 15 minutes away')];

        $reviews = ['eyebrow' => $T('Ils nous ont fait confiance', 'In their words'), 'title' => $T('La discrétion, avant tout', 'Discretion above all'), 'score' => $T('4,9 / 5 · 210 clients accompagnés', '4.9 / 5 · 210 clients advised'), 'bg' => 'dark', 'items' => [
            [$T('Notre propriété a été présentée à quatre acheteurs triés sur le volet, sans une seule annonce publique. Vente signée en sept semaines.', 'Our estate was shown to four hand-picked buyers without a single public listing. Sale signed in seven weeks.'), '[Prénom Nom]', $T('Vendeurs, domaine viticole', 'Sellers, wine estate')],
            [$T('Visites organisées en une journée, entre deux vols, avec un dossier complet déjà traduit. Un service d’une rare précision.', 'Viewings arranged in a single day between two flights, with a complete file already translated. Remarkably precise service.'), '[Prénom Nom]', $T('Acquéreur, penthouse', 'Buyer, penthouse')],
            [$T('Notre conseillère connaissait chaque chalet de la vallée, y compris ceux qui ne sont jamais affichés.', 'Our advisor knew every chalet in the valley, including the ones that never appear online.'), '[Prénom Nom]', $T('Acquéreurs, chalet', 'Buyers, chalet')],
            [$T('Estimation argumentée, photographe d’architecture, film du domaine : notre maison n’avait jamais été aussi bien montrée.', 'A well-argued valuation, an architectural photographer, a film of the grounds: our home had never been shown so well.'), '[Prénom Nom]', $T('Vendeuse, maison d’architecte', 'Seller, architect-designed house')],
        ]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Agence d’immobilier de prestige : villas en bord de mer, chalets, hôtels particuliers et domaines, vendus avec discrétion auprès d’acheteurs du monde entier.', 'Luxury real estate agency: seafront villas, chalets, private mansions and estates, sold with discretion to buyers from around the world.'),
            'sections' => $riviera ? [
                L::splitScreen($theme, ['tone' => 'light', 'eyebrow' => $T('Riviera · Alpes · Grandes villes', 'Riviera · Alps · Great cities'),
                    'title' => $T('Des maisons rares, montrées à peu de personnes', 'Rare homes, shown to very few people'),
                    'text' => $T('Villas sur la crique, chalets, domaines et hôtels particuliers : une sélection courte, des visites privées et une vente menée en toute discrétion.', 'Villas above the cove, chalets, estates and private mansions: a short selection, private viewings and a sale handled with complete discretion.'),
                    'photo' => ['immobilier-prestige-accueil-riviera', 'waves', $T('Terrasse d’une villa méditerranéenne surplombant la mer en plein soleil', 'Terrace of a Mediterranean villa overlooking the sea in full sun')],
                    'buttons' => [[$T('Voir les propriétés', 'View the properties'), $properties], [$T('Vendre en toute discrétion', 'Sell discreetly'), $sell, 'outline']]]),
                L::facts($theme, ['items' => [
                    ['gem', $T('25 ans', '25 years'), $T('d’exigence et de discrétion', 'of high standards and discretion')],
                    ['shield-check', '60 %', $T('des ventes conclues hors marché', 'of sales closed off-market')],
                    ['globe', $T('14 pays', '14 countries'), $T('d’où viennent nos acquéreurs', 'our buyers come from')],
                    ['clock', $T('9 semaines', '9 weeks'), $T('de délai moyen de vente', 'average time to sale')],
                ]]),
                L::listings($theme, ['eyebrow' => $T('Nouveautés', 'Just in'), 'title' => $T('Arrivées cette saison', 'New this season'), 'more' => $T('Découvrir', 'Discover'),
                    'items' => [$hillside, $beach, $olive], 'buttons' => [[$T('Toutes les propriétés', 'All properties'), $properties, 'outline']]]),
                L::bento($theme, ['bg' => 'light', 'eyebrow' => $T('Collections', 'Collections'), 'title' => $T('Où aimeriez-vous vous réveiller ?', 'Where would you like to wake up?'), 'rows' => [
                    [['photo', 62, ['immobilier-prestige-collection-mer', 'waves', $T('Villa blanche au-dessus d’une crique turquoise', 'White villa above a turquoise cove')], $T('Bord de mer', 'Seafront'), $T('Villas sur la crique, maisons de plage, accès privés.', 'Villas above the cove, beach houses, private access.')],
                        ['stat', 38, '120', $T('propriétés présentées cette année, dont la moitié jamais publiées', 'properties presented this year, half of them never published'), 'dark']],
                    [['color', 34, 'mountain', $T('Montagne', 'Mountain'), $T('Chalets skis aux pieds et refuges d’architecte, de la vallée aux sommets.', 'Ski-in chalets and architect-designed retreats, from the valley to the peaks.'), 'accent'],
                        ['photo', 66, ['immobilier-prestige-collection-villes', 'landmark', $T('Grand salon d’appartement ancien avec moulures et hautes fenêtres', 'Grand living room in a period apartment with moldings and tall windows')], $T('Grandes villes', 'Great cities'), $T('Hôtels particuliers, penthouses, appartements de réception.', 'Private mansions, penthouses, grand apartments.')]],
                    [['photo', 50, ['immobilier-prestige-collection-campagne', 'sprout', $T('Domaine en pierre au milieu des vignes et des cyprès', 'Stone estate among vineyards and cypress trees')], $T('Campagne et vignobles', 'Countryside and vineyards'), $T('Domaines, bastides, haras et vignobles.', 'Estates, manor houses, stud farms and vineyards.')],
                        ['photo', 50, ['immobilier-prestige-collection-lacs', 'gem', $T('Maison avec ponton en bois sur un lac de montagne au matin', 'House with a wooden dock on a mountain lake in the morning')], $T('Lacs', 'Lakes'), $T('Maisons d’architecte, pontons privés et rives préservées.', 'Architect-designed houses, private docks and unspoiled shores.')]],
                ]]),
                L::overlap($theme, ['eyebrow' => $T('Notre manifeste', 'Our manifesto'), 'title' => $T('Une maison ne se vend pas, elle se transmet', 'A home is not sold, it is handed on'),
                    'photo' => ['immobilier-prestige-villa-piscine', 'droplet', $T('Vue aérienne d’une villa moderne avec piscine à débordement face à la mer', 'Aerial view of a modern villa with an infinity pool facing the sea')],
                    'html' => $T('Nous choisissons peu de propriétés, nous les montrons à peu de personnes et nous prenons le temps qu’il faut. Chaque vendeur a un seul interlocuteur, du premier rendez-vous à la signature.', 'We take on few properties, show them to few people and take all the time it requires. Every seller has a single point of contact, from the first meeting to the signing.'),
                    'bullets' => [$T('Estimation argumentée sous dix jours', 'A well-argued valuation within ten days'), $T('Photographe d’architecture et film du domaine', 'Architectural photographer and a film of the grounds'), $T('Dossier traduit pour nos acquéreurs étrangers', 'File translated for our international buyers')],
                    'buttons' => [[$T('Découvrir l’agence', 'About the agency'), $agency, 'outline']]]),
                L::numbered($theme, ['bg' => 'dark', 'eyebrow' => $T('Acheter avec nous', 'Buying with us'), 'title' => $T('Une recherche en quatre temps', 'A search in four steps'), 'items' => [
                    [$T('Un entretien', 'A conversation'), $T('Votre façon de vivre, vos lieux, votre calendrier : nous écoutons avant de proposer quoi que ce soit.', 'How you live, where, and when: we listen before suggesting anything at all.')],
                    [$T('Une sélection courte', 'A short list'), $T('Trois à cinq propriétés, dont certaines jamais publiées, avec un dossier complet pour chacune.', 'Three to five properties, some never published, each with a complete file.')],
                    [$T('Des visites groupées', 'Viewings in one trip'), $T('Toutes les visites organisées en une ou deux journées, transferts compris.', 'All viewings arranged over one or two days, transfers included.')],
                    [$T('Jusqu’aux clés', 'Through to the keys'), $T('Négociation, notaire, artisans et installation : nous restons à vos côtés après la signature.', 'Negotiation, notary, craftspeople and moving in: we stay by your side after the signing.')],
                ]]),
                L::reviews($theme, array_merge($reviews, ['bg' => 'light'])),
                C::newsletter($theme, ['tone' => 'dark', 'eyebrow' => $T('Hors marché', 'Off-market'), 'title' => $T('Recevoir les propriétés confidentielles', 'Receive our confidential listings'),
                    'text' => $T('Une lettre par mois, réservée à nos acquéreurs : les biens présentés avant toute publication.', 'One letter a month, for our buyers only: homes presented before they are ever published.'),
                    'button' => $T('Recevoir la lettre', 'Get the letter'), 'name' => false]),
            ] : [
                L::slider($theme, ['slides' => [
                    [$villa[0], 'waves', $T('Villa contemporaine éclairée au crépuscule, piscine face à la mer', 'Contemporary villa lit up at dusk, pool facing the sea'), $T('Bord de mer', 'Seafront'), $T('L’horizon pour seul voisin', 'The horizon as your only neighbor'), $T('Une villa de 480 m² sur la crique, six suites et un accès privé à la mer.', 'A 5,170 sq ft villa above the cove, six suites and private access to the sea.'), $T('Découvrir la villa', 'Discover the villa'), $property],
                    [$chalet[0], 'mountain', $T('Chalet en bois et pierre sous la neige, fenêtres éclairées à la tombée de la nuit', 'Timber and stone chalet in the snow, windows glowing at nightfall'), $T('Montagne', 'Mountain'), $T('Skis aux pieds, feu de cheminée', 'Ski in, fire on'), $T('Un chalet d’altitude avec spa, cinq suites et vue sur les sommets.', 'A high-altitude chalet with a spa, five suites and views of the peaks.'), $T('Voir les chalets', 'View chalets'), $collections],
                    [$mansion[0], 'landmark', $T('Façade en pierre d’un hôtel particulier éclairée le soir, porte cochère', 'Stone facade of a private mansion lit up in the evening, carriage gate'), $T('Grandes villes', 'Great cities'), $T('Le calme d’un jardin, au cœur de la ville', 'A quiet garden in the heart of the city'), $T('Un hôtel particulier de 650 m², présenté hors marché.', 'A 7,000 sq ft private mansion, offered off-market.'), $T('Toutes les propriétés', 'All properties'), $properties],
                ]]),
                L::statement($theme, [
                    'eyebrow' => $T('Notre manifeste', 'Our manifesto'),
                    'text' => $T('Une propriété d’exception ne se vend pas, elle se transmet. Nous choisissons peu de maisons, nous les montrons à peu de personnes, et nous prenons le temps qu’il faut.', 'An exceptional home is not sold, it is handed on. We take on few properties, show them to few people, and take all the time it requires.'),
                    'source' => $T('[Prénom Nom], fondatrice de l’agence', '[First Last], founder of the agency'),
                    'buttons' => [[$T('Découvrir l’agence', 'About the agency'), $agency, 'outline']],
                ]),
                L::strips($theme, ['eyebrow' => $T('Sélection', 'Selection'), 'title' => $T('Trois propriétés d’exception', 'Three exceptional properties'), 'tones' => ['light', 'dark'], 'items' => [
                    [$penthouse[0], 'building-2', $T('Terrasse de penthouse au coucher du soleil avec vue sur les toits de la ville', 'Penthouse terrace at sunset overlooking the city rooftops'), $T('Grandes villes · 5 200 000 €', 'Great cities · $5,600,000'), $penthouse[2], $T('Au dernier étage d’un immeuble de 1930 entièrement restauré, 310 m² de réception et une terrasse de 200 m² qui embrasse toute la ville.', 'On the top floor of a fully restored 1930s building, 3,300 sq ft of living space and a 2,150 sq ft terrace that takes in the whole city.'), $T('Voir le penthouse', 'View the penthouse'), $property],
                    [$estate[0], 'sprout', $T('Bastide en pierre entourée de rangs de vigne dorés en fin de journée', 'Stone manor house surrounded by golden rows of vines at the end of the day'), $T('Campagne et vignobles · Prix sur demande', 'Countryside and vineyards · Price on request'), $estate[2], $T('Trente-deux hectares d’un seul tenant, dont dix-huit de vignes en appellation, un chai voûté et une bastide de neuf chambres.', 'Seventy-nine contiguous acres, forty-four of them under vine, a vaulted winery and a nine-bedroom manor house.'), $T('Demander le dossier', 'Request the file'), $contact],
                    [$lakehouse[0], 'gem', $T('Maison contemporaine en verre et bois au bord d’un lac calme', 'Contemporary glass and timber house on the shore of a calm lake'), $T('Signature · 3 950 000 €', 'Signature · $4,250,000'), $lakehouse[2], $T('Signée par un architecte reconnu, la maison s’ouvre sur le lac par vingt mètres de baies vitrées et un ponton privé.', 'Designed by a renowned architect, the house opens onto the lake through sixty-five feet of glazing and a private dock.'), $T('Voir la maison', 'View the house'), $property],
                ]]),
                L::accordion($theme, ['tag' => 'h2', 'eyebrow' => $T('Collections', 'Collections'), 'title' => $T('Quatre façons de vivre l’exception', 'Four ways to live exceptionally'),
                    'text' => $T('Chaque collection est confiée à un conseiller qui connaît ses villages, ses notaires et ses artisans.', 'Each collection is entrusted to an advisor who knows its villages, its notaries and its craftspeople.'),
                    'buttons' => [[$T('Explorer les collections', 'Explore the collections'), $collections]], 'items' => [
                        ['immobilier-prestige-collection-mer', 'waves', $T('Villa blanche au-dessus d’une crique turquoise', 'White villa above a turquoise cove'), $T('Bord de mer', 'Seafront'), $T('Villas sur la crique, maisons de plage, accès privés.', 'Villas above the cove, beach houses, private access.'), $collections],
                        ['immobilier-prestige-collection-montagne', 'mountain', $T('Chalet isolé face à des sommets enneigés', 'Secluded chalet facing snowy peaks'), $T('Montagne', 'Mountain'), $T('Chalets skis aux pieds et refuges d’architecte.', 'Ski-in chalets and architect-designed retreats.'), $collections],
                        ['immobilier-prestige-collection-campagne', 'sprout', $T('Domaine en pierre au milieu des vignes et des cyprès', 'Stone estate among vineyards and cypress trees'), $T('Campagne et vignobles', 'Countryside and vineyards'), $T('Domaines, bastides, haras et vignobles.', 'Estates, manor houses, stud farms and vineyards.'), $collections],
                        ['immobilier-prestige-collection-villes', 'landmark', $T('Grand salon d’appartement ancien avec moulures et hautes fenêtres', 'Grand living room in a period apartment with moldings and tall windows'), $T('Grandes villes', 'Great cities'), $T('Hôtels particuliers, penthouses, appartements de réception.', 'Private mansions, penthouses, grand apartments.'), $collections],
                    ]]),
                L::hotspots($theme, ['bg' => 'dark', 'eyebrow' => $T('Visite commentée', 'Guided tour'), 'title' => $T('La villa, en quatre points', 'The villa, in four details'),
                    'intro' => $T('Survolez les repères pour découvrir ce qui fait la singularité de la villa.', 'Hover over the markers to discover what makes the villa unique.'),
                    'photo' => ['immobilier-prestige-villa-piscine', 'droplet', $T('Vue aérienne d’une villa moderne avec piscine à débordement face à la mer', 'Aerial view of a modern villa with an infinity pool facing the sea')],
                    'spots' => [
                        [30, 68, $T('Piscine à débordement', 'Infinity pool'), $T('Dix-huit mètres en pierre de lave, chauffée toute l’année, qui se fond dans l’horizon.', 'Sixty feet of lava stone, heated year-round, melting into the horizon.')],
                        [58, 52, $T('Terrasse', 'Terrace'), $T('Deux cents mètres carrés à l’ombre des pins, cuisine d’été et salon extérieur.', 'Over 2,000 sq ft in the shade of pine trees, with a summer kitchen and outdoor lounge.')],
                        [80, 22, $T('Vue', 'View'), $T('La mer sur 180 degrés, sans aucun vis-à-vis, depuis chaque suite.', 'A 180-degree sea view with no overlooking neighbors, from every suite.')],
                        [44, 34, $T('Cave', 'Wine cellar'), $T('Cave voûtée climatisée de 1 200 bouteilles et salle de dégustation.', 'Climate-controlled vaulted cellar for 1,200 bottles, with a tasting room.')],
                    ],
                    'buttons' => [[$T('Voir la fiche complète', 'View the full listing'), $property]]]),
                C::marquee($theme, ['tone' => 'dark', 'outline' => true, 'items' => [
                    $T('Riviera', 'Riviera'), $T('Alpes', 'Alps'), $T('Toscane', 'Tuscany'), $T('Algarve', 'Algarve'), $T('Lisbonne', 'Lisbon'), $T('Genève', 'Geneva'), $T('Dubaï', 'Dubai'), $T('Miami', 'Miami'),
                ]]),
                L::reviews($theme, $reviews),
                B::cta($theme, ['title' => $T('Vous envisagez de vendre ?', 'Thinking of selling?'), 'text' => $T('Un entretien privé, une estimation argumentée et une présentation à nos acquéreurs, sans aucune publicité si vous le souhaitez.', 'A private meeting, a well-argued valuation and an introduction to our buyers, with no advertising at all if you prefer.'),
                    'buttons' => [[$T('Vendre en toute discrétion', 'Sell discreetly'), $sell, 'accent'], [$T('Nous contacter', 'Contact us'), $contact, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'properties', 'slug' => $u('proprietes', 'properties'), 'title' => $T('Propriétés', 'Properties'),
            'description' => $T('Villas, chalets, hôtels particuliers, penthouses et domaines viticoles : une sélection de propriétés d’exception, dont certaines présentées hors marché.', 'Villas, chalets, private mansions, penthouses and wine estates: a selection of exceptional properties, some of them offered off-market.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Propriétés', 'Properties'), 'title' => $T('Une sélection, jamais un catalogue', 'A selection, never a catalog'), 'intro' => $T('Chaque maison a été visitée, photographiée et documentée par nos soins. Certains prix ne sont communiqués qu’en privé.', 'Every home has been visited, photographed and documented by our team. Some prices are shared privately only.')]),
                L::listings($theme, ['eyebrow' => $T('En ce moment', 'Currently offered'), 'title' => $T('Six propriétés d’exception', 'Six exceptional properties'), 'more' => $T('Découvrir', 'Discover'),
                    'items' => [$villa, $chalet, $mansion, $penthouse, $estate, $lakehouse]]),
                C::gallery($theme, ['eyebrow' => $T('Portfolio', 'Portfolio'), 'title' => $T('Parcourir par collection', 'Browse by collection'), 'all' => $T('Toutes', 'All'), 'captions' => true, 'cols' => 3, 'bg' => 'light', 'photos' => [
                    [$villa[0], 'waves', $villa[2], $T('Bord de mer', 'Seafront')],
                    [$chalet[0], 'mountain', $chalet[2], $T('Montagne', 'Mountain')],
                    [$mansion[0], 'landmark', $mansion[2], $T('Grandes villes', 'Great cities')],
                    [$estate[0], 'sprout', $estate[2], $T('Campagne et vignobles', 'Countryside and vineyards')],
                    [$penthouse[0], 'building-2', $penthouse[2], $T('Grandes villes', 'Great cities')],
                    [$lakehouse[0], 'gem', $lakehouse[2], $T('Montagne', 'Mountain')],
                    [$beach[0], 'waves', $beach[2], $T('Bord de mer', 'Seafront')],
                    [$olive[0], 'leaf', $olive[2], $T('Campagne et vignobles', 'Countryside and vineyards')],
                    [$hillside[0], 'sun', $hillside[2], $T('Bord de mer', 'Seafront')],
                ]]),
                B::cta($theme, ['tone' => 'dark', 'title' => $T('Ce que vous cherchez n’est pas ici ?', 'Not seeing what you are looking for?'), 'text' => $T('Une partie de nos propriétés n’est jamais publiée. Confiez-nous votre recherche, nous vous les présentons en privé.', 'Part of our portfolio is never published. Tell us what you are looking for and we will present it to you privately.'),
                    'buttons' => [[$T('Confier ma recherche', 'Share my search'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'property', 'slug' => $u('villa-face-a-la-mer', 'seafront-villa'), 'title' => $villa[2],
            'description' => $T('Exemple de fiche : villa contemporaine de 480 m² face à la mer, six suites, piscine à débordement, cave et accès privé à la crique. Prix sur demande.', 'Sample listing: 5,170 sq ft contemporary seafront villa, six suites, infinity pool, wine cellar and private access to the cove. Price on request.'),
            'sections' => [
                L::detail($theme, [
                    'photos' => [
                        [$villa[0], 'waves', $T('Villa contemporaine éclairée au crépuscule, piscine face à la mer', 'Contemporary villa lit up at dusk, pool facing the sea')],
                        ['immobilier-prestige-fiche-salon', 'sofa', $T('Grand salon minimaliste ouvert sur la mer par des baies vitrées', 'Large minimalist living room opening onto the sea through glass walls')],
                        ['immobilier-prestige-fiche-suite', 'bed', $T('Suite parentale avec lit face à la mer et parquet clair', 'Main suite with a bed facing the sea and pale wooden floor')],
                        ['immobilier-prestige-fiche-piscine', 'droplet', $T('Piscine à débordement au bord de la terrasse au soleil couchant', 'Infinity pool at the edge of the terrace at sunset')],
                        ['immobilier-prestige-fiche-terrasse', 'sun', $T('Terrasse ombragée par des pins avec salon extérieur', 'Terrace shaded by pine trees with an outdoor lounge')],
                    ],
                    'eyebrow' => $T('Exclusivité · Réf. [N° de mandat]', 'Exclusive · Ref. [Listing no.]'),
                    'title' => $villa[2], 'place' => $villa[7], 'price' => $onRequest,
                    'facts' => [['bed', $T('6 suites', '6 suites')], ['layout-grid', $sq(480)], ['tree-pine', $T('Parc de 6 000 m²', '1.5-acre grounds')], ['droplet', $T('Piscine à débordement', 'Infinity pool')], ['waves', $T('Accès à la crique', 'Cove access')], ['car', $T('Garage 4 voitures', '4-car garage')]],
                    'html' => '<p>'.e($T('Posée sur un promontoire rocheux, la villa a été pensée pour disparaître dans le paysage : toitures végétalisées, pierre locale et grandes baies coulissantes. Chaque pièce de vie regarde la mer, et un escalier taillé dans la roche descend jusqu’à la crique.', 'Set on a rocky headland, the villa was designed to disappear into the landscape: green roofs, local stone and wide sliding glass walls. Every living space looks out to sea, and a stairway carved into the rock leads down to the cove.')).'</p>',
                    'features_title' => $T('Prestations', 'Amenities'),
                    'features' => [$T('Six suites avec dressing et salle de bains', 'Six suites with walk-in closets and bathrooms'), $T('Cuisine de chef et office', 'Chef’s kitchen and pantry'), $T('Cave voûtée de 1 200 bouteilles', 'Vaulted cellar for 1,200 bottles'), $T('Salle de sport et hammam', 'Gym and steam room'), $T('Maison de gardien indépendante', 'Separate caretaker’s cottage'), $T('Domotique et sécurité 24 h/24', 'Home automation and 24/7 security')],
                    'tabs' => [
                        [$T('Surfaces', 'Floor areas'), L::tableHtml([[$T('Niveau', 'Level'), $T('Pièces', 'Rooms'), $T('Surface', 'Area')], [$T('Rez-de-jardin', 'Garden level'), $T('Réception, cuisine, salle à manger', 'Reception, kitchen, dining room'), $sq(190)], [$T('Étage', 'Upper floor'), $T('Quatre suites', 'Four suites'), $sq(170)], [$T('Niveau inférieur', 'Lower level'), $T('Cave, spa, salle de sport', 'Cellar, spa, gym'), $sq(80)], [$T('Maison de gardien', 'Caretaker’s cottage'), $T('Deux suites', 'Two suites'), $sq(40)]])],
                        [$T('Conditions', 'Terms'), L::listHtml($T('Informations communiquées après signature d’un engagement de confidentialité.', 'Details shared after signing a confidentiality agreement.'), [[$T('Prix', 'Price'), $T('sur demande, honoraires à la charge du vendeur', 'on request, fees paid by the seller')], [$T('Visites', 'Viewings'), $T('privées, sur rendez-vous et justificatif de capacité financière', 'private, by appointment with proof of funds')], [$T('Disponibilité', 'Availability'), $T('libre à la signature', 'vacant on completion')]])],
                        [$T('Alentours', 'Surroundings'), L::listHtml(null, [[$T('Village', 'Village'), $T('port et restaurants à 5 minutes', 'harbor and restaurants 5 minutes away')], [$T('Aéroport', 'Airport'), $T('aéroport international à 35 minutes', 'international airport 35 minutes away')], [$T('Golf', 'Golf'), $T('parcours de 18 trous à 15 minutes', '18-hole course 15 minutes away')]])],
                    ],
                    'contact' => [
                        'title' => $T('Organiser une visite privée', 'Arrange a private viewing'), 'text' => $T('Votre conseillère vous rappelle sous 24 heures, en français ou en anglais.', 'Your advisor calls you back within 24 hours.'),
                        'person' => ['[Prénom Nom]', $T('Conseillère, collection Bord de mer', 'Advisor, Seafront collection'), 'immobilier-prestige-equipe-1'],
                        'form_name' => $T('Visite privée', 'Private viewing'),
                        'fields' => [['text', $T('Nom', 'Name'), 'nom', true], ['tel', $T('Téléphone', 'Phone'), 'telephone', true], ['email', 'E-mail', 'email', true], ['select', $T('Je souhaite', 'I would like'), 'souhait', false, '100', [$T('Une visite sur place', 'An in-person viewing'), $T('Une visite en vidéo', 'A video tour'), $T('Le dossier complet', 'The full file')]]],
                        'button' => $T('Envoyer ma demande', 'Send my request'),
                        'buttons' => [['+00 0 00 00 00 00', 'tel:+000000000000', 'outline']],
                    ],
                ]),
                L::hotspots($theme, ['bg' => 'light', 'reverse' => true, 'eyebrow' => $T('Le domaine', 'The grounds'), 'title' => $T('Six mille mètres carrés au-dessus de la mer', 'One and a half acres above the sea'),
                    'intro' => $T('Le parc a été dessiné par un paysagiste : essences locales, arrosage économe et aucun vis-à-vis.', 'The grounds were designed by a landscape architect: native species, low-water irrigation and complete privacy.'),
                    'photo' => ['immobilier-prestige-fiche-domaine', 'map', $T('Vue aérienne d’une propriété avec jardin méditerranéen, piscine et chemin vers la mer', 'Aerial view of an estate with a Mediterranean garden, pool and path to the sea')],
                    'spots' => [
                        [36, 44, $T('Pool house', 'Pool house'), $T('Cuisine d’été, douche extérieure et salon couvert.', 'Summer kitchen, outdoor shower and covered lounge.')],
                        [18, 28, $T('Oliveraie', 'Olive grove'), $T('Quarante oliviers centenaires et un potager clos.', 'Forty century-old olive trees and a walled kitchen garden.')],
                        [74, 80, $T('Accès à la crique', 'Path to the cove'), $T('Escalier privé et petit ponton pour un bateau.', 'Private stairway and a small dock for a boat.')],
                        [62, 18, $T('Maison de gardien', 'Caretaker’s cottage'), $T('Deux suites indépendantes près de l’entrée.', 'Two independent suites near the entrance.')],
                    ]]),
                L::listings($theme, ['eyebrow' => $T('À proximité', 'Nearby'), 'title' => $T('Dans la même baie', 'In the same bay'), 'more' => $T('Découvrir', 'Discover'), 'items' => [$hillside, $beach, $olive]]),
            ]];

        $pages[] = ['key' => 'collections', 'slug' => $u('collections', 'collections'), 'title' => $T('Collections', 'Collections'),
            'description' => $T('Bord de mer, montagne, campagne et vignobles, grandes villes, lacs et îles : nos collections de propriétés d’exception, chacune confiée à un conseiller.', 'Seafront, mountain, countryside and vineyards, great cities, lakes and islands: our collections of exceptional properties, each led by a dedicated advisor.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Collections', 'Collections'), 'title' => $T('Des lieux avant des maisons', 'Places before houses'), 'intro' => $T('On choisit d’abord une lumière, un paysage, un rythme de vie. Nos collections commencent par là.', 'First you choose a light, a landscape, a pace of life. That is where our collections begin.')]),
                L::carousel($theme, ['eyebrow' => $T('Six collections', 'Six collections'), 'title' => $T('Où aimeriez-vous vous réveiller ?', 'Where would you like to wake up?'), 'per_view' => 3, 'items' => [
                    ['immobilier-prestige-collection-mer', 'waves', $T('Villa blanche au-dessus d’une crique turquoise', 'White villa above a turquoise cove'), $T('Bord de mer', 'Seafront'), $T('42 propriétés · à partir de 2,5 M€', '42 properties · from $2.7M'), $properties],
                    ['immobilier-prestige-collection-montagne', 'mountain', $T('Chalet isolé face à des sommets enneigés', 'Secluded chalet facing snowy peaks'), $T('Montagne', 'Mountain'), $T('28 propriétés · à partir de 1,9 M€', '28 properties · from $2M'), $properties],
                    ['immobilier-prestige-collection-campagne', 'sprout', $T('Domaine en pierre au milieu des vignes et des cyprès', 'Stone estate among vineyards and cypress trees'), $T('Campagne et vignobles', 'Countryside and vineyards'), $T('19 domaines · à partir de 1,6 M€', '19 estates · from $1.7M'), $properties],
                    ['immobilier-prestige-collection-villes', 'landmark', $T('Grand salon d’appartement ancien avec moulures et hautes fenêtres', 'Grand living room in a period apartment with moldings and tall windows'), $T('Grandes villes', 'Great cities'), $T('35 adresses · à partir de 2,2 M€', '35 addresses · from $2.4M'), $properties],
                    ['immobilier-prestige-collection-lacs', 'gem', $T('Maison avec ponton en bois sur un lac de montagne au matin', 'House with a wooden dock on a mountain lake in the morning'), $T('Lacs', 'Lakes'), $T('11 propriétés · à partir de 2,8 M€', '11 properties · from $3M'), $properties],
                    ['immobilier-prestige-collection-iles', 'sun', $T('Villa sur une île avec palmiers et eau cristalline', 'Island villa with palm trees and crystal-clear water'), $T('Îles', 'Islands'), $T('8 propriétés · prix sur demande', '8 properties · price on request'), $properties],
                ]]),
                L::strips($theme, ['eyebrow' => $T('Coups de cœur', 'Our favorites'), 'title' => $T('Une propriété par collection', 'One property per collection'), 'tones' => ['white', 'light'], 'items' => [
                    [$beach[0], 'waves', $T('Maison de plage en bois clair ouverte sur le sable et la mer', 'Pale timber beach house opening onto the sand and sea'), $T('Bord de mer', 'Seafront'), $beach[2], $T('Quatre chambres, une terrasse en teck et la plage pour jardin : une maison de vacances devenue maison de famille.', 'Four bedrooms, a teak deck and the beach as a garden: a holiday home that became a family home.'), $T('Découvrir', 'Discover'), $property],
                    [$olive[0], 'leaf', $T('Mas en pierre entouré d’oliviers avec piscine au premier plan', 'Stone farmhouse surrounded by olive trees with a pool in the foreground'), $T('Campagne et vignobles', 'Countryside and vineyards'), $olive[2], $T('Quatre hectares d’oliviers, un mas restauré par des artisans et une piscine bordée de lavande.', 'Ten acres of olive trees, a farmhouse restored by craftspeople and a pool lined with lavender.'), $T('Découvrir', 'Discover'), $property],
                    [$mansion[0], 'landmark', $T('Façade en pierre d’un hôtel particulier éclairée le soir, porte cochère', 'Stone facade of a private mansion lit up in the evening, carriage gate'), $T('Grandes villes', 'Great cities'), $mansion[2], $T('Sept chambres, des salons en enfilade et un jardin clos, rare à deux pas des grandes avenues.', 'Seven bedrooms, a suite of reception rooms and a walled garden, a rarity steps from the grand avenues.'), $T('Demander le dossier', 'Request the file'), $contact],
                ]]),
            ]];

        $pages[] = ['key' => 'sell', 'slug' => $u('vendre-en-toute-discretion', 'sell-discreetly'), 'title' => $T('Vendre en toute discrétion', 'Sell discreetly'),
            'description' => $T('Vendre une propriété d’exception sans publicité : estimation privée, acquéreurs qualifiés, visites encadrées et engagement de confidentialité à chaque étape.', 'Sell an exceptional property without advertising: private valuation, qualified buyers, supervised viewings and confidentiality agreements at every step.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Vendre', 'Sell'), 'title' => $T('Vendre, sans que personne ne le sache', 'Sell without anyone knowing'), 'intro' => $T('La moitié de nos ventes se conclut hors marché, auprès d’acquéreurs que nous connaissons personnellement.', 'Half of our sales close off-market, with buyers we know personally.')]),
                L::numbered($theme, ['eyebrow' => $T('Notre méthode', 'Our method'), 'title' => $T('Une vente confidentielle, en cinq temps', 'A confidential sale, in five steps'), 'items' => [
                    [$T('L’entretien privé', 'The private meeting'), $T('Chez vous ou à l’agence, nous parlons de la maison, de votre calendrier et du degré de discrétion souhaité.', 'At your home or at the agency, we discuss the property, your timing and the level of discretion you want.')],
                    [$T('L’estimation argumentée', 'The documented valuation'), $T('Ventes comparables, état du marché international, atouts rares : un avis de valeur écrit sous dix jours.', 'Comparable sales, the international market, rare features: a written opinion of value within ten days.')],
                    [$T('Le dossier confidentiel', 'The confidential file'), $T('Photographe d’architecture, plans, film, diagnostics : un dossier remis seulement sous engagement de confidentialité.', 'Architectural photographer, plans, film, surveys: a file shared only under a confidentiality agreement.')],
                    [$T('Les acquéreurs qualifiés', 'Qualified buyers'), $T('Nous présentons la propriété à quelques acheteurs dont la capacité financière a été vérifiée.', 'We present the property to a handful of buyers whose financial capacity has been verified.')],
                    [$T('La signature', 'Closing'), $T('Négociation, notaires, avocats, traductions : nous coordonnons tout jusqu’à la remise des clés.', 'Negotiation, notaries, lawyers, translations: we coordinate everything until the keys are handed over.')],
                ]]),
                C::form($theme, ['eyebrow' => $T('Premier contact', 'First contact'), 'title' => $T('Parlez-nous de votre propriété', 'Tell us about your property'), 'intro' => $T('Ces informations ne sont lues que par la direction de l’agence.', 'This information is read only by the agency’s directors.'),
                    'bullets' => [$T('Engagement de confidentialité signé', 'Signed confidentiality agreement'), $T('Aucune publication sans votre accord', 'Nothing published without your consent'), $T('Réponse personnelle sous 48 heures', 'Personal reply within 48 hours')],
                    'name' => $T('Vente confidentielle', 'Confidential sale'), 'button' => $T('Demander un entretien privé', 'Request a private meeting'), 'success' => $T('Merci. Un associé de l’agence vous contacte personnellement sous 48 heures.', 'Thank you. A partner of the agency will contact you personally within 48 hours.'),
                    'fields' => [
                        ['select', $T('Type de propriété', 'Property type'), 'type', true, '50', [$T('Villa', 'Villa'), $T('Chalet', 'Chalet'), $T('Appartement ou penthouse', 'Apartment or penthouse'), $T('Hôtel particulier', 'Private mansion'), $T('Domaine ou vignoble', 'Estate or vineyard')]],
                        ['text', $T('Localisation', 'Location'), 'localisation', true, '50', null, $T('Région ou ville', 'Region or city')],
                        ['number', $T('Surface habitable (m²)', 'Living area (sq ft)'), 'surface', false, '50'],
                        ['select', $T('Valeur estimée', 'Estimated value'), 'valeur', false, '50', [$T('1 à 3 M€', '$1M – $3M'), $T('3 à 6 M€', '$3M – $6M'), $T('6 à 12 M€', '$6M – $12M'), $T('Plus de 12 M€', 'Over $12M')]],
                        ['radio', $T('Diffusion souhaitée', 'Preferred exposure'), 'diffusion', true, '100', [$T('Hors marché uniquement', 'Off-market only'), $T('Diffusion discrète, sans adresse', 'Discreet listing, no address'), $T('Diffusion internationale', 'International listing')]],
                        ['select', $T('Calendrier', 'Timing'), 'calendrier', false, '50', [$T('Dans les 6 mois', 'Within 6 months'), $T('Dans l’année', 'Within the year'), $T('Pas encore décidé', 'Not decided yet')]],
                        ['select', $T('Être recontacté par', 'Preferred contact'), 'contact', false, '50', [$T('Téléphone', 'Phone'), 'E-mail', $T('Rendez-vous à l’agence', 'Meeting at the agency')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['textarea', $T('Quelques mots sur la propriété', 'A few words about the property'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de la vente de ma propriété.', 'I agree to be contacted about the sale of my property.'), 'consentement', true],
                    ]]),
                C::faq($theme, ['eyebrow' => $T('Questions de vendeurs', 'Seller questions'), 'title' => $T('Ce que l’on nous demande souvent', 'What sellers often ask'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Une vente hors marché est-elle plus longue ?', 'Does an off-market sale take longer?'), $T('Pas nécessairement : nos acquéreurs sont déjà qualifiés, ce qui réduit les visites inutiles. Comptez en moyenne trois à six mois.', 'Not necessarily: our buyers are already qualified, which cuts out pointless viewings. Allow three to six months on average.')],
                    [$T('Mon adresse sera-t-elle publiée ?', 'Will my address be published?'), $T('Jamais sans votre accord écrit. Même en diffusion discrète, seule la région est mentionnée.', 'Never without your written consent. Even with a discreet listing, only the region is mentioned.')],
                    [$T('Comment vérifiez-vous les acquéreurs ?', 'How do you vet buyers?'), $T('Justificatif de capacité financière ou lettre de leur banque, et engagement de confidentialité avant toute visite.', 'Proof of funds or a letter from their bank, and a confidentiality agreement before any viewing.')],
                    [$T('Quels sont vos honoraires ?', 'What are your fees?'), $T('Un pourcentage du prix de vente, fixé dès le mandat et dû uniquement à la signature. Il dépend de la propriété et du pays.', 'A percentage of the sale price, agreed in the mandate and payable only on completion. It depends on the property and the country.')],
                ]]),
            ]];

        $pages[] = ['key' => 'agency', 'slug' => $u('agence', 'the-agency'), 'title' => $T('L’agence', 'The agency'),
            'description' => $T('Une agence indépendante d’immobilier de prestige fondée il y a plus de trente ans : notre histoire, nos bureaux et les conseillers qui portent chaque collection.', 'An independent luxury real estate agency founded over thirty years ago: our story, our offices and the advisors behind each collection.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('L’agence', 'The agency'), 'title' => $T('Une maison indépendante', 'An independent house'), 'intro' => $T('Trente-cinq ans, cinq bureaux, une seule façon de travailler : peu de propriétés, beaucoup d’attention.', 'Thirty-five years, five offices, one way of working: few properties, a great deal of attention.')]),
                L::overlap($theme, [
                    'photo' => ['immobilier-prestige-agence-histoire', 'landmark', $T('Bureau élégant d’agence avec bibliothèque, fauteuils en cuir et grandes fenêtres', 'Elegant agency office with bookshelves, leather armchairs and tall windows')],
                    'eyebrow' => $T('Notre histoire', 'Our story'), 'title' => $T('Née d’une première villa, en 1990', 'Born from a first villa, in 1990'),
                    'html' => '<p>'.e($T('Tout a commencé par la vente d’une villa familiale, confiée par des amis qui refusaient toute publicité. Depuis, l’agence est restée indépendante et n’a jamais changé de principe : une maison à la fois, montrée aux bonnes personnes.', 'It all began with the sale of a family villa, entrusted to us by friends who refused any advertising. The agency has stayed independent ever since and has never changed its principle: one home at a time, shown to the right people.')).'</p>',
                    'bullets' => [$T('Agence indépendante, sans franchise', 'Independent agency, no franchise'), $T('Cinq bureaux, quatre langues', 'Five offices, four languages'), $T('Réseau de notaires, avocats et architectes', 'Network of notaries, lawyers and architects')],
                    'buttons' => [[$T('Nous rencontrer', 'Meet us'), $contact]],
                ]),
                M::timeline($theme, ['eyebrow' => $T('Repères', 'Milestones'), 'title' => $T('Trente-cinq ans en quelques dates', 'Thirty-five years in a few dates'), 'bg' => 'light', 'items' => [
                    ['1990', $T('La première villa', 'The first villa'), $T('Ouverture d’un bureau sur le port et vente d’une première villa, sans aucune annonce.', 'A first office opens on the harbor and a first villa is sold without any listing.')],
                    ['2001', $T('La montagne', 'The mountains'), $T('Ouverture d’un bureau dans les Alpes et création de la collection Montagne.', 'An office opens in the Alps and the Mountain collection is created.')],
                    ['2010', $T('Les grandes villes', 'Great cities'), $T('Premier hôtel particulier vendu en centre historique, ouverture d’un bureau en ville.', 'First private mansion sold in a historic center, a city office opens.')],
                    ['2018', $T('L’international', 'International'), $T('Partenariats avec des agences indépendantes sur trois continents.', 'Partnerships with independent agencies on three continents.')],
                    ['2024', $T('Vignobles', 'Vineyards'), $T('Création d’un pôle dédié aux domaines viticoles avec des œnologues partenaires.', 'A dedicated wine-estate team is formed with partner winemakers.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Conseillers', 'Advisors'), 'title' => $T('Un conseiller par collection', 'One advisor per collection'), 'shape' => 'circle', 'items' => [
                    ['[Prénom Nom]', $T('Bord de mer', 'Seafront'), 'immobilier-prestige-equipe-1'],
                    ['[Prénom Nom]', $T('Montagne et lacs', 'Mountains and lakes'), 'immobilier-prestige-equipe-2'],
                    ['[Prénom Nom]', $T('Campagne et vignobles', 'Countryside and vineyards'), 'immobilier-prestige-equipe-3'],
                    ['[Prénom Nom]', $T('Grandes villes', 'Great cities'), 'immobilier-prestige-equipe-4'],
                ]]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => $u('journal', 'journal'), 'title' => $T('Journal', 'Journal'),
            'description' => $T('Le journal de l’agence : marché de l’immobilier de prestige, art de vivre, architecture et conseils pour acheter ou vendre une propriété d’exception.', 'The agency journal: the luxury property market, art of living, architecture and advice on buying or selling an exceptional home.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Journal', 'Journal'), 'title' => $T('Regards sur les belles maisons', 'Notes on beautiful homes'), 'intro' => $T('Marché, architecture et art de vivre, par nos conseillers.', 'Market, architecture and art of living, from our advisors.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 6, 'more' => $T('Lire', 'Read')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Par rubrique', 'By section')]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’agence d’immobilier de prestige : visite privée, vente confidentielle ou recherche sur mesure. Bureaux, horaires et rendez-vous.', 'Contact the luxury real estate agency: private viewings, confidential sales or tailored searches. Offices, hours and appointments.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Parlons de votre projet', 'Let’s talk about your plans'), 'intro' => $T('Chaque demande est lue par un associé et reste strictement confidentielle.', 'Every request is read by a partner and remains strictly confidential.')]),
                B::contact($theme, ['title' => $T('Nous écrire', 'Write to us'), 'intro' => $T('Par téléphone, par e-mail ou à l’agence, sur rendez-vous.', 'By phone, by email or at the agency, by appointment.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['id-card', $T('Carte professionnelle [N° de carte]', 'Broker license [License no.]')],
                    ], 'social' => ['instagram', 'facebook', 'whatsapp', 'youtube'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('Le salon de l’agence', 'The agency lounge'), 'title' => $T('Sur rendez-vous', 'By appointment'), 'bg' => 'light',
                    'photo' => ['immobilier-prestige-agence-salon', 'armchair', $T('Salon de réception feutré avec canapés, art contemporain et lumière douce', 'Quiet reception lounge with sofas, contemporary art and soft lighting')],
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h 30 – 19 h', '9:30 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('Sur rendez-vous', 'By appointment'), true], [$T('Dimanche', 'Sunday'), $T('Visites privées sur demande', 'Private viewings on request')]],
                    'items' => [['languages', $T('Français, anglais, italien, portugais', 'English, French, Italian, Portuguese')], ['car', $T('Voiturier devant l’agence', 'Valet parking at the agency')], ['plane', $T('Accueil à l’aéroport sur demande', 'Airport pick-up on request')]]]),
            ]];

        $blog = [
            'base' => $u('journal', 'journal'),
            'title' => $T('Journal', 'Journal'),
            'categories' => [
                'marche' => [$T('Marché', 'Market'), $T('Prix, tendances et acquéreurs internationaux.', 'Prices, trends and international buyers.')],
                'art-de-vivre' => [$T('Art de vivre', 'Art of living'), $T('Architecture, jardins et adresses.', 'Architecture, gardens and addresses.')],
                'conseils' => [$T('Conseils', 'Advice'), $T('Acheter et vendre une propriété d’exception.', 'Buying and selling an exceptional home.')],
            ],
            'posts' => [
                ['key' => 'hors-marche', 'slug' => $u('vendre-hors-marche', 'selling-off-market'), 'category' => 'conseils', 'tags' => [$T('Vente', 'Selling')],
                    'title' => $T('Vendre hors marché : pour qui, et comment ?', 'Selling off-market: who it suits, and how'),
                    'excerpt' => $T('Discrétion, acquéreurs qualifiés, prix maîtrisé : ce que change une vente sans annonce.', 'Discretion, qualified buyers, a controlled price: what changes when you sell without a listing.'),
                    'photo' => ['immobilier-prestige-article-hors-marche', 'lock', $T('Mains signant un document sur un bureau en bois avec un stylo plume', 'Hands signing a document on a wooden desk with a fountain pen')],
                    'heading' => $T('Moins de visites, de meilleures visites', 'Fewer viewings, better viewings'),
                    'body' => [
                        $T('Une propriété exposée trop longtemps en ligne perd de son aura. Hors marché, elle reste désirable parce qu’elle reste rare.', 'A property shown online for too long loses its aura. Off-market, it stays desirable because it stays rare.'),
                        $T('Chaque acquéreur présenté a signé un engagement de confidentialité et justifié de sa capacité financière.', 'Every buyer introduced has signed a confidentiality agreement and provided proof of funds.'),
                        $T('Le prix se négocie en privé, sans les comparaisons publiques qui tirent parfois la valeur vers le bas.', 'The price is negotiated privately, without the public comparisons that sometimes drag value down.'),
                    ]],
                ['key' => 'marche', 'slug' => $u('le-marche-du-prestige', 'the-luxury-market'), 'category' => 'marche', 'tags' => [$T('Tendances', 'Trends')],
                    'title' => $T('Le marché du prestige cette année', 'The luxury market this year'),
                    'excerpt' => $T('Bord de mer très demandé, retour des domaines viticoles, acquéreurs plus internationaux que jamais.', 'Seafront in high demand, wine estates back in favor, buyers more international than ever.'),
                    'photo' => ['immobilier-prestige-article-marche', 'trending-up', $T('Côte méditerranéenne vue du ciel avec villas et eau turquoise', 'Mediterranean coastline seen from above with villas and turquoise water')],
                    'quote' => $T('« Les plus belles maisons ne restent jamais longtemps sur le marché. »', '“The finest homes never stay on the market for long.”'),
                    'body' => [
                        $T('Les propriétés avec accès direct à la mer restent les plus recherchées, avec des délais de vente souvent inférieurs à quatre mois.', 'Properties with direct sea access remain the most sought after, often selling in under four months.'),
                        $T('Les domaines viticoles attirent une nouvelle génération d’acheteurs, séduits par un projet de vie autant que par un investissement.', 'Wine estates are attracting a new generation of buyers, drawn to a way of life as much as an investment.'),
                        $T('Plus de la moitié de nos acquéreurs viennent désormais de l’étranger, d’où l’importance d’un dossier traduit et complet.', 'More than half of our buyers now come from abroad, hence the importance of a complete, translated file.'),
                    ]],
                ['key' => 'architecture', 'slug' => $u('maisons-d-architecte', 'architect-designed-homes'), 'category' => 'art-de-vivre', 'tags' => [$T('Architecture', 'Architecture')],
                    'title' => $T('Maisons d’architecte : ce qui fait leur valeur', 'Architect-designed homes: what makes them valuable'),
                    'excerpt' => $T('Signature, matériaux, rapport au paysage : pourquoi certaines maisons traversent le temps.', 'Signature, materials, relationship to the landscape: why some homes stand the test of time.'),
                    'photo' => ['immobilier-prestige-article-architecture', 'pen-tool', $T('Maison moderne en béton et verre dans une forêt de pins', 'Modern concrete and glass house in a pine forest')],
                    'heading' => $T('Une œuvre autant qu’une maison', 'A work of art as much as a home'),
                    'body' => [
                        $T('Une maison signée par un architecte reconnu se négocie comme une œuvre : son histoire et ses archives comptent autant que ses mètres carrés.', 'A house signed by a renowned architect is negotiated like a work of art: its history and archives count as much as its floor area.'),
                        $T('Les matériaux d’origine, bien entretenus, sont un argument décisif auprès des collectionneurs.', 'Original materials, well maintained, are a decisive argument for collectors.'),
                        $T('Avant toute rénovation, consultez les ayants droit et un architecte du patrimoine pour préserver cette valeur.', 'Before any renovation, consult the architect’s estate and a heritage architect to preserve that value.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Propriétés', 'Properties'), 'url' => $properties],
                    ['label' => $T('Collections', 'Collections'), 'url' => $collections],
                    ['label' => $T('Vendre', 'Sell'), 'url' => $sell],
                    ['label' => $T('L’agence', 'The agency'), 'url' => $agency],
                    ['label' => $T('Journal', 'Journal'), 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Visite privée', 'Private viewing'),
                'cta_url' => $contact,
                'announcement' => [$T('Hors marché', 'Off-market'), $T('Une partie de nos propriétés n’est présentée qu’en privé.', 'Part of our portfolio is only shown privately.'), $T('Confier ma recherche', 'Share my search'), $contact],
                'footer_text' => $T('Agence indépendante d’immobilier de prestige : villas, chalets, hôtels particuliers et domaines, vendus avec discrétion dans le monde entier. Propriétés présentées à titre d’exemple.', 'Independent luxury real estate agency: villas, chalets, private mansions and estates, sold with discretion around the world. Properties shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Exemple de fiche', 'Sample listing'), 'url' => $property],
                    ['label' => $T('Vente confidentielle', 'Confidential sale'), 'url' => $sell],
                    ['label' => $T('L’agence', 'The agency'), 'url' => $agency],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
