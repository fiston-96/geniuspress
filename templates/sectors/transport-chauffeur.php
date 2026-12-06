<?php

/*
 * Pack « Transport et automobile » — chauffeur privé haut de gamme : 8 pages, en
 * français et en anglais. Transferts aéroport et gares, mise à disposition,
 * flotte, tarifs, comptes entreprises, mariages et événements, journal et
 * réservation. Composition propre au pack : diaporama plein écran, réservation
 * sur fond sombre juste dessous, flotte en accordéon d'images, carte des tarifs.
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
        'icon' => 'car',
        'keywords' => ['chauffeur privé', 'VTC', 'transfert aéroport', 'mise à disposition', 'voiture avec chauffeur', 'limousine', 'navette', 'mariage', 'chauffeur service', 'private driver', 'airport transfer', 'limo', 'black car', 'executive car service', 'hourly hire', 'wedding car'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $services = '/services';
        $fleet = $u('/flotte', '/fleet');
        $rates = $u('/tarifs', '/rates');
        $business = $u('/entreprises', '/business');
        $events = $u('/mariages-et-evenements', '/weddings-and-events');
        $journal = '/journal';
        $contact = '/contact';
        $cur = $T('€', '$');

        // Véhicules : une même photo pour la même voiture, sur toutes les pages.
        $sedan = ['transport-chauffeur-berline', 'car', $T('Berline noire haut de gamme garée devant l’entrée éclairée d’un hôtel, le soir', 'Black luxury sedan parked at a lit hotel entrance in the evening')];
        $suv = ['transport-chauffeur-suv', 'car', $T('SUV noir de luxe roulant sur une route sinueuse au crépuscule', 'Black luxury SUV driving on a winding road at dusk')];
        $van = ['transport-chauffeur-van', 'bus', $T('Van noir aux portes coulissantes ouvertes sur des sièges en cuir', 'Black van with sliding doors open onto leather seats')];
        $minibus = ['transport-chauffeur-minibus', 'bus', $T('Minibus noir de tourisme garé devant un centre de congrès moderne', 'Black executive minibus parked in front of a modern convention center')];
        $vehicles = [$T('Berline affaires', 'Business sedan'), $T('Berline prestige', 'Luxury sedan'), 'SUV', $T('Van (7 places)', 'Van (7 seats)'), $T('Minibus (16 places)', 'Minibus (16 seats)')];

        $bookingFields = [
            ['date', $T('Date', 'Date'), 'date', true, '50'],
            ['text', $T('Heure de prise en charge', 'Pickup time'), 'heure', true, '50', null, $T('Ex. : 14 h 30', 'E.g. 2:30 pm')],
            ['text', $T('Lieu de prise en charge', 'Pickup location'), 'depart', true, '100', null, $T('Adresse, aéroport, gare ou hôtel', 'Address, airport, station or hotel')],
            ['text', $T('Destination', 'Destination'), 'destination', true, '100', null, $T('Adresse ou « mise à disposition »', 'Address or “hourly hire”')],
            ['select', $T('Passagers', 'Passengers'), 'passagers', true, '50', ['1', '2', '3', '4', '5 – 7', '8 – 16']],
            ['select', $T('Type de véhicule', 'Vehicle type'), 'vehicule', true, '50', $vehicles],
            ['text', $T('Nom et prénom', 'Full name'), 'nom', true, '50'],
            ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
            ['email', $T('E-mail', 'Email'), 'email', true],
        ];
        $testimonials = ['eyebrow' => $T('Ils ont voyagé avec nous', 'Our passengers'), 'title' => $T('Le calme, de porte à porte', 'Calm, from door to door'), 'items' => [
            [$T('Vol retardé de deux heures, et pourtant mon chauffeur m’attendait à la sortie, pancarte à la main et bouteille d’eau fraîche dans la voiture.', 'My flight was two hours late, yet my driver was waiting at arrivals, sign in hand and chilled water in the car.'), '[Prénom Nom]', $T('Directrice commerciale, en déplacement', 'Sales director, traveling for work')],
            [$T('Le jour de notre mariage, tout était parfait : voiture fleurie, chauffeur souriant et discret, horaires tenus à la minute.', 'On our wedding day, everything was perfect: a flower-decked car, a smiling and discreet driver, timing kept to the minute.'), '[Prénom Nom]', $T('Jeunes mariés', 'Newlyweds')],
            [$T('Nous confions tous les déplacements de nos invités à cette équipe. Une facture mensuelle, zéro souci.', 'We entrust all our guests’ travel to this team. One monthly invoice, zero hassle.'), '[Prénom Nom]', $T('Office manager, cabinet d’avocats', 'Office manager, law firm')],
            [$T('Une berline impeccable et une conduite si douce que j’ai pu préparer ma réunion pendant tout le trajet.', 'An immaculate sedan and such a smooth ride that I prepared my meeting the whole way.'), '[Prénom Nom]', $T('Consultant international', 'International consultant')],
        ]];
        $cta = ['title' => $T('Votre chauffeur vous attend', 'Your driver is waiting'), 'text' => $T('Réservation confirmée en moins d’une heure, de jour comme de nuit. Prix fixé à la réservation.', 'Booking confirmed in under an hour, day or night. Price fixed when you book.'),
            'buttons' => [[$T('Réserver un chauffeur', 'Book a driver'), $contact, 'accent'], [$T('Voir les tarifs', 'See rates'), $rates, 'outline-light']]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Chauffeur privé haut de gamme : transferts aéroport et gares, mise à disposition, voyages d’affaires, mariages et événements, 24 h/24.', 'Premium private chauffeur: airport and station transfers, hourly hire, business travel, weddings and events, 24/7.'),
            'sections' => [
                L::heroSlider($theme, ['slides' => [
                    ['transport-chauffeur-aeroport', 'plane', $T('Chauffeur en costume sombre ouvrant la portière arrière d’une berline noire devant un terminal d’aéroport', 'Chauffeur in a dark suit opening the rear door of a black sedan outside an airport terminal'),
                        $T('Transferts aéroport', 'Airport transfers'), $T('Votre chauffeur vous attend à l’arrivée', 'Your driver meets you at arrivals'), $T('Suivi de votre vol, accueil personnalisé et attente offerte en cas de retard.', 'Flight tracking, personal meet and greet, and free waiting time if you are delayed.'), $T('Réserver un transfert', 'Book a transfer'), '#reservation'],
                    ['transport-chauffeur-affaires', 'briefcase', $T('Homme d’affaires travaillant sur un ordinateur portable à l’arrière d’une voiture de luxe', 'Businessman working on a laptop in the back seat of a luxury car'),
                        $T('Voyages d’affaires', 'Business travel'), $T('Votre bureau sur la route', 'Your office on the road'), $T('Wifi, chargeurs et silence : vos trajets deviennent du temps utile.', 'Wifi, chargers and quiet: your journeys become productive time.'), $T('Ouvrir un compte entreprise', 'Open a business account'), $business],
                    ['transport-chauffeur-soiree', 'moon', $T('Couple élégant descendant d’une voiture noire devant un lieu de réception illuminé la nuit', 'Elegant couple stepping out of a black car in front of an illuminated venue at night'),
                        $T('Soirées et événements', 'Evenings and events'), $T('Arrivez comme on se souvient de vous', 'Arrive the way you’ll be remembered'), $T('Galas, dîners, concerts et mariages : un chauffeur à votre disposition toute la soirée.', 'Galas, dinners, concerts and weddings: a driver at your disposal all evening.'), $T('Découvrir', 'Discover'), $events],
                ]]),
                L::formSection($theme, ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Réservez votre chauffeur en deux minutes', 'Book your driver in two minutes'), 'intro' => $T('Indiquez votre trajet : vous recevez la confirmation, le prix et le nom de votre chauffeur par e-mail.', 'Tell us your trip: you receive confirmation, the price and your driver’s name by email.'), 'bg' => 'dark', 'anchor' => 'reservation',
                    'form_title' => $T('Demande de réservation', 'Booking request'), 'form_name' => $T('Réservation', 'Booking'),
                    'items' => [
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Service 24 h/24, 7 jours sur 7', 'Service 24/7')],
                        ['shield-check', $T('Prix ferme, péages et attente inclus', 'Fixed price, tolls and waiting included')],
                    ],
                    'fields' => $bookingFields,
                    'button' => $T('Demander ma réservation', 'Request my booking'),
                    'success' => $T('Merci ! Nous vous confirmons votre réservation et son prix dans l’heure.', 'Thank you! We will confirm your booking and its price within the hour.'),
                ]),
                L::imageAccordion($theme, ['eyebrow' => $T('Notre flotte', 'Our fleet'), 'title' => $T('Un véhicule pour chaque trajet', 'A vehicle for every journey'), 'intro' => $T('Des modèles récents, entretenus et préparés avant chaque course.', 'Recent models, serviced and prepared before every ride.'), 'items' => [
                    [...$sedan, $T('Berline', 'Sedan'), $T('Jusqu’à 3 passagers et 3 valises : l’essentiel des transferts et rendez-vous d’affaires.', 'Up to 3 passengers and 3 suitcases: most transfers and business meetings.'), $fleet],
                    [...$suv, 'SUV', $T('Spacieux et confortable, idéal pour les familles et les longs trajets.', 'Spacious and comfortable, ideal for families and long drives.'), $fleet],
                    [...$van, 'Van', $T('Jusqu’à 7 passagers et leurs bagages, sièges en cuir face à face.', 'Up to 7 passengers and their luggage, facing leather seats.'), $fleet],
                    [...$minibus, 'Minibus', $T('Jusqu’à 16 passagers pour les délégations, séminaires et mariages.', 'Up to 16 passengers for delegations, seminars and weddings.'), $fleet],
                ]]),
                L::priceMenu($theme, ['eyebrow' => $T('Forfaits', 'Packages'), 'title' => $T('Des prix fixés à l’avance', 'Prices set in advance'), 'intro' => $T('Tarifs en berline affaires, toutes taxes comprises, péages et attente inclus.', 'Business sedan rates, all taxes included, tolls and waiting time included.'), 'bg' => 'light', 'groups' => [
                    [$T('Transferts aéroport et gares', 'Airport and station transfers'), [
                        [$T('Aéroport ↔ centre-ville', 'Airport ↔ city center'), $T('75 €', '$80'), $T('Accueil pancarte et 60 minutes d’attente offertes', 'Sign meet and 60 minutes’ free waiting')],
                        [$T('Gare ↔ centre-ville', 'Station ↔ city center'), $T('45 €', '$50'), $T('Prise en charge sur le quai ou au dépose-minute', 'Pickup on the platform or at the drop-off zone')],
                        [$T('Aéroport ↔ aéroport', 'Airport ↔ airport'), $T('120 €', '$130'), $T('Correspondance entre deux terminaux ou deux villes', 'Connection between two terminals or two cities')],
                        [$T('Supplément van 7 places', '7-seat van supplement'), $T('+ 30 €', '+ $35'), null, $T('Familles', 'Families')],
                    ]],
                    [$T('Mise à disposition', 'Hourly hire'), [
                        [$T('3 heures', '3 hours'), $T('210 €', '$230'), $T('Rendez-vous, visites, shopping', 'Meetings, visits, shopping')],
                        [$T('Demi-journée (4 heures)', 'Half day (4 hours)'), $T('270 €', '$290'), $T('Chauffeur attitré et itinéraire libre', 'Dedicated driver and flexible route')],
                        [$T('Journée (8 heures)', 'Full day (8 hours)'), $T('490 €', '$530'), $T('Roadshows et journées de rendez-vous', 'Roadshows and back-to-back meetings'), $T('Le plus réservé', 'Most booked')],
                        [$T('Heure supplémentaire', 'Extra hour'), $T('65 €', '$70')],
                    ]],
                ], 'note' => $T('Tarifs indicatifs pour la zone urbaine. Paiement par carte bancaire, virement ou paiement mobile.', 'Indicative rates for the metropolitan area. Payment by card, bank transfer or mobile payment.'),
                    'buttons' => [[$T('Tous nos tarifs', 'All our rates'), $rates]]]),
                L::statsLine($theme, ['items' => [
                    [45000, '+', $T('courses réalisées', 'rides completed')],
                    [99, ' %', $T('de prises en charge à l’heure', 'on-time pickups')],
                    [18, '', $T('véhicules de moins de trois ans', 'vehicles under three years old')],
                    [24, ' h/24', $T('réservation et service, 7 j/7', 'booking and service, 7 days a week')],
                ]]),
                L::overlap($theme, [
                    'photo' => ['transport-chauffeur-chauffeur', 'user-round', $T('Chauffeur souriant en costume et cravate debout à côté d’une berline noire', 'Smiling chauffeur in a suit and tie standing beside a black sedan')],
                    'eyebrow' => $T('Nos chauffeurs', 'Our chauffeurs'),
                    'title' => $T('Des professionnels, pas seulement des conducteurs', 'Professionals, not just drivers'),
                    'html' => '<p>'.e($T('Chacun de nos chauffeurs est salarié, formé à l’accueil haut de gamme et à la conduite souple. Ponctualité, discrétion et connaissance parfaite de la ville : c’est notre standard, à chaque course.', 'Each of our chauffeurs is a salaried employee, trained in premium hospitality and smooth driving. Punctuality, discretion and perfect knowledge of the city: that is our standard, on every ride.')).'</p>',
                    'bullets' => [$T('Licences professionnelles et casier vérifié', 'Professional licenses and background checks'), $T('Bilingues ou trilingues', 'Bilingual or trilingual'), $T('Tenue sombre et confidentialité absolue', 'Dark attire and absolute confidentiality')],
                    'buttons' => [[$T('Nos services', 'Our services'), $services]],
                    'bg' => 'white',
                ]),
                L::testimonialSlider($theme, $testimonials + ['bg' => 'dark']),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'services', 'slug' => 'services', 'title' => 'Services',
            'description' => $T('Transferts aéroport et gares, mise à disposition à l’heure, voyages d’affaires, événements : les services de chauffeur privé, et le confort à bord.', 'Airport and station transfers, hourly hire, business travel and events: our private chauffeur services and onboard comfort.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => 'Services', 'title' => $T('Un chauffeur, à chaque moment de votre agenda', 'A chauffeur for every moment in your schedule'), 'intro' => $T('De l’arrivée à l’aéroport au dernier rendez-vous de la soirée.', 'From your airport arrival to the last appointment of the evening.'),
                    'photo' => ['transport-chauffeur-services', 'car', $T('Vue depuis la banquette arrière d’une voiture de luxe sur les lumières de la ville la nuit', 'View from the back seat of a luxury car onto city lights at night')]]),
                L::promoGrid($theme, ['eyebrow' => $T('Nos prestations', 'What we offer'), 'title' => $T('Trois façons de voyager avec nous', 'Three ways to travel with us'), 'items' => [
                    ['transport-chauffeur-transfert', 'plane', $T('Chauffeur tenant une pancarte avec un nom dans le hall des arrivées d’un aéroport', 'Chauffeur holding a name sign in an airport arrivals hall'), $T('Transferts', 'Transfers'), $T('Aéroports et gares', 'Airports and stations'), $T('Suivi des vols et des trains, accueil personnalisé et aide aux bagages.', 'Flight and train tracking, personal meet and greet and help with luggage.'), $T('Voir les tarifs', 'See rates'), $rates],
                    ['transport-chauffeur-disposition', 'clock', $T('Chauffeur attendant à côté d’une berline noire devant un immeuble de bureaux', 'Chauffeur waiting beside a black sedan in front of an office building'), $T('À l’heure', 'By the hour'), $T('Mise à disposition', 'Hourly hire'), $T('Un chauffeur attitré pour la journée.', 'A dedicated chauffeur for the day.'), $T('Forfaits', 'Packages'), $rates],
                    ['transport-chauffeur-evenement', 'party-popper', $T('Voiture de mariage décorée de fleurs blanches devant une église', 'Wedding car decorated with white flowers in front of a church'), $T('Événements', 'Events'), $T('Mariages et soirées', 'Weddings and evenings'), $T('Le cortège et les invités pris en charge.', 'The wedding party and guests taken care of.'), $T('Découvrir', 'Discover'), $events],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Déroulé', 'How it works'), 'title' => $T('Une course, du début à la fin', 'A ride, from start to finish'), 'intro' => $T('Aucune surprise : vous savez qui vient, quand et pour quel prix.', 'No surprises: you know who is coming, when and for what price.'), 'bg' => 'light',
                    'buttons' => [[$T('Réserver', 'Book now'), $contact]], 'items' => [
                        [$T('Réservation', 'Booking'), $T('En ligne, par téléphone ou par message, jusqu’à deux heures avant le départ.', 'Online, by phone or by message, up to two hours before departure.')],
                        [$T('Confirmation', 'Confirmation'), $T('Prix ferme, puis nom, photo et numéro de votre chauffeur la veille.', 'Fixed price, then your chauffeur’s name, photo and number the day before.')],
                        [$T('Prise en charge', 'Pickup'), $T('Votre chauffeur est sur place dix minutes avant l’heure prévue.', 'Your chauffeur is on site ten minutes before the scheduled time.')],
                        [$T('Trajet', 'Journey'), $T('Itinéraire optimisé selon le trafic, arrêts possibles sur simple demande.', 'Route optimized for traffic, stops possible on request.')],
                        [$T('Facturation', 'Invoicing'), $T('Reçu par e-mail dès la fin de la course, ou facture mensuelle pour les entreprises.', 'Receipt emailed at the end of the ride, or a monthly invoice for businesses.')],
                    ]]),
                B::features($theme, ['eyebrow' => $T('À bord', 'On board'), 'title' => $T('Le confort, dans chaque véhicule', 'Comfort in every vehicle'), 'cols' => 3, 'items' => [
                    ['wifi', $T('Wifi à bord', 'Onboard wifi'), $T('Connexion gratuite pour travailler ou appeler pendant le trajet.', 'Free connection to work or make calls during the ride.')],
                    ['droplet', $T('Eau fraîche', 'Chilled water'), $T('Bouteilles d’eau et lingettes rafraîchissantes à disposition.', 'Bottled water and refreshing towels available.')],
                    ['smartphone', $T('Chargeurs', 'Chargers'), $T('Câbles pour tous les téléphones et prises pour ordinateur.', 'Cables for all phones and outlets for laptops.')],
                    ['baby', $T('Sièges enfants', 'Child seats'), $T('Sièges et rehausseurs adaptés à l’âge, sur demande et sans supplément.', 'Age-appropriate seats and boosters, on request at no extra charge.')],
                    ['newspaper', $T('Presse du jour', 'Daily papers'), $T('Journaux et magazines selon vos préférences.', 'Newspapers and magazines to your liking.')],
                    ['thermometer', $T('Climatisation réglable', 'Climate control'), $T('Température choisie avant votre arrivée.', 'Temperature set before you get in.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'fleet', 'slug' => $u('flotte', 'fleet'), 'title' => $T('Flotte', 'Fleet'),
            'description' => $T('Notre flotte de véhicules avec chauffeur : berlines affaires et prestige, SUV, vans 7 places, minibus 16 places et modèles électriques.', 'Our chauffeur-driven fleet: business and luxury sedans, SUVs, 7-seat vans, 16-seat minibuses and electric models.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Flotte', 'Fleet'), 'title' => $T('Des véhicules aussi soignés que le service', 'Vehicles as polished as the service'), 'intro' => $T('Récents, noirs, impeccables, et choisis pour le confort de la banquette arrière.', 'Recent, black, immaculate, and chosen for back-seat comfort.'),
                    'photo' => ['transport-chauffeur-flotte', 'car', $T('Rangée de voitures noires de luxe alignées dans un garage éclairé', 'Row of black luxury cars lined up in a lit garage')]]),
                L::carousel($theme, ['eyebrow' => $T('Nos véhicules', 'Our vehicles'), 'title' => $T('Choisissez votre véhicule', 'Choose your vehicle'), 'items' => [
                    [...$sedan, $T('Berline affaires', 'Business sedan'), $T('3 passagers, 3 valises. Transferts et rendez-vous.', '3 passengers, 3 suitcases. Transfers and meetings.')],
                    ['transport-chauffeur-prestige', 'gem', $T('Intérieur en cuir clair d’une berline de prestige avec éclairage d’ambiance', 'Light leather interior of a luxury sedan with ambient lighting'), $T('Berline prestige', 'Luxury sedan'), $T('3 passagers. Accueil de personnalités et grandes occasions.', '3 passengers. VIP guests and special occasions.')],
                    [...$suv, 'SUV', $T('4 passagers, 4 valises. Familles et longues distances.', '4 passengers, 4 suitcases. Families and long distances.')],
                    ['transport-chauffeur-electrique', 'zap', $T('Berline électrique noire en recharge sur une borne dans un parking moderne', 'Black electric sedan charging at a station in a modern parking garage'), $T('Berline électrique', 'Electric sedan'), $T('3 passagers. Silencieuse et sans émission à l’usage.', '3 passengers. Quiet and zero tailpipe emissions.')],
                    [...$van, 'Van', $T('7 passagers, 7 valises. Groupes et familles nombreuses.', '7 passengers, 7 suitcases. Groups and large families.')],
                    [...$minibus, 'Minibus', $T('16 passagers. Délégations, séminaires et mariages.', '16 passengers. Delegations, seminars and weddings.')],
                ]]),
                M::table($theme, ['eyebrow' => $T('Capacités', 'Capacity'), 'title' => $T('Quel véhicule pour combien de personnes ?', 'Which vehicle for how many people?'), 'bg' => 'light', 'rows' => [
                    [$T('Véhicule', 'Vehicle'), $T('Passagers', 'Passengers'), $T('Valises', 'Suitcases'), $T('Idéal pour', 'Ideal for')],
                    [$T('Berline affaires', 'Business sedan'), '3', '3', $T('Transferts, rendez-vous', 'Transfers, meetings')],
                    [$T('Berline prestige', 'Luxury sedan'), '3', '2', $T('Personnalités, soirées', 'VIPs, evenings')],
                    [$T('Berline électrique', 'Electric sedan'), '3', '2', $T('Trajets urbains', 'City rides')],
                    ['SUV', '4', '4', $T('Familles, longues distances', 'Families, long distances')],
                    ['Van', '7', '7', $T('Petits groupes', 'Small groups')],
                    ['Minibus', '16', '16', $T('Délégations, mariages', 'Delegations, weddings')],
                ], 'note' => $T('Bagages hors format (skis, golf, poussettes) : précisez-le à la réservation.', 'Oversized luggage (skis, golf bags, strollers): let us know when booking.')]),
                B::pillars($theme, ['eyebrow' => $T('Nos standards', 'Our standards'), 'title' => $T('Préparés avant chaque course', 'Prepared before every ride'), 'items' => [
                    ['sparkles', $T('Nettoyage quotidien', 'Daily cleaning'), $T('Intérieur et extérieur, chaque matin.', 'Inside and out, every morning.')],
                    ['wrench', $T('Entretien suivi', 'Regular servicing'), $T('Révisions chez le constructeur, pneus contrôlés chaque semaine.', 'Manufacturer servicing, tires checked weekly.')],
                    ['shield-check', $T('Assurance passagers', 'Passenger insurance'), $T('Couverture professionnelle complète pour chaque trajet.', 'Full commercial coverage for every ride.')],
                    ['leaf', $T('Flotte plus propre', 'Cleaner fleet'), $T('Hybrides et électriques pour les trajets en ville.', 'Hybrids and EVs for city journeys.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'rates', 'slug' => $u('tarifs', 'rates'), 'title' => $T('Tarifs', 'Rates'),
            'description' => $T('Tarifs du chauffeur privé : transferts aéroport et gares à prix fixe, mise à disposition à l’heure ou à la journée, péages et attente inclus.', 'Private chauffeur rates: fixed-price airport and station transfers, hourly or daily hire, tolls and waiting time included.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Tarifs', 'Rates'), 'title' => $T('Un prix ferme, annoncé à la réservation', 'A fixed price, quoted when you book'), 'intro' => $T('Pas de compteur, pas de majoration selon le trafic : le prix confirmé est le prix payé.', 'No meter, no surge pricing: the confirmed price is the price you pay.'),
                    'photo' => ['transport-chauffeur-tarifs', 'receipt', $T('Main gantée tendant une carte bancaire à un chauffeur à l’arrière d’une voiture', 'Gloved hand passing a bank card to a chauffeur from the back seat of a car')]]),
                B::pricing($theme, ['eyebrow' => $T('Formules', 'Packages'), 'title' => $T('Nos formules les plus réservées', 'Our most booked packages'), 'url' => $contact, 'bg' => 'white', 'items' => [
                    [$T('Transfert aéroport', 'Airport transfer'), '75', $cur, $T('/ trajet', '/ trip'), $T('Aéroport ↔ centre-ville en berline affaires.', 'Airport ↔ city center in a business sedan.'), [$T('Suivi du vol', 'Flight tracking'), $T('Accueil avec pancarte', 'Name sign meet and greet'), $T('60 minutes d’attente offertes', '60 minutes’ free waiting'), $T('Péages inclus', 'Tolls included')], $T('Réserver', 'Book')],
                    [$T('Demi-journée', 'Half day'), '270', $cur, $T('/ 4 heures', '/ 4 hours'), $T('Un chauffeur attitré pour vos rendez-vous.', 'A dedicated chauffeur for your meetings.'), [$T('Itinéraire libre', 'Flexible route'), $T('Attente entre les arrêts', 'Waiting between stops'), $T('Wifi et eau à bord', 'Wifi and water on board'), $T('Heure supplémentaire : 65 €', 'Extra hour: $70')], $T('Réserver', 'Book'), true, $T('Le plus choisi', 'Most popular')],
                    [$T('Journée', 'Full day'), '490', $cur, $T('/ 8 heures', '/ 8 hours'), $T('Roadshows, visites et journées chargées.', 'Roadshows, visits and busy days.'), [$T('Tout Demi-journée', 'Everything in Half day'), $T('Jusqu’à 200 km inclus', 'Up to 120 miles included'), $T('Repas du chauffeur inclus', 'Chauffeur’s meal included'), $T('Facture détaillée', 'Detailed invoice')], $T('Réserver', 'Book')],
                ]]),
                M::table($theme, ['eyebrow' => $T('Selon le véhicule', 'By vehicle'), 'title' => $T('Transferts à prix fixe', 'Fixed-price transfers'), 'bg' => 'light', 'rows' => [
                    [$T('Trajet', 'Trip'), $T('Berline', 'Sedan'), 'SUV', 'Van', 'Minibus'],
                    [$T('Aéroport ↔ centre-ville', 'Airport ↔ city center'), $T('75 €', '$80'), $T('95 €', '$105'), $T('105 €', '$115'), $T('190 €', '$205')],
                    [$T('Gare ↔ centre-ville', 'Station ↔ city center'), $T('45 €', '$50'), $T('60 €', '$65'), $T('70 €', '$75'), $T('140 €', '$150')],
                    [$T('Aéroport ↔ aéroport', 'Airport ↔ airport'), $T('120 €', '$130'), $T('145 €', '$160'), $T('160 €', '$175'), $T('260 €', '$280')],
                    [$T('Heure de mise à disposition', 'Hourly hire'), $T('70 €', '$75'), $T('85 €', '$95'), $T('95 €', '$105'), $T('150 €', '$165')],
                ], 'note' => $T('Tarifs indicatifs toutes taxes comprises. Majoration de 15 % entre 22 h et 6 h.', 'Indicative rates, taxes included. 15% surcharge between 10 pm and 6 am.')]),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur les tarifs', 'Questions about rates'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Le prix peut-il changer si mon vol est retardé ?', 'Can the price change if my flight is delayed?'), $T('Non : nous suivons votre vol et l’attente liée au retard est offerte. Seule l’attente demandée au-delà de 60 minutes après l’atterrissage est facturée.', 'No: we track your flight and delay-related waiting is free. Only waiting you request beyond 60 minutes after landing is charged.')],
                    [$T('Quelles sont les conditions d’annulation ?', 'What is the cancellation policy?'), $T('Annulation gratuite jusqu’à 24 heures avant la prise en charge, 50 % ensuite, 100 % en cas d’absence.', 'Free cancellation up to 24 hours before pickup, 50% after that, 100% for no-shows.')],
                    [$T('Le pourboire est-il compris ?', 'Is the tip included?'), $T('Le prix comprend le service. Un pourboire reste libre et revient intégralement au chauffeur.', 'The price includes service. Tipping is optional and goes entirely to the chauffeur.')],
                    [$T('Comment payer ?', 'How do I pay?'), $T('Par carte bancaire, virement ou paiement mobile ; facture mensuelle pour les comptes entreprises.', 'By card, bank transfer or mobile payment; monthly invoicing for business accounts.')],
                    [$T('Faites-vous des trajets longue distance ?', 'Do you do long-distance trips?'), $T('Oui, entre villes ou vers d’autres pays voisins, sur devis au kilomètre.', 'Yes, between cities or to neighboring countries, quoted per mile.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'business', 'slug' => $u('entreprises', 'business'), 'title' => $T('Entreprises', 'Business'),
            'description' => $T('Compte entreprise : chauffeurs pour vos dirigeants, clients et invités, roadshows, séminaires et navettes, avec facturation mensuelle.', 'Business accounts: chauffeurs for your executives, clients and guests, roadshows, seminars and shuttles, with monthly invoicing.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Entreprises', 'Business'), 'title' => $T('Le transport de vos invités, sans y penser', 'Your guests’ transport, off your mind'), 'intro' => $T('Dirigeants, clients, intervenants, délégations : un seul compte, un seul interlocuteur, une seule facture.', 'Executives, clients, speakers, delegations: one account, one contact, one invoice.'),
                    'photo' => ['transport-chauffeur-entreprises', 'building-2', $T('Femme d’affaires montant dans une berline noire devant un immeuble de bureaux en verre', 'Businesswoman getting into a black sedan in front of a glass office building')]]),
                B::split($theme, [
                    'eyebrow' => $T('Compte entreprise', 'Business account'),
                    'title' => $T('Vos assistants réservent, nous nous occupons du reste', 'Your assistants book, we handle the rest'),
                    'html' => '<p>'.e($T('Chaque collaborateur autorisé réserve en quelques clics. Vous suivez les courses par centre de coût et recevez une facture mensuelle détaillée.', 'Each authorized employee books in a few clicks. You track rides by cost center and receive a detailed monthly invoice.')).'</p>',
                    'bullets' => [$T('Tarifs négociés selon le volume', 'Volume-based negotiated rates'), $T('Facture mensuelle par centre de coût', 'Monthly invoice by cost center'), $T('Chargé de compte dédié', 'Dedicated account manager'), $T('Priorité de réservation aux heures de pointe', 'Booking priority at peak times')],
                    'photo' => ['transport-chauffeur-compte', 'briefcase', $T('Assistante de direction réservant une voiture sur son ordinateur dans un bureau moderne', 'Executive assistant booking a car on her computer in a modern office')],
                    'buttons' => [[$T('Ouvrir un compte', 'Open an account'), $contact]],
                    'bg' => 'white',
                ]),
                L::flipCards($theme, ['eyebrow' => $T('Solutions', 'Solutions'), 'title' => $T('Pour chaque besoin de l’entreprise', 'For every business need'), 'cols' => 4, 'bg' => 'light', 'items' => [
                    ['briefcase', $T('Roadshows', 'Roadshows'), $T('Une journée, dix rendez-vous.', 'One day, ten meetings.'), $T('Chauffeur attitré, itinéraire préparé la veille et attente entre chaque rendez-vous.', 'Dedicated chauffeur, route planned the day before and waiting between each meeting.')],
                    ['crown', $T('Accueil VIP', 'VIP welcome'), $T('Vos invités reçus comme il se doit.', 'Your guests welcomed properly.'), $T('Accueil personnalisé à l’aéroport, berline prestige et discrétion absolue.', 'Personal airport welcome, luxury sedan and absolute discretion.')],
                    ['users', $T('Séminaires', 'Seminars'), $T('Toute l’équipe au même endroit.', 'The whole team in one place.'), $T('Vans et minibus coordonnés, un régulateur sur place le jour J.', 'Coordinated vans and minibuses, an on-site dispatcher on the day.')],
                    ['bus', $T('Navettes', 'Shuttles'), $T('Salons, congrès, hôtels.', 'Trade shows, conferences, hotels.'), $T('Rotations régulières entre hôtels et lieux d’événement, à horaires fixes.', 'Regular loops between hotels and venues, on a fixed timetable.')],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Ouverture de compte', 'Getting started'), 'title' => $T('Opérationnel en 48 heures', 'Up and running in 48 hours'), 'bg' => 'dark', 'items' => [
                    [$T('Premier échange', 'First call'), $T('Vos besoins, vos volumes, vos exigences de confidentialité.', 'Your needs, your volumes, your confidentiality requirements.')],
                    [$T('Proposition', 'Proposal'), $T('Grille tarifaire négociée et conditions de facturation.', 'Negotiated rate card and invoicing terms.')],
                    [$T('Accès', 'Access'), $T('Création des accès pour vos réservataires et centres de coût.', 'Access set up for your bookers and cost centers.')],
                    [$T('Suivi', 'Follow-up'), $T('Bilan trimestriel avec votre chargé de compte.', 'Quarterly review with your account manager.')],
                ]]),
                B::cta($theme, ['title' => $T('Parlons de vos déplacements', 'Let’s talk about your travel'), 'text' => $T('Recevez une grille tarifaire adaptée à vos volumes sous 48 heures.', 'Get a rate card tailored to your volume within 48 hours.'),
                    'buttons' => [[$T('Ouvrir un compte entreprise', 'Open a business account'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'events', 'slug' => $u('mariages-et-evenements', 'weddings-and-events'), 'title' => $T('Mariages et événements', 'Weddings and events'),
            'description' => $T('Voitures avec chauffeur pour mariages, galas, soirées et événements : voiture des mariés décorée, navettes des invités et coordination le jour J.', 'Chauffeur-driven cars for weddings, galas, parties and events: decorated bridal car, guest shuttles and coordination on the day.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Mariages et événements', 'Weddings and events'), 'title' => $T('Le plus beau trajet de la journée', 'The most beautiful ride of the day'), 'intro' => $T('Voiture des mariés, navettes des invités, retours de soirée : tout le monde arrive à l’heure, et rentre en sécurité.', 'Bridal car, guest shuttles, rides home after the party: everyone arrives on time and gets home safely.'),
                    'photo' => ['transport-chauffeur-mariage', 'heart', $T('Mariés souriants à l’arrière d’une voiture noire décorée de rubans blancs', 'Smiling newlyweds in the back of a black car decorated with white ribbons')]]),
                L::masonry($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Quelques-uns de nos plus beaux jours', 'Some of our finest days'), 'filters' => true, 'all' => $T('Tout', 'All'), 'captions' => true, 'photos' => [
                    ['transport-chauffeur-galerie-1', 'heart', $T('Chauffeur tenant la portière à une mariée en robe blanche', 'Chauffeur holding the door for a bride in a white gown'), $T('Mariages', 'Weddings'), $T('L’arrivée de la mariée', 'The bride’s arrival')],
                    ['transport-chauffeur-galerie-2', 'flower-2', $T('Bouquet de fleurs blanches fixé sur le capot d’une voiture noire', 'Bouquet of white flowers attached to the hood of a black car'), $T('Mariages', 'Weddings'), $T('Décoration florale', 'Floral decoration')],
                    ['transport-chauffeur-galerie-3', 'star', $T('Invités en tenue de soirée descendant de voitures devant un tapis rouge', 'Guests in evening wear stepping out of cars onto a red carpet'), $T('Galas', 'Galas'), $T('Soirée de gala', 'Gala evening')],
                    ['transport-chauffeur-galerie-4', 'bus', $T('Minibus noir garé devant un domaine de réception dans la campagne', 'Black minibus parked in front of a countryside reception venue'), $T('Mariages', 'Weddings'), $T('Navette des invités', 'Guest shuttle')],
                    ['transport-chauffeur-galerie-5', 'moon', $T('Berline noire roulant de nuit dans une rue illuminée', 'Black sedan driving at night down an illuminated street'), $T('Soirées', 'Evenings'), $T('Retour de soirée', 'Ride home')],
                    ['transport-chauffeur-galerie-6', 'party-popper', $T('Groupe d’amis trinquant à l’arrière d’un van de luxe', 'Group of friends toasting in the back of a luxury van'), $T('Soirées', 'Evenings'), $T('Enterrement de vie de célibataire', 'Bachelor party')],
                ]]),
                L::tabs($theme, ['eyebrow' => $T('Nos formules', 'Our packages'), 'title' => $T('Pour chaque occasion', 'For every occasion'), 'bg' => 'light',
                    'photo' => ['transport-chauffeur-mariage-interieur', 'gem', $T('Banquette arrière en cuir d’une voiture de mariage avec un bouquet de roses posé dessus', 'Leather back seat of a wedding car with a bouquet of roses on it')],
                    'items' => [
                        [$T('Mariage', 'Wedding'), '<p>'.e($T('Voiture des mariés décorée, chauffeur en tenue de cérémonie, champagne au retour et mise à disposition de 6 heures. À partir de 590 €.', 'Decorated bridal car, chauffeur in formal attire, champagne on the way back and 6 hours of hire. From $640.')).'</p>'],
                        [$T('Invités', 'Guests'), '<p>'.e($T('Navettes en van ou minibus entre la cérémonie, la réception et les hôtels, avec un régulateur sur place.', 'Van or minibus shuttles between the ceremony, reception and hotels, with an on-site dispatcher.')).'</p>'],
                        [$T('Galas et soirées', 'Galas and evenings'), '<p>'.e($T('Berline prestige à disposition toute la soirée, retour à domicile en toute sécurité.', 'Luxury sedan available all evening, with a safe ride home.')).'</p>'],
                    ]]),
                B::steps($theme, ['eyebrow' => $T('Organisation', 'Planning'), 'title' => $T('Votre jour J, préparé avec vous', 'Your big day, planned with you'), 'items' => [
                    [$T('Rendez-vous', 'Meeting'), $T('Choix des véhicules, horaires et lieux, en personne ou en visio.', 'Choice of vehicles, times and places, in person or by video.')],
                    [$T('Repérage', 'Site check'), $T('Nos chauffeurs repèrent les trajets et les accès la semaine précédente.', 'Our chauffeurs check routes and access the week before.')],
                    [$T('Décoration', 'Decoration'), $T('Rubans et fleurs posés le matin même, selon vos couleurs.', 'Ribbons and flowers fitted that morning, in your colors.')],
                    [$T('Le jour J', 'The big day'), $T('Un coordinateur joignable du premier au dernier trajet.', 'A coordinator reachable from the first ride to the last.')],
                ]]),
                B::cta($theme, ['title' => $T('Une date à réserver ?', 'A date to book?'), 'text' => $T('Les samedis de mai à septembre partent vite : réservez votre voiture dès que la date est fixée.', 'Saturdays from May to September go fast: book your car as soon as the date is set.'),
                    'buttons' => [[$T('Vérifier la disponibilité', 'Check availability'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => 'journal', 'title' => 'Journal',
            'description' => $T('Le journal du chauffeur privé : conseils de voyage d’affaires, astuces pour les transferts aéroport et idées pour vos événements.', 'The private chauffeur journal: business travel advice, airport transfer tips and ideas for your events.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => 'Journal', 'title' => $T('Carnets de route', 'Road notes'), 'intro' => $T('Conseils de nos chauffeurs pour voyager mieux, plus sereinement.', 'Advice from our chauffeurs for better, calmer travel.'),
                    'photo' => ['transport-chauffeur-journal', 'book-open', $T('Route de ville éclairée la nuit vue à travers le pare-brise d’une voiture', 'City road lit up at night seen through a car windshield')]]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read the article')]),
                L::photoBand($theme, ['photo' => ['transport-chauffeur-bandeau', 'moon', $T('Berline noire garée sur un quai au bord de l’eau avec la ville illuminée en arrière-plan', 'Black sedan parked on a waterfront with the illuminated city in the background')],
                    'eyebrow' => $T('Prochain trajet', 'Your next ride'), 'title' => $T('Laissez-nous conduire', 'Let us drive'), 'text' => $T('Réservez en deux minutes, de jour comme de nuit.', 'Book in two minutes, day or night.'),
                    'buttons' => [[$T('Réserver un chauffeur', 'Book a driver'), $contact]]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => $T('Réservation', 'Booking'),
            'description' => $T('Réservez votre chauffeur privé : transfert, mise à disposition ou événement. Confirmation et prix ferme en moins d’une heure, 24 h/24.', 'Book your private chauffeur: transfer, hourly hire or event. Confirmation and fixed price within an hour, 24/7.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Réservation et contact', 'Booking and contact'), 'title' => $T('Où souhaitez-vous aller ?', 'Where would you like to go?'), 'intro' => $T('Notre régulation répond jour et nuit, par téléphone, par message ou par ce formulaire.', 'Our dispatch team answers day and night, by phone, by message or through this form.'),
                    'photo' => ['transport-chauffeur-contact', 'phone', $T('Chauffeur au volant regardant la route par une soirée pluvieuse', 'Chauffeur at the wheel watching the road on a rainy evening')]]),
                L::formSection($theme, ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Votre course', 'Your ride'), 'intro' => $T('Confirmation et prix ferme en moins d’une heure.', 'Confirmation and fixed price within an hour.'), 'bg' => 'light', 'anchor' => 'reservation',
                    'form_title' => $T('Demande de réservation', 'Booking request'), 'form_name' => $T('Réservation détaillée', 'Detailed booking'),
                    'items' => [
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                    ],
                    'hours' => [[$T('Régulation', 'Dispatch'), $T('24 h/24, 7 j/7', '24/7')], [$T('Bureau', 'Office'), $T('Lundi – vendredi, 9 h – 18 h', 'Monday – Friday, 9 am – 6 pm')]],
                    'fields' => array_merge($bookingFields, [
                        ['text', $T('Numéro de vol ou de train', 'Flight or train number'), 'vol', false, '50', null, $T('Facultatif', 'Optional')],
                        ['number', $T('Nombre de valises', 'Number of suitcases'), 'valises', false, '50'],
                        ['checkboxes', $T('Options', 'Extras'), 'options', false, '100', [$T('Siège enfant', 'Child seat'), $T('Accueil avec pancarte', 'Name sign meet and greet'), $T('Retour le même jour', 'Same-day return')]],
                        ['textarea', $T('Précisions', 'Notes'), 'message', false],
                    ]),
                    'button' => $T('Envoyer ma réservation', 'Send my booking'),
                    'success' => $T('Merci ! Nous vous confirmons votre réservation et son prix dans l’heure.', 'Thank you! We will confirm your booking and its price within the hour.'),
                ]),
                B::schedule($theme, ['eyebrow' => $T('Bon à savoir', 'Good to know'), 'title' => $T('Le jour de votre course', 'On the day of your ride'), 'bg' => 'white', 'groups' => [
                    [$T('À l’aéroport ou à la gare', 'At the airport or station'), [
                        ['user-round', $T('Votre chauffeur vous attend avec une pancarte à votre nom', 'Your chauffeur waits with a sign bearing your name')],
                        ['clock', $T('60 minutes d’attente offertes après l’atterrissage', '60 minutes’ free waiting after landing')],
                        ['message-circle', $T('Message avec sa position dès votre arrivée', 'A message with their location as soon as you land')],
                    ]],
                    [$T('Pendant la course', 'During the ride'), [
                        ['wifi', $T('Wifi, eau et chargeurs à bord', 'Wifi, water and chargers on board')],
                        ['map', $T('Arrêts supplémentaires sur simple demande', 'Extra stops on request')],
                        ['receipt', $T('Reçu envoyé par e-mail à l’arrivée', 'Receipt emailed on arrival')],
                    ]],
                ]]),
                B::faq($theme, ['title' => $T('Avant de réserver', 'Before you book'), 'bg' => 'light', 'items' => [
                    [$T('Combien de temps à l’avance réserver ?', 'How far ahead should I book?'), $T('Deux heures suffisent le plus souvent ; pour un mariage ou un minibus, réservez plusieurs semaines avant.', 'Two hours is usually enough; for a wedding or a minibus, book several weeks ahead.')],
                    [$T('Puis-je modifier ma réservation ?', 'Can I change my booking?'), $T('Oui, gratuitement jusqu’à 24 heures avant, par téléphone ou par e-mail.', 'Yes, free of charge up to 24 hours before, by phone or email.')],
                    [$T('Acceptez-vous les animaux ?', 'Do you accept pets?'), $T('Oui, en caisse de transport ou sur une housse prévue à cet effet ; signalez-le à la réservation.', 'Yes, in a carrier or on a dedicated seat cover; let us know when booking.')],
                ]]),
            ]];

        $blogData = [
            'base' => 'journal',
            'title' => 'Journal',
            'categories' => ['affaires' => $T('Voyages d’affaires', 'Business travel'), 'aeroport' => $T('Aéroports', 'Airports'), 'evenements' => $T('Événements', 'Events')],
            'posts' => [
                ['key' => 'roadshow', 'slug' => $u('reussir-un-roadshow', 'planning-a-roadshow'), 'category' => 'affaires', 'tags' => [$T('Organisation', 'Planning')],
                    'title' => $T('Réussir une journée de roadshow', 'Planning a successful roadshow day'),
                    'excerpt' => $T('Dix rendez-vous dans la journée sans courir : la méthode de nos chauffeurs.', 'Ten meetings in one day without rushing: our chauffeurs’ method.'),
                    'photo' => ['transport-chauffeur-article-roadshow', 'briefcase', $T('Homme d’affaires consultant son agenda sur une tablette à l’arrière d’une voiture', 'Businessman checking his schedule on a tablet in the back of a car')],
                    'heading' => $T('Prévoir des marges', 'Build in buffers'),
                    'body' => [
                        $T('Envoyez la liste de vos rendez-vous la veille : votre chauffeur prépare l’ordre des trajets selon le trafic attendu.', 'Send your list of meetings the day before: your chauffeur plans the order of trips around expected traffic.'),
                        $T('Comptez quinze minutes de marge entre deux rendez-vous en ville ; votre chauffeur attend sur place, prêt à repartir.', 'Allow fifteen minutes between two city meetings; your chauffeur waits on site, ready to go.'),
                        $T('Profitez des trajets pour vos appels : la voiture est un bureau calme, avec wifi et chargeurs.', 'Use the rides for your calls: the car is a quiet office, with wifi and chargers.'),
                    ]],
                ['key' => 'vol-retarde', 'slug' => $u('vol-retarde-que-faire', 'delayed-flight-tips'), 'category' => 'aeroport', 'tags' => [$T('Transferts', 'Transfers')],
                    'title' => $T('Vol retardé : comment votre chauffeur s’adapte', 'Delayed flight: how your chauffeur adapts'),
                    'excerpt' => $T('Suivi des vols, temps d’attente, point de rendez-vous : ce qui se passe en coulisses.', 'Flight tracking, waiting time, meeting point: what happens behind the scenes.'),
                    'photo' => ['transport-chauffeur-article-aeroport', 'plane', $T('Tableau des arrivées d’un aéroport affichant plusieurs vols', 'Airport arrivals board showing several flights')],
                    'quote' => $T('« Donnez votre numéro de vol, nous nous occupons de l’heure. »', '“Give us your flight number, we’ll take care of the timing.”'),
                    'body' => [
                        $T('Dès la réservation, indiquez votre numéro de vol : notre régulation le suit en temps réel et ajuste l’heure de prise en charge.', 'When booking, give your flight number: our dispatch team tracks it in real time and adjusts the pickup time.'),
                        $T('Après l’atterrissage, votre chauffeur vous attend jusqu’à soixante minutes sans frais, le temps des bagages et des formalités.', 'After landing, your chauffeur waits up to sixty minutes free of charge, for baggage claim and formalities.'),
                        $T('Un message vous indique l’endroit exact du rendez-vous dès que votre téléphone se rallume.', 'A message gives you the exact meeting point as soon as your phone is back on.'),
                    ]],
                ['key' => 'voiture-mariage', 'slug' => $u('choisir-sa-voiture-de-mariage', 'choosing-your-wedding-car'), 'category' => 'evenements', 'tags' => [$T('Mariage', 'Wedding')],
                    'title' => $T('Choisir sa voiture de mariage', 'Choosing your wedding car'),
                    'excerpt' => $T('Style, horaires, décoration et invités : les questions à se poser avant de réserver.', 'Style, timing, decoration and guests: the questions to ask before booking.'),
                    'photo' => ['transport-chauffeur-article-mariage', 'heart', $T('Voiture noire décorée de fleurs blanches attendant devant une salle de réception', 'Black car decorated with white flowers waiting outside a reception hall')],
                    'heading' => $T('Penser aux invités', 'Think about your guests'),
                    'body' => [
                        $T('Réservez dès que la date est fixée : les samedis d’été sont pris plusieurs mois à l’avance.', 'Book as soon as the date is set: summer Saturdays are taken months in advance.'),
                        $T('Choisissez une voiture assez spacieuse pour la robe, et prévoyez une mise à disposition plutôt que des trajets simples.', 'Choose a car roomy enough for the gown, and plan for hourly hire rather than one-way trips.'),
                        $T('N’oubliez pas vos invités : une navette en fin de soirée évite à chacun de reprendre le volant.', 'Don’t forget your guests: a late-night shuttle means nobody has to drive home.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => 'Services', 'url' => $services],
                    ['label' => $T('Flotte', 'Fleet'), 'url' => $fleet],
                    ['label' => $T('Tarifs', 'Rates'), 'url' => $rates],
                    ['label' => $T('Entreprises', 'Business'), 'url' => $business],
                    ['label' => $T('Mariages', 'Weddings'), 'url' => $events],
                    ['label' => 'Journal', 'url' => $journal],
                ],
                'cta_label' => $T('Réserver', 'Book now'),
                'cta_url' => $contact,
                'footer_text' => $T('Chauffeur privé haut de gamme : transferts aéroport et gares, mise à disposition, entreprises, mariages et événements, 24 h/24.', 'Premium private chauffeur: airport and station transfers, hourly hire, business, weddings and events, 24/7.'),
                'footer_links' => [
                    ['label' => $T('Tarifs', 'Rates'), 'url' => $rates],
                    ['label' => $T('Flotte', 'Fleet'), 'url' => $fleet],
                    ['label' => $T('Entreprises', 'Business'), 'url' => $business],
                    ['label' => $T('Réservation', 'Booking'), 'url' => $contact],
                ],
            ],
        ];
    },
];
