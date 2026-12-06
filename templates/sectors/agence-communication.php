<?php

/*
 * Pack « Agence de communication corporate et relations presse » (secteur
 * Agences et studios créatifs) : 8 pages, en français et en anglais. Conseil,
 * relations presse, communication de crise, communication interne et
 * éditoriale pour les institutions, les entreprises, la santé, l'énergie et les
 * collectivités. Esprit éditorial et rassurant : accueil scindé bord à bord,
 * en-têtes de pages en bandeau. Les textes sont des exemples réalistes à
 * personnaliser. Les liens internes sont écrits avec les adresses de la langue
 * de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Agences et studios créatifs', 'en' => 'Agencies and creative studios'],
        'icon' => 'megaphone',
        'keywords' => ['agence de communication', 'communication corporate', 'relations presse', 'attaché de presse', 'communication de crise', 'communication institutionnelle', 'communication interne', 'affaires publiques', 'media training', 'corporate communications', 'public relations', 'media relations', 'crisis communication', 'PR agency', 'public affairs', 'stakeholder engagement'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $expertise = $u('/expertises', '/services');
        $references = $u('/references', '/clients');
        $press = $u('/relations-presse', '/media-relations');
        $crisis = $u('/communication-de-crise', '/crisis-communication');
        $agency = $u('/agence', '/about');
        $news = $u('/actualites', '/news');
        $contact = '/contact';
        $list = fn (string $intro, array $items) => '<p>'.e($intro).'</p><ul>'.implode('', array_map(fn ($i) => '<li>'.e($i).'</li>', $items)).'</ul>';

        // Références (mêmes photos sur l'accueil et la page Références).
        $ref1 = ['agence-communication-ref-1', 'heart-pulse', $T('Infirmière souriante parlant avec une patiente âgée dans le hall d’un centre de santé', 'Smiling nurse talking with an older patient in the lobby of a health center')];
        $ref2 = ['agence-communication-ref-2', 'sun', $T('Éoliennes et panneaux solaires au lever du soleil dans une campagne vallonnée', 'Wind turbines and solar panels at sunrise in rolling countryside')];
        $ref3 = ['agence-communication-ref-3', 'landmark', $T('Habitants réunis lors d’une réunion publique dans une salle municipale', 'Residents gathered at a public meeting in a town hall')];

        $cta = ['title' => $T('Un enjeu de communication à éclaircir ?', 'A communication challenge to work through?'), 'text' => $T('Un premier entretien confidentiel d’une heure, sans engagement, pour poser le diagnostic avec vous.', 'A confidential, no-obligation one-hour meeting to assess the situation with you.'),
            'buttons' => [[$T('Prendre rendez-vous', 'Book a meeting'), $contact, 'accent'], [$T('Nos références', 'Our clients'), $references, 'outline-light']]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Agence de communication corporate et relations presse : conseil, médias, crise et communication interne pour institutions, entreprises et collectivités.', 'Corporate communications and PR agency: strategy, media relations, crisis and internal communications for institutions, companies and public bodies.'),
            'sections' => [
                L::heroSplit($theme, [
                    'tone' => 'dark',
                    'eyebrow' => $T('Communication corporate et relations presse', 'Corporate communications and media relations'),
                    'title' => $T('Être compris, surtout quand c’est important.', 'Be understood, especially when it matters.'),
                    'text' => $T('Nous aidons les institutions et les entreprises à expliquer leurs décisions, à dialoguer avec les médias et à traverser les crises avec sang-froid.', 'We help institutions and companies explain their decisions, engage with the media and get through crises with a cool head.'),
                    'buttons' => [[$T('Nos expertises', 'Our services'), $expertise], [$T('Nous consulter', 'Talk to us'), $contact]],
                    'photo' => ['agence-communication-accueil', 'mic', $T('Porte-parole répondant aux questions des journalistes lors d’une conférence de presse', 'Spokesperson answering reporters’ questions at a press conference')],
                ]),
                L::marquee($theme, ['tone' => 'white', 'size' => 32, 'separator' => 'dot', 'items' => [
                    $T('Institutions publiques', 'Public institutions'), $T('Collectivités', 'Local governments'), $T('Santé', 'Healthcare'), $T('Énergie', 'Energy'), $T('Industrie', 'Industry'), $T('Banque et assurance', 'Banking and insurance'), $T('Enseignement supérieur', 'Higher education'), $T('Fondations', 'Foundations'),
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Expertises', 'What we do'), 'title' => $T('Cinq métiers au service de votre réputation', 'Five disciplines to protect your reputation'), 'intro' => $T('Une équipe d’anciens journalistes, de conseillers et de rédacteurs, mobilisée selon vos besoins.', 'A team of former journalists, advisors and writers, deployed as you need them.'),
                    'buttons' => [[$T('Toutes nos expertises', 'All our services'), $expertise]], 'items' => [
                        [$T('Conseil stratégique', 'Strategic counsel'), $T('Diagnostic d’image, plateforme de messages, cartographie des parties prenantes et plan de communication.', 'Reputation audit, messaging platform, stakeholder mapping and communication plan.')],
                        [$T('Relations presse', 'Media relations'), $T('Communiqués, dossiers de presse, conférences, rencontres avec les journalistes et suivi des retombées.', 'Press releases, press kits, news conferences, meetings with journalists and coverage tracking.')],
                        [$T('Communication de crise', 'Crisis communication'), $T('Préparation, cellule de crise, prises de parole et astreinte jour et nuit.', 'Preparedness, crisis unit, public statements and around-the-clock on-call support.')],
                        [$T('Communication interne', 'Internal communications'), $T('Accompagner les transformations, les fusions et les changements de direction auprès des équipes.', 'Supporting transformations, mergers and leadership changes with your teams.')],
                        [$T('Contenus institutionnels', 'Corporate content'), $T('Rapports annuels, discours, tribunes, lettres d’information et contenus pour les réseaux.', 'Annual reports, speeches, op-eds, newsletters and social media content.')],
                    ]]),
                L::promoGrid($theme, ['bg' => 'light', 'eyebrow' => $T('Références', 'Client work'), 'title' => $T('Ils nous ont confié des sujets sensibles', 'They trusted us with sensitive topics'), 'items' => [
                    [...$ref1, $T('Santé publique', 'Public health'), $T('Une campagne de vaccination qui rassure', 'A vaccination campaign that reassures'), $T('Messages co-construits avec les soignants et relais dans la presse de proximité.', 'Messages built with health workers and relayed by local media.'), $T('Voir la référence', 'See the case'), $references],
                    [...$ref2, $T('Énergie', 'Energy'), $T('Un parc éolien expliqué aux riverains', 'A wind farm explained to residents'), $T('Concertation, réunions publiques et suivi médiatique.', 'Public consultation, town meetings and media follow-up.'), null, null],
                    [...$ref3, $T('Collectivité', 'Local government'), $T('Deux communes, une seule voix', 'Two towns, one voice'), $T('Communication d’une fusion auprès des agents et des habitants.', 'Communicating a merger to staff and residents.'), null, null],
                ]]),
                B::stats($theme, ['bg' => 'primary', 'items' => [
                    [22, '', $T('ans de conseil', 'years of counsel')],
                    [300, '+', $T('crises accompagnées', 'crises handled')],
                    [1500, '', $T('journalistes dans notre réseau', 'journalists in our network')],
                    [24, $T(' h/24', '/7'), $T('astreinte de crise', 'crisis on-call')],
                ]]),
                L::overlap($theme, ['bg' => 'white',
                    'photo' => ['agence-communication-methode', 'users', $T('Consultants et dirigeants en réunion de travail autour d’une table de conseil', 'Consultants and executives in a working session around a boardroom table')],
                    'eyebrow' => $T('Notre méthode', 'Our approach'), 'title' => $T('Écouter avant de parler', 'Listen before speaking'),
                    'html' => $T('Toute bonne communication commence par une compréhension fine de ce que pensent vos publics : agents, clients, élus, riverains, journalistes. Nous les écoutons d’abord, puis nous construisons des messages simples, vérifiables et tenables dans la durée.', 'Good communication starts with a clear understanding of what your audiences think: staff, customers, officials, residents, journalists. We listen to them first, then build messages that are simple, verifiable and sustainable over time.'),
                    'bullets' => [$T('Diagnostic de perception en trois semaines', 'Perception audit in three weeks'), $T('Un associé référent sur chaque dossier', 'A partner in charge of every account'), $T('Confidentialité garantie par contrat', 'Confidentiality guaranteed by contract')],
                    'buttons' => [[$T('Découvrir l’agence', 'About the agency'), $agency]]]),
                B::posts($theme, ['bg' => 'light', 'eyebrow' => $T('Actualités', 'News'), 'title' => $T('Analyses et points de vue', 'Insights and perspectives'), 'source' => 'latest', 'count' => 3, 'more' => $T('Lire l’article', 'Read the article')]),
                B::cta($theme, ['tone' => 'dark'] + $cta),
            ]];

        $pages[] = ['key' => 'expertise', 'slug' => $u('expertises', 'services'), 'title' => $T('Expertises', 'Services'),
            'description' => $T('Conseil stratégique, relations presse, communication de crise, communication interne, affaires publiques et contenus institutionnels.', 'Strategic counsel, media relations, crisis communication, internal communications, public affairs and corporate content.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Expertises', 'Services'), 'title' => $T('Des métiers complémentaires, une seule équipe', 'Complementary skills, one team'), 'intro' => $T('Chaque mission réunit les compétences utiles, ni plus ni moins, sous la responsabilité d’un associé.', 'Each assignment brings together the skills it needs, no more and no less, led by a partner.')]),
                L::flipCards($theme, ['eyebrow' => $T('Nos métiers', 'Our disciplines'), 'title' => $T('Ce que nous prenons en charge', 'What we take on'), 'intro' => $T('Survolez une carte pour découvrir nos livrables.', 'Hover over a card to see what we deliver.'), 'items' => [
                    ['compass', $T('Conseil stratégique', 'Strategic counsel'), $T('Clarifier ce que vous voulez dire, et à qui.', 'Clarify what you want to say, and to whom.'), $T('Audit d’image, plateforme de messages, cartographie des parties prenantes, plan sur douze mois.', 'Reputation audit, messaging platform, stakeholder map, twelve-month plan.')],
                    ['newspaper', $T('Relations presse', 'Media relations'), $T('Être cité justement, au bon moment.', 'Get quoted accurately, at the right time.'), $T('Communiqués, dossiers, conférences, rencontres éditoriales et revue des retombées.', 'Releases, press kits, news conferences, editorial meetings and coverage reports.')],
                    ['shield', $T('Gestion de crise', 'Crisis management'), $T('Garder la main quand tout s’accélère.', 'Stay in control when everything speeds up.'), $T('Plan de crise, exercices, cellule activable en une heure, éléments de langage.', 'Crisis plan, drills, a unit ready within the hour, talking points.')],
                    ['users-round', $T('Communication interne', 'Internal communications'), $T('Embarquer les équipes dans le changement.', 'Bring teams along through change.'), $T('Plan d’accompagnement, supports managers, réunions plénières, lettre interne.', 'Change plan, manager toolkits, all-hands meetings, internal newsletter.')],
                    ['landmark', $T('Affaires publiques', 'Public affairs'), $T('Dialoguer avec les décideurs publics.', 'Engage with public decision-makers.'), $T('Veille réglementaire, notes de position, rencontres institutionnelles et concertations.', 'Regulatory monitoring, position papers, institutional meetings and consultations.')],
                    ['file-text', $T('Contenus institutionnels', 'Corporate content'), $T('Des textes qui engagent votre signature.', 'Writing that carries your signature.'), $T('Rapports annuels, discours, tribunes, rapports extra-financiers et lettres d’information.', 'Annual reports, speeches, op-eds, sustainability reports and newsletters.')],
                ]]),
                L::tabs($theme, ['bg' => 'light', 'eyebrow' => $T('Par secteur', 'By sector'), 'title' => $T('Des enjeux propres à chaque milieu', 'Challenges specific to each field'),
                    'photo' => ['agence-communication-secteurs', 'building-2', $T('Façade vitrée d’un immeuble de bureaux institutionnel en fin de journée', 'Glass facade of an institutional office building at dusk')],
                    'items' => [
                        [$T('Institutions', 'Institutions'), $list($T('Rendre lisibles des politiques publiques complexes.', 'Making complex public policies easy to grasp.'), [$T('Lancement de dispositifs et de réformes', 'Launching programs and reforms'), $T('Rapports d’activité accessibles', 'Accessible annual reports'), $T('Préparation des auditions', 'Hearing preparation')])],
                        [$T('Entreprises', 'Companies'), $list($T('Protéger la réputation, soutenir les projets.', 'Protecting reputation, supporting projects.'), [$T('Annonces financières et nominations', 'Financial announcements and appointments'), $T('Fusions et réorganisations', 'Mergers and reorganizations'), $T('Visibilité des dirigeants', 'Executive visibility')])],
                        [$T('Santé', 'Healthcare'), $list($T('Informer avec rigueur, sans alarmer.', 'Informing rigorously, without alarming.'), [$T('Campagnes de prévention', 'Prevention campaigns'), $T('Relations avec la presse médicale', 'Medical press relations'), $T('Incidents et rappels de produits', 'Incidents and product recalls')])],
                        [$T('Énergie', 'Energy'), $list($T('Expliquer les projets à ceux qui vivent à côté.', 'Explaining projects to the people who live next to them.'), [$T('Concertation et réunions publiques', 'Consultation and town meetings'), $T('Communication de chantier', 'Construction-site communication'), $T('Transition énergétique', 'Energy transition')])],
                        [$T('Collectivités', 'Local governments'), $list($T('Associer les habitants aux décisions.', 'Involving residents in decisions.'), [$T('Projets urbains', 'Urban projects'), $T('Fusions et nouveaux services', 'Mergers and new services'), $T('Gestion des événements climatiques', 'Handling weather emergencies')])],
                    ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Comment nous travaillons', 'How we work'), 'intro' => $T('Les questions que nous posent le plus souvent les directions de la communication.', 'The questions communications directors ask us most often.'), 'items' => [
                    [$T('Travaillez-vous au forfait ou en abonnement ?', 'Do you work on a project or retainer basis?'), $T('Les deux : forfait pour une mission définie (lancement, rapport annuel), abonnement mensuel pour les relations presse et le conseil continu.', 'Both: a fixed fee for a defined assignment (launch, annual report), a monthly retainer for media relations and ongoing counsel.')],
                    [$T('Comment garantissez-vous la confidentialité ?', 'How do you guarantee confidentiality?'), $T('Un accord de confidentialité est signé avant le premier échange, et chaque dossier sensible est cloisonné au sein de l’équipe.', 'A non-disclosure agreement is signed before the first meeting, and every sensitive account is ring-fenced within the team.')],
                    [$T('Pouvez-vous intervenir avec notre service communication ?', 'Can you work alongside our communications team?'), $T('C’est le cas le plus fréquent : nous renforçons vos équipes sans les remplacer, et leur transmettons nos outils.', 'That is the most common case: we strengthen your team without replacing it, and hand over our tools.')],
                    [$T('Intervenez-vous dans plusieurs langues ?', 'Do you work in several languages?'), $T('Oui, en français et en anglais, et avec des partenaires de confiance pour d’autres langues.', 'Yes, in English and French, and with trusted partners for other languages.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'references', 'slug' => $u('references', 'clients'), 'title' => $T('Références', 'Clients'),
            'description' => $T('Références de l’agence : santé publique, énergie, collectivités, industrie et institutions. Enjeux, actions menées et résultats obtenus.', 'Agency client work: public health, energy, local government, industry and institutions. Challenges, actions taken and results achieved.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Références', 'Clients'), 'title' => $T('Des sujets sensibles, traités avec méthode', 'Sensitive topics, handled with method'), 'intro' => $T('Avec l’accord de nos clients, voici quelques missions récentes. Beaucoup d’autres restent, par nature, confidentielles.', 'With our clients’ consent, here are a few recent assignments. Many others remain, by nature, confidential.')]),
                L::caseStudies($theme, ['eyebrow' => $T('Études de cas', 'Case studies'), 'title' => $T('Trois missions racontées', 'Three assignments in detail'), 'items' => [
                    [...$ref1, $T('Santé publique', 'Public health'), $T('Une campagne de vaccination qui rassure', 'A vaccination campaign that reassures'),
                        $T('Pour une autorité de santé, nous avons construit les messages avec des soignants de terrain, formé les porte-parole et noué des partenariats avec la presse de proximité et les radios locales.', 'For a health authority, we built the messages with frontline health workers, trained spokespeople and partnered with local newspapers and radio stations.'),
                        [['+18 pts', $T('de couverture vaccinale', 'vaccination coverage')], ['640', $T('articles et reportages', 'articles and reports')]]],
                    [...$ref2, $T('Énergie', 'Energy'), $T('Un parc éolien expliqué aux riverains', 'A wind farm explained to residents'),
                        $T('Avant l’enquête publique, nous avons organisé douze réunions d’information, créé un site de questions-réponses et accompagné le porteur de projet face aux médias régionaux.', 'Ahead of the public inquiry, we organized twelve information meetings, created a Q&A website and supported the developer with regional media.'),
                        [['12', $T('réunions publiques', 'town meetings')], ['71 %', $T('d’avis favorables', 'favorable opinions')]]],
                    [...$ref3, $T('Collectivité', 'Local government'), $T('Deux communes, une seule voix', 'Two towns, one voice'),
                        $T('La fusion de deux communes inquiétait agents et habitants. Plan de communication interne, lettre aux foyers, permanences et nouvelle identité : la transition s’est faite sans conflit social.', 'Merging two towns worried staff and residents alike. An internal plan, a letter to every household, drop-in sessions and a new identity: the transition happened without labor disputes.'),
                        [['900', $T('agents accompagnés', 'staff supported')], ['0', $T('jour de grève', 'days of strike')]]],
                ]]),
                L::workIndex($theme, ['bg' => 'light', 'eyebrow' => $T('Autres missions', 'Other assignments'), 'title' => $T('Une sélection depuis cinq ans', 'A selection from the past five years'), 'items' => [
                    [$T('Rappel de produit pour un laboratoire', 'Product recall for a laboratory'), $T('Crise, santé', 'Crisis, healthcare'), '2026'],
                    [$T('Rapport annuel d’un opérateur de réseau', 'Annual report for a grid operator'), $T('Contenus, énergie', 'Content, energy'), '2026'],
                    [$T('Nomination d’un nouveau dirigeant', 'Appointment of a new CEO'), $T('Presse, industrie', 'Media, industry'), '2025'],
                    [$T('Lancement d’un réseau de transport', 'Launch of a transit network'), $T('Concertation, collectivité', 'Consultation, local government'), '2025'],
                    [$T('Réorganisation d’une mutuelle', 'Restructuring of a mutual insurer'), $T('Interne, assurance', 'Internal, insurance'), '2024'],
                    [$T('Campagne de dons pour une fondation', 'Fundraising campaign for a foundation'), $T('Presse, fondation', 'Media, foundation'), '2024'],
                    [$T('Cyberattaque d’un hôpital', 'Cyberattack on a hospital'), $T('Crise, santé', 'Crisis, healthcare'), '2023'],
                    [$T('Rentrée d’une université', 'University back-to-school season'), $T('Presse, enseignement', 'Media, education'), '2023'],
                ]]),
                L::testimonialSlider($theme, ['bg' => 'white', 'eyebrow' => $T('Témoignages', 'Testimonials'), 'title' => $T('La parole à nos clients', 'In our clients’ words'), 'items' => [
                    [$T('Le soir de la crise, l’associée était dans nos bureaux en moins d’une heure. Ses éléments de langage ont tenu pendant trois semaines.', 'On the night of the crisis, the partner was in our offices within the hour. Her talking points held for three weeks.'), '[Prénom Nom]', $T('Directeur général, établissement de santé', 'CEO, healthcare provider')],
                    [$T('Ils connaissent les journalistes et savent ce qui les intéresse vraiment. Nos annonces sont enfin reprises correctement.', 'They know journalists and what genuinely interests them. Our announcements are finally reported accurately.'), '[Prénom Nom]', $T('Directrice de la communication, groupe industriel', 'Communications director, industrial group')],
                    [$T('Un accompagnement exigeant et humain pendant la fusion : nos agents se sont sentis informés à chaque étape.', 'Demanding yet human support during the merger: our staff felt informed at every step.'), '[Prénom Nom]', $T('Directeur général des services, collectivité', 'Chief administrative officer, local government')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'press', 'slug' => $u('relations-presse', 'media-relations'), 'title' => $T('Relations presse', 'Media relations'),
            'description' => $T('Relations presse : communiqués, dossiers de presse, conférences, media training et veille. Un réseau de journalistes et des retombées mesurées.', 'Media relations: press releases, press kits, news conferences, media training and monitoring. A network of journalists and measured coverage.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Relations presse', 'Media relations'), 'title' => $T('Des journalistes bien informés écrivent mieux', 'Well-informed journalists write better stories'), 'intro' => $T('Anciens journalistes pour la plupart, nous savons ce qu’une rédaction attend : une information exacte, utile et disponible au bon moment.', 'Most of us are former journalists: we know what a newsroom needs — accurate, useful information, available at the right time.')]),
                B::features($theme, ['eyebrow' => $T('Nos services', 'Our services'), 'title' => $T('Du communiqué à la conférence de presse', 'From press release to news conference'), 'items' => [
                    ['file-text', $T('Communiqués et dossiers', 'Releases and press kits'), $T('Rédaction, visuels, diffusion ciblée et relances personnalisées.', 'Writing, visuals, targeted distribution and personal follow-up.')],
                    ['mic', $T('Conférences de presse', 'News conferences'), $T('Organisation, invitations, accueil des journalistes et suivi des demandes.', 'Organization, invitations, hosting journalists and handling requests.')],
                    ['users', $T('Rencontres éditoriales', 'Editorial meetings'), $T('Déjeuners et entretiens avec les rédactions qui comptent pour vous.', 'Lunches and interviews with the newsrooms that matter to you.')],
                    ['presentation', 'Media training', $T('Préparer vos porte-parole aux interviews, à la radio comme à la télévision.', 'Preparing your spokespeople for interviews, on radio and television.')],
                    ['search', $T('Veille et revue de presse', 'Monitoring and press review'), $T('Suivi quotidien des médias et des réseaux, synthèse chaque matin.', 'Daily media and social monitoring, summarized every morning.')],
                    ['newspaper', $T('Salle de presse en ligne', 'Online newsroom'), $T('Communiqués, photos et contacts réunis sur votre site.', 'Releases, photos and contacts gathered on your website.')],
                ]]),
                M::chart($theme, ['bg' => 'light', 'reverse' => true,
                    'eyebrow' => $T('Retombées', 'Coverage'), 'title' => $T('Mesurer ce qui a été publié, et comment', 'Measuring what was published, and how'),
                    'html' => $T('Chaque mois, nous vous remettons une analyse des retombées : volume, tonalité, médias et reprise de vos messages clés. Exemple d’un client industriel sur un an.', 'Every month we deliver a coverage analysis: volume, tone, outlets and pickup of your key messages. Example from an industrial client over one year.'),
                    'bullets' => [$T('Tonalité positive, neutre ou négative', 'Positive, neutral or negative tone'), $T('Part des articles reprenant vos messages', 'Share of articles carrying your messages')],
                    'chart' => ['kind' => 'bar', 'series' => [$T('Articles', 'Articles')], 'rows' => [
                        [$T('1er trim.', 'Q1'), '42'], [$T('2e trim.', 'Q2'), '58'], [$T('3e trim.', 'Q3'), '51'], [$T('4e trim.', 'Q4'), '77'],
                    ]]]),
                M::table($theme, ['eyebrow' => $T('Prestations', 'Services and fees'), 'title' => $T('Formats et prix indicatifs', 'Formats and indicative fees'), 'rows' => [
                    [$T('Prestation', 'Service'), $T('Délai', 'Timeline'), $T('À partir de', 'From')],
                    [$T('Communiqué rédigé et diffusé', 'Press release written and distributed'), $T('3 jours', '3 days'), $T('850 €', '$900')],
                    [$T('Dossier de presse complet', 'Full press kit'), $T('2 semaines', '2 weeks'), $T('2 400 €', '$2,600')],
                    [$T('Conférence de presse', 'News conference'), $T('3 semaines', '3 weeks'), $T('3 800 €', '$4,100')],
                    [$T('Media training (demi-journée, 2 personnes)', 'Media training (half day, 2 people)'), $T('1 semaine', '1 week'), $T('1 900 €', '$2,050')],
                    [$T('Relations presse en continu', 'Ongoing media relations'), $T('Par mois', 'Monthly'), $T('2 900 €', '$3,100')],
                ], 'note' => $T('Montants hors taxes, frais de location de salle et de déplacement en sus. Règlement par carte bancaire, virement ou paiement mobile.', 'Amounts before taxes; venue and travel costs extra. Payment by card, bank transfer or mobile payment.')]),
                L::faqSearch($theme, ['bg' => 'light', 'eyebrow' => 'FAQ', 'title' => $T('Questions sur les relations presse', 'Media relations questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Garantissez-vous des articles ?', 'Do you guarantee coverage?'), $T('Non, et personne ne peut le faire honnêtement : les journalistes restent libres. Nous garantissons en revanche un travail sérieux et un suivi transparent.', 'No, and nobody honestly can: journalists remain independent. What we do guarantee is serious work and transparent reporting.')],
                    [$T('Achetez-vous des espaces dans les médias ?', 'Do you buy media space?'), $T('Non. Les relations presse portent sur l’information, pas sur la publicité ; nous pouvons vous orienter vers un partenaire média si besoin.', 'No. Media relations are about news, not advertising; we can refer you to a media buying partner if needed.')],
                    [$T('Combien de temps avant une première retombée ?', 'How long before first coverage?'), $T('Pour une actualité forte, quelques jours. Pour installer un porte-parole comme expert, comptez trois à six mois.', 'For strong news, a few days. To establish a spokesperson as an expert, allow three to six months.')],
                    [$T('Qui parle aux journalistes ?', 'Who talks to journalists?'), $T('Vos porte-parole, que nous préparons. Nous restons l’interlocuteur des rédactions pour l’organisation et les informations pratiques.', 'Your spokespeople, whom we prepare. We remain newsrooms’ point of contact for logistics and background information.')],
                    [$T('Travaillez-vous avec les médias spécialisés ?', 'Do you work with trade media?'), $T('Oui : presse professionnelle, médicale, économique et locale, selon vos publics.', 'Yes: trade, medical, business and local press, depending on your audiences.')],
                ]]),
            ]];

        $pages[] = ['key' => 'crisis', 'slug' => $u('communication-de-crise', 'crisis-communication'), 'title' => $T('Communication de crise', 'Crisis communication'),
            'description' => $T('Communication de crise : préparation, exercices, cellule de crise et astreinte jour et nuit. Les premières heures décident de votre réputation.', 'Crisis communication: preparedness, drills, crisis unit and around-the-clock on-call support. The first hours decide your reputation.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Communication de crise', 'Crisis communication'), 'title' => $T('Quand tout s’accélère, garder la main', 'When everything speeds up, stay in control'), 'intro' => $T('Accident, cyberattaque, rappel de produit, mise en cause publique : nous vous préparons avant et restons à vos côtés pendant.', 'Accident, cyberattack, product recall, public accusation: we prepare you beforehand and stand by you throughout.')]),
                L::statement($theme, ['bg' => 'dark', 'eyebrow' => $T('Notre conviction', 'Our conviction'),
                    'before' => $T('En crise, le silence est déjà', 'In a crisis, silence is already'), 'highlight' => $T('une prise de parole', 'a statement'), 'after' => '.',
                    'text' => $T('Il ne s’agit pas de tout dire tout de suite, mais de dire vite ce que l’on sait, ce que l’on fait et quand on reviendra vers le public.', 'It is not about saying everything at once, but about quickly saying what you know, what you are doing and when you will update the public.')]),
                M::timeline($theme, ['eyebrow' => $T('Les premières heures', 'The first hours'), 'title' => $T('Ce que nous faisons, et quand', 'What we do, and when'), 'items' => [
                    [$T('H+1', 'Hour 1'), $T('Cellule activée', 'Unit activated'), $T('Un associé vous rejoint, sur place ou à distance ; premier point de situation et faits établis.', 'A partner joins you, on site or remotely; first situation report and established facts.')],
                    [$T('H+3', 'Hour 3'), $T('Première déclaration', 'First statement'), $T('Message d’attente validé, publié sur vos canaux et transmis aux médias qui vous sollicitent.', 'Holding statement approved, published on your channels and sent to media who reach out.')],
                    [$T('H+12', 'Hour 12'), $T('Publics prioritaires', 'Priority audiences'), $T('Information des équipes, des autorités, des partenaires et des personnes concernées.', 'Informing staff, authorities, partners and those affected.')],
                    [$T('H+48', 'Hour 48'), $T('Prise de parole', 'Spokesperson'), $T('Porte-parole préparé, questions-réponses mises à jour, veille en continu.', 'Spokesperson prepared, Q&A updated, continuous monitoring.')],
                    [$T('J+30', 'Day 30'), $T('Retour d’expérience', 'Lessons learned'), $T('Bilan, mesure de l’image et mise à jour de votre plan de crise.', 'Review, reputation measurement and update of your crisis plan.')],
                ]]),
                B::pillars($theme, ['bg' => 'light', 'eyebrow' => $T('Nos principes', 'Our principles'), 'title' => $T('Quatre règles en situation de crise', 'Four rules in a crisis'), 'items' => [
                    ['clock', $T('Rapidité', 'Speed'), $T('Une première parole dans les trois heures.', 'A first statement within three hours.')],
                    ['eye', $T('Transparence', 'Transparency'), $T('Dire ce que l’on sait, et ce que l’on ignore encore.', 'Say what you know, and what you do not yet know.')],
                    ['heart', $T('Empathie', 'Empathy'), $T('Les personnes touchées passent avant l’institution.', 'People affected come before the institution.')],
                    ['shield-check', $T('Cohérence', 'Consistency'), $T('Un seul message, porté par une seule voix.', 'One message, carried by one voice.')],
                ]]),
                L::photoBand($theme, ['photo' => ['agence-communication-crise', 'shield', $T('Cellule de crise réunie de nuit autour d’une table, écrans d’information allumés', 'Crisis team meeting at night around a table, news screens switched on')],
                    'eyebrow' => $T('Astreinte', 'On call'), 'title' => $T('Une ligne d’urgence, jour et nuit', 'An emergency line, day and night'), 'text' => $T('Nos clients sous contrat de prévention disposent d’un numéro direct et d’un associé joignable à toute heure.', 'Clients on a preparedness contract get a direct number and a partner reachable at any hour.'),
                    'buttons' => [[$T('Préparer mon organisation', 'Prepare my organization'), $contact]]]),
            ]];

        $pages[] = ['key' => 'agency', 'slug' => $u('agence', 'about'), 'title' => $T('L’agence', 'About'),
            'description' => $T('L’agence : notre histoire, nos associés, anciens journalistes et conseillers, notre déontologie et notre réseau de correspondants.', 'About the agency: our story, our partners — former journalists and advisors — our code of ethics and our network of correspondents.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('L’agence', 'About'), 'title' => $T('Une maison de conseil indépendante', 'An independent advisory firm'), 'intro' => $T('Indépendants de tout groupe de médias ou de publicité, nous ne servons qu’un intérêt : celui de nos clients.', 'Independent of any media or advertising group, we serve one interest only: our clients’.')]),
                B::split($theme, [
                    'eyebrow' => $T('Notre histoire', 'Our story'),
                    'title' => $T('Fondée par deux journalistes passés de l’autre côté', 'Founded by two journalists who crossed over'),
                    'html' => '<p>'.e($T('Après vingt ans en rédaction, nos fondateurs ont constaté que les organisations les plus sérieuses étaient souvent les plus mal comprises. L’agence est née pour les aider à expliquer, avec la rigueur qu’ils exigeaient eux-mêmes de leurs sources.', 'After twenty years in newsrooms, our founders noticed that the most serious organizations were often the most misunderstood. The agency was born to help them explain themselves, with the rigor they once demanded of their own sources.')).'</p>',
                    'bullets' => [$T('Charte de déontologie signée par chaque consultant', 'Code of ethics signed by every consultant'), $T('Aucun conflit d’intérêts accepté', 'No conflicts of interest accepted'), $T('Membre d’une association professionnelle du conseil', 'Member of a professional consultancy association')],
                    'photo' => ['agence-communication-histoire', 'newspaper', $T('Journaux pliés et carnet de notes sur un bureau en bois près d’une fenêtre', 'Folded newspapers and a notebook on a wooden desk by a window')],
                ]),
                L::statsLine($theme, ['bg' => 'light', 'items' => [
                    [14, '', $T('pays couverts par nos partenaires', 'countries covered by our partners')],
                    [28, '', $T('consultants', 'consultants')],
                    [6, '', $T('associés', 'partners')],
                    [85, ' %', $T('de clients depuis plus de 3 ans', 'of clients for over 3 years')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Les associés', 'Partners'), 'title' => $T('Ceux qui répondent au téléphone à minuit', 'The people who pick up at midnight'), 'items' => [
                    ['[Prénom Nom]', $T('Associée fondatrice, ancienne rédactrice en chef', 'Founding partner, former editor-in-chief'), 'agence-communication-equipe-1'],
                    ['[Prénom Nom]', $T('Associé fondateur, crise et affaires publiques', 'Founding partner, crisis and public affairs'), 'agence-communication-equipe-2'],
                    ['[Prénom Nom]', $T('Associée, communication interne', 'Partner, internal communications'), 'agence-communication-equipe-3'],
                    ['[Prénom Nom]', $T('Associé, santé et énergie', 'Partner, healthcare and energy'), 'agence-communication-equipe-4'],
                ]]),
                L::hotspots($theme, ['bg' => 'light', 'eyebrow' => $T('Réseau', 'Network'), 'title' => $T('Des correspondants dans plusieurs régions du monde', 'Correspondents in several regions of the world'), 'intro' => $T('Des agences partenaires de confiance pour vos annonces et vos crises à l’international.', 'Trusted partner agencies for your international announcements and crises.'),
                    'photo' => ['agence-communication-carte', 'map', $T('Carte du monde épurée sur fond clair', 'Clean world map on a light background')],
                    'spots' => [
                        [47, 30, $T('Europe de l’Ouest', 'Western Europe'), $T('Siège et équipe de conseil.', 'Headquarters and advisory team.')],
                        [25, 37, $T('Amérique du Nord', 'North America'), $T('Agence partenaire pour la presse économique.', 'Partner agency for business press.')],
                        [50, 52, $T('Afrique de l’Ouest', 'West Africa'), $T('Correspondants pour les institutions et l’énergie.', 'Correspondents for institutions and energy.')],
                        [80, 55, $T('Asie du Sud-Est', 'Southeast Asia'), $T('Partenaire pour l’industrie et la santé.', 'Partner for industry and healthcare.')],
                    ]]),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites', 'news'), 'title' => $T('Actualités', 'News'),
            'description' => $T('Analyses de l’agence sur les relations presse, la communication de crise et la communication institutionnelle, et actualités de l’agence.', 'Agency insights on media relations, crisis communication and corporate communications, plus agency news.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Actualités', 'News'), 'title' => $T('Analyses et points de vue', 'Insights and perspectives'), 'intro' => $T('Ce que nous observons dans les rédactions, les crises et les organisations que nous conseillons.', 'What we see in newsrooms, crises and the organizations we advise.')]),
                M::terms($theme, ['taxonomy' => 'category', 'layout' => 'inline']),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read the article')]),
                L::statement($theme, ['bg' => 'light', 'eyebrow' => $T('Journalistes', 'Journalists'),
                    'before' => $T('Vous préparez un sujet sur la communication ?', 'Working on a story about communications?'), 'highlight' => $T('Nos associés répondent', 'Our partners will talk'), 'after' => $T(' à vos questions.', ' to you.'),
                    'buttons' => [[$T('Contacter l’agence', 'Contact the agency'), $contact], [$T('Nos relations presse', 'Our media relations'), $press]]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’agence pour un premier entretien confidentiel, une demande de presse ou une situation de crise. Réponse sous 24 heures ouvrées.', 'Contact the agency for a confidential first meeting, a press inquiry or a crisis situation. Reply within one business day.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => 'Contact', 'title' => $T('Parlons de votre situation', 'Let’s talk about your situation'), 'intro' => $T('Tout échange est confidentiel dès le premier message. Pour une crise en cours, appelez-nous directement.', 'Every exchange is confidential from the first message. For an ongoing crisis, call us directly.')]),
                B::contact($theme, [
                    'bg' => 'white',
                    'title' => $T('Écrire à l’agence', 'Write to the agency'), 'intro' => $T('Présentez-nous votre organisation et votre enjeu ; un associé vous rappelle.', 'Tell us about your organization and your challenge; a partner will call you back.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Lundi – vendredi, 8 h 30 – 19 h', 'Monday – Friday, 8:30 am – 7 pm')],
                    ],
                    'social' => ['facebook', 'x', 'youtube'],
                    'subject' => true,
                    'button' => $T('Envoyer en toute confidentialité', 'Send confidentially'),
                ]),
                B::schedule($theme, ['eyebrow' => $T('Selon votre demande', 'Depending on your request'), 'title' => $T('Qui contacter', 'Who to contact'), 'groups' => [
                    [$T('Nouveau projet', 'New project'), [['briefcase', $T('Formulaire ci-dessus ou e-mail', 'Form above or email')], ['clock', $T('Réponse sous 24 heures ouvrées', 'Reply within one business day')], ['lock', $T('Accord de confidentialité sur demande', 'NDA on request')]]],
                    [$T('Crise en cours', 'Ongoing crisis'), [['phone', '+00 0 00 00 00 00'], ['triangle-alert', $T('Astreinte 24 h/24 pour les clients sous contrat', '24/7 on-call for contract clients')], ['users', $T('Associé joignable en moins d’une heure', 'Partner reachable within the hour')]]],
                    [$T('Journalistes', 'Journalists'), [['newspaper', $T('Demandes d’interview et d’expertise', 'Interview and expert requests')], ['mail', 'contact@exemple.org'], ['clock', $T('Réponse dans la journée', 'Same-day reply')]]],
                ]]),
                B::faq($theme, ['title' => $T('Avant le premier rendez-vous', 'Before the first meeting'), 'items' => [
                    [$T('Le premier entretien est-il payant ?', 'Is the first meeting charged?'), $T('Non. Il dure environ une heure et nous permet de vous dire honnêtement si nous sommes les bons interlocuteurs.', 'No. It lasts about an hour and lets us tell you honestly whether we are the right fit.')],
                    [$T('Que faut-il préparer ?', 'What should I prepare?'), $T('Une présentation de votre organisation, l’enjeu du moment et, si possible, vos échéances. Nous nous occupons du reste.', 'An overview of your organization, the current challenge and, if possible, your deadlines. We take care of the rest.')],
                    [$T('Travaillez-vous avec les organisations publiques ?', 'Do you work with public bodies?'), $T('Oui, y compris dans le cadre de marchés publics : nous répondons aux consultations et appels d’offres.', 'Yes, including through public procurement: we respond to tenders and requests for proposals.')],
                ]]),
            ]];

        $blogData = [
            'base' => $u('actualites', 'news'),
            'title' => $T('Actualités', 'News'),
            'categories' => ['presse' => $T('Relations presse', 'Media relations'), 'crise' => $T('Crise', 'Crisis'), 'agence' => $T('Vie de l’agence', 'Agency news')],
            'posts' => [
                ['key' => 'communique', 'slug' => $u('communique-qui-sera-lu', 'press-release-that-gets-read'), 'category' => 'presse', 'tags' => [$T('Méthode', 'Method')],
                    'title' => $T('Écrire un communiqué qui sera vraiment lu', 'Writing a press release that actually gets read'),
                    'excerpt' => $T('Titre informatif, chiffre clé, citation utile : ce que regarde un journaliste en dix secondes.', 'Informative headline, key figure, useful quote: what a journalist checks in ten seconds.'),
                    'photo' => ['agence-communication-article-1', 'newspaper', $T('Journaliste lisant des documents à son bureau dans une salle de rédaction', 'Journalist reading documents at a desk in a newsroom')],
                    'heading' => $T('Les dix premières secondes', 'The first ten seconds'),
                    'body' => [
                        $T('Une rédaction reçoit des centaines de communiqués par jour. Le vôtre sera jugé sur son titre et ses deux premières lignes : ils doivent dire ce qui se passe, pour qui et pourquoi maintenant.', 'A newsroom receives hundreds of press releases a day. Yours will be judged on its headline and first two lines: they must say what is happening, for whom and why now.'),
                        $T('Préférez un chiffre vérifiable à un superlatif, et une citation qui apporte un point de vue plutôt qu’une formule de politesse.', 'Prefer a verifiable figure to a superlative, and a quote that adds a point of view rather than a pleasantry.'),
                        $T('Enfin, indiquez un contact réellement joignable : un journaliste qui n’obtient pas de réponse passe au sujet suivant.', 'Finally, list a contact who can actually be reached: a journalist who gets no answer moves on to the next story.'),
                    ]],
                ['key' => 'crise', 'slug' => $u('trois-premieres-heures', 'first-three-hours'), 'category' => 'crise', 'tags' => [$T('Préparation', 'Preparedness')],
                    'title' => $T('Crise : ce qui se joue dans les trois premières heures', 'Crisis: what happens in the first three hours'),
                    'excerpt' => $T('Faits établis, message d’attente, publics prioritaires : la check-list que nous déroulons à chaque alerte.', 'Established facts, holding statement, priority audiences: the checklist we run at every alert.'),
                    'photo' => ['agence-communication-article-2', 'triangle-alert', $T('Équipe concentrée devant plusieurs écrans dans une salle de réunion le soir', 'Focused team in front of several screens in a meeting room in the evening')],
                    'quote' => $T('« On ne vous reprochera pas de ne pas tout savoir, mais de ne rien dire. »', '“No one will blame you for not knowing everything, only for saying nothing.”'),
                    'body' => [
                        $T('Dans les premières heures, l’information circule plus vite que les vérifications. L’objectif n’est pas de tout expliquer, mais d’occuper le terrain avec des faits sûrs.', 'In the first hours, information travels faster than fact-checking. The goal is not to explain everything, but to hold the ground with reliable facts.'),
                        $T('Un message d’attente préparé à l’avance, adapté en quelques minutes, montre que l’organisation a pris la mesure de la situation.', 'A holding statement prepared in advance and adapted in minutes shows that the organization has grasped the situation.'),
                        $T('Pensez d’abord aux personnes concernées et à vos équipes : elles ne doivent jamais apprendre la nouvelle par les médias.', 'Think first of the people affected and of your staff: they should never learn the news from the media.'),
                    ]],
                ['key' => 'agence', 'slug' => $u('nouvelle-associee', 'new-partner'), 'category' => 'agence', 'tags' => [$T('Équipe', 'Team')],
                    'title' => $T('L’agence accueille une nouvelle associée santé', 'The agency welcomes a new healthcare partner'),
                    'excerpt' => $T('Ancienne directrice de la communication hospitalière, elle renforce notre pôle santé et énergie.', 'A former hospital communications director, she strengthens our healthcare and energy practice.'),
                    'photo' => ['agence-communication-article-3', 'users', $T('Professionnelle souriante en tenue de bureau dans un couloir lumineux', 'Smiling professional in business attire in a bright corridor')],
                    'heading' => $T('Un pôle renforcé', 'A stronger practice'),
                    'body' => [
                        $T('[Prénom Nom] rejoint l’agence comme associée après quinze ans à la tête de la communication d’un groupe hospitalier.', '[Prénom Nom] joins the agency as a partner after fifteen years leading communications for a hospital group.'),
                        $T('Elle a notamment piloté la communication de plusieurs crises sanitaires et le lancement de campagnes de prévention.', 'She has led communications through several public health crises and the launch of prevention campaigns.'),
                        $T('Son arrivée porte à six le nombre d’associés et renforce notre accompagnement des établissements de santé et des acteurs de l’énergie.', 'Her arrival brings the number of partners to six and strengthens our support for healthcare providers and energy companies.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Expertises', 'Services'), 'url' => $expertise],
                    ['label' => $T('Références', 'Clients'), 'url' => $references],
                    ['label' => $T('Relations presse', 'Media relations'), 'url' => $press],
                    ['label' => $T('Crise', 'Crisis'), 'url' => $crisis],
                    ['label' => $T('L’agence', 'About'), 'url' => $agency],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                ],
                'cta_label' => $T('Nous consulter', 'Talk to us'),
                'cta_url' => $contact,
                'footer_text' => $T('Agence de communication corporate et relations presse : conseil, médias, crise et communication interne pour les institutions, les entreprises et les collectivités.', 'Corporate communications and PR agency: counsel, media relations, crisis and internal communications for institutions, companies and public bodies.'),
                'footer_links' => [
                    ['label' => $T('Expertises', 'Services'), 'url' => $expertise],
                    ['label' => $T('Gestion de crise', 'Crisis management'), 'url' => $crisis],
                    ['label' => $T('Références', 'Clients'), 'url' => $references],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
