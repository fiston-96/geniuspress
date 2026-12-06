<?php

/*
 * Pack « Office de tourisme » (secteur Tourisme et voyages) : 8 pages, en français et en anglais.
 * Guide d'une destination (ville côtière avec vieille ville et arrière-pays), appelée « [Destination] ».
 * Structure propre : accueil en mosaïque de photos légendées, accordéon d'images « Que faire »,
 * points d'intérêt sur une vue aérienne, saisons en onglets, agenda, carrousel des hébergements,
 * magazine ; galerie filtrable et bandes bord à bord, idées d'itinéraires et week-end en frise,
 * hébergements et carte des spécialités, infos pratiques en bento, brochures PDF à télécharger.
 * Lieux, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Tourisme et voyages', 'en' => 'Travel and tourism'],
        'icon' => 'map',
        'keywords' => ['office de tourisme', 'destination', 'que faire', 'visiter', 'vieille ville', 'plages', 'randonnée', 'agenda', 'hébergement', 'tourist office', 'visitor guide', 'things to do', 'destination marketing', 'where to stay', 'events calendar', 'city guide'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $todo = $u('/a-voir-a-faire', '/things-to-do');
        $itineraries = $u('/itineraires', '/itineraries');
        $stay = $u('/dormir-et-manger', '/stay-and-eat');
        $events = $u('/agenda', '/events');
        $info = $u('/infos-pratiques', '/plan-your-visit');
        $magazine = '/magazine';
        $contact = '/contact';
        $D = '[Destination]';

        $ph = [
            'accueil' => ['voyage-destination-accueil', 'landmark', $T('Vieille ville aux toits de tuiles dominant un petit port de pêche au coucher du soleil', 'Old town with tiled roofs overlooking a small fishing harbor at sunset')],
            'plage' => ['voyage-destination-plage', 'waves', $T('Crique de sable clair et eau turquoise entre deux pointes rocheuses', 'Cove with pale sand and turquoise water between two rocky points')],
            'ruelles' => ['voyage-destination-ruelles', 'landmark', $T('Ruelle pavée et fleurie de la vieille ville avec escaliers en pierre', 'Flower-lined cobbled lane in the old town with stone steps')],
            'arriere-pays' => ['voyage-destination-arriere-pays', 'mountain', $T('Randonneurs sur un sentier de collines dominant la mer', 'Hikers on a hillside trail overlooking the sea')],
            'marche' => ['voyage-destination-marche', 'store', $T('Étals de fruits et légumes colorés sur un marché couvert', 'Colorful fruit and vegetable stalls at a covered market')],
            'gastronomie' => ['voyage-destination-gastronomie', 'utensils', $T('Plateau de fruits de mer et verres de vin blanc sur une terrasse au bord de l’eau', 'Seafood platter and glasses of white wine on a waterfront terrace')],
            'festival' => ['voyage-destination-festival', 'party-popper', $T('Foule et guirlandes lumineuses lors d’une fête de rue en soirée', 'Crowd and string lights at an evening street festival')],
            'port' => ['voyage-destination-port', 'waves', $T('Barques de pêche colorées amarrées dans un petit port', 'Colorful fishing boats moored in a small harbor')],
            'kayak' => ['voyage-destination-kayak', 'waves', $T('Kayakistes longeant des falaises calcaires au-dessus d’une eau claire', 'Kayakers paddling along limestone cliffs above clear water')],
            'musee' => ['voyage-destination-musee', 'landmark', $T('Salle voûtée d’un musée d’histoire avec vitrines éclairées', 'Vaulted room of a history museum with lit display cases')],
            'belvedere' => ['voyage-destination-belvedere', 'eye', $T('Point de vue panoramique sur la baie depuis une colline boisée', 'Panoramic viewpoint over the bay from a wooded hill')],
            'vignoble' => ['voyage-destination-vignoble', 'leaf', $T('Rangs de vigne sur une colline au soleil couchant avec un mas en pierre', 'Vineyard rows on a hillside at sunset with a stone farmhouse')],
        ];
        $staysAll = [
            ['voyage-destination-hotel-remparts', 'hotel', $T('Hôtel des Remparts', 'Ramparts Hotel'), $T('Vieille ville', 'Old town'), $T('Dès 129 € / nuit', 'From $139 / night'), [['bed', $T('18 chambres', '18 rooms')], ['star', '4,8/5']], $contact, $T('Dans les remparts, vue sur le port', 'Inside the walls, harbor views')],
            ['voyage-destination-chambres-hotes', 'house', $T('Chambres d’hôtes La Treille', 'La Treille guesthouse'), $T('Coup de cœur', 'Local favorite'), $T('Dès 89 € / nuit', 'From $95 / night'), [['bed', $T('5 chambres', '5 rooms')], ['coffee', $T('Petit-déjeuner maison', 'Homemade breakfast')]], $contact, $T('Village de l’arrière-pays, à 10 min', 'Hill village, 10 min away')],
            ['voyage-destination-camping-pins', 'tent', $T('Camping des Pins', 'Pine Grove Campground'), $T('Famille', 'Family'), $T('Dès 32 € / nuit', 'From $35 / night'), [['tent', $T('120 emplacements', '120 pitches')], ['waves', $T('Plage à 300 m', 'Beach 300 m away')]], $contact, $T('Pinède au bord de la plage', 'Pine grove by the beach')],
            ['voyage-destination-gite-vignes', 'leaf', $T('Gîte au milieu des vignes', 'Cottage among the vines'), $T('Calme', 'Quiet'), $T('Dès 640 € / semaine', 'From $690 / week'), [['users', $T('6 personnes', 'Sleeps 6')], ['sun', $T('Piscine', 'Pool')]], $contact, $T('Domaine viticole, à 15 min', 'Wine estate, 15 min away')],
            ['voyage-destination-residence-plage', 'building', $T('Résidence Front de mer', 'Seafront Residence'), $T('Vue mer', 'Sea view'), $T('Dès 98 € / nuit', 'From $105 / night'), [['bed', $T('Studios et T2', 'Studios and 1-bed')], ['car', $T('Parking', 'Parking')]], $contact, $T('Promenade de la plage', 'Beach promenade')],
            ['voyage-destination-auberge-port', 'users', $T('Auberge du Port', 'Harbor Hostel'), $T('Petit budget', 'Budget'), $T('Dès 28 € / nuit', 'From $30 / night'), [['bed', $T('Dortoirs et chambres', 'Dorms and rooms')], ['bike', $T('Location de vélos', 'Bike rental')]], $contact, $T('Quai des pêcheurs', 'Fishermen’s quay')],
        ];
        $agenda = [
            [$T('Fête de la mer et des pêcheurs', 'Sea and Fishermen’s Festival'), $T('Du 20 au 22 juin', 'June 20 – 22'), $T('Vieux port · bénédiction des bateaux, joutes, sardinade', 'Old harbor · boat blessing, water jousting, sardine grill')],
            [$T('Festival de jazz des Remparts', 'Ramparts Jazz Festival'), $T('Du 17 au 26 juillet', 'July 17 – 26'), $T('Théâtre de verdure · 12 concerts en plein air', 'Open-air theater · 12 outdoor concerts')],
            [$T('Nuit des étoiles au belvédère', 'Stargazing night at the lookout'), $T('Samedi 9 août', 'Saturday, August 9'), $T('Belvédère · observation guidée, gratuit', 'Lookout · guided observation, free')],
            [$T('Vendanges en fête', 'Harvest Festival'), $T('Dernier week-end de septembre', 'Last weekend of September'), $T('Domaines de l’arrière-pays · portes ouvertes', 'Hill-country estates · open days')],
            [$T('Salon des métiers d’art', 'Arts and Crafts Fair'), $T('Du 1er au 3 novembre', 'November 1 – 3'), $T('Halle aux grains · 60 artisans', 'Grain hall · 60 makers')],
            [$T('Marché de Noël', 'Christmas Market'), $T('Les week-ends de décembre', 'December weekends'), $T('Place de la Halle · chalets et patinoire', 'Market square · stalls and ice rink')],
        ];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Office de tourisme de '.$D.' : plages, vieille ville, randonnées dans l’arrière-pays, gastronomie, agenda des festivals, hébergements et infos pratiques.', 'Official visitor guide to '.$D.': beaches, old town, hill-country hikes, food, festival calendar, places to stay and practical information.'),
            'sections' => [
                L::mosaicHero($theme, [
                    'eyebrow' => $T('Office de tourisme de '.$D, $D.' visitor guide'),
                    'title' => $T('Entre mer, ruelles et collines', 'Sea, lanes and hills'),
                    'text' => $T('Une vieille ville fortifiée, un port de pêche toujours actif, des criques à dix minutes et des villages perchés au milieu des vignes : bienvenue à '.$D.'.', 'A walled old town, a working fishing harbor, coves ten minutes away and hilltop villages among the vineyards: welcome to '.$D.'.'),
                    'buttons' => [[$T('À voir et à faire', 'Things to do'), $todo], [$T('Préparer mon séjour', 'Plan my visit'), $info]],
                    'photos' => [
                        [...$ph['accueil'], $T('Le vieux port', 'Old harbor')],
                        [...$ph['plage'], $T('Plages', 'Beaches')],
                        [...$ph['ruelles'], $T('Vieille ville', 'Old town')],
                        [...$ph['arriere-pays'], $T('Arrière-pays', 'Hill country')],
                        [...$ph['marche'], $T('Marché', 'Market')],
                    ],
                ]),
                L::accordion($theme, ['eyebrow' => $T('Idées de visite', 'Ideas'), 'title' => $T('Que faire', 'What to do'), 'tag' => 'h2', 'bg' => 'light',
                    'text' => $T('Cinq façons de découvrir '.$D.', à combiner selon la saison et vos envies.', 'Five ways to discover '.$D.', to mix and match by season and mood.'),
                    'buttons' => [[$T('Tout voir', 'See everything'), $todo]],
                    'items' => [
                        [...$ph['plage'], $T('Plages', 'Beaches'), $T('Douze criques et deux grandes plages surveillées, dont une accessible en fauteuil.', 'Twelve coves and two large lifeguarded beaches, one of them wheelchair accessible.'), $todo],
                        [...$ph['ruelles'], $T('Vieille ville', 'Old town'), $T('Remparts, chapelles, ateliers d’artisans et visites guidées tous les matins.', 'Ramparts, chapels, craft workshops and guided tours every morning.'), $todo],
                        [...$ph['arriere-pays'], $T('Randonnée', 'Hiking'), $T('140 km de sentiers balisés, du sentier côtier aux villages perchés.', '87 miles of marked trails, from the coastal path to hilltop villages.'), $itineraries],
                        [...$ph['gastronomie'], $T('Gastronomie', 'Food'), $T('Poisson du jour, huile d’olive, vins des coteaux et marché tous les matins.', 'Catch of the day, olive oil, hillside wines and a market every morning.'), $stay],
                        [...$ph['festival'], $T('Festivals', 'Festivals'), $T('Jazz sur les remparts, fête de la mer, vendanges : l’agenda est plein toute l’année.', 'Jazz on the ramparts, sea festival, grape harvest: the calendar is full all year.'), $events],
                    ]]),
                L::hotspots($theme, ['eyebrow' => $T('Plan', 'Map'), 'title' => $T($D.' vue du ciel', $D.' from above'), 'intro' => $T('Survolez la photo : chaque point vous dit quoi y faire et combien de temps prévoir.', 'Hover over the photo: each point tells you what to do there and how long to allow.'),
                    'photo' => ['voyage-destination-vue-aerienne', 'map', $T('Vue aérienne d’une ville côtière avec vieille ville, port, plages et collines de vignes', 'Aerial view of a coastal town with old town, harbor, beaches and vineyard hills')],
                    'spots' => [
                        [38, 44, $T('Vieille ville', 'Old town'), $T('Remparts et ruelles : 2 heures à pied, visite guidée à 10 h.', 'Ramparts and lanes: 2 hours on foot, guided tour at 10 am.')],
                        [52, 64, $T('Le port', 'Harbor'), $T('Retour des pêcheurs vers 7 h, criée ouverte au public le jeudi.', 'Fishing boats return around 7 am; fish auction open to the public on Thursdays.')],
                        [78, 72, $T('Les plages', 'Beaches'), $T('Sentier côtier de 6 km reliant les criques.', 'A 4-mile coastal path linking the coves.')],
                        [68, 22, $T('Les vignobles', 'Vineyards'), $T('Huit domaines ouverts à la dégustation, à vélo depuis le centre.', 'Eight estates open for tastings, reachable by bike from the center.')],
                        [16, 18, $T('Le belvédère', 'Lookout'), $T('Le plus beau coucher de soleil sur la baie, à 20 minutes de marche.', 'The best sunset over the bay, a 20-minute walk.')],
                    ],
                    'buttons' => [[$T('Idées d’itinéraires', 'Itinerary ideas'), $itineraries]]]),
                L::tabs($theme, ['eyebrow' => $T('Saisons', 'Seasons'), 'title' => $T('Quand venir ?', 'When to visit?'), 'intro' => $T('Chaque saison a ses plaisirs : à vous de choisir.', 'Every season has its pleasures: take your pick.'), 'bg' => 'light',
                    'photo' => ['voyage-destination-saisons', 'flower-2', $T('Sentier côtier bordé de fleurs sauvages au printemps au-dessus de la mer', 'Coastal path lined with wildflowers in spring above the sea')],
                    'items' => [
                        [$T('Printemps', 'Spring'), L::listHtml($T('Doux et fleuri, idéal pour marcher.', 'Mild and in bloom, ideal for walking.'), [[$T('Météo', 'Weather'), $T('17 à 23 °C', '63 to 73 °F')], [$T('À faire', 'Do'), $T('randonnée, villages perchés, marché aux fleurs', 'hiking, hill villages, flower market')], [$T('Bon à savoir', 'Good to know'), $T('hôtels à prix doux hors vacances scolaires', 'gentle hotel rates outside school breaks')]])],
                        [$T('Été', 'Summer'), L::listHtml($T('La saison des plages et des festivals.', 'Beach and festival season.'), [[$T('Météo', 'Weather'), $T('26 à 32 °C', '79 to 90 °F')], [$T('À faire', 'Do'), $T('baignade, kayak, jazz sur les remparts', 'swimming, kayaking, jazz on the ramparts')], [$T('Bon à savoir', 'Good to know'), $T('réservez l’hébergement tôt, navette gratuite vers les plages', 'book early; free beach shuttle')]])],
                        [$T('Automne', 'Fall'), L::listHtml($T('L’eau est encore chaude, les foules sont parties.', 'The water is still warm and the crowds are gone.'), [[$T('Météo', 'Weather'), $T('19 à 25 °C', '66 to 77 °F')], [$T('À faire', 'Do'), $T('vendanges, dégustations, sentier côtier', 'grape harvest, tastings, coastal path')], [$T('Bon à savoir', 'Good to know'), $T('les domaines ouvrent leurs chais le week-end', 'estates open their cellars on weekends')]])],
                        [$T('Hiver', 'Winter'), L::listHtml($T('Lumière d’hiver et vieille ville pour soi.', 'Winter light and the old town to yourself.'), [[$T('Météo', 'Weather'), $T('10 à 15 °C', '50 to 59 °F')], [$T('À faire', 'Do'), $T('musées, marché de Noël, cuisine de saison', 'museums, Christmas market, seasonal cooking')], [$T('Bon à savoir', 'Good to know'), $T('certains restaurants ferment en janvier', 'some restaurants close in January')]])],
                    ]]),
                B::events($theme, ['eyebrow' => $T('Agenda', 'Events'), 'title' => $T('À ne pas manquer', 'Don’t miss'), 'items' => array_slice($agenda, 0, 4)]),
                L::carousel($theme, ['eyebrow' => $T('Où dormir', 'Where to stay'), 'title' => $T('Hôtels, chambres d’hôtes et campings', 'Hotels, guesthouses and campgrounds'), 'intro' => $T('Des adresses classées et visitées par l’office de tourisme.', 'Rated places, all visited by the tourist office.'), 'bg' => 'light', 'ratio' => '4:3', 'per_view' => 3, 'items' => array_map(
                    fn ($s) => [$s[0], $s[1], $s[7], $s[2], $s[4], $stay], array_slice($staysAll, 0, 4))]),
                C::magazine($theme, ['eyebrow' => $T('Le magazine', 'Magazine'), 'title' => $T('Histoires de '.$D, 'Stories from '.$D), 'source' => 'latest', 'count' => 3, 'more' => $T('Lire', 'Read')]),
                C::newsletter($theme, ['eyebrow' => $T('Lettre d’information', 'Newsletter'), 'title' => $T('L’agenda de '.$D.' chaque mois', $D.'’s events every month'), 'text' => $T('Festivals, marchés, bons plans hors saison. Désinscription en un clic.', 'Festivals, markets and off-season deals. Unsubscribe in one click.'), 'button' => $T('Je m’inscris', 'Sign me up'), 'name' => false, 'layout' => 'inline', 'tone' => 'primary']),
            ]];

        $pages[] = ['key' => 'todo', 'slug' => $u('a-voir-a-faire', 'things-to-do'), 'title' => $T('À voir et à faire', 'Things to do'),
            'description' => $T('Que voir et que faire à '.$D.' : plages et criques, vieille ville et musées, randonnées, kayak, vignobles et fêtes. Toutes les idées de visite en images.', 'What to see and do in '.$D.': beaches and coves, old town and museums, hikes, kayaking, vineyards and festivals. All our ideas in pictures.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('À voir et à faire', 'Things to do'), 'title' => $T('Tout ce qu’on aime à '.$D, 'Everything we love about '.$D), 'intro' => $T('Filtrez par envie : mer, patrimoine, nature, saveurs ou fêtes.', 'Filter by mood: sea, heritage, nature, food or festivals.')]),
                C::gallery($theme, ['all' => $T('Tout', 'All'), 'captions' => true, 'cols' => 3, 'photos' => [
                    [...$ph['plage'], $T('Mer', 'Sea')],
                    [...$ph['ruelles'], $T('Patrimoine', 'Heritage')],
                    [...$ph['arriere-pays'], $T('Nature', 'Nature')],
                    [...$ph['gastronomie'], $T('Saveurs', 'Food')],
                    [...$ph['kayak'], $T('Mer', 'Sea')],
                    [...$ph['musee'], $T('Patrimoine', 'Heritage')],
                    [...$ph['festival'], $T('Fêtes', 'Festivals')],
                    [...$ph['belvedere'], $T('Nature', 'Nature')],
                    [...$ph['marche'], $T('Saveurs', 'Food')],
                    [...$ph['port'], $T('Mer', 'Sea')],
                    [...$ph['vignoble'], $T('Saveurs', 'Food')],
                ]]),
                L::strips($theme, ['eyebrow' => $T('Coups de cœur', 'Our favorites'), 'title' => $T('Trois expériences à vivre', 'Three experiences to try'), 'items' => [
                    [...$ph['port'], $T('À l’aube', 'At dawn'), $T('Le retour des pêcheurs', 'The fishing boats come home'), $T('Vers 7 heures, les barques rentrent au port. Le jeudi, la criée est ouverte au public : on achète le poisson directement au bateau.', 'Around 7 am the boats return to the harbor. On Thursdays the fish auction is open to the public: buy straight from the boat.'), $T('Voir l’agenda', 'See events'), $events],
                    [...$ph['vignoble'], $T('L’après-midi', 'In the afternoon'), $T('Les domaines à vélo', 'Wine estates by bike'), $T('Une boucle de 18 km, presque plate, relie quatre domaines de l’arrière-pays. Vélos électriques en location au port.', 'An almost flat 11-mile loop links four hill-country estates. E-bikes for rent at the harbor.'), $T('Itinéraires', 'Itineraries'), $itineraries],
                    [...$ph['belvedere'], $T('Au coucher du soleil', 'At sunset'), $T('Le belvédère', 'The lookout'), $T('Vingt minutes de montée depuis la vieille ville pour voir toute la baie s’embraser. Pensez à une lampe pour redescendre.', 'A 20-minute climb from the old town to watch the whole bay light up. Bring a flashlight for the way down.')],
                ], 'tones' => ['light', 'dark']]),
                L::reviews($theme, ['eyebrow' => $T('Avis des visiteurs', 'Visitor reviews'), 'title' => $T('Ils sont venus, ils reviennent', 'They came, they keep coming back'), 'score' => $T('4,8 / 5 · 2 140 avis', '4.8 / 5 · 2,140 reviews'), 'items' => [
                    [$T('La visite guidée de la vieille ville à 10 h vaut vraiment le détour : drôle et pleine d’anecdotes.', 'The 10 am old town tour is well worth it: funny and full of stories.'), '[Prénom Nom]', $T('Visiteuse en couple', 'Visiting as a couple')],
                    [$T('Venus en octobre : mer encore chaude, vendanges en cours et terrasses sans réservation.', 'We came in October: warm sea, harvest underway and no need to book terraces.'), '[Prénom Nom]', $T('En famille', 'Family visit')],
                    [$T('Le sentier côtier est superbe, et la navette nous a ramenés au centre en dix minutes.', 'The coastal path is stunning, and the shuttle brought us back to town in ten minutes.'), '[Prénom Nom]', $T('Randonneur', 'Hiker')],
                ]]),
            ]];

        $pages[] = ['key' => 'itineraries', 'slug' => $u('itineraires', 'itineraries'), 'title' => $T('Itinéraires', 'Itineraries'),
            'description' => $T('Idées d’itinéraires à '.$D.' : une journée en famille, deux jours gourmands, trois jours à pied dans l’arrière-pays, et un week-end heure par heure.', 'Itinerary ideas for '.$D.': a family day, two days for food lovers, three days hiking the hill country, and a weekend hour by hour.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Itinéraires', 'Itineraries'), 'title' => $T('Composez votre séjour', 'Build your stay'), 'intro' => $T('Des parcours testés par l’équipe de l’office, avec les temps de trajet réels.', 'Routes tested by the tourist office team, with real travel times.')]),
                L::numbered($theme, ['eyebrow' => $T('Trois idées', 'Three ideas'), 'title' => $T('Selon le temps dont vous disposez', 'Depending on how much time you have'), 'items' => [
                    [$T('Une journée en famille', 'A family day'), $T('Visite ludique des remparts avec livret-jeu, pique-nique à la plage surveillée, glace sur le port et petit train jusqu’au belvédère.', 'Rampart tour with a kids’ activity booklet, picnic at the lifeguarded beach, ice cream on the harbor and the little train to the lookout.')],
                    [$T('Deux jours gourmands', 'Two days for food lovers'), $T('Marché du matin, cours de cuisine du poisson, dégustation dans deux domaines, dîner à la table du port.', 'Morning market, seafood cooking class, tastings at two estates, dinner at the harbor restaurant.')],
                    [$T('Trois jours à pied', 'Three days on foot'), $T('Le sentier des villages perchés en trois étapes de 12 à 16 km, bagages transportés de gîte en gîte.', 'The hill-village trail in three stages of 7 to 10 miles, luggage carried from inn to inn.')],
                ]]),
                M::timeline($theme, ['eyebrow' => $T('Pas à pas', 'Step by step'), 'title' => $T('Un week-end à '.$D, 'A weekend in '.$D), 'bg' => 'light', 'items' => [
                    [$T('Samedi, 9 h', 'Saturday, 9 am'), $T('Marché et café', 'Market and coffee'), $T('Les halles ouvrent tôt : fruits, fromages et pain de la boulangerie d’en face.', 'The market hall opens early: fruit, cheese and bread from the bakery across the street.')],
                    [$T('Samedi, 10 h', 'Saturday, 10 am'), $T('Visite guidée de la vieille ville', 'Old town guided tour'), $T('Remparts, chapelles et ateliers d’artisans en 1 h 30.', 'Ramparts, chapels and craft workshops in 90 minutes.')],
                    [$T('Samedi, 13 h', 'Saturday, 1 pm'), $T('Déjeuner sur le port', 'Lunch on the harbor'), $T('Poisson du jour grillé et vin blanc des coteaux.', 'Grilled catch of the day and white wine from the hills.')],
                    [$T('Samedi, 15 h', 'Saturday, 3 pm'), $T('Criques et baignade', 'Coves and swimming'), $T('Sentier côtier jusqu’à la deuxième crique, retour en navette.', 'Coastal path to the second cove, shuttle back.')],
                    [$T('Samedi, 20 h', 'Saturday, 8 pm'), $T('Coucher de soleil au belvédère', 'Sunset at the lookout'), $T('Puis dîner dans une ruelle de la vieille ville.', 'Then dinner in an old town lane.')],
                    [$T('Dimanche, 10 h', 'Sunday, 10 am'), $T('Vélo dans les vignes', 'Cycling the vineyards'), $T('Boucle de 18 km et dégustation dans un domaine.', '11-mile loop and a tasting at an estate.')],
                    [$T('Dimanche, 16 h', 'Sunday, 4 pm'), $T('Musée et dernier verre', 'Museum and a last drink'), $T('Le musée d’histoire maritime, puis une terrasse face à la mer.', 'The maritime history museum, then a terrace facing the sea.')],
                ]]),
                B::cta($theme, ['title' => $T('Besoin d’un itinéraire sur mesure ?', 'Need a custom itinerary?'), 'text' => $T('Dites-nous vos dates et vos envies : un conseiller de l’office vous répond gratuitement.', 'Tell us your dates and interests: a tourist office adviser replies free of charge.'),
                    'buttons' => [[$T('Écrire à l’office', 'Write to us'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'stay', 'slug' => $u('dormir-et-manger', 'stay-and-eat'), 'title' => $T('Dormir et manger', 'Stay and eat'),
            'description' => $T('Hôtels, chambres d’hôtes, campings et gîtes à '.$D.', avec prix indicatifs, puis les spécialités à goûter et les restaurants recommandés par l’office.', 'Hotels, guesthouses, campgrounds and cottages in '.$D.' with sample prices, plus local specialties and restaurants recommended by the tourist office.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Dormir et manger', 'Stay and eat'), 'title' => $T('Bonnes adresses de '.$D, 'Where to stay and eat in '.$D), 'intro' => $T('Des établissements visités par notre équipe et engagés dans la charte d’accueil de la destination.', 'Places visited by our team and committed to the destination’s welcome charter.')]),
                L::listings($theme, ['eyebrow' => $T('Hébergements', 'Places to stay'), 'title' => $T('Pour tous les budgets', 'For every budget'), 'more' => $T('Disponibilités', 'Check availability'), 'items' => $staysAll]),
                L::priceList($theme, ['eyebrow' => $T('À table', 'At the table'), 'title' => $T('Spécialités et bonnes tables', 'Specialties and good tables'), 'groups' => [
                    [$T('Spécialités à goûter', 'Specialties to try'), [
                        [$T('Soupe de poissons de roche', 'Rockfish soup'), $T('12 €', '$13'), $T('avec croûtons et rouille, sur le port', 'with croutons and garlic sauce, on the harbor'), $T('Incontournable', 'Must try')],
                        [$T('Sardines grillées', 'Grilled sardines'), $T('14 €', '$15'), $T('pêchées le matin même', 'caught the same morning')],
                        [$T('Tarte aux herbes des collines', 'Hill herb tart'), $T('6 €', '$7'), $T('à la boulangerie de la place', 'at the bakery on the square')],
                        [$T('Huile d’olive du moulin', 'Olive oil from the mill'), $T('18 € le litre', '$20 a liter'), $T('pressée en novembre', 'pressed in November')],
                    ]],
                    [$T('Nos tables', 'Our tables'), [
                        [$T('La Table du Port', 'Harbor Table'), $T('Menu 34 €', 'Set menu $36'), $T('poisson du jour face aux barques', 'catch of the day facing the boats'), $T('Vue mer', 'Sea view')],
                        [$T('L’Échoppe des Remparts', 'Ramparts Bistro'), $T('Menu 24 €', 'Set menu $26'), $T('cuisine de marché dans la vieille ville', 'market cooking in the old town')],
                        [$T('Le Mas des Vignes', 'Vineyard Farmhouse'), $T('Menu 42 €', 'Set menu $45'), $T('produits du domaine et vins des coteaux', 'estate produce and hillside wines')],
                        [$T('Glacier de la Plage', 'Beach Ice Cream'), $T('Dès 3 €', 'From $3'), $T('glaces artisanales, ouvert d’avril à octobre', 'artisan ice cream, open April to October')],
                    ]],
                ]]),
                L::overlap($theme, ['reverse' => true,
                    'photo' => ['voyage-destination-restaurant-terrasse', 'utensils', $T('Terrasse de restaurant avec tables dressées dans une ruelle éclairée le soir', 'Restaurant terrace with set tables in a lamp-lit lane at night')],
                    'eyebrow' => $T('Charte d’accueil', 'Welcome charter'), 'title' => $T('Des adresses qui s’engagent', 'Places that make a promise'),
                    'html' => $T('Les établissements signataires servent des produits locaux, affichent leurs prix clairement et accueillent les visiteurs en plusieurs langues.', 'Member businesses serve local produce, display clear prices and welcome visitors in several languages.'),
                    'bullets' => [$T('Produits de la mer et des collines', 'Produce from the sea and the hills'), $T('Menus enfants et options végétariennes', 'Kids’ menus and vegetarian options'), $T('Accueil en français, anglais et espagnol', 'Service in English, French and Spanish')],
                    'buttons' => [[$T('Proposer une adresse', 'Suggest a place'), $contact]],
                ]),
            ]];

        $pages[] = ['key' => 'events', 'slug' => $u('agenda', 'events'), 'title' => $T('Agenda', 'Events'),
            'description' => $T('Agenda de '.$D.' : festival de jazz des Remparts, fête de la mer, vendanges, marchés hebdomadaires et marché de Noël. Dates, lieux et programme.', 'Events in '.$D.': Ramparts Jazz Festival, sea festival, grape harvest, weekly markets and Christmas market. Dates, venues and program.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Agenda', 'Events'), 'title' => $T('Toute l’année à '.$D, 'All year round in '.$D), 'intro' => $T('Festivals, fêtes de village et marchés : de quoi rythmer chaque séjour.', 'Festivals, village fairs and markets: something for every stay.')]),
                B::events($theme, ['items' => $agenda]),
                L::countdown($theme, ['eyebrow' => $T('Festival', 'Festival'), 'title' => $T('Festival de jazz des Remparts', 'Ramparts Jazz Festival'), 'text' => $T('Douze concerts en plein air dans le théâtre de verdure. La billetterie ouvre bientôt.', 'Twelve outdoor concerts in the open-air theater. Tickets go on sale soon.'),
                    'date' => L::soon(60, '19:00'), 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('minutes', 'minutes'), $T('secondes', 'seconds')], 'expired' => $T('Le festival a commencé !', 'The festival has started!'),
                    'buttons' => [[$T('Être prévenu', 'Get notified'), $contact]]]),
                M::table($theme, ['eyebrow' => $T('Chaque semaine', 'Every week'), 'title' => $T('Les marchés', 'Markets'), 'rows' => [
                    [$T('Jour', 'Day'), $T('Marché', 'Market'), $T('Lieu', 'Place'), $T('Horaires', 'Hours')],
                    [$T('Tous les jours', 'Daily'), $T('Halles alimentaires', 'Food hall'), $T('Place de la Halle', 'Market square'), $T('7 h – 13 h', '7 am – 1 pm')],
                    [$T('Mardi', 'Tuesday'), $T('Marché paysan', 'Farmers’ market'), $T('Village de l’arrière-pays', 'Hill village'), $T('8 h – 12 h', '8 am – noon')],
                    [$T('Jeudi', 'Thursday'), $T('Criée ouverte au public', 'Public fish auction'), $T('Vieux port', 'Old harbor'), $T('6 h 30 – 9 h', '6:30 – 9 am')],
                    [$T('Vendredi (été)', 'Friday (summer)'), $T('Marché nocturne des artisans', 'Night craft market'), $T('Promenade de la plage', 'Beach promenade'), $T('19 h – 23 h', '7 – 11 pm')],
                ]]),
            ]];

        $pages[] = ['key' => 'info', 'slug' => $u('infos-pratiques', 'plan-your-visit'), 'title' => $T('Infos pratiques', 'Plan your visit'),
            'description' => $T('Préparer sa venue à '.$D.' : horaires de l’office de tourisme, venir en train, en avion ou en voiture, se déplacer sur place, parkings et questions fréquentes.', 'Plan your trip to '.$D.': tourist office hours, getting here by train, plane or car, getting around, parking and frequently asked questions.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Infos pratiques', 'Plan your visit'), 'title' => $T('Tout pour préparer votre venue', 'Everything you need to plan your trip'), 'intro' => $T('Horaires, transports, stationnement et réponses aux questions qu’on nous pose le plus.', 'Opening hours, transport, parking and answers to the questions we hear most.')]),
                L::hours($theme, ['eyebrow' => $T('Office de tourisme', 'Tourist office'), 'title' => $T('Venez nous voir', 'Come and see us'),
                    'photo' => ['voyage-destination-office-tourisme', 'info', $T('Comptoir d’accueil d’un office de tourisme avec cartes et brochures', 'Tourist office welcome desk with maps and brochures')],
                    'hours' => [[$T('Avril – juin, septembre', 'April – June, September'), $T('9 h – 18 h, tous les jours', '9 am – 6 pm daily')], [$T('Juillet – août', 'July – August'), $T('9 h – 20 h, tous les jours', '9 am – 8 pm daily'), true], [$T('Octobre – mars', 'October – March'), $T('10 h – 17 h, fermé le dimanche', '10 am – 5 pm, closed Sundays')]],
                    'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['wifi', $T('Wi-Fi gratuit et recharge de téléphone', 'Free Wi-Fi and phone charging')], ['accessibility', $T('Accès de plain-pied, prêt de fauteuil de plage', 'Step-free access, beach wheelchair loan')]]]),
                L::bento($theme, ['eyebrow' => $T('Transports', 'Getting here'), 'title' => $T('Venir et se déplacer', 'Getting here and around'), 'bg' => 'light', 'rows' => [
                    [['color', 34, 'plane', $T('En avion', 'By plane'), $T('Aéroport régional à 45 minutes, navette toutes les heures en été.', 'Regional airport 45 minutes away, hourly shuttle in summer.'), 'primary'],
                        ['color', 33, 'bus', $T('En train', 'By train'), $T('Gare dans le centre, à 10 minutes à pied de la vieille ville.', 'Station in the center, a 10-minute walk from the old town.'), 'light'],
                        ['color', 33, 'car', $T('En voiture', 'By car'), $T('Parkings relais gratuits à l’entrée de la ville, navette vers le port.', 'Free park-and-ride lots at the town entrance, shuttle to the harbor.'), 'light']],
                    [['color', 50, 'bike', $T('À vélo', 'By bike'), $T('35 km de pistes cyclables et vélos électriques en libre-service.', '22 miles of bike lanes and shared e-bikes.'), 'dark'],
                        ['stat', 50, $T('1 €', '$1'), $T('le trajet en navette des plages, toutes les 20 minutes en été', 'per beach shuttle ride, every 20 minutes in summer'), 'accent']],
                ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions fréquentes', 'Frequently asked questions'), 'placeholder' => $T('Rechercher…', 'Search…'), 'items' => [
                    [$T('Les plages sont-elles surveillées ?', 'Are the beaches lifeguarded?'), $T('Les deux grandes plages le sont de juin à septembre, de 10 h à 19 h. Les criques ne sont pas surveillées.', 'The two main beaches are, from June to September, 10 am to 7 pm. The coves are not.')],
                    [$T('Peut-on visiter avec un chien ?', 'Can I bring my dog?'), $T('Oui, en laisse dans la vieille ville ; une plage leur est réservée toute l’année.', 'Yes, on a leash in the old town; one beach is reserved for dogs all year.')],
                    [$T('Où se garer en été ?', 'Where do I park in summer?'), $T('Laissez la voiture aux parkings relais gratuits et prenez la navette : la vieille ville est piétonne.', 'Leave your car at the free park-and-ride lots and take the shuttle: the old town is pedestrian.')],
                    [$T('La destination est-elle accessible ?', 'Is the destination accessible?'), $T('Une plage, le port, l’office et le musée sont accessibles en fauteuil ; un plan des parcours adaptés est disponible.', 'One beach, the harbor, the office and the museum are wheelchair accessible; a map of accessible routes is available.')],
                    [$T('Y a-t-il une taxe de séjour ?', 'Is there a tourist tax?'), $T('Oui, de 0,80 € à 2,50 € par nuit et par adulte selon l’hébergement. Elle finance la navette et l’entretien des sentiers.', 'Yes, from $0.90 to $2.70 per night per adult depending on lodging. It funds the shuttle and trail upkeep.')],
                ]]),
            ]];

        $pages[] = ['key' => 'magazine', 'slug' => 'magazine', 'title' => $T('Magazine', 'Magazine'),
            'description' => $T('Le magazine de '.$D.' : plus belles criques, secrets de la vieille ville, marchés et producteurs, racontés par l’équipe de l’office de tourisme.', 'The '.$D.' magazine: the finest coves, old town secrets, markets and growers, told by the tourist office team.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Magazine', 'Magazine'), 'title' => $T('Histoires de '.$D, 'Stories from '.$D), 'intro' => $T('Les coulisses de la destination, par celles et ceux qui y vivent.', 'Behind the scenes of the destination, by the people who live here.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Explorer par thème', 'Explore by topic')]),
                C::newsletter($theme, ['title' => $T('Recevez le magazine', 'Get the magazine'), 'text' => $T('Un article et l’agenda du mois, une fois par mois.', 'One story and the month’s events, once a month.'), 'button' => $T('Je m’inscris', 'Sign me up'), 'name' => false, 'layout' => 'inline', 'tone' => 'light']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’office de tourisme de '.$D.' : questions, demandes de groupes, brochures à télécharger (guide pratique, plan, randonnées, agenda).', 'Contact the '.$D.' tourist office: questions, group requests and downloadable brochures (visitor guide, map, hikes, events).'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Une question sur votre séjour ?', 'A question about your stay?'), 'intro' => $T('L’équipe de l’office vous répond en français, en anglais et en espagnol.', 'The tourist office team answers in English, French and Spanish.')]),
                B::contact($theme, ['title' => $T('Office de tourisme', 'Tourist office'), 'intro' => $T('Sur place, par téléphone ou par e-mail.', 'In person, by phone or by email.'), 'items' => [
                    ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                    ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                    ['clock', $T('Tous les jours en saison, voir les horaires', 'Daily in season, see opening hours'), $info],
                ], 'social' => ['instagram', 'facebook', 'youtube', 'tiktok'], 'subject' => true, 'bg' => 'white']),
                C::documents($theme, ['eyebrow' => $T('Brochures', 'Brochures'), 'title' => $T('À télécharger', 'Downloads'), 'intro' => $T('Nos brochures en PDF, à consulter sur votre téléphone ou à imprimer.', 'Our brochures as PDFs, to read on your phone or print.'), 'side' => true, 'button' => $T('Télécharger', 'Download'), 'items' => [
                    ['voyage-destination-guide-pratique', $T('Guide pratique', 'Visitor guide'), $T('Transports, horaires, plages, numéros utiles.', 'Transport, hours, beaches, useful numbers.'), $T('Édition de printemps', 'Spring edition'), [['h', $T('Bienvenue à '.$D, 'Welcome to '.$D)], ['p', $T('Ce guide rassemble l’essentiel pour préparer votre séjour.', 'This guide gathers the essentials to plan your stay.')], ['h', $T('Venir', 'Getting here')], ['li', $T('Gare dans le centre-ville', 'Train station downtown')], ['li', $T('Aéroport régional à 45 minutes', 'Regional airport 45 minutes away')], ['li', $T('Parkings relais gratuits et navette', 'Free park-and-ride lots and shuttle')]]],
                    ['voyage-destination-plan-vieille-ville', $T('Plan de la vieille ville', 'Old town map'), $T('Parcours des remparts et adresses des artisans.', 'Rampart walk and craft workshop addresses.'), null, [['h', $T('La vieille ville à pied', 'The old town on foot')], ['p', $T('Comptez deux heures pour le tour complet des remparts.', 'Allow two hours for the full rampart walk.')], ['li', $T('Porte de la Mer', 'Sea Gate')], ['li', $T('Chapelle des Pêcheurs', 'Fishermen’s Chapel')], ['li', $T('Rue des Artisans', 'Craftsmen’s Street')]]],
                    ['voyage-destination-randonnees', $T('Carnet de randonnées', 'Hiking booklet'), $T('Douze sentiers balisés, de 3 à 16 km.', 'Twelve marked trails, from 2 to 10 miles.'), null, [['h', $T('Sentiers balisés', 'Marked trails')], ['li', $T('Sentier côtier : 6 km, facile', 'Coastal path: 4 miles, easy')], ['li', $T('Boucle du belvédère : 4 km, moyen', 'Lookout loop: 2.5 miles, moderate')], ['li', $T('Sentier des villages perchés : 16 km, difficile', 'Hill-village trail: 10 miles, hard')]]],
                    ['voyage-destination-agenda', $T('Agenda de la saison', 'Season events'), $T('Festivals, fêtes et marchés, mois par mois.', 'Festivals, fairs and markets, month by month.'), null, array_map(fn ($e) => ['li', $e[0].' : '.$e[1]], $agenda)],
                ]]),
                C::form($theme, ['eyebrow' => $T('Groupes', 'Groups'), 'title' => $T('Vous venez en groupe ?', 'Coming as a group?'), 'intro' => $T('Clubs, écoles, autocaristes et séminaires : nous préparons un programme et réservons les visites guidées.', 'Clubs, schools, coach operators and corporate events: we prepare a program and book the guided tours.'), 'bg' => 'light',
                    'name' => $T('Demande de groupe', 'Group request'), 'button' => $T('Envoyer la demande', 'Send request'), 'success' => $T('Merci ! Notre service groupes vous répond sous trois jours ouvrés.', 'Thank you! Our groups team will reply within three business days.'),
                    'fields' => [
                        ['text', $T('Structure', 'Organization'), 'structure', true, '50'],
                        ['number', $T('Nombre de personnes', 'Number of people'), 'personnes', true, '50'],
                        ['date', $T('Date d’arrivée', 'Arrival date'), 'arrivee', false, '50'],
                        ['select', $T('Durée', 'Length of stay'), 'duree', false, '50', [$T('Une journée', 'One day'), $T('Deux jours', 'Two days'), $T('Trois jours ou plus', 'Three days or more')]],
                        ['checkboxes', $T('Centres d’intérêt', 'Interests'), 'interets', false, '100', [$T('Vieille ville', 'Old town'), $T('Mer et plages', 'Sea and beaches'), $T('Vignobles', 'Vineyards'), $T('Randonnée', 'Hiking')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                    ]]),
            ]];

        $blog = [
            'base' => 'magazine',
            'title' => $T('Magazine', 'Magazine'),
            'categories' => [
                'mer' => [$T('Mer et plages', 'Sea and beaches'), $T('Criques, baignade et activités nautiques.', 'Coves, swimming and water sports.')],
                'patrimoine' => [$T('Patrimoine', 'Heritage'), $T('Histoire et secrets de la vieille ville.', 'History and secrets of the old town.')],
                'saveurs' => [$T('Saveurs', 'Food'), $T('Marchés, producteurs et bonnes tables.', 'Markets, growers and good tables.')],
            ],
            'posts' => [
                ['key' => 'criques', 'slug' => $u('les-plus-belles-criques', 'the-finest-coves'), 'category' => 'mer', 'tags' => [$T('Plages', 'Beaches')],
                    'title' => $T('Les cinq plus belles criques, à pied ou en kayak', 'The five finest coves, on foot or by kayak'),
                    'excerpt' => $T('Sable, galets ou rochers plats : notre sélection, avec le meilleur moment pour y aller.', 'Sand, pebbles or flat rocks: our pick, with the best time to go.'),
                    'photo' => ['voyage-destination-article-criques', 'waves', $T('Crique rocheuse vue d’en haut avec quelques baigneurs dans l’eau turquoise', 'Rocky cove seen from above with a few swimmers in turquoise water')],
                    'heading' => $T('Partir tôt, revenir en navette', 'Go early, come back by shuttle'),
                    'body' => [
                        $T('En juillet et en août, arrivez avant 10 heures : les criques les plus proches sont vite complètes.', 'In July and August, arrive before 10 am: the closest coves fill up fast.'),
                        $T('La plus sauvage ne se rejoint qu’en kayak, à louer au port pour une demi-journée.', 'The wildest one can only be reached by kayak, rented at the harbor for half a day.'),
                        $T('Emportez de l’eau et un sac pour vos déchets : il n’y a aucun service sur place.', 'Bring water and a bag for your trash: there are no facilities on site.'),
                    ]],
                ['key' => 'remparts', 'slug' => $u('secrets-des-remparts', 'secrets-of-the-ramparts'), 'category' => 'patrimoine', 'tags' => [$T('Vieille ville', 'Old town')],
                    'title' => $T('Les secrets des remparts', 'Secrets of the ramparts'),
                    'excerpt' => $T('Portes oubliées, inscriptions de marins et le plus petit jardin de la ville.', 'Forgotten gates, sailors’ carvings and the smallest garden in town.'),
                    'photo' => ['voyage-destination-article-remparts', 'landmark', $T('Remparts en pierre d’une vieille ville au bord de la mer', 'Stone ramparts of an old town by the sea')],
                    'quote' => $T('« Chaque pierre des remparts a été montée depuis la mer. »', '“Every stone in the ramparts was hauled up from the sea.”'),
                    'body' => [
                        $T('La porte de la Mer n’est pas l’entrée d’origine : la vraie porte est murée derrière la chapelle.', 'The Sea Gate is not the original entrance: the real one is walled up behind the chapel.'),
                        $T('Sur le chemin de ronde, cherchez les bateaux gravés par les marins qui attendaient le vent.', 'On the wall walk, look for the boats carved by sailors waiting for the wind.'),
                        $T('La visite guidée de 10 heures ouvre aussi la tour du guet, fermée le reste du temps.', 'The 10 am guided tour also opens the watchtower, closed the rest of the time.'),
                    ]],
                ['key' => 'marche', 'slug' => $u('un-matin-au-marche', 'a-morning-at-the-market'), 'category' => 'saveurs', 'tags' => [$T('Marché', 'Market')],
                    'title' => $T('Un matin au marché avec les producteurs', 'A morning at the market with the growers'),
                    'excerpt' => $T('Olives, fromages de chèvre et poisson du jour : qui vend quoi, et à quelle heure venir.', 'Olives, goat cheese and catch of the day: who sells what, and when to come.'),
                    'photo' => ['voyage-destination-article-marche', 'store', $T('Producteur servant des olives à un client sous les halles', 'Grower serving olives to a customer in a market hall')],
                    'heading' => $T('Le bon moment', 'The right time'),
                    'body' => [
                        $T('Les pêcheurs arrivent vers 8 heures, juste après la criée : c’est là que le choix est le plus large.', 'The fishermen arrive around 8 am, right after the auction: that is when the choice is widest.'),
                        $T('Les producteurs de l’arrière-pays ne viennent que le mardi et le samedi.', 'The hill-country growers only come on Tuesdays and Saturdays.'),
                        $T('Goûtez avant d’acheter : c’est la règle du marché, et personne ne vous en voudra.', 'Taste before you buy: it is market custom, and nobody will mind.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('À voir et à faire', 'Things to do'), 'url' => $todo],
                    ['label' => $T('Itinéraires', 'Itineraries'), 'url' => $itineraries],
                    ['label' => $T('Dormir et manger', 'Stay and eat'), 'url' => $stay],
                    ['label' => $T('Agenda', 'Events'), 'url' => $events],
                    ['label' => $T('Infos pratiques', 'Plan your visit'), 'url' => $info],
                    ['label' => $T('Magazine', 'Magazine'), 'url' => $magazine],
                ],
                'cta_label' => $T('Nous contacter', 'Contact us'),
                'cta_url' => $contact,
                'announcement' => [$T('Agenda', 'Events'), $T('Festival de jazz des Remparts : la billetterie ouvre bientôt.', 'Ramparts Jazz Festival: tickets go on sale soon.'), $T('Voir l’agenda', 'See events'), $events],
                'footer_text' => $T('Office de tourisme de '.$D.' : plages, vieille ville, arrière-pays, agenda et bonnes adresses. Lieux, établissements et prix présentés à titre d’exemple.', 'The '.$D.' tourist office: beaches, old town, hill country, events and good places to stay and eat. Places, businesses and prices shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Infos pratiques', 'Plan your visit'), 'url' => $info],
                    ['label' => $T('Agenda', 'Events'), 'url' => $events],
                    ['label' => $T('Brochures', 'Brochures'), 'url' => $contact],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
