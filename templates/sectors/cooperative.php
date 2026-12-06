<?php

/*
 * Pack « ONG et associations » — coopérative ou syndicat de producteurs : 8 pages, en français
 * et en anglais. Documents à télécharger (statuts, accords, rapports en PDF), lettre
 * d'information, questions fréquentes avec recherche, bulletin d'adhésion et moyens de
 * versement (parts sociales, caisse de solidarité).
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\LayoutBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'ONG et associations', 'en' => 'NGOs and nonprofits'],
        'icon' => 'handshake',
        'keywords' => ['coopérative', 'syndicat', 'producteurs', 'adhérents', 'mutuelle', 'parts sociales', 'solidarité', 'agriculteurs', 'artisans', 'cooperative', 'union', 'producers', 'members', 'mutual', 'farmers'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $about = $u('/qui-sommes-nous', '/who-we-are');
        $services = $u('/services', '/services');
        $join = $u('/adherer', '/join');
        $docs = $u('/documents', '/documents');
        $news = $u('/actualites', '/news');
        $faqUrl = $u('/questions', '/faq');
        $contact = '/contact';
        $note = $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.');

        $newsletter = ['eyebrow' => $T('Lettre aux membres', 'Members’ letter'), 'title' => $T('Prix, marchés et assemblées : restez informé', 'Prices, markets and meetings: stay informed'),
            'text' => $T('Une lettre par mois : cours des produits, dates de collecte, formations et décisions du conseil.', 'One letter a month: produce prices, collection dates, training and board decisions.'),
            'button' => $T('Je m’inscris', 'Subscribe'), 'consent' => $T('Désinscription en un clic, à tout moment.', 'Unsubscribe in one click, anytime.')];
        $faq = [
            [$T('Qui peut devenir membre ?', 'Who can become a member?'), $T('Tout producteur ou artisan de la région qui s’engage à respecter la charte de qualité et souscrit au moins une part sociale.', 'Any producer or craftsperson in the region who commits to the quality charter and buys at least one membership share.')],
            [$T('Combien coûte une part sociale ?', 'How much is a membership share?'), $T('Une part vaut 50 €. Elle vous est remboursée si vous quittez la coopérative.', 'One share is worth $50. It is refunded if you leave the cooperative.')],
            [$T('Quelle est la cotisation annuelle ?', 'What are the annual dues?'), $T('2 % du chiffre d’affaires réalisé par la coopérative, prélevés sur les ventes. Aucune cotisation si vous ne vendez rien.', '2% of the sales made through the cooperative, deducted from sales. No dues if you sell nothing.')],
            [$T('Comment sont fixés les prix ?', 'How are prices set?'), $T('Chaque saison, par le conseil élu, à partir des coûts de production et des cours du marché, puis votés en assemblée.', 'Each season, by the elected board, from production costs and market prices, then voted at the general meeting.')],
            [$T('Qu’est-ce que la caisse de solidarité ?', 'What is the solidarity fund?'), $T('Un fonds alimenté par les membres et les dons, qui avance de l’argent en cas de mauvaise récolte, de maladie ou de coup dur.', 'A fund fed by members and donations, which advances money after a bad harvest, illness or hardship.')],
            [$T('Quand a lieu l’assemblée générale ?', 'When is the general meeting?'), $T('Une fois par an, au printemps. Chaque membre a une voix, quel que soit le nombre de ses parts.', 'Once a year, in spring. Each member has one vote, however many shares they hold.')],
            [$T('Puis-je vendre en dehors de la coopérative ?', 'Can I sell outside the cooperative?'), $T('Oui. Vous restez libre ; seuls les produits vendus sous notre marque suivent la charte.', 'Yes. You stay free; only products sold under our label follow the charter.')],
            [$T('Comment quitter la coopérative ?', 'How do I leave the cooperative?'), $T('Par simple courrier avant la fin de l’année : vos parts sont remboursées après l’assemblée générale.', 'By letter before year-end: your shares are refunded after the general meeting.')],
            [$T('Proposez-vous des formations ?', 'Do you offer training?'), $T('Oui, une dizaine par an : techniques de production, gestion, vente en ligne. Gratuites pour les membres.', 'Yes, about ten a year: production techniques, management, online sales. Free for members.')],
        ];
        $cta = ['title' => $T('Plus forts ensemble', 'Stronger together'), 'text' => $T('Vendre mieux, acheter moins cher, se former et s’entraider : rejoignez les 850 membres de la coopérative.', 'Sell better, buy for less, learn and support each other: join the cooperative’s 850 members.'),
            'buttons' => [[$T('Adhérer', 'Join'), $join, 'accent'], [$T('Questions fréquentes', 'FAQ'), $faqUrl, 'outline-light']]];

        $pages = [];

        // Variante d'accueil : terroir (mosaïque de photos, ton chaleureux) ou syndicat (slogan géant
        // sur bloc de couleur, manifeste, actualités en premier). En-têtes des pages assortis.
        $layout = $o['layout'] ?? 'terroir';
        $ph = fn (array $d) => $layout === 'syndicat' ? L::pageTitle($theme, $d, 'giant') : L::pageTitle($theme, $d, 'tint');
        $features = B::features($theme, ['eyebrow' => $T('Ce que nous faisons', 'What we do'), 'title' => $T('Ensemble, on pèse davantage', 'Together, we carry more weight'), 'cols' => 4, 'items' => [
                    ['truck', $T('Vente groupée', 'Joint sales'), $T('Collecte, stockage et vente aux grossistes à un prix négocié.', 'Collection, storage and sales to wholesalers at a negotiated price.'), $services, $T('En savoir plus', 'Learn more')],
                    ['store', $T('Achats en commun', 'Group buying'), $T('Semences, engrais et matériel moins chers grâce au volume.', 'Cheaper seeds, fertilizer and equipment thanks to volume.'), $services, $T('En savoir plus', 'Learn more')],
                    ['graduation-cap', $T('Formations', 'Training'), $T('Techniques, gestion et vente : gratuites pour les membres.', 'Techniques, management and sales: free for members.'), $services, $T('En savoir plus', 'Learn more')],
                    ['piggy-bank', $T('Caisse de solidarité', 'Solidarity fund'), $T('Une avance en cas de mauvaise récolte ou de coup dur.', 'An advance after a bad harvest or hardship.'), $join, $T('Contribuer', 'Contribute')],
                ]]);
        $stats = B::stats($theme, ['items' => [
                    [850, '', $T('membres', 'members')],
                    [12, '', $T('villages et quartiers', 'villages and districts')],
                    [30, $T(' %', '%'), $T('de revenu en plus', 'more income')],
                    [25, $T(' ans', ' yrs'), $T('d’existence', 'in existence')],
                ]]);
        $governance = B::split($theme, [
                    'eyebrow' => $T('Gouvernance', 'Governance'),
                    'title' => $T('Une entreprise qui appartient à ses membres', 'A business owned by its members'),
                    'html' => '<p>'.e($T('Chaque membre détient au moins une part sociale et vote en assemblée générale. Les bénéfices sont réinvestis ou redistribués selon les quantités livrées.', 'Each member holds at least one share and votes at the general meeting. Profits are reinvested or shared out according to the quantities delivered.')).'</p>',
                    'bullets' => [$T('Comptes publiés chaque année', 'Accounts published every year'), $T('Conseil élu pour trois ans', 'Board elected for three years'), $T('Statuts consultables en ligne', 'Bylaws available online')],
                    'buttons' => [[$T('Lire nos documents', 'Read our documents'), $docs]],
                    'photo' => ['cooperative-assemblee', 'vote', $T('Membres qui votent lors d’une assemblée générale', 'Members voting at a general meeting')],
                    'bg' => 'light',
                ]);
        $testimonials = B::testimonials($theme, ['eyebrow' => $T('Témoignages', 'Testimonials'), 'title' => $T('La parole aux membres', 'Members speak'), 'bg' => 'white', 'items' => [
                    [$T('Seule, je vendais au prix qu’on m’imposait. Avec la coopérative, je connais mon prix avant de semer.', 'On my own, I sold at whatever price I was offered. With the cooperative, I know my price before I sow.'), '[Prénom Nom]', $T('Productrice, membre depuis 2012', 'Producer, member since 2012')],
                    [$T('La caisse de solidarité m’a avancé de quoi replanter après l’inondation.', 'The solidarity fund advanced me enough to replant after the flood.'), '[Prénom Nom]', $T('Producteur', 'Producer')],
                    [$T('Les formations à la gestion ont changé ma façon de travailler.', 'The management training changed the way I work.'), '[Prénom Nom]', $T('Artisane', 'Craftswoman')],
                ]]);
        $home = match ($layout) {
            'syndicat' => [
                L::typeHero($theme, [
                    'eyebrow' => $T('Coopérative et syndicat de producteurs depuis 1998', 'Producers’ cooperative and union since 1998'),
                    'lines' => [$T('Unis,', 'United,'), $T('plus forts.', 'stronger.')],
                    'text' => $T('850 membres qui négocient ensemble leurs prix, se forment et se protègent mutuellement. Une personne, une voix.', '850 members who negotiate prices together, train and protect one another. One person, one vote.'),
                    'buttons' => [[$T('Adhérer', 'Join'), $join, 'accent'], [$T('Nos revendications', 'What we stand for'), $about, 'outline-light']],
                    'tone' => 'primary', 'size' => 140, 'transform' => 'uppercase',
                    'strip' => [
                        ['cooperative-assemblee', 'vote', $T('Membres qui votent lors d’une assemblée générale', 'Members voting at a general meeting')],
                        ['cooperative-accueil', 'wheat', $T('Producteurs qui trient une récolte dans un entrepôt', 'Producers sorting a harvest in a warehouse')],
                        ['cooperative-formation', 'graduation-cap', $T('Formation de producteurs en plein air', 'Outdoor training session for producers')],
                    ],
                ]),
                L::heading($theme, ['eyebrow' => $T('Actualités', 'News'), 'title' => $T('Ce qui se passe cette semaine', 'What’s happening this week'), 'link' => [$T('Toutes les actualités', 'All news'), $news], 'top' => 72]),
                B::posts($theme, ['count' => 3, 'more' => $T('Lire', 'Read')]),
                L::manifesto($theme, ['eyebrow' => $T('Notre combat', 'What we fight for'), 'text' => $T('Un prix juste pour chaque récolte, un paiement sous quinze jours, et personne seul face aux coups durs.', 'A fair price for every harvest, payment within fifteen days, and no one alone in hard times.'), 'source' => $T('Charte adoptée en assemblée générale', 'Charter adopted at the general meeting'), 'bg' => 'dark', 'transform' => 'uppercase', 'size' => 44]),
                $stats,
                C::documents($theme, ['eyebrow' => $T('Transparence', 'Transparency'), 'title' => $T('Nos textes', 'Our documents'), 'layout' => 'grid', 'cols' => 2, 'items' => [
                    [$T('cooperative-statuts-fr', 'cooperative-bylaws-en'), $T('Statuts de la coopérative', 'Cooperative bylaws'), $T('Objet, capital, parts sociales, gouvernance.', 'Purpose, capital, shares, governance.'), $T('Modifiés en assemblée', 'Amended at the general meeting'), [
                        ['h', $T('Objet', 'Purpose')], $T('La coopérative a pour objet la collecte, la transformation et la vente des productions de ses membres, ainsi que tout service utile à leur activité.', 'The cooperative’s purpose is to collect, process and sell its members’ produce, and to provide any service useful to their work.'),
                        ['h', $T('Gouvernance', 'Governance')], $T('Une personne, une voix. Le conseil est élu pour trois ans.', 'One person, one vote. The board is elected for three years.'), $note,
                    ]],
                    [$T('cooperative-accord-fr', 'cooperative-agreement-en'), $T('Accord-cadre avec les acheteurs', 'Framework agreement with buyers'), $T('Prix plancher, délais de paiement et volumes garantis.', 'Floor price, payment terms and guaranteed volumes.'), $T('Signé pour trois ans', 'Signed for three years'), [
                        ['h', $T('Principales clauses', 'Main clauses')], ['li', $T('Prix plancher révisé chaque saison', 'Floor price reviewed each season')], ['li', $T('Paiement sous quinze jours', 'Payment within fifteen days')], ['li', $T('Volume minimum garanti', 'Guaranteed minimum volume')], $note,
                    ]],
                ]]),
                C::newsletter($theme, $newsletter + ['tone' => 'dark']),
            ],
            default => [
                L::mosaic($theme, [
                    'eyebrow' => $T('Coopérative depuis 1998', 'Cooperative since 1998'),
                    'title' => $T('Des producteurs unis pour vivre de leur travail', 'Producers united to make a living from their work'),
                    'text' => $T('850 membres qui vendent ensemble, achètent ensemble et décident ensemble. Une personne, une voix.', '850 members who sell together, buy together and decide together. One person, one vote.'),
                    'buttons' => [[$T('Adhérer', 'Join'), $join], [$T('Nos services', 'Our services'), $services]],
                    'photos' => [
                        ['cooperative-accueil', 'wheat', $T('Producteurs qui trient une récolte dans un entrepôt', 'Producers sorting a harvest in a warehouse')],
                        ['cooperative-collecte', 'truck', $T('Caisses de légumes chargées dans un camion de collecte', 'Crates of vegetables loaded into a collection truck')],
                        ['cooperative-portrait', 'users', $T('Portrait d’une productrice souriante dans son champ', 'Portrait of a smiling farmer in her field')],
                        ['cooperative-recolte', 'sprout', $T('Mains qui tiennent une poignée de grains fraîchement récoltés', 'Hands holding freshly harvested grain')],
                    ],
                    'bg' => 'light',
                ]),
                $stats,
                $features,
                $governance,
                $testimonials,
                C::newsletter($theme, $newsletter),
                B::cta($theme, $cta),
            ],
        };
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Coopérative de producteurs : vente groupée, achats en commun, formations et caisse de solidarité. Adhésion, documents et actualités.', 'Producers’ cooperative: joint sales, group buying, training and a solidarity fund. Membership, documents and news.'),
            'sections' => $home];

        $pages[] = ['key' => 'about', 'slug' => $u('qui-sommes-nous', 'who-we-are'), 'title' => $T('Qui sommes-nous', 'Who we are'),
            'description' => $T('Histoire, principes coopératifs, conseil d’administration et chiffres clés de la coopérative.', 'History, cooperative principles, board and key figures of the cooperative.'),
            'sections' => [
                $ph(['eyebrow' => $T('Qui sommes-nous', 'Who we are'), 'title' => $T('Vingt-cinq ans d’entraide', 'Twenty-five years of mutual support'), 'intro' => $T('Fondée par 30 producteurs, aujourd’hui 850 membres.', 'Founded by 30 producers, now 850 members.')]),
                B::split($theme, [
                    'eyebrow' => $T('Notre histoire', 'Our story'),
                    'title' => $T('Tout a commencé par un camion partagé', 'It all began with a shared truck'),
                    'html' => '<p>'.e($T('En 1998, trente producteurs louent ensemble un camion pour livrer le marché de la ville. Les économies sont telles qu’ils fondent la coopérative l’année suivante.', 'In 1998, thirty producers jointly rented a truck to supply the city market. The savings were such that they founded the cooperative the following year.')).'</p><p>'.e($T('Aujourd’hui, la coopérative possède deux entrepôts, un atelier de transformation et une marque reconnue.', 'Today the cooperative owns two warehouses, a processing workshop and a recognized label.')).'</p>',
                    'photo' => ['cooperative-histoire', 'truck', $T('Camion chargé de caisses de légumes devant un entrepôt', 'Truck loaded with crates of vegetables outside a warehouse')],
                ]),
                B::pillars($theme, ['eyebrow' => $T('Nos principes', 'Our principles'), 'title' => $T('Les valeurs coopératives', 'Cooperative values'), 'bg' => 'light', 'items' => [
                    ['vote', $T('Une personne, une voix', 'One person, one vote'), $T('Le pouvoir ne dépend pas du capital détenu.', 'Power does not depend on capital held.')],
                    ['scale', $T('Équité', 'Fairness'), $T('Les bénéfices sont partagés selon l’activité de chacun.', 'Profits are shared according to each member’s activity.')],
                    ['sprout', $T('Durabilité', 'Sustainability'), $T('Des pratiques qui préservent la terre et les savoir-faire.', 'Practices that protect the land and know-how.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Le conseil', 'The board'), 'title' => $T('Élus par les membres', 'Elected by members'), 'items' => [
                    ['[Prénom Nom]', $T('Présidente', 'Chair'), 'cooperative-equipe-1'],
                    ['[Prénom Nom]', $T('Vice-président', 'Vice-chair'), 'cooperative-equipe-2'],
                    ['[Prénom Nom]', $T('Trésorière', 'Treasurer'), 'cooperative-equipe-3'],
                    ['[Prénom Nom]', $T('Directeur salarié', 'General manager'), 'cooperative-equipe-4'],
                ]]),
                B::quote($theme, ['text' => $T('« Seul on va plus vite, ensemble on va plus loin. »', '“Alone we go faster, together we go further.”'), 'source' => $T('Devise de la coopérative', 'The cooperative’s motto')]),
            ]];

        $pages[] = ['key' => 'services', 'slug' => $u('services', 'services'), 'title' => 'Services',
            'description' => $T('Les services aux membres : collecte et vente groupée, achats en commun, transformation, formations, conseil et caisse de solidarité.', 'Member services: collection and joint sales, group buying, processing, training, advice and solidarity fund.'),
            'sections' => [
                $ph(['eyebrow' => 'Services', 'title' => $T('Tout ce que la coopérative fait pour vous', 'Everything the cooperative does for you'), 'intro' => $T('Des services réservés aux membres, financés par leur cotisation.', 'Members-only services, funded by their dues.')]),
                B::cards($theme, ['items' => [
                    ['cooperative-collecte', 'truck', $T('Collecte et vente', 'Collection and sales'), $T('Ramassage dans les villages, tri, stockage et vente à prix négocié.', 'Pick-up in villages, sorting, storage and sales at a negotiated price.')],
                    ['cooperative-achats', 'store', $T('Achats groupés', 'Group buying'), $T('Commandes passées deux fois par saison, livrées au dépôt le plus proche.', 'Orders placed twice a season, delivered to the nearest depot.')],
                    ['cooperative-atelier', 'factory', $T('Transformation', 'Processing'), $T('Un atelier commun pour sécher, conditionner et étiqueter.', 'A shared workshop to dry, pack and label.')],
                    ['cooperative-formation', 'graduation-cap', $T('Formations', 'Training'), $T('Une dizaine de sessions par an, au village ou au siège.', 'About ten sessions a year, in the village or at head office.')],
                    ['cooperative-conseil', 'lightbulb', $T('Conseil technique', 'Technical advice'), $T('Deux techniciens visitent les exploitations sur rendez-vous.', 'Two technicians visit farms by appointment.')],
                    ['cooperative-solidarite', 'heart-handshake', $T('Caisse de solidarité', 'Solidarity fund'), $T('Avances sans intérêt pour faire face aux imprévus.', 'Interest-free advances to face the unexpected.')],
                ]]),
                B::steps($theme, ['eyebrow' => $T('Le circuit', 'The process'), 'title' => $T('Du champ à l’acheteur', 'From field to buyer'), 'bg' => 'light', 'items' => [
                    [$T('Livraison au dépôt', 'Drop-off at the depot'), $T('Pesée et contrôle de qualité devant vous.', 'Weighing and quality check in front of you.')],
                    [$T('Vente groupée', 'Joint sale'), $T('La coopérative négocie avec plusieurs acheteurs.', 'The cooperative negotiates with several buyers.')],
                    [$T('Paiement', 'Payment'), $T('Versé sous quinze jours, par virement ou paiement mobile.', 'Paid within fifteen days, by transfer or mobile payment.')],
                ]]),
                B::schedule($theme, ['eyebrow' => $T('Pratique', 'Practical'), 'title' => $T('Dépôts et horaires', 'Depots and opening times'), 'groups' => [
                    [$T('Dépôt central', 'Central depot'), [['map-pin', $T('[Adresse du dépôt central]', '[Central depot address]')], ['clock', $T('Lundi – vendredi : 7 h – 16 h', 'Monday – Friday: 7 am – 4 pm')], ['clock', $T('Samedi : 7 h – 12 h', 'Saturday: 7 am – noon')]]],
                    [$T('Dépôts de village', 'Village depots'), [['map-pin', $T('Cinq points de collecte', 'Five collection points')], ['calendar-days', $T('Jours de collecte dans la lettre aux membres', 'Collection days in the members’ letter')], ['phone', '+00 0 00 00 00 00']]],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'join', 'slug' => $u('adherer', 'join'), 'title' => $T('Adhérer', 'Join'),
            'description' => $T('Devenez membre de la coopérative : bulletin d’adhésion en ligne, parts sociales et caisse de solidarité.', 'Become a member: online membership form, shares and solidarity fund.'),
            'sections' => [
                $ph(['eyebrow' => $T('Adhérer', 'Join'), 'title' => $T('Rejoignez la coopérative', 'Join the cooperative'), 'intro' => $T('Une part sociale, une voix, et tous les services.', 'One share, one vote, and every service.')]),
                C::form($theme, [
                    'anchor' => 'adhesion',
                    'eyebrow' => $T('Bulletin d’adhésion', 'Membership form'), 'title' => $T('Demande d’adhésion', 'Membership application'),
                    'intro' => $T('Le conseil examine les demandes chaque mois. Un technicien vient ensuite vous rencontrer.', 'The board reviews applications every month. A technician then comes to meet you.'),
                    'bullets' => [$T('Part sociale de 50 €, remboursable', 'Refundable $50 share'), $T('Aucune cotisation sans ventes', 'No dues without sales'), $T('Formations gratuites dès l’adhésion', 'Free training from day one')],
                    'name' => $T('Demande d’adhésion', 'Membership application'), 'subject' => $T('Nouvelle demande d’adhésion', 'New membership application'),
                    'button' => $T('Envoyer ma demande', 'Send my application'), 'success' => $T('Merci ! Votre demande sera examinée au prochain conseil ; nous vous appelons d’ici là.', 'Thank you! Your application will be reviewed at the next board meeting; we will call you before then.'),
                    'fields' => [
                        ['text', $T('Nom et prénom', 'Full name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', false, '50'],
                        ['text', $T('Village ou quartier', 'Village or district'), 'localite', true, '50'],
                        ['checkboxes', $T('Vos productions', 'What you produce'), 'productions', true, '100', [$T('Céréales', 'Grains'), $T('Fruits et légumes', 'Fruit and vegetables'), $T('Élevage', 'Livestock'), $T('Artisanat', 'Crafts'), $T('Autre', 'Other')]],
                        ['number', $T('Nombre de parts souhaitées', 'Number of shares'), 'parts', true, '50', null, '1'],
                        ['select', $T('Dépôt le plus proche', 'Nearest depot'), 'depot', false, '50', [$T('Dépôt central', 'Central depot'), $T('Dépôt nord', 'North depot'), $T('Dépôt sud', 'South depot'), $T('Je ne sais pas', 'Not sure')]],
                        ['acceptance', $T('J’ai lu les statuts et la charte de qualité.', 'I have read the bylaws and the quality charter.'), 'accord', true, '100'],
                    ],
                ]),
                C::donation($theme, ['eyebrow' => $T('Versements', 'Payments'), 'title' => $T('Parts sociales et caisse de solidarité', 'Shares and solidarity fund'), 'intro' => $T('Membres et sympathisants peuvent aussi alimenter la caisse de solidarité.', 'Members and supporters can also contribute to the solidarity fund.'), 'copy' => $T('Copier', 'Copy'), 'anchor' => 'versements', 'items' => [
                    ['bank', $T('Parts sociales (virement)', 'Shares (bank transfer)'), '[IBAN / numéro de compte]', $T('[Nom de la coopérative]', '[Cooperative name]'), $T('Référence : « Parts » et votre nom.', 'Reference: “Shares” and your name.')],
                    ['mobile', $T('Caisse de solidarité (paiement mobile)', 'Solidarity fund (mobile payment)'), '[+00 0 00 00 00 00]', $T('[Nom de la coopérative]', '[Cooperative name]'), $T('Référence : « Solidarité ».', 'Reference: “Solidarity”.')],
                    ['other', $T('Au dépôt central', 'At the central depot'), $T('Espèces ou chèque', 'Cash or check'), $T('Accueil de la coopérative', 'Cooperative front desk'), $T('Un reçu vous est remis sur place.', 'A receipt is given on the spot.')],
                ]]),
                B::cta($theme, ['title' => $T('Encore une question ?', 'Still have a question?'), 'text' => $T('Cotisation, prix, assemblée générale : toutes les réponses au même endroit.', 'Dues, prices, general meeting: every answer in one place.'), 'buttons' => [[$T('Questions fréquentes', 'FAQ'), $faqUrl, 'accent'], ['Contact', $contact, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'documents', 'slug' => 'documents', 'title' => 'Documents',
            'description' => $T('Statuts, règlement intérieur, rapport annuel, accords avec les acheteurs et comptes rendus d’assemblée à télécharger.', 'Bylaws, internal rules, annual report, buyer agreements and meeting minutes to download.'),
            'sections' => [
                $ph(['eyebrow' => 'Documents', 'title' => $T('Nos textes et nos comptes', 'Our documents and accounts'), 'intro' => $T('La transparence est l’affaire de tous les membres.', 'Transparency is every member’s business.')]),
                C::documents($theme, ['eyebrow' => $T('Textes fondateurs', 'Founding texts'), 'title' => $T('Statuts et règlement', 'Bylaws and rules'), 'layout' => 'grid', 'cols' => 2, 'items' => [
                    [$T('cooperative-statuts-fr', 'cooperative-bylaws-en'), $T('Statuts de la coopérative', 'Cooperative bylaws'), $T('Objet, capital, parts sociales, gouvernance.', 'Purpose, capital, shares, governance.'), $T('Modifiés en assemblée', 'Amended at the general meeting'), [
                        ['h', $T('Objet', 'Purpose')], $T('La coopérative a pour objet la collecte, la transformation et la vente des productions de ses membres, ainsi que tout service utile à leur activité.', 'The cooperative’s purpose is to collect, process and sell its members’ produce, and to provide any service useful to their work.'),
                        ['h', $T('Capital', 'Capital')], $T('Le capital est variable, constitué de parts sociales de 50 € chacune.', 'The capital is variable, made up of shares of $50 each.'),
                        ['h', $T('Gouvernance', 'Governance')], $T('Une personne, une voix. Le conseil est élu pour trois ans.', 'One person, one vote. The board is elected for three years.'), $note,
                    ]],
                    [$T('cooperative-charte-fr', 'cooperative-charter-en'), $T('Charte de qualité', 'Quality charter'), $T('Engagements des membres pour les produits vendus sous la marque.', 'Members’ commitments for products sold under the label.'), $T('Version en vigueur', 'Current version'), [
                        ['h', $T('Engagements', 'Commitments')], ['li', $T('Traçabilité de chaque lot', 'Traceability of every batch')], ['li', $T('Pratiques respectueuses des sols', 'Soil-friendly practices')], ['li', $T('Contrôle au dépôt', 'Inspection at the depot')], $note,
                    ]],
                ]]),
                C::documents($theme, ['eyebrow' => $T('Rapports et accords', 'Reports and agreements'), 'title' => $T('Ce que nous avons fait et signé', 'What we did and signed'), 'bg' => 'light', 'items' => [
                    [$T('cooperative-rapport-fr', 'cooperative-report-en'), $T('Rapport annuel', 'Annual report'), $T('Activité, volumes vendus, prix obtenus et comptes.', 'Activity, volumes sold, prices obtained and accounts.'), $T('Dernier exercice', 'Last financial year'), [
                        ['h', $T('L’année en chiffres', 'The year in figures')], ['li', $T('2 400 tonnes collectées', '2,400 tonnes collected')], ['li', $T('Prix payé aux membres : 18 % au-dessus du marché local', 'Price paid to members: 18% above the local market')], ['li', $T('Caisse de solidarité : 64 avances accordées', 'Solidarity fund: 64 advances granted')], $note,
                    ]],
                    [$T('cooperative-accord-fr', 'cooperative-agreement-en'), $T('Accord-cadre avec les acheteurs', 'Framework agreement with buyers'), $T('Prix plancher, délais de paiement et volumes garantis.', 'Floor price, payment terms and guaranteed volumes.'), $T('Signé pour trois ans', 'Signed for three years'), [
                        ['h', $T('Principales clauses', 'Main clauses')], ['li', $T('Prix plancher révisé chaque saison', 'Floor price reviewed each season')], ['li', $T('Paiement sous quinze jours', 'Payment within fifteen days')], ['li', $T('Volume minimum garanti', 'Guaranteed minimum volume')], $note,
                    ]],
                    [$T('cooperative-ag-fr', 'cooperative-agm-en'), $T('Compte rendu de l’assemblée générale', 'General meeting minutes'), $T('Votes, élections et décisions de l’année.', 'Votes, elections and the year’s decisions.'), $T('Dernière assemblée', 'Last meeting'), [
                        ['h', $T('Décisions', 'Decisions')], ['li', $T('Comptes approuvés à l’unanimité', 'Accounts approved unanimously')], ['li', $T('Ristourne de 3 % versée aux membres', '3% rebate paid to members')], ['li', $T('Construction d’un troisième dépôt', 'Building a third depot')], $note,
                    ]],
                ]]),
                C::newsletter($theme, $newsletter + ['tone' => 'primary']),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites', 'news'), 'title' => $T('Actualités', 'News'),
            'description' => $T('Les nouvelles de la coopérative : prix de saison, formations, assemblée générale et vie des membres.', 'Cooperative news: seasonal prices, training, general meeting and member life.'),
            'sections' => [
                $ph(['eyebrow' => $T('Actualités', 'News'), 'title' => $T('La vie de la coopérative', 'Life at the cooperative'), 'intro' => $T('Prix, formations, décisions : tout ce qui compte pour les membres.', 'Prices, training, decisions: everything that matters to members.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::newsletter($theme, $newsletter),
            ]];

        $pages[] = ['key' => 'faq', 'slug' => $u('questions', 'faq'), 'title' => $T('Questions', 'FAQ'),
            'description' => $T('Toutes les réponses sur l’adhésion, les parts sociales, les prix, la caisse de solidarité et l’assemblée générale.', 'All the answers on membership, shares, prices, the solidarity fund and the general meeting.'),
            'sections' => [
                $ph(['eyebrow' => $T('Questions fréquentes', 'FAQ'), 'title' => $T('Vos questions, nos réponses', 'Your questions, our answers'), 'intro' => $T('Tapez un mot-clé pour trouver la réponse.', 'Type a keyword to find the answer.')]),
                C::faq($theme, ['title' => $T('Rechercher une réponse', 'Find an answer'), 'intro' => $T('Pas trouvé ? Appelez le dépôt central ou écrivez-nous.', 'Not found? Call the central depot or write to us.'), 'placeholder' => $T('Exemple : part sociale, prix, solidarité…', 'Example: share, price, solidarity…'), 'items' => $faq]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez la coopérative : siège, dépôts, téléphone et formulaire.', 'Contact the cooperative: head office, depots, phone and form.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Nous joindre', 'Get in touch'), 'intro' => $T('Le siège vous répond du lundi au samedi.', 'Head office answers Monday to Saturday.')]),
                B::contact($theme, [
                    'title' => $T('Siège de la coopérative', 'Cooperative head office'), 'intro' => $T('Pour une visite d’exploitation, précisez votre village et votre production.', 'For a farm visit, mention your village and what you produce.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.coop', 'mailto:contact@exemple.coop'],
                        ['clock', $T('Lundi – vendredi 7 h – 16 h, samedi 7 h – 12 h', 'Mon – Fri 7 am – 4 pm, Sat 7 am – noon')],
                    ],
                    'social' => ['facebook', 'whatsapp', 'youtube'],
                    'subject' => true,
                ]),
                B::cta($theme, $cta),
            ]];

        $blog = [
            'base' => $u('actualites', 'news'),
            'title' => $T('Actualités', 'News'),
            'layout' => ['share' => true],
            'categories' => ['prix' => $T('Prix et marchés', 'Prices and markets'), 'formations' => $T('Formations', 'Training'), 'vie' => $T('Vie coopérative', 'Cooperative life')],
            'posts' => [
                ['key' => 'prix', 'slug' => $u('les-prix-de-la-saison-sont-fixes', 'this-season-s-prices-are-set'), 'category' => 'prix', 'tags' => [$T('Saison', 'Season')],
                    'title' => $T('Les prix de la saison sont fixés', 'This season’s prices are set'),
                    'excerpt' => $T('Le conseil a négocié un prix plancher en hausse de 8 % avec nos trois principaux acheteurs.', 'The board negotiated a floor price up 8% with our three main buyers.'),
                    'photo' => ['cooperative-article-prix', 'trending-up', $T('Sacs de récolte alignés dans un entrepôt', 'Harvest sacks lined up in a warehouse')],
                    'body' => [
                        $T('Après trois semaines de négociation, l’accord-cadre est renouvelé avec un prix plancher en hausse.', 'After three weeks of negotiation, the framework agreement is renewed with a higher floor price.'),
                        $T('Les membres seront payés sous quinze jours après chaque livraison, comme l’an dernier.', 'Members will be paid within fifteen days of each delivery, as last year.'),
                        $T('Le détail des prix par produit est dans la lettre aux membres et au dépôt central.', 'Prices by product are in the members’ letter and at the central depot.'),
                    ]],
                ['key' => 'formation', 'slug' => $u('nouvelles-formations-a-la-gestion', 'new-management-training'), 'category' => 'formations', 'tags' => [$T('Formation', 'Training')],
                    'title' => $T('Nouvelles formations à la gestion', 'New management training'),
                    'excerpt' => $T('Tenir ses comptes, calculer ses coûts, préparer la saison : quatre sessions gratuites ce trimestre.', 'Bookkeeping, costing, planning the season: four free sessions this quarter.'),
                    'photo' => ['cooperative-article-formation', 'graduation-cap', $T('Formatrice devant un groupe de producteurs', 'Trainer in front of a group of producers')],
                    'body' => [
                        $T('Les sessions ont lieu au siège et dans deux dépôts de village, en petits groupes.', 'Sessions take place at head office and in two village depots, in small groups.'),
                        $T('Elles sont gratuites pour les membres et ouvertes aux jeunes qui reprennent une exploitation.', 'They are free for members and open to young people taking over a farm.'),
                        $T('Inscription au dépôt ou par téléphone.', 'Sign up at the depot or by phone.'),
                    ]],
                ['key' => 'ag', 'slug' => $u('assemblee-generale-les-decisions', 'general-meeting-the-decisions'), 'category' => 'vie', 'tags' => [$T('Assemblée générale', 'General meeting')],
                    'title' => $T('Assemblée générale : les décisions', 'General meeting: the decisions'),
                    'excerpt' => $T('Comptes approuvés, ristourne aux membres et feu vert pour un troisième dépôt.', 'Accounts approved, a rebate for members and the go-ahead for a third depot.'),
                    'photo' => ['cooperative-article-ag', 'vote', $T('Salle comble lors de l’assemblée générale', 'Packed hall at the general meeting')],
                    'body' => [
                        $T('Plus de 600 membres étaient présents ou représentés, un record.', 'Over 600 members attended or were represented, a record.'),
                        $T('Une ristourne de 3 % sera versée sur les livraisons de l’an dernier.', 'A 3% rebate will be paid on last year’s deliveries.'),
                        $T('Le compte rendu complet est dans la page Documents.', 'The full minutes are on the Documents page.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Qui sommes-nous', 'Who we are'), 'url' => $about],
                    ['label' => 'Services', 'url' => $services],
                    ['label' => 'Documents', 'url' => $docs],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                    ['label' => $T('Questions', 'FAQ'), 'url' => $faqUrl],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Adhérer', 'Join'),
                'cta_url' => $join,
                'announcement' => [$T('Prix de saison', 'Seasonal prices'), $T('le prix plancher est en hausse de 8 % cette année.', 'the floor price is up 8% this year.'), $T('Lire l’annonce', 'Read more'), $news],
                'footer_text' => $T('Coopérative de producteurs : vendre ensemble, acheter ensemble, décider ensemble. Une personne, une voix.', 'A producers’ cooperative: selling together, buying together, deciding together. One person, one vote.'),
                'footer_links' => [
                    ['label' => $T('Adhérer', 'Join'), 'url' => $join],
                    ['label' => 'Documents', 'url' => $docs],
                    ['label' => $T('Questions', 'FAQ'), 'url' => $faqUrl],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
