<?php

/*
 * Pack « Voyages d'aventure » (secteur Tourisme et voyages) : 8 pages, en français et en anglais.
 * Voyagiste d'aventure en petits groupes (trek, vélo, kayak, désert, raquettes, guides locaux).
 * Structure propre : accueil en titre géant typographique sur fond sombre (pour l'en-tête
 * transparent), destinations qui défilent, galerie filtrable par activité, grille bento,
 * carrousel des voyages phares, parallaxe à couches du bivouac ; catalogue en cartes, itinéraire
 * jour par jour avec carte et tableau des départs, niveaux et sécurité, guides, carnet de route.
 * Voyages, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Tourisme et voyages', 'en' => 'Travel and tourism'],
        'icon' => 'compass',
        'keywords' => ['voyage d’aventure', 'trek', 'randonnée', 'vélo', 'kayak', 'désert', 'raquettes', 'petits groupes', 'guide local', 'voyagiste', 'adventure travel', 'trekking', 'hiking tours', 'cycling tours', 'kayaking', 'small group tours', 'tour operator'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $trips = $u('/voyages', '/trips');
        $trek = $u('/trek-patagonie', '/patagonia-trek');
        $levels = $u('/niveaux-et-securite', '/levels-and-safety');
        $departures = $u('/departs', '/departures');
        $guides = $u('/nos-guides', '/our-guides');
        $journal = $u('/carnet-de-route', '/trail-journal');
        $contact = '/contact';

        $days = fn (int $n) => $T($n.' jours', $n.' days');
        $lvl = fn (int $n) => $T('Niveau '.$n.'/5', 'Level '.$n.'/5');
        $group = fn (int $n) => $T($n.' pers. max', 'Max '.$n.' people');
        $trip = fn (string $slot, string $icon, array $title, array $badge, array $price, int $d, int $l, int $g, array $place) => [
            'voyage-aventure-'.$slot, $icon, $T(...$title), $T(...$badge), $T(...$price),
            [['calendar-days', $days($d)], ['activity', $lvl($l)], ['users', $group($g)]], $trek, $T(...$place),
        ];
        $all = [
            'patagonie' => $trip('patagonie', 'mountain', ['Trek des Torres del Paine', 'Torres del Paine trek'], ['Best-seller', 'Best seller'], ['Dès 3 490 €', 'From $3,790'], 10, 3, 12, ['Patagonie, Chili', 'Patagonia, Chile']),
            'islande' => $trip('islande', 'mountain', ['Laugavegur, entre volcans et glaciers', 'The Laugavegur trail, volcanoes and glaciers'], ['Nouveau', 'New'], ['Dès 2 690 €', 'From $2,890'], 8, 3, 12, ['Hautes Terres, Islande', 'Highlands, Iceland']),
            'dolomites' => $trip('dolomites-velo', 'bike', ['Les grands cols des Dolomites à vélo', 'Dolomites mountain passes by bike'], ['Vélo', 'Cycling'], ['Dès 1 890 €', 'From $2,050'], 7, 3, 14, ['Tyrol du Sud, Italie', 'South Tyrol, Italy']),
            'norvege' => $trip('norvege-kayak', 'waves', ['Kayak de mer dans les fjords', 'Sea kayaking the fjords'], ['Kayak', 'Kayak'], ['Dès 2 190 €', 'From $2,390'], 7, 2, 10, ['Fjords de l’Ouest, Norvège', 'Western fjords, Norway']),
            'wadirum' => $trip('wadi-rum', 'sun', ['Traversée du désert du Wadi Rum', 'Wadi Rum desert crossing'], ['Désert', 'Desert'], ['Dès 1 590 €', 'From $1,690'], 8, 2, 12, ['Wadi Rum, Jordanie', 'Wadi Rum, Jordan']),
            'laponie' => $trip('laponie-raquettes', 'tree-pine', ['Raquettes et aurores boréales', 'Snowshoes and northern lights'], ['Hiver', 'Winter'], ['Dès 1 790 €', 'From $1,950'], 6, 2, 10, ['Laponie, Finlande', 'Lapland, Finland']),
            'annapurna' => $trip('annapurna', 'mountain', ['Camp de base des Annapurnas', 'Annapurna Base Camp trek'], ['Haute altitude', 'High altitude'], ['Dès 2 490 €', 'From $2,690'], 14, 4, 12, ['Himalaya, Népal', 'Himalayas, Nepal']),
            'croatie' => $trip('croatie-kayak', 'waves', ['Les îles dalmates en kayak', 'Dalmatian islands by kayak'], ['En famille', 'Family'], ['Dès 1 390 €', 'From $1,490'], 8, 1, 14, ['Côte dalmate, Croatie', 'Dalmatian coast, Croatia']),
            'mongolie' => $trip('mongolie-velo', 'bike', ['Steppes et yourtes de Mongolie à vélo', 'Mongolian steppe and yurts by bike'], ['Expédition', 'Expedition'], ['Dès 2 890 €', 'From $3,150'], 12, 4, 10, ['Vallée de l’Orkhon, Mongolie', 'Orkhon Valley, Mongolia']),
        ];
        $alts = [
            'patagonie' => $T('Randonneurs sur un sentier face aux trois tours de granit des Torres del Paine', 'Hikers on a trail facing the three granite towers of Torres del Paine'),
            'islande' => $T('Randonneur sur un sentier entre des collines de rhyolite colorées et des fumerolles', 'Hiker on a trail between colorful rhyolite hills and steam vents'),
            'dolomites' => $T('Cyclistes dans les lacets d’un col de montagne entouré de pics rocheux', 'Cyclists on the switchbacks of a mountain pass surrounded by rocky peaks'),
            'norvege' => $T('Kayaks de mer sur l’eau calme d’un fjord bordé de falaises', 'Sea kayaks on the calm water of a fjord lined with cliffs'),
            'wadirum' => $T('Marcheurs sur une dune de sable rouge au pied de falaises de grès', 'Walkers on a red sand dune below sandstone cliffs'),
            'laponie' => $T('Randonneurs en raquettes dans une forêt de sapins enneigés', 'Snowshoers in a forest of snow-covered fir trees'),
            'annapurna' => $T('Trekkeurs sur un sentier de haute montagne avec drapeaux de prière et sommets enneigés', 'Trekkers on a high mountain trail with prayer flags and snowy peaks'),
            'croatie' => $T('Kayaks colorés le long d’une côte rocheuse à l’eau turquoise', 'Colorful kayaks along a rocky coast with turquoise water'),
            'mongolie' => $T('Cyclistes sur une piste de la steppe près de yourtes blanches', 'Cyclists on a steppe track near white yurts'),
        ];
        $p = fn (string $k) => [$all[$k][0], $all[$k][1], $alts[$k]];
        $contactItems = [
            ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
            ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
            ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
            ['shield-check', $T('Immatriculation voyagiste [N° d’immatriculation]', 'Tour operator license [License no.]')],
        ];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Voyages d’aventure en petits groupes : treks, vélo, kayak, désert et raquettes avec des guides locaux, sur les cinq continents. Niveaux clairs, départs garantis.', 'Small-group adventure travel: treks, cycling, kayaking, desert and snowshoe trips with local guides on five continents. Clear levels, guaranteed departures.'),
            'sections' => [
                ...(($o['layout'] ?? null) === 'boussole'
                    // Variante du catalogue : écran scindé, la photo d'accueil propre au modèle dès le premier écran.
                    ? [L::splitScreen($theme, ['tone' => 'primary',
                        'photo' => ['voyage-aventure-accueil-foret', 'tree-pine', $T('Randonneuse avec sac à dos sur un sentier de forêt, lumière du matin', 'Hiker with a backpack on a forest trail in morning light')],
                        'eyebrow' => $T('Voyages d’aventure en petits groupes', 'Small-group adventure travel'),
                        'title' => $T('Marcher plus loin, ensemble', 'Walk further, together'),
                        'text' => $T('Trek, vélo, kayak ou raquettes : douze voyageurs au plus, des guides nés sur place et des itinéraires que nous avons marchés avant vous.', 'Trekking, cycling, kayaking or snowshoeing: twelve travelers at most, guides born and raised there, and routes we walked before you.'),
                        'buttons' => [[$T('Voir les voyages', 'See the trips'), $trips], [$T('Prochains départs', 'Next departures'), $departures]],
                    ])]
                    : [L::typeHero($theme, [
                    'bg' => 'dark',
                    'eyebrow' => $T('Voyages d’aventure en petits groupes', 'Small-group adventure travel'),
                    'lines' => [$T('Marcher', 'Walk'), $T('plus loin', 'further'), $T('ensemble', 'together')],
                    'animated' => [$T('Partir en', 'Set off on a'), [$T('trek', 'trek'), $T('vélo', 'bike tour'), $T('kayak', 'kayak trip'), $T('raquettes', 'snowshoe hike')], $T('avec un guide local', 'with a local guide')],
                    'text' => $T('Douze voyageurs au plus, des guides nés sur place et des itinéraires que nous avons marchés avant vous. Choisissez votre terrain, nous nous occupons du reste.', 'Twelve travelers at most, guides born and raised there, and routes we walked before you. Pick your terrain, we handle the rest.'),
                    'buttons' => [[$T('Voir les voyages', 'See the trips'), $trips], [$T('Prochains départs', 'Next departures'), $departures]],
                    'photo' => ['voyage-aventure-accueil', 'mountain', $T('Panorama de randonneurs sur une crête au-dessus d’une vallée de montagne au lever du soleil', 'Panorama of hikers on a ridge above a mountain valley at sunrise')],
                ])]),
                C::marquee($theme, ['items' => [$T('Patagonie', 'Patagonia'), $T('Islande', 'Iceland'), $T('Dolomites', 'Dolomites'), $T('Fjords de Norvège', 'Norway’s fjords'), 'Wadi Rum', $T('Laponie', 'Lapland'), $T('Népal', 'Nepal'), $T('Mongolie', 'Mongolia')], 'tone' => 'accent']),
                C::gallery($theme, ['eyebrow' => $T('Par activité', 'By activity'), 'title' => $T('Trouvez votre aventure', 'Find your adventure'), 'intro' => $T('Filtrez par terrain : chaque photo a été prise sur l’un de nos voyages.', 'Filter by terrain: every photo was taken on one of our trips.'), 'all' => $T('Toutes', 'All'), 'captions' => true, 'cols' => 3, 'photos' => [
                    [...$p('patagonie'), $T('Trek', 'Trek')],
                    [...$p('dolomites'), $T('Vélo', 'Cycling')],
                    [...$p('norvege'), $T('Kayak', 'Kayak')],
                    [...$p('wadirum'), $T('Désert', 'Desert')],
                    [...$p('islande'), $T('Trek', 'Trek')],
                    [...$p('laponie'), $T('Neige', 'Snow')],
                    [...$p('mongolie'), $T('Vélo', 'Cycling')],
                    [...$p('croatie'), $T('Kayak', 'Kayak')],
                    ['voyage-aventure-galerie-dunes', 'sun', $T('Caravane de dromadaires sur une crête de dunes au coucher du soleil', 'Camel caravan on a dune ridge at sunset'), $T('Désert', 'Desert')],
                    [...$p('annapurna'), $T('Trek', 'Trek')],
                ]]),
                L::bento($theme, ['eyebrow' => $T('Pourquoi partir avec nous', 'Why travel with us'), 'title' => $T('L’aventure, sans l’improvisation', 'Adventure, without the guesswork'), 'rows' => [
                    [['photo', 58, ['voyage-aventure-guide-local', 'compass', $T('Guide de montagne montrant un sommet à un petit groupe de randonneurs', 'Mountain guide pointing out a summit to a small group of hikers')], $T('Des guides nés sur place', 'Guides born and raised there'), $T('Ils parlent la langue, connaissent les familles qui nous accueillent et lisent la météo mieux que personne.', 'They speak the language, know the families who host us and read the weather better than anyone.')],
                        ['stat', 42, '12', $T('voyageurs au maximum par groupe : on passe partout, on dérange peu.', 'travelers per group at most: we fit everywhere and leave a light footprint.'), 'primary']],
                    [['color', 33, 'shield-check', $T('Sécurité d’abord', 'Safety first'), $T('Balise satellite, trousse de secours et plan B météo sur chaque départ.', 'Satellite beacon, first-aid kit and a weather plan B on every departure.'), 'dark'],
                        ['color', 33, 'leaf', $T('Empreinte réduite', 'A lighter footprint'), $T('Trains quand c’est possible, gîtes locaux et zéro plastique jetable en randonnée.', 'Trains when possible, local guesthouses and no single-use plastic on the trail.'), 'light'],
                        ['stat', 34, '94 %', $T('de nos voyageurs repartent avec nous', 'of our travelers come back for another trip'), 'accent']],
                ]]),
                L::carousel($theme, ['eyebrow' => $T('Voyages phares', 'Signature trips'), 'title' => $T('Les itinéraires qu’on nous réclame', 'The routes everyone asks for'), 'bg' => 'light', 'ratio' => '3:4', 'per_view' => 4, 'items' => array_map(
                    fn ($k) => [...$p($k), $all[$k][2], $all[$k][7].' · '.$all[$k][4], $trek], ['patagonie', 'islande', 'norvege', 'annapurna', 'wadirum', 'laponie'])]),
                C::parallax($theme, ['bg' => 'dark', 'reverse' => true,
                    'layers' => [
                        ['voyage-aventure-bivouac-ciel', 'moon', $T('Ciel étoilé et voie lactée au-dessus de sommets enneigés', 'Starry sky and Milky Way above snowy peaks'), 10, 0, 0, 100],
                        ['voyage-aventure-bivouac-tentes', 'tent', $T('Tentes de bivouac éclairées de l’intérieur au bord d’un lac de montagne', 'Camping tents lit from inside on the shore of a mountain lake'), 40, 6, 36, 62],
                        ['voyage-aventure-bivouac-feu', 'flame', $T('Randonneurs assis autour d’un feu de camp à la tombée de la nuit', 'Hikers sitting around a campfire at nightfall'), 80, 50, 52, 46],
                    ],
                    'eyebrow' => $T('Bivouac', 'Wild camping'), 'title' => $T('Des nuits que vous n’oublierez pas', 'Nights you will never forget'),
                    'html' => $T('Sur plusieurs de nos treks, on dort là où les routes s’arrêtent : tentes montées par l’équipe, repas chaud préparé par le cuisinier, et un ciel sans aucune lumière.', 'On several of our treks we sleep where the roads end: tents pitched by the crew, a hot meal from the cook and a sky with no light pollution at all.'),
                    'bullets' => [$T('Tentes deux places et matelas épais fournis', 'Two-person tents and thick sleeping pads provided'), $T('Bagages portés par des mules ou un véhicule', 'Luggage carried by mules or a support vehicle'), $T('Cuisine locale préparée sur place', 'Local food cooked on site')],
                    'buttons' => [[$T('Voir un itinéraire', 'See an itinerary'), $trek]],
                ]),
                L::reviews($theme, ['eyebrow' => $T('Avis de voyageurs', 'Traveler reviews'), 'title' => $T('Ils sont rentrés avec des étoiles plein les yeux', 'They came home starry-eyed'), 'score' => $T('4,9 / 5 · 1 280 avis vérifiés', '4.9 / 5 · 1,280 verified reviews'), 'items' => [
                    [$T('Le guide a changé l’itinéraire la veille à cause du vent et nous a fait passer par une vallée encore plus belle. Organisation parfaite.', 'Our guide changed the route the night before because of the wind and took us through an even more beautiful valley. Flawless organization.'), '[Prénom Nom]', $T('Trek des Torres del Paine', 'Torres del Paine trek')],
                    [$T('Premier voyage à vélo pour moi : le niveau annoncé était juste, et le véhicule d’assistance rassurant dans les montées.', 'My first cycling trip: the stated level was accurate and the support van was reassuring on the climbs.'), '[Prénom Nom]', $T('Dolomites à vélo', 'Dolomites by bike')],
                    [$T('Pagayer au pied des cascades puis dormir dans une ferme du fjord : on y retourne avec les enfants.', 'Paddling below waterfalls and sleeping in a fjord-side farm: we are going back with the kids.'), '[Prénom Nom]', $T('Kayak en Norvège', 'Kayaking in Norway')],
                    [$T('Un petit groupe soudé, un guide bédouin passionnant et des nuits sous les étoiles. Le plus beau voyage de ma vie.', 'A close-knit small group, a fascinating Bedouin guide and nights under the stars. The best trip of my life.'), '[Prénom Nom]', $T('Wadi Rum', 'Wadi Rum')],
                ]]),
                C::newsletter($theme, ['eyebrow' => $T('Carnet de route', 'Trail journal'), 'title' => $T('Une aventure par mois dans votre boîte', 'One adventure a month in your inbox'), 'text' => $T('Nouveaux itinéraires, places de dernière minute et conseils de nos guides. Désinscription en un clic.', 'New routes, last-minute spots and tips from our guides. Unsubscribe in one click.'), 'button' => $T('Je m’abonne', 'Subscribe'), 'name' => false, 'layout' => 'inline', 'tone' => 'dark']),
            ]];

        $pages[] = ['key' => 'trips', 'slug' => $u('voyages', 'trips'), 'title' => $T('Nos voyages', 'Our trips'),
            'description' => $T('Tous nos voyages d’aventure : treks, vélo, kayak, désert et raquettes, de 6 à 14 jours. Durée, niveau, taille du groupe et prix de départ pour chacun.', 'All our adventure trips: trekking, cycling, kayaking, desert and snowshoe tours from 6 to 14 days. Length, level, group size and starting price for each.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Nos voyages', 'Our trips'), 'title' => $T('Neuf aventures, cinq terrains', 'Nine adventures, five terrains'), 'intro' => $T('Chaque voyage indique sa durée, son niveau de 1 à 5 et le nombre de places. Les prix comprennent l’encadrement, l’hébergement et la plupart des repas.', 'Each trip shows its length, its level from 1 to 5 and the number of spots. Prices include guiding, lodging and most meals.')]),
                L::listings($theme, ['more' => $T('Voir l’itinéraire', 'See the itinerary'), 'items' => array_values($all)]),
                B::steps($theme, ['eyebrow' => $T('Réserver', 'Booking'), 'title' => $T('De l’envie au départ', 'From idea to departure'), 'bg' => 'light', 'items' => [
                    [$T('Choisir', 'Choose'), $T('Un voyage, une date et un niveau qui vous ressemblent.', 'A trip, a date and a level that suit you.')],
                    [$T('En parler', 'Talk it through'), $T('Un appel de 20 minutes avec un conseiller qui a fait le voyage.', 'A 20-minute call with an adviser who has done the trip.')],
                    [$T('Réserver', 'Book'), $T('Acompte de 30 % par carte bancaire, virement ou paiement mobile.', '30% deposit by card, bank transfer or mobile payment.')],
                    [$T('Se préparer', 'Get ready'), $T('Liste d’équipement, plan d’entraînement et réunion en ligne avec le guide.', 'Gear list, training plan and an online briefing with the guide.')],
                ]]),
                B::cta($theme, ['title' => $T('Vous partez à plusieurs ?', 'Traveling as a group?'), 'text' => $T('Famille, club ou amis : à partir de six personnes, nous créons un départ privatif à vos dates.', 'Family, club or friends: from six people, we set up a private departure on your dates.'),
                    'buttons' => [[$T('Demander un devis', 'Request a quote'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'itinerary', 'slug' => $u('trek-patagonie', 'patagonia-trek'), 'title' => $T('Trek en Patagonie', 'Patagonia trek'),
            'description' => $T('Exemple d’itinéraire : trek de 10 jours dans le parc Torres del Paine, au Chili. Programme jour par jour, carte, équipement, prix et dates de départ.', 'Sample itinerary: a 10-day trek in Torres del Paine National Park, Chile. Day-by-day program, map, gear list, prices and departure dates.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Trek · Patagonie, Chili', 'Trek · Patagonia, Chile'), 'title' => $T('Trek des Torres del Paine en 10 jours', 'Torres del Paine trek in 10 days'), 'intro' => $T('Le circuit W et la vallée du Francés, entre glaciers, lacs turquoise et tours de granit, en refuges et campements équipés.', 'The W circuit and the French Valley, among glaciers, turquoise lakes and granite towers, staying in mountain huts and equipped camps.')]),
                L::facts($theme, ['overlap' => false, 'items' => [
                    ['calendar-days', $days(10), $T('dont 7 jours de marche', 'including 7 hiking days')],
                    ['activity', $lvl(3), $T('5 à 7 heures de marche par jour', '5 to 7 hours on foot per day')],
                    ['users', '12', $T('voyageurs au maximum', 'travelers at most')],
                    ['banknote', $T('Dès 3 490 €', 'From $3,790'), $T('hors vols internationaux', 'excluding international flights')],
                ]]),
                M::timeline($theme, ['eyebrow' => $T('Programme', 'Itinerary'), 'title' => $T('Jour après jour', 'Day by day'), 'items' => [
                    [$T('Jour 1', 'Day 1'), $T('Arrivée à Punta Arenas', 'Arrival in Punta Arenas'), $T('Accueil à l’aéroport par votre guide, nuit en hôtel au bord du détroit de Magellan.', 'Your guide meets you at the airport; night in a hotel on the Strait of Magellan.')],
                    [$T('Jour 2', 'Day 2'), $T('Route vers Puerto Natales', 'Drive to Puerto Natales'), $T('Trois heures de route dans la pampa, vérification du matériel et dîner de bienvenue.', 'Three hours across the pampas, gear check and welcome dinner.')],
                    [$T('Jour 3', 'Day 3'), $T('Mirador Las Torres', 'Las Torres lookout'), $T('Montée au pied des trois tours de granit : 18 km et 900 m de dénivelé positif.', 'Climb to the foot of the three granite towers: 11 miles and 2,950 ft of elevation gain.')],
                    [$T('Jour 4', 'Day 4'), $T('Le long du lac Nordenskjöld', 'Along Lake Nordenskjöld'), $T('Sentier en balcon au-dessus d’un lac turquoise, nuit au refuge Los Cuernos.', 'A balcony trail above a turquoise lake; night at Los Cuernos hut.')],
                    [$T('Jour 5', 'Day 5'), $T('Vallée du Francés', 'French Valley'), $T('La journée reine : glaciers suspendus, séracs qui craquent et cirque de sommets.', 'The highlight day: hanging glaciers, cracking seracs and a cirque of peaks.')],
                    [$T('Jour 6', 'Day 6'), $T('Vers le lac Pehoé', 'To Lake Pehoé'), $T('Étape plus courte et après-midi libre face aux Cuernos.', 'A shorter stage and a free afternoon facing the Cuernos.')],
                    [$T('Jour 7', 'Day 7'), $T('Glacier Grey', 'Grey Glacier'), $T('Marche jusqu’au front du glacier et ses icebergs bleus.', 'Hike to the glacier front and its blue icebergs.')],
                    [$T('Jour 8', 'Day 8'), $T('Navigation et retour', 'Boat ride and return'), $T('Traversée du lac Grey en bateau, puis retour à Puerto Natales.', 'Boat across Lake Grey, then back to Puerto Natales.')],
                    [$T('Jour 9', 'Day 9'), $T('Journée de réserve', 'Buffer day'), $T('Prévue pour la météo de Patagonie ; sinon, kayak ou estancia au choix.', 'Set aside for Patagonian weather; otherwise kayaking or a ranch visit.')],
                    [$T('Jour 10', 'Day 10'), $T('Départ', 'Departure'), $T('Transfert à l’aéroport de Punta Arenas pour votre vol retour.', 'Transfer to Punta Arenas airport for your flight home.')],
                ]]),
                L::map($theme, ['eyebrow' => $T('Sur la carte', 'On the map'), 'title' => $T('Où marche-t-on ?', 'Where do we hike?'), 'address' => 'Torres del Paine, Chile', 'zoom' => 9, 'bg' => 'light', 'items' => [
                    ['plane', $T('Arrivée', 'Getting there'), $T('Vol jusqu’à Punta Arenas, puis transfert compris jusqu’au parc.', 'Fly into Punta Arenas; transfers to the park are included.')],
                    ['compass', $T('Le circuit W', 'The W circuit'), $T('Environ 80 km en cinq étapes, sacs portés jusqu’aux refuges.', 'About 50 miles in five stages, with bags carried to the huts.')],
                    ['tent', $T('Les nuits', 'Nights'), $T('Refuges en dortoirs de 4 à 6 et campements avec tentes montées.', 'Huts with 4 to 6-bed dorms and camps with tents already pitched.')],
                ]]),
                L::tabs($theme, ['eyebrow' => $T('Pratique', 'Practical'), 'title' => $T('Ce qui est compris', 'What’s included'),
                    'photo' => ['voyage-aventure-equipement', 'backpack', $T('Sac à dos de randonnée, bâtons et chaussures posés sur un rocher face à la montagne', 'Hiking backpack, poles and boots resting on a rock facing the mountains')],
                    'items' => [
                        [$T('Inclus', 'Included'), L::listHtml(null, [$T('Guide local francophone ou anglophone', 'Local English-speaking guide'), $T('9 nuits : hôtels, refuges et campements', '9 nights: hotels, huts and camps'), $T('Pension complète pendant le trek', 'Full board during the trek'), $T('Entrées du parc et navigation sur le lac Grey', 'Park fees and the Lake Grey boat ride'), $T('Transferts et portage des sacs', 'Transfers and bag portage')])],
                        [$T('Non inclus', 'Not included'), L::listHtml(null, [$T('Vols internationaux', 'International flights'), $T('Assurance annulation et assistance', 'Cancellation and travel insurance'), $T('Deux dîners à Puerto Natales', 'Two dinners in Puerto Natales'), $T('Pourboires de l’équipe', 'Tips for the crew')])],
                        [$T('Équipement', 'Gear'), L::listHtml($T('La liste complète vous est envoyée à l’inscription.', 'The full list is sent when you book.'), [[$T('Chaussures', 'Boots'), $T('tige haute, déjà rodées', 'high-cut, already broken in')], [$T('Veste', 'Jacket'), $T('imperméable et coupe-vent', 'waterproof and windproof')], [$T('Sac de couchage', 'Sleeping bag'), $T('confort 0 °C (location possible)', 'rated to 32 °F (rental available)')], [$T('Bâtons', 'Poles'), $T('vivement conseillés', 'strongly recommended')]])],
                    ]]),
                M::table($theme, ['eyebrow' => $T('Dates', 'Dates'), 'title' => $T('Prochains départs', 'Upcoming departures'), 'rows' => [
                    [$T('Départ', 'Start'), $T('Retour', 'End'), $T('Places', 'Spots'), $T('Prix', 'Price')],
                    [$T('8 novembre', 'November 8'), $T('17 novembre', 'November 17'), $T('5 places', '5 spots'), $T('3 490 €', '$3,790')],
                    [$T('29 novembre', 'November 29'), $T('8 décembre', 'December 8'), $T('Complet', 'Full'), $T('3 490 €', '$3,790')],
                    [$T('3 janvier', 'January 3'), $T('12 janvier', 'January 12'), $T('2 places', '2 spots'), $T('3 790 €', '$4,090')],
                    [$T('7 février', 'February 7'), $T('16 février', 'February 16'), $T('8 places', '8 spots'), $T('3 690 €', '$3,990')],
                    [$T('7 mars', 'March 7'), $T('16 mars', 'March 16'), $T('10 places', '10 spots'), $T('3 490 €', '$3,790')],
                ], 'note' => $T('Départ garanti dès 4 voyageurs. Supplément chambre individuelle : 420 €.', 'Guaranteed departure from 4 travelers. Single room supplement: $450.')]),
            ]];

        $pages[] = ['key' => 'levels', 'slug' => $u('niveaux-et-securite', 'levels-and-safety'), 'title' => $T('Niveaux et sécurité', 'Levels and safety'),
            'description' => $T('Comment choisir son niveau de 1 à 5, comment nous encadrons nos voyages et ce que nous faisons en cas de mauvais temps ou de blessure. Questions fréquentes.', 'How to pick your level from 1 to 5, how we lead our trips and what we do in bad weather or in case of injury. Frequently asked questions.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Niveaux et sécurité', 'Levels and safety'), 'title' => $T('Le bon voyage, au bon niveau', 'The right trip at the right level'), 'intro' => $T('Un niveau trop facile ennuie, un niveau trop dur gâche le voyage. Voici comment nous les mesurons.', 'Too easy is boring, too hard spoils the trip. Here is how we rate them.')]),
                L::numbered($theme, ['eyebrow' => $T('Nos cinq niveaux', 'Our five levels'), 'title' => $T('De la balade à l’expédition', 'From easy walks to expeditions'), 'items' => [
                    [$T('Découverte', 'Discovery'), $T('2 à 4 heures d’activité par jour sur terrain facile. Accessible à toute personne en bonne santé, enfants dès 8 ans.', '2 to 4 hours of activity a day on easy ground. Open to anyone in good health, children from age 8.')],
                    [$T('Facile', 'Easy'), $T('4 à 5 heures par jour, moins de 500 m de dénivelé. Une activité sportive régulière suffit.', '4 to 5 hours a day, under 1,650 ft of elevation gain. Regular exercise is enough.')],
                    [$T('Modéré', 'Moderate'), $T('5 à 7 heures par jour, jusqu’à 900 m de dénivelé, quelques passages exposés au vent.', '5 to 7 hours a day, up to 2,950 ft of gain, some wind-exposed sections.')],
                    [$T('Soutenu', 'Challenging'), $T('Longues journées en altitude ou en autonomie partielle. Expérience de la montagne demandée.', 'Long days at altitude or with partial self-sufficiency. Mountain experience required.')],
                    [$T('Expédition', 'Expedition'), $T('Haute altitude, terrain isolé, conditions changeantes. Sur entretien avec le guide.', 'High altitude, remote terrain, changing conditions. By interview with the guide.')],
                ]]),
                L::flip($theme, ['eyebrow' => $T('Sur le terrain', 'In the field'), 'title' => $T('Notre protocole de sécurité', 'Our safety protocol'), 'bg' => 'light', 'items' => [
                    ['users', $T('Encadrement', 'Leadership'), $T('Un guide pour 12 voyageurs, deux au-delà.', 'One guide per 12 travelers, two beyond that.'), $T('Des guides diplômés', 'Certified guides'), $T('Diplômés dans leur pays et formés chaque année aux premiers secours en milieu isolé.', 'Certified in their country and trained every year in wilderness first aid.')],
                    ['smartphone', $T('Communication', 'Communication'), $T('Une balise satellite par groupe.', 'One satellite beacon per group.'), $T('Joignables partout', 'Reachable anywhere'), $T('Le guide peut appeler les secours et notre équipe 24 h/24, même sans réseau.', 'The guide can reach rescue services and our team around the clock, even with no signal.')],
                    ['cloud-rain', $T('Météo', 'Weather'), $T('Un plan B pour chaque étape.', 'A plan B for every stage.'), $T('Itinéraires de repli', 'Fallback routes'), $T('Le guide adapte le programme au vent, à la neige ou aux crues : votre sécurité passe avant le sommet.', 'The guide adapts the plan to wind, snow or floods: your safety comes before the summit.')],
                    ['heart-pulse', $T('Assistance', 'Assistance'), $T('Assurance rapatriement exigée.', 'Evacuation insurance required.'), $T('Jamais seul', 'Never alone'), $T('Notre équipe d’astreinte organise rapatriement, soins et retour anticipé si besoin.', 'Our on-call team arranges evacuation, care and early return if needed.')],
                ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Vos questions avant de partir', 'Your questions before you go'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Comment savoir si j’ai le niveau ?', 'How do I know if I am fit enough?'), $T('Si vous marchez 4 heures avec un sac de 6 kg sans difficulté, les niveaux 1 à 3 sont pour vous. En cas de doute, un conseiller vous appelle.', 'If you can walk 4 hours with a 13 lb pack without trouble, levels 1 to 3 are for you. If in doubt, an adviser will call you.')],
                    [$T('Faut-il porter ses bagages ?', 'Do I carry my luggage?'), $T('Non : vous portez un sac de journée, vos affaires suivent par véhicule, mules ou porteurs payés équitablement.', 'No: you carry a daypack, your bags follow by vehicle, mules or fairly paid porters.')],
                    [$T('Et si je ne peux pas suivre ?', 'What if I can’t keep up?'), $T('Le guide adapte le rythme, et une variante plus courte existe sur la plupart des étapes.', 'The guide adjusts the pace, and a shorter option exists on most stages.')],
                    [$T('Quelle assurance prendre ?', 'Which insurance do I need?'), $T('Une assurance assistance et rapatriement couvrant l’activité et l’altitude est obligatoire ; l’annulation est conseillée.', 'Assistance and evacuation insurance covering the activity and altitude is mandatory; cancellation cover is recommended.')],
                    [$T('Peut-on partir seul ?', 'Can I travel solo?'), $T('Oui, c’est le cas d’un voyageur sur deux. Nous proposons le partage de chambre pour éviter le supplément.', 'Yes, half of our travelers do. We offer room sharing to avoid the single supplement.')],
                    [$T('À partir de quel âge ?', 'What is the minimum age?'), $T('8 ans pour le niveau 1, 12 ans pour le niveau 2, 16 ans au-delà, accompagné d’un adulte.', '8 for level 1, 12 for level 2, 16 beyond, with an adult.')],
                ]]),
            ]];

        $pages[] = ['key' => 'departures', 'slug' => $u('departs', 'departures'), 'title' => $T('Départs', 'Departures'),
            'description' => $T('Calendrier des prochains départs garantis : dates, places restantes et prix de chaque voyage d’aventure. Réservez avant que le groupe soit complet.', 'Calendar of upcoming guaranteed departures: dates, spots left and price for each adventure trip. Book before the group fills up.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Calendrier', 'Calendar'), 'title' => $T('Prochains départs', 'Upcoming departures'), 'intro' => $T('Départ garanti dès quatre inscrits. Les places restantes sont mises à jour chaque jour.', 'Guaranteed from four travelers. Spots left are updated daily.')]),
                M::table($theme, ['rows' => [
                    [$T('Voyage', 'Trip'), $T('Dates', 'Dates'), $T('Niveau', 'Level'), $T('Places', 'Spots'), $T('Prix', 'Price')],
                    [$all['islande'][2], $T('Du 12 au 19 juillet', 'July 12 – 19'), '3/5', $T('4 places', '4 spots'), $T('2 690 €', '$2,890')],
                    [$all['norvege'][2], $T('Du 19 au 25 juillet', 'July 19 – 25'), '2/5', $T('Complet', 'Full'), $T('2 190 €', '$2,390')],
                    [$all['dolomites'][2], $T('Du 2 au 8 août', 'August 2 – 8'), '3/5', $T('6 places', '6 spots'), $T('1 890 €', '$2,050')],
                    [$all['croatie'][2], $T('Du 9 au 16 août', 'August 9 – 16'), '1/5', $T('3 places', '3 spots'), $T('1 390 €', '$1,490')],
                    [$all['annapurna'][2], $T('Du 18 au 31 octobre', 'October 18 – 31'), '4/5', $T('7 places', '7 spots'), $T('2 490 €', '$2,690')],
                    [$all['wadirum'][2], $T('Du 1er au 8 novembre', 'November 1 – 8'), '2/5', $T('9 places', '9 spots'), $T('1 590 €', '$1,690')],
                    [$all['patagonie'][2], $T('Du 8 au 17 novembre', 'November 8 – 17'), '3/5', $T('5 places', '5 spots'), $T('3 490 €', '$3,790')],
                ], 'note' => $T('Prix par personne en chambre ou tente partagée, hors vols internationaux.', 'Price per person in a shared room or tent, excluding international flights.')]),
                L::countdown($theme, ['eyebrow' => $T('Bientôt complet', 'Filling up'), 'title' => $T('Prochain départ : le Laugavegur, en Islande', 'Next departure: Iceland’s Laugavegur trail'), 'text' => $T('Plus que quatre places. Les inscriptions ferment dix jours avant le départ.', 'Only four spots left. Booking closes ten days before departure.'),
                    'date' => L::soon(45), 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('minutes', 'minutes'), $T('secondes', 'seconds')], 'expired' => $T('Le groupe est en route !', 'The group is on the trail!'),
                    'buttons' => [[$T('Réserver ma place', 'Book my spot'), $contact]]]),
                B::cta($theme, ['title' => $T('Aucune date ne vous convient ?', 'None of the dates work?'), 'text' => $T('Dites-nous quand vous êtes libres : nous ouvrons un nouveau départ dès quatre voyageurs.', 'Tell us when you are free: we open a new departure from four travelers.'),
                    'buttons' => [[$T('Proposer mes dates', 'Suggest my dates'), $contact, 'accent'], [$T('Voir les niveaux', 'See the levels'), $levels, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'guides', 'slug' => $u('nos-guides', 'our-guides'), 'title' => $T('Nos guides', 'Our guides'),
            'description' => $T('Rencontrez nos guides locaux : montagne, vélo, kayak et désert. Diplômés, formés aux premiers secours et payés équitablement, ils font nos voyages.', 'Meet our local guides: mountain, cycling, kayak and desert. Certified, trained in first aid and fairly paid, they make our trips what they are.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Les guides', 'The guides'), 'title' => $T('Ceux qui ouvrent la voie', 'The people who lead the way'), 'intro' => $T('Ils vivent là où nous vous emmenons, et ce sont eux qui dessinent nos itinéraires.', 'They live where we take you, and they are the ones who design our routes.')]),
                B::team($theme, ['items' => [
                    ['[Prénom Nom]', $T('Guide de montagne, Patagonie', 'Mountain guide, Patagonia'), 'voyage-aventure-equipe-1'],
                    ['[Prénom Nom]', $T('Moniteur de kayak de mer, Norvège', 'Sea kayak instructor, Norway'), 'voyage-aventure-equipe-2'],
                    ['[Prénom Nom]', $T('Guide du désert, Wadi Rum', 'Desert guide, Wadi Rum'), 'voyage-aventure-equipe-3'],
                    ['[Prénom Nom]', $T('Guide cycliste, Dolomites', 'Cycling guide, Dolomites'), 'voyage-aventure-equipe-4'],
                ]]),
                L::statement($theme, ['eyebrow' => $T('Notre engagement', 'Our commitment'), 'bg' => 'dark', 'text' => $T('« Un bon guide ne vous montre pas seulement le chemin : il vous fait entrer chez les gens qui y vivent. »', '“A good guide doesn’t just show you the way: they bring you into the homes of the people who live there.”'), 'source' => $T('[Prénom Nom], fondatrice', '[Prénom Nom], founder'),
                    'buttons' => [[$T('Partir avec eux', 'Travel with them'), $trips]]]),
                L::overlap($theme, [
                    'photo' => ['voyage-aventure-guides-formation', 'heart-pulse', $T('Guides s’entraînant aux premiers secours avec une civière en montagne', 'Guides practicing first aid with a stretcher in the mountains')],
                    'eyebrow' => $T('Formation', 'Training'), 'title' => $T('Une semaine de formation chaque printemps', 'A training week every spring'),
                    'html' => $T('Nos guides se retrouvent chaque année pour réviser les premiers secours en milieu isolé, la lecture de la météo et l’accueil des voyageurs.', 'Every year our guides meet to refresh wilderness first aid, weather reading and how they welcome travelers.'),
                    'bullets' => [$T('Rémunération au-dessus des usages locaux', 'Pay above local standards'), $T('Assurance et équipement fournis', 'Insurance and gear provided'), $T('Porteurs limités à 20 kg', 'Porter loads capped at 44 lb')],
                ]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => $u('carnet-de-route', 'trail-journal'), 'title' => $T('Carnet de route', 'Trail journal'),
            'description' => $T('Le carnet de route : récits de voyage, conseils d’entraînement, choix de l’équipement et préparation à l’altitude, écrits par nos guides et voyageurs.', 'The trail journal: trip stories, training tips, gear advice and altitude preparation, written by our guides and travelers.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Carnet de route', 'Trail journal'), 'title' => $T('Récits et conseils du terrain', 'Stories and advice from the field'), 'intro' => $T('Ce que nos guides répondent le plus souvent, et ce que nos voyageurs ont rapporté.', 'What our guides are asked most often, and what our travelers brought back.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Par thème', 'By topic')]),
                C::newsletter($theme, ['title' => $T('Le carnet, une fois par mois', 'The journal, once a month'), 'text' => $T('Un récit, un conseil et les places de dernière minute.', 'One story, one tip and the last-minute spots.'), 'button' => $T('Je m’abonne', 'Subscribe'), 'name' => false, 'layout' => 'inline', 'tone' => 'light']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Demandez un devis pour un voyage d’aventure : destination, dates, nombre de voyageurs, niveau et budget. Réponse d’un conseiller sous 48 heures.', 'Request a quote for an adventure trip: destination, dates, number of travelers, level and budget. An adviser replies within 48 hours.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Parlons de votre prochaine aventure', 'Let’s talk about your next adventure'), 'intro' => $T('Un conseiller qui a fait le voyage vous répond sous 48 heures.', 'An adviser who has done the trip answers within 48 hours.')]),
                C::form($theme, ['eyebrow' => $T('Devis gratuit', 'Free quote'), 'title' => $T('Votre demande de devis', 'Your quote request'), 'intro' => $T('Plus vous êtes précis, plus notre proposition le sera.', 'The more precise you are, the more precise our proposal.'),
                    'bullets' => [$T('Réponse sous 48 heures', 'Answer within 48 hours'), $T('Sans engagement', 'No obligation'), $T('Paiement par carte bancaire, virement ou paiement mobile', 'Pay by card, bank transfer or mobile payment')],
                    'name' => $T('Demande de devis', 'Quote request'), 'button' => $T('Envoyer ma demande', 'Send my request'), 'success' => $T('Merci ! Un conseiller vous répond sous 48 heures.', 'Thank you! An adviser will reply within 48 hours.'),
                    'fields' => [
                        ['select', $T('Destination', 'Destination'), 'destination', true, '50', [...array_map(fn ($t) => $t[2], array_values($all)), $T('Autre idée', 'Something else')]],
                        ['text', $T('Dates souhaitées', 'Preferred dates'), 'dates', false, '50', null, $T('Ex. : deuxième quinzaine d’août', 'E.g. late August')],
                        ['number', $T('Nombre de voyageurs', 'Number of travelers'), 'voyageurs', true, '33'],
                        ['select', $T('Niveau', 'Level'), 'niveau', false, '33', ['1/5', '2/5', '3/5', '4/5', '5/5', $T('Je ne sais pas', 'Not sure')]],
                        ['select', $T('Budget par personne', 'Budget per person'), 'budget', false, '33', [$T('Moins de 1 500 €', 'Under $1,500'), $T('1 500 – 2 500 €', '$1,500 – $2,500'), $T('2 500 – 4 000 €', '$2,500 – $4,000'), $T('Plus de 4 000 €', 'Over $4,000')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['textarea', $T('Votre projet', 'Your plans'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ma demande.', 'I agree to be contacted about my request.'), 'consentement', true],
                    ]]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Par téléphone, par e-mail ou autour d’un café à l’agence.', 'By phone, by email or over coffee at our office.'), 'items' => $contactItems, 'social' => ['instagram', 'youtube', 'facebook', 'whatsapp'], 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('L’agence', 'Our office'), 'title' => $T('Passez nous voir', 'Come and see us'), 'bg' => 'light',
                    'photo' => ['voyage-aventure-agence', 'map', $T('Grande carte du monde au mur d’une agence de voyages avec sacs à dos', 'Large world map on the wall of a travel office with backpacks')],
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h 30 – 18 h 30', '9:30 am – 6:30 pm')], [$T('Samedi', 'Saturday'), $T('10 h – 16 h', '10 am – 4 pm'), true], [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')]],
                    'items' => [['video', $T('Rendez-vous en visio sur demande', 'Video calls on request')], ['phone', $T('Assistance voyageurs 24 h/24 pendant le voyage', '24/7 assistance while you travel')]]]),
            ]];

        $blog = [
            'base' => $u('carnet-de-route', 'trail-journal'),
            'title' => $T('Carnet de route', 'Trail journal'),
            'categories' => [
                'preparation' => [$T('Préparation', 'Preparation'), $T('Entraînement, santé et altitude.', 'Training, health and altitude.')],
                'equipement' => [$T('Équipement', 'Gear'), $T('Bien choisir et alléger son sac.', 'Choosing and lightening your pack.')],
                'recits' => [$T('Récits', 'Stories'), $T('Nos voyageurs racontent.', 'Our travelers tell their stories.')],
            ],
            'posts' => [
                ['key' => 'entrainement', 'slug' => $u('s-entrainer-pour-un-trek', 'training-for-a-trek'), 'category' => 'preparation', 'tags' => [$T('Entraînement', 'Training')],
                    'title' => $T('S’entraîner pour un trek en huit semaines', 'Training for a trek in eight weeks'),
                    'excerpt' => $T('Marche, escaliers et sorties longues : le plan que nos guides donnent à leurs voyageurs.', 'Walking, stairs and long outings: the plan our guides give their travelers.'),
                    'photo' => ['voyage-aventure-article-entrainement', 'activity', $T('Randonneuse montant un sentier raide avec des bâtons', 'Woman hiking up a steep trail with poles')],
                    'heading' => $T('La régularité avant l’intensité', 'Consistency before intensity'),
                    'body' => [
                        $T('Commencez par trois sorties d’une heure par semaine, puis allongez une sortie chaque week-end jusqu’à cinq heures.', 'Start with three one-hour outings a week, then lengthen one outing each weekend up to five hours.'),
                        $T('Les escaliers remplacent très bien les montées : vingt minutes avec un sac chargé, deux fois par semaine.', 'Stairs are a great stand-in for climbs: twenty minutes with a loaded pack, twice a week.'),
                        $T('Les deux dernières semaines, réduisez le volume : on arrive reposé, pas épuisé.', 'In the last two weeks, cut back: arrive rested, not worn out.'),
                    ]],
                ['key' => 'sac', 'slug' => $u('un-sac-de-sept-kilos', 'a-seven-kilo-pack'), 'category' => 'equipement', 'tags' => [$T('Sac à dos', 'Backpack')],
                    'title' => $T('Un sac de journée sous les 7 kilos', 'A daypack under 15 pounds'),
                    'excerpt' => $T('Couches, eau, en-cas, trousse : ce qui mérite sa place et ce qui reste au gîte.', 'Layers, water, snacks, first-aid kit: what earns its place and what stays at the lodge.'),
                    'photo' => ['voyage-aventure-article-sac', 'backpack', $T('Équipement de randonnée étalé au sol à côté d’un sac à dos', 'Hiking gear laid out on the ground next to a backpack')],
                    'quote' => $T('« Chaque gramme compte au troisième jour, pas au premier. »', '“Every ounce counts on day three, not day one.”'),
                    'body' => [
                        $T('Le système des trois couches suffit presque partout : un haut respirant, une polaire et une veste imperméable.', 'The three-layer system works almost everywhere: a breathable base, a fleece and a waterproof shell.'),
                        $T('Deux litres d’eau, des en-cas salés et sucrés, une lampe frontale et une petite trousse personnelle.', 'Two liters of water, salty and sweet snacks, a headlamp and a small personal kit.'),
                        $T('Le reste voyage dans le grand sac, porté par le véhicule ou les mules.', 'Everything else goes in the main bag, carried by the vehicle or the mules.'),
                    ]],
                ['key' => 'patagonie', 'slug' => $u('dix-jours-en-patagonie', 'ten-days-in-patagonia'), 'category' => 'recits', 'tags' => [$T('Patagonie', 'Patagonia')],
                    'title' => $T('Dix jours de vent en Patagonie', 'Ten windy days in Patagonia'),
                    'excerpt' => $T('Une voyageuse raconte le circuit W, ses rafales, ses glaciers et ses soirées au refuge.', 'A traveler recounts the W circuit, its gusts, its glaciers and its evenings at the hut.'),
                    'photo' => ['voyage-aventure-article-patagonie', 'mountain', $T('Lac turquoise et sommets dentelés sous un ciel nuageux en Patagonie', 'Turquoise lake and jagged peaks under a cloudy sky in Patagonia')],
                    'heading' => $T('Le jour où le vent a tout changé', 'The day the wind changed everything'),
                    'body' => [
                        $T('Le cinquième jour, les rafales nous ont obligés à redescendre. Notre guide avait déjà une variante en tête.', 'On day five, the gusts forced us back down. Our guide already had another route in mind.'),
                        $T('Nous avons vu le glacier Grey sous un soleil inattendu, avec des icebergs d’un bleu que je n’oublierai pas.', 'We saw Grey Glacier under unexpected sunshine, with icebergs of a blue I will never forget.'),
                        $T('Le soir, au refuge, les douze inconnus du premier jour étaient devenus une bande d’amis.', 'In the evening at the hut, the twelve strangers of day one had become a group of friends.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Voyages', 'Trips'), 'url' => $trips],
                    ['label' => $T('Départs', 'Departures'), 'url' => $departures],
                    ['label' => $T('Niveaux', 'Levels'), 'url' => $levels],
                    ['label' => $T('Guides', 'Guides'), 'url' => $guides],
                    ['label' => $T('Carnet de route', 'Journal'), 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Demander un devis', 'Get a quote'),
                'cta_url' => $contact,
                'announcement' => [$T('Dernières places', 'Last spots'), $T('Islande, Laugavegur : quatre places au départ de juillet.', 'Iceland, Laugavegur trail: four spots left for July.'), $T('Voir les départs', 'See departures'), $departures],
                'footer_text' => $T('Voyages d’aventure en petits groupes avec des guides locaux : trek, vélo, kayak, désert et raquettes. Voyages et prix présentés à titre d’exemple.', 'Small-group adventure travel with local guides: trekking, cycling, kayaking, desert and snowshoe trips. Trips and prices shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Exemple d’itinéraire', 'Sample itinerary'), 'url' => $trek],
                    ['label' => $T('Niveaux et sécurité', 'Levels and safety'), 'url' => $levels],
                    ['label' => $T('Nos guides', 'Our guides'), 'url' => $guides],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
