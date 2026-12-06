<?php

/*
 * Pack « Artistes et créateurs » — portfolio et CV personnel (designer, développeur, photographe,
 * indépendant) : 8 pages, en français et en anglais. Parallaxe à couches de projets, titre
 * rempli d'une image, galerie filtrable, parcours et CV à télécharger (PDF fabriqués à la
 * construction, à remplacer), formulaire de brief de projet.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\LayoutBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Artistes et créateurs', 'en' => 'Artists and creators'],
        'icon' => 'palette',
        'keywords' => ['portfolio', 'cv', 'curriculum', 'designer', 'graphiste', 'freelance', 'indépendant', 'développeur', 'directeur artistique', 'resume', 'designer', 'freelancer', 'developer', 'art director', 'personal website'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $projects = $u('/projets', '/work');
        $resume = $u('/parcours', '/resume');
        $services = $u('/services', '/services');
        $about = $u('/a-propos', '/about');
        $journal = $u('/journal', '/journal');
        $brief = $u('/demarrer-un-projet', '/start-a-project');
        $contact = '/contact';

        $layers = [
            ['portfolio-projet-identite', 'pen-tool', $T('Identité visuelle : logo et cartes de visite posés sur un bureau', 'Brand identity: logo and business cards on a desk'), 10, 34, 42, 62],
            ['portfolio-projet-web', 'monitor', $T('Maquette de site web affichée sur un ordinateur portable', 'Website mockup on a laptop screen'), 45, 70, 30, 46],
            ['portfolio-projet-edition', 'book-open', $T('Magazine ouvert sur une double page illustrée', 'Open magazine on an illustrated spread'), 80, 68, 74, 40],
        ];
        $cta = ['title' => $T('Un projet en tête ?', 'Got a project in mind?'), 'text' => $T('Racontez-moi votre idée : je vous réponds sous 48 heures avec une première piste et une estimation.', 'Tell me your idea: I reply within 48 hours with a first direction and an estimate.'),
            'buttons' => [[$T('Démarrer un projet', 'Start a project'), $brief, 'accent'], [$T('Voir le travail', 'See the work'), $projects, 'outline-light']]];

        $pages = [];

        // Variante d'accueil : index (phrase géante et liste numérotée), galerie (mosaïque sombre),
        // lumiere (accueil scindé, bento, zigzag). En-têtes des pages intérieures assortis.
        $layout = $o['layout'] ?? 'index';
        $ph = fn (array $d) => match ($layout) {
            'index' => L::pageTitle($theme, $d, 'rule'),
            'galerie' => L::pageTitle($theme, $d, 'giant'),
            default => B::pageHeader($theme, $d),
        };
        $work = [
            'identite' => ['portfolio-projet-identite', 'pen-tool', $T('Identité visuelle : logo et cartes de visite posés sur un bureau', 'Brand identity: logo and business cards on a desk')],
            'web' => ['portfolio-projet-web', 'monitor', $T('Maquette de site web affichée sur un ordinateur portable', 'Website mockup on a laptop screen')],
            'edition' => ['portfolio-projet-edition', 'book-open', $T('Magazine ouvert sur une double page illustrée', 'Open magazine on an illustrated spread')],
            'texture' => ['portfolio-texture', 'palette', $T('Papiers colorés et nuancier étalés sur une table', 'Colored papers and swatches spread on a table')],
        ];
        $testimonials = B::testimonials($theme, ['eyebrow' => $T('Ils m’ont fait confiance', 'Client words'), 'title' => $T('Ce qu’en disent les clients', 'What clients say'), 'bg' => 'white', 'items' => [
                    [$T('Une écoute rare et un résultat qui nous ressemble vraiment. Notre nouvelle identité a tout changé.', 'Rare listening skills and a result that truly feels like us. Our new identity changed everything.'), '[Prénom Nom]', $T('Directrice, coopérative de café', 'Director, coffee cooperative')],
                    [$T('Délais tenus, échanges simples, et un site que nos visiteurs adorent.', 'Deadlines met, easy communication, and a website our visitors love.'), '[Prénom Nom]', $T('Festival de cinéma', 'Film festival')],
                    [$T('Le rapport annuel le plus lu de notre histoire.', 'The most-read annual report in our history.'), '[Prénom Nom]', $T('Responsable communication, fondation', 'Communications lead, foundation')],
                ]]);
        $create = C::imageText($theme, [
            'word' => $T('Créer', 'Create'), 'photo' => $work['texture'],
            'eyebrow' => $T('Ma démarche', 'My approach'),
            'text' => $T('Écouter d’abord, simplifier ensuite, soigner chaque détail jusqu’au bout : c’est ce qui fait une image qui dure.', 'Listen first, simplify next, care for every detail to the end: that is what makes an image last.'),
            'buttons' => [[$T('Mon parcours', 'My journey'), $about, 'outline']],
            'bg' => 'white',
        ]);
        $home = match ($layout) {
            'galerie' => [
                L::mosaic($theme, [
                    'eyebrow' => $T('Images · identités · éditions', 'Images · identities · print'),
                    'title' => $T('Je raconte les projets en images', 'I tell projects through images'),
                    'text' => $T('Photographie, direction artistique et identités visuelles pour des marques, des festivals et des associations, partout dans le monde.', 'Photography, art direction and brand identities for brands, festivals and nonprofits, anywhere in the world.'),
                    'buttons' => [[$T('Voir la galerie', 'See the gallery'), $projects], [$T('Me contacter', 'Get in touch'), $contact]],
                    'photos' => [$work['identite'], $work['web'], $work['edition'], $work['texture']], 'bg' => 'dark',
                ]),
                C::gallery($theme, ['all' => $T('Tout', 'All'), 'layout' => 'masonry', 'cols' => 3, 'captions' => true, 'bg' => 'dark', 'photos' => [
                    $work['identite'] + [3 => $T('Identités', 'Identities')], $work['edition'] + [3 => $T('Édition', 'Print')],
                    ['portfolio-galerie-portrait', 'camera', $T('Portrait en noir et blanc d’une artiste dans son atelier', 'Black and white portrait of an artist in her studio'), $T('Portraits', 'Portraits')],
                    $work['web'] + [3 => 'Web'],
                    ['portfolio-galerie-festival', 'camera', $T('Scène de festival en plein air à la tombée de la nuit', 'Open-air festival stage at nightfall'), $T('Reportages', 'Reportage')],
                    ['portfolio-galerie-objet', 'camera', $T('Nature morte d’objets en céramique sur fond uni', 'Still life of ceramic objects on a plain background'), $T('Nature morte', 'Still life')],
                ]]),
                B::quote($theme, ['text' => $T('« Une image juste vaut mieux que dix images belles. »', '“One right image is worth more than ten beautiful ones.”'), 'source' => '[Prénom Nom]', 'bg' => 'white']),
                B::cta($theme, $cta + ['tone' => 'dark']),
            ],
            'lumiere' => [
                L::splitTall($theme, [
                    'eyebrow' => $T('Designer indépendant · disponible en [mois]', 'Independent designer · available from [month]'),
                    'title' => $T('Je donne une forme claire aux bonnes idées', 'I give good ideas a clear shape'),
                    'text' => $T('Identités visuelles, sites web et supports imprimés pour des marques, des associations et des projets culturels, partout dans le monde.', 'Brand identities, websites and print for brands, nonprofits and cultural projects, anywhere in the world.'),
                    'buttons' => [[$T('Démarrer un projet', 'Start a project'), $brief, 'accent'], [$T('Télécharger mon CV', 'Download my resume'), $resume, 'outline-light']],
                    'photo' => ['portfolio-accueil', 'pen-tool', $T('Designer qui dessine sur une tablette graphique dans un atelier lumineux', 'Designer sketching on a graphics tablet in a bright studio')],
                    'tone' => 'primary', 'reverse' => true, 'size' => 64,
                ]),
                L::bento($theme, ['eyebrow' => $T('Ce que je fais', 'What I do'), 'title' => $T('Trois métiers, une même exigence', 'Three crafts, one standard'), 'feature' => $work['identite'], 'items' => [
                    ['pen-tool', $T('Identité visuelle', 'Brand identity'), $T('Logo, couleurs, typographies et guide d’utilisation pour une image cohérente partout.', 'Logo, colors, typefaces and guidelines for a consistent image everywhere.')],
                    ['monitor', $T('Design web', 'Web design'), $T('Sites clairs, rapides et accessibles, conçus pour le mobile d’abord.', 'Clear, fast and accessible websites, designed mobile first.')],
                    ['book-open', $T('Édition', 'Editorial'), $T('Rapports annuels, magazines, livres : la mise en page qui donne envie de lire.', 'Annual reports, magazines, books: layouts that make people want to read.')],
                    ['message-circle', $T('Ateliers', 'Workshops'), $T('Une demi-journée pour clarifier votre message avec votre équipe.', 'A half-day to clarify your message with your team.')],
                    ['refresh-cw', $T('Suivi', 'Ongoing support'), $T('Déclinaisons et nouveaux supports, au fil de l’année.', 'New formats and materials, throughout the year.')],
                ]]),
                L::zigzag($theme, ['eyebrow' => $T('Études de cas', 'Case studies'), 'title' => $T('Trois projets, trois façons de raconter', 'Three projects, three ways to tell a story'), 'items' => [
                    [...$work['identite'], $T('Identité', 'Identity'), $T('Une coopérative de café', 'A coffee cooperative'), $T('Un logo inspiré des terrasses de culture, une palette tirée du grain torréfié, et un guide simple pour les 400 producteurs.', 'A logo inspired by farming terraces, a palette drawn from roasted beans, and a simple guide for the 400 growers.'), [$T('Ventes en ligne : + 40 %', 'Online sales: +40%')]],
                    [...$work['web'], 'Web', $T('Un festival de cinéma', 'A film festival'), $T('Un programme lisible sur téléphone, la billetterie en deux gestes et une archive de dix éditions.', 'A programme that reads well on phones, two-tap ticketing and a ten-year archive.'), [$T('Billets vendus en ligne : 70 %', 'Tickets sold online: 70%')]],
                    [...$work['edition'], $T('Édition', 'Print'), $T('Le magazine d’une fondation', 'A foundation’s magazine'), $T('Quatre-vingts pages, des portraits en grand format et une typographie qui laisse respirer le texte.', 'Eighty pages, large-format portraits and typography that lets the text breathe.'), [$T('Tiré à 5 000 exemplaires', 'Printed in 5,000 copies')]],
                ]]),
                $testimonials,
                B::cta($theme, $cta),
            ],
            default => [
                L::manifesto($theme, ['eyebrow' => '[Prénom Nom] — '.$T('designer indépendant', 'independent designer'), 'tag' => 'h1', 'bg' => 'white', 'size' => 72,
                    'text' => $T('Je dessine des identités, des sites et des livres pour des gens qui ont quelque chose à dire.', 'I design identities, websites and books for people who have something to say.'),
                    'source' => $T('Disponible à partir de [mois] · basé à [Ville], travaille partout', 'Available from [month] · based in [City], working worldwide')]),
                L::indexList($theme, ['eyebrow' => $T('Sélection', 'Selected work'), 'title' => $T('Projets', 'Projects'), 'items' => [
                    [$T('Coopérative de café', 'Coffee cooperative'), $T('Identité visuelle', 'Brand identity'), '2026', $projects],
                    [$T('Festival de cinéma', 'Film festival'), $T('Site web', 'Website'), '2026', $projects],
                    [$T('Magazine d’une fondation', 'Foundation magazine'), $T('Édition', 'Print'), '2025', $projects],
                    [$T('Application de jardinage', 'Gardening app'), $T('Interface mobile', 'Mobile interface'), '2025', $projects],
                    [$T('Musée de la mode', 'Fashion museum'), $T('Signalétique', 'Wayfinding'), '2024', $projects],
                    [$T('Maison d’édition jeunesse', 'Children’s publisher'), $T('Collection de livres', 'Book series'), '2024', $projects],
                ]]),
                C::parallax($theme, [
                    'layers' => $layers,
                    'eyebrow' => $T('En coulisses', 'Behind the work'), 'title' => $T('Chaque projet commence par une question', 'Every project starts with a question'),
                    'html' => '<p>'.e($T('Qu’est-ce que les gens doivent retenir ? Le reste, couleurs, typographie et mise en page, découle de la réponse.', 'What should people remember? Everything else, colors, typography and layout, follows from the answer.')).'</p>',
                    'buttons' => [[$T('Tous les projets', 'All work'), $projects]],
                    'bg' => 'light', 'reverse' => true,
                ]),
                $create,
                $testimonials,
                B::cta($theme, $cta + ['tone' => 'dark']),
            ],
        };
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Portfolio de designer indépendant : identités visuelles, sites web et édition. Projets, parcours, CV à télécharger et contact.', 'Independent designer portfolio: brand identities, websites and editorial design. Work, resume to download and contact.'),
            'sections' => $home];

        $pages[] = ['key' => 'projects', 'slug' => $u('projets', 'work'), 'title' => $T('Projets', 'Work'),
            'description' => $T('Sélection de projets : identités visuelles, sites web, édition et photographie. Filtrez par type de projet.', 'Selected work: brand identities, websites, editorial and photography. Filter by project type.'),
            'sections' => [
                $ph(['eyebrow' => $T('Projets', 'Work'), 'title' => $T('Une sélection de projets', 'Selected work'), 'intro' => $T('Cliquez sur une image pour l’agrandir, filtrez par type de projet.', 'Click an image to enlarge it, filter by project type.')]),
                C::gallery($theme, ['all' => $T('Tous', 'All'), 'captions' => true, 'photos' => [
                    ['portfolio-projet-identite', 'pen-tool', $T('Identité visuelle : logo et cartes de visite posés sur un bureau', 'Brand identity: logo and business cards on a desk'), $T('Identité', 'Identity')],
                    ['portfolio-projet-web', 'monitor', $T('Maquette de site web affichée sur un ordinateur portable', 'Website mockup on a laptop screen'), 'Web'],
                    ['portfolio-projet-edition', 'book-open', $T('Magazine ouvert sur une double page illustrée', 'Open magazine on an illustrated spread'), $T('Édition', 'Editorial')],
                    ['portfolio-projet-affiche', 'image', $T('Affiches colorées accrochées sur un mur', 'Colorful posters hanging on a wall'), $T('Identité', 'Identity')],
                    ['portfolio-projet-appli', 'smartphone', $T('Écrans d’application mobile sur un téléphone', 'Mobile app screens on a phone'), 'Web'],
                    ['portfolio-projet-livre', 'book', $T('Couverture de livre et marque-page sur une table', 'Book cover and bookmark on a table'), $T('Édition', 'Editorial')],
                    ['portfolio-projet-emballage', 'package', $T('Emballages de produits alignés sur une étagère', 'Product packaging lined up on a shelf'), $T('Identité', 'Identity')],
                    ['portfolio-projet-tableau', 'chart-column', $T('Tableau de bord de données sur un grand écran', 'Data dashboard on a large screen'), 'Web'],
                    ['portfolio-projet-rapport', 'file-text', $T('Rapport annuel imprimé, pages ouvertes', 'Printed annual report, open pages'), $T('Édition', 'Editorial')],
                ]]),
                B::cards($theme, ['eyebrow' => $T('Études de cas', 'Case studies'), 'title' => $T('Trois projets en détail', 'Three projects in depth'), 'bg' => 'light', 'items' => [
                    ['portfolio-cas-cafe', 'coffee', $T('Coopérative de café', 'Coffee cooperative'), $T('Une identité qui raconte les producteurs : +40 % de ventes en boutique la première année.', 'An identity that tells the growers’ story: +40% in-store sales in the first year.')],
                    ['portfolio-cas-festival', 'film', $T('Festival de cinéma', 'Film festival'), $T('Un site bilingue et une billetterie simplifiée : 2 fois plus de réservations en ligne.', 'A bilingual site and simpler ticketing: twice as many online bookings.')],
                    ['portfolio-cas-fondation', 'book-open', $T('Fondation', 'Foundation'), $T('Un rapport annuel imprimé et en ligne, lu jusqu’au bout par les donateurs.', 'An annual report in print and online, read to the end by donors.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'resume', 'slug' => $u('parcours', 'resume'), 'title' => $T('Parcours', 'Resume'),
            'description' => $T('Parcours, expériences, compétences et langues. CV à télécharger en PDF, en français et en anglais.', 'Background, experience, skills and languages. Resume to download as a PDF.'),
            'sections' => [
                $ph(['eyebrow' => $T('Parcours', 'Resume'), 'title' => $T('Dix ans de design, en quelques lignes', 'Ten years of design, in a few lines'), 'intro' => $T('Agences, studios intégrés et indépendance.', 'Agencies, in-house studios and freelance.')]),
                C::documents($theme, ['side' => true, 'bg' => 'white', 'eyebrow' => $T('Curriculum vitae', 'Resume'), 'title' => $T('Mon CV à télécharger', 'Download my resume'), 'intro' => $T('Une page, à jour, avec les références sur demande.', 'One page, up to date, references on request.'), 'buttons' => [[$T('Me contacter', 'Contact me'), $contact]], 'items' => [
                    [$T('portfolio-cv-fr', 'portfolio-resume-en'), $T('CV — [Prénom Nom]', 'Resume — [First Last]'), $T('Designer graphique et web, 10 ans d’expérience.', 'Graphic and web designer, 10 years of experience.'), 'PDF', [
                        ['h', $T('Expérience', 'Experience')], ['li', $T('Depuis 2020 — Designer indépendant', '2020–present — Independent designer')], ['li', $T('2017-2020 — Directeur artistique, [agence]', '2017–2020 — Art director, [agency]')], ['li', $T('2014-2017 — Designer graphique, [studio]', '2014–2017 — Graphic designer, [studio]')],
                        ['h', $T('Formation', 'Education')], ['li', $T('Diplôme en design graphique, [école], [ville]', 'Degree in graphic design, [school], [city]')],
                        ['h', $T('Compétences', 'Skills')], $T('Identité visuelle, design web, mise en page, typographie, direction artistique, accessibilité.', 'Brand identity, web design, layout, typography, art direction, accessibility.'),
                        ['h', $T('Langues', 'Languages')], $T('Français, anglais, espagnol', 'French, English, Spanish'),
                        $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.'),
                    ]],
                    [$T('portfolio-book-fr', 'portfolio-book-en'), $T('Book de projets', 'Project book'), $T('Dix projets choisis, en une quinzaine de pages.', 'Ten selected projects, in about fifteen pages.'), 'PDF', [
                        ['h', $T('Sommaire', 'Contents')], ['li', $T('Identités visuelles', 'Brand identities')], ['li', $T('Sites et applications', 'Websites and apps')], ['li', $T('Édition et rapports', 'Editorial and reports')],
                        $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.'),
                    ]],
                ]]),
                M::timeline($theme, ['eyebrow' => $T('Expérience', 'Experience'), 'title' => $T('Les étapes', 'Milestones'), 'bg' => 'light', 'items' => [
                    ['2014', $T('Designer graphique', 'Graphic designer'), $T('[Studio], [Ville] : affiches, édition, premières identités.', '[Studio], [City]: posters, editorial, first identities.')],
                    ['2017', $T('Directeur artistique', 'Art director'), $T('[Agence] : campagnes et sites pour des marques internationales.', '[Agency]: campaigns and websites for international brands.')],
                    ['2020', $T('Indépendant', 'Freelance'), $T('Studio personnel, clients dans une dizaine de pays.', 'Own studio, clients in about ten countries.')],
                    ['2024', $T('Enseignement', 'Teaching'), $T('Cours de typographie dans une école de design.', 'Typography classes at a design school.')],
                ]]),
                B::schedule($theme, ['eyebrow' => $T('Compétences', 'Skills'), 'title' => $T('Savoir-faire et outils', 'Skills and tools'), 'bg' => 'white', 'groups' => [
                    [$T('Design', 'Design'), [['pen-tool', $T('Identité visuelle et logotype', 'Brand identity and logotype')], ['layout-grid', $T('Mise en page et grilles', 'Layout and grids')], ['accessibility', $T('Accessibilité des contenus', 'Content accessibility')]]],
                    [$T('Outils et langues', 'Tools and languages'), [['monitor', $T('Outils de design et de prototypage', 'Design and prototyping tools')], ['code', $T('HTML et CSS', 'HTML and CSS')], ['languages', $T('Français, anglais, espagnol', 'French, English, Spanish')]]],
                ]]),
                B::stats($theme, ['items' => [
                    [10, $T(' ans', ' yrs'), $T('d’expérience', 'of experience')],
                    [120, '+', $T('projets livrés', 'projects delivered')],
                    [11, '', $T('pays clients', 'client countries')],
                    [3, '', $T('prix de design', 'design awards')],
                ]]),
            ]];

        $pages[] = ['key' => 'services', 'slug' => $u('services', 'services'), 'title' => 'Services',
            'description' => $T('Identité visuelle, design web et édition : méthode, étapes, tarifs indicatifs et questions fréquentes.', 'Brand identity, web design and editorial: method, steps, guide prices and FAQ.'),
            'sections' => [
                $ph(['eyebrow' => 'Services', 'title' => $T('Comment je peux vous aider', 'How I can help'), 'intro' => $T('Des projets sur mesure, menés de bout en bout.', 'Tailored projects, handled end to end.')]),
                B::steps($theme, ['title' => $T('Une méthode en quatre temps', 'A four-step method'), 'items' => [
                    [$T('Écouter', 'Listen'), $T('Un appel pour comprendre vos objectifs, vos publics et vos contraintes.', 'A call to understand your goals, audiences and constraints.')],
                    [$T('Explorer', 'Explore'), $T('Deux ou trois pistes créatives, présentées et argumentées.', 'Two or three creative directions, presented and explained.')],
                    [$T('Affiner', 'Refine'), $T('La piste choisie est déclinée et ajustée avec vous.', 'The chosen direction is developed and adjusted with you.')],
                    [$T('Livrer', 'Deliver'), $T('Fichiers sources, guide d’utilisation et accompagnement au lancement.', 'Source files, guidelines and launch support.')],
                ]]),
                B::pricing($theme, ['eyebrow' => $T('Tarifs indicatifs', 'Guide prices'), 'title' => $T('Trois formules pour démarrer', 'Three ways to start'), 'intro' => $T('Chaque projet fait l’objet d’un devis précis après notre premier échange.', 'Each project gets a precise quote after our first conversation.'), 'url' => $brief, 'items' => [
                    [$T('Identité', 'Identity'), '2400', $T('€', '$'), $T('à partir de', 'from'), $T('Logo, palette, typographies et guide.', 'Logo, palette, typefaces and guidelines.'), [$T('2 pistes créatives', '2 creative directions'), $T('Guide de marque', 'Brand guidelines'), $T('Fichiers pour l’impression et le web', 'Print and web files'), '-'.$T('Site web', 'Website')], $T('Demander un devis', 'Request a quote')],
                    [$T('Site vitrine', 'Website'), '3800', $T('€', '$'), $T('à partir de', 'from'), $T('Un site de 5 à 8 pages, prêt à publier.', 'A 5 to 8 page website, ready to publish.'), [$T('Design mobile d’abord', 'Mobile-first design'), $T('Mise en ligne incluse', 'Launch included'), $T('Formation à la mise à jour', 'Training to update it'), $T('Accessibilité vérifiée', 'Accessibility checked')], $T('Demander un devis', 'Request a quote'), true, $T('Le plus demandé', 'Most requested')],
                    [$T('Édition', 'Editorial'), '1600', $T('€', '$'), $T('à partir de', 'from'), $T('Rapport, brochure ou magazine.', 'Report, brochure or magazine.'), [$T('Maquette et mise en page', 'Template and layout'), $T('Suivi d’impression', 'Print supervision'), $T('Version en ligne', 'Online version'), '-'.$T('Illustrations sur mesure', 'Custom illustrations')], $T('Demander un devis', 'Request a quote')],
                ]]),
                B::faq($theme, ['title' => $T('Questions fréquentes', 'FAQ'), 'items' => [
                    [$T('Travaillez-vous à distance ?', 'Do you work remotely?'), $T('Oui, avec des clients dans une dizaine de pays : appels vidéo, partage d’écran et outils en ligne.', 'Yes, with clients in about ten countries: video calls, screen sharing and online tools.')],
                    [$T('Combien de temps dure un projet ?', 'How long does a project take?'), $T('De trois semaines pour une brochure à trois mois pour une identité complète et son site.', 'From three weeks for a brochure to three months for a full identity and website.')],
                    [$T('Comment se passe le paiement ?', 'How does payment work?'), $T('Un acompte de 30 % au lancement, le solde à la livraison, par virement ou carte bancaire.', 'A 30% deposit at kickoff, the balance on delivery, by bank transfer or card.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('a-propos', 'about'), 'title' => $T('À propos', 'About'),
            'description' => $T('Qui je suis, comment je travaille et ce qui m’inspire. L’atelier, les valeurs et la démarche.', 'Who I am, how I work and what inspires me. The studio, values and approach.'),
            'sections' => [
                $ph(['eyebrow' => $T('À propos', 'About'), 'title' => $T('Bonjour, je suis [Prénom]', 'Hi, I’m [First name]'), 'intro' => $T('Designer, un peu typographe, très curieux.', 'Designer, part typographer, very curious.')]),
                B::split($theme, [
                    'eyebrow' => $T('Mon histoire', 'My story'),
                    'title' => $T('Du dessin à la direction artistique', 'From drawing to art direction'),
                    'html' => '<p>'.e($T('J’ai toujours dessiné. Après des études de design graphique, j’ai travaillé en studio puis en agence, avant de créer mon atelier en 2020.', 'I have always drawn. After studying graphic design, I worked in a studio then an agency, before opening my own studio in 2020.')).'</p><p>'.e($T('Aujourd’hui, je collabore avec des équipes du monde entier, souvent sur des projets qui ont du sens : culture, éducation, économie sociale.', 'Today I work with teams around the world, often on meaningful projects: culture, education, social economy.')).'</p>',
                    'photo' => ['portfolio-portrait', 'user-round', $T('Portrait d’un designer souriant dans son atelier', 'Portrait of a smiling designer in their studio')],
                ]),
                C::parallax($theme, [
                    'layers' => [
                        ['portfolio-atelier-1', 'lamp', $T('Bureau d’atelier avec lampe, carnets et crayons', 'Studio desk with a lamp, notebooks and pencils'), 15, 36, 46, 60],
                        ['portfolio-atelier-2', 'palette', $T('Nuanciers de couleurs étalés en éventail', 'Color swatches fanned out'), 55, 72, 70, 42],
                    ],
                    'eyebrow' => $T('L’atelier', 'The studio'), 'title' => $T('Un lieu calme pour bien travailler', 'A quiet place to do good work'),
                    'html' => '<p>'.e($T('Un petit atelier plein de livres et de papiers : c’est là que naissent les idées, avant de passer à l’écran.', 'A small studio full of books and paper: that is where ideas are born, before they move to the screen.')).'</p>',
                    'bullets' => [$T('Rendez-vous sur place ou en visio', 'Meet in person or by video'), $T('Un seul projet principal à la fois', 'One main project at a time'), $T('Partenaires de confiance (photo, code, impression)', 'Trusted partners (photo, code, print)')],
                    'reverse' => true, 'bg' => 'light',
                ]),
                B::pillars($theme, ['eyebrow' => $T('Valeurs', 'Values'), 'title' => $T('Ce qui guide mon travail', 'What guides my work'), 'items' => [
                    ['eye', $T('Clarté', 'Clarity'), $T('Un message, une hiérarchie, rien de superflu.', 'One message, one hierarchy, nothing superfluous.')],
                    ['accessibility', $T('Accessibilité', 'Accessibility'), $T('Des contrastes, des tailles et des textes lisibles par tous.', 'Contrast, sizes and text that everyone can read.')],
                    ['handshake', $T('Confiance', 'Trust'), $T('Des délais tenus et des échanges francs.', 'Deadlines kept and honest conversations.')],
                ]]),
                B::quote($theme, ['text' => $T('« Le bon design ne se remarque pas : il rend les choses évidentes. »', '“Good design isn’t noticed: it makes things obvious.”'), 'source' => '[Prénom Nom]', 'bg' => 'light']),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => $u('journal', 'journal'), 'title' => 'Journal',
            'description' => $T('Notes de travail : coulisses des projets, méthode, typographie et inspirations.', 'Work notes: behind the scenes of projects, method, typography and inspiration.'),
            'sections' => [
                $ph(['eyebrow' => 'Journal', 'title' => $T('Notes de l’atelier', 'Studio notes'), 'intro' => $T('Coulisses des projets, méthode et inspirations.', 'Behind the scenes, method and inspiration.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'brief', 'slug' => $u('demarrer-un-projet', 'start-a-project'), 'title' => $T('Démarrer un projet', 'Start a project'),
            'description' => $T('Décrivez votre projet en quelques questions : type, budget, délai. Réponse sous 48 heures avec une première estimation.', 'Describe your project in a few questions: type, budget, timeline. Reply within 48 hours with a first estimate.'),
            'sections' => [
                $ph(['eyebrow' => $T('Nouveau projet', 'New project'), 'title' => $T('Parlez-moi de votre projet', 'Tell me about your project'), 'intro' => $T('Cinq minutes pour remplir le formulaire, 48 heures pour une réponse.', 'Five minutes to fill in the form, 48 hours for a reply.')]),
                C::form($theme, [
                    'eyebrow' => $T('Brief', 'Brief'), 'title' => $T('Quelques questions pour bien démarrer', 'A few questions to get started'),
                    'intro' => $T('Plus le brief est précis, plus la première estimation le sera aussi.', 'The more precise the brief, the more precise the first estimate.'),
                    'bullets' => [$T('Réponse sous 48 heures', 'Reply within 48 hours'), $T('Premier appel offert', 'Free first call'), $T('Devis détaillé sans engagement', 'Detailed quote, no commitment')],
                    'name' => $T('Brief de projet', 'Project brief'), 'subject' => $T('Nouveau brief de projet', 'New project brief'),
                    'button' => $T('Envoyer mon brief', 'Send my brief'), 'success' => $T('Merci ! Je reviens vers vous sous 48 heures.', 'Thank you! I’ll get back to you within 48 hours.'),
                    'fields' => [
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true, '50'],
                        ['text', $T('Organisation', 'Organization'), 'organisation', false, '50'],
                        ['url', $T('Site actuel', 'Current website'), 'site', false, '50', null, 'https://'],
                        ['checkboxes', $T('Type de projet', 'Project type'), 'type', true, '100', [$T('Identité visuelle', 'Brand identity'), $T('Site web', 'Website'), $T('Édition', 'Editorial'), $T('Autre', 'Other')]],
                        ['select', $T('Budget', 'Budget'), 'budget', true, '50', [$T('Moins de 2 000 €', 'Under $2,000'), $T('2 000 à 5 000 €', '$2,000 to $5,000'), $T('5 000 à 10 000 €', '$5,000 to $10,000'), $T('Plus de 10 000 €', 'Over $10,000')]],
                        ['radio', $T('Délai', 'Timeline'), 'delai', true, '50', [$T('Moins d’un mois', 'Under a month'), $T('1 à 3 mois', '1 to 3 months'), $T('Pas pressé', 'No rush')]],
                        ['textarea', $T('Votre projet en quelques lignes', 'Your project in a few lines'), 'projet', true, '100'],
                        ['acceptance', $T('J’accepte que mes informations soient utilisées pour répondre à ma demande.', 'I agree that my information may be used to answer my request.'), 'accord', true, '100'],
                    ],
                ]),
                B::steps($theme, ['title' => $T('Et ensuite ?', 'What happens next?'), 'items' => [
                    [$T('Lecture', 'Reading'), $T('Je lis votre brief et prépare des questions.', 'I read your brief and prepare questions.')],
                    [$T('Appel', 'Call'), $T('Trente minutes pour préciser le besoin.', 'Thirty minutes to clarify the need.')],
                    [$T('Devis', 'Quote'), $T('Une proposition détaillée sous une semaine.', 'A detailed proposal within a week.')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question, une collaboration, une intervention ? Écrivez-moi ou réservez un appel.', 'A question, a collaboration, a talk? Write to me or book a call.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Restons en contact', 'Let’s stay in touch'), 'intro' => $T('Projet, conférence, cours ou simple bonjour : je lis tout.', 'Project, talk, class or just hello: I read everything.')]),
                B::contact($theme, [
                    'title' => $T('Me joindre', 'Reach me'), 'intro' => $T('Disponible pour de nouveaux projets à partir de [mois].', 'Available for new projects from [month].'),
                    'items' => [
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['map-pin', $T('[Ville], [Pays] · missions partout dans le monde', '[City], [Country] · projects worldwide')],
                    ],
                    'social' => ['instagram', 'pinterest', 'github'],
                    'subject' => true,
                ]),
                B::cta($theme, ['title' => $T('Un projet plus précis ?', 'A more specific project?'), 'text' => $T('Le formulaire de brief me donne tout ce qu’il faut pour vous répondre vite.', 'The brief form gives me everything I need to reply quickly.'), 'buttons' => [[$T('Remplir le brief', 'Fill in the brief'), $brief, 'accent']]]),
            ]];

        $blog = [
            'base' => $u('journal', 'journal'),
            'title' => 'Journal',
            'layout' => ['share' => true],
            'categories' => ['projets' => $T('Projets', 'Projects'), 'methode' => $T('Méthode', 'Method'), 'inspirations' => 'Inspirations'],
            'posts' => [
                ['key' => 'cafe', 'slug' => $u('coulisses-identite-cooperative-de-cafe', 'behind-a-coffee-cooperative-identity'), 'category' => 'projets', 'tags' => [$T('Identité', 'Identity'), $T('Étude de cas', 'Case study')],
                    'title' => $T('Coulisses : l’identité d’une coopérative de café', 'Behind the scenes: a coffee cooperative’s identity'),
                    'excerpt' => $T('Des premières esquisses au guide de marque : comment raconter des producteurs sans clichés.', 'From first sketches to brand guidelines: telling the growers’ story without clichés.'),
                    'photo' => ['portfolio-article-cafe', 'coffee', $T('Sacs de café estampillés d’un nouveau logo', 'Coffee bags stamped with a new logo')],
                    'heading' => $T('Trois pistes, une évidence', 'Three directions, one obvious choice'),
                    'quote' => $T('« Le logo devait tenir sur un sac de jute comme sur un écran de téléphone. »', '“The logo had to work on a burlap sack as well as on a phone screen.”'),
                    'body' => [
                        $T('La coopérative voulait une image moderne qui garde ses racines. Nous avons commencé par une semaine d’échanges avec les producteurs.', 'The cooperative wanted a modern image that kept its roots. We started with a week of conversations with the growers.'),
                        $T('Trois pistes ont été présentées ; la plus simple, inspirée du tampon des sacs, l’a emporté à l’unanimité.', 'Three directions were presented; the simplest, inspired by the sack stamp, won unanimously.'),
                        $T('Un an plus tard, les ventes en boutique ont progressé de 40 %.', 'A year later, in-store sales were up 40%.'),
                    ]],
                ['key' => 'grille', 'slug' => $u('pourquoi-je-commence-toujours-par-une-grille', 'why-i-always-start-with-a-grid'), 'category' => 'methode', 'tags' => [$T('Mise en page', 'Layout')],
                    'title' => $T('Pourquoi je commence toujours par une grille', 'Why I always start with a grid'),
                    'excerpt' => $T('Une grille n’enferme pas la création : elle libère du temps pour ce qui compte.', 'A grid doesn’t cage creativity: it frees time for what matters.'),
                    'photo' => ['portfolio-article-grille', 'layout-grid', $T('Croquis de mise en page sur papier quadrillé', 'Layout sketches on grid paper')],
                    'body' => [
                        $T('Avant la couleur, avant la typographie : la grille. C’est elle qui donne le rythme d’une page ou d’un site.', 'Before color, before typography: the grid. It sets the rhythm of a page or a website.'),
                        $T('Je partage ici la grille de douze colonnes que j’utilise presque partout, et quand je m’en écarte.', 'Here I share the twelve-column grid I use almost everywhere, and when I break it.'),
                        $T('Téléchargez le book de projets pour la voir à l’œuvre.', 'Download the project book to see it in action.'),
                    ]],
                ['key' => 'carnet', 'slug' => $u('mes-carnets-de-croquis', 'my-sketchbooks'), 'category' => 'inspirations', 'tags' => [$T('Dessin', 'Drawing')],
                    'title' => $T('Mes carnets de croquis', 'My sketchbooks'),
                    'excerpt' => $T('Dix ans de carnets : ce qu’ils racontent de ma façon de travailler.', 'Ten years of sketchbooks: what they say about how I work.'),
                    'photo' => ['portfolio-article-carnet', 'pencil', $T('Pile de carnets de croquis usés et crayons', 'Stack of worn sketchbooks and pencils')],
                    'body' => [
                        $T('Chaque projet commence dans un carnet. Des formes, des mots, des flèches : rien de beau, tout d’utile.', 'Every project starts in a sketchbook. Shapes, words, arrows: nothing pretty, everything useful.'),
                        $T('En les relisant, je retrouve les idées abandonnées qui ont servi des années plus tard.', 'Rereading them, I find dropped ideas that proved useful years later.'),
                        $T('Quelques pages choisies, en images.', 'A few selected pages, in pictures.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Projets', 'Work'), 'url' => $projects],
                    ['label' => $T('Parcours', 'Resume'), 'url' => $resume],
                    ['label' => 'Services', 'url' => $services],
                    ['label' => $T('À propos', 'About'), 'url' => $about],
                    ['label' => 'Journal', 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Démarrer un projet', 'Start a project'),
                'cta_url' => $brief,
                'announcement' => [$T('Disponible', 'Available'), $T('Nouveaux projets à partir de [mois].', 'New projects from [month].'), $T('Démarrer un projet', 'Start a project'), $brief],
                'footer_text' => $T('Designer indépendant : identités visuelles, sites web et édition, pour des projets du monde entier.', 'Independent designer: brand identities, websites and editorial design, for projects worldwide.'),
                'footer_links' => [
                    ['label' => $T('Télécharger le CV', 'Download resume'), 'url' => $resume],
                    ['label' => 'Journal', 'url' => $journal],
                    ['label' => $T('Démarrer un projet', 'Start a project'), 'url' => $brief],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
