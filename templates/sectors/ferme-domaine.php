<?php

/*
 * Pack « Domaine viticole » (secteur Agriculture et alimentation) : 8 pages, en français et en anglais.
 * Structure propre, sombre et élégante : accueil en écran scindé (photo des vignes à gauche),
 * déclaration sur le terroir, parallaxe à couches (bouteilles, vigne, cave), cuvées en cartes
 * à retourner, frise « de la vigne à la bouteille », parcelles en points d'intérêt sur le
 * paysage, millésimes qui défilent, carte des dégustations, club du domaine ; histoire, fiches
 * techniques en onglets, savoir-faire, réservation, réceptions, journal, caveau.
 * Cuvées, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\Kit as K;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Agriculture et alimentation', 'en' => 'Farming and food'],
        'icon' => 'sprout',
        'keywords' => ['domaine viticole', 'vignoble', 'vigneron', 'caveau', 'dégustation', 'vin', 'œnotourisme', 'réceptions', 'mariage au domaine', 'winery', 'vineyard', 'wine estate', 'tasting room', 'wine tasting', 'wine tourism', 'winemaker', 'vineyard weddings'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $estate = $u('/le-domaine', '/the-estate');
        $wines = $u('/nos-vins', '/our-wines');
        $craft = $u('/savoir-faire', '/craftsmanship');
        $tastings = $u('/degustations-et-visites', '/tastings-and-tours');
        $events = $u('/receptions-au-domaine', '/private-events');
        $journal = $u('/journal-du-domaine', '/estate-journal');
        $contact = '/contact';

        $p = fn (string $slot, string $icon, string $fr, string $en) => ['ferme-domaine-'.$slot, $icon, $T($fr, $en)];
        $vines = $p('accueil-vignes', 'leaf', 'Rangs de vigne sur un coteau au soleil couchant', 'Rows of vines on a hillside at sunset');
        $barrels = $p('barriques', 'history', 'Rangées de barriques en chêne dans un chai voûté éclairé', 'Rows of oak barrels in a lit vaulted cellar');
        $harvest = $p('vendanges', 'users', 'Vendangeurs coupant des grappes à la main dans les rangs', 'Pickers cutting grape bunches by hand in the rows');
        $cellar = $p('cave', 'moon', 'Bouteilles couchées dans une cave en pierre à la lumière tamisée', 'Bottles lying in a dimly lit stone cellar');

        // Cuvées : [icône, nom, couleur et cépages, notes, accords, fiche technique].
        $cuvees = [
            ['sun', $T('Les Terrasses', 'Les Terrasses'), $T('Rouge · syrah, grenache', 'Red · Syrah, Grenache'),
                $T('Fruits noirs, poivre, garrigue ; tanins soyeux, finale épicée.', 'Black fruit, pepper, wild herbs; silky tannins, spicy finish.'),
                $T('Agneau grillé, ratatouille, fromages de chèvre affinés.', 'Grilled lamb, ratatouille, aged goat cheese.'),
                [[$T('Cépages', 'Grapes'), $T('70 % syrah, 30 % grenache', '70% Syrah, 30% Grenache')], [$T('Sol', 'Soil'), $T('Schistes en terrasses, exposition sud', 'South-facing schist terraces')], [$T('Élevage', 'Aging'), $T('12 mois en cuve béton', '12 months in concrete tanks')], [$T('Degré', 'Alcohol'), '13,5 % vol.'], [$T('Garde', 'Cellaring'), $T('5 à 8 ans', '5 to 8 years')], [$T('Service', 'Serving'), '16 °C']]],
            ['leaf', $T('Clos des Pierres', 'Clos des Pierres'), $T('Blanc · chardonnay', 'White · Chardonnay'),
                $T('Agrumes, fleurs blanches, noisette ; bouche ample et minérale.', 'Citrus, white flowers, hazelnut; round, mineral palate.'),
                $T('Poissons en sauce, volaille à la crème, comté.', 'Fish in sauce, creamy chicken, aged Alpine cheese.'),
                [[$T('Cépages', 'Grapes'), $T('100 % chardonnay', '100% Chardonnay')], [$T('Sol', 'Soil'), $T('Argilo-calcaire, clos de murets', 'Clay and limestone, walled plot')], [$T('Élevage', 'Aging'), $T('10 mois sur lies, 30 % en fût', '10 months on lees, 30% in barrel')], [$T('Degré', 'Alcohol'), '13 % vol.'], [$T('Garde', 'Cellaring'), $T('4 à 6 ans', '4 to 6 years')], [$T('Service', 'Serving'), '11 °C']]],
            ['gem', $T('Cuvée Héritage', 'Cuvée Héritage'), $T('Rouge · vieilles vignes de grenache', 'Red · old-vine Grenache'),
                $T('Cerise noire, cacao, réglisse ; grande profondeur et longueur.', 'Black cherry, cocoa, licorice; deep and long.'),
                $T('Gibier, bœuf braisé, chocolat noir.', 'Game, braised beef, dark chocolate.'),
                [[$T('Cépages', 'Grapes'), $T('Grenache plantée en 1952', 'Grenache planted in 1952')], [$T('Sol', 'Soil'), $T('Galets roulés sur argile rouge', 'Rounded stones over red clay')], [$T('Élevage', 'Aging'), $T('18 mois en barriques de chêne', '18 months in oak barrels')], [$T('Degré', 'Alcohol'), '14 % vol.'], [$T('Garde', 'Cellaring'), $T('10 à 15 ans', '10 to 15 years')], [$T('Service', 'Serving'), $T('17 °C, carafé 1 h', '62 °F, decanted 1 hour')]]],
            ['sparkles', $T('Bulles du Domaine', 'Estate Sparkling'), $T('Méthode traditionnelle · blanc de blancs', 'Traditional method · blanc de blancs'),
                $T('Pomme verte, brioche ; bulles fines et tension saline.', 'Green apple, brioche; fine bubbles and saline tension.'),
                $T('Apéritif, huîtres, desserts aux fruits.', 'Aperitif, oysters, fruit desserts.'),
                [[$T('Cépages', 'Grapes'), $T('100 % chardonnay', '100% Chardonnay')], [$T('Sol', 'Soil'), $T('Calcaire du haut de coteau', 'Upper-slope limestone')], [$T('Élevage', 'Aging'), $T('24 mois sur lattes', '24 months on the lees in bottle')], [$T('Degré', 'Alcohol'), '12 % vol.'], [$T('Dosage', 'Dosage'), $T('Brut, 6 g/l', 'Brut, 6 g/l')], [$T('Service', 'Serving'), '7 °C']]],
        ];
        $flip = array_map(fn ($c) => [$c[0], $c[1], $c[2], $T('Notes de dégustation', 'Tasting notes'), $c[3].' '.$T('Accords : ', 'Pairs with: ').$c[4], $T('Fiche technique', 'Technical sheet'), $wines], $cuvees);

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Domaine viticole familial : vins de terroir issus de vignes cultivées en agriculture biologique, caveau, dégustations, visites des chais et réceptions.', 'Family wine estate: terroir wines from organically farmed vines, tasting room, tastings, cellar tours and private events.'),
            'sections' => [
                L::splitScreen($theme, ['tone' => 'dark', 'reverse' => true, 'photo' => $vines,
                    'eyebrow' => $T('Domaine familial depuis trois générations', 'Family estate for three generations'),
                    'title' => $T('Le temps, la pierre et la vigne', 'Time, stone and vine'),
                    'text' => $T('Vingt-deux hectares de coteaux, des vendanges à la main et des vins qui prennent le temps de dire d’où ils viennent.', 'Fifty-five acres of hillsides, hand harvests and wines that take their time to tell you where they come from.'),
                    'extra' => [K::w('icon-list', ['items' => [['icon' => 'lucide:leaf', 'text' => $T('Agriculture biologique certifiée', 'Certified organic farming')], ['icon' => 'lucide:users', 'text' => $T('Vendanges manuelles', 'Hand-harvested')], ['icon' => 'lucide:award', 'text' => $T('Caveau ouvert six jours sur sept', 'Tasting room open six days a week')]],
                        'icon_color' => 'global:accent', 'text_color' => 'rgba(255,255,255,0.85)', 'gap' => 12])],
                    'buttons' => [[$T('Réserver une dégustation', 'Book a tasting'), $tastings], [$T('Découvrir nos vins', 'Discover our wines'), $wines]],
                ]),
                L::statement($theme, ['eyebrow' => $T('Le terroir', 'The terroir'),
                    'text' => $T('Ici, la vigne pousse sur des schistes, des galets roulés et du calcaire : trois sols, trois caractères. Notre travail consiste à ne rien effacer de ces différences.', 'Here, the vines grow on schist, rounded stones and limestone: three soils, three characters. Our job is to erase none of those differences.'),
                    'source' => $T('[Prénom Nom], vigneronne et troisième génération du domaine', '[First Last], winemaker and third generation of the estate'),
                    'buttons' => [[$T('L’histoire du domaine', 'The estate’s story'), $estate]]]),
                C::parallax($theme, ['bg' => 'dark',
                    'layers' => [
                        [...$cellar, 10, 0, 0, 100],
                        [...$p('vigne', 'leaf', 'Grappes de raisin noir mûr sur un cep au soleil', 'Ripe black grapes hanging on a vine in the sun'), 40, 8, 34, 58],
                        [...$p('bouteilles', 'gem', 'Trois bouteilles de vin sans étiquette sur une table en pierre', 'Three unlabeled wine bottles on a stone table'), 80, 52, 48, 42],
                    ],
                    'eyebrow' => $T('Du cep au verre', 'From vine to glass'), 'title' => $T('Chaque bouteille porte sa parcelle', 'Every bottle carries its plot'),
                    'html' => $T('Nous vinifions chaque parcelle à part, en petites cuves, puis la cave fait son œuvre : douze à vingt-quatre mois de silence avant la mise en bouteille.', 'We make wine from each plot separately, in small tanks, then the cellar does its work: twelve to twenty-four months of silence before bottling.'),
                    'bullets' => [$T('Levures indigènes, sans intrant superflu', 'Native yeasts, nothing unnecessary added'), $T('Mise en bouteille au domaine', 'Estate-bottled'), $T('Vieillissement en cave naturelle à 13 °C', 'Aged in a natural cellar at 55 °F')],
                    'buttons' => [[$T('Notre savoir-faire', 'Our craft'), $craft]]]),
                L::flip($theme, ['eyebrow' => $T('Les cuvées', 'The wines'), 'title' => $T('Quatre vins, quatre parcelles', 'Four wines, four plots'), 'intro' => $T('Survolez une bouteille pour lire ses notes de dégustation et ses accords.', 'Hover over a wine to read its tasting notes and pairings.'), 'items' => $flip]),
                M::timeline($theme, ['eyebrow' => $T('Une année au domaine', 'A year at the estate'), 'title' => $T('De la vigne à la bouteille', 'From vine to bottle'), 'bg' => 'light', 'items' => [
                    [$T('Hiver', 'Winter'), $T('La taille', 'Pruning'), $T('Cep par cep, nous choisissons les bois qui porteront la récolte.', 'Vine by vine, we choose the canes that will bear the crop.')],
                    [$T('Printemps', 'Spring'), $T('L’ébourgeonnage', 'Disbudding'), $T('Nous retirons les pousses en trop pour concentrer la vigne.', 'We remove extra shoots so the vine can focus its energy.')],
                    [$T('Été', 'Summer'), $T('Le palissage', 'Canopy work'), $T('Les rameaux sont relevés pour aérer les grappes et les protéger du soleil.', 'Shoots are trained upward to air the bunches and shade them from the sun.')],
                    [$T('Septembre', 'September'), $T('Les vendanges', 'Harvest'), $T('À la main, en cagettes, parcelle par parcelle, au petit matin.', 'By hand, in small crates, plot by plot, early in the morning.')],
                    [$T('Octobre', 'October'), $T('La vinification', 'Winemaking'), $T('Tri sur table, cuvaison douce, pressurage lent.', 'Sorting table, gentle maceration, slow pressing.')],
                    [$T('12 à 24 mois', '12 to 24 months'), $T('L’élevage', 'Aging'), $T('En cuve béton ou en barrique, selon la cuvée, puis mise en bouteille.', 'In concrete or barrel depending on the wine, then bottling.')],
                ]]),
                L::hotspots($theme, ['bg' => 'dark', 'eyebrow' => $T('Le vignoble', 'The vineyard'), 'title' => $T('Nos parcelles sur le coteau', 'Our plots on the hillside'), 'intro' => $T('Survolez les repères pour découvrir chaque parcelle et le vin qu’elle donne.', 'Hover over the markers to discover each plot and the wine it makes.'),
                    'photo' => $p('parcelles', 'map', 'Vue panoramique d’un vignoble vallonné avec un mas en pierre au centre', 'Panoramic view of rolling vineyards with a stone farmhouse in the middle'),
                    'spots' => [
                        [22, 36, $T('Les Terrasses', 'Les Terrasses'), $T('Schistes plein sud, murets de pierre sèche : la syrah y mûrit lentement.', 'South-facing schist and dry-stone walls: Syrah ripens slowly here.')],
                        [48, 58, $T('Le Clos', 'The Clos'), $T('Deux hectares de chardonnay ceints de murs, sur argile et calcaire.', 'Five walled acres of Chardonnay on clay and limestone.')],
                        [70, 30, $T('Les Vieilles Vignes', 'The Old Vines'), $T('Grenache plantée par notre grand-père en 1952, rendements minuscules.', 'Grenache planted by our grandfather in 1952, with tiny yields.')],
                        [55, 78, $T('Le caveau', 'The tasting room'), $T('Notre ancienne bergerie, devenue lieu de dégustation.', 'Our former sheepfold, now the tasting room.')],
                    ],
                    'buttons' => [[$T('Visiter les vignes', 'Tour the vineyard'), $tastings]]]),
                C::marquee($theme, ['items' => [$T('Millésime 2015', 'Vintage 2015'), $T('Millésime 2016', 'Vintage 2016'), $T('Millésime 2018', 'Vintage 2018'), $T('Millésime 2019', 'Vintage 2019'), $T('Millésime 2020', 'Vintage 2020'), $T('Millésime 2022', 'Vintage 2022')], 'tone' => 'dark', 'outline' => true, 'separator' => 'dot', 'speed' => 30]),
                L::priceList($theme, ['eyebrow' => $T('Au domaine', 'At the estate'), 'title' => $T('Dégustations et visites', 'Tastings and tours'), 'intro' => $T('Sur réservation, du mardi au samedi. Les enfants sont les bienvenus : jus de raisin offert.', 'By reservation, Tuesday to Saturday. Children are welcome, with complimentary grape juice.'), 'groups' => [
                    [$T('Dégustations', 'Tastings'), [
                        [$T('Découverte', 'Discovery'), $T('12 €', '$15'), $T('Trois vins commentés au caveau, 45 minutes', 'Three wines guided in the tasting room, 45 minutes')],
                        [$T('Grands vins', 'Signature wines'), $T('28 €', '$35'), $T('Six vins dont deux anciens millésimes, avec fromages', 'Six wines including two older vintages, with cheese'), $T('Le plus demandé', 'Most popular')],
                        [$T('Accords mets et vins', 'Food and wine pairing'), $T('45 €', '$59'), $T('Quatre vins, quatre bouchées du chef, 1 h 30', 'Four wines, four small plates from the chef, 90 minutes')],
                    ]],
                    [$T('Visites', 'Tours'), [
                        [$T('Chais et cave', 'Winery and cellar'), $T('15 €', '$19'), $T('Cuverie, barriques et cave voûtée, dégustation incluse', 'Tank room, barrels and vaulted cellar, tasting included')],
                        [$T('Balade dans les vignes', 'Vineyard walk'), $T('22 €', '$28'), $T('Deux heures sur le coteau avec un vigneron', 'Two hours on the hillside with a winemaker')],
                        [$T('Journée vendanges', 'Harvest day'), $T('65 €', '$85'), $T('En septembre : cueillette, déjeuner au domaine, pressoir', 'In September: picking, lunch at the estate, wine press'), $T('Saison', 'Seasonal')],
                    ]],
                ]]),
                C::newsletter($theme, ['eyebrow' => $T('Le club du domaine', 'The estate club'), 'title' => $T('Les nouveaux millésimes en avant-première', 'New vintages before anyone else'), 'text' => $T('Deux lettres par an, les ventes privées et les invitations aux portes ouvertes. Désinscription en un clic.', 'Two letters a year, private sales and open-house invitations. Unsubscribe in one click.'), 'button' => $T('Rejoindre le club', 'Join the club'), 'tone' => 'dark']),
            ]];

        $pages[] = ['key' => 'estate', 'slug' => $u('le-domaine', 'the-estate'), 'title' => $T('Le domaine', 'The estate'),
            'description' => $T('L’histoire d’un domaine viticole familial : trois générations de vignerons, un vignoble en agriculture biologique et une équipe attachée à son terroir.', 'The story of a family wine estate: three generations of winemakers, an organic vineyard and a team devoted to its terroir.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Le domaine', 'The estate'), 'title' => $T('Trois générations sur le même coteau', 'Three generations on the same hillside'), 'intro' => $T('Une ferme en polyculture devenue domaine viticole, sans jamais quitter la famille.', 'A mixed farm that became a wine estate, without ever leaving the family.')]),
                M::timeline($theme, ['eyebrow' => $T('Histoire', 'History'), 'title' => $T('Les grandes dates', 'Milestones'), 'items' => [
                    ['1952', $T('Les premières vignes', 'The first vines'), $T('Le grand-père plante la grenache qui donne aujourd’hui la Cuvée Héritage.', 'Our grandfather plants the Grenache that now makes Cuvée Héritage.')],
                    ['1978', $T('La première bouteille', 'The first bottle'), $T('Fini la coopérative : le domaine vinifie et met en bouteille lui-même.', 'No more co-op: the estate makes and bottles its own wine.')],
                    ['1996', $T('La deuxième génération', 'The second generation'), $T('Replantation des terrasses et construction de la cave voûtée.', 'Replanting of the terraces and construction of the vaulted cellar.')],
                    ['2012', $T('Le passage en bio', 'Going organic'), $T('Fin des désherbants, couverts végétaux entre les rangs, certification trois ans plus tard.', 'No more herbicides, cover crops between the rows, certification three years later.')],
                    ['2021', $T('Le nouveau chai', 'The new winery'), $T('Un chai en pierre et bois, enterré pour garder la fraîcheur sans climatisation.', 'A stone and timber winery, built into the hillside to stay cool without air conditioning.')],
                ]]),
                L::overlap($theme, ['bg' => 'light',
                    'photo' => $p('famille', 'heart', 'Vigneronne examinant une grappe de raisin dans les rangs au matin', 'Winemaker examining a bunch of grapes in the rows in the morning'),
                    'eyebrow' => $T('Notre engagement', 'Our commitment'), 'title' => $T('Un vignoble vivant', 'A living vineyard'),
                    'html' => $T('Haies replantées, nichoirs, moutons qui pâturent l’hiver entre les rangs : nous cultivons la vigne comme un écosystème, pas comme une usine.', 'Replanted hedgerows, nesting boxes, sheep grazing between the rows in winter: we farm the vineyard as an ecosystem, not a factory.'),
                    'bullets' => [$T('Agriculture biologique certifiée', 'Certified organic'), $T('Trois kilomètres de haies replantées', 'Two miles of replanted hedgerows'), $T('Bouteilles allégées et cartons recyclés', 'Lighter bottles and recycled cartons')],
                ]),
                B::team($theme, ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Les mains du domaine', 'The hands behind the estate'), 'items' => [
                    ['[Prénom Nom]', $T('Vigneronne et cheffe de culture', 'Winemaker and vineyard manager'), 'ferme-domaine-equipe-1'],
                    ['[Prénom Nom]', $T('Maître de chai', 'Cellar master'), 'ferme-domaine-equipe-2'],
                    ['[Prénom Nom]', $T('Responsable du caveau', 'Tasting room manager'), 'ferme-domaine-equipe-3'],
                    ['[Prénom Nom]', $T('Fondateur, toujours à la taille', 'Founder, still out pruning'), 'ferme-domaine-equipe-4'],
                ]]),
            ]];

        $pages[] = ['key' => 'wines', 'slug' => $u('nos-vins', 'our-wines'), 'title' => $T('Nos vins', 'Our wines'),
            'description' => $T('Les cuvées du domaine : rouges de syrah et de vieilles vignes de grenache, blanc de chardonnay et méthode traditionnelle. Notes, accords et fiches techniques.', 'The estate’s wines: Syrah and old-vine Grenache reds, a Chardonnay white and a traditional-method sparkling. Notes, pairings and technical sheets.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Nos vins', 'Our wines'), 'title' => $T('Une cuvée par parcelle', 'One wine per plot'), 'intro' => $T('Disponibles au caveau, et expédiés dans les pays où la loi le permet.', 'Available at the tasting room, and shipped wherever the law allows.')]),
                L::flip($theme, ['eyebrow' => $T('Les cuvées', 'The wines'), 'title' => $T('Au premier coup d’œil', 'At a glance'), 'bg' => 'light', 'items' => $flip]),
                L::tabs($theme, ['eyebrow' => $T('Fiches techniques', 'Technical sheets'), 'title' => $T('Dans le détail', 'In detail'), 'intro' => $T('Cépages, sols, élevage et service : tout ce qu’un caviste ou un sommelier veut savoir.', 'Grapes, soils, aging and serving: everything a wine merchant or sommelier wants to know.'),
                    'photo' => $p('fiche', 'gem', 'Bouteille de vin rouge et verre posés sur un tonneau dans une cave', 'Bottle of red wine and a glass on a barrel in a cellar'),
                    'items' => array_map(fn ($c) => [$c[1], L::tableHtml([[$T('Critère', 'Detail'), $T('Valeur', 'Value')], ...$c[5], [$T('Accords', 'Pairings'), $c[4]]])], $cuvees)]),
                M::table($theme, ['eyebrow' => $T('Au caveau', 'At the tasting room'), 'title' => $T('Millésimes disponibles', 'Vintages available'), 'bg' => 'light', 'rows' => [
                    [$T('Cuvée', 'Wine'), $T('Millésime', 'Vintage'), $T('Prix caveau', 'Price'), $T('À boire', 'Drink')],
                    [$T('Les Terrasses', 'Les Terrasses'), '2022', $T('16 €', '$22'), $T('dès maintenant – 2030', 'now – 2030')],
                    [$T('Clos des Pierres', 'Clos des Pierres'), '2023', $T('19 €', '$26'), $T('dès maintenant – 2029', 'now – 2029')],
                    [$T('Cuvée Héritage', 'Cuvée Héritage'), '2020', $T('34 €', '$45'), $T('2026 – 2035', '2026 – 2035')],
                    [$T('Cuvée Héritage', 'Cuvée Héritage'), '2016', $T('52 €', '$68'), $T('dès maintenant – 2030', 'now – 2030')],
                    [$T('Bulles du Domaine', 'Estate Sparkling'), $T('Sans année', 'Non-vintage'), $T('21 €', '$28'), $T('dès maintenant', 'now')],
                ], 'note' => $T('Prix à la bouteille, dégressifs par carton de six. Vente réservée aux personnes ayant l’âge légal.', 'Prices per bottle, discounts per case of six. Sales limited to customers of legal drinking age.')]),
            ]];

        $pages[] = ['key' => 'craft', 'slug' => $u('savoir-faire', 'craftsmanship'), 'title' => $T('Savoir-faire', 'Craftsmanship'),
            'description' => $T('Notre savoir-faire de vigneron : taille, vendanges manuelles, tri, vinification parcellaire, élevage en cuve béton et en barrique, mise en bouteille au domaine.', 'Our winemaking craft: pruning, hand harvest, sorting, plot-by-plot winemaking, aging in concrete and oak, estate bottling.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Savoir-faire', 'Craftsmanship'), 'title' => $T('Faire peu, mais au bon moment', 'Do little, but at the right time'), 'intro' => $T('Un vin se décide surtout dans la vigne ; à la cave, nous l’accompagnons.', 'A wine is mostly decided in the vineyard; in the cellar, we simply guide it.')]),
                L::numbered($theme, ['eyebrow' => $T('Nos gestes', 'Our methods'), 'title' => $T('Six étapes, aucun raccourci', 'Six steps, no shortcuts'), 'items' => [
                    [$T('La taille douce', 'Gentle pruning'), $T('Une taille qui respecte la circulation de la sève et prolonge la vie des ceps.', 'Pruning that respects the flow of sap and extends the life of the vines.')],
                    [$T('Les vendanges à la main', 'Hand harvesting'), $T('En petites cagettes de douze kilos pour ne pas écraser les grappes.', 'In small 25-pound crates so the bunches are not crushed.')],
                    [$T('Le tri sur table', 'Sorting table'), $T('Chaque grappe passe sous les yeux de l’équipe avant la cuve.', 'Every bunch is checked by the team before it reaches the tank.')],
                    [$T('La vinification parcellaire', 'Plot-by-plot winemaking'), $T('Une cuve par parcelle, levures indigènes, températures maîtrisées.', 'One tank per plot, native yeasts, controlled temperatures.')],
                    [$T('L’élevage', 'Aging'), $T('Cuve béton pour le fruit, barrique pour la structure, jamais de bois neuf dominant.', 'Concrete for fruit, barrels for structure, never overpowering new oak.')],
                    [$T('La mise en bouteille', 'Bottling'), $T('Au domaine, sur notre propre ligne, puis plusieurs mois de repos en cave avant la vente.', 'At the estate, on our own line, then several months of rest in the cellar before release.')],
                ]]),
                C::imageText($theme, ['bg' => 'light', 'word' => $T('Patience', 'Patience'), 'photo' => $barrels, 'eyebrow' => $T('Notre seul ingrédient secret', 'Our only secret ingredient'),
                    'text' => $T('Dix-huit mois de barrique pour la Cuvée Héritage, vingt-quatre mois sur lattes pour nos bulles.', 'Eighteen months in barrel for Cuvée Héritage, twenty-four months on the lees for our sparkling.')]),
                C::gallery($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Une saison au chai', 'A season in the winery'), 'all' => $T('Tout', 'All'), 'cols' => 3, 'photos' => [
                    [...$harvest, $T('Vigne', 'Vineyard')],
                    [...$p('grappes', 'leaf', 'Cagette remplie de grappes de raisin fraîchement coupées', 'Crate full of freshly cut grape bunches'), $T('Vigne', 'Vineyard')],
                    [...$p('tri', 'clipboard-check', 'Mains triant des grappes de raisin sur une table de tri', 'Hands sorting grape bunches on a sorting table'), $T('Chai', 'Winery')],
                    [...$p('cuves', 'droplet', 'Cuves de vinification dans un chai moderne en pierre', 'Winemaking tanks in a modern stone winery'), $T('Chai', 'Winery')],
                    [...$barrels, $T('Cave', 'Cellar')],
                    [...$p('bouchage', 'package', 'Bouteilles de vin sur une ligne de bouchage artisanale', 'Wine bottles on a small corking line'), $T('Cave', 'Cellar')],
                    [...$cellar, $T('Cave', 'Cellar')],
                ]]),
            ]];

        $pages[] = ['key' => 'tastings', 'slug' => $u('degustations-et-visites', 'tastings-and-tours'), 'title' => $T('Dégustations et visites', 'Tastings and tours'),
            'description' => $T('Réservez une dégustation au caveau, une visite des chais et de la cave voûtée, une balade dans les vignes ou une journée de vendanges au domaine.', 'Book a tasting at the cellar door, a tour of the winery and vaulted cellar, a vineyard walk or a harvest day at the estate.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Œnotourisme', 'Wine tourism'), 'title' => $T('Venez goûter le coteau', 'Come taste the hillside'), 'intro' => $T('Groupes de deux à douze personnes, en français ou en anglais, sur réservation.', 'Groups of two to twelve, in English or French, by reservation.')]),
                L::priceList($theme, ['bg' => 'white', 'groups' => [
                    [$T('Au caveau', 'At the tasting room'), [
                        [$T('Découverte', 'Discovery'), $T('12 € / pers.', '$15 / person'), $T('Trois vins commentés, 45 minutes', 'Three guided wines, 45 minutes')],
                        [$T('Grands vins', 'Signature wines'), $T('28 € / pers.', '$35 / person'), $T('Six vins dont deux anciens millésimes, fromages affinés', 'Six wines including two older vintages, aged cheeses'), $T('Le plus demandé', 'Most popular')],
                        [$T('Accords mets et vins', 'Food and wine pairing'), $T('45 € / pers.', '$59 / person'), $T('Quatre vins et quatre bouchées du chef', 'Four wines and four small plates from the chef')],
                    ]],
                    [$T('Dans les vignes et au chai', 'In the vineyard and winery'), [
                        [$T('Chais et cave voûtée', 'Winery and vaulted cellar'), $T('15 € / pers.', '$19 / person'), $T('1 h 15, dégustation de deux vins incluse', '75 minutes, two-wine tasting included')],
                        [$T('Balade dans les vignes', 'Vineyard walk'), $T('22 € / pers.', '$28 / person'), $T('2 h avec un vigneron, chaussures de marche conseillées', '2 hours with a winemaker, walking shoes recommended')],
                        [$T('Journée vendanges', 'Harvest day'), $T('65 € / pers.', '$85 / person'), $T('En septembre, déjeuner au domaine compris', 'In September, lunch at the estate included'), $T('Places limitées', 'Limited spots')],
                    ]],
                ]]),
                C::form($theme, ['eyebrow' => $T('Réservation', 'Reservation'), 'title' => $T('Réserver votre venue', 'Book your visit'), 'intro' => $T('Nous confirmons chaque réservation par e-mail sous 24 heures ouvrées.', 'We confirm every booking by email within one business day.'),
                    'bullets' => [$T('Annulation gratuite jusqu’à 48 h avant', 'Free cancellation up to 48 hours before'), $T('Paiement sur place par carte bancaire ou paiement mobile', 'Pay on site by card or mobile payment'), $T('Pensez à désigner un conducteur', 'Remember to choose a designated driver')],
                    'name' => $T('Réservation dégustation', 'Tasting reservation'), 'button' => $T('Demander ma réservation', 'Request my booking'), 'success' => $T('Merci ! Nous vous confirmons le créneau par e-mail sous 24 heures.', 'Thank you! We will confirm your slot by email within one business day.'),
                    'fields' => [
                        ['select', $T('Formule', 'Experience'), 'formule', true, '100', [$T('Dégustation découverte', 'Discovery tasting'), $T('Dégustation grands vins', 'Signature wines tasting'), $T('Accords mets et vins', 'Food and wine pairing'), $T('Visite des chais et de la cave', 'Winery and cellar tour'), $T('Balade dans les vignes', 'Vineyard walk'), $T('Journée vendanges', 'Harvest day')]],
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['select', $T('Créneau', 'Time slot'), 'creneau', true, '50', [$T('10 h', '10 am'), $T('11 h 30', '11:30 am'), $T('15 h', '3 pm'), $T('16 h 30', '4:30 pm')]],
                        ['number', $T('Nombre de personnes', 'Number of guests'), 'personnes', true, '50'],
                        ['select', $T('Langue', 'Language'), 'langue', false, '50', [$T('Français', 'French'), $T('Anglais', 'English')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['textarea', $T('Une occasion particulière ?', 'A special occasion?'), 'message', false],
                        ['acceptance', $T('J’atteste avoir l’âge légal pour consommer de l’alcool dans mon pays.', 'I confirm I am of legal drinking age in my country.'), 'age_legal', true],
                    ]]),
                L::reviews($theme, ['eyebrow' => $T('Ils sont venus', 'Guest reviews'), 'title' => $T('Un moment hors du temps', 'A timeless moment'), 'score' => $T('4,9 / 5 · 380 avis', '4.9 / 5 · 380 reviews'), 'items' => [
                    [$T('Une dégustation passionnante, sans jargon. La cave voûtée vaut à elle seule le détour.', 'A fascinating tasting with no jargon. The vaulted cellar alone is worth the trip.'), '[Prénom Nom]', $T('Dégustation grands vins', 'Signature tasting')],
                    [$T('La balade dans les vignes avec le vigneron nous a tout fait comprendre du terroir.', 'The vineyard walk with the winemaker made the whole idea of terroir click for us.'), '[Prénom Nom]', $T('Balade dans les vignes', 'Vineyard walk')],
                    [$T('Journée vendanges inoubliable : on a coupé, trié, pressé, et déjeuné entre les cuves.', 'An unforgettable harvest day: we picked, sorted, pressed and had lunch among the tanks.'), '[Prénom Nom]', $T('Journée vendanges', 'Harvest day')],
                    [$T('Accueil chaleureux, accords mets et vins d’une grande justesse.', 'Warm welcome and spot-on food and wine pairings.'), '[Prénom Nom]', $T('Accords mets et vins', 'Food and wine pairing')],
                ]]),
            ]];

        $pages[] = ['key' => 'events', 'slug' => $u('receptions-au-domaine', 'private-events'), 'title' => $T('Réceptions au domaine', 'Private events'),
            'description' => $T('Mariages, séminaires et dîners privés au domaine viticole : salle des chais, terrasse sur les vignes, jardin et cour du mas, jusqu’à 180 invités.', 'Weddings, corporate retreats and private dinners at the wine estate: barrel hall, vineyard terrace, garden and courtyard, up to 180 guests.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Réceptions', 'Private events'), 'title' => $T('Vos moments, entre les vignes', 'Your moments, among the vines'), 'intro' => $T('Mariages, anniversaires, séminaires : un seul événement par jour, pour qu’il soit le vôtre.', 'Weddings, celebrations, corporate retreats: just one event per day, so it is truly yours.')]),
                L::strips($theme, ['tones' => ['dark', 'light'], 'items' => [
                    [...$p('salle-chais', 'castle', 'Grande salle aux murs de pierre dressée pour un dîner entre les barriques', 'Large stone hall set for dinner among the barrels'), $T('Jusqu’à 180 invités', 'Up to 180 guests'), $T('La salle des chais', 'The barrel hall'), $T('Voûtes de pierre, lustres en fer forgé et barriques en toile de fond : la salle idéale pour un dîner de mariage ou une soirée d’entreprise.', 'Stone vaults, wrought-iron chandeliers and barrels as a backdrop: the ideal room for a wedding dinner or a company evening.'), $T('Demander une visite', 'Request a viewing'), $contact],
                    [...$p('terrasse', 'sun', 'Terrasse dressée pour un apéritif face aux vignes au coucher du soleil', 'Terrace set for drinks overlooking the vineyard at sunset'), $T('Vin d’honneur', 'Cocktail hour'), $T('La terrasse sur les vignes', 'The vineyard terrace'), $T('Le coucher de soleil sur le coteau, nos bulles bien fraîches et la vue jusqu’aux collines : vos invités s’en souviendront.', 'Sunset over the hillside, our sparkling well chilled and views all the way to the hills: your guests will remember it.')],
                    [...$p('jardin', 'tree-pine', 'Cérémonie laïque sous un grand chêne dans le jardin d’un mas', 'Outdoor ceremony under a large oak in a farmhouse garden'), $T('Cérémonie', 'Ceremony'), $T('Le jardin du mas', 'The farmhouse garden'), $T('Une pelouse ombragée par un chêne centenaire pour une cérémonie laïque, puis la cour pavée pour danser.', 'A lawn shaded by a century-old oak for an outdoor ceremony, then the cobbled courtyard for dancing.')],
                ]]),
                L::bento($theme, ['eyebrow' => $T('En pratique', 'The details'), 'title' => $T('Tout est prévu', 'Everything is taken care of'), 'rows' => [
                    [['stat', 34, '180', $T('invités assis dans la salle des chais', 'seated guests in the barrel hall'), 'dark'], ['color', 33, 'chef-hat', $T('Traiteurs partenaires', 'Partner caterers'), $T('Trois maisons qui connaissent nos vins et nos cuisines.', 'Three caterers who know our wines and our kitchens.'), 'light'], ['color', 33, 'hotel', $T('Hébergement', 'Accommodation'), $T('Six chambres au domaine, gîtes partenaires à 5 km.', 'Six rooms at the estate, partner cottages 3 miles away.'), 'light']],
                    [['color', 50, 'calendar-check', $T('Un événement par jour', 'One event per day'), $T('Le domaine est à vous de 14 h à 2 h, rangement le lendemain matin.', 'The estate is yours from 2 pm to 2 am, with clean-up the next morning.'), 'accent'], ['color', 50, 'gem', $T('Vins du domaine', 'Estate wines'), $T('Accords proposés par notre maître de chai, au tarif caveau.', 'Pairings suggested by our cellar master, at tasting-room prices.'), 'primary']],
                ]]),
                B::cta($theme, ['tone' => 'dark', 'title' => $T('Votre date est-elle libre ?', 'Is your date available?'), 'text' => $T('Dites-nous la date, le nombre d’invités et le type d’événement : nous vous envoyons une proposition sous trois jours.', 'Tell us the date, guest count and type of event: we will send you a proposal within three days.'), 'buttons' => [[$T('Demander une proposition', 'Request a proposal'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => $u('journal-du-domaine', 'estate-journal'), 'title' => $T('Journal', 'Journal'),
            'description' => $T('Le journal du domaine : nouvelles des vendanges, conseils d’accords mets et vins, garde et service, vie du vignoble au fil des saisons.', 'The estate journal: harvest news, food and wine pairing tips, cellaring and serving, life in the vineyard through the seasons.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Journal', 'Journal'), 'title' => $T('Nouvelles du coteau', 'News from the hillside'), 'intro' => $T('Vendanges, millésimes, accords : ce que nous vivons au fil de l’année.', 'Harvests, vintages, pairings: what we live through the year.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read more')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Par rubrique', 'By topic')]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez le domaine : réservations de dégustations, commandes au caveau, réceptions et séminaires. Horaires du caveau, téléphone, e-mail et formulaire.', 'Contact the estate: tasting reservations, cellar-door orders, weddings and retreats. Tasting room hours, phone, email and form.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Au plaisir de vous recevoir', 'We look forward to welcoming you'), 'intro' => $T('Pour une dégustation, une commande ou un événement, nous vous répondons sous 24 heures ouvrées.', 'For a tasting, an order or an event, we reply within one business day.')]),
                B::contact($theme, ['title' => $T('Nous écrire', 'Write to us'), 'intro' => $T('Le caveau est à la sortie du village, suivez les panneaux du domaine.', 'The tasting room is just outside the village; follow the estate signs.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['truck', $T('Expédition en cartons de 6, selon la réglementation de votre pays', 'Shipping in cases of 6, subject to your country’s regulations')],
                    ], 'social' => ['instagram', 'facebook', 'youtube'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('Le caveau', 'The tasting room'), 'title' => $T('Horaires du caveau', 'Tasting room hours'), 'bg' => 'light',
                    'photo' => $p('caveau', 'store', 'Comptoir de dégustation en bois dans une ancienne bergerie en pierre', 'Wooden tasting bar in an old stone sheepfold'),
                    'hours' => [[$T('Lundi', 'Monday'), $T('Fermé', 'Closed')], [$T('Mardi – samedi', 'Tuesday – Saturday'), $T('10 h – 12 h 30 · 14 h – 18 h 30', '10 am – 12:30 pm · 2 – 6:30 pm'), true], [$T('Dimanche (avril – octobre)', 'Sunday (April – October)'), $T('10 h – 13 h', '10 am – 1 pm')], [$T('Vendanges (septembre)', 'Harvest (September)'), $T('Sur rendez-vous', 'By appointment')]],
                    'items' => [['car', $T('Parking et borne de recharge au domaine', 'Parking and EV charger at the estate')], ['accessibility', $T('Caveau de plain-pied', 'Step-free tasting room')], ['credit-card', $T('Carte bancaire, virement ou paiement mobile', 'Card, bank transfer or mobile payment')]]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions pratiques', 'Practical questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Peut-on venir sans réserver ?', 'Can we drop in without booking?'), $T('Pour acheter, oui. Pour une dégustation commentée, réservez : les groupes sont limités à douze personnes.', 'To buy wine, yes. For a guided tasting please book, as groups are limited to twelve.')],
                    [$T('Expédiez-vous à l’étranger ?', 'Do you ship abroad?'), $T('Oui, par cartons de six, dans les pays où l’envoi de vin aux particuliers est autorisé. Taxes locales à la charge du destinataire.', 'Yes, in cases of six, to countries where shipping wine to individuals is allowed. Local duties are paid by the recipient.')],
                    [$T('Les enfants sont-ils les bienvenus ?', 'Are children welcome?'), $T('Bien sûr : jus de raisin du domaine et coin dessin au caveau.', 'Of course: estate grape juice and a drawing corner in the tasting room.')],
                    [$T('Proposez-vous des bons cadeaux ?', 'Do you offer gift cards?'), $T('Oui, pour toutes nos dégustations et visites, valables un an.', 'Yes, for all our tastings and tours, valid for one year.')],
                ]]),
            ]];

        $blog = [
            'base' => $u('journal-du-domaine', 'estate-journal'),
            'title' => $T('Journal du domaine', 'Estate journal'),
            'categories' => [
                'vigne' => [$T('Vigne et vendanges', 'Vineyard and harvest'), $T('Le travail au fil des saisons.', 'The work through the seasons.')],
                'accords' => [$T('Accords et service', 'Pairing and serving'), $T('Bien servir et bien marier nos vins.', 'Serving and pairing our wines well.')],
                'cave' => [$T('Cave et garde', 'Cellar and aging'), $T('Conserver, attendre, ouvrir au bon moment.', 'Storing, waiting, opening at the right time.')],
            ],
            'posts' => [
                ['key' => 'vendanges', 'slug' => $u('carnet-de-vendanges', 'harvest-diary'), 'category' => 'vigne', 'tags' => [$T('Vendanges', 'Harvest')],
                    'title' => $T('Carnet de vendanges : trois semaines au rythme du raisin', 'Harvest diary: three weeks at the grapes’ pace'),
                    'excerpt' => $T('Goûter les baies, attendre la bonne date, couper à l’aube : les coulisses d’un millésime.', 'Tasting the berries, waiting for the right date, picking at dawn: behind the scenes of a vintage.'),
                    'photo' => ['ferme-domaine-article-vendanges', 'users', $T('Cagettes de raisin au bout d’un rang de vigne au lever du jour', 'Crates of grapes at the end of a vine row at sunrise')],
                    'heading' => $T('Décider la date', 'Choosing the date'),
                    'body' => [
                        $T('Dès la fin août, nous goûtons les baies chaque matin : peau, pépins, acidité. Les analyses confirment, mais c’est la bouche qui décide.', 'From late August we taste the berries every morning: skins, seeds, acidity. Lab tests confirm it, but the palate decides.'),
                        $T('Le chardonnay du Clos ouvre le bal, la vieille grenache ferme la marche, parfois trois semaines plus tard.', 'The Clos Chardonnay comes first, the old Grenache comes last, sometimes three weeks later.'),
                        $T('Nous coupons tôt le matin pour rentrer des raisins frais, qui fermentent ensuite plus lentement.', 'We pick early in the morning to bring in cool grapes, which then ferment more slowly.'),
                    ]],
                ['key' => 'accords', 'slug' => $u('accords-mets-et-vins', 'food-and-wine-pairing'), 'category' => 'accords', 'tags' => [$T('Accords', 'Pairing')],
                    'title' => $T('Trois règles simples pour vos accords mets et vins', 'Three simple rules for food and wine pairing'),
                    'excerpt' => $T('Région, intensité, sauce : la méthode de notre maître de chai pour ne jamais se tromper.', 'Region, intensity, sauce: our cellar master’s method for getting it right every time.'),
                    'photo' => ['ferme-domaine-article-accords', 'utensils', $T('Verre de vin rouge à côté d’une planche de fromages et de charcuterie', 'Glass of red wine next to a cheese and charcuterie board')],
                    'quote' => $T('« On accorde le vin à la sauce, bien plus qu’à la viande. »', '“You pair the wine with the sauce far more than with the meat.”'),
                    'body' => [
                        $T('Un plat délicat appelle un vin léger ; un plat puissant, un vin structuré. L’équilibre compte plus que la couleur.', 'A delicate dish calls for a light wine; a powerful dish for a structured one. Balance matters more than color.'),
                        $T('Regardez la sauce : crème et beurre aiment les blancs amples, tomates et épices les rouges fruités.', 'Look at the sauce: cream and butter love rounder whites, tomatoes and spices love fruity reds.'),
                        $T('Dans le doute, servez un vin de la même région que le plat : ils ont grandi ensemble.', 'When in doubt, serve a wine from the same region as the dish: they grew up together.'),
                    ]],
                ['key' => 'garde', 'slug' => $u('garder-son-vin', 'cellaring-your-wine'), 'category' => 'cave', 'tags' => [$T('Garde', 'Cellaring')],
                    'title' => $T('Garder son vin à la maison sans cave', 'Cellaring wine at home without a cellar'),
                    'excerpt' => $T('Température stable, obscurité, bouteilles couchées : l’essentiel pour laisser vieillir nos cuvées.', 'Stable temperature, darkness, bottles on their side: the essentials for aging our wines.'),
                    'photo' => ['ferme-domaine-article-garde', 'moon', $T('Casier à bouteilles en bois rempli de vins dans une pièce sombre', 'Wooden wine rack full of bottles in a dark room')],
                    'heading' => $T('L’ennemi, ce sont les écarts', 'The enemy is fluctuation'),
                    'body' => [
                        $T('Mieux vaut 16 °C constants que 12 °C l’hiver et 25 °C l’été : ce sont les variations qui fatiguent le vin.', 'A constant 60 °F is better than 54 °F in winter and 77 °F in summer: it is the swings that tire a wine.'),
                        $T('Couchez les bouteilles bouchées au liège, loin de la lumière et des vibrations.', 'Store cork-sealed bottles on their side, away from light and vibration.'),
                        $T('Notez la date d’achat et la fenêtre de dégustation : la Cuvée Héritage s’ouvre vraiment après six ou sept ans.', 'Note the purchase date and drinking window: Cuvée Héritage truly opens up after six or seven years.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Le domaine', 'The estate'), 'url' => $estate],
                    ['label' => $T('Nos vins', 'Our wines'), 'url' => $wines],
                    ['label' => $T('Savoir-faire', 'Craft'), 'url' => $craft],
                    ['label' => $T('Réceptions', 'Events'), 'url' => $events],
                    ['label' => $T('Journal', 'Journal'), 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Réserver une dégustation', 'Book a tasting'),
                'cta_url' => $tastings,
                'announcement' => [$T('Portes ouvertes', 'Open house'), $T('Le nouveau millésime se dévoile au caveau, dégustation offerte.', 'The new vintage is unveiled at the tasting room, complimentary tasting.'), $T('Réserver', 'Book'), $tastings],
                'footer_text' => $T('Domaine viticole familial en agriculture biologique : caveau, dégustations, visites et réceptions. Cuvées et tarifs présentés à titre d’exemple. L’abus d’alcool est dangereux pour la santé : à consommer avec modération.', 'Family-run organic wine estate: tasting room, tastings, tours and private events. Wines and prices shown as examples. Please enjoy our wines responsibly.'),
                'footer_links' => [
                    ['label' => $T('Dégustations et visites', 'Tastings and tours'), 'url' => $tastings],
                    ['label' => $T('Nos vins', 'Our wines'), 'url' => $wines],
                    ['label' => $T('Réceptions au domaine', 'Private events'), 'url' => $events],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
