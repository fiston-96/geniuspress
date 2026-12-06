<?php

/*
 * Pack « Festival et conférence » (secteur Événementiel et photographie) : 8 pages, en français
 * et en anglais. Structure propre, tournée vers l'événement de plusieurs jours : accueil avec
 * compte à rebours sur la photo de scène, thèmes en texte défilant, chiffres en grille « bento »,
 * programme par jour en onglets, billets, édition précédente en mosaïque ; programme détaillé
 * et temps forts, intervenants, billetterie avec ouverture du tarif normal, infos pratiques
 * (horaires, accès, hôtels partenaires), partenariats, actualités, contact.
 * Le nom « Rencontres Horizon », les dates, les intervenants et les prix sont des exemples.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Événementiel et photographie', 'en' => 'Events and photography'],
        'icon' => 'ticket',
        'keywords' => ['festival', 'conférence', 'congrès', 'forum', 'rencontres', 'billetterie', 'programme', 'intervenants', 'salon', 'événement culturel', 'conference', 'summit', 'festival', 'tickets', 'speakers', 'lineup', 'event program'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $program = $u('/programme', '/program');
        $speakers = $u('/intervenants', '/speakers');
        $tickets = $u('/billetterie', '/tickets');
        $info = $u('/infos-pratiques', '/plan-your-visit');
        $partners = $u('/partenaires', '/partners');
        $news = $u('/actualites', '/news');
        $contact = '/contact';
        $p = 'evenementiel-festival-';

        // Dates de l'édition : dans 120 jours à la construction du modèle, sur trois jours.
        $start = now()->startOfDay()->addDays(120);
        $end = $start->copy()->addDays(2);
        $same = $start->month === $end->month;
        $dates = $lang === 'fr'
            ? ($same ? $start->format('j') : $start->copy()->locale('fr')->translatedFormat('j F')).' – '.$end->copy()->locale('fr')->translatedFormat('j F Y')
            : $start->copy()->locale('en')->translatedFormat('F j').' – '.($same ? $end->format('j, Y') : $end->copy()->locale('en')->translatedFormat('F j, Y'));
        $labels = [$T('jours', 'days'), $T('heures', 'hours'), $T('minutes', 'minutes'), $T('secondes', 'seconds')];

        $speakerList = [
            ['[Prénom Nom]', $T('Climatologue, ouverture du Jour 1', 'Climate scientist, Day 1 opening'), $p.'equipe-1'],
            ['[Prénom Nom]', $T('Architecte, villes de demain', 'Architect, cities of tomorrow'), $p.'equipe-2'],
            ['[Prénom Nom]', $T('Chercheuse en intelligence artificielle', 'Artificial intelligence researcher'), $p.'equipe-3'],
            ['[Prénom Nom]', $T('Romancier et scénariste', 'Novelist and screenwriter'), $p.'equipe-4'],
            ['[Prénom Nom]', $T('Fondatrice d’une coopérative alimentaire', 'Founder of a food cooperative'), $p.'equipe-5'],
            ['[Prénom Nom]', $T('Économiste, travail et territoires', 'Economist, work and regions'), $p.'equipe-6'],
            ['[Prénom Nom]', $T('Musicienne et compositrice', 'Musician and composer'), $p.'equipe-7'],
            ['[Prénom Nom]', $T('Médecin, santé publique', 'Physician, public health'), $p.'equipe-8'],
        ];

        $head = [$T('Heure', 'Time'), $T('Session', 'Session'), $T('Salle', 'Room')];
        $day1 = [$head,
            [$T('9 h 00', '9:00 am'), $T('Accueil, café et retrait des badges', 'Welcome coffee and badge pickup'), $T('Hall', 'Lobby')],
            [$T('10 h 00', '10:00 am'), $T('Ouverture : ce que le climat change déjà', 'Opening keynote: what the climate is already changing'), $T('Grande scène', 'Main stage')],
            [$T('11 h 30', '11:30 am'), $T('Table ronde : villes plus fraîches, villes plus justes', 'Panel: cooler cities, fairer cities'), $T('Grande scène', 'Main stage')],
            [$T('14 h 00', '2:00 pm'), $T('Ateliers en parallèle (6 au choix)', 'Parallel workshops (choice of 6)'), $T('Salles A à F', 'Rooms A to F')],
            [$T('18 h 30', '6:30 pm'), $T('Soirée d’ouverture et concert', 'Opening night and concert'), $T('Jardin', 'Garden')],
        ];
        $day2 = [$head,
            [$T('9 h 30', '9:30 am'), $T('Conférence : l’IA au service de qui ?', 'Keynote: AI, but for whom?'), $T('Grande scène', 'Main stage')],
            [$T('11 h 00', '11:00 am'), $T('Débat : travailler moins, travailler mieux', 'Debate: work less, work better'), $T('Auditorium', 'Auditorium')],
            [$T('14 h 00', '2:00 pm'), $T('Rencontres en petit comité avec les intervenants', 'Small-group meetups with speakers'), $T('Salons', 'Lounges')],
            [$T('16 h 30', '4:30 pm'), $T('Lecture et entretien avec un romancier', 'Reading and conversation with a novelist'), $T('Auditorium', 'Auditorium')],
            [$T('20 h 00', '8:00 pm'), $T('Projection en plein air', 'Open-air screening'), $T('Jardin', 'Garden')],
        ];
        $day3 = [$head,
            [$T('10 h 00', '10:00 am'), $T('Conférence : nourrir les villes autrement', 'Keynote: feeding cities differently'), $T('Grande scène', 'Main stage')],
            [$T('11 h 30', '11:30 am'), $T('Présentation des projets lauréats', 'Award-winning projects showcase'), $T('Auditorium', 'Auditorium')],
            [$T('14 h 00', '2:00 pm'), $T('Marché des initiatives et rencontres', 'Initiatives fair and networking'), $T('Hall', 'Lobby')],
            [$T('16 h 00', '4:00 pm'), $T('Clôture : dix idées pour la prochaine décennie', 'Closing: ten ideas for the next decade'), $T('Grande scène', 'Main stage')],
        ];
        $days = [[$T('Jour 1', 'Day 1'), L::tableHtml($day1)], [$T('Jour 2', 'Day 2'), L::tableHtml($day2)], [$T('Jour 3', 'Day 3'), L::tableHtml($day3)]];

        $passes = [
            [$T('Pass 1 jour', 'Day pass'), $T('89', '95'), $T('€', '$'), $T('par personne', 'per person'), $T('Une journée au choix, conférences et ateliers.', 'One day of your choice, keynotes and workshops.'),
                [$T('Accès à toutes les sessions du jour', 'Access to all sessions that day'), $T('Ateliers sur inscription', 'Workshops on sign-up'), $T('Pause café', 'Coffee break'), $T('-Soirées et concerts', '-Evening events and concerts'), $T('-Replays', '-Replays')], $T('Choisir ce pass', 'Choose this pass')],
            [$T('Pass 3 jours', '3-day pass'), $T('219', '235'), $T('€', '$'), $T('par personne', 'per person'), $T('Les trois jours, les soirées et les replays.', 'All three days, evening events and replays.'),
                [$T('Toutes les sessions, 3 jours', 'All sessions, 3 days'), $T('Ateliers prioritaires', 'Priority workshop booking'), $T('Soirée d’ouverture et concert', 'Opening night and concert'), $T('Replays pendant un an', 'Replays for one year'), $T('Déjeuners inclus', 'Lunches included')], $T('Choisir ce pass', 'Choose this pass'), true, $T('Le plus choisi', 'Most popular')],
            [$T('Pass Horizon', 'Horizon pass'), $T('490', '525'), $T('€', '$'), $T('par personne', 'per person'), $T('Le pass 3 jours, plus les rencontres privées.', 'The 3-day pass, plus private meetups.'),
                [$T('Tout le pass 3 jours', 'Everything in the 3-day pass'), $T('Places réservées aux premiers rangs', 'Reserved front-row seating'), $T('Dîner avec les intervenants', 'Dinner with the speakers'), $T('Salon privé et vestiaire', 'Private lounge and cloakroom'), $T('Facture au nom de l’entreprise', 'Invoice in your company’s name')], $T('Choisir ce pass', 'Choose this pass')],
        ];

        $past = [
            [$p.'edition-1', 'mic', $T('Conférencière sur une grande scène éclairée devant une salle comble', 'Speaker on a lit main stage in front of a packed hall')],
            [$p.'edition-2', 'users', $T('Participants discutant debout autour de tables hautes dans un hall', 'Attendees chatting around standing tables in a lobby')],
            [$p.'edition-3', 'music', $T('Concert en plein air au crépuscule avec guirlandes lumineuses', 'Open-air concert at dusk with string lights')],
            [$p.'edition-4', 'presentation', $T('Atelier en petit groupe autour d’un tableau couvert de post-it', 'Small-group workshop around a board covered in sticky notes')],
            [$p.'edition-5', 'users-round', $T('Table ronde de quatre intervenants assis sur scène', 'Panel of four speakers seated on stage')],
            [$p.'edition-6', 'camera', $T('Public applaudissant dans un auditorium vu de dos', 'Audience applauding in an auditorium seen from behind')],
        ];

        $faq = [
            [$T('Puis-je changer le nom sur mon billet ?', 'Can I change the name on my ticket?'), $T('Oui, gratuitement jusqu’à sept jours avant l’ouverture, depuis le lien reçu par e-mail.', 'Yes, free of charge up to seven days before opening, from the link in your confirmation email.')],
            [$T('Les billets sont-ils remboursables ?', 'Are tickets refundable?'), $T('Ils sont remboursables à 100 % jusqu’à trente jours avant l’événement, puis échangeables contre un pass de l’édition suivante.', 'They are fully refundable up to thirty days before the event, then exchangeable for a pass to the next edition.')],
            [$T('Existe-t-il un tarif réduit ?', 'Is there a reduced rate?'), $T('Étudiants, demandeurs d’emploi et moins de 26 ans bénéficient de 50 % de réduction sur présentation d’un justificatif.', 'Students, job seekers and under-26s get 50% off with proof of eligibility.')],
            [$T('Le lieu est-il accessible ?', 'Is the venue accessible?'), $T('Toutes les salles sont accessibles en fauteuil, les conférences sont sous-titrées et une boucle magnétique équipe la grande scène.', 'All rooms are wheelchair accessible, keynotes are captioned and the main stage has a hearing loop.')],
            [$T('Comment payer ?', 'How can I pay?'), $T('Par carte bancaire, virement ou paiement mobile. Les entreprises peuvent demander une facture et payer par virement.', 'By card, bank transfer or mobile payment. Companies can request an invoice and pay by bank transfer.')],
            [$T('Les sessions sont-elles enregistrées ?', 'Are sessions recorded?'), $T('Les conférences de la grande scène sont filmées ; les replays sont inclus dans le pass 3 jours et le pass Horizon.', 'Main stage keynotes are filmed; replays are included in the 3-day pass and the Horizon pass.')],
        ];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Rencontres Horizon : trois jours de conférences, d’ateliers et de concerts sur le climat, la ville, le travail et la culture. Programme, intervenants et billets.', 'Horizon Forum: three days of keynotes, workshops and concerts on climate, cities, work and culture. Program, speakers and tickets.'),
            'sections' => [
                L::countdownHero($theme, [
                    'eyebrow' => $dates.' · '.$T('[Ville], [Pays] · 6e édition', '[City], [Country] · 6th edition'),
                    'title' => $T('Rencontres Horizon', 'Horizon Forum'),
                    'text' => $T('Trois jours pour écouter, débattre et imaginer la décennie qui vient : 40 intervenants, 60 sessions, des ateliers et deux soirées de concerts.', 'Three days to listen, debate and imagine the decade ahead: 40 speakers, 60 sessions, workshops and two nights of concerts.'),
                    'date' => L::soon(120, '09:00'), 'labels' => $labels, 'expired' => $T('Les Rencontres ont commencé : bienvenue !', 'The Forum has begun: welcome!'),
                    'buttons' => [[$T('Prendre mon billet', 'Get my ticket'), $tickets], [$T('Voir le programme', 'See the program'), $program]],
                    'photo' => [$p.'accueil', 'mic', $T('Grande scène de conférence éclairée en bleu avec un public nombreux de dos', 'Large conference stage lit in blue with a big audience seen from behind')],
                ]),
                C::marquee($theme, ['items' => [$T('Climat', 'Climate'), $T('Villes', 'Cities'), $T('Intelligence artificielle', 'Artificial intelligence'), $T('Travail', 'Work'), $T('Alimentation', 'Food'), $T('Santé', 'Health'), $T('Culture', 'Culture')], 'tone' => 'dark', 'outline' => true]),
                L::bento($theme, ['eyebrow' => $T('L’édition en chiffres', 'The edition in numbers'), 'title' => $T('Trois jours, une seule ville, mille conversations', 'Three days, one city, a thousand conversations'), 'rows' => [
                    [['stat', 34, '3', $T('jours de conférences, d’ateliers et de soirées', 'days of keynotes, workshops and evening events'), 'primary'], ['photo', 66, [$p.'scene', 'mic', $T('Intervenante parlant sur scène devant un grand écran', 'Speaker talking on stage in front of a large screen')], $T('La grande scène', 'The main stage'), $T('Douze conférences pour voir loin, dans une salle de 1 200 places.', 'Twelve keynotes to look ahead, in a 1,200-seat hall.')]],
                    [['photo', 40, [$p.'ateliers', 'presentation', $T('Participants penchés sur une table de travail pendant un atelier', 'Attendees leaning over a worktable during a workshop')], $T('36 ateliers', '36 workshops'), $T('En petits groupes, pour passer de l’idée au projet.', 'In small groups, to turn ideas into projects.')], ['stat', 30, '40', $T('intervenants venus de 12 pays', 'speakers from 12 countries'), 'accent'], ['stat', 30, '2 500', $T('participants attendus', 'expected attendees'), 'dark']],
                ]]),
                B::team($theme, ['eyebrow' => $T('Intervenants', 'Speakers'), 'title' => $T('Ils prennent la parole', 'On stage this year'), 'intro' => $T('Chercheurs, artistes, entrepreneurs, élus : des voix qui ne se croisent pas assez souvent.', 'Researchers, artists, entrepreneurs, public officials: voices that rarely share a stage.'), 'shape' => 'circle', 'items' => array_slice($speakerList, 0, 4)]),
                L::tabs($theme, ['eyebrow' => $T('Programme', 'Program'), 'title' => $T('Trois jours, jour par jour', 'Three days, day by day'), 'intro' => $T('Un aperçu des temps forts ; le programme complet compte 60 sessions.', 'A glimpse of the highlights; the full program has 60 sessions.'), 'bg' => 'light', 'items' => $days]),
                B::pricing($theme, ['eyebrow' => $T('Billetterie', 'Tickets'), 'title' => $T('Choisissez votre pass', 'Choose your pass'), 'intro' => $T('Tarif réduit de 50 % pour les étudiants et les moins de 26 ans.', '50% off for students and under-26s.'), 'url' => $tickets, 'bg' => 'white', 'items' => $passes]),
                C::gallery($theme, ['eyebrow' => $T('Édition précédente', 'Last edition'), 'title' => $T('Souvenirs de l’an dernier', 'Memories from last year'), 'bg' => 'light', 'cols' => 3, 'photos' => $past]),
                C::marquee($theme, ['items' => [$T('[Partenaire principal]', '[Lead partner]'), $T('[Fondation]', '[Foundation]'), $T('[Ville hôte]', '[Host city]'), $T('[Média partenaire]', '[Media partner]'), $T('[Université]', '[University]'), $T('[Entreprise mécène]', '[Corporate sponsor]')], 'tone' => 'light', 'separator' => 'dot', 'speed' => 30]),
                C::newsletter($theme, ['eyebrow' => $T('Lettre d’information', 'Newsletter'), 'title' => $T('Le programme, avant tout le monde', 'The program, before anyone else'), 'text' => $T('Annonces d’intervenants, ouverture des ateliers, tarifs : une lettre par mois, pas plus.', 'Speaker announcements, workshop sign-ups, ticket prices: one email a month, no more.'), 'button' => $T('M’inscrire', 'Sign me up'), 'name' => false, 'layout' => 'inline', 'tone' => 'dark']),
            ]];

        $pages[] = ['key' => 'program', 'slug' => $u('programme', 'program'), 'title' => $T('Programme', 'Program'),
            'description' => $T('Programme des Rencontres Horizon jour par jour : conférences, tables rondes, ateliers, projections et concerts, avec horaires et salles.', 'Horizon Forum program day by day: keynotes, panels, workshops, screenings and concerts, with times and rooms.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Programme', 'Program'), 'title' => $T('60 sessions en trois jours', '60 sessions over three days'), 'intro' => $T('Composez votre parcours : les conférences du matin, les ateliers l’après-midi, les soirées au jardin.', 'Build your own path: keynotes in the morning, workshops in the afternoon, evenings in the garden.')]),
                L::tabs($theme, ['eyebrow' => $T('Jour par jour', 'Day by day'), 'title' => $T('Horaires et salles', 'Times and rooms'), 'intro' => $T('Programme susceptible d’évoluer : la version à jour est envoyée aux participants la veille.', 'Program subject to change: the latest version is emailed to attendees the day before.'), 'style' => 'line',
                    'photo' => [$p.'programme', 'calendar-days', $T('Badge de conférence et programme imprimé posés sur une table', 'Conference badge and printed program on a table')], 'items' => $days]),
                M::timeline($theme, ['eyebrow' => $T('À ne pas manquer', 'Don’t miss'), 'title' => $T('Les temps forts', 'Highlights'), 'bg' => 'light', 'items' => [
                    [$T('Jour 1 · 10 h', 'Day 1 · 10 am'), $T('Conférence d’ouverture', 'Opening keynote'), $T('Ce que le climat change déjà dans nos villes, nos assiettes et nos métiers.', 'What the climate is already changing in our cities, our food and our jobs.')],
                    [$T('Jour 1 · 18 h 30', 'Day 1 · 6:30 pm'), $T('Soirée d’ouverture', 'Opening night'), $T('Concert au jardin et rencontres autour d’un verre.', 'Garden concert and drinks with fellow attendees.')],
                    [$T('Jour 2 · 9 h 30', 'Day 2 · 9:30 am'), $T('L’IA au service de qui ?', 'AI, but for whom?'), $T('Une chercheuse et un syndicaliste confrontent leurs points de vue.', 'A researcher and a union leader compare their views.')],
                    [$T('Jour 2 · 20 h', 'Day 2 · 8 pm'), $T('Projection en plein air', 'Open-air screening'), $T('Un documentaire inédit, suivi d’un échange avec la réalisatrice.', 'A new documentary, followed by a Q&A with the director.')],
                    [$T('Jour 3 · 16 h', 'Day 3 · 4 pm'), $T('Clôture', 'Closing session'), $T('Dix idées pour la prochaine décennie, votées par les participants.', 'Ten ideas for the next decade, voted on by attendees.')],
                ]]),
                B::cta($theme, ['title' => $T('Votre parcours est prêt ?', 'Got your path planned?'), 'text' => $T('Les ateliers se réservent avec le billet : les places partent vite.', 'Workshops are booked with your ticket: seats go fast.'), 'buttons' => [[$T('Prendre mon billet', 'Get my ticket'), $tickets, 'accent']]]),
            ]];

        $pages[] = ['key' => 'speakers', 'slug' => $u('intervenants', 'speakers'), 'title' => $T('Intervenants', 'Speakers'),
            'description' => $T('Les 40 intervenants des Rencontres Horizon : chercheurs, artistes, entrepreneurs et élus, et les grands thèmes de cette édition.', 'The 40 speakers of the Horizon Forum: researchers, artists, entrepreneurs and public officials, and this edition’s main themes.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Intervenants', 'Speakers'), 'title' => $T('40 voix, 12 pays', '40 voices, 12 countries'), 'intro' => $T('Une programmation paritaire, qui fait dialoguer la recherche, le terrain et la création.', 'A gender-balanced lineup bringing research, practice and creative work into conversation.')]),
                B::team($theme, ['eyebrow' => $T('Ils seront là', 'Confirmed'), 'title' => $T('Premiers intervenants annoncés', 'First speakers announced'), 'shape' => 'circle', 'items' => $speakerList]),
                L::numbered($theme, ['eyebrow' => $T('Thèmes', 'Themes'), 'title' => $T('Cinq fils rouges', 'Five common threads'), 'bg' => 'light', 'items' => [
                    [$T('Le climat au quotidien', 'Climate in everyday life'), $T('Adapter les villes, les bâtiments et les métiers à des étés plus chauds.', 'Adapting cities, buildings and jobs to hotter summers.')],
                    [$T('Technologies et société', 'Technology and society'), $T('L’intelligence artificielle, les données et ce qu’elles changent pour chacun.', 'Artificial intelligence, data and what they change for everyone.')],
                    [$T('Le travail en mouvement', 'Work in motion'), $T('Semaine de quatre jours, télétravail, métiers qui naissent et disparaissent.', 'Four-day weeks, remote work, jobs being born and disappearing.')],
                    [$T('Se nourrir demain', 'Feeding tomorrow'), $T('Circuits courts, agriculture urbaine et cantines qui changent la donne.', 'Short supply chains, urban farming and canteens that change the game.')],
                    [$T('La culture comme boussole', 'Culture as a compass'), $T('Livres, films et musique pour raconter le monde qui vient.', 'Books, films and music to tell the story of the world to come.')],
                ]]),
                B::cta($theme, ['title' => $T('Vous voulez intervenir ?', 'Want to speak?'), 'text' => $T('L’appel à propositions pour les ateliers est ouvert jusqu’à deux mois avant l’événement.', 'The call for workshop proposals is open until two months before the event.'), 'buttons' => [[$T('Proposer un atelier', 'Propose a workshop'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'tickets', 'slug' => $u('billetterie', 'tickets'), 'title' => $T('Billetterie', 'Tickets'),
            'description' => $T('Billets des Rencontres Horizon : pass 1 jour, pass 3 jours et pass Horizon, tarif réduit, paiement par carte, virement ou paiement mobile.', 'Horizon Forum tickets: day pass, 3-day pass and Horizon pass, reduced rates, payment by card, bank transfer or mobile payment.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Billetterie', 'Tickets'), 'title' => $T('Réservez votre place', 'Book your seat'), 'intro' => $T('Billet électronique envoyé par e-mail, nominatif et modifiable jusqu’à sept jours avant l’ouverture.', 'E-ticket sent by email, in your name and editable up to seven days before opening.')]),
                B::pricing($theme, ['eyebrow' => $T('Tarif lancement', 'Early bird'), 'title' => $T('Trois pass, un même accueil', 'Three passes, one warm welcome'), 'intro' => $T('Tarifs par personne, toutes taxes comprises. Groupes de 10 et plus : écrivez-nous.', 'Prices per person, taxes included. Groups of 10 or more: write to us.'), 'url' => $contact, 'items' => $passes]),
                L::countdown($theme, ['eyebrow' => $T('Tarif lancement', 'Early bird'), 'title' => $T('Le tarif normal arrive bientôt', 'Regular pricing starts soon'), 'text' => $T('Après cette date, chaque pass augmente de 20 %. Réservez maintenant pour garder le tarif lancement.', 'After this date, every pass goes up by 20%. Book now to keep the early-bird price.'),
                    'date' => L::soon(30, '23:59'), 'labels' => $labels, 'expired' => $T('Le tarif normal est en vigueur.', 'Regular pricing is now in effect.'),
                    'buttons' => [[$T('Réserver maintenant', 'Book now'), $contact]]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur les billets', 'Ticket questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => $faq]),
            ]];

        $pages[] = ['key' => 'info', 'slug' => $u('infos-pratiques', 'plan-your-visit'), 'title' => $T('Infos pratiques', 'Plan your visit'),
            'description' => $T('Horaires d’ouverture, accès en transports, à vélo ou en voiture, accessibilité et hôtels partenaires à tarif négocié pour les Rencontres Horizon.', 'Opening hours, getting there by transit, bike or car, accessibility and partner hotels at negotiated rates for the Horizon Forum.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Infos pratiques', 'Plan your visit'), 'title' => $T('Venir, se repérer, se loger', 'Getting there, getting around, staying over'), 'intro' => $T('Tout ce qu’il faut savoir avant d’arriver au centre des congrès.', 'Everything you need to know before you arrive at the convention center.')]),
                L::hours($theme, ['eyebrow' => $T('Ouverture des portes', 'Doors open'), 'title' => $T('Horaires des trois jours', 'Opening hours, all three days'),
                    'photo' => [$p.'lieu', 'building-2', $T('Façade vitrée d’un centre des congrès moderne avec parvis', 'Glass facade of a modern convention center with a forecourt')],
                    'hours' => [[$T('Jour 1', 'Day 1'), $T('8 h 30 – 23 h', '8:30 am – 11 pm'), true], [$T('Jour 2', 'Day 2'), $T('9 h – 23 h 30', '9 am – 11:30 pm')], [$T('Jour 3', 'Day 3'), $T('9 h 30 – 18 h', '9:30 am – 6 pm')]],
                    'items' => [['ticket', $T('Retrait des badges dès la veille, de 16 h à 19 h', 'Badge pickup from the day before, 4 pm to 7 pm')], ['accessibility', $T('Accès de plain-pied et places réservées', 'Step-free access and reserved seating')], ['coffee', $T('Cafés et restauration sur place toute la journée', 'Cafés and food on site all day')]]]),
                L::bento($theme, ['eyebrow' => $T('Accès', 'Getting there'), 'title' => $T('Venir aux Rencontres', 'Getting to the Forum'), 'bg' => 'light', 'rows' => [
                    [['photo', 50, [$p.'acces', 'bus', $T('Tramway arrivant à une station devant un grand bâtiment moderne', 'Tram pulling into a stop in front of a large modern building')], $T('En transports', 'By public transit'), $T('Tramway et bus à 3 minutes à pied, navettes depuis la gare.', 'Tram and bus stops 3 minutes away on foot, shuttles from the station.')], ['color', 25, 'bike', $T('À vélo', 'By bike'), $T('300 places de stationnement vélo surveillées.', '300 supervised bike parking spaces.'), 'light'], ['color', 25, 'plane', $T('En avion', 'By plane'), $T('Aéroport à 25 minutes, navette directe.', 'Airport 25 minutes away, direct shuttle.'), 'primary']],
                    [['color', 25, 'car', $T('En voiture', 'By car'), $T('Parking de 800 places, covoiturage encouragé.', '800-space car park, carpooling encouraged.'), 'dark'], ['photo', 50, [$p.'hotel', 'hotel', $T('Chambre d’hôtel lumineuse avec grand lit et bureau près de la fenêtre', 'Bright hotel room with a large bed and a desk by the window')], $T('Se loger', 'Where to stay'), $T('Quatre hôtels partenaires à tarif négocié, à moins de 15 minutes.', 'Four partner hotels at negotiated rates, under 15 minutes away.')], ['stat', 25, '-15 %', $T('dans les hôtels partenaires', 'at partner hotels'), 'accent']],
                ]]),
                M::table($theme, ['eyebrow' => $T('Hôtels partenaires', 'Partner hotels'), 'title' => $T('Dormir à deux pas', 'Stay close by'), 'rows' => [
                    [$T('Hôtel', 'Hotel'), $T('Distance', 'Distance'), $T('Nuit à partir de', 'Night from'), $T('Code', 'Code')],
                    [$T('[Hôtel de la Gare] ★★★', '[Station Hotel] ★★★'), $T('8 min en tramway', '8 min by tram'), $T('92 €', '$99'), 'HORIZON15'],
                    [$T('[Hôtel du Parc] ★★★★', '[Park Hotel] ★★★★'), $T('5 min à pied', '5 min walk'), $T('138 €', '$149'), 'HORIZON15'],
                    [$T('[Résidence Les Quais] appart-hôtel', '[Riverside Suites] aparthotel'), $T('12 min à pied', '12 min walk'), $T('78 €', '$85'), 'HORIZON15'],
                    [$T('[Auberge de jeunesse Centre]', '[Downtown Hostel]'), $T('10 min en bus', '10 min by bus'), $T('32 €', '$35'), 'HORIZON15'],
                ], 'note' => $T('Tarifs négociés dans la limite des chambres réservées ; indiquez le code au moment de la réservation.', 'Negotiated rates subject to availability; quote the code when booking.')]),
            ]];

        $pages[] = ['key' => 'partners', 'slug' => $u('partenaires', 'partners'), 'title' => $T('Partenaires', 'Partners'),
            'description' => $T('Devenir partenaire des Rencontres Horizon : mécénat, stands, ateliers, visibilité auprès de 2 500 participants. Offres et formulaire de contact.', 'Become a Horizon Forum partner: sponsorship, booths, workshops and visibility with 2,500 attendees. Packages and contact form.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Partenaires', 'Partners'), 'title' => $T('Construire l’édition avec nous', 'Build this edition with us'), 'intro' => $T('Entreprises, fondations, collectivités : rejoignez les partenaires qui rendent les Rencontres possibles.', 'Companies, foundations, local authorities: join the partners who make the Forum possible.')]),
                L::priceList($theme, ['eyebrow' => $T('Offres', 'Packages'), 'title' => $T('Offres de partenariat', 'Partnership packages'), 'intro' => $T('Montants hors taxes, adaptables : chaque partenariat se construit avec vous.', 'Amounts before tax, adjustable: every partnership is built with you.'), 'groups' => [
                    [$T('Partenariats', 'Sponsorship'), [
                        [$T('Partenaire principal', 'Lead partner'), $T('25 000 €', '$27,000'), $T('Nom associé à l’édition, prise de parole en ouverture, 20 pass Horizon.', 'Name tied to the edition, opening remarks, 20 Horizon passes.'), $T('Exclusif', 'Exclusive')],
                        [$T('Partenaire d’un thème', 'Theme partner'), $T('12 000 €', '$13,000'), $T('Une journée thématique à vos couleurs et une table ronde.', 'A themed day in your colors and a panel discussion.')],
                        [$T('Partenaire des soirées', 'Evening partner'), $T('8 000 €', '$8,600'), $T('Concert ou projection présentés par votre organisation.', 'Concert or screening presented by your organization.')],
                    ]],
                    [$T('Présence sur place', 'On-site presence'), [
                        [$T('Stand au marché des initiatives', 'Booth at the initiatives fair'), $T('2 400 €', '$2,600'), $T('Espace de 9 m², mobilier et électricité, 2 pass 3 jours.', '100 sq ft space, furniture and power, two 3-day passes.')],
                        [$T('Atelier sponsorisé', 'Sponsored workshop'), $T('3 500 €', '$3,800'), $T('Un atelier de 90 minutes co-construit avec l’équipe.', 'A 90-minute workshop co-designed with our team.')],
                        [$T('Billets solidaires', 'Community tickets'), $T('À partir de 1 000 €', 'From $1,100'), $T('Des places offertes à des étudiants et associations.', 'Free seats for students and nonprofits.'), $T('Mécénat', 'Giving')],
                    ]],
                ]]),
                C::form($theme, ['eyebrow' => $T('Devenir partenaire', 'Become a partner'), 'title' => $T('Parlons de votre projet', 'Let’s talk about your goals'), 'intro' => $T('Notre équipe partenariats vous répond sous trois jours ouvrés avec une proposition sur mesure.', 'Our partnerships team replies within three business days with a tailored proposal.'),
                    'bullets' => [$T('Dossier de partenariat envoyé par e-mail', 'Partnership deck sent by email'), $T('Rendez-vous de 30 minutes', '30-minute call'), $T('Bilan chiffré après l’événement', 'Post-event results report')],
                    'name' => $T('Devenir partenaire', 'Become a partner'), 'button' => $T('Envoyer ma demande', 'Send my request'), 'success' => $T('Merci ! L’équipe partenariats vous répond sous trois jours ouvrés.', 'Thank you! Our partnerships team will reply within three business days.'), 'anchor' => 'partenariat',
                    'fields' => [
                        ['text', $T('Organisation', 'Organization'), 'organisation', true, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', 'E-mail', 'email', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['select', $T('Offre envisagée', 'Package of interest'), 'offre', false, '50', [$T('Partenaire principal', 'Lead partner'), $T('Partenaire d’un thème', 'Theme partner'), $T('Partenaire des soirées', 'Evening partner'), $T('Stand', 'Booth'), $T('Atelier sponsorisé', 'Sponsored workshop'), $T('Billets solidaires', 'Community tickets'), $T('Je ne sais pas encore', 'Not sure yet')]],
                        ['select', $T('Budget indicatif', 'Indicative budget'), 'budget', false, '50', [$T('Moins de 3 000 €', 'Under $3,000'), $T('3 000 – 10 000 €', '$3,000 – $10,000'), $T('10 000 – 25 000 €', '$10,000 – $25,000'), $T('Plus de 25 000 €', 'Over $25,000')]],
                        ['textarea', $T('Vos objectifs', 'Your goals'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ce partenariat.', 'I agree to be contacted about this partnership.'), 'consentement', true],
                    ]]),
                C::marquee($theme, ['items' => [$T('[Partenaire principal]', '[Lead partner]'), $T('[Fondation]', '[Foundation]'), $T('[Ville hôte]', '[Host city]'), $T('[Média partenaire]', '[Media partner]'), $T('[Université]', '[University]'), $T('[Entreprise mécène]', '[Corporate sponsor]')], 'tone' => 'primary', 'separator' => 'dot', 'speed' => 30]),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites', 'news'), 'title' => $T('Actualités', 'News'),
            'description' => $T('Actualités des Rencontres Horizon : annonces d’intervenants, coulisses de l’organisation, conseils pratiques et retours sur l’édition précédente.', 'Horizon Forum news: speaker announcements, behind the scenes, practical tips and looking back at the last edition.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Actualités', 'News'), 'title' => $T('Le journal des Rencontres', 'The Forum journal'), 'intro' => $T('Annonces, coulisses et conseils pour profiter des trois jours.', 'Announcements, behind the scenes and tips to make the most of three days.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 7, 'more' => $T('Lire l’article', 'Read the article')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Sections'), 'title' => $T('Par rubrique', 'By section')]),
                C::newsletter($theme, ['eyebrow' => $T('Lettre d’information', 'Newsletter'), 'title' => $T('Ne manquez aucune annonce', 'Never miss an announcement'), 'text' => $T('Une lettre par mois, et une alerte le jour de l’ouverture des ateliers.', 'One email a month, plus an alert the day workshop sign-ups open.'), 'button' => $T('M’inscrire', 'Sign me up'), 'name' => false, 'layout' => 'inline']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’équipe des Rencontres Horizon : billetterie, presse et accréditations, intervenants, bénévoles et partenariats.', 'Contact the Horizon Forum team: tickets, press and accreditation, speakers, volunteers and partnerships.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Une question ? Écrivez-nous', 'A question? Write to us'), 'intro' => $T('L’équipe répond en semaine sous 48 heures, et chaque jour pendant l’événement.', 'The team replies within 48 hours on weekdays, and every day during the event.')]),
                B::contact($theme, ['title' => $T('L’équipe des Rencontres', 'The Forum team'), 'intro' => $T('Précisez votre numéro de billet si votre question concerne une réservation.', 'Include your ticket number if your question is about a booking.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Lundi – vendredi, 9 h – 18 h', 'Monday – Friday, 9 am – 6 pm')],
                    ], 'social' => ['instagram', 'youtube', 'x', 'facebook'], 'subject' => true, 'bg' => 'white']),
                L::flip($theme, ['eyebrow' => $T('Le bon interlocuteur', 'The right contact'), 'title' => $T('Selon votre demande', 'Depending on your request'), 'bg' => 'light', 'items' => [
                    ['newspaper', $T('Presse', 'Press'), $T('Accréditations et interviews', 'Accreditation and interviews'), $T('Service de presse', 'Press office'), $T('Demande d’accréditation jusqu’à dix jours avant l’ouverture, avec votre carte de presse.', 'Request accreditation up to ten days before opening, with your press card.'), $T('Écrire', 'Write'), 'mailto:contact@exemple.org'],
                    ['hand-heart', $T('Bénévoles', 'Volunteers'), $T('Rejoindre l’équipe', 'Join the crew'), $T('120 bénévoles', '120 volunteers'), $T('Accueil, orientation, salles : un pass offert pour deux demi-journées données.', 'Welcome desk, wayfinding, rooms: a free pass for two half-days given.'), $T('Postuler', 'Apply'), 'mailto:contact@exemple.org'],
                    ['mic', $T('Intervenants', 'Speakers'), $T('Proposer un atelier', 'Propose a workshop'), $T('Appel à propositions', 'Call for proposals'), $T('Un résumé de 300 mots, le format et le public visé suffisent pour commencer.', 'A 300-word summary, the format and the intended audience are enough to start.'), $T('Proposer', 'Propose'), 'mailto:contact@exemple.org'],
                    ['handshake', $T('Partenaires', 'Partners'), $T('Soutenir l’édition', 'Support the edition'), $T('Offres de partenariat', 'Partnership packages'), $T('Mécénat, stands, ateliers : découvrez les offres et écrivez-nous.', 'Sponsorship, booths, workshops: see the packages and write to us.'), $T('Voir les offres', 'See packages'), $partners],
                ]]),
            ]];

        $blog = [
            'base' => $u('actualites', 'news'),
            'title' => $T('Actualités', 'News'),
            'categories' => [
                'annonces' => [$T('Annonces', 'Announcements'), $T('Intervenants, programme et billetterie.', 'Speakers, program and tickets.')],
                'coulisses' => [$T('Coulisses', 'Behind the scenes'), $T('L’équipe, les bénévoles et la préparation.', 'The team, volunteers and preparations.')],
                'pratique' => [$T('Pratique', 'Practical'), $T('Conseils pour profiter des trois jours.', 'Tips to make the most of three days.')],
            ],
            'posts' => [
                ['key' => 'premiers-noms', 'slug' => $u('premiers-intervenants-annonces', 'first-speakers-announced'), 'category' => 'annonces', 'tags' => [$T('Intervenants', 'Speakers')],
                    'title' => $T('Les dix premiers intervenants sont annoncés', 'The first ten speakers are announced'),
                    'excerpt' => $T('Une climatologue, une architecte, un romancier : la programmation prend forme.', 'A climate scientist, an architect, a novelist: the lineup is taking shape.'),
                    'photo' => [$p.'article-intervenants', 'mic', $T('Conférencier tenant un micro devant un écran géant, vu de profil', 'Speaker holding a microphone in front of a giant screen, seen in profile')],
                    'heading' => $T('Une édition tournée vers l’action', 'An edition focused on action'),
                    'body' => [
                        $T('Cette année, chaque conférence de la grande scène est suivie d’un atelier pratique animé par l’intervenant lui-même.', 'This year, every main stage keynote is followed by a hands-on workshop led by the speaker.'),
                        $T('La programmation reste paritaire et accueille pour la première fois des intervenants venus de douze pays.', 'The lineup remains gender-balanced and, for the first time, features speakers from twelve countries.'),
                        $T('Les trente noms suivants seront annoncés dans la lettre d’information du mois prochain.', 'The next thirty names will be revealed in next month’s newsletter.'),
                    ]],
                ['key' => 'benevoles', 'slug' => $u('dans-les-coulisses-avec-les-benevoles', 'behind-the-scenes-with-volunteers'), 'category' => 'coulisses', 'tags' => [$T('Bénévoles', 'Volunteers')],
                    'title' => $T('Dans les coulisses avec les 120 bénévoles', 'Behind the scenes with 120 volunteers'),
                    'excerpt' => $T('Accueil, orientation, régie : ils font tourner les Rencontres. Rencontre avant l’ouverture.', 'Welcome desk, wayfinding, stage crew: they keep the Forum running. A look before opening day.'),
                    'photo' => [$p.'article-benevoles', 'hand-heart', $T('Groupe de bénévoles en t-shirts identiques souriant devant une entrée', 'Group of volunteers in matching t-shirts smiling at an entrance')],
                    'quote' => $T('« On vient pour aider, on repart avec des idées plein la tête. »', '“You come to help, you leave with your head full of ideas.”'),
                    'body' => [
                        $T('Chaque bénévole suit une demi-journée de formation : plan du site, sécurité, accueil des personnes en situation de handicap.', 'Every volunteer attends a half-day training: site map, safety, welcoming people with disabilities.'),
                        $T('En échange de deux demi-journées, ils reçoivent un pass pour assister aux sessions de leur choix.', 'In return for two half-days, they receive a pass to attend the sessions of their choice.'),
                        $T('Les inscriptions restent ouvertes jusqu’à un mois avant l’événement.', 'Sign-ups stay open until one month before the event.'),
                    ]],
                ['key' => 'conseils', 'slug' => $u('preparer-ses-trois-jours', 'planning-your-three-days'), 'category' => 'pratique', 'tags' => [$T('Conseils', 'Tips')],
                    'title' => $T('Préparer ses trois jours en cinq conseils', 'Five tips to plan your three days'),
                    'excerpt' => $T('Réserver ses ateliers tôt, alterner les formats, garder du temps pour les rencontres imprévues.', 'Book workshops early, mix formats and leave time for unplanned conversations.'),
                    'photo' => [$p.'article-conseils', 'notebook-pen', $T('Carnet ouvert, stylo et tasse de café posés sur un programme de conférence', 'Open notebook, pen and coffee cup on a conference program')],
                    'heading' => $T('Un parcours, pas une course', 'A path, not a race'),
                    'body' => [
                        $T('Les ateliers se réservent en même temps que le billet : choisissez-les dès la réservation pour avoir le plus de choix.', 'Workshops are booked with your ticket: pick them right away for the widest choice.'),
                        $T('Alternez une grande conférence et un format en petit groupe : vous retiendrez davantage.', 'Alternate a big keynote with a small-group format: you will remember more.'),
                        $T('Gardez une plage libre chaque après-midi pour les rencontres imprévues, souvent les plus utiles.', 'Keep a free slot every afternoon for unplanned conversations, often the most useful ones.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Programme', 'Program'), 'url' => $program],
                    ['label' => $T('Intervenants', 'Speakers'), 'url' => $speakers],
                    ['label' => $T('Billetterie', 'Tickets'), 'url' => $tickets],
                    ['label' => $T('Infos pratiques', 'Plan your visit'), 'url' => $info],
                    ['label' => $T('Partenaires', 'Partners'), 'url' => $partners],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                ],
                'cta_label' => $T('Prendre mon billet', 'Get my ticket'),
                'cta_url' => $tickets,
                'announcement' => [$T('Tarif lancement', 'Early bird'), $T('Les pass sont à prix réduit pendant encore quelques semaines.', 'Passes are discounted for a few more weeks.'), $T('Réserver', 'Book now'), $tickets],
                'footer_text' => $T('Rencontres Horizon : trois jours de conférences, d’ateliers et de concerts pour imaginer la décennie qui vient. Nom, dates, intervenants et tarifs présentés à titre d’exemple.', 'Horizon Forum: three days of keynotes, workshops and concerts to imagine the decade ahead. Name, dates, speakers and prices shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Programme', 'Program'), 'url' => $program],
                    ['label' => $T('Billetterie', 'Tickets'), 'url' => $tickets],
                    ['label' => $T('Infos pratiques', 'Plan your visit'), 'url' => $info],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
