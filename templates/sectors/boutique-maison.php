<?php

/*
 * Pack « Maison et décoration » (secteur Boutiques en ligne) : 8 pages, en français
 * et en anglais, et une boutique de démonstration (12 meubles et objets, 4 pièces
 * de la maison). Esprit catalogue d'intérieur : mosaïque de photos, pièce à acheter
 * en touchant les meubles, ambiances, échantillons et livraison à l'étage. Les
 * textes sont des exemples réalistes à personnaliser. Les liens internes sont
 * écrits avec les adresses de la langue de la page, sans préfixe.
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
        'keywords' => ['meubles', 'décoration', 'mobilier', 'luminaires', 'linge de maison', 'arts de la table', 'boutique déco', 'furniture', 'home decor', 'homeware', 'lighting', 'interior'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'sofa') => ['boutique-maison-'.$slot, $icon, $T($fr, $en)];
        $color = $T('Couleur', 'Color');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'MAI', 'ratio' => '4:3',
            'categories' => [
                'salon' => [$T('Salon', 'Living room'), $T('S’asseoir, lire, recevoir.', 'Sit, read, host.'), $ph('rayon-salon', 'Salon lumineux avec un canapé', 'Bright living room with a sofa')],
                'table' => [$T('Cuisine et table', 'Kitchen and dining'), $T('Le grès, le bois et le verre.', 'Stoneware, wood and glass.'), $ph('rayon-table', 'Table dressée avec de la vaisselle artisanale', 'Table set with handmade tableware', 'utensils')],
                'chambre' => [$T('Chambre', 'Bedroom'), $T('Lin lavé et laine douce.', 'Washed linen and soft wool.'), $ph('rayon-chambre', 'Chambre avec linge de lit en lin', 'Bedroom with linen bedding', 'bed')],
                'lumiere' => [$T('Lumière et objets', 'Lighting and objects'), $T('Les détails qui font la pièce.', 'The details that make a room.'), $ph('rayon-lumiere', 'Lampe allumée dans un intérieur chaleureux', 'Lamp lit in a cozy interior', 'lamp')],
            ],
            'products' => [
                'bougie' => [$T('Bougie Figuier', 'Fig tree candle'), 'lumiere', 28, $T("Cire de soja, mèche en coton, cinquante heures.\nLe verre se réutilise.", "Soy wax, cotton wick, fifty hours.\nReuse the glass afterwards."), $ph('produit-bougie', 'Bougie allumée dans un verre', 'Lit candle in a glass', 'flame')],
                'bols' => [$T('Quatre bols en grès', 'Four stoneware bowls'), 'table', 48, $T("Tournés et émaillés à la main : aucun n’est identique.\nLave-vaisselle et micro-ondes.", "Hand-thrown and glazed: no two are alike.\nDishwasher and microwave safe."), $ph('produit-bols', 'Bols artisanaux en céramique', 'Handmade ceramic bowls', 'utensils')],
                'planche' => [$T('Planche en noyer', 'Walnut board'), 'table', 42, $T("Une seule pièce de bois, huilée. 45 × 25 cm.\nPour couper et pour servir.", "A single piece of wood, oiled. 45 × 25 cm.\nFor cutting and serving."), $ph('produit-planche', 'Planche à découper en bois', 'Wooden cutting board', 'chef-hat')],
                'coussin' => [$T('Coussin en laine bouclée', 'Bouclé wool cushion'), 'salon', 39, $T('Housse amovible, garnissage en plumes recyclées. 50 × 50 cm.', 'Removable cover, recycled feather filling. 50 × 50 cm.'), $ph('produit-coussin', 'Coussins posés sur un canapé', 'Cushions on a sofa'), ['options' => [$color => [$T('Écru', 'Cream'), 'Terracotta', $T('Olive', 'Olive')]]]],
                'plaid' => [$T('Plaid en laine', 'Wool throw'), 'chambre', 89, $T('Laine d’agneau tissée, franges nouées à la main. 130 × 180 cm.', 'Woven lambswool with hand-tied fringes. 130 × 180 cm.'), $ph('produit-plaid', 'Plaid en laine plié', 'Folded wool throw', 'bed'), ['options' => [$color => [$T('Sable', 'Sand'), $T('Gris', 'Gray')]]]],
                'vase' => [$T('Vase Colline', 'Hill vase'), 'lumiere', 54, $T('Terre cuite brute à l’extérieur, émaillée à l’intérieur. 28 cm.', 'Raw terracotta outside, glazed inside. 28 cm.'), $ph('produit-vase', 'Vase en céramique avec des fleurs séchées', 'Ceramic vase with dried flowers', 'flower-2'), ['featured' => true]],
                'linge' => [$T('Parure de lit en lin lavé', 'Washed linen bedding set'), 'chambre', 179, $T('Housse de couette et deux taies. S’adoucit à chaque lavage, ne se repasse pas.', 'Duvet cover and two pillowcases. Softer with every wash, no ironing.'), $ph('produit-linge', 'Parure de lit en lin sur un lit défait', 'Linen bedding on an unmade bed', 'bed'), ['options' => [$T('Taille', 'Size') => ['140 × 200', '200 × 200', '240 × 220']], 'prices' => ['200 × 200' => 209, '240 × 220' => 239]]],
                'lampe' => [$T('Lampe à poser Lune', 'Moon table lamp'), 'lumiere', 119, $T('Verre soufflé opalin, pied en chêne. Variateur intégré.', 'Opal blown glass on an oak base. Built-in dimmer.'), $ph('produit-lampe', 'Lampe de table design allumée', 'Design table lamp switched on', 'lamp'), ['featured' => true, 'compare' => 149]],
                'table-basse' => [$T('Table basse en chêne', 'Oak coffee table'), 'salon', 349, $T("Chêne massif huilé, angles arrondis. 110 × 60 cm.\nLivrée montée.", "Oiled solid oak, rounded corners. 110 × 60 cm.\nDelivered assembled."), $ph('produit-table', 'Table basse en bois dans un salon', 'Wooden coffee table in a living room', 'home'), ['featured' => true]],
                'fauteuil' => [$T('Fauteuil Hêtre', 'Beech armchair'), 'salon', 429, $T("Structure en hêtre courbé, assise ferme, dossier enveloppant.\nTissu déhoussable.", "Bent beech frame, firm seat, wraparound back.\nRemovable cover."), $ph('produit-fauteuil', 'Fauteuil en bois et tissu près d’une fenêtre', 'Wood and fabric armchair by a window', 'armchair'), ['featured' => true, 'options' => [$color => [$T('Écru', 'Cream'), 'Terracotta', $T('Olive', 'Olive')]]]],
                'chaise' => [$T('Chaise en bois Atelier', 'Atelier wooden chair'), 'table', 139, $T("Frêne massif, assise creusée à la main.\nSe vend à l’unité, remise dès quatre.", "Solid ash, hand-carved seat.\nSold individually, discount from four."), $ph('produit-chaise', 'Chaise en bois sur fond clair', 'Wooden chair on a light background', 'armchair')],
                'canape' => [$T('Canapé Rivage trois places', 'Rivage three-seat sofa'), 'salon', 1290, $T("Structure en pin massif garantie dix ans, coussins à mémoire de forme.\nDeux personnes le montent à l’étage et reprennent l’emballage.", "Solid pine frame guaranteed ten years, memory-foam cushions.\nTwo people carry it upstairs and take the packaging away."), $ph('produit-canape', 'Canapé trois places dans un salon', 'Three-seat sofa in a living room'), ['featured' => true, 'options' => [$color => [$T('Écru', 'Cream'), 'Terracotta', $T('Gris', 'Gray')]]]],
            ],
            'delivery' => [
                [$T('Petits objets', 'Small items'), 6.9, 90, $T('3 à 5 jours ouvrés', '3 to 5 business days')],
                [$T('Meubles, montés à l’étage', 'Furniture, carried upstairs'), 49, 800, $T('Sur rendez-vous, 2 à 3 semaines', 'By appointment, 2 to 3 weeks')],
            ],
            'pickup' => ['Showroom', $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $rooms = $u('/ambiances', '/rooms');
        $samples = $u('/echantillons', '/samples');
        $makers = $u('/artisans', '/makers');
        $delivery = $u('/livraison-et-montage', '/delivery-and-assembly');
        $showroom = $ph('showroom', 'Showroom de décoration avec meubles exposés', 'Home decor showroom with furniture on display', 'store');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Meubles, luminaires et objets pour la maison, faits par des artisans et livrés jusque dans la pièce.', 'Furniture, lighting and homeware made by craftspeople and delivered right into the room.'),
            'sections' => [
                Y::mosaic($theme, [
                    'eyebrow' => $T('Collection Terre', 'Earth collection'), 'title' => $T('Une maison qui vous ressemble, pièce après pièce', 'A home that feels like you, one room at a time'), 'bg' => 'light',
                    'text' => $T('Du bois massif, du lin, du grès. Des objets faits lentement, pour rester longtemps.', 'Solid wood, linen, stoneware. Things made slowly, to stay for years.'),
                    'buttons' => [[$T('Voir la collection', 'See the collection'), $all], [$T('Les ambiances', 'Browse rooms'), $rooms]],
                    'photos' => [$ph('accueil', 'Grand salon aux tons naturels', 'Large living room in natural tones'), $ph('mosaique-vase', 'Vase et branches sur une console', 'Vase and branches on a console', 'flower-2'), $ph('mosaique-table', 'Détail d’une table en bois avec de la vaisselle', 'Detail of a wooden table with tableware', 'utensils'), $ph('mosaique-coin', 'Coin lecture avec un fauteuil et une lampe', 'Reading corner with an armchair and lamp', 'lamp')],
                ]),
                S::look($theme, [
                    'photo' => $ph('piece', 'Salon complet avec canapé, table basse, lampe et coussins', 'Complete living room with sofa, coffee table, lamp and cushions'), 'bg' => 'white', 'ratio' => '4:3', 'frame' => '1 / 1', 'width' => '56%',
                    'eyebrow' => $T('Acheter la pièce', 'Shop the room'), 'title' => $T('Le salon du dimanche', 'The Sunday living room'),
                    'intro' => $T('Touchez un meuble sur la photo, retrouvez-le dans la liste.', 'Tap a piece in the photo, find it in the list.'),
                    'spots' => [[63, 70, $T('Canapé Rivage', 'Rivage sofa'), $T('1 290 €', '$1,290')], [26, 86, $T('Table basse en chêne', 'Oak coffee table'), $T('349 €', '$349')], [46, 16, $T('Lampe Lune', 'Moon lamp'), $T('119 €', '$119')]],
                    'products' => ['canape', 'table-basse', 'lampe', 'coussin'], 'button' => false,
                ]),
                S::categories($theme, ['title' => $T('Pièce par pièce', 'Room by room'), 'cols' => 2, 'cols_mobile' => 1, 'ratio' => '16:9', 'gap' => 20, 'bg' => 'light']),
                S::products($theme, ['eyebrow' => $T('Petits prix, grands effets', 'Small price, big effect'), 'title' => $T('Sous les 60 €', 'Under $60'), 'more' => [$T('Tous les objets', 'All objects'), S::url('lumiere')], 'products' => ['vase', 'bols', 'coussin', 'planche'], 'cols' => 4, 'ratio' => '4:3']),
                S::editorial($theme, ['photo' => $ph('editorial', 'Chambre paisible avec du linge en lin', 'Peaceful bedroom with linen bedding', 'bed'), 'eyebrow' => $T('La chambre', 'The bedroom'), 'title' => $T('Dormir dans du lin', 'Sleeping in linen'), 'text' => $T('Frais l’été, doux l’hiver, jamais repassé.', 'Cool in summer, soft in winter, never ironed.'), 'buttons' => [[$T('Voir la chambre', 'Shop the bedroom'), S::url('chambre')]], 'products' => ['linge', 'plaid', 'lampe', 'bougie'], 'ratio' => '4:3', 'reverse' => true, 'bg' => 'light', 'button' => false]),
                L::photoBand($theme, ['photo' => $ph('artisan', 'Menuisier travaillant le bois dans son atelier', 'Carpenter working wood in his workshop', 'hammer'), 'eyebrow' => $T('Nos artisans', 'Our makers'), 'title' => $T('Dix-sept ateliers, zéro usine géante', 'Seventeen workshops, zero giant factories'), 'text' => $T('Chaque objet porte le nom de la personne qui l’a fait.', 'Every object carries the name of the person who made it.'), 'buttons' => [[$T('Les rencontrer', 'Meet them'), $makers]]]),
                B::posts($theme, ['title' => $T('Idées pour la maison', 'Ideas for your home'), 'source' => 'latest', 'count' => 3, 'cols' => 3, 'bg' => 'white']),
                S::perks($theme, ['items' => [
                    ['truck', $T('Jusque dans la pièce', 'Into the room'), $T('Montage compris pour les meubles', 'Assembly included for furniture')],
                    ['refresh-cw', $T('60 jours pour changer', '60 days to change'), $T('Nous venons le reprendre', 'We come and collect it')],
                    ['layers', $T('Échantillons gratuits', 'Free samples'), $T('Tissus et bois chez vous', 'Fabrics and woods at home')],
                    ['shield-check', $T('Garanti 10 ans', '10-year warranty'), $T('Sur toutes les structures', 'On every frame')],
                ]]),
            ]];

        $pages[] = ['key' => 'rooms', 'slug' => $u('ambiances', 'rooms'), 'title' => $T('Ambiances', 'Rooms'),
            'description' => $T('Des pièces entières à reproduire chez vous, meuble par meuble.', 'Whole rooms to recreate at home, piece by piece.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Ambiances', 'Rooms'), 'title' => $T('Entrez, regardez, empruntez', 'Come in, look around, borrow'), 'intro' => $T('Trois pièces photographiées chez des clients, sans rien ranger. Ou presque.', 'Three rooms photographed in customers’ homes, untouched. Well, almost.')]),
                S::editorial($theme, ['photo' => $ph('ambiance-salon', 'Salon aux tons terracotta', 'Living room in terracotta tones'), 'eyebrow' => $T('Chez Hélène', 'At Helen’s'), 'title' => $T('Terre et soleil', 'Earth and sun'), 'text' => $T('Un salon plein sud, trois couleurs, beaucoup de bois.', 'A south-facing living room, three colors, plenty of wood.'), 'products' => ['fauteuil', 'table-basse', 'vase', 'coussin'], 'ratio' => '4:3', 'button' => false]),
                S::editorial($theme, ['photo' => $ph('ambiance-table', 'Salle à manger avec une table en bois et des chaises', 'Dining room with a wooden table and chairs', 'utensils'), 'eyebrow' => $T('Chez Karim et Léa', 'At Karim and Lea’s'), 'title' => $T('La table de six qui en reçoit dix', 'The table for six that seats ten'), 'text' => $T('Des bancs, des bols, et des bougies partout.', 'Benches, bowls, and candles everywhere.'), 'products' => ['chaise', 'bols', 'planche', 'bougie'], 'ratio' => '4:3', 'button' => false, 'reverse' => true, 'bg' => 'light']),
                S::editorial($theme, ['photo' => $ph('ambiance-chambre', 'Chambre minimaliste lumineuse', 'Bright minimalist bedroom', 'bed'), 'eyebrow' => $T('Chez Noé', 'At Noah’s'), 'title' => $T('Neuf mètres carrés de calme', 'Nine square meters of calm'), 'text' => $T('Presque rien, mais bien choisi.', 'Almost nothing, but well chosen.'), 'products' => ['linge', 'plaid', 'lampe', 'vase'], 'ratio' => '4:3', 'button' => false]),
            ]];

        $pages[] = ['key' => 'makers', 'slug' => $u('artisans', 'makers'), 'title' => $T('Nos artisans', 'Our makers'),
            'description' => $T('Menuisiers, céramistes, tisserandes : les ateliers qui fabriquent nos meubles et nos objets.', 'Carpenters, ceramicists, weavers: the workshops behind our furniture and homeware.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Nos artisans', 'Our makers'), 'title' => $T('Des mains derrière chaque objet', 'Hands behind every object')]),
                Y::zigzag($theme, ['bg' => 'white', 'items' => [
                    [...$ph('artisan-ceramiste', 'Céramiste façonnant un bol sur un tour', 'Ceramicist shaping a bowl on a wheel', 'palette'), $T('Céramique', 'Ceramics'), $T('Yuki tourne cent bols par semaine', 'Yuki throws a hundred bowls a week'), $T('Elle en garde quatre-vingts. Les autres repartent en terre, pour la semaine suivante.', 'She keeps eighty. The rest go back into clay for the following week.')],
                    [...$ph('artisan-menuisier', 'Établi de menuisier avec des outils', 'Carpenter’s bench with tools', 'hammer'), $T('Bois', 'Wood'), $T('Chez Martin, on attend le bois', 'At Martin’s, we wait for the wood'), $T('Les planches sèchent trois ans avant d’être touchées. C’est pour cela que nos tables ne bougent pas.', 'Boards dry for three years before anyone touches them. That’s why our tables don’t warp.')],
                    [...$ph('artisan-tisserande', 'Métier à tisser avec des fils de laine', 'Loom with wool yarn', 'layers'), $T('Laine', 'Wool'), $T('Fatou tisse un plaid par jour', 'Fatou weaves one throw a day'), $T('Sur un métier plus vieux qu’elle, avec de la laine filée à vingt kilomètres.', 'On a loom older than she is, with wool spun twenty kilometers away.')],
                ]]),
                B::quote($theme, ['text' => $T('« Un bel objet, c’est celui qu’on répare au lieu de le remplacer. »', '“A beautiful object is one you repair instead of replacing.”'), 'author' => $T('Martin, menuisier', 'Martin, carpenter')]),
            ]];

        $pages[] = ['key' => 'samples', 'slug' => $u('echantillons', 'samples'), 'title' => $T('Échantillons', 'Samples'),
            'description' => $T('Recevez gratuitement jusqu’à cinq échantillons de tissu et de bois avant de choisir.', 'Get up to five free fabric and wood samples before you choose.'),
            'sections' => [
                L::formSection($theme, ['anchor' => 'echantillons', 'bg' => 'light', 'eyebrow' => $T('Gratuit', 'Free'), 'title' => $T('Touchez avant de choisir', 'Touch before you choose'), 'intro' => $T('Un écran ne dit rien d’un tissu. Nous vous envoyons jusqu’à cinq échantillons, à regarder chez vous, le matin et le soir.', 'A screen tells you nothing about fabric. We’ll send you up to five samples to look at at home, morning and evening.'),
                    'items' => [['mail', $T('Reçus sous quatre jours', 'With you in four days')], ['layers', $T('Dix-huit tissus, quatre bois', 'Eighteen fabrics, four woods')], ['recycle', $T('À garder ou à renvoyer', 'Keep them or send them back')]],
                    'form_name' => $T('Échantillons', 'Samples'),
                    'fields' => [['text', $T('Nom', 'Name'), 'nom', true, '50'], ['email', 'E-mail', 'email', true, '50'], ['textarea', $T('Adresse postale', 'Postal address'), 'adresse', true, '100'], ['checkboxes', $T('Vos échantillons', 'Your samples'), 'choix', true, '100', $T("Lin écru\nLin terracotta\nBouclé olive\nVelours gris\nChêne huilé\nNoyer", "Cream linen\nTerracotta linen\nOlive bouclé\nGray velvet\nOiled oak\nWalnut")]],
                    'button' => $T('Recevoir mes échantillons', 'Send my samples'), 'success' => $T('C’est noté ! L’enveloppe part demain.', 'Got it! The envelope leaves tomorrow.')]),
                S::products($theme, ['title' => $T('À choisir en plusieurs couleurs', 'Available in several colors'), 'products' => ['canape', 'fauteuil', 'coussin', 'plaid'], 'cols' => 4, 'ratio' => '4:3']),
            ]];

        $pages[] = ['key' => 'delivery', 'slug' => $u('livraison-et-montage', 'delivery-and-assembly'), 'title' => $T('Livraison et montage', 'Delivery and assembly'),
            'description' => $T('Livraison des meubles sur rendez-vous, montage, reprise de l’ancien et retours sous 60 jours.', 'Furniture delivered by appointment, assembly, old item removal and 60-day returns.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Service', 'Service'), 'title' => $T('Livré, monté, emballage repris', 'Delivered, assembled, packaging removed')]),
                M::table($theme, ['title' => $T('Deux façons de livrer', 'Two ways to deliver'), 'bg' => 'white', 'rows' => [
                    ['', $T('Petits objets', 'Small items'), $T('Meubles', 'Furniture')],
                    [$T('Délai', 'Time'), $T('3 à 5 jours ouvrés', '3 to 5 business days'), $T('2 à 3 semaines, sur rendez-vous', '2 to 3 weeks, by appointment')],
                    [$T('Frais', 'Cost'), $T('6,90 €, offerts dès 90 €', '$6.90, free over $90'), $T('49 €, offerts dès 800 €', '$49, free over $800')],
                    [$T('Étage', 'Upstairs'), $T('Boîte aux lettres ou porte', 'Mailbox or door'), $T('Dans la pièce de votre choix', 'In the room of your choice')],
                    [$T('Montage', 'Assembly'), '—', $T('Compris', 'Included')],
                ]]),
                B::faq($theme, ['title' => $T('Avant le jour J', 'Before the day'), 'bg' => 'light', 'items' => [
                    [$T('Le canapé passera-t-il dans l’escalier ?', 'Will the sofa fit up the stairs?'), $T('Envoyez-nous trois mesures : porte, escalier, palier. Nous vérifions avant l’expédition, et les pieds se démontent.', 'Send us three measurements: door, stairs, landing. We check before shipping, and the legs come off.')],
                    [$T('Reprenez-vous mon ancien meuble ?', 'Will you take my old furniture?'), $T('Oui, pour 30 €. Il est réparé ou donné à une association.', 'Yes, for $30. It is repaired or given to a charity.')],
                    [$T('Et si la couleur ne va pas ?', 'What if the color isn’t right?'), $T('Vous avez 60 jours. Nous venons le reprendre et vous choisissez une autre teinte.', 'You have 60 days. We collect it and you choose another shade.')],
                ]]),
            ]];

        $pages[] = ['key' => 'advice', 'slug' => $u('conseil-deco', 'design-advice'), 'title' => $T('Conseil déco', 'Design advice'),
            'description' => $T('Une décoratrice vous aide à meubler une pièce : plan, palette et liste d’achats.', 'A decorator helps you furnish a room: layout, palette and shopping list.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Conseil déco', 'Design advice'), 'title' => $T('Une pièce pensée avec vous', 'A room planned with you'), 'text' => $T('Vous envoyez des photos et les dimensions. Camille vous rend un plan, une palette et une liste d’achats, avec ou sans nos meubles.', 'You send photos and measurements. Camille comes back with a layout, a palette and a shopping list, with or without our furniture.'), 'photo' => $ph('conseil', 'Décoratrice comparant des échantillons de couleurs', 'Decorator comparing color swatches', 'palette'), 'tone' => 'primary', 'buttons' => [[$T('Prendre rendez-vous', 'Book a session'), '/contact']]]),
                B::pricing($theme, ['title' => $T('Trois formules', 'Three options'), 'bg' => 'white', 'items' => [
                    [$T('Le coup de pouce', 'The nudge'), '0', $T('€', '$'), '', $T('Vingt minutes en visio ou au showroom.', 'Twenty minutes by video or in the showroom.'), [$T('Un avis sur votre projet', 'An opinion on your project'), $T('Trois idées à garder', 'Three ideas to keep')], $T('Réserver', 'Book')],
                    [$T('Une pièce', 'One room'), '120', $T('€', '$'), '', $T('Déduits de votre commande dès 1 000 €.', 'Taken off orders over $1,000.'), [$T('Plan à l’échelle', 'Scaled layout'), $T('Palette et matières', 'Palette and materials'), $T('Liste d’achats', 'Shopping list')], $T('Commencer', 'Start'), true, $T('Le plus choisi', 'Most popular')],
                    [$T('Toute la maison', 'Whole home'), '390', $T('€', '$'), '', $T('Jusqu’à cinq pièces, avec une visite.', 'Up to five rooms, with a home visit.'), [$T('Visite sur place', 'On-site visit'), $T('Plans et palettes', 'Layouts and palettes'), $T('Suivi des livraisons', 'Delivery follow-up')], $T('En parler', 'Let’s talk')],
                ]]),
            ]];

        $pages[] = ['key' => 'showroom', 'slug' => 'showroom', 'title' => 'Showroom',
            'description' => $T('Venez vous asseoir, toucher et comparer : adresse et horaires du showroom.', 'Come sit, touch and compare: showroom address and hours.'),
            'sections' => [
                L::hours($theme, ['photo' => $showroom, 'title' => $T('Asseyez-vous, c’est fait pour', 'Take a seat, that’s what it’s for'), 'hours' => [
                    [$T('Mercredi – vendredi', 'Wednesday – Friday'), $T('11 h – 19 h', '11 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('10 h – 19 h', '10 am – 7 pm'), true], [$T('Dimanche', 'Sunday'), $T('14 h – 18 h', '2 – 6 pm')], [$T('Lundi – mardi', 'Monday – Tuesday'), $T('Sur rendez-vous', 'By appointment')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['car', $T('Parking à deux minutes', 'Parking two minutes away')]], 'buttons' => [[$T('Prendre rendez-vous', 'Book a visit'), '/contact']]]),
                S::products($theme, ['title' => $T('À essayer sur place', 'Try them in store'), 'products' => ['canape', 'fauteuil', 'chaise', 'table-basse'], 'cols' => 4, 'ratio' => '4:3', 'button' => false, 'bg' => 'light']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question sur un meuble, une livraison ou un projet ? Écrivez-nous.', 'A question about furniture, delivery or a project? Write to us.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Parlons de votre intérieur', 'Let’s talk about your home'), 'intro' => $T('Joignez des photos à votre message, c’est toujours plus simple.', 'Send us photos with your message: it always makes things easier.'), 'items' => [
                    ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('idees', 'ideas'), 'title' => $T('Idées', 'Ideas'),
                'categories' => ['amenager' => $T('Aménager', 'Arranging'), 'entretenir' => $T('Entretenir', 'Caring')],
                'posts' => [
                    ['key' => 'petit-salon', 'slug' => $u('agrandir-un-petit-salon', 'making-a-small-living-room-bigger'), 'category' => 'amenager', 'title' => $T('Agrandir un petit salon sans casser un mur', 'Making a small living room bigger without knocking down a wall'), 'excerpt' => $T('Des pieds fins, un grand tapis et moins de meubles contre les murs.', 'Slim legs, a large rug and less furniture against the walls.'),
                        'photo' => $ph('article-salon', 'Petit salon bien aménagé', 'Well-arranged small living room'), 'heading' => $T('Décollez le canapé', 'Pull the sofa forward'),
                        'body' => [$T('Dix centimètres entre le canapé et le mur suffisent à donner de la profondeur. L’œil croit que la pièce continue derrière.', 'Ten centimeters between the sofa and the wall is enough to add depth. The eye thinks the room goes on behind.'), $T('Choisissez des meubles sur pieds : plus on voit de sol, plus la pièce paraît grande.', 'Choose furniture on legs: the more floor you see, the bigger the room looks.'), $T('Et un seul grand tapis plutôt que trois petits, qui découpent l’espace.', 'And one large rug rather than three small ones, which chop up the space.')]],
                    ['key' => 'bois', 'slug' => $u('nourrir-le-bois', 'feeding-wood'), 'category' => 'entretenir', 'title' => $T('Nourrir le bois deux fois par an', 'Oil your wood twice a year'), 'excerpt' => $T('Une heure de travail, et votre table vous survivra.', 'An hour’s work and your table will outlive you.'),
                        'photo' => $ph('article-bois', 'Main huilant un plateau en bois', 'Hand oiling a wooden tabletop', 'hammer'), 'quote' => $T('« Une tache sur une table, c’est un dîner dont on se souvient. »', '“A stain on a table is a dinner you remember.”'),
                        'body' => [$T('Dépoussiérez, poncez très légèrement dans le sens des fibres, puis passez une huile dure au chiffon.', 'Dust, sand very lightly along the grain, then apply hard oil with a cloth.'), $T('Attendez vingt minutes et essuyez tout l’excédent. C’est l’étape que l’on oublie, et celle qui évite de coller.', 'Wait twenty minutes and wipe off all the excess. It’s the step people forget, and the one that prevents stickiness.'), $T('Laissez sécher une nuit. Recommencez au printemps et à l’automne.', 'Leave overnight to dry. Repeat in spring and fall.')]],
                    ['key' => 'lumiere', 'slug' => $u('trois-lampes-par-piece', 'three-lamps-per-room'), 'category' => 'amenager', 'title' => $T('La règle des trois lampes', 'The three-lamp rule'), 'excerpt' => $T('Pourquoi un plafonnier seul rend une pièce triste.', 'Why a single ceiling light makes a room gloomy.'),
                        'photo' => $ph('article-lampe', 'Lampes allumées dans un salon le soir', 'Lamps lit in a living room in the evening', 'lamp'), 'heading' => $T('Haut, milieu, bas', 'High, middle, low'),
                        'body' => [$T('Une lumière pour circuler, une pour lire, une pour l’ambiance. À trois hauteurs différentes, la pièce prend du relief.', 'One light to move around, one to read by, one for mood. At three heights, a room gains depth.'), $T('Prenez des ampoules chaudes, autour de 2 700 kelvins, et évitez de mélanger les teintes.', 'Choose warm bulbs, around 2,700 kelvins, and don’t mix tones.'), $T('Le soir, éteignez le plafonnier : vous verrez la différence tout de suite.', 'In the evening, turn off the ceiling light: you’ll see the difference at once.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Boutique', 'Shop'), 'url' => $all], ['label' => $T('Salon', 'Living room'), 'url' => S::url('salon')], ['label' => $T('Ambiances', 'Rooms'), 'url' => $rooms],
                    ['label' => $T('Artisans', 'Makers'), 'url' => $makers], ['label' => $T('Conseil déco', 'Design advice'), 'url' => $u('/conseil-deco', '/design-advice')],
                ],
                'announcement' => [$T('Échantillons gratuits', 'Free samples'), $T('cinq tissus et bois à toucher chez vous.', 'five fabrics and woods to touch at home.'), $T('Choisir les miens', 'Pick mine'), $samples],
                'cta_label' => $T('Voir la boutique', 'Visit the shop'), 'cta_url' => $all,
                'footer_text' => $T('Meubles et objets faits par dix-sept ateliers, livrés jusque dans la pièce.', 'Furniture and homeware from seventeen workshops, delivered right into the room.'),
                'footer_links' => [
                    ['label' => $T('Échantillons', 'Samples'), 'url' => $samples], ['label' => $T('Livraison et montage', 'Delivery and assembly'), 'url' => $delivery], ['label' => 'Showroom', 'url' => '/showroom'],
                    ['label' => $T('Idées', 'Ideas'), 'url' => $u('/idees', '/ideas')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
