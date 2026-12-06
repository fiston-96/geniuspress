<?php

/*
 * Pack « Croisières » (secteur Tourisme et voyages) : 8 pages, en français et en anglais.
 * Compagnie de croisières en mer et sur les fleuves, et de voiliers.
 * Structure propre : accueil en carrousel plein écran, chiffres qui chevauchent le carrousel,
 * croisières en cartes, plan du navire en points d'intérêt, escales en bandes bord à bord,
 * catégories de cabines façon carte ; galerie filtrable par région, fiche d'une croisière
 * (mosaïque, onglets, réservation collante) avec programme jour par jour et tableau des tarifs,
 * cabines en onglets, vie à bord en bento, escales en carrousel, conseils et FAQ.
 * Croisières, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Tourisme et voyages', 'en' => 'Travel and tourism'],
        'icon' => 'plane',
        'keywords' => ['croisière', 'croisière fluviale', 'voilier', 'catamaran', 'escales', 'cabine', 'excursions', 'Méditerranée', 'fjords', 'cruise', 'river cruise', 'sailing cruise', 'cruise line', 'shore excursions', 'cabins', 'ports of call'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $cruises = $u('/croisieres', '/cruises');
        $cruise = $u('/croisiere-iles-grecques', '/greek-islands-cruise');
        $cabins = $u('/cabines', '/cabins');
        $onboard = $u('/a-bord', '/on-board');
        $ports = $u('/escales-et-excursions', '/ports-and-excursions');
        $tips = $u('/bon-a-savoir', '/good-to-know');
        $contact = '/contact';

        $c = fn (string $slot, string $icon, array $title, array $badge, array $price, int $days, int $stops, array $place, array $alt) => [
            'voyage-croisiere-'.$slot, $icon, $T(...$title), $T(...$badge), $T(...$price),
            [['calendar-days', $T($days.' jours', $days.' days')], ['moon', $T(($days - 1).' nuits', ($days - 1).' nights')], ['map-pin', $T($stops.' escales', $stops.' ports')]],
            $cruise, $T(...$place), $T(...$alt),
        ];
        $all = [
            'grece' => $c('iles-grecques', 'sun', ['Les îles grecques', 'The Greek islands'], ['Best-seller', 'Best seller'], ['Dès 1 290 €', 'From $1,390'], 8, 6, ['Méditerranée · au départ du Pirée', 'Mediterranean · from Piraeus'], ['Navire de croisière blanc ancré devant un village blanc et bleu des Cyclades', 'White cruise ship anchored off a blue and white Cycladic village']),
            'fjords' => $c('fjords', 'mountain', ['Les fjords de Norvège', 'The Norwegian fjords'], ['Nouveau', 'New'], ['Dès 1 890 €', 'From $1,990'], 10, 7, ['Fjords · au départ de Bergen', 'Fjords · from Bergen'], ['Navire naviguant dans un fjord étroit entre des falaises et des cascades', 'Ship sailing a narrow fjord between cliffs and waterfalls']),
            'caraibes' => $c('caraibes', 'sun', ['Soleil des Caraïbes', 'Caribbean sunshine'], ['Hiver au soleil', 'Winter sun'], ['Dès 1 590 €', 'From $1,690'], 9, 6, ['Caraïbes · au départ de Pointe-à-Pitre', 'Caribbean · from Pointe-à-Pitre'], ['Navire de croisière près d’une plage de sable blanc bordée de palmiers', 'Cruise ship near a white sand beach lined with palm trees']),
            'danube' => $c('danube', 'landmark', ['Le Danube impérial', 'The imperial Danube'], ['Fleuve', 'River'], ['Dès 1 390 €', 'From $1,490'], 8, 5, ['Fleuves · de Passau à Budapest', 'Rivers · Passau to Budapest'], ['Bateau de croisière fluviale sur le Danube devant un château au crépuscule', 'River cruise boat on the Danube in front of a castle at dusk']),
            'douro' => $c('douro', 'leaf', ['La vallée du Douro', 'The Douro Valley'], ['Fleuve', 'River'], ['Dès 1 190 €', 'From $1,290'], 7, 5, ['Fleuves · au départ de Porto', 'Rivers · from Porto'], ['Bateau fluvial entre des collines couvertes de vignes en terrasses', 'River boat between hills covered in terraced vineyards']),
            'dalmatie' => $c('voilier-dalmatie', 'waves', ['La côte dalmate en voilier', 'The Dalmatian coast under sail'], ['Voilier', 'Sailing ship'], ['Dès 1 650 €', 'From $1,750'], 8, 6, ['Méditerranée · de Split à Dubrovnik', 'Mediterranean · Split to Dubrovnik'], ['Grand voilier toutes voiles dehors le long d’une côte rocheuse', 'Tall ship under full sail along a rocky coast']),
            'antilles' => $c('catamaran-antilles', 'waves', ['Les Grenadines en catamaran', 'The Grenadines by catamaran'], ['Petit groupe', 'Small group'], ['Dès 2 190 €', 'From $2,350'], 8, 5, ['Caraïbes · 10 passagers', 'Caribbean · 10 guests'], ['Catamaran au mouillage dans une baie turquoise près d’un îlot', 'Catamaran at anchor in a turquoise bay near an islet']),
            'islande' => $c('islande', 'mountain', ['Islande et fjords du Nord', 'Iceland and the northern fjords'], ['Expédition', 'Expedition'], ['Dès 2 990 €', 'From $3,190'], 12, 8, ['Fjords · au départ de Reykjavik', 'Fjords · from Reykjavik'], ['Navire d’expédition devant une côte volcanique et des glaciers', 'Expedition ship off a volcanic coast with glaciers']),
        ];
        $card = fn (string $k) => array_slice($all[$k], 0, 8);
        $p = fn (string $k) => [$all[$k][0], $all[$k][1], $all[$k][8]];
        $ph = [
            'cabine-balcon' => ['voyage-croisiere-cabine-balcon', 'bed', $T('Cabine lumineuse avec lit double et balcon privé ouvert sur la mer', 'Bright cabin with a double bed and a private balcony facing the sea')],
            'restaurant' => ['voyage-croisiere-restaurant', 'utensils', $T('Restaurant de navire avec tables dressées devant de grandes baies vitrées', 'Ship restaurant with set tables in front of large windows')],
            'piscine' => ['voyage-croisiere-piscine', 'waves', $T('Piscine sur le pont supérieur d’un navire avec transats au soleil', 'Pool on the upper deck of a ship with sun loungers')],
            'spa' => ['voyage-croisiere-spa', 'droplet', $T('Espace spa avec bain à remous face à la mer', 'Spa area with a hot tub facing the sea')],
            'spectacle' => ['voyage-croisiere-spectacle', 'music', $T('Musiciens jouant sur scène dans le salon d’un navire le soir', 'Musicians playing on stage in a ship lounge at night')],
            'pont-soleil' => ['voyage-croisiere-pont-soleil', 'sun', $T('Passagers détendus sur le pont soleil d’un navire en pleine mer', 'Passengers relaxing on the sun deck of a ship at sea')],
            'bibliotheque' => ['voyage-croisiere-bibliotheque', 'book-open', $T('Coin lecture avec fauteuils et bibliothèque près d’un hublot', 'Reading corner with armchairs and bookshelves by a porthole')],
            'bar' => ['voyage-croisiere-bar-panoramique', 'glasses', $T('Bar panoramique d’un navire au coucher du soleil', 'Panoramic bar on a ship at sunset')],
            'santorin' => ['voyage-croisiere-escale-santorin', 'sun', $T('Maisons blanches et dômes bleus sur la falaise de Santorin', 'White houses and blue domes on the Santorini cliffs')],
            'bergen' => ['voyage-croisiere-escale-bergen', 'house', $T('Maisons de bois colorées sur le quai historique de Bergen', 'Colorful wooden houses on Bergen’s historic wharf')],
            'budapest' => ['voyage-croisiere-escale-budapest', 'landmark', $T('Parlement de Budapest illuminé au bord du Danube la nuit', 'Budapest Parliament lit up on the Danube at night')],
            'dubrovnik' => ['voyage-croisiere-escale-dubrovnik', 'castle', $T('Remparts et toits orange de la vieille ville de Dubrovnik', 'Walls and orange roofs of Dubrovnik’s old town')],
            'caraibes' => ['voyage-croisiere-escale-plage-caraibes', 'waves', $T('Plage déserte de sable blanc et eau turquoise aux Caraïbes', 'Empty white sand beach and turquoise water in the Caribbean')],
        ];
        $labels = [$T('Intérieure', 'Inside'), $T('Vue mer', 'Ocean view'), $T('Balcon', 'Balcony'), $T('Suite', 'Suite')];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Croisières en Méditerranée, dans les fjords, aux Caraïbes et sur les fleuves d’Europe, en navire à taille humaine ou en voilier. Cabines, escales et tarifs.', 'Cruises in the Mediterranean, the fjords, the Caribbean and on Europe’s rivers, on small ships or under sail. Cabins, ports of call and fares.'),
            'sections' => [
                L::slider($theme, ['slides' => [
                    ['voyage-croisiere-accueil', 'waves', $T('Navire de croisière en pleine mer sous un ciel dégagé', 'Cruise ship on the open sea under a clear sky'), $T('Croisières en mer et sur les fleuves', 'Ocean and river cruises'), $T('Le monde, une escale à la fois', 'The world, one port at a time'), $T('Des navires de 480 passagers au plus, des escales choisies et une cabine qui vous suit partout.', 'Ships of 480 guests at most, hand-picked ports and a cabin that travels with you.'), $T('Voir les croisières', 'See cruises'), $cruises],
                    ['voyage-croisiere-escale-village', 'map-pin', $T('Petit port méditerranéen aux maisons colorées vu depuis le pont d’un navire', 'Small Mediterranean harbor with colorful houses seen from a ship’s deck'), $T('Escales', 'Ports of call'), $T('Chaque matin, un nouveau port', 'A new harbor every morning'), $T('Débarquez au cœur des villes, avec ou sans excursion, et reprenez la mer le soir.', 'Step ashore in the heart of town, with or without an excursion, and sail again at night.'), $T('Escales et excursions', 'Ports and excursions'), $ports],
                    ['voyage-croisiere-coucher-pont', 'sun', $T('Couple accoudé au bastingage d’un navire au coucher du soleil', 'Couple leaning on a ship’s railing at sunset'), $T('À bord', 'On board'), $T('Des soirées au fil de l’eau', 'Evenings on the water'), $T('Dîner face à la mer, concert au salon panoramique et nuit bercée par les vagues.', 'Dinner facing the sea, live music in the panoramic lounge and a night rocked by the waves.'), $T('Découvrir le navire', 'Explore the ship'), $onboard],
                ]]),
                L::facts($theme, ['overlap' => true, 'items' => [
                    ['map-pin', '120+', $T('escales dans 30 pays', 'ports in 30 countries')],
                    ['moon', $T('7 à 14', '7 to 14'), $T('nuits par croisière', 'nights per cruise')],
                    ['users', '480', $T('passagers au maximum', 'guests at most')],
                    ['star', '4,8 / 5', $T('note des passagers', 'guest rating')],
                ]]),
                L::listings($theme, ['eyebrow' => $T('Nos croisières', 'Our cruises'), 'title' => $T('Prochains départs', 'Upcoming sailings'), 'intro' => $T('Prix par personne en cabine double, pension complète et taxes portuaires comprises.', 'Per-person fares in a double cabin, full board and port taxes included.'),
                    'more' => $T('Voir la croisière', 'View cruise'), 'items' => array_map($card, ['grece', 'fjords', 'caraibes', 'danube', 'dalmatie', 'antilles']), 'buttons' => [[$T('Toutes les croisières', 'All cruises'), $cruises]]]),
                L::hotspots($theme, ['eyebrow' => $T('Le navire', 'The ship'), 'title' => $T('Visitez le navire', 'Tour the ship'), 'intro' => $T('Huit ponts, deux restaurants et un équipage pour deux passagers.', 'Eight decks, two restaurants and one crew member for every two guests.'), 'bg' => 'light', 'reverse' => true,
                    'photo' => ['voyage-croisiere-navire', 'waves', $T('Vue aérienne d’un navire de croisière avec piscine et ponts en teck', 'Aerial view of a cruise ship with a pool and teak decks')],
                    'spots' => [
                        [46, 38, $T('Piscine et pont soleil', 'Pool and sun deck'), $T('Piscine chauffée, bain à remous et transats en teck.', 'Heated pool, hot tub and teak loungers.')],
                        [70, 52, $T('Restaurant panoramique', 'Panoramic restaurant'), $T('Cuisine des escales, service à table, sans horaire imposé.', 'Regional cuisine from each port, table service, open seating.')],
                        [28, 46, $T('Spa', 'Spa'), $T('Hammam, sauna et soins, sur réservation.', 'Steam room, sauna and treatments, by appointment.')],
                        [56, 74, $T('Cabines balcon', 'Balcony cabins'), $T('Plus de la moitié des cabines ont un balcon privé.', 'More than half of the cabins have a private balcony.')],
                        [16, 30, $T('Salon d’observation', 'Observation lounge'), $T('À la proue, pour voir arriver chaque escale.', 'At the bow, to watch every port come into view.')],
                    ],
                    'buttons' => [[$T('La vie à bord', 'Life on board'), $onboard]]]),
                L::strips($theme, ['eyebrow' => $T('Escales', 'Ports of call'), 'title' => $T('Trois escales qu’on n’oublie pas', 'Three unforgettable ports'), 'tones' => ['white', 'light'], 'items' => [
                    [...$ph['santorin'], $T('Îles grecques', 'Greek islands'), 'Santorin', $T('Montée à Fira par le sentier ou le téléphérique, coucher de soleil à Oia, et le navire ancré dans la caldeira.', 'Climb to Fira on foot or by cable car, sunset in Oia, and the ship anchored in the caldera.'), $T('Voir la croisière', 'View cruise'), $cruise],
                    [...$ph['bergen'], $T('Fjords', 'Fjords'), 'Bergen', $T('Le quai hanséatique, le marché aux poissons et le funiculaire du mont Fløyen, avant d’entrer dans le Sognefjord.', 'The Hanseatic wharf, the fish market and the Fløyen funicular, before sailing into the Sognefjord.'), $T('Escales et excursions', 'Ports and excursions'), $ports],
                    [...$ph['budapest'], $T('Danube', 'Danube'), 'Budapest', $T('Arrivée de nuit devant le Parlement illuminé, puis une journée entre bains thermaux et quartier du château.', 'Arrive at night facing the lit-up Parliament, then a day of thermal baths and the Castle District.'), $T('Escales et excursions', 'Ports and excursions'), $ports],
                ]]),
                L::priceList($theme, ['eyebrow' => $T('Cabines', 'Cabins'), 'title' => $T('Choisissez votre cabine', 'Choose your cabin'), 'intro' => $T('Exemple : les îles grecques, 7 nuits, prix par personne.', 'Example: the Greek islands, 7 nights, per-person fares.'), 'groups' => [
                    [$T('Catégories de cabines', 'Cabin categories'), [
                        [$labels[0], $T('dès 1 290 €', 'from $1,390'), $T('14 m², lit double ou deux lits', '150 sq ft, double or twin beds')],
                        [$labels[1], $T('dès 1 490 €', 'from $1,590'), $T('16 m², grande fenêtre sur la mer', '170 sq ft, large picture window')],
                        [$labels[2], $T('dès 1 790 €', 'from $1,890'), $T('19 m² et balcon privé de 5 m²', '205 sq ft and a 55 sq ft private balcony'), $T('Le plus choisi', 'Most popular')],
                        [$labels[3], $T('dès 2 690 €', 'from $2,890'), $T('32 m², salon séparé et grande terrasse', '345 sq ft, separate lounge and large veranda')],
                    ]],
                    [$T('À ajouter à bord', 'Add-ons'), [
                        [$T('Forfait boissons', 'Drinks package'), $T('39 € / jour', '$42 / day'), $T('vins, cocktails et boissons sans alcool', 'wine, cocktails and soft drinks')],
                        [$T('Wi-Fi illimité', 'Unlimited Wi-Fi'), $T('15 € / jour', '$16 / day'), $T('par appareil', 'per device')],
                        [$T('Pack excursions', 'Excursion pack'), $T('dès 290 €', 'from $310'), $T('une visite guidée par escale', 'one guided tour per port'), $T('−15 %', '15% off')],
                        [$T('Soin au spa', 'Spa treatment'), $T('dès 65 €', 'from $70'), $T('massage de 50 minutes', '50-minute massage')],
                    ]],
                ]]),
                L::reviews($theme, ['eyebrow' => $T('Avis passagers', 'Guest reviews'), 'title' => $T('Ils ont embarqué', 'They came aboard'), 'score' => $T('4,8 / 5 · 3 460 avis', '4.8 / 5 · 3,460 reviews'), 'bg' => 'white', 'items' => [
                    [$T('Un navire à taille humaine : jamais de file d’attente, et l’équipage connaissait nos prénoms dès le deuxième jour.', 'A ship on a human scale: never a line, and the crew knew our names by day two.'), '[Prénom Nom]', $T('Îles grecques', 'Greek islands')],
                    [$T('Le passage dans le Geirangerfjord à l’aube restera le plus beau moment de nos voyages.', 'Sailing into the Geirangerfjord at dawn will stay the best moment of all our travels.'), '[Prénom Nom]', $T('Fjords de Norvège', 'Norwegian fjords')],
                    [$T('Première croisière fluviale : on se réveille chaque matin dans une nouvelle ville, sans jamais refaire sa valise.', 'Our first river cruise: you wake up in a new city every morning without ever repacking.'), '[Prénom Nom]', $T('Danube', 'Danube')],
                    [$T('Dix passagers sur le catamaran, des mouillages déserts et un skipper aux petits soins.', 'Ten guests on the catamaran, empty anchorages and a skipper who thought of everything.'), '[Prénom Nom]', $T('Grenadines', 'Grenadines')],
                ]]),
                C::newsletter($theme, ['eyebrow' => $T('Offres', 'Deals'), 'title' => $T('Les meilleures cabines partent en premier', 'The best cabins go first'), 'text' => $T('Nouvelles croisières, surclassements et offres de dernière minute, deux fois par mois.', 'New cruises, upgrades and last-minute offers, twice a month.'), 'button' => $T('Recevoir les offres', 'Get the deals'), 'name' => false, 'layout' => 'inline', 'tone' => 'dark']),
            ]];

        $pages[] = ['key' => 'cruises', 'slug' => $u('croisieres', 'cruises'), 'title' => $T('Croisières', 'Cruises'),
            'description' => $T('Toutes nos croisières : Méditerranée, fjords, Caraïbes et fleuves d’Europe, en navire, en voilier ou en catamaran. Durée, escales et prix pour chaque départ.', 'All our cruises: Mediterranean, fjords, Caribbean and European rivers, by ship, tall ship or catamaran. Length, ports and fares for every sailing.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Croisières', 'Cruises'), 'title' => $T('Où voulez-vous naviguer ?', 'Where would you like to sail?'), 'intro' => $T('Huit itinéraires, de 7 à 12 jours, en mer ou sur les fleuves.', 'Eight itineraries, 7 to 12 days, at sea or on rivers.')]),
                C::gallery($theme, ['eyebrow' => $T('Par région', 'By region'), 'title' => $T('Choisissez vos eaux', 'Pick your waters'), 'all' => $T('Toutes', 'All'), 'captions' => true, 'cols' => 4, 'layout' => 'grid', 'photos' => [
                    [...$p('grece'), $T('Méditerranée', 'Mediterranean')],
                    [...$p('dalmatie'), $T('Méditerranée', 'Mediterranean')],
                    [...$p('fjords'), $T('Fjords', 'Fjords')],
                    [...$p('islande'), $T('Fjords', 'Fjords')],
                    [...$p('caraibes'), $T('Caraïbes', 'Caribbean')],
                    [...$p('antilles'), $T('Caraïbes', 'Caribbean')],
                    [...$p('danube'), $T('Fleuves', 'Rivers')],
                    [...$p('douro'), $T('Fleuves', 'Rivers')],
                ]]),
                L::listings($theme, ['eyebrow' => $T('Tous les itinéraires', 'All itineraries'), 'title' => $T('8 croisières au départ cette saison', '8 cruises sailing this season'), 'more' => $T('Voir la croisière', 'View cruise'), 'bg' => 'light', 'items' => array_map($card, array_keys($all))]),
                B::cta($theme, ['title' => $T('Vous hésitez entre deux croisières ?', 'Torn between two cruises?'), 'text' => $T('Un conseiller qui a navigué sur nos navires vous aide à choisir, cabine comprise.', 'An adviser who has sailed on our ships helps you choose, cabin included.'),
                    'buttons' => [[$T('Être rappelé', 'Request a call'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'cruise', 'slug' => $u('croisiere-iles-grecques', 'greek-islands-cruise'), 'title' => $T('Croisière dans les îles grecques', 'Greek islands cruise'),
            'description' => $T('Exemple de croisière : les îles grecques en 8 jours au départ du Pirée, six escales dont Santorin et Rhodes. Programme, cabines, dates et tarifs.', 'Sample cruise: the Greek islands in 8 days from Piraeus, six ports including Santorini and Rhodes. Itinerary, cabins, dates and fares.'),
            'sections' => [
                L::detail($theme, [
                    'photos' => [$p('grece'), $ph['cabine-balcon'], $ph['restaurant'], $ph['piscine'], $ph['santorin']],
                    'eyebrow' => $T('Méditerranée · 8 jours, 7 nuits', 'Mediterranean · 8 days, 7 nights'),
                    'title' => $T('Les îles grecques au départ du Pirée', 'The Greek islands from Piraeus'),
                    'place' => $T('Le Pirée (Athènes), Grèce', 'Piraeus (Athens), Greece'),
                    'price' => $T('Dès 1 290 € par personne', 'From $1,390 per person'),
                    'facts' => [['calendar-days', $T('8 jours', '8 days')], ['map-pin', $T('6 escales', '6 ports')], ['users', $T('480 passagers', '480 guests')], ['utensils', $T('Pension complète', 'Full board')]],
                    'html' => $T('Une semaine d’île en île sur un navire à taille humaine : Mykonos, Santorin, la Crète, Rhodes, Patmos et Naxos, avec des escales longues pour profiter de chaque port et des nuits de navigation tranquilles.', 'A week of island hopping on a human-scale ship: Mykonos, Santorini, Crete, Rhodes, Patmos and Naxos, with long port calls to enjoy each harbor and calm nights at sea.'),
                    'features_title' => $T('Points forts', 'Highlights'),
                    'features' => [$T('Mouillage dans la caldeira de Santorin', 'Anchoring in the Santorini caldera'), $T('Soirée tardive à Mykonos', 'Late evening in Mykonos'), $T('Conférencier à bord', 'Onboard lecturer'), $T('Taxes portuaires comprises', 'Port taxes included')],
                    'tabs' => [
                        [$T('Inclus', 'Included'), L::listHtml(null, [$T('Cabine de la catégorie choisie', 'Cabin in the chosen category'), $T('Pension complète et café en continu', 'Full board and all-day coffee'), $T('Spectacles et conférences à bord', 'Onboard shows and talks'), $T('Taxes portuaires', 'Port taxes')])],
                        [$T('Non inclus', 'Not included'), L::listHtml(null, [$T('Vols jusqu’à Athènes', 'Flights to Athens'), $T('Excursions à terre', 'Shore excursions'), $T('Boissons hors repas', 'Drinks outside meals'), $T('Pourboires (10 € par jour conseillés)', 'Gratuities ($11 per day suggested)')])],
                        [$T('Cabines', 'Cabins'), L::tableHtml([[$T('Catégorie', 'Category'), $T('Surface', 'Size'), $T('Dès', 'From')], [$labels[0], $T('14 m²', '150 sq ft'), $T('1 290 €', '$1,390')], [$labels[1], $T('16 m²', '170 sq ft'), $T('1 490 €', '$1,590')], [$labels[2], $T('19 m²', '205 sq ft'), $T('1 790 €', '$1,890')], [$labels[3], $T('32 m²', '345 sq ft'), $T('2 690 €', '$2,890')]])],
                    ],
                    'contact' => [
                        'title' => $T('Réserver cette croisière', 'Book this cruise'), 'text' => $T('Votre conseillère vous rappelle pour choisir la date et la cabine, puis bloque votre option 72 heures.', 'Your adviser calls you back to pick the date and cabin, then holds your option for 72 hours.'),
                        'person' => ['[Prénom Nom]', $T('Conseillère croisières', 'Cruise adviser'), 'voyage-croisiere-equipe-1'],
                        'form_name' => $T('Option de réservation', 'Booking hold'),
                        'fields' => [['text', $T('Nom', 'Name'), 'nom', true], ['tel', $T('Téléphone', 'Phone'), 'telephone', true], ['select', $T('Cabine', 'Cabin'), 'cabine', false, '100', $labels]],
                        'button' => $T('Poser une option', 'Place a hold'),
                        'buttons' => [['+00 0 00 00 00 00', 'tel:+000000000000', 'outline']],
                    ],
                ]),
                M::timeline($theme, ['eyebrow' => $T('Itinéraire', 'Itinerary'), 'title' => $T('Jour après jour', 'Day by day'), 'bg' => 'light', 'items' => [
                    [$T('Jour 1', 'Day 1'), $T('Le Pirée', 'Piraeus'), $T('Embarquement à partir de 15 h, cocktail de bienvenue et départ au coucher du soleil.', 'Boarding from 3 pm, welcome drinks and departure at sunset.')],
                    [$T('Jour 2', 'Day 2'), 'Mykonos', $T('Escale de 13 h à 23 h : moulins, Petite Venise et soirée dans les ruelles.', 'In port 1 pm – 11 pm: windmills, Little Venice and an evening in the lanes.')],
                    [$T('Jour 3', 'Day 3'), $T('Santorin', 'Santorini'), $T('Mouillage dans la caldeira, montée à Fira et coucher de soleil à Oia.', 'Anchored in the caldera, up to Fira and sunset in Oia.')],
                    [$T('Jour 4', 'Day 4'), $T('Héraklion (Crète)', 'Heraklion (Crete)'), $T('Palais de Cnossos ou plage d’Agia Pelagia.', 'Knossos Palace or Agia Pelagia beach.')],
                    [$T('Jour 5', 'Day 5'), 'Rhodes', $T('La cité médiévale des chevaliers et l’acropole de Lindos.', 'The medieval Knights’ city and the Acropolis of Lindos.')],
                    [$T('Jour 6', 'Day 6'), 'Patmos', $T('Monastère de Saint-Jean et village de Chora.', 'Monastery of Saint John and the village of Chora.')],
                    [$T('Jour 7', 'Day 7'), 'Naxos', $T('Portara au lever du soleil, marché et dernière baignade.', 'The Portara at sunrise, market and a last swim.')],
                    [$T('Jour 8', 'Day 8'), $T('Le Pirée', 'Piraeus'), $T('Débarquement après le petit-déjeuner, transfert possible vers l’aéroport.', 'Disembark after breakfast, airport transfer available.')],
                ]]),
                M::table($theme, ['eyebrow' => $T('Tarifs', 'Fares'), 'title' => $T('Dates et prix par personne', 'Dates and per-person fares'), 'rows' => [
                    [$T('Départ', 'Sailing'), $labels[0], $labels[1], $labels[2], $labels[3]],
                    [$T('3 mai', 'May 3'), $T('1 290 €', '$1,390'), $T('1 490 €', '$1,590'), $T('1 790 €', '$1,890'), $T('2 690 €', '$2,890')],
                    [$T('7 juin', 'June 7'), $T('1 490 €', '$1,590'), $T('1 690 €', '$1,790'), $T('1 990 €', '$2,150'), $T('2 990 €', '$3,190')],
                    [$T('12 juillet', 'July 12'), $T('1 690 €', '$1,790'), $T('1 890 €', '$2,050'), $T('2 290 €', '$2,450'), $T('Complet', 'Sold out')],
                    [$T('16 août', 'August 16'), $T('1 690 €', '$1,790'), $T('1 890 €', '$2,050'), $T('Complet', 'Sold out'), $T('3 290 €', '$3,490')],
                    [$T('27 septembre', 'September 27'), $T('1 390 €', '$1,490'), $T('1 590 €', '$1,690'), $T('1 890 €', '$1,990'), $T('2 790 €', '$2,990')],
                ], 'note' => $T('Cabine individuelle : supplément de 60 %. Enfants de moins de 12 ans : −50 % en cabine avec deux adultes.', 'Solo cabin: 60% supplement. Children under 12: 50% off when sharing with two adults.')]),
            ]];

        $pages[] = ['key' => 'cabins', 'slug' => $u('cabines', 'cabins'), 'title' => $T('Cabines', 'Cabins'),
            'description' => $T('Nos cabines intérieures, vue mer, balcon et suites : surfaces, équipements et tarifs par croisière pour choisir celle qui vous convient.', 'Our inside, ocean view, balcony and suite cabins: sizes, amenities and fares per cruise to help you pick the right one.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Cabines', 'Cabins'), 'title' => $T('Votre chambre avec vue sur le monde', 'Your room with a view of the world'), 'intro' => $T('Quatre catégories, toutes avec salle de douche, climatisation et literie hôtelière.', 'Four categories, all with a shower room, air conditioning and hotel-quality bedding.')]),
                L::tabs($theme, ['eyebrow' => $T('Catégories', 'Categories'), 'title' => $T('Comparez les cabines', 'Compare cabins'),
                    'photo' => ['voyage-croisiere-cabine-suite', 'sofa', $T('Suite de navire avec salon, grandes baies et terrasse sur la mer', 'Ship suite with a lounge, large windows and a sea-facing veranda')],
                    'items' => [
                        [$labels[0], L::listHtml($T('Le meilleur prix pour qui passe ses journées à terre.', 'The best price if you spend your days ashore.'), [[$T('Surface', 'Size'), $T('14 m²', '150 sq ft')], [$T('Couchage', 'Beds'), $T('lit double ou deux lits', 'double or twin beds')], [$T('Lumière', 'Light'), $T('éclairage « jour » réglable', 'adjustable daylight lighting')]])],
                        [$labels[1], L::listHtml($T('Une grande fenêtre pour voir la mer au réveil.', 'A large window to wake up to the sea.'), [[$T('Surface', 'Size'), $T('16 m²', '170 sq ft')], [$T('Couchage', 'Beds'), $T('lit double ou deux lits', 'double or twin beds')], [$T('Vue', 'View'), $T('fenêtre panoramique fixe', 'fixed picture window')]])],
                        [$labels[2], L::listHtml($T('Le petit-déjeuner sur votre balcon, en entrant dans le port.', 'Breakfast on your balcony as you sail into port.'), [[$T('Surface', 'Size'), $T('19 m² et balcon de 5 m²', '205 sq ft and a 55 sq ft balcony')], [$T('Couchage', 'Beds'), $T('lit double, canapé convertible', 'double bed, sofa bed')], [$T('En plus', 'Extras'), $T('peignoirs et machine à café', 'bathrobes and coffee machine')]])],
                        [$labels[3], L::listHtml($T('L’espace d’un appartement et un majordome.', 'Apartment-sized space and a butler.'), [[$T('Surface', 'Size'), $T('32 m² et terrasse de 10 m²', '345 sq ft and a 110 sq ft veranda')], [$T('Couchage', 'Beds'), $T('lit king size, salon séparé', 'king bed, separate lounge')], [$T('Services', 'Services'), $T('majordome, minibar et pressing compris', 'butler, minibar and laundry included')]])],
                    ]]),
                L::priceList($theme, ['eyebrow' => $T('Tarifs', 'Fares'), 'title' => $T('Prix par croisière', 'Fares by cruise'), 'intro' => $T('Prix de départ par personne en cabine double.', 'Starting fares per person in a double cabin.'), 'groups' => [
                    [$all['grece'][2].$T(' · 8 jours', ' · 8 days'), [[$labels[0], $T('1 290 €', '$1,390')], [$labels[1], $T('1 490 €', '$1,590')], [$labels[2], $T('1 790 €', '$1,890'), null, $T('Le plus choisi', 'Most popular')], [$labels[3], $T('2 690 €', '$2,890')]]],
                    [$all['fjords'][2].$T(' · 10 jours', ' · 10 days'), [[$labels[0], $T('1 890 €', '$1,990')], [$labels[1], $T('2 190 €', '$2,350')], [$labels[2], $T('2 590 €', '$2,790'), null, $T('Le plus choisi', 'Most popular')], [$labels[3], $T('3 790 €', '$4,050')]]],
                    [$all['danube'][2].$T(' · 8 jours', ' · 8 days'), [[$T('Pont inférieur', 'Lower deck'), $T('1 390 €', '$1,490'), $T('fenêtre haute', 'high window')], [$T('Pont principal', 'Main deck'), $T('1 690 €', '$1,790'), $T('baie à la française', 'French balcony')], [$T('Pont supérieur', 'Upper deck'), $T('1 890 €', '$1,990'), $T('balcon privé', 'private balcony')]]],
                    [$all['dalmatie'][2].$T(' · 8 jours', ' · 8 days'), [[$T('Cabine double', 'Double cabin'), $T('1 650 €', '$1,750'), $T('hublot, douche privée', 'porthole, private shower')], [$T('Cabine pont', 'Deck cabin'), $T('1 950 €', '$2,090'), $T('fenêtre, accès direct au pont', 'window, direct deck access')]]],
                ]]),
                B::cta($theme, ['title' => $T('Besoin d’une cabine adaptée ?', 'Need an accessible cabin?'), 'text' => $T('Cabines accessibles en fauteuil, communicantes pour les familles : parlez-en à un conseiller.', 'Wheelchair-accessible and connecting family cabins: ask an adviser.'),
                    'buttons' => [[$T('Nous contacter', 'Contact us'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'onboard', 'slug' => $u('a-bord', 'on-board'), 'title' => $T('À bord', 'On board'),
            'description' => $T('La vie à bord de nos navires : restaurants, piscine, spa, spectacles, conférences et club enfants. Ce qui est compris et ce qui se réserve.', 'Life on board our ships: restaurants, pool, spa, shows, talks and kids’ club. What is included and what to book.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('À bord', 'On board'), 'title' => $T('Un hôtel qui change de vue chaque jour', 'A hotel with a new view every day'), 'intro' => $T('Assez petit pour être calme, assez grand pour ne jamais s’ennuyer.', 'Small enough to be calm, big enough never to be bored.')]),
                L::bento($theme, ['eyebrow' => $T('Vie à bord', 'Life on board'), 'title' => $T('Vos journées en mer', 'Your days at sea'), 'rows' => [
                    [['photo', 60, $ph['pont-soleil'], $T('Le pont soleil', 'The sun deck'), $T('Piscine, bain à remous et bar en plein air.', 'Pool, hot tub and open-air bar.')], ['stat', 40, '1:2', $T('un membre d’équipage pour deux passagers', 'one crew member for every two guests'), 'primary']],
                    [['color', 33, 'utensils', $T('Deux restaurants', 'Two restaurants'), $T('Cuisine des escales et grill sur le pont, sans horaire imposé.', 'Regional cuisine and a deck grill, open seating.'), 'light'], ['photo', 34, $ph['spectacle'], $T('Les soirées', 'Evenings'), $T('Concerts, cinéma sous les étoiles.', 'Live music, movies under the stars.')], ['color', 33, 'graduation-cap', $T('Conférences', 'Talks'), $T('Un historien présente chaque escale la veille.', 'A historian introduces every port the night before.'), 'dark']],
                ]]),
                C::gallery($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Les espaces du navire', 'Around the ship'), 'all' => $T('Tout', 'All'), 'captions' => true, 'photos' => [
                    [...$ph['piscine'], $T('Détente', 'Relax')],
                    [...$ph['restaurant'], $T('Restaurants', 'Dining')],
                    [...$ph['spa'], $T('Détente', 'Relax')],
                    [...$ph['spectacle'], $T('Soirées', 'Evenings')],
                    [...$ph['bar'], $T('Soirées', 'Evenings')],
                    [...$ph['bibliotheque'], $T('Détente', 'Relax')],
                    [...$ph['cabine-balcon'], $T('Cabines', 'Cabins')],
                    [...$ph['pont-soleil'], $T('Détente', 'Relax')],
                ]]),
                B::features($theme, ['eyebrow' => $T('Compris dans le prix', 'Included in the fare'), 'title' => $T('Rien à payer en plus', 'Nothing extra to pay'), 'bg' => 'light', 'items' => [
                    ['utensils', $T('Pension complète', 'Full board'), $T('Trois repas par jour, goûter et café en continu.', 'Three meals a day, afternoon tea and all-day coffee.')],
                    ['music', $T('Spectacles', 'Shows'), $T('Musiciens, cinéma en plein air et soirées à thème.', 'Live musicians, open-air movies and theme nights.')],
                    ['dumbbell', $T('Salle de sport', 'Fitness room'), $T('Ouverte 24 h/24, yoga sur le pont le matin.', 'Open around the clock, morning yoga on deck.')],
                    ['baby', $T('Club enfants', 'Kids’ club'), $T('De 4 à 12 ans, pendant les vacances scolaires.', 'Ages 4 to 12, during school holidays.')],
                    ['graduation-cap', $T('Conférences', 'Talks'), $T('Histoire, nature et cuisine des escales.', 'History, nature and food of each port.')],
                    ['accessibility', $T('Accessibilité', 'Accessibility'), $T('Ascenseurs à tous les ponts et cabines adaptées.', 'Elevators to every deck and accessible cabins.')],
                ]]),
            ]];

        $pages[] = ['key' => 'ports', 'slug' => $u('escales-et-excursions', 'ports-and-excursions'), 'title' => $T('Escales et excursions', 'Ports and excursions'),
            'description' => $T('Nos escales en Méditerranée, dans les fjords, aux Caraïbes et sur le Danube, et comment fonctionnent les excursions : réservation, durée, niveau, retour à bord.', 'Our ports in the Mediterranean, the fjords, the Caribbean and on the Danube, and how shore excursions work: booking, length, level and return to the ship.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Escales', 'Ports of call'), 'title' => $T('Descendre à terre', 'Going ashore'), 'intro' => $T('Partez seul ou avec nos guides : dans tous les cas, le navire vous attend.', 'Explore on your own or with our guides: either way, the ship waits for you.')]),
                L::carousel($theme, ['eyebrow' => $T('Nos escales préférées', 'Our favorite ports'), 'title' => $T('Plus de 120 ports, quelques coups de cœur', 'Over 120 ports, a few favorites'), 'ratio' => '3:4', 'per_view' => 4, 'items' => [
                    [...$ph['santorin'], $T('Santorin', 'Santorini'), $T('Caldeira et villages perchés', 'Caldera and clifftop villages'), $cruise],
                    [...$ph['dubrovnik'], 'Dubrovnik', $T('Tour des remparts au lever du jour', 'Walking the walls at sunrise'), $cruises],
                    [...$ph['bergen'], 'Bergen', $T('Porte d’entrée des fjords', 'Gateway to the fjords'), $cruises],
                    [...$ph['budapest'], 'Budapest', $T('Bains thermaux et Parlement', 'Thermal baths and Parliament'), $cruises],
                    [...$ph['caraibes'], $T('Les Grenadines', 'The Grenadines'), $T('Plages désertes en annexe', 'Empty beaches by tender'), $cruises],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Excursions', 'Excursions'), 'title' => $T('Comment ça marche', 'How it works'), 'bg' => 'light', 'items' => [
                    [$T('Choisir avant de partir', 'Choose before you sail'), $T('Le programme des excursions est en ligne trois mois avant le départ ; les places sont limitées à 20 par guide.', 'The excursion program is online three months before sailing; places are capped at 20 per guide.')],
                    [$T('Repérer le niveau', 'Check the level'), $T('Chaque sortie indique sa durée, la marche prévue et son accessibilité.', 'Each outing shows its length, how much walking it involves and its accessibility.')],
                    [$T('Débarquer sans attendre', 'Step ashore quickly'), $T('Les groupes descendent en premier ; les passagers libres suivent dix minutes après.', 'Groups go ashore first; independent guests follow ten minutes later.')],
                    [$T('Rentrer à l’heure', 'Be back on time'), $T('Retour à bord 30 minutes avant le départ. Avec nos excursions, le navire attend en cas de retard.', 'All aboard 30 minutes before sailing. On our excursions, the ship waits if you are late.')],
                ]]),
                B::cta($theme, ['title' => $T('Une excursion privée ?', 'A private excursion?'), 'text' => $T('Voiture avec chauffeur, guide pour la famille ou plongée : nous l’organisons à chaque escale.', 'Car and driver, a family guide or a dive trip: we arrange it at every port.'),
                    'buttons' => [[$T('Faire une demande', 'Make a request'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'tips', 'slug' => $u('bon-a-savoir', 'good-to-know'), 'title' => $T('Bon à savoir', 'Good to know'),
            'description' => $T('Conseils pour une première croisière : préparer ses bagages, éviter le mal de mer, choisir ses excursions, et les réponses à vos questions fréquentes.', 'Tips for a first cruise: packing, avoiding seasickness, choosing excursions, and answers to your frequently asked questions.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Bon à savoir', 'Good to know'), 'title' => $T('Conseils pour bien naviguer', 'Tips for smooth sailing'), 'intro' => $T('Nos équipes répondent aux questions des passagers, première croisière ou vingtième.', 'Our team answers guests’ questions, whether it’s your first cruise or your twentieth.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Par thème', 'By topic')]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions fréquentes', 'Frequently asked questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Quels papiers faut-il ?', 'Which documents do I need?'), $T('Un passeport valide six mois après le retour, et parfois un visa selon votre nationalité et les escales. Nous vous le précisons à la réservation.', 'A passport valid six months after return, and sometimes a visa depending on your nationality and the ports. We tell you when you book.')],
                    [$T('Y a-t-il une tenue exigée ?', 'Is there a dress code?'), $T('Tenue décontractée le jour, élégante mais sans obligation le soir. Une seule soirée du commandant par croisière.', 'Casual by day, smart but optional in the evening. One captain’s night per cruise.')],
                    [$T('Le navire bouge-t-il beaucoup ?', 'Does the ship move a lot?'), $T('Nos navires sont stabilisés ; en Méditerranée l’été, la mer est généralement calme. Choisissez une cabine au milieu du navire si vous êtes sensible.', 'Our ships have stabilizers; the Mediterranean is usually calm in summer. Choose a midship cabin if you are sensitive.')],
                    [$T('Le Wi-Fi fonctionne-t-il en mer ?', 'Does Wi-Fi work at sea?'), $T('Oui, par satellite, avec un forfait à la journée. Il est plus lent dans les fjords.', 'Yes, via satellite, with a daily package. It is slower in the fjords.')],
                    [$T('Comment payer à bord ?', 'How do I pay on board?'), $T('Une carte de cabine sert à tout ; le compte se règle à la fin par carte bancaire.', 'Your cabin card covers everything; the bill is settled at the end by card.')],
                    [$T('Peut-on annuler ?', 'Can I cancel?'), $T('Sans frais jusqu’à 90 jours avant le départ, puis selon un barème progressif. Une assurance annulation est proposée.', 'Free of charge up to 90 days before sailing, then on a sliding scale. Cancellation insurance is available.')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Réservez votre croisière ou demandez conseil : choisissez la croisière, la date, la cabine et le nombre de passagers. Réponse d’un conseiller sous 24 heures.', 'Book your cruise or ask for advice: choose the cruise, date, cabin and number of guests. An adviser replies within 24 hours.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Réservez votre croisière', 'Book your cruise'), 'intro' => $T('Option gratuite de 72 heures, puis acompte de 25 % par carte bancaire, virement ou paiement mobile.', 'Free 72-hour hold, then a 25% deposit by card, bank transfer or mobile payment.')]),
                C::form($theme, ['eyebrow' => $T('Demande de réservation', 'Booking request'), 'title' => $T('Votre croisière', 'Your cruise'), 'intro' => $T('Un conseiller vérifie la disponibilité et vous rappelle sous 24 heures.', 'An adviser checks availability and calls you back within 24 hours.'),
                    'bullets' => [$T('Option gratuite 72 heures', 'Free 72-hour hold'), $T('Meilleur prix garanti', 'Best fare guaranteed'), $T('Paiement par carte bancaire, virement ou paiement mobile', 'Pay by card, bank transfer or mobile payment')],
                    'name' => $T('Réservation de croisière', 'Cruise booking'), 'button' => $T('Envoyer ma demande', 'Send my request'), 'success' => $T('Merci ! Un conseiller vous rappelle sous 24 heures.', 'Thank you! An adviser will call you within 24 hours.'),
                    'fields' => [
                        ['select', $T('Croisière', 'Cruise'), 'croisiere', true, '100', array_map(fn ($c) => $c[2], array_values($all))],
                        ['date', $T('Date de départ souhaitée', 'Preferred sailing date'), 'depart', false, '50'],
                        ['select', $T('Cabine', 'Cabin'), 'cabine', true, '50', $labels],
                        ['number', $T('Adultes', 'Adults'), 'adultes', true, '50'],
                        ['number', $T('Enfants (moins de 12 ans)', 'Children (under 12)'), 'enfants', false, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['textarea', $T('Demandes particulières', 'Special requests'), 'message', false, '100', null, $T('Régime alimentaire, anniversaire, mobilité réduite…', 'Dietary needs, anniversary, reduced mobility…')],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ma réservation.', 'I agree to be contacted about my booking.'), 'consentement', true],
                    ]]),
                B::contact($theme, ['title' => $T('Nos conseillers', 'Our advisers'), 'intro' => $T('Du lundi au samedi, par téléphone, e-mail ou messagerie.', 'Monday to Saturday, by phone, email or chat.'), 'items' => [
                    ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                    ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                    ['clock', $T('Lundi – samedi, 9 h – 19 h', 'Monday – Saturday, 9 am – 7 pm')],
                    ['shield-check', $T('Immatriculation voyagiste [N° d’immatriculation]', 'Tour operator license [License no.]')],
                ], 'social' => ['instagram', 'facebook', 'youtube', 'whatsapp'], 'bg' => 'white']),
                B::faq($theme, ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Avant de réserver', 'Before you book'), 'bg' => 'light', 'items' => [
                    [$T('Qu’est-ce qu’une option ?', 'What is a hold?'), $T('Nous bloquons la cabine 72 heures sans engagement, le temps de vous décider.', 'We hold the cabin for 72 hours with no obligation while you decide.')],
                    [$T('Quand payer le solde ?', 'When is the balance due?'), $T('60 jours avant le départ ; si vous réservez plus tard, la totalité est réglée à la réservation.', '60 days before sailing; if you book later, the full amount is paid at booking.')],
                    [$T('Les vols sont-ils compris ?', 'Are flights included?'), $T('Non, mais nous pouvons les ajouter avec les transferts vers le port.', 'No, but we can add them along with transfers to the port.')],
                    [$T('Et si le prix baisse ?', 'What if the fare drops?'), $T('Jusqu’au paiement du solde, nous vous remboursons la différence en avoir à bord.', 'Until the balance is paid, we refund the difference as onboard credit.')],
                ]]),
            ]];

        $blog = [
            'base' => $u('bon-a-savoir', 'good-to-know'),
            'title' => $T('Bon à savoir', 'Good to know'),
            'categories' => [
                'premiere' => [$T('Première croisière', 'First cruise'), $T('Tout pour bien commencer.', 'Everything to get started.')],
                'escales' => [$T('Escales', 'Ports'), $T('Profiter de chaque port.', 'Making the most of every port.')],
                'bord' => [$T('À bord', 'On board'), $T('Vie à bord, santé et confort.', 'Life on board, health and comfort.')],
            ],
            'posts' => [
                ['key' => 'bagages', 'slug' => $u('valise-de-croisiere', 'cruise-packing-list'), 'category' => 'premiere', 'tags' => [$T('Bagages', 'Packing')],
                    'title' => $T('La valise idéale pour une croisière d’une semaine', 'The perfect suitcase for a one-week cruise'),
                    'excerpt' => $T('Tenues de jour, soirée du commandant, escales : ce qu’il faut emporter, et ce qui est fourni à bord.', 'Daywear, captain’s night, ports: what to bring and what the ship provides.'),
                    'photo' => ['voyage-croisiere-article-bagages', 'shirt', $T('Valise ouverte avec vêtements d’été, chapeau et lunettes de soleil', 'Open suitcase with summer clothes, a hat and sunglasses')],
                    'heading' => $T('Moins, mais mieux', 'Less, but better'),
                    'body' => [
                        $T('Une cabine a peu de rangement : misez sur des vêtements qui se combinent et une seule tenue habillée.', 'Cabins have little storage: pack clothes that mix and match, and just one dressy outfit.'),
                        $T('Prévoyez un petit sac pour les escales avec maillot, crème solaire et gourde.', 'Bring a small day bag for ports with swimwear, sunscreen and a water bottle.'),
                        $T('Serviettes de plage, peignoirs et sèche-cheveux sont fournis à bord.', 'Beach towels, bathrobes and hair dryers are provided on board.'),
                    ]],
                ['key' => 'mal-de-mer', 'slug' => $u('eviter-le-mal-de-mer', 'avoiding-seasickness'), 'category' => 'bord', 'tags' => [$T('Santé', 'Health')],
                    'title' => $T('Éviter le mal de mer', 'Avoiding seasickness'),
                    'excerpt' => $T('Choix de la cabine, regard sur l’horizon et petits gestes : les conseils de notre médecin de bord.', 'Cabin choice, eyes on the horizon and small habits: advice from our ship’s doctor.'),
                    'photo' => ['voyage-croisiere-article-mal-de-mer', 'heart-pulse', $T('Passagère regardant l’horizon depuis le pont d’un navire', 'Woman looking at the horizon from a ship’s deck')],
                    'quote' => $T('« Au milieu et en bas du navire, on ne sent presque rien. »', '“Low and in the middle of the ship, you barely feel a thing.”'),
                    'body' => [
                        $T('Réservez une cabine au centre du navire et sur un pont bas : c’est là que les mouvements sont les plus faibles.', 'Book a cabin midship and on a low deck: that is where motion is smallest.'),
                        $T('Sur le pont, fixez l’horizon et respirez l’air frais plutôt que de rester en cabine.', 'On deck, look at the horizon and breathe fresh air rather than staying in your cabin.'),
                        $T('En cas de besoin, le médecin de bord est disponible 24 h/24.', 'If needed, the ship’s doctor is available around the clock.'),
                    ]],
                ['key' => 'excursions', 'slug' => $u('choisir-ses-excursions', 'choosing-shore-excursions'), 'category' => 'escales', 'tags' => [$T('Excursions', 'Excursions')],
                    'title' => $T('Excursion organisée ou escale libre ?', 'Guided excursion or exploring on your own?'),
                    'excerpt' => $T('Selon le port, la distance et vos envies : comment choisir, escale par escale.', 'Depending on the port, the distance and your interests: how to choose, port by port.'),
                    'photo' => ['voyage-croisiere-article-excursions', 'map', $T('Groupe de voyageurs suivant une guide dans une ruelle ensoleillée', 'Group of travelers following a guide in a sunny lane')],
                    'heading' => $T('La règle des 30 minutes', 'The 30-minute rule'),
                    'body' => [
                        $T('Si le site est à plus de 30 minutes du port, l’excursion organisée est souvent plus sûre et moins chère qu’un taxi.', 'If the site is more than 30 minutes from the port, a guided excursion is often safer and cheaper than a taxi.'),
                        $T('Quand la vieille ville est au pied du navire, partez librement avec le plan remis à bord.', 'When the old town is right by the ship, explore freely with the map handed out on board.'),
                        $T('Gardez toujours une marge : le navire part à l’heure annoncée.', 'Always leave a margin: the ship sails at the announced time.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Croisières', 'Cruises'), 'url' => $cruises],
                    ['label' => $T('Cabines', 'Cabins'), 'url' => $cabins],
                    ['label' => $T('À bord', 'On board'), 'url' => $onboard],
                    ['label' => $T('Escales', 'Ports'), 'url' => $ports],
                    ['label' => $T('Bon à savoir', 'Good to know'), 'url' => $tips],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Réserver', 'Book now'),
                'cta_url' => $contact,
                'announcement' => [$T('Offre', 'Offer'), $T('Cabine balcon au prix de la vue mer sur les départs de mai.', 'Balcony cabin for the ocean view fare on May sailings.'), $T('Voir la croisière', 'View cruise'), $cruise],
                'footer_text' => $T('Croisières en mer et sur les fleuves, en navire à taille humaine ou en voilier : Méditerranée, fjords, Caraïbes et Danube. Croisières et prix présentés à titre d’exemple.', 'Ocean and river cruises on small ships or under sail: Mediterranean, fjords, Caribbean and the Danube. Cruises and fares shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Exemple de croisière', 'Sample cruise'), 'url' => $cruise],
                    ['label' => $T('Cabines', 'Cabins'), 'url' => $cabins],
                    ['label' => $T('Bon à savoir', 'Good to know'), 'url' => $tips],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
