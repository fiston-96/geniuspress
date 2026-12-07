<?php

/*
 * Pack « Bijoux et créateurs » (secteur Boutiques en ligne) : 8 pages, en français
 * et en anglais, et une boutique de démonstration (10 bijoux, 4 familles). Esprit
 * maison de joaillerie : grande photo et carte qui la chevauche, collections en
 * accordéon d'images, bijou sur mesure avec formulaire, frise de fabrication,
 * entretien et gravure. Les textes sont des exemples réalistes à personnaliser.
 * Les liens internes sont écrits avec les adresses de la langue de la page.
 */

use App\Templates\Blocks as B;
use App\Templates\LayoutBlocks as Y;
use App\Templates\MediaBlocks as M;
use App\Templates\ShopBlocks as S;
use App\Templates\StructureBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Boutiques en ligne', 'en' => 'Online stores'],
        'icon' => 'shopping-bag',
        'keywords' => ['bijoux', 'bijouterie', 'joaillerie', 'montres', 'alliances', 'bagues', 'créateur de bijoux', 'jewelry', 'jewellery', 'rings', 'watches', 'wedding bands'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'gem') => ['boutique-bijoux-'.$slot, $icon, $T($fr, $en)];
        $finger = [$T('Tour de doigt', 'Ring size') => $lang === 'fr' ? ['50', '52', '54', '56', '58'] : ['5', '6', '7', '8', '9']];
        $metal = fn (array $values) => [$T('Métal', 'Metal') => $values];
        $silver = $T('Argent', 'Silver');
        $gold = $T('Or 18 carats', '18k gold');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'BIJ', 'ratio' => '1:1',
            'categories' => [
                'bagues' => [$T('Bagues', 'Rings'), $T('Fiançailles, alliances et bagues de tous les jours.', 'Engagement, wedding and everyday rings.'), $ph('rayon-bagues', 'Bague portée à la main en gros plan', 'Close-up of a ring worn on a hand')],
                'colliers' => [$T('Colliers', 'Necklaces'), $T('Chaînes fines et pendentifs.', 'Fine chains and pendants.'), $ph('rayon-colliers', 'Collier fin porté autour du cou', 'Fine necklace worn around the neck')],
                'boucles' => [$T('Boucles d’oreilles', 'Earrings'), $T('Puces, créoles et pendants.', 'Studs, hoops and drops.'), $ph('rayon-boucles', 'Femme portant des boucles d’oreilles', 'Woman wearing earrings')],
                'bracelets' => [$T('Bracelets et montres', 'Bracelets and watches'), $T('À porter seuls ou superposés.', 'Wear one, or stack them.'), $ph('rayon-bracelets', 'Bracelets au poignet', 'Bracelets on a wrist', 'watch')],
            ],
            'products' => [
                'puces' => [$T('Puces Rosée', 'Dew studs'), 'boucles', 68, $T("Argent 925, petites billes polies. 5 mm.\nFermoir papillon, sans nickel.", "925 silver, small polished beads. 5 mm.\nButterfly backs, nickel-free."), $ph('produit-puces', 'Petites boucles d’oreilles sur un fond clair', 'Small earrings on a light background')],
                'jonc' => [$T('Jonc martelé', 'Hammered bangle'), 'bracelets', 124, $T("Martelé à la main : la lumière accroche chaque facette.\nS’ajuste légèrement au poignet.", "Hammered by hand so light catches every facet.\nAdjusts slightly to the wrist."), $ph('produit-jonc', 'Bracelet doré posé sur une surface claire', 'Gold bangle on a light surface'), ['options' => $metal([$silver, $gold]), 'prices' => [$gold => 890]]],
                'perles' => [$T('Collier de perles Marée', 'Tide pearl necklace'), 'colliers', 210, $T('Perles d’eau douce nouées une à une sur fil de soie. 42 cm.', 'Freshwater pearls knotted one by one on silk thread. 42 cm.'), $ph('produit-perles', 'Collier de perles blanches', 'White pearl necklace')],
                'creoles' => [$T('Créoles Orbite', 'Orbit hoops'), 'boucles', 145, $T('Tube creux, légères à porter toute la journée. 20 mm.', 'Hollow tube, light enough for all day. 20 mm.'), $ph('produit-creoles', 'Boucles d’oreilles créoles dorées', 'Gold hoop earrings'), ['options' => $metal([$silver, $gold]), 'prices' => [$gold => 420], 'featured' => true]],
                'montre' => [$T('Montre Méridienne', 'Meridian watch'), 'bracelets', 340, $T("Mouvement mécanique visible au dos, cadran de 34 mm.\nBracelet en cuir interchangeable.", "Mechanical movement visible through the back, 34 mm dial.\nInterchangeable leather strap."), $ph('produit-montre', 'Montre élégante au cadran sobre', 'Elegant watch with a simple dial', 'watch')],
                'chaine' => [$T('Chaîne fine Fil', 'Thread fine chain'), 'colliers', 95, $T("Maille forçat, se porte seule ou avec un pendentif.\n40 à 45 cm, réglable.", "Cable chain, worn alone or with a pendant.\n40 to 45 cm, adjustable."), $ph('produit-chaine', 'Chaîne fine posée sur un tissu', 'Fine chain on fabric'), ['options' => $metal([$silver, $gold]), 'prices' => [$gold => 520]]],
                'pendentif' => [$T('Pendentif Étoile du nord', 'North Star pendant'), 'colliers', 260, $T("Un petit diamant de 0,05 carat serti au centre.\nGravure offerte au dos.", "A small 0.05-carat diamond set in the center.\nFree engraving on the back."), $ph('produit-pendentif', 'Pendentif brillant sur une chaîne', 'Sparkling pendant on a chain'), ['featured' => true]],
                'alliance' => [$T('Alliance Ruban', 'Ribbon wedding band'), 'bagues', 480, $T("Or 18 carats recyclé, 3 mm, intérieur arrondi.\nFabriquée à votre taille en deux semaines.", "Recycled 18k gold, 3 mm, comfort fit.\nMade to your size in two weeks."), $ph('produit-alliance', 'Alliances en or posées ensemble', 'Gold wedding bands together'), ['featured' => true, 'options' => $finger]],
                'emeraude' => [$T('Bague Forêt, émeraude', 'Forest ring, emerald'), 'bagues', 1150, $T("Émeraude taille coussin de 0,6 carat, or jaune 18 carats.\nPièce unique, livrée avec son certificat.", "0.6-carat cushion-cut emerald in 18k yellow gold.\nOne of a kind, with its certificate."), $ph('produit-emeraude', 'Bague avec une pierre verte', 'Ring with a green stone'), ['options' => $finger]],
                'solitaire' => [$T('Solitaire Aube', 'Dawn solitaire'), 'bagues', 1890, $T("Diamant rond de 0,5 carat, serti à quatre griffes sur or 18 carats recyclé.\nMise à taille et gravure offertes.", "0.5-carat round diamond, four-prong setting in recycled 18k gold.\nFree resizing and engraving."), $ph('produit-solitaire', 'Bague solitaire avec un diamant', 'Diamond solitaire ring'), ['featured' => true, 'options' => $finger, 'gallery' => [$ph('produit-solitaire-ecrin', 'Bague dans son écrin ouvert', 'Ring in its open box', 'gift')]]],
            ],
            'delivery' => [
                [$T('Livraison assurée, contre signature', 'Insured delivery, signed for'), 0, 0, $T('2 à 3 jours ouvrés', '2 to 3 business days')],
                [$T('Coursier, en ville', 'City courier'), 15, 0, $T('Le jour même', 'Same day')],
            ],
            'pickup' => [$T('La boutique-atelier', 'The studio boutique'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $bespoke = $u('/sur-mesure', '/bespoke');
        $workshop = $u('/l-atelier', '/the-studio');
        $engagement = $u('/fiancailles-et-mariage', '/engagement-and-wedding');
        $care = $u('/entretien', '/care');
        $bench = $ph('atelier', 'Bijoutier travaillant à l’établi', 'Jeweler working at the bench', 'hammer');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Bijoux de créateur faits à la main en or recyclé et argent : bagues, colliers, boucles d’oreilles et pièces sur mesure.', 'Handmade designer jewelry in recycled gold and silver: rings, necklaces, earrings and bespoke pieces.'),
            'sections' => [
                Y::overlap($theme, [
                    'photo' => $ph('accueil', 'Femme portant des bijoux délicats dans une lumière naturelle', 'Woman wearing delicate jewelry in natural light', 'sparkles'),
                    'eyebrow' => $T('Maison de bijoux', 'Fine jewelry'), 'title' => $T('Des bijoux à transmettre', 'Jewelry to pass on'),
                    'text' => $T('Dessinés et fabriqués dans notre atelier, en or recyclé et pierres tracées. Pour un grand jour, ou pour tous les autres.', 'Designed and made in our studio from recycled gold and traceable stones. For a big day, or for all the others.'),
                    'buttons' => [[$T('Voir les bijoux', 'Shop jewelry'), $all], [$T('Créer le vôtre', 'Create your own'), $bespoke]],
                ]),
                L::imageAccordion($theme, ['align' => 'center', 'title' => $T('Les collections', 'Collections'), 'bg' => 'white', 'items' => [
                    [...$ph('collection-aube', 'Bague en or éclairée par le soleil', 'Gold ring in sunlight'), $T('Aube', 'Dawn'), $T('Diamants et lignes pures', 'Diamonds and clean lines'), S::url('bagues')],
                    [...$ph('collection-maree', 'Perles et coquillages', 'Pearls and shells'), $T('Marée', 'Tide'), $T('Perles d’eau douce', 'Freshwater pearls'), S::url('colliers')],
                    [...$ph('collection-orbite', 'Boucles d’oreilles dorées portées', 'Gold earrings being worn'), $T('Orbite', 'Orbit'), $T('Cercles et métal poli', 'Circles and polished metal'), S::url('boucles')],
                    [...$ph('collection-foret', 'Pierre précieuse verte en gros plan', 'Close-up of a green gemstone'), $T('Forêt', 'Forest'), $T('Pierres de couleur', 'Colored stones'), $all],
                ]]),
                S::products($theme, ['title' => $T('Les signatures', 'Signature pieces'), 'products' => ['solitaire', 'creoles', 'pendentif'], 'cols' => 3, 'button' => false, 'weight' => '500', 'gap' => 32, 'bg' => 'light', 'show_category' => true]),
                B::quote($theme, ['text' => $T('« Un bijou réussi se fait oublier dans la journée, et manque le soir où on l’enlève. »', '“A good piece of jewelry is forgotten during the day, and missed the night you take it off.”'), 'author' => $T('Irène, fondatrice', 'Irene, founder')]),
                S::spotlight($theme, ['product' => 'alliance', 'bg' => 'white', 'button' => $T('Choisir ma taille', 'Choose my size')]),
                L::overlap($theme, ['photo' => $bench, 'eyebrow' => $T('Sur mesure', 'Bespoke'), 'title' => $T('Votre idée, nos mains', 'Your idea, our hands'), 'bg' => 'light', 'reverse' => true,
                    'html' => '<p>'.e($T('Une pierre de famille à remonter, un dessin sur une serviette, une date à graver : nous partons de ce que vous avez.', 'A family stone to reset, a sketch on a napkin, a date to engrave: we start from what you have.')).'</p>',
                    'bullets' => [$T('Premier rendez-vous gratuit', 'First appointment free'), $T('Dessin et prix avant tout engagement', 'Sketch and price before you commit'), $T('Cinq à sept semaines de fabrication', 'Five to seven weeks to make')], 'buttons' => [[$T('Commencer un projet', 'Start a project'), $bespoke]]]),
                S::perks($theme, ['items' => [
                    ['shield-check', $T('Garanti à vie', 'Lifetime guarantee'), $T('Sertissage et soudures', 'Settings and solders')],
                    ['gift', $T('Écrin offert', 'Gift box included'), $T('Et carte écrite à la main', 'And a handwritten card')],
                    ['truck', $T('Livraison assurée', 'Insured delivery'), $T('Offerte, contre signature', 'Free, signed for')],
                    ['recycle', $T('Or 100 % recyclé', '100% recycled gold'), $T('Pierres tracées', 'Traceable stones')],
                ]]),
            ]];

        $pages[] = ['key' => 'bespoke', 'slug' => $u('sur-mesure', 'bespoke'), 'title' => $T('Sur mesure', 'Bespoke'),
            'description' => $T('Créez un bijou unique ou transformez un bijou de famille : étapes, délais, budget.', 'Create a one-of-a-kind piece or rework a family jewel: steps, timing, budget.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Sur mesure', 'Bespoke'), 'title' => $T('Une pièce qui n’existe pas encore', 'A piece that doesn’t exist yet'), 'text' => $T('Comptez à partir de 350 € en argent et 900 € en or. Vous connaissez le prix exact avant de dire oui.', 'From $350 in silver and $900 in gold. You know the exact price before you say yes.'), 'photo' => $ph('dessin', 'Carnet de croquis de bijoux avec des outils', 'Jewelry sketchbook with tools', 'palette'), 'tone' => 'dark']),
                M::timeline($theme, ['title' => $T('De l’idée à l’écrin', 'From idea to box'), 'items' => [
                    [$T('Semaine 1', 'Week 1'), $T('La rencontre', 'Meeting'), $T('À la boutique ou en visio. Nous parlons de la personne avant de parler du bijou.', 'In the boutique or by video. We talk about the person before the piece.')],
                    [$T('Semaine 2', 'Week 2'), $T('Le dessin', 'The sketch'), $T('Deux propositions à la gouache, avec leur prix.', 'Two gouache proposals, each with a price.')],
                    [$T('Semaine 3', 'Week 3'), $T('La maquette', 'The model'), $T('Une cire à essayer au doigt, pour juger le volume.', 'A wax model to try on and judge the proportions.')],
                    [$T('Semaines 4 à 6', 'Weeks 4 to 6'), $T('La fabrication', 'Making'), $T('Fonte, limage, sertissage et polissage, à l’établi. Nous vous envoyons des photos.', 'Casting, filing, setting and polishing at the bench. We send you photos.')],
                    [$T('Semaine 7', 'Week 7'), $T('La remise', 'Handover'), $T('En main propre, ou par coursier assuré.', 'In person, or by insured courier.')],
                ]]),
                L::formSection($theme, ['anchor' => 'projet', 'bg' => 'light', 'title' => $T('Parlez-nous de votre projet', 'Tell us about your project'), 'intro' => $T('Même vague, même pour dans un an.', 'Even if it’s vague, even if it’s a year away.'), 'items' => [['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['lock', $T('Discrétion assurée', 'Complete discretion')]],
                    'form_name' => $T('Projet sur mesure', 'Bespoke project'),
                    'fields' => [['text', $T('Nom', 'Name'), 'nom', true, '50'], ['email', 'E-mail', 'email', true, '50'], ['select', $T('Bijou', 'Piece'), 'bijou', true, '50', $T("Bague\nCollier\nBoucles d’oreilles\nBracelet\nTransformation", "Ring\nNecklace\nEarrings\nBracelet\nRework")], ['select', 'Budget', 'budget', false, '50', $T("Moins de 500 €\n500 à 1 500 €\n1 500 à 4 000 €\nPlus de 4 000 €", "Under $500\n$500 to $1,500\n$1,500 to $4,000\nOver $4,000")], ['textarea', $T('Votre idée', 'Your idea'), 'message', true, '100']],
                    'button' => $T('Envoyer', 'Send'), 'success' => $T('Merci ! Irène vous répond sous deux jours.', 'Thank you! Irene will reply within two days.')]),
            ]];

        $pages[] = ['key' => 'engagement', 'slug' => $u('fiancailles-et-mariage', 'engagement-and-wedding'), 'title' => $T('Fiançailles et mariage', 'Engagement and wedding'),
            'description' => $T('Bagues de fiançailles et alliances : choisir la pierre, le métal et la taille sans se tromper.', 'Engagement rings and wedding bands: choose the stone, metal and size with confidence.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Fiançailles et mariage', 'Engagement and wedding'), 'title' => $T('Le plus petit des grands moments', 'The smallest of big moments'), 'photo' => $ph('mariage', 'Mains d’un couple avec leurs alliances', 'Couple’s hands with their wedding bands', 'heart')]),
                S::products($theme, ['title' => $T('Pour dire oui', 'To say yes'), 'category' => 'bagues', 'count' => 3, 'cols' => 3, 'gap' => 32, 'button' => false]),
                M::table($theme, ['title' => $T('Choisir la pierre', 'Choosing the stone'), 'rows' => [
                    [$T('Pierre', 'Stone'), $T('Pour qui', 'Best for'), $T('Résistance', 'Durability'), $T('À partir de', 'From')],
                    [$T('Diamant', 'Diamond'), $T('Tous les jours, toute la vie', 'Every day, for life'), $T('Excellente', 'Excellent'), $T('1 890 €', '$1,890')],
                    [$T('Saphir', 'Sapphire'), $T('Qui aime la couleur', 'Color lovers'), $T('Très bonne', 'Very good'), $T('1 200 €', '$1,200')],
                    [$T('Émeraude', 'Emerald'), $T('Qui enlève ses bagues', 'Those who take rings off'), $T('À protéger des chocs', 'Protect from knocks'), $T('1 150 €', '$1,150')],
                ]]),
                B::faq($theme, ['title' => $T('Les vraies questions', 'The real questions'), 'bg' => 'white', 'items' => [
                    [$T('Comment connaître sa taille en secret ?', 'How do I find their size in secret?'), $T('Empruntez une bague et posez-la sur notre réglette à imprimer. En cas d’erreur, la mise à taille est offerte.', 'Borrow a ring and place it on our printable gauge. If you get it wrong, resizing is free.')],
                    [$T('Peut-on échanger après la demande ?', 'Can we exchange it after the proposal?'), $T('Oui, pendant soixante jours, contre un autre modèle ou une création ensemble.', 'Yes, for sixty days, for another design or one you create together.')],
                    [$T('Combien de temps à l’avance commander les alliances ?', 'How far ahead should we order wedding bands?'), $T('Deux mois, pour être tranquilles. Deux semaines si nous sommes complices.', 'Two months to be relaxed. Two weeks if we’re in on it together.')],
                ]]),
            ]];

        $pages[] = ['key' => 'studio', 'slug' => $u('l-atelier', 'the-studio'), 'title' => $T('L’atelier', 'The studio'),
            'description' => $T('Trois établis, de l’or recyclé et des pierres tracées : comment nous travaillons.', 'Three benches, recycled gold and traceable stones: how we work.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('L’atelier', 'The studio'), 'title' => $T('Trois établis et beaucoup de lumière', 'Three benches and plenty of light')]),
                B::split($theme, ['photo' => $bench, 'bg' => 'white', 'title' => $T('Fait ici, du début à la fin', 'Made here, start to finish'), 'html' => '<p>'.e($T('Irène dessine, Samuel fond et lime, Aya sertit. Vous pouvez les voir travailler derrière la vitre de la boutique.', 'Irene draws, Samuel casts and files, Aya sets the stones. You can watch them work behind the boutique window.')).'</p>', 'bullets' => [$T('Or et argent issus du recyclage', 'Recycled gold and silver'), $T('Pierres achetées à quatre tailleurs que nous connaissons', 'Stones bought from four cutters we know'), $T('Poinçon de maître sur chaque pièce', 'Maker’s mark on every piece')]]),
                L::masonry($theme, ['cols' => 4, 'title' => $T('À l’établi', 'At the bench'), 'photos' => [
                    [...$ph('galerie-outils', 'Outils de bijoutier sur un établi', 'Jeweler’s tools on a bench', 'hammer'), $T('Gestes', 'Craft')],
                    [...$ph('galerie-pierres', 'Pierres précieuses de plusieurs couleurs', 'Gemstones in several colors'), $T('Matières', 'Materials')],
                    [...$ph('galerie-flamme', 'Soudure d’un bijou au chalumeau', 'Soldering jewelry with a torch', 'flame'), $T('Gestes', 'Craft')],
                    [...$ph('galerie-or', 'Bijoux en or en gros plan', 'Close-up of gold jewelry'), $T('Matières', 'Materials')],
                ]]),
                L::statsLine($theme, ['items' => [[100, ' %', $T('d’or recyclé', 'recycled gold')], [3, '', $T('artisans', 'craftspeople')], [60, '', $T('jours pour échanger', 'days to exchange')]]]),
            ]];

        $pages[] = ['key' => 'care', 'slug' => $u('entretien', 'care'), 'title' => $T('Entretien et réparation', 'Care and repair'),
            'description' => $T('Nettoyer ses bijoux à la maison, les faire réviser et réparer par l’atelier.', 'Clean your jewelry at home and have it checked and repaired by our studio.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Entretien', 'Care'), 'title' => $T('Cinq minutes par mois', 'Five minutes a month')]),
                B::steps($theme, ['title' => $T('Le bon nettoyage', 'How to clean'), 'bg' => 'white', 'items' => [
                    [$T('Tremper', 'Soak'), $T('Eau tiède et une goutte de savon doux, dix minutes. Jamais les perles.', 'Lukewarm water and a drop of mild soap, ten minutes. Never pearls.')],
                    [$T('Brosser', 'Brush'), $T('Brosse à dents très souple, surtout sous la pierre.', 'A very soft toothbrush, especially under the stone.')],
                    [$T('Sécher', 'Dry'), $T('Tamponner avec un chiffon qui ne peluche pas.', 'Pat with a lint-free cloth.')],
                    [$T('Ranger', 'Store'), $T('Chaque pièce seule, à l’abri de la lumière.', 'Each piece on its own, away from light.')],
                ]]),
                L::priceMenu($theme, ['title' => $T('À l’atelier', 'At the studio'), 'bg' => 'light', 'groups' => [
                    [$T('Entretien', 'Care'), [[$T('Nettoyage et contrôle', 'Cleaning and check'), $T('Offert', 'Free'), $T('Pour nos bijoux, à vie', 'For our pieces, for life')], [$T('Polissage', 'Polishing'), $T('35 €', '$35')], [$T('Gravure', 'Engraving'), $T('30 €', '$30'), $T('Offerte à l’achat', 'Free when you buy')]]],
                    [$T('Réparation', 'Repair'), [[$T('Mise à taille', 'Resizing'), $T('dès 45 €', 'from $45')], [$T('Fermoir', 'Clasp'), $T('dès 25 €', 'from $25')], [$T('Enfilage de perles', 'Pearl restringing'), $T('dès 60 €', 'from $60')]]],
                ]]),
            ]];

        $pages[] = ['key' => 'sizes', 'slug' => $u('guide-des-tailles', 'size-guide'), 'title' => $T('Guide des tailles', 'Size guide'),
            'description' => $T('Mesurer son tour de doigt, choisir une longueur de collier ou de bracelet.', 'Measure your ring size and choose a necklace or bracelet length.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Guide', 'Guide'), 'title' => $T('Trouver la bonne taille', 'Find the right size'), 'intro' => $T('Mesurez le soir : les doigts sont un peu plus épais que le matin.', 'Measure in the evening: fingers are slightly thicker than in the morning.')]),
                M::table($theme, ['title' => $T('Bagues', 'Rings'), 'bg' => 'white', 'rows' => [
                    [$T('Tour de doigt', 'Circumference'), $T('Diamètre intérieur', 'Inner diameter'), $T('Taille française', 'French size'), $T('Taille américaine', 'US size')],
                    ['50 mm', '15,9 mm', '50', '5'], ['52 mm', '16,5 mm', '52', '6'], ['54 mm', '17,2 mm', '54', '7'], ['57 mm', '18,1 mm', '57', '8'], ['59 mm', '18,8 mm', '59', '9'],
                ]]),
                B::features($theme, ['title' => $T('Colliers et bracelets', 'Necklaces and bracelets'), 'items' => [
                    ['gem', '40 cm', $T('Au ras du cou, avec un col ouvert.', 'Close to the neck, with an open collar.')],
                    ['gem', '45 cm', $T('Sur les clavicules : la longueur la plus portée.', 'On the collarbone: the most popular length.')],
                    ['gem', '60 cm', $T('Sur un pull ou une robe montante.', 'Over a sweater or a high neckline.')],
                ]]),
            ]];

        $pages[] = ['key' => 'boutique', 'slug' => $u('la-boutique-atelier', 'our-boutique'), 'title' => $T('La boutique-atelier', 'Our boutique'),
            'description' => $T('Essayez les bijoux et rencontrez l’atelier : adresse, horaires et rendez-vous.', 'Try on jewelry and meet the makers: address, hours and appointments.'),
            'sections' => [
                L::hours($theme, ['photo' => $ph('boutique', 'Vitrine d’une bijouterie', 'Jewelry store display', 'store'), 'title' => $T('Poussez la porte', 'Step inside'), 'hours' => [
                    [$T('Mardi – vendredi', 'Tuesday – Friday'), $T('11 h – 19 h', '11 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('10 h 30 – 19 h', '10:30 am – 7 pm'), true], [$T('Dimanche – lundi', 'Sunday – Monday'), $T('Fermé', 'Closed')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Prendre rendez-vous', 'Book an appointment'), '/contact']]]),
                L::testimonialSlider($theme, ['title' => $T('Ils les portent', 'They wear them'), 'items' => [
                    [$T('La bague de ma grand-mère dormait dans un tiroir. Je la porte tous les jours, en pendentif.', 'My grandmother’s ring slept in a drawer. Now I wear it every day as a pendant.'), 'Clara V.', $T('Transformation', 'Rework')],
                    [$T('Je suis venu sans idée, reparti avec un dessin. Elle a dit oui.', 'I came without an idea and left with a sketch. She said yes.'), 'David M.', $T('Solitaire Aube', 'Dawn solitaire')],
                    [$T('Huit ans et pas une griffe n’a bougé.', 'Eight years and not one prong has moved.'), 'Léa S.', $T('Alliance Ruban', 'Ribbon wedding band')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Prendre rendez-vous, poser une question, préparer une surprise.', 'Book an appointment, ask a question, plan a surprise.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Nous gardons les secrets', 'We keep secrets'), 'intro' => $T('Précisez si nous pouvons vous appeler, et à quelle heure.', 'Tell us whether we may call you, and when.'), 'items' => [
                    ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => 'journal', 'title' => 'Journal',
                'categories' => ['matieres' => $T('Matières', 'Materials'), 'conseils' => $T('Conseils', 'Advice')],
                'posts' => [
                    ['key' => 'or', 'slug' => $u('d-ou-vient-notre-or', 'where-our-gold-comes-from'), 'category' => 'matieres', 'title' => $T('D’où vient notre or ?', 'Where does our gold come from?'), 'excerpt' => $T('De vieux bijoux, de circuits imprimés, et de beaucoup de patience.', 'Old jewelry, circuit boards, and plenty of patience.'),
                        'photo' => $ph('article-or', 'Métal doré en fusion ou bijoux anciens', 'Molten gold or vintage jewelry', 'flame'), 'heading' => $T('L’or ne vieillit pas', 'Gold doesn’t age'),
                        'body' => [$T('Un gramme d’or extrait il y a mille ans vaut un gramme extrait hier. Une fois affiné, il est rigoureusement le même.', 'A gram of gold mined a thousand years ago is the same as one mined yesterday. Once refined, they are identical.'), $T('Le nôtre vient d’un affineur qui ne traite que du métal récupéré. Chaque lingot arrive avec son certificat.', 'Ours comes from a refiner that only handles recovered metal. Every bar arrives with a certificate.'), $T('Vous pouvez aussi apporter vos bijoux cassés : leur poids est déduit du prix.', 'You can also bring your broken jewelry: its weight comes off the price.')]],
                    ['key' => 'superposer', 'slug' => $u('superposer-les-colliers', 'layering-necklaces'), 'category' => 'conseils', 'title' => $T('Superposer les colliers sans les emmêler', 'Layering necklaces without tangles'), 'excerpt' => $T('Trois longueurs, deux épaisseurs, un seul pendentif.', 'Three lengths, two thicknesses, one pendant.'),
                        'photo' => $ph('article-colliers', 'Plusieurs colliers fins portés ensemble', 'Several fine necklaces worn together'), 'quote' => $T('« Cinq centimètres d’écart : c’est tout le secret. »', '“Five centimeters apart: that’s the whole secret.”'),
                        'body' => [$T('Commencez par la chaîne la plus courte et laissez cinq centimètres entre chacune. En dessous, elles se croisent.', 'Start with the shortest chain and leave five centimeters between each. Any less and they cross.'), $T('Mélangez une maille fine et une maille plus marquée : deux chaînes identiques s’emmêlent toujours.', 'Mix a fine chain with a chunkier one: two identical chains always tangle.'), $T('Et gardez le pendentif pour la plus longue, il fera contrepoids.', 'And keep the pendant for the longest one: it acts as a counterweight.')]],
                    ['key' => 'pierre', 'slug' => $u('remonter-une-pierre-de-famille', 'resetting-a-family-stone'), 'category' => 'conseils', 'title' => $T('Remonter une pierre de famille', 'Resetting a family stone'), 'excerpt' => $T('Ce que nous vérifions avant de toucher à un souvenir.', 'What we check before touching a keepsake.'),
                        'photo' => $ph('article-pierre', 'Bijoutier examinant une pierre à la loupe', 'Jeweler examining a stone with a loupe', 'search'), 'heading' => $T('D’abord, regarder', 'First, look'),
                        'body' => [$T('Nous examinons la pierre à la loupe, devant vous : fissures, ancien sertissage, retaille éventuelle.', 'We examine the stone with a loupe in front of you: cracks, old settings, possible recutting.'), $T('Puis nous photographions le bijou sous tous les angles. Certains clients gardent ces images avec l’ancienne monture.', 'Then we photograph the piece from every angle. Some customers keep those images with the old setting.'), $T('Le démontage n’a lieu qu’après votre accord sur le dessin.', 'We only take it apart once you have approved the design.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Bijoux', 'Jewelry'), 'url' => $all], ['label' => $T('Mariage', 'Wedding'), 'url' => $engagement], ['label' => $T('Sur mesure', 'Bespoke'), 'url' => $bespoke], ['label' => $T('L’atelier', 'The studio'), 'url' => $workshop],
                ],
                'cta_label' => $T('Voir les bijoux', 'Shop jewelry'), 'cta_url' => $all,
                'footer_text' => $T('Bijoux faits à la main en or recyclé et pierres tracées, garantis à vie.', 'Handmade jewelry in recycled gold and traceable stones, guaranteed for life.'),
                'footer_links' => [
                    ['label' => $T('Guide des tailles', 'Size guide'), 'url' => $u('/guide-des-tailles', '/size-guide')], ['label' => $T('Entretien et réparation', 'Care and repair'), 'url' => $care], ['label' => $T('La boutique-atelier', 'Our boutique'), 'url' => $u('/la-boutique-atelier', '/our-boutique')],
                    ['label' => 'Journal', 'url' => '/journal'], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
