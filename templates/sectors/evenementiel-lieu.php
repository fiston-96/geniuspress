<?php

/*
 * Pack « Lieu de réception » (secteur Événementiel et photographie) : 8 pages, en français et en
 * anglais. Structure propre, tournée vers la visite du domaine : accueil qui s'ouvre sur un
 * accordéon d'images des espaces, chiffres du domaine, tableau des capacités par configuration,
 * plan aérien à points d'intérêt, bandes mariages / séminaires / soirées, formules « à partir
 * de », avis et formulaire « Vérifier la disponibilité » ; espaces en fiches, mariages (jour J
 * en frise), séminaires, traiteur, inspirations (blog et galerie), tarifs, contact et visites.
 * Le nom du domaine, les capacités, les prix et les noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Événementiel et photographie', 'en' => 'Events and photography'],
        'icon' => 'party-popper',
        'keywords' => ['lieu de réception', 'domaine', 'salle de mariage', 'location de salle', 'séminaire', 'château', 'orangerie', 'traiteur', 'réception', 'soirée privée', 'wedding venue', 'event venue', 'estate', 'banquet hall', 'corporate retreat', 'venue hire', 'catering'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $spaces = $u('/nos-espaces', '/our-spaces');
        $weddings = $u('/mariages', '/weddings');
        $seminars = $u('/seminaires', '/corporate-retreats');
        $catering = $u('/traiteur-et-menus', '/catering-and-menus');
        $inspiration = $u('/inspirations', '/inspiration');
        $prices = $u('/tarifs-et-disponibilites', '/rates-and-availability');
        $contact = '/contact';
        $p = 'evenementiel-lieu-';

        $sq = fn (int $m2) => $T(number_format($m2, 0, ',', ' ').' m²', number_format((int) round($m2 * 10.764 / 100) * 100).' sq ft');
        $guests = fn (int $n) => $T($n.' invités', $n.' guests');

        // Les espaces : [slot, icône, alt, nom, texte court].
        $room = [
            'salle' => [$p.'espace-grande-salle', 'landmark', $T('Grande salle de réception aux poutres apparentes dressée pour un banquet avec lustres', 'Large reception hall with exposed beams set for a banquet under chandeliers'), $T('La Grande salle', 'The Great Hall'), $T('Poutres anciennes, parquet et lustres : jusqu’à 280 invités à table.', 'Old beams, wooden floors and chandeliers: up to 280 guests seated.')],
            'orangerie' => [$p.'espace-orangerie', 'sun', $T('Orangerie vitrée lumineuse avec tables rondes et plantes', 'Bright glass orangery with round tables and plants'), $T('L’Orangerie', 'The Orangery'), $T('Une verrière ouverte sur le parc, pour les dîners et les vins d’honneur.', 'A glasshouse opening onto the park, for dinners and cocktail receptions.')],
            'parc' => [$p.'espace-parc', 'tree-pine', $T('Grande pelouse d’un parc arboré avec allée de tilleuls', 'Wide lawn in a wooded park with an avenue of linden trees'), $T('Le Parc', 'The Park'), $T('Douze hectares de pelouses et d’arbres centenaires pour les cérémonies en plein air.', 'Thirty acres of lawns and century-old trees for outdoor ceremonies.')],
            'terrasse' => [$p.'espace-terrasse', 'flower-2', $T('Terrasse en pierre avec mange-debout et vue sur le parc au coucher du soleil', 'Stone terrace with cocktail tables overlooking the park at sunset'), $T('La Terrasse', 'The Terrace'), $T('Le lieu du cocktail, face au couchant, avec bar extérieur.', 'The place for cocktails, facing the sunset, with an outdoor bar.')],
            'voute' => [$p.'espace-salle-voutee', 'flame', $T('Salle voûtée en pierre éclairée aux bougies avec longue table', 'Stone vaulted cellar lit by candles with a long table'), $T('La Salle voûtée', 'The Vaulted Cellar'), $T('Pierres apparentes et lumière douce, pour les dîners intimes et les soirées.', 'Exposed stone and soft light, for intimate dinners and late parties.')],
        ];
        $roomLink = fn (array $r) => [$r[0], $r[1], $r[2], $r[3], $r[4], $spaces];

        $capacities = [
            [$T('Espace', 'Space'), $T('Banquet', 'Banquet'), $T('Cocktail', 'Cocktail'), $T('Théâtre', 'Theater'), $T('Surface', 'Area')],
            [$room['salle'][3], '280', '400', '350', $sq(520)],
            [$room['orangerie'][3], '140', '220', '180', $sq(260)],
            [$room['voute'][3], '60', '100', '80', $sq(120)],
            [$room['terrasse'][3], '—', '250', '—', $sq(300)],
            [$room['parc'][3], $T('350 sous tente', '350 in a marquee'), '600', '400', $T('12 ha', '30 acres')],
        ];

        $reviews = ['eyebrow' => $T('Ils ont fêté ici', 'They celebrated here'), 'title' => $T('Ce que disent nos hôtes', 'What our guests say'), 'score' => $T('4,9 / 5 · 210 avis', '4.9 / 5 · 210 reviews'), 'items' => [
            [$T('La cérémonie sous les tilleuls puis le dîner dans l’Orangerie : nos invités en parlent encore. La coordinatrice a tout géré, même l’orage de 17 h.', 'The ceremony under the linden trees, then dinner in the Orangery: our guests still talk about it. Our coordinator handled everything, even the 5 pm storm.'), '[Prénom Nom]', $T('Mariage, 160 invités', 'Wedding, 160 guests')],
            [$T('Deux jours de séminaire au calme, une salle parfaitement équipée et des pauses dans le parc qui ont fait du bien à toute l’équipe.', 'Two quiet days of meetings, a fully equipped room and breaks in the park that did the whole team good.'), '[Prénom Nom]', $T('Séminaire de direction', 'Leadership retreat')],
            [$T('La Salle voûtée pour mes 40 ans : ambiance bougies, DJ jusqu’à 3 h, aucun voisin à déranger. Parfait.', 'The Vaulted Cellar for my 40th: candlelight, a DJ until 3 am and no neighbors to disturb. Perfect.'), '[Prénom Nom]', $T('Anniversaire, 70 invités', 'Birthday, 70 guests')],
            [$T('Le menu de dégustation nous a convaincus, et le jour J chaque assiette est arrivée chaude, pour 220 personnes.', 'The tasting menu won us over, and on the day every plate arrived hot, for 220 people.'), '[Prénom Nom]', $T('Mariage, 220 invités', 'Wedding, 220 guests')],
        ]];

        $eventTypes = [$T('Mariage', 'Wedding'), $T('Séminaire ou réunion', 'Retreat or meeting'), $T('Soirée d’entreprise', 'Company party'), $T('Anniversaire ou fête de famille', 'Birthday or family celebration'), $T('Autre événement', 'Other event')];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Domaine de réception avec Grande salle, Orangerie, Parc, Terrasse et Salle voûtée : mariages, séminaires et soirées jusqu’à 350 invités. Vérifiez la disponibilité.', 'Event estate with a Great Hall, Orangery, Park, Terrace and Vaulted Cellar: weddings, retreats and parties for up to 350 guests. Check availability.'),
            'sections' => [
                L::accordion($theme, [
                    'tag' => 'h1',
                    'eyebrow' => $T('Domaine des Tilleuls · lieu de réception', 'Linden Estate · event venue'),
                    'title' => $T('Cinq espaces pour vos plus beaux jours', 'Five spaces for your best days'),
                    'text' => $T('Une demeure de caractère, son orangerie et douze hectares de parc, à 40 minutes de [Ville]. Un seul événement par jour : le domaine est à vous.', 'A characterful manor, its orangery and thirty acres of parkland, 40 minutes from [City]. One event per day: the estate is all yours.'),
                    'buttons' => [[$T('Vérifier la disponibilité', 'Check availability'), $prices], [$T('Découvrir les espaces', 'Explore the spaces'), $spaces]],
                    'items' => array_map($roomLink, array_values($room)),
                ]),
                L::facts($theme, ['overlap' => false, 'items' => [
                    ['layout-grid', '5', $T('espaces de réception', 'event spaces')],
                    ['users', '350', $T('invités assis au maximum', 'seated guests at most')],
                    ['tree-pine', $T('12 ha', '30 acres'), $T('de parc arboré', 'of wooded parkland')],
                    ['car', '180', $T('places de parking', 'parking spaces')],
                ]]),
                M::table($theme, ['eyebrow' => $T('Capacités', 'Capacity'), 'title' => $T('Combien d’invités, dans quel espace ?', 'How many guests, in which space?'), 'rows' => $capacities, 'bg' => 'light',
                    'note' => $T('Nombre maximal de personnes par configuration ; espaces combinables pour les grands événements.', 'Maximum guests per layout; spaces can be combined for large events.')]),
                L::hotspots($theme, ['eyebrow' => $T('Plan du domaine', 'Estate map'), 'title' => $T('Tout est à pied, sous les arbres', 'Everything within a short walk'), 'intro' => $T('Survolez les points pour découvrir chaque lieu.', 'Hover the dots to discover each place.'),
                    'photo' => [$p.'plan-aerien', 'map', $T('Vue aérienne d’un domaine avec demeure en pierre, parc et allées d’arbres', 'Aerial view of an estate with a stone manor, parkland and tree-lined paths')],
                    'spots' => [
                        [46, 38, $room['salle'][3], $T('Au rez-de-chaussée de la demeure, accès de plain-pied.', 'Ground floor of the manor, step-free access.')],
                        [62, 44, $room['orangerie'][3], $T('Verrière plein sud, ouverte sur la terrasse.', 'South-facing glasshouse opening onto the terrace.')],
                        [55, 56, $room['terrasse'][3], $T('Cocktail au couchant, bar extérieur.', 'Sunset cocktails, outdoor bar.')],
                        [40, 46, $room['voute'][3], $T('Sous la demeure, isolée pour la musique.', 'Beneath the manor, soundproofed for music.')],
                        [28, 70, $room['parc'][3], $T('Cérémonies laïques et tentes jusqu’à 350 invités.', 'Outdoor ceremonies and marquees for up to 350 guests.')],
                        [80, 22, $T('Parking et suites', 'Parking and suites'), $T('180 places et 14 chambres pour les proches.', '180 spaces and 14 bedrooms for close family.')],
                    ]]),
                L::strips($theme, ['tones' => ['white', 'light'], 'items' => [
                    [$p.'mariage', 'heart', $T('Couple de mariés marchant main dans la main dans une allée d’arbres', 'Newlyweds walking hand in hand along a tree-lined path'), $T('Mariages', 'Weddings'), $T('Le domaine rien que pour vous', 'The whole estate, just for you'), $T('Cérémonie au parc, vin d’honneur sur la terrasse, dîner dans l’Orangerie et fête dans la Salle voûtée : un fil conduit vos invités d’un lieu à l’autre, avec une coordinatrice du domaine à vos côtés.', 'Ceremony in the park, drinks on the terrace, dinner in the Orangery and dancing in the Vaulted Cellar: your guests move from place to place, with an estate coordinator by your side.'), $T('Les mariages', 'Weddings'), $weddings],
                    [$p.'seminaire', 'presentation', $T('Salle de réunion lumineuse avec grande table, écran et vue sur les arbres', 'Bright meeting room with a long table, screen and view of the trees'), $T('Séminaires', 'Retreats'), $T('Travailler au vert, vraiment', 'Work in the countryside, for real'), $T('Salles équipées, fibre, pauses dans le parc et activités d’équipe : une journée d’étude ou trois jours en résidentiel, sans quitter le domaine.', 'Equipped rooms, fiber internet, breaks in the park and team activities: a one-day meeting or three days on site, without leaving the estate.'), $T('Les séminaires', 'Retreats'), $seminars],
                    [$p.'soiree', 'music', $T('Soirée dansante sous guirlandes lumineuses dans une salle en pierre', 'Dance party under string lights in a stone hall'), $T('Soirées', 'Parties'), $T('Anniversaires, galas, fêtes de fin d’année', 'Birthdays, galas, year-end parties'), $T('Musique jusqu’au bout de la nuit sans déranger personne, traiteur maison et navettes vers la ville pour le retour.', 'Music late into the night without disturbing anyone, in-house catering and shuttles back to the city.'), $T('Voir les tarifs', 'See rates'), $prices],
                ]]),
                L::priceList($theme, ['eyebrow' => $T('Formules', 'Packages'), 'title' => $T('À partir de…', 'Starting from…'), 'intro' => $T('Des prix clairs pour vous situer ; le devis final dépend de la date, du nombre d’invités et du menu.', 'Clear prices to get your bearings; the final quote depends on the date, the number of guests and the menu.'), 'groups' => [
                    [$T('Mariages', 'Weddings'), [
                        [$T('Location du domaine, week-end', 'Estate hire, weekend'), $T('dès 4 900 €', 'from $5,300'), $T('Du vendredi 16 h au dimanche 12 h, tous les espaces.', 'Friday 4 pm to Sunday noon, all spaces.')],
                        [$T('Formule tout compris', 'All-inclusive package'), $T('dès 145 € / invité', 'from $155 / guest'), $T('Lieu, traiteur, boissons, mobilier et coordination.', 'Venue, catering, drinks, furniture and coordination.'), $T('Le plus choisi', 'Most popular')],
                        [$T('Cérémonie laïque au parc', 'Outdoor ceremony in the park'), $T('dès 900 €', 'from $950'), $T('Arche, chaises blanches et sonorisation.', 'Arch, white chairs and sound system.')],
                    ]],
                    [$T('Entreprises et soirées', 'Companies and parties'), [
                        [$T('Journée d’étude', 'Day meeting'), $T('dès 79 € / pers.', 'from $85 / person'), $T('Salle équipée, deux pauses et déjeuner.', 'Equipped room, two breaks and lunch.')],
                        [$T('Séminaire résidentiel', 'Overnight retreat'), $T('dès 189 € / pers.', 'from $199 / person'), $T('Journée d’étude, dîner, nuit et petit-déjeuner.', 'Day meeting, dinner, overnight stay and breakfast.')],
                        [$T('Soirée privée', 'Private party'), $T('dès 2 400 €', 'from $2,600'), $T('Salle voûtée ou Orangerie, de 19 h à 3 h.', 'Vaulted Cellar or Orangery, 7 pm to 3 am.')],
                    ]],
                ]]),
                L::reviews($theme, $reviews),
                C::form($theme, ['eyebrow' => $T('Disponibilités', 'Availability'), 'title' => $T('Vérifier la disponibilité', 'Check availability'), 'intro' => $T('Indiquez votre date et votre projet : nous vous répondons sous 24 heures avec les disponibilités et une première estimation.', 'Tell us your date and plans: we reply within 24 hours with availability and a first estimate.'),
                    'bullets' => [$T('Réponse sous 24 heures', 'Reply within 24 hours'), $T('Option gratuite pendant 10 jours', 'Free 10-day hold on your date'), $T('Visite du domaine sur rendez-vous', 'Estate tour by appointment')],
                    'name' => $T('Vérifier la disponibilité', 'Check availability'), 'button' => $T('Vérifier la disponibilité', 'Check availability'), 'success' => $T('Merci ! Nous vous répondons sous 24 heures avec les disponibilités.', 'Thank you! We will reply within 24 hours with availability.'), 'anchor' => 'disponibilite',
                    'fields' => [
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['number', $T('Nombre d’invités', 'Number of guests'), 'invites', true, '50'],
                        ['select', $T('Type d’événement', 'Type of event'), 'type', true, '50', $eventTypes],
                        ['select', $T('Budget global', 'Overall budget'), 'budget', false, '50', [$T('Moins de 10 000 €', 'Under $10,000'), $T('10 000 – 25 000 €', '$10,000 – $25,000'), $T('25 000 – 50 000 €', '$25,000 – $50,000'), $T('Plus de 50 000 €', 'Over $50,000')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['textarea', $T('Votre projet en quelques mots', 'Your plans in a few words'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de mon événement.', 'I agree to be contacted about my event.'), 'consentement', true],
                    ]]),
            ]];

        $pages[] = ['key' => 'spaces', 'slug' => $u('nos-espaces', 'our-spaces'), 'title' => $T('Nos espaces', 'Our spaces'),
            'description' => $T('Grande salle, Orangerie, Parc, Terrasse et Salle voûtée : surfaces, capacités en banquet, cocktail et théâtre, et photos de chaque espace du domaine.', 'Great Hall, Orangery, Park, Terrace and Vaulted Cellar: floor areas, banquet, cocktail and theater capacity, and photos of every space on the estate.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Nos espaces', 'Our spaces'), 'title' => $T('Cinq lieux, un seul domaine', 'Five settings, one estate'), 'intro' => $T('Combinez-les au fil de la journée : cérémonie, cocktail, dîner, fête.', 'Combine them through the day: ceremony, cocktails, dinner, party.')]),
                L::listings($theme, ['eyebrow' => $T('Les espaces', 'The spaces'), 'title' => $T('Capacités et surfaces', 'Capacity and floor area'), 'more' => $T('Demander une visite', 'Request a tour'), 'items' => [
                    [$room['salle'][0], 'landmark', $room['salle'][3], $T('Banquet', 'Banquet'), $guests(280), [['users', $T('400 en cocktail', '400 cocktail')], ['layout-grid', $sq(520)], ['accessibility', $T('Plain-pied', 'Step-free')]], $contact, $T('Rez-de-chaussée de la demeure', 'Manor ground floor')],
                    [$room['orangerie'][0], 'sun', $room['orangerie'][3], $T('Lumière naturelle', 'Natural light'), $guests(140), [['users', $T('220 en cocktail', '220 cocktail')], ['layout-grid', $sq(260)], ['sun', $T('Plein sud', 'South-facing')]], $contact, $T('Face au parc', 'Facing the park')],
                    [$room['voute'][0], 'flame', $room['voute'][3], $T('Soirées', 'Parties'), $guests(60), [['users', $T('100 en cocktail', '100 cocktail')], ['layout-grid', $sq(120)], ['music', $T('Musique jusqu’à 3 h', 'Music until 3 am')]], $contact, $T('Sous la demeure', 'Beneath the manor')],
                    [$room['terrasse'][0], 'flower-2', $room['terrasse'][3], $T('Cocktail', 'Cocktails'), $guests(250), [['layout-grid', $sq(300)], ['sun', $T('Vue au couchant', 'Sunset view')], ['coffee', $T('Bar extérieur', 'Outdoor bar')]], $contact, $T('Entre l’Orangerie et le parc', 'Between the Orangery and the park')],
                    [$room['parc'][0], 'tree-pine', $room['parc'][3], $T('Plein air', 'Outdoors'), $guests(350), [['users', $T('600 en cocktail', '600 cocktail')], ['tent', $T('Tente possible', 'Marquee option')], ['tree-pine', $T('12 ha', '30 acres')]], $contact, $T('Autour de la demeure', 'Around the manor')],
                ]]),
                C::gallery($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Chaque espace, en situation', 'Each space, set up for an event'), 'all' => $T('Tous', 'All'), 'captions' => true, 'bg' => 'light', 'photos' => [
                    [$room['salle'][0], 'landmark', $room['salle'][2], $room['salle'][3]],
                    [$p.'galerie-diner', 'utensils', $T('Dîner de mariage aux chandelles sous des poutres anciennes', 'Candlelit wedding dinner under old beams'), $room['salle'][3]],
                    [$room['orangerie'][0], 'sun', $room['orangerie'][2], $room['orangerie'][3]],
                    [$p.'galerie-table', 'flower-2', $T('Table ronde dressée avec fleurs blanches et verres en cristal', 'Round table set with white flowers and crystal glasses'), $room['orangerie'][3]],
                    [$room['parc'][0], 'tree-pine', $room['parc'][2], $room['parc'][3]],
                    [$p.'mariage-ceremonie', 'heart', $T('Cérémonie de mariage en plein air avec chaises blanches et arche fleurie', 'Outdoor wedding ceremony with white chairs and a floral arch'), $room['parc'][3]],
                    [$room['terrasse'][0], 'flower-2', $room['terrasse'][2], $room['terrasse'][3]],
                    [$p.'galerie-cocktail', 'party-popper', $T('Invités trinquant en tenue de soirée sur une terrasse au coucher du soleil', 'Guests in evening wear raising glasses on a terrace at sunset'), $room['terrasse'][3]],
                    [$room['voute'][0], 'flame', $room['voute'][2], $room['voute'][3]],
                    [$p.'galerie-danse', 'music', $T('Piste de danse animée avec lumières colorées dans une cave voûtée', 'Lively dance floor with colored lights in a vaulted cellar'), $room['voute'][3]],
                ]]),
                B::cta($theme, ['title' => $T('Rien ne vaut une visite', 'Nothing beats a visit'), 'text' => $T('Visites du domaine du mardi au samedi, sur rendez-vous, avec un café dans l’Orangerie.', 'Estate tours Tuesday to Saturday by appointment, with coffee in the Orangery.'), 'buttons' => [[$T('Réserver une visite', 'Book a tour'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'weddings', 'slug' => $u('mariages', 'weddings'), 'title' => $T('Mariages', 'Weddings'),
            'description' => $T('Se marier au domaine : cérémonie au parc, cocktail sur la terrasse, dîner dans l’Orangerie, coordination le jour J et formules à partir de 4 900 €.', 'Get married at the estate: ceremony in the park, cocktails on the terrace, dinner in the Orangery, day-of coordination and packages from $5,300.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Mariages', 'Weddings'), 'title' => $T('Un domaine, une seule noce par jour', 'One estate, one wedding a day'), 'intro' => $T('Du premier café de la visite au dernier slow, une coordinatrice vous accompagne.', 'From the coffee on your first visit to the last slow dance, a coordinator is with you.')]),
                L::overlap($theme, [
                    'photo' => [$p.'mariage-ceremonie', 'heart', $T('Cérémonie de mariage en plein air avec chaises blanches et arche fleurie', 'Outdoor wedding ceremony with white chairs and a floral arch')],
                    'eyebrow' => $T('Votre coordinatrice', 'Your coordinator'), 'title' => $T('Vous profitez, nous orchestrons', 'You enjoy, we orchestrate'),
                    'html' => $T('Rétroplanning, plan de table, horaires des prestataires, plan B en cas de pluie : votre coordinatrice prépare tout avec vous pendant des mois, puis reste sur place jusqu’à la fin de la soirée.', 'Planning timeline, seating chart, supplier schedules, rain plan: your coordinator prepares everything with you for months, then stays on site until the end of the evening.'),
                    'bullets' => [$T('Trois rendez-vous de préparation', 'Three planning meetings'), $T('Dégustation du menu pour deux', 'Menu tasting for two'), $T('Plan B à l’abri pour la cérémonie', 'Covered backup for the ceremony'), $T('14 chambres pour vos proches', '14 bedrooms for your loved ones')],
                    'buttons' => [[$T('Vérifier ma date', 'Check my date'), $prices]],
                ]),
                M::timeline($theme, ['eyebrow' => $T('Le jour J', 'The big day'), 'title' => $T('Une journée type au domaine', 'A typical day at the estate'), 'bg' => 'light', 'items' => [
                    [$T('14 h 00', '2:00 pm'), $T('Préparatifs dans les suites', 'Getting ready in the suites'), $T('Coiffure, maquillage et photos dans les chambres de la demeure.', 'Hair, makeup and photos in the manor bedrooms.')],
                    [$T('16 h 30', '4:30 pm'), $T('Cérémonie sous les tilleuls', 'Ceremony under the linden trees'), $T('Arche fleurie au parc ; repli dans l’Orangerie s’il pleut.', 'Floral arch in the park; the Orangery is the rain backup.')],
                    [$T('17 h 30', '5:30 pm'), $T('Vin d’honneur sur la Terrasse', 'Cocktail hour on the Terrace'), $T('Pièces cocktail, bar extérieur et jeux de jardin pour les enfants.', 'Canapés, outdoor bar and lawn games for children.')],
                    [$T('20 h 00', '8:00 pm'), $T('Dîner dans l’Orangerie', 'Dinner in the Orangery'), $T('Menu servi à table, discours et première danse.', 'Plated dinner, speeches and first dance.')],
                    [$T('23 h 00', '11:00 pm'), $T('Fête dans la Salle voûtée', 'Party in the Vaulted Cellar'), $T('DJ jusqu’à 3 h, sans voisin à déranger, et navettes pour le retour.', 'DJ until 3 am, no neighbors to disturb, and shuttles home.')],
                ]]),
                B::pricing($theme, ['eyebrow' => $T('Formules mariage', 'Wedding packages'), 'title' => $T('Choisissez votre formule', 'Choose your package'), 'intro' => $T('Prix indicatifs ; une option gratuite de dix jours bloque votre date le temps de décider.', 'Indicative prices; a free ten-day hold keeps your date while you decide.'), 'url' => $prices, 'bg' => 'white', 'items' => [
                    [$T('Essentiel', 'Essential'), $T('4 900', '5,300'), $T('€', '$'), $T('le week-end', 'per weekend'), $T('Le domaine à vous, vos prestataires.', 'The estate is yours, with your own suppliers.'),
                        [$T('Tous les espaces du vendredi au dimanche', 'All spaces Friday to Sunday'), $T('Mobilier pour 200 invités', 'Furniture for 200 guests'), $T('Ménage et sécurité', 'Cleaning and security'), $T('-Traiteur et boissons', '-Catering and drinks'), $T('-Coordination le jour J', '-Day-of coordination')], $T('Demander un devis', 'Request a quote')],
                    [$T('Sérénité', 'Serenity'), $T('145', '155'), $T('€', '$'), $T('par invité', 'per guest'), $T('Lieu, traiteur et coordination.', 'Venue, catering and coordination.'),
                        [$T('Location du domaine', 'Estate hire'), $T('Cocktail, dîner et dessert', 'Cocktails, dinner and dessert'), $T('Boissons et vins choisis', 'Selected drinks and wines'), $T('Coordinatrice le jour J', 'Day-of coordinator'), $T('-Brunch du lendemain', '-Next-day brunch')], $T('Demander un devis', 'Request a quote'), true, $T('Le plus choisi', 'Most popular')],
                    [$T('Prestige', 'Prestige'), $T('210', '225'), $T('€', '$'), $T('par invité', 'per guest'), $T('Tout compris, du vendredi au dimanche.', 'All-inclusive, Friday to Sunday.'),
                        [$T('Tout de la formule Sérénité', 'Everything in Serenity'), $T('Brunch du lendemain', 'Next-day brunch'), $T('Suite des mariés et 14 chambres', 'Bridal suite and 14 bedrooms'), $T('Fleurs et décoration', 'Flowers and decor'), $T('Navettes vers la ville', 'Shuttles to the city')], $T('Demander un devis', 'Request a quote')],
                ]]),
            ]];

        $pages[] = ['key' => 'seminars', 'slug' => $u('seminaires', 'corporate-retreats'), 'title' => $T('Séminaires', 'Corporate retreats'),
            'description' => $T('Séminaires et journées d’étude au vert : salles équipées, fibre, 32 chambres, activités d’équipe dans le parc et restauration sur place.', 'Retreats and day meetings in the countryside: equipped rooms, fiber internet, 32 bedrooms, team activities in the park and on-site dining.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Séminaires', 'Corporate retreats'), 'title' => $T('Des idées plus claires, au vert', 'Clearer thinking, in the countryside'), 'intro' => $T('À 40 minutes de [Ville], un domaine entier pour votre équipe, de 10 à 350 personnes.', 'Forty minutes from [City], an entire estate for your team, from 10 to 350 people.')]),
                L::bento($theme, ['eyebrow' => $T('Pourquoi ici', 'Why here'), 'title' => $T('Travailler, respirer, se retrouver', 'Work, breathe, reconnect'), 'rows' => [
                    [['photo', 62, [$p.'seminaire-pleniere', 'presentation', $T('Séminaire en plénière dans une grande salle aux poutres avec écran', 'Plenary session in a large beamed hall with a screen')], $T('Plénière jusqu’à 350 personnes', 'Plenary for up to 350'), $T('Grande salle en théâtre, scène et régie son et lumière.', 'Great Hall in theater layout, stage and sound and lighting desk.')], ['stat', 38, '32', $T('chambres sur place pour les séminaires résidentiels', 'bedrooms on site for overnight retreats'), 'primary']],
                    [['color', 33, 'wifi', $T('Fibre partout', 'Fiber everywhere'), $T('Wifi dédié à votre groupe, jusqu’à 1 Gb/s.', 'Dedicated Wi-Fi for your group, up to 1 Gbps.'), 'light'], ['photo', 34, [$p.'galerie-pause', 'coffee', $T('Pause café en extérieur sur une pelouse avec tables hautes', 'Outdoor coffee break on a lawn with standing tables')], $T('Pauses au parc', 'Breaks in the park'), $T('Café, fruits et grand air.', 'Coffee, fruit and fresh air.')], ['color', 33, 'trophy', $T('Activités d’équipe', 'Team activities'), $T('Rallye, cuisine, course d’orientation dans le parc.', 'Treasure hunt, cooking class, orienteering in the park.'), 'dark']],
                ]]),
                M::table($theme, ['eyebrow' => $T('Équipements', 'Equipment'), 'title' => $T('Ce qui est prévu dans chaque salle', 'What each room includes'), 'bg' => 'light', 'rows' => [
                    [$T('Équipement', 'Equipment'), $room['salle'][3], $room['orangerie'][3], $room['voute'][3]],
                    [$T('Vidéoprojecteur et écran', 'Projector and screen'), $T('Inclus', 'Included'), $T('Inclus', 'Included'), $T('Inclus', 'Included')],
                    [$T('Sonorisation et micros sans fil', 'Sound system and wireless mics'), $T('Inclus', 'Included'), $T('Inclus', 'Included'), $T('En option', 'Optional')],
                    [$T('Scène et régie lumière', 'Stage and lighting desk'), $T('Inclus', 'Included'), $T('En option', 'Optional'), '—'],
                    [$T('Visioconférence', 'Video conferencing'), $T('Inclus', 'Included'), $T('Inclus', 'Included'), $T('En option', 'Optional')],
                    [$T('Lumière du jour', 'Daylight'), $T('Oui', 'Yes'), $T('Oui, verrière', 'Yes, glass roof'), $T('Non', 'No')],
                ], 'note' => $T('Paperboards, papeterie, eau et wifi fournis dans toutes les salles.', 'Flip charts, stationery, water and Wi-Fi provided in every room.')]),
                C::form($theme, ['eyebrow' => $T('Devis séminaire', 'Retreat quote'), 'title' => $T('Votre séminaire en quelques lignes', 'Your retreat in a few lines'), 'intro' => $T('Nous revenons vers vous sous 24 heures ouvrées avec un programme et un devis détaillé.', 'We get back to you within one business day with a program and a detailed quote.'),
                    'bullets' => [$T('Devis détaillé par personne', 'Detailed per-person quote'), $T('Facture au nom de l’entreprise', 'Invoice in your company’s name'), $T('Paiement par carte bancaire, virement ou paiement mobile', 'Payment by card, bank transfer or mobile payment')],
                    'name' => $T('Devis séminaire', 'Retreat quote'), 'button' => $T('Recevoir mon devis', 'Get my quote'), 'success' => $T('Merci ! Votre devis arrive sous 24 heures ouvrées.', 'Thank you! Your quote will arrive within one business day.'), 'anchor' => 'devis',
                    'fields' => [
                        ['text', $T('Entreprise', 'Company'), 'entreprise', true, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['date', $T('Date d’arrivée', 'Arrival date'), 'date', true, '33'],
                        ['number', $T('Participants', 'Attendees'), 'participants', true, '33'],
                        ['select', $T('Format', 'Format'), 'format', false, '33', [$T('Journée d’étude', 'Day meeting'), $T('Séminaire résidentiel', 'Overnight retreat'), $T('Soirée d’entreprise', 'Company party')]],
                        ['checkboxes', $T('Vos besoins', 'Your needs'), 'besoins', false, '100', [$T('Hébergement', 'Accommodation'), $T('Activité d’équipe', 'Team activity'), $T('Dîner de gala', 'Gala dinner'), $T('Navette depuis la gare', 'Station shuttle')]],
                        ['textarea', $T('Précisions', 'Details'), 'message', false],
                    ]]),
            ]];

        $pages[] = ['key' => 'catering', 'slug' => $u('traiteur-et-menus', 'catering-and-menus'), 'title' => $T('Traiteur et menus', 'Catering and menus'),
            'description' => $T('La cuisine du domaine : cocktails, dîners servis à table, brunch du lendemain, menus enfants, dégustation et régimes particuliers, avec des produits de saison.', 'The estate kitchen: cocktails, plated dinners, next-day brunch, children’s menus, tastings and special diets, with seasonal produce.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Traiteur et menus', 'Catering and menus'), 'title' => $T('Une cuisine faite sur place', 'Cooked right here'), 'intro' => $T('Notre chef et sa brigade cuisinent tout au domaine, avec les producteurs de la région.', 'Our chef and kitchen team cook everything on site, with local growers.')]),
                L::statement($theme, ['eyebrow' => $T('Le mot du chef', 'From the chef'), 'text' => $T('« Une assiette de fête doit arriver chaude, belle et généreuse, que vous soyez 20 ou 300. C’est pour cela que nous cuisinons ici, à quelques pas de vos invités. »', '“A celebration plate should arrive hot, beautiful and generous, whether you are 20 or 300. That is why we cook here, a few steps from your guests.”'), 'source' => $T('[Prénom Nom], chef du domaine', '[First Last], estate chef')]),
                L::priceList($theme, ['eyebrow' => $T('La carte', 'The menu'), 'title' => $T('Menus et tarifs par invité', 'Menus and per-guest prices'), 'intro' => $T('Boissons non comprises sauf mention ; menus adaptés à la saison.', 'Drinks not included unless stated; menus follow the seasons.'), 'groups' => [
                    [$T('Cocktail', 'Cocktail hour'), [
                        [$T('Vin d’honneur, 8 pièces', 'Reception, 8 canapés'), $T('18 €', '$19'), $T('Pièces froides et chaudes, une heure de service.', 'Hot and cold canapés, one hour of service.')],
                        [$T('Cocktail dînatoire, 18 pièces', 'Cocktail dinner, 18 bites'), $T('46 €', '$49'), $T('Ateliers en direct : plancha, risotto, fromages.', 'Live stations: grill, risotto, cheese.'), $T('Populaire', 'Popular')],
                        [$T('Bar à cocktails', 'Cocktail bar'), $T('14 €', '$15'), $T('Trois cocktails maison, avec et sans alcool.', 'Three house cocktails, with and without alcohol.')],
                    ]],
                    [$T('Dîners servis à table', 'Plated dinners'), [
                        [$T('Menu Tilleul', 'Linden menu'), $T('68 €', '$72'), $T('Entrée, plat, dessert et café.', 'Starter, main, dessert and coffee.')],
                        [$T('Menu Orangerie', 'Orangery menu'), $T('89 €', '$95'), $T('Mise en bouche, entrée, plat, fromages et dessert.', 'Amuse-bouche, starter, main, cheese and dessert.'), $T('Le plus choisi', 'Most popular')],
                        [$T('Menu Domaine', 'Estate menu'), $T('115 €', '$122'), $T('Six temps, accords mets et vins inclus.', 'Six courses, wine pairings included.')],
                    ]],
                    [$T('Le lendemain', 'The next day'), [
                        [$T('Brunch du domaine', 'Estate brunch'), $T('32 €', '$34'), $T('Viennoiseries, œufs, salades, fruits et jus pressés.', 'Pastries, eggs, salads, fruit and fresh juice.')],
                        [$T('Barbecue au parc', 'Barbecue in the park'), $T('38 €', '$40'), $T('Grillades, légumes de saison et desserts.', 'Grilled meats, seasonal vegetables and desserts.')],
                    ]],
                    [$T('Enfants et boissons', 'Children and drinks'), [
                        [$T('Menu enfant', 'Children’s menu'), $T('22 €', '$24'), $T('Jusqu’à 12 ans, plat, dessert et animation.', 'Up to age 12, main, dessert and entertainment.')],
                        [$T('Forfait boissons', 'Drinks package'), $T('29 €', '$31'), $T('Vins, softs, eaux et café pendant le dîner.', 'Wine, soft drinks, water and coffee with dinner.')],
                    ]],
                ]]),
                L::tabs($theme, ['eyebrow' => $T('Bon à savoir', 'Good to know'), 'title' => $T('Notre façon de cuisiner', 'How we cook'), 'bg' => 'white',
                    'photo' => [$p.'traiteur', 'chef-hat', $T('Chef dressant des assiettes gastronomiques dans une cuisine professionnelle', 'Chef plating fine-dining dishes in a professional kitchen')],
                    'items' => [
                        [$T('Dégustation', 'Tasting'), L::listHtml($T('Pour les mariages et les dîners de plus de 80 invités, une dégustation est offerte.', 'For weddings and dinners of more than 80 guests, a tasting is included.'), [[$T('Quand', 'When'), $T('quatre à six mois avant l’événement', 'four to six months before the event')], [$T('Pour qui', 'For whom'), $T('deux personnes, troisième couvert à 45 €', 'two people, a third guest for $48')], [$T('Choix', 'Choice'), $T('deux entrées, deux plats, deux desserts', 'two starters, two mains, two desserts')]])],
                        [$T('Régimes et allergies', 'Diets and allergies'), L::listHtml(null, [$T('Menus végétariens et végétaliens sans supplément', 'Vegetarian and vegan menus at no extra cost'), $T('Sans gluten et sans lactose sur demande', 'Gluten-free and dairy-free on request'), $T('Les quatorze allergènes signalés sur chaque menu', 'All major allergens marked on every menu'), $T('Plats halal ou casher par un partenaire agréé', 'Halal or kosher dishes through a certified partner')])],
                        [$T('Produits', 'Produce'), L::listHtml($T('Nous travaillons avec une quinzaine de producteurs à moins de 50 km.', 'We work with about fifteen growers within 30 miles.'), [[$T('Légumes', 'Vegetables'), $T('maraîcher bio du village voisin', 'organic market garden next door')], [$T('Viandes', 'Meat'), $T('éleveurs de la région', 'regional farmers')], [$T('Herbes', 'Herbs'), $T('potager du domaine', 'the estate kitchen garden')]])],
                        [$T('Boissons', 'Drinks'), L::listHtml(null, [$T('Droit de bouchon possible pour vos propres vins', 'Corkage available for your own wines'), $T('Fontaine à champagne et bar à cocktails', 'Champagne tower and cocktail bar'), $T('Softs et cocktails sans alcool à volonté', 'Unlimited soft drinks and mocktails')])],
                    ]]),
            ]];

        $pages[] = ['key' => 'inspiration', 'slug' => $u('inspirations', 'inspiration'), 'title' => $T('Inspirations', 'Inspiration'),
            'description' => $T('Inspirations pour votre événement au domaine : idées de décoration, conseils d’organisation, mariages et séminaires réels en photos.', 'Inspiration for your event at the estate: decor ideas, planning tips, and real weddings and retreats in pictures.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Inspirations', 'Inspiration'), 'title' => $T('Idées, conseils et vrais événements', 'Ideas, tips and real events'), 'intro' => $T('Le journal du domaine, écrit par l’équipe et nourri des fêtes de nos hôtes.', 'The estate journal, written by the team and inspired by our guests’ celebrations.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 5, 'more' => $T('Lire l’article', 'Read the article')]),
                C::gallery($theme, ['eyebrow' => $T('Galerie', 'Gallery'), 'title' => $T('Ils ont fait la fête ici', 'Celebrations at the estate'), 'all' => $T('Tout', 'All'), 'bg' => 'light', 'cols' => 4, 'photos' => [
                    [$p.'mariage', 'heart', $T('Couple de mariés marchant main dans la main dans une allée d’arbres', 'Newlyweds walking hand in hand along a tree-lined path'), $T('Mariages', 'Weddings')],
                    [$p.'galerie-bouquet', 'flower-2', $T('Bouquet de mariée champêtre posé sur une table en bois', 'Rustic bridal bouquet on a wooden table'), $T('Mariages', 'Weddings')],
                    [$p.'galerie-gateau', 'cake', $T('Pièce montée blanche décorée de fleurs fraîches', 'White tiered wedding cake decorated with fresh flowers'), $T('Mariages', 'Weddings')],
                    [$p.'mariage-ceremonie', 'heart', $T('Cérémonie de mariage en plein air avec chaises blanches et arche fleurie', 'Outdoor wedding ceremony with white chairs and a floral arch'), $T('Mariages', 'Weddings')],
                    [$p.'seminaire', 'presentation', $T('Salle de réunion lumineuse avec grande table, écran et vue sur les arbres', 'Bright meeting room with a long table, screen and view of the trees'), $T('Entreprises', 'Companies')],
                    [$p.'galerie-pause', 'coffee', $T('Pause café en extérieur sur une pelouse avec tables hautes', 'Outdoor coffee break on a lawn with standing tables'), $T('Entreprises', 'Companies')],
                    [$p.'soiree', 'music', $T('Soirée dansante sous guirlandes lumineuses dans une salle en pierre', 'Dance party under string lights in a stone hall'), $T('Soirées', 'Parties')],
                    [$p.'galerie-danse', 'music', $T('Piste de danse animée avec lumières colorées dans une cave voûtée', 'Lively dance floor with colored lights in a vaulted cellar'), $T('Soirées', 'Parties')],
                ]]),
                L::carousel($theme, ['eyebrow' => $T('Ambiances', 'Styles'), 'title' => $T('Quatre façons d’habiller le domaine', 'Four ways to dress the estate'), 'per_view' => 4, 'items' => [
                    [$p.'ambiance-champetre', 'leaf', $T('Longue table en bois dans l’herbe avec fleurs des champs et bougies', 'Long wooden table on the grass with wildflowers and candles'), $T('Champêtre', 'Country'), $T('Tables en bois, fleurs des champs, dîner sous les arbres.', 'Wooden tables, wildflowers, dinner under the trees.'), $inspiration],
                    [$p.'ambiance-chic', 'gem', $T('Table élégante avec nappe blanche, chandeliers dorés et verres en cristal', 'Elegant table with white linen, gold candelabras and crystal glasses'), $T('Chic intemporel', 'Timeless chic'), $T('Nappes blanches, dorures et chandeliers dans la Grande salle.', 'White linen, gold accents and candelabras in the Great Hall.'), $inspiration],
                    [$p.'ambiance-boheme', 'sun', $T('Décor bohème avec tapis, coussins et herbes de pampa en plein air', 'Boho outdoor setting with rugs, cushions and pampas grass'), $T('Bohème', 'Boho'), $T('Tapis, pampas et lounge sur la terrasse au coucher du soleil.', 'Rugs, pampas and a lounge on the terrace at sunset.'), $inspiration],
                    [$p.'ambiance-hiver', 'flame', $T('Salle aux bougies avec cheminée et décor de branches en hiver', 'Candlelit room with a fireplace and winter branch decor'), $T('Hiver', 'Winter'), $T('Cheminées allumées, bougies et velours dans la Salle voûtée.', 'Lit fireplaces, candles and velvet in the Vaulted Cellar.'), $inspiration],
                ]]),
            ]];

        $pages[] = ['key' => 'rates', 'slug' => $u('tarifs-et-disponibilites', 'rates-and-availability'), 'title' => $T('Tarifs et disponibilités', 'Rates and availability'),
            'description' => $T('Tarifs de location du domaine selon la saison, conditions de réservation, acompte, option gratuite de dix jours et demande de disponibilité en ligne.', 'Estate hire rates by season, booking terms, deposit, free ten-day hold and online availability request.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Tarifs et disponibilités', 'Rates and availability'), 'title' => $T('Des prix clairs, saison par saison', 'Clear prices, season by season'), 'intro' => $T('Location du domaine seul ; traiteur, boissons et hébergement en supplément.', 'Estate hire only; catering, drinks and accommodation are extra.')]),
                B::pricing($theme, ['eyebrow' => $T('Location du domaine', 'Estate hire'), 'title' => $T('Le week-end, selon la saison', 'Weekend rates by season'), 'intro' => $T('En semaine, comptez 40 % de moins : idéal pour les séminaires et les petits mariages.', 'Weekdays are 40% less: ideal for retreats and small weddings.'), 'url' => '#disponibilite', 'items' => [
                    [$T('Hiver', 'Winter'), $T('4 900', '5,300'), $T('€', '$'), $T('le week-end', 'per weekend'), $T('De novembre à mars.', 'November to March.'),
                        [$T('Tous les espaces intérieurs', 'All indoor spaces'), $T('Cheminées et chauffage inclus', 'Fireplaces and heating included'), $T('Mobilier pour 200 invités', 'Furniture for 200 guests'), $T('-Cérémonie au parc', '-Ceremony in the park')], $T('Vérifier ma date', 'Check my date')],
                    [$T('Mi-saison', 'Shoulder season'), $T('6 400', '6,900'), $T('€', '$'), $T('le week-end', 'per weekend'), $T('Avril, mai et octobre.', 'April, May and October.'),
                        [$T('Tous les espaces', 'All spaces'), $T('Cérémonie au parc', 'Ceremony in the park'), $T('Mobilier pour 250 invités', 'Furniture for 250 guests'), $T('Coordinatrice le jour J', 'Day-of coordinator')], $T('Vérifier ma date', 'Check my date'), true, $T('Meilleur rapport', 'Best value')],
                    [$T('Haute saison', 'Peak season'), $T('8 900', '9,600'), $T('€', '$'), $T('le week-end', 'per weekend'), $T('De juin à septembre.', 'June to September.'),
                        [$T('Tous les espaces', 'All spaces'), $T('Cérémonie au parc', 'Ceremony in the park'), $T('Mobilier pour 350 invités', 'Furniture for 350 guests'), $T('Coordinatrice et régisseur', 'Coordinator and stage manager')], $T('Vérifier ma date', 'Check my date')],
                ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Réserver le domaine', 'Booking the estate'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Combien de temps à l’avance réserver ?', 'How far ahead should we book?'), $T('Douze à dix-huit mois pour un samedi de juin à septembre ; trois à six mois pour un séminaire en semaine.', 'Twelve to eighteen months for a Saturday from June to September; three to six months for a weekday retreat.')],
                    [$T('Puis-je bloquer une date sans payer ?', 'Can I hold a date without paying?'), $T('Oui, une option gratuite de dix jours garde votre date pendant que vous réfléchissez.', 'Yes, a free ten-day hold keeps your date while you decide.')],
                    [$T('Quel acompte faut-il verser ?', 'What deposit is required?'), $T('30 % à la signature, le solde un mois avant l’événement, par carte bancaire, virement ou paiement mobile.', '30% on signing, the balance one month before the event, by card, bank transfer or mobile payment.')],
                    [$T('Peut-on venir avec son traiteur ?', 'Can we bring our own caterer?'), $T('Avec la formule Essentiel, oui : votre traiteur dispose d’une cuisine de réchauffe équipée.', 'With the Essential package, yes: your caterer gets a fully equipped warming kitchen.')],
                    [$T('Jusqu’à quelle heure peut-on faire la fête ?', 'How late can the party go?'), $T('Jusqu’à 3 h dans la Salle voûtée, isolée du reste du domaine ; jusqu’à 1 h en extérieur.', 'Until 3 am in the Vaulted Cellar, soundproofed from the rest of the estate; until 1 am outdoors.')],
                    [$T('Que se passe-t-il en cas d’annulation ?', 'What if we need to cancel?'), $T('Le report est gratuit une fois jusqu’à six mois avant ; les conditions d’annulation figurent au contrat.', 'One free postponement up to six months before; cancellation terms are set out in the contract.')],
                ]]),
                C::form($theme, ['eyebrow' => $T('Disponibilités', 'Availability'), 'title' => $T('Votre date est-elle libre ?', 'Is your date available?'), 'intro' => $T('Donnez-nous deux ou trois dates possibles : nous vous disons lesquelles sont libres et nous posons une option.', 'Give us two or three possible dates: we tell you which are free and place a hold.'),
                    'bullets' => [$T('Option gratuite de dix jours', 'Free ten-day hold'), $T('Brochure tarifaire complète', 'Full rates brochure'), $T('Visite proposée dans la semaine', 'Tour offered within the week')],
                    'name' => $T('Demande de disponibilité', 'Availability request'), 'button' => $T('Vérifier la disponibilité', 'Check availability'), 'success' => $T('Merci ! Nous vous répondons sous 24 heures.', 'Thank you! We will reply within 24 hours.'), 'anchor' => 'disponibilite',
                    'fields' => [
                        ['date', $T('Première date', 'First choice'), 'date_1', true, '50'],
                        ['date', $T('Autre date possible', 'Alternative date'), 'date_2', false, '50'],
                        ['select', $T('Type d’événement', 'Type of event'), 'type', true, '50', $eventTypes],
                        ['number', $T('Nombre d’invités', 'Number of guests'), 'invites', true, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de mon événement.', 'I agree to be contacted about my event.'), 'consentement', true],
                    ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez le domaine : téléphone, e-mail, adresse et horaires des visites du lieu, du mardi au samedi sur rendez-vous.', 'Contact the estate: phone, email, address and venue tour hours, Tuesday to Saturday by appointment.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Venez voir le domaine', 'Come and see the estate'), 'intro' => $T('Une visite d’une heure suffit pour imaginer votre événement.', 'A one-hour tour is all it takes to picture your event.')]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Indiquez la date envisagée et le nombre d’invités : nous vous répondons sous 24 heures.', 'Include your preferred date and guest count: we reply within 24 hours.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['car', $T('À 40 minutes de [Ville], parking sur place', '40 minutes from [City], on-site parking')],
                    ], 'social' => ['instagram', 'facebook', 'pinterest', 'whatsapp'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('Visites du lieu', 'Venue tours'), 'title' => $T('Quand visiter ?', 'When to visit'), 'bg' => 'light',
                    'photo' => [$p.'visite', 'castle', $T('Façade d’une demeure en pierre avec perron et allée de gravier', 'Stone manor facade with front steps and a gravel drive')],
                    'hours' => [[$T('Mardi – vendredi', 'Tuesday – Friday'), $T('10 h – 18 h', '10 am – 6 pm')], [$T('Samedi', 'Saturday'), $T('10 h – 13 h', '10 am – 1 pm'), true], [$T('Premier samedi du mois', 'First Saturday of the month'), $T('Portes ouvertes, 14 h – 18 h', 'Open house, 2 pm – 6 pm')], [$T('Dimanche et lundi', 'Sunday and Monday'), $T('Événements privés', 'Private events')]],
                    'items' => [['calendar-check', $T('Visite sur rendez-vous, environ une heure', 'Tours by appointment, about one hour')], ['coffee', $T('Café offert dans l’Orangerie', 'Coffee in the Orangery on us')], ['accessibility', $T('Espaces principaux accessibles de plain-pied', 'Main spaces with step-free access')]],
                    'buttons' => [[$T('Vérifier la disponibilité', 'Check availability'), $prices]]]),
            ]];

        $blog = [
            'base' => $u('inspirations', 'inspiration'),
            'title' => $T('Inspirations', 'Inspiration'),
            'categories' => [
                'mariages' => [$T('Mariages', 'Weddings'), $T('Organisation, décoration et vrais mariages.', 'Planning, decor and real weddings.')],
                'entreprises' => [$T('Entreprises', 'Companies'), $T('Séminaires, soirées et journées d’équipe.', 'Retreats, parties and team days.')],
                'saisons' => [$T('Saisons', 'Seasons'), $T('Le domaine au fil de l’année.', 'The estate through the year.')],
            ],
            'posts' => [
                ['key' => 'retroplanning', 'slug' => $u('retroplanning-mariage', 'wedding-planning-timeline'), 'category' => 'mariages', 'tags' => [$T('Organisation', 'Planning')],
                    'title' => $T('Le rétroplanning d’un mariage, de J-18 mois au jour J', 'Your wedding timeline, from 18 months out to the big day'),
                    'excerpt' => $T('Lieu, traiteur, photographe, faire-part : ce qu’il faut réserver, et quand.', 'Venue, caterer, photographer, invitations: what to book, and when.'),
                    'photo' => [$p.'article-retroplanning', 'calendar-days', $T('Carnet de mariage ouvert avec calendrier, échantillons de tissu et alliances', 'Open wedding planner with a calendar, fabric swatches and rings')],
                    'heading' => $T('Réserver dans le bon ordre', 'Book in the right order'),
                    'body' => [
                        $T('Commencez par le lieu et la date : tout le reste en dépend, du traiteur au nombre d’invités possible.', 'Start with the venue and the date: everything else depends on them, from the caterer to the guest count.'),
                        $T('Photographe, musiciens et officiant se réservent ensuite, entre douze et neuf mois avant.', 'Photographer, musicians and officiant come next, nine to twelve months ahead.'),
                        $T('Le plan de table se termine deux semaines avant : votre coordinatrice le transmet au traiteur.', 'Finish the seating chart two weeks before: your coordinator passes it on to the caterer.'),
                    ]],
                ['key' => 'seminaire-reussi', 'slug' => $u('reussir-son-seminaire-au-vert', 'planning-a-successful-retreat'), 'category' => 'entreprises', 'tags' => [$T('Séminaires', 'Retreats')],
                    'title' => $T('Réussir son séminaire au vert', 'How to run a great countryside retreat'),
                    'excerpt' => $T('Un objectif clair, des pauses dehors, une activité commune : la recette d’un séminaire utile.', 'A clear goal, outdoor breaks and a shared activity: the recipe for a useful retreat.'),
                    'photo' => [$p.'article-seminaire', 'users', $T('Équipe en cercle sur une pelouse pendant un atelier en plein air', 'Team sitting in a circle on a lawn during an outdoor workshop')],
                    'quote' => $T('« Les meilleures décisions se prennent souvent pendant la pause, pas pendant la réunion. »', '“The best decisions are often made during the break, not during the meeting.”'),
                    'body' => [
                        $T('Fixez un seul objectif principal et annoncez-le avant le départ : chacun arrive préparé.', 'Set one main goal and share it before you leave: everyone arrives prepared.'),
                        $T('Alternez séances courtes et pauses au grand air ; l’attention remonte nettement après une marche.', 'Alternate short sessions with outdoor breaks; attention picks up noticeably after a walk.'),
                        $T('Terminez par une activité commune et un dîner : c’est là que l’équipe se retrouve vraiment.', 'End with a shared activity and dinner: that is when the team really reconnects.'),
                    ]],
                ['key' => 'mariage-hiver', 'slug' => $u('se-marier-en-hiver', 'winter-weddings'), 'category' => 'saisons', 'tags' => [$T('Hiver', 'Winter')],
                    'title' => $T('Pourquoi se marier en hiver', 'Why choose a winter wedding'),
                    'excerpt' => $T('Cheminées, bougies, prix plus doux et dates disponibles : les atouts de la saison froide.', 'Fireplaces, candlelight, gentler prices and open dates: the perks of the cold season.'),
                    'photo' => [$p.'article-hiver', 'flame', $T('Couple de mariés près d’une cheminée allumée dans une salle décorée de bougies', 'Newlyweds by a lit fireplace in a candle-filled room')],
                    'heading' => $T('Une ambiance impossible en été', 'A mood summer can’t match'),
                    'body' => [
                        $T('De novembre à mars, la location du domaine coûte près de 45 % de moins qu’en haute saison.', 'From November to March, estate hire costs almost 45% less than in peak season.'),
                        $T('Les cheminées de la Grande salle et les bougies de la Salle voûtée créent une atmosphère chaleureuse.', 'The Great Hall fireplaces and the Vaulted Cellar candles create a warm atmosphere.'),
                        $T('Vos invités sont aussi plus disponibles : moins de mariages, moins de vacances déjà prévues.', 'Your guests are also more available: fewer weddings and fewer vacations already booked.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Espaces', 'Spaces'), 'url' => $spaces],
                    ['label' => $T('Mariages', 'Weddings'), 'url' => $weddings],
                    ['label' => $T('Séminaires', 'Retreats'), 'url' => $seminars],
                    ['label' => $T('Traiteur', 'Catering'), 'url' => $catering],
                    ['label' => $T('Inspirations', 'Inspiration'), 'url' => $inspiration],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Vérifier la disponibilité', 'Check availability'),
                'cta_url' => $prices,
                'announcement' => [$T('Portes ouvertes', 'Open house'), $T('Visitez le domaine chaque premier samedi du mois, de 14 h à 18 h.', 'Tour the estate every first Saturday of the month, 2 pm to 6 pm.'), $T('Réserver une visite', 'Book a tour'), $contact],
                'footer_text' => $T('Domaine des Tilleuls : demeure, orangerie et parc de douze hectares pour mariages, séminaires et soirées, à 40 minutes de [Ville]. Espaces, capacités et tarifs présentés à titre d’exemple.', 'Linden Estate: manor, orangery and thirty acres of parkland for weddings, retreats and parties, 40 minutes from [City]. Spaces, capacity and rates shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Nos espaces', 'Our spaces'), 'url' => $spaces],
                    ['label' => $T('Tarifs et disponibilités', 'Rates and availability'), 'url' => $prices],
                    ['label' => $T('Traiteur et menus', 'Catering and menus'), 'url' => $catering],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
