<?php

/*
 * Pack « ONG et associations » — association locale avec espace membres : 8 pages, en français
 * et en anglais. Page « Espace membres » protégée par mot de passe (mot de passe par défaut
 * « espace-membres » / « members-area », haché à l'installation et à changer), FAQ avec
 * recherche, bulletin d'adhésion, moyens de don, statuts et comptes rendus en PDF.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\LayoutBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'ONG et associations', 'en' => 'NGOs and nonprofits'],
        'icon' => 'hand-heart',
        'keywords' => ['association', 'adhérents', 'membres', 'bénévoles', 'cotisation', 'espace membres', 'assemblée générale', 'club', 'nonprofit', 'association', 'members', 'volunteers', 'membership', 'community', 'club'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $about = $u('/l-association', '/about-us');
        $activities = $u('/activites', '/activities');
        $news = $u('/actualites', '/news');
        $join = $u('/adherer', '/join');
        $support = $u('/soutenir', '/donate');
        $members = $u('/espace-membres', '/members');
        $contact = '/contact';
        $note = $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.');

        $agenda = [
            [$T('Atelier réparation', 'Repair workshop'), $T('Samedi 14 mars · 10 h – 13 h', 'Saturday, March 14 · 10 am – 1 pm'), $T('Salle de l’association', 'Association hall')],
            [$T('Sortie nature en famille', 'Family nature walk'), $T('Dimanche 22 mars · 9 h', 'Sunday, March 22 · 9 am'), $T('Départ devant la mairie', 'Meet in front of the town hall')],
            [$T('Soirée jeux de société', 'Board game night'), $T('Vendredi 27 mars · 19 h', 'Friday, March 27 · 7 pm'), $T('Salle de l’association', 'Association hall')],
            [$T('Assemblée générale', 'Annual general meeting'), $T('Samedi 4 avril · 15 h', 'Saturday, April 4 · 3 pm'), $T('Ouverte à tous les adhérents', 'Open to all members')],
        ];
        $faq = [
            [$T('Qui peut adhérer ?', 'Who can join?'), $T('Toute personne qui partage nos valeurs, quel que soit son âge. Les mineurs adhèrent avec l’accord d’un parent.', 'Anyone who shares our values, whatever their age. Minors join with a parent’s consent.')],
            [$T('Combien coûte l’adhésion ?', 'How much is membership?'), $T('20 € par an pour une personne, 35 € pour une famille, et un tarif solidaire à 5 € sur simple demande.', '$20 a year for one person, $35 for a family, and a $5 solidarity rate on request.')],
            [$T('Comment payer ma cotisation ?', 'How do I pay my dues?'), $T('Par carte bancaire en ligne, par virement, par paiement mobile ou en espèces lors d’une permanence.', 'By card online, bank transfer, mobile payment or cash during office hours.')],
            [$T('Que donne droit l’adhésion ?', 'What does membership include?'), $T('Accès à toutes les activités, à l’espace membres, au droit de vote à l’assemblée générale et à l’assurance pendant les activités.', 'Access to every activity, the members’ area, voting rights at the general meeting and insurance during activities.')],
            [$T('Comment accéder à l’espace membres ?', 'How do I access the members’ area?'), $T('Le mot de passe est envoyé à chaque adhérent avec la confirmation d’adhésion, et rappelé dans chaque lettre d’information.', 'The password is sent to every member with their membership confirmation, and repeated in each newsletter.')],
            [$T('Puis-je devenir bénévole sans adhérer ?', 'Can I volunteer without joining?'), $T('Oui, pour une première fois. Pour vous engager dans la durée, l’adhésion vous assure pendant les activités.', 'Yes, the first time. To get involved over time, membership covers your insurance during activities.')],
            [$T('Mes dons sont-ils déductibles des impôts ?', 'Are donations tax-deductible?'), $T('Selon la législation de votre pays et le statut de l’association : un reçu vous est envoyé pour chaque don.', 'Depending on your country’s laws and the association’s status: a receipt is sent for every donation.')],
            [$T('Comment quitter l’association ?', 'How do I leave the association?'), $T('Il suffit de ne pas renouveler votre cotisation, ou de nous écrire. Vos données sont alors supprimées.', 'Simply don’t renew your dues, or write to us. Your data is then deleted.')],
        ];
        $cta = ['title' => $T('Rejoignez-nous', 'Join us'), 'text' => $T('Adhérer, c’est participer à toutes les activités, voter à l’assemblée générale et faire vivre le quartier.', 'Joining means taking part in every activity, voting at the general meeting and keeping the neighborhood alive.'),
            'buttons' => [[$T('Adhérer', 'Join'), $join, 'accent'], [$T('Faire un don', 'Donate'), $support, 'outline-light']]];

        $pages = [];

        // Variante d'accueil : cercle (photo et carte qui la chevauche), quartier (diaporama, bento).
        $layout = $o['layout'] ?? 'cercle';
        $ph = fn (array $d) => $layout === 'quartier' ? L::pageTitle($theme, $d, 'rule') : B::pageHeader($theme, $d);
        $features = B::features($theme, ['eyebrow' => $T('Nos activités', 'What we do'), 'title' => $T('Il y en a pour tout le monde', 'Something for everyone'), 'cols' => 4, 'items' => [
                    ['wrench', $T('Atelier réparation', 'Repair workshop'), $T('Vélos, petits appareils, vêtements : on répare ensemble au lieu de jeter.', 'Bikes, small appliances, clothes: we fix them together instead of throwing them away.'), $activities, $T('Les horaires', 'Opening times')],
                    ['book-open', $T('Aide aux devoirs', 'Homework help'), $T('Des bénévoles accompagnent les élèves, du primaire au lycée.', 'Volunteers help pupils from primary to high school.'), $activities, $T('S’inscrire', 'Sign up')],
                    ['tree-pine', $T('Sorties nature', 'Nature outings'), $T('Balades, jardin partagé et nettoyages de quartier.', 'Walks, a shared garden and neighborhood clean-ups.'), $activities, $T('L’agenda', 'Calendar')],
                    ['party-popper', $T('Fêtes et soirées', 'Parties and evenings'), $T('Repas partagés, jeux et fête de quartier chaque été.', 'Potlucks, game nights and a street party every summer.'), $activities, $T('L’agenda', 'Calendar')],
                ]]);
        $membersBox = C::members($theme, [
                    'title' => $T('Espace membres', 'Members’ area'),
                    'text' => $T('Comptes rendus, planning des bénévoles et documents de l’assemblée générale : réservés aux adhérents, avec le mot de passe reçu à l’adhésion.', 'Meeting minutes, volunteer schedules and general meeting documents: for members only, with the password received when joining.'),
                    'buttons' => [[$T('Accéder à l’espace membres', 'Go to the members’ area'), $members], [$T('Pas encore adhérent ?', 'Not a member yet?'), $join]],
                    'bg' => 'light',
                ]);
        $testimonials = B::testimonials($theme, ['eyebrow' => $T('Témoignages', 'Testimonials'), 'title' => $T('Ils font vivre l’association', 'The people behind the association'), 'bg' => 'white', 'items' => [
                    [$T('Arrivée dans le quartier sans connaître personne, j’y ai trouvé des amis et un vrai rôle de bénévole.', 'I moved here knowing no one; I found friends and a real role as a volunteer.'), '[Prénom Nom]', $T('Bénévole à l’aide aux devoirs', 'Homework help volunteer')],
                    [$T('L’atelier réparation a sauvé mon vélo et ma machine à coudre. Et j’ai appris à le faire moi-même.', 'The repair workshop saved my bike and my sewing machine. And I learned to do it myself.'), '[Prénom Nom]', $T('Adhérent', 'Member')],
                    [$T('Mes enfants attendent la fête de quartier toute l’année.', 'My kids wait all year for the street party.'), '[Prénom Nom]', $T('Adhérente', 'Member')],
                ]]);
        $home = match ($layout) {
            'quartier' => [
                L::slider($theme, ['slides' => [
                    ['association-accueil', 'users', $T('Bénévoles souriants qui préparent une fête de quartier', 'Smiling volunteers preparing a street party'), $T('Association depuis 2009', 'Nonprofit since 2009'), $T('Ensemble, on fait vivre le quartier', 'Together, we bring the neighborhood to life'), $T('Ateliers, sorties, aide aux devoirs et fêtes : 400 adhérents et 60 bénévoles.', 'Workshops, outings, homework help and parties: 400 members and 60 volunteers.'), $T('Nos activités', 'Our activities'), $activities],
                    ['association-ag', 'vote', $T('Adhérents réunis en assemblée générale dans une salle', 'Members gathered for the general meeting in a hall'), $T('Samedi 4 avril, 15 h', 'Saturday, April 4, 3 pm'), $T('Assemblée générale', 'General meeting'), $T('Bilan de l’année, comptes et élection du bureau : chaque adhérent a une voix.', 'The year in review, accounts and board election: every member has a vote.'), $T('L’ordre du jour', 'The agenda'), $news],
                    ['association-jardin', 'sprout', $T('Jardin partagé avec des bacs de légumes et des bénévoles', 'Shared garden with vegetable beds and volunteers'), $T('20 € par an', '$20 a year'), $T('Rejoignez-nous', 'Join us'), $T('Toutes les activités, l’espace membres et le droit de vote.', 'Every activity, the members’ area and voting rights.'), $T('Adhérer', 'Join'), $join],
                ]]),
                L::bento($theme, ['eyebrow' => $T('Nos activités', 'What we do'), 'title' => $T('Il y en a pour tout le monde', 'Something for everyone'), 'feature' => ['association-atelier', 'wrench', $T('Bénévole qui répare un vélo avec un jeune', 'Volunteer repairing a bike with a teenager')], 'items' => [
                    ['wrench', $T('Atelier réparation', 'Repair workshop'), $T('Vélos, petits appareils, vêtements : on répare ensemble au lieu de jeter, un samedi sur deux.', 'Bikes, small appliances, clothes: we fix them together instead of throwing them away, every other Saturday.')],
                    ['book-open', $T('Aide aux devoirs', 'Homework help'), $T('Lundi et jeudi, du primaire au lycée.', 'Monday and Thursday, primary to high school.')],
                    ['sprout', $T('Jardin partagé', 'Shared garden'), $T('Une parcelle cultivée ensemble.', 'A plot we grow together.')],
                    ['tree-pine', $T('Sorties nature', 'Nature outings'), $T('Une balade par mois, en famille.', 'One walk a month, for families.')],
                    ['party-popper', $T('Fête de quartier', 'Street party'), $T('Chaque été, toute la rue en fête.', 'Every summer, the whole street celebrates.')],
                ]]),
                B::stats($theme, ['bg' => 'primary', 'items' => [
                    [400, '', $T('adhérents', 'members')],
                    [60, '', $T('bénévoles actifs', 'active volunteers')],
                    [120, '', $T('activités par an', 'activities a year')],
                    [15, $T(' ans', ' yrs'), $T('d’engagement', 'of commitment')],
                ]]),
                B::events($theme, ['eyebrow' => $T('Agenda', 'Calendar'), 'title' => $T('Les prochains rendez-vous', 'Upcoming events'), 'items' => $agenda, 'cols' => 2]),
                $membersBox,
                B::cta($theme, $cta),
            ],
            default => [
                L::overlap($theme, [
                    'photo' => ['association-accueil', 'users', $T('Bénévoles souriants qui préparent une fête de quartier', 'Smiling volunteers preparing a street party')],
                    'eyebrow' => $T('Association depuis 2009', 'Nonprofit since 2009'),
                    'title' => $T('Ensemble, on fait vivre le quartier', 'Together, we bring the neighborhood to life'),
                    'text' => $T('Ateliers, sorties, aide aux devoirs et fêtes de quartier : des adhérents et des bénévoles qui partagent leur temps et leurs savoir-faire.', 'Workshops, outings, homework help and street parties: members and volunteers sharing their time and skills.'),
                    'buttons' => [[$T('Adhérer', 'Join'), $join], [$T('Nos activités', 'Our activities'), $activities]],
                    'facts' => [['400', $T('adhérents', 'members')], ['60', $T('bénévoles', 'volunteers')], ['120', $T('activités par an', 'activities a year')]],
                ]),
                L::heading($theme, ['eyebrow' => $T('Agenda', 'Calendar'), 'title' => $T('Les prochains rendez-vous', 'Upcoming events'), 'link' => [$T('Toutes les activités', 'All activities'), $activities], 'top' => 72]),
                L::dates($theme, ['bg' => 'white', 'items' => [
                    ['14', $T('mars', 'Mar'), $T('Atelier réparation', 'Repair workshop'), $T('10 h – 13 h · salle de l’association', '10 am – 1 pm · association hall'), $T('S’inscrire', 'Sign up'), $contact],
                    ['22', $T('mars', 'Mar'), $T('Sortie nature', 'Nature walk'), $T('9 h · départ devant la mairie', '9 am · meet at the town hall'), $T('S’inscrire', 'Sign up'), $contact],
                    ['27', $T('mars', 'Mar'), $T('Soirée jeux', 'Game night'), $T('19 h · entrée libre', '7 pm · free entry'), $T('Infos', 'Info'), $activities, true],
                    ['04', $T('avr.', 'Apr'), $T('Assemblée générale', 'General meeting'), $T('15 h · ouverte à tous les adhérents', '3 pm · open to all members'), $T('Ordre du jour', 'Agenda'), $news, true],
                ]]),
                $features,
                $membersBox,
                $testimonials,
                B::cta($theme, $cta),
            ],
        };
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Association locale : activités pour tous, entraide et vie de quartier. Adhésion, agenda, dons et espace membres.', 'Local association: activities for all, mutual help and neighborhood life. Membership, events, donations and members’ area.'),
            'sections' => $home];

        $pages[] = ['key' => 'about', 'slug' => $u('l-association', 'about-us'), 'title' => $T('L’association', 'About us'),
            'description' => $T('Histoire, valeurs, conseil d’administration et documents officiels de l’association : statuts, règlement intérieur, rapport d’activité.', 'History, values, board and official documents: bylaws, internal rules and activity report.'),
            'sections' => [
                $ph(['eyebrow' => $T('L’association', 'About us'), 'title' => $T('Une association ouverte à tous', 'An association open to all'), 'intro' => $T('Indépendante, laïque, gérée par ses adhérents.', 'Independent, non-partisan, run by its members.')]),
                B::split($theme, [
                    'eyebrow' => $T('Notre histoire', 'Our story'),
                    'title' => $T('Née d’un repas de quartier', 'Born at a neighborhood dinner'),
                    'html' => '<p>'.e($T('En 2009, une dizaine de voisins organisent un repas dans la rue. L’envie de continuer est née ce soir-là : l’association a été créée trois mois plus tard.', 'In 2009, a dozen neighbors held a dinner in the street. The wish to keep going was born that night: the association was founded three months later.')).'</p><p>'.e($T('Elle est gérée bénévolement par un conseil d’administration élu chaque année en assemblée générale.', 'It is run on a volunteer basis by a board elected each year at the general meeting.')).'</p>',
                    'photo' => ['association-histoire', 'utensils', $T('Grande tablée de voisins partageant un repas en plein air', 'Long table of neighbors sharing an outdoor meal')],
                ]),
                B::pillars($theme, ['eyebrow' => $T('Valeurs', 'Values'), 'title' => $T('Ce qui nous rassemble', 'What brings us together'), 'bg' => 'light', 'items' => [
                    ['smile', $T('Ouverture', 'Openness'), $T('Chacun est bienvenu, quels que soient son âge, son origine ou ses moyens.', 'Everyone is welcome, whatever their age, background or means.')],
                    ['hand-helping', $T('Entraide', 'Mutual help'), $T('Chacun apporte ce qu’il sait faire, et apprend des autres.', 'Everyone brings what they can do, and learns from others.')],
                    ['vote', $T('Démocratie', 'Democracy'), $T('Une personne, une voix : les adhérents décident ensemble.', 'One person, one vote: members decide together.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Le bureau', 'The board'), 'title' => $T('Élus par les adhérents', 'Elected by members'), 'items' => [
                    ['[Prénom Nom]', $T('Présidente', 'Chair'), 'association-equipe-1'],
                    ['[Prénom Nom]', $T('Trésorier', 'Treasurer'), 'association-equipe-2'],
                    ['[Prénom Nom]', $T('Secrétaire', 'Secretary'), 'association-equipe-3'],
                    ['[Prénom Nom]', $T('Coordination des bénévoles', 'Volunteer coordinator'), 'association-equipe-4'],
                ]]),
                C::documents($theme, ['eyebrow' => $T('Transparence', 'Transparency'), 'title' => $T('Documents officiels', 'Official documents'), 'intro' => $T('Nos statuts et nos comptes sont publics.', 'Our bylaws and accounts are public.'), 'layout' => 'grid', 'cols' => 3, 'items' => [
                    [$T('association-statuts-fr', 'association-bylaws-en'), $T('Statuts', 'Bylaws'), $T('Objet, membres, gouvernance et assemblée générale.', 'Purpose, members, governance and general meeting.'), $T('Version en vigueur', 'Current version'), [
                        ['h', $T('Article 1 — Nom et objet', 'Article 1 — Name and purpose')], $T('L’association a pour objet de favoriser les liens entre les habitants par des activités culturelles, solidaires et de loisirs.', 'The association’s purpose is to foster ties between residents through cultural, mutual-aid and leisure activities.'),
                        ['h', $T('Article 2 — Membres', 'Article 2 — Members')], $T('Est membre toute personne à jour de sa cotisation annuelle.', 'Any person who has paid their annual dues is a member.'),
                        ['h', $T('Article 3 — Assemblée générale', 'Article 3 — General meeting')], $T('Elle se réunit une fois par an et élit le conseil d’administration.', 'It meets once a year and elects the board.'), $note,
                    ]],
                    [$T('association-reglement-fr', 'association-rules-en'), $T('Règlement intérieur', 'Internal rules'), $T('Fonctionnement des activités et des locaux.', 'How activities and premises work.'), $T('Adopté en assemblée générale', 'Adopted at the general meeting'), [
                        ['h', $T('Activités', 'Activities')], ['li', $T('Inscription conseillée pour les ateliers', 'Registration advised for workshops')], ['li', $T('Les mineurs sont sous la responsabilité de leurs parents', 'Minors are under their parents’ responsibility')],
                        ['h', $T('Locaux', 'Premises')], ['li', $T('Le dernier parti ferme la salle', 'The last one out locks the hall')], ['li', $T('Le matériel prêté est rendu propre', 'Borrowed equipment is returned clean')], $note,
                    ]],
                    [$T('association-rapport-fr', 'association-report-en'), $T('Rapport d’activité', 'Activity report'), $T('Bilan de l’année et comptes simplifiés.', 'The year in review and simplified accounts.'), $T('Année écoulée', 'Last year'), [
                        ['h', $T('L’année en chiffres', 'The year in figures')], ['li', $T('120 activités, 2 300 participations', '120 activities, 2,300 participations')], ['li', $T('400 adhérents, 60 bénévoles', '400 members, 60 volunteers')],
                        ['h', $T('Comptes simplifiés', 'Simplified accounts')], ['li', $T('Recettes : cotisations 30 %, dons 25 %, subventions 45 %', 'Income: dues 30%, donations 25%, grants 45%')], ['li', $T('Dépenses : activités 70 %, locaux 20 %, fonctionnement 10 %', 'Spending: activities 70%, premises 20%, running costs 10%')], $note,
                    ]],
                ]]),
            ]];

        $pages[] = ['key' => 'activities', 'slug' => $u('activites', 'activities'), 'title' => $T('Activités', 'Activities'),
            'description' => $T('Toutes les activités de l’association : ateliers, aide aux devoirs, sorties, jardin partagé, fêtes. Horaires et agenda.', 'All our activities: workshops, homework help, outings, shared garden, parties. Times and calendar.'),
            'sections' => [
                $ph(['eyebrow' => $T('Activités', 'Activities'), 'title' => $T('Apprendre, partager, se retrouver', 'Learn, share, get together'), 'intro' => $T('Toutes les activités sont ouvertes aux adhérents ; la première séance est offerte.', 'All activities are open to members; your first session is free.')]),
                B::cards($theme, ['items' => [
                    ['association-atelier', 'wrench', $T('Atelier réparation', 'Repair workshop'), $T('Un samedi sur deux : bénévoles bricoleurs et outils à disposition.', 'Every other Saturday: handy volunteers and tools available.')],
                    ['association-devoirs', 'book-open', $T('Aide aux devoirs', 'Homework help'), $T('Lundi et jeudi après l’école, en petits groupes.', 'Monday and Thursday after school, in small groups.')],
                    ['association-jardin', 'sprout', $T('Jardin partagé', 'Shared garden'), $T('Une parcelle cultivée ensemble, récoltes partagées.', 'A plot we grow together, harvests shared.')],
                    ['association-sortie', 'tree-pine', $T('Sorties nature', 'Nature outings'), $T('Une balade par mois, adaptée aux familles.', 'One walk a month, family friendly.')],
                    ['association-jeux', 'gamepad-2', $T('Soirées jeux', 'Game nights'), $T('Jeux de société le dernier vendredi du mois.', 'Board games on the last Friday of the month.')],
                    ['association-fete', 'party-popper', $T('Fête de quartier', 'Street party'), $T('Chaque été, une journée de fête pour tout le quartier.', 'Every summer, a day of celebration for the whole neighborhood.')],
                ]]),
                B::schedule($theme, ['eyebrow' => $T('Horaires', 'Times'), 'title' => $T('Chaque semaine', 'Every week'), 'groups' => [
                    [$T('Activités régulières', 'Regular activities'), [['book-open', $T('Aide aux devoirs : lundi et jeudi, 16 h 30 – 18 h', 'Homework help: Monday and Thursday, 4:30 – 6 pm')], ['wrench', $T('Atelier réparation : un samedi sur deux, 10 h – 13 h', 'Repair workshop: every other Saturday, 10 am – 1 pm')], ['sprout', $T('Jardin partagé : mercredi, 17 h – 19 h', 'Shared garden: Wednesday, 5 – 7 pm')]]],
                    [$T('Permanences', 'Office hours'), [['clock', $T('Mardi : 17 h – 19 h', 'Tuesday: 5 – 7 pm')], ['clock', $T('Samedi : 10 h – 12 h', 'Saturday: 10 am – noon')], ['map-pin', $T('Salle de l’association, [adresse]', 'Association hall, [address]')]]],
                ]]),
                B::events($theme, ['eyebrow' => $T('Agenda', 'Calendar'), 'title' => $T('Prochains rendez-vous', 'Upcoming events'), 'items' => $agenda]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites', 'news'), 'title' => $T('Actualités', 'News'),
            'description' => $T('Les nouvelles de l’association : comptes rendus d’activités, appels à bénévoles et annonces.', 'News from the association: activity reports, calls for volunteers and announcements.'),
            'sections' => [
                $ph(['eyebrow' => $T('Actualités', 'News'), 'title' => $T('La vie de l’association', 'Life at the association'), 'intro' => $T('Ce qui s’est passé, ce qui se prépare.', 'What happened, what’s coming up.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::newsletter($theme, ['eyebrow' => $T('Lettre d’information', 'Newsletter'), 'title' => $T('Recevez l’agenda chaque mois', 'Get the calendar every month'), 'text' => $T('Activités, appels à bénévoles et rappel du mot de passe de l’espace membres pour les adhérents.', 'Activities, calls for volunteers and the members’ area password reminder for members.'),
                    'button' => $T('Je m’inscris', 'Sign me up'), 'consent' => $T('Une lettre par mois. Désinscription en un clic.', 'One letter a month. Unsubscribe in one click.')]),
            ]];

        $pages[] = ['key' => 'join', 'slug' => $u('adherer', 'join'), 'title' => $T('Adhérer', 'Join'),
            'description' => $T('Adhérez en ligne : cotisations, bulletin d’adhésion et réponses à toutes vos questions, avec recherche.', 'Join online: membership dues, sign-up form and answers to all your questions, with search.'),
            'sections' => [
                $ph(['eyebrow' => $T('Adhérer', 'Join'), 'title' => $T('Devenez membre', 'Become a member'), 'intro' => $T('Une cotisation annuelle, et toutes les activités vous sont ouvertes.', 'One yearly fee, and every activity is open to you.')]),
                B::pricing($theme, ['eyebrow' => $T('Cotisations', 'Dues'), 'title' => $T('Une cotisation pour l’année', 'One fee for the year'), 'url' => '#'.'adhesion', 'items' => [
                    [$T('Individuelle', 'Individual'), '20', $T('€', '$'), $T('/ an', '/ year'), $T('Pour une personne.', 'For one person.'), [$T('Toutes les activités', 'All activities'), $T('Espace membres', 'Members’ area'), $T('Droit de vote', 'Voting rights'), '-'.$T('Membres de la famille', 'Family members')], $T('Adhérer', 'Join')],
                    [$T('Famille', 'Family'), '35', $T('€', '$'), $T('/ an', '/ year'), $T('Pour tout le foyer.', 'For the whole household.'), [$T('Toutes les activités', 'All activities'), $T('Espace membres', 'Members’ area'), $T('Droit de vote (adultes)', 'Voting rights (adults)'), $T('Enfants inclus', 'Children included')], $T('Adhérer', 'Join'), true, $T('Le plus choisi', 'Most popular')],
                    [$T('Soutien', 'Supporter'), '50', $T('€', '$'), $T('/ an', '/ year'), $T('Pour soutenir davantage.', 'To give more support.'), [$T('Tous les avantages Famille', 'All Family benefits'), $T('Finance une adhésion solidaire', 'Funds a solidarity membership'), $T('Reçu pour votre don', 'Receipt for your donation'), $T('Invitation au repas des bénévoles', 'Invitation to the volunteers’ dinner')], $T('Adhérer', 'Join')],
                ]]),
                C::form($theme, [
                    'anchor' => 'adhesion',
                    'eyebrow' => $T('Bulletin d’adhésion', 'Membership form'), 'title' => $T('Adhérer en ligne', 'Join online'),
                    'intro' => $T('Remplissez le bulletin : nous vous envoyons le lien de paiement de la cotisation et le mot de passe de l’espace membres.', 'Fill in the form: we will send you the payment link for your dues and the members’ area password.'),
                    'bullets' => [$T('Tarif solidaire sur simple demande', 'Solidarity rate on request'), $T('Cotisation valable un an', 'Membership valid for one year'), $T('Données jamais partagées', 'Data never shared')],
                    'name' => $T('Bulletin d’adhésion', 'Membership form'), 'subject' => $T('Nouvelle adhésion', 'New membership'),
                    'button' => $T('Envoyer mon adhésion', 'Send my membership'), 'success' => $T('Merci et bienvenue ! Vous recevrez un e-mail de confirmation sous 48 heures.', 'Thank you and welcome! You will receive a confirmation email within 48 hours.'),
                    'fields' => [
                        ['text', $T('Prénom', 'First name'), 'prenom', true, '50'],
                        ['text', $T('Nom', 'Last name'), 'nom', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'],
                        ['radio', $T('Cotisation', 'Membership type'), 'cotisation', true, '100', [$T('Individuelle — 20 €', 'Individual — $20'), $T('Famille — 35 €', 'Family — $35'), $T('Soutien — 50 €', 'Supporter — $50'), $T('Solidaire — 5 €', 'Solidarity — $5')]],
                        ['checkboxes', $T('Je souhaite aussi être bénévole pour', 'I would also like to volunteer for'), 'benevolat', false, '100', [$T('Aide aux devoirs', 'Homework help'), $T('Atelier réparation', 'Repair workshop'), $T('Jardin partagé', 'Shared garden'), $T('Organisation des fêtes', 'Party planning')]],
                        ['select', $T('Comment nous avez-vous connus ?', 'How did you hear about us?'), 'source', false, '100', [$T('Bouche-à-oreille', 'Word of mouth'), $T('Réseaux sociaux', 'Social media'), $T('Une activité', 'An activity'), $T('Autre', 'Other')]],
                        ['acceptance', $T('J’accepte les statuts et le règlement intérieur de l’association.', 'I accept the association’s bylaws and internal rules.'), 'accord', true, '100'],
                    ],
                ]),
                C::faq($theme, ['eyebrow' => $T('Questions', 'Questions'), 'title' => $T('Vous avez une question ?', 'Got a question?'), 'intro' => $T('Tapez un mot pour trouver la réponse.', 'Type a word to find the answer.'), 'placeholder' => $T('Rechercher : cotisation, bénévole, mot de passe…', 'Search: dues, volunteer, password…'), 'items' => $faq]),
            ]];

        $pages[] = ['key' => 'support', 'slug' => $u('soutenir', 'donate'), 'title' => $T('Soutenir', 'Donate'),
            'description' => $T('Faites un don à l’association : carte bancaire, virement ou paiement mobile. Ce que permet votre soutien.', 'Donate to the association: card, bank transfer or mobile payment. What your support makes possible.'),
            'sections' => [
                $ph(['eyebrow' => $T('Soutenir', 'Donate'), 'title' => $T('Votre don fait la différence', 'Your gift makes a difference'), 'intro' => $T('Chaque euro reste dans le quartier.', 'Every dollar stays in the neighborhood.')]),
                B::donate($theme, [
                    'eyebrow' => $T('Projet de l’année', 'This year’s project'),
                    'title' => $T('Un atelier réparation tout équipé', 'A fully equipped repair workshop'),
                    'text' => $T('Établi, outillage et pièces détachées : avec 4 000 €, l’atelier pourra ouvrir chaque samedi et accueillir deux fois plus de monde.', 'Workbench, tools and spare parts: with $4,000, the workshop can open every Saturday and welcome twice as many people.'),
                    'goal' => $T('2 600 € réunis sur 4 000 €', '$2,600 raised of $4,000'), 'percent' => 65,
                    'amounts' => [$T('10 €', '$10'), $T('25 €', '$25'), $T('50 €', '$50'), $T('100 €', '$100')],
                    'button' => $T('Je donne', 'I give'), 'url' => '#'.'donner',
                    'photo' => ['association-don', 'wrench', $T('Bénévole qui répare un vélo avec un jeune', 'Volunteer repairing a bike with a teenager')],
                    'anchor' => 'projet', 'bg' => 'white',
                ]),
                C::donation($theme, ['eyebrow' => $T('Comment donner', 'How to give'), 'title' => $T('Choisissez votre moyen de don', 'Choose how to give'), 'intro' => $T('Un reçu vous est envoyé pour chaque don.', 'A receipt is sent for every donation.'), 'copy' => $T('Copier', 'Copy'), 'items' => [
                    ['card', $T('Carte bancaire', 'Card'), $T('Paiement sécurisé en ligne', 'Secure online payment'), $T('[Nom de l’association]', '[Association name]'), $T('Don ponctuel ou mensuel.', 'One-off or monthly gift.'), 'https://', $T('Donner en ligne', 'Give online')],
                    ['bank', $T('Virement bancaire', 'Bank transfer'), '[IBAN / numéro de compte]', $T('[Nom de l’association]', '[Association name]'), $T('Indiquez « Don » et votre e-mail en référence.', 'Add “Donation” and your email as the reference.')],
                    ['mobile', $T('Paiement mobile', 'Mobile payment'), '[+00 0 00 00 00 00]', $T('[Nom de l’association]', '[Association name]'), $T('Depuis votre application de paiement.', 'From your payment app.')],
                ]]),
                B::features($theme, ['eyebrow' => $T('Concrètement', 'In practice'), 'title' => $T('Ce que permet votre don', 'What your gift does'), 'items' => [
                    ['book-open', $T('25 €', '$25'), $T('Un mois de fournitures pour l’aide aux devoirs.', 'A month of supplies for homework help.')],
                    ['wrench', $T('50 €', '$50'), $T('Une caisse à outils complète pour l’atelier.', 'A complete toolbox for the workshop.')],
                    ['heart-handshake', $T('100 €', '$100'), $T('Vingt adhésions solidaires pour des familles.', 'Twenty solidarity memberships for families.')],
                ]]),
            ]];

        $pages[] = ['key' => 'members', 'slug' => $u('espace-membres', 'members'), 'title' => $T('Espace membres', 'Members’ area'),
            'password' => $T('espace-membres', 'members-area'),
            'description' => $T('Espace réservé aux adhérents : comptes rendus, planning des bénévoles et documents de l’assemblée générale.', 'Members-only area: meeting minutes, volunteer schedules and general meeting documents.'),
            'sections' => [
                $ph(['eyebrow' => $T('Réservé aux adhérents', 'Members only'), 'title' => $T('Bienvenue dans l’espace membres', 'Welcome to the members’ area'), 'intro' => $T('Merci de ne pas partager le mot de passe en dehors de l’association.', 'Please don’t share the password outside the association.')]),
                C::members($theme, [
                    'title' => $T('Page protégée par mot de passe', 'Password-protected page'),
                    'text' => $T('Mot de passe fourni avec le modèle : « espace-membres ». Changez-le dans Pages, Espace membres, Accès, puis communiquez-le aux adhérents.', 'Password supplied with the template: “members-area”. Change it in Pages, Members’ area, Access, then share it with members.'),
                    'bg' => 'light',
                ]),
                C::documents($theme, ['eyebrow' => $T('Documents internes', 'Internal documents'), 'title' => $T('Comptes rendus et plannings', 'Minutes and schedules'), 'bg' => 'white', 'items' => [
                    [$T('association-ag-fr', 'association-agm-en'), $T('Convocation et ordre du jour de l’assemblée générale', 'General meeting notice and agenda'), $T('Samedi 4 avril, 15 h : rapport moral, comptes, élection du bureau.', 'Saturday, April 4, 3 pm: annual report, accounts, board election.'), $T('À lire avant l’AG', 'Read before the meeting'), [
                        ['h', $T('Ordre du jour', 'Agenda')], ['li', $T('Rapport moral et rapport d’activité', 'Annual and activity reports')], ['li', $T('Comptes de l’année et budget', 'Accounts and budget')], ['li', $T('Élection du conseil d’administration', 'Board election')], ['li', $T('Questions diverses', 'Any other business')],
                        $T('Procuration possible : un adhérent peut porter deux pouvoirs.', 'Proxy voting allowed: one member may hold two proxies.'), $note,
                    ]],
                    [$T('association-ca-fr', 'association-board-en'), $T('Compte rendu du dernier conseil', 'Minutes of the last board meeting'), $T('Décisions, budget des activités et prochaines dates.', 'Decisions, activity budget and next dates.'), $T('Dernière réunion', 'Last meeting'), [
                        ['h', $T('Décisions', 'Decisions')], ['li', $T('Achat d’un établi pour l’atelier réparation', 'Purchase of a workbench for the repair workshop')], ['li', $T('Fête de quartier fixée au premier samedi de juillet', 'Street party set for the first Saturday in July')],
                        ['h', $T('Prochaine réunion', 'Next meeting')], $T('Premier mardi du mois, 19 h.', 'First Tuesday of the month, 7 pm.'), $note,
                    ]],
                    [$T('association-benevoles-fr', 'association-volunteers-en'), $T('Planning des bénévoles', 'Volunteer schedule'), $T('Qui tient quelle activité, mois par mois.', 'Who runs which activity, month by month.'), $T('Mis à jour chaque mois', 'Updated monthly'), [
                        ['h', $T('Ce mois-ci', 'This month')], ['li', $T('Aide aux devoirs : [Prénom], [Prénom], [Prénom]', 'Homework help: [Name], [Name], [Name]')], ['li', $T('Atelier réparation : [Prénom], [Prénom]', 'Repair workshop: [Name], [Name]')], ['li', $T('Jardin : [Prénom]', 'Garden: [Name]')], $note,
                    ]],
                ]]),
                B::events($theme, ['eyebrow' => $T('Vie interne', 'Internal'), 'title' => $T('Réunions à venir', 'Upcoming meetings'), 'bg' => 'light', 'icon' => 'users', 'items' => [
                    [$T('Conseil d’administration', 'Board meeting'), $T('Mardi 3 mars · 19 h', 'Tuesday, March 3 · 7 pm'), $T('Ouvert aux adhérents qui le souhaitent', 'Open to interested members')],
                    [$T('Assemblée générale', 'General meeting'), $T('Samedi 4 avril · 15 h', 'Saturday, April 4 · 3 pm'), $T('Vote du budget et élection du bureau', 'Budget vote and board election')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’association : permanences, adresse, téléphone et formulaire. Réponse sous trois jours.', 'Contact the association: office hours, address, phone and form. Reply within three days.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Écrivez-nous ou passez nous voir', 'Write to us or drop by'), 'intro' => $T('Les bénévoles vous répondent sous trois jours.', 'Volunteers reply within three days.')]),
                B::contact($theme, [
                    'title' => $T('L’association', 'The association'), 'intro' => $T('Permanences le mardi de 17 h à 19 h et le samedi de 10 h à 12 h.', 'Office hours on Tuesday 5 – 7 pm and Saturday 10 am – noon.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Mardi 17 h – 19 h, samedi 10 h – 12 h', 'Tue 5 – 7 pm, Sat 10 am – noon')],
                    ],
                    'social' => ['facebook', 'instagram', 'whatsapp'],
                    'subject' => true,
                ]),
                B::cta($theme, $cta),
            ]];

        $blog = [
            'base' => $u('actualites', 'news'),
            'title' => $T('Actualités', 'News'),
            'layout' => ['share' => true],
            'categories' => ['vie' => $T('Vie de l’association', 'Association life'), 'activites' => $T('Activités', 'Activities'), 'benevolat' => $T('Bénévolat', 'Volunteering')],
            'posts' => [
                ['key' => 'fete', 'slug' => $u('retour-sur-la-fete-de-quartier', 'looking-back-at-the-street-party'), 'category' => 'activites', 'tags' => [$T('Fête', 'Party')],
                    'title' => $T('Retour sur la fête de quartier', 'Looking back at the street party'),
                    'excerpt' => $T('800 personnes, 40 bénévoles et une rue entière transformée en fête : merci à tous !', '800 people, 40 volunteers and a whole street turned into a party: thank you all!'),
                    'photo' => ['association-article-fete', 'party-popper', $T('Rue décorée de guirlandes pendant une fête de quartier', 'Street decorated with bunting during a neighborhood party')],
                    'body' => [
                        $T('Jeux pour enfants, scène ouverte, repas partagé : la fête de quartier a battu son record de participation.', 'Kids’ games, open stage, shared meal: the street party broke its attendance record.'),
                        $T('Un immense merci aux 40 bénévoles et aux commerçants qui ont prêté du matériel.', 'Huge thanks to the 40 volunteers and the local shops that lent equipment.'),
                        $T('Les photos sont dans l’espace membres. Rendez-vous l’an prochain !', 'Photos are in the members’ area. See you next year!'),
                    ]],
                ['key' => 'benevoles', 'slug' => $u('on-cherche-des-benevoles-pour-l-aide-aux-devoirs', 'volunteers-wanted-for-homework-help'), 'category' => 'benevolat', 'tags' => [$T('Appel', 'Call out')],
                    'title' => $T('On cherche des bénévoles pour l’aide aux devoirs', 'Volunteers wanted for homework help'),
                    'excerpt' => $T('Deux heures par semaine suffisent. Pas besoin d’être enseignant : de la patience et de la bonne humeur.', 'Two hours a week is enough. No need to be a teacher: just patience and good humor.'),
                    'photo' => ['association-article-devoirs', 'book-open', $T('Bénévole aidant un enfant à faire ses devoirs', 'Volunteer helping a child with homework')],
                    'body' => [
                        $T('Trente élèves sont inscrits cette année, et nous manquons de bras le jeudi.', 'Thirty pupils are signed up this year, and we are short of hands on Thursdays.'),
                        $T('Les bénévoles sont formés et jamais seuls : chaque séance réunit trois adultes pour une dizaine d’enfants.', 'Volunteers are trained and never alone: each session brings three adults together for about ten children.'),
                        $T('Intéressé ? Cochez « Aide aux devoirs » dans le bulletin d’adhésion ou écrivez-nous.', 'Interested? Tick “Homework help” on the membership form or write to us.'),
                    ]],
                ['key' => 'ag', 'slug' => $u('assemblee-generale-ce-qu-il-faut-savoir', 'general-meeting-what-you-need-to-know'), 'category' => 'vie', 'tags' => [$T('Assemblée générale', 'General meeting')],
                    'title' => $T('Assemblée générale : ce qu’il faut savoir', 'General meeting: what you need to know'),
                    'excerpt' => $T('Date, ordre du jour, procurations et candidatures au conseil d’administration.', 'Date, agenda, proxies and board nominations.'),
                    'photo' => ['association-article-ag', 'vote', $T('Adhérents qui votent à main levée dans une salle', 'Members voting by show of hands in a hall')],
                    'body' => [
                        $T('L’assemblée générale aura lieu le samedi 4 avril à 15 h. Tous les adhérents à jour de cotisation peuvent voter.', 'The general meeting will take place on Saturday, April 4 at 3 pm. All members whose dues are paid can vote.'),
                        $T('Les documents sont disponibles dans l’espace membres. Vous ne pouvez pas venir ? Donnez procuration à un autre adhérent.', 'Documents are available in the members’ area. Can’t make it? Give your proxy to another member.'),
                        $T('Envie de vous engager ? Les candidatures au conseil sont ouvertes jusqu’à la veille.', 'Want to get involved? Board nominations are open until the day before.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('L’association', 'About us'), 'url' => $about],
                    ['label' => $T('Activités', 'Activities'), 'url' => $activities],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                    ['label' => $T('Soutenir', 'Donate'), 'url' => $support],
                    ['label' => $T('Espace membres', 'Members'), 'url' => $members],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Adhérer', 'Join'),
                'cta_url' => $join,
                'announcement' => [$T('Assemblée générale', 'General meeting'), $T('Samedi 4 avril à 15 h, ouverte à tous les adhérents.', 'Saturday, April 4 at 3 pm, open to all members.'), $T('Ordre du jour', 'Agenda'), $news],
                'footer_text' => $T('Association locale ouverte à tous : activités, entraide et vie de quartier, grâce à ses adhérents et ses bénévoles.', 'A local association open to all: activities, mutual help and neighborhood life, thanks to its members and volunteers.'),
                'footer_links' => [
                    ['label' => $T('Adhérer', 'Join'), 'url' => $join],
                    ['label' => $T('Faire un don', 'Donate'), 'url' => $support],
                    ['label' => $T('Espace membres', 'Members’ area'), 'url' => $members],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
