<?php

/*
 * Pack « Mode » (secteur Boutiques en ligne) : 8 pages, en français et en
 * anglais, et une boutique de démonstration (12 vêtements et accessoires,
 * 4 rayons). Esprit magazine de mode : photo plein écran, titres fins, produits
 * en portrait sans cadre, silhouette à acheter pièce par pièce. Les textes sont
 * des exemples réalistes à personnaliser. Les liens internes sont écrits avec
 * les adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\MediaBlocks as M;
use App\Templates\ShopBlocks as S;
use App\Templates\StructureBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Boutiques en ligne', 'en' => 'Online stores'],
        'icon' => 'shopping-bag',
        'keywords' => ['boutique en ligne', 'e-commerce', 'vente en ligne', 'magasin', 'mode', 'vêtements', 'prêt-à-porter', 'accessoires', 'créateur', 'cosmétiques', 'épicerie', 'high-tech', 'décoration', 'bijoux', 'online store', 'online shop', 'ecommerce', 'fashion', 'clothing', 'accessories', 'cosmetics', 'grocery', 'electronics', 'home decor', 'jewelry'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T; // adresses des pages
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'shirt') => ['boutique-mode-'.$slot, $icon, $T($fr, $en)];
        $size = $T('Taille', 'Size');
        $sizes = ['XS', 'S', 'M', 'L', 'XL'];

        $shop = S::shop($theme, $lang, [
            'prefix' => 'MOD', 'ratio' => '3:4',
            'categories' => [
                'robes' => [$T('Robes', 'Dresses'), $T('Des coupes fluides, du matin au soir.', 'Fluid cuts, from morning to evening.'), $ph('rayon-robes', 'Femme en robe longue fluide marchant au soleil', 'Woman in a flowing long dress walking in the sun')],
                'mailles' => [$T('Mailles et chemises', 'Knits and shirts'), $T('Laine douce, coton épais, lin lavé.', 'Soft wool, heavy cotton, washed linen.'), $ph('rayon-mailles', 'Pulls en laine pliés et empilés dans des tons naturels', 'Folded wool sweaters stacked in natural tones')],
                'manteaux' => [$T('Manteaux et vestes', 'Coats and jackets'), $T('Les pièces que l’on garde dix ans.', 'The pieces you keep for ten years.'), $ph('rayon-manteaux', 'Femme portant un long manteau beige dans la rue', 'Woman wearing a long beige coat in the street')],
                'accessoires' => [$T('Accessoires', 'Accessories'), $T('Cuir, soie et paille, pour finir une tenue.', 'Leather, silk and straw to finish an outfit.'), $ph('rayon-accessoires', 'Sac en cuir, ceinture et lunettes de soleil posés sur un fond clair', 'Leather bag, belt and sunglasses on a light background')],
            ],
            'products' => [
                'foulard' => [$T('Foulard en soie Rive', 'Rive silk scarf'), 'accessoires', 45, $T("Carré de soie 70 × 70 cm, bords roulottés à la main.\nÀ nouer au cou, dans les cheveux ou à l’anse d’un sac.", "70 × 70 cm silk square with hand-rolled edges.\nTie it around your neck, in your hair or on a bag handle."), $ph('produit-foulard', 'Foulard en soie à motifs noué autour du cou', 'Patterned silk scarf tied around the neck')],
                'chapeau' => [$T('Chapeau de paille Dune', 'Dune straw hat'), 'accessoires', 39, $T("Paille naturelle tressée, ruban amovible.\nBord de 8 cm, protège bien du soleil.", "Natural woven straw with a removable ribbon.\n8 cm brim for real sun protection."), $ph('produit-chapeau', 'Chapeau de paille à large bord avec un ruban', 'Wide-brimmed straw hat with a ribbon')],
                'ceinture' => [$T('Ceinture en cuir Trait', 'Trait leather belt'), 'accessoires', 49, $T("Cuir pleine fleur à tannage végétal, boucle en laiton.\nLargeur 2,5 cm.", "Vegetable-tanned full-grain leather with a brass buckle.\n2.5 cm wide."), $ph('produit-ceinture', 'Ceinture en cuir marron enroulée avec une boucle en laiton', 'Rolled brown leather belt with a brass buckle'), ['options' => [$T('Longueur', 'Length') => ['80 cm', '90 cm', '100 cm']]]],
                'sac' => [$T('Sac Arche en cuir', 'Arche leather bag'), 'accessoires', 189, $T("Cuir grainé souple, deux anses et une bandoulière.\nPoche intérieure zippée, tient un ordinateur de 13 pouces.", "Soft grained leather with two handles and a shoulder strap.\nZipped inner pocket, fits a 13-inch laptop."), $ph('produit-sac', 'Sac à main en cuir marron posé sur un fond neutre', 'Brown leather handbag on a neutral background'), ['featured' => true, 'gallery' => [$ph('produit-sac-porte', 'Femme portant un sac en cuir à l’épaule', 'Woman carrying a leather bag on her shoulder')]]],
                'veste' => [$T('Veste en jean Atelier', 'Atelier denim jacket'), 'manteaux', 119, $T("Denim de coton biologique 13 oz, coupe droite.\nBoutons en métal, deux poches poitrine.", "13 oz organic cotton denim, straight fit.\nMetal buttons, two chest pockets."), $ph('produit-veste', 'Veste en jean bleue portée par une jeune femme', 'Blue denim jacket worn by a young woman'), ['options' => [$size => $sizes]]],
                'trench' => [$T('Trench Averse', 'Averse trench coat'), 'manteaux', 229, $T("Gabardine de coton déperlante, ceinture à nouer.\nDoublure à rayures, longueur sous le genou.", "Water-repellent cotton gabardine with a tie belt.\nStriped lining, below-the-knee length."), $ph('produit-trench', 'Femme en trench beige ceinturé', 'Woman in a belted beige trench coat'), ['compare' => 279, 'options' => [$size => $sizes]]],
                'manteau' => [$T('Manteau en laine Brume', 'Brume wool coat'), 'manteaux', 289, $T("Laine et cachemire, coupe ample à double boutonnage.\nDoublé jusqu’aux manches, deux grandes poches.", "Wool and cashmere, relaxed double-breasted cut.\nLined through the sleeves, two large pockets."), $ph('produit-manteau', 'Femme en manteau de laine gris dans une rue d’hiver', 'Woman in a gray wool coat on a winter street'), ['featured' => true, 'options' => [$size => $sizes]]],
                'pull' => [$T('Pull en laine Grège', 'Grège wool sweater'), 'mailles', 98, $T("Grosse maille en laine mérinos, col rond.\nTricoté en une seule pièce, sans couture sous les bras.", "Chunky merino knit with a round neck.\nKnitted in one piece, no underarm seam."), $ph('produit-pull', 'Femme portant un gros pull en laine écru', 'Woman wearing a chunky off-white wool sweater'), ['featured' => true, 'options' => [$size => $sizes]]],
                'chemise' => [$T('Chemise en lin Claire', 'Claire linen shirt'), 'mailles', 79, $T("Lin lavé, coupe droite et épaules tombantes.\nS’adoucit à chaque lavage.", "Washed linen, straight cut with dropped shoulders.\nGets softer with every wash."), $ph('produit-chemise', 'Chemise blanche en lin suspendue à un cintre', 'White linen shirt on a hanger'), ['options' => [$size => $sizes]]],
                'robe-longue' => [$T('Robe longue Solène', 'Solène maxi dress'), 'robes', 149, $T("Viscose fluide, taille marquée et manches courtes.\nDeux poches dans les coutures.", "Fluid viscose with a defined waist and short sleeves.\nTwo in-seam pockets."), $ph('produit-robe-longue', 'Femme en robe longue légère dans un champ', 'Woman in a light maxi dress in a field'), ['featured' => true, 'options' => [$size => $sizes], 'gallery' => [$ph('produit-robe-detail', 'Détail du tissu fluide d’une robe en mouvement', 'Close-up of flowing dress fabric in motion')]]],
                'robe-noire' => [$T('Petite robe noire Soir', 'Soir little black dress'), 'robes', 129, $T("Crêpe stretch, col carré, longueur genou.\nSe porte avec des baskets ou des talons.", "Stretch crepe, square neck, knee length.\nWorks with sneakers or heels."), $ph('produit-robe-noire', 'Femme en robe noire élégante sur fond clair', 'Woman in an elegant black dress on a light background'), ['options' => [$size => $sizes]]],
                'robe-imprimee' => [$T('Robe imprimée Jardin', 'Jardin printed dress'), 'robes', 109, $T("Coton léger à fleurs, encolure en V et jupe volantée.\nEntièrement doublée.", "Light floral cotton with a V-neck and ruffled skirt.\nFully lined."), $ph('produit-robe-imprimee', 'Femme en robe à fleurs dans un jardin', 'Woman in a floral dress in a garden'), ['compare' => 139, 'options' => [$size => $sizes]]],
            ],
            'delivery' => [
                [$T('Livraison à domicile', 'Home delivery'), 6.9, 120, $T('2 à 4 jours ouvrés', '2 to 4 business days')],
                [$T('Livraison express', 'Express delivery'), 14.9, 0, $T('Le lendemain avant 13 h', 'Next day before 1 pm')],
            ],
            'pickup' => [$T('Boutique du centre', 'Downtown store'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $lookbook = $u('/lookbook', '/lookbook');
        $brand = $u('/la-marque', '/our-brand');
        $sizesPage = $u('/guide-des-tailles', '/size-guide');
        $delivery = $u('/livraison-et-retours', '/shipping-and-returns');
        $journal = $u('/journal', '/journal');
        $atelier = $ph('atelier', 'Couturière travaillant à la machine dans un atelier lumineux', 'Seamstress working at a sewing machine in a bright workshop', 'scissors');
        $silhouette = $ph('silhouette', 'Femme en tenue complète avec manteau, pull et sac, de plain-pied', 'Full-length view of a woman wearing a coat, sweater and bag');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Boutique de mode en ligne : robes, mailles, manteaux et accessoires en petites séries, matières naturelles, retours offerts.', 'Online fashion store: dresses, knits, coats and accessories in small batches, natural fabrics, free returns.'),
            'sections' => [
                S::heroCover($theme, [
                    'photo' => $ph('accueil', 'Femme en chapeau et long manteau ouvert, photographiée dans la rue', 'Woman in a hat and long open coat photographed in the street'),
                    'eyebrow' => $T('Automne – hiver', 'Fall – winter'), 'title' => $T('La nouvelle saison', 'The new season'), 'size' => 104, 'weight' => '400', 'overlay' => 36,
                    'text' => $T('Des pièces dessinées pour durer, coupées en petites séries dans des matières naturelles.', 'Pieces designed to last, cut in small batches from natural fabrics.'),
                    'buttons' => [[$T('Découvrir la collection', 'Shop the collection'), $all, 'light'], [$T('Voir le lookbook', 'See the lookbook'), $lookbook]],
                ]),
                S::products($theme, ['title' => $T('Les pièces du moment', 'Right now'), 'more' => [$T('Toute la boutique', 'Shop all'), $all], 'products' => ['manteau', 'robe-longue', 'pull', 'sac'], 'cols' => 4, 'ratio' => '3:4', 'button' => false, 'gap' => 20]),
                L::marquee($theme, ['items' => [$T('Laine mérinos', 'Merino wool'), $T('Lin lavé', 'Washed linen'), $T('Soie', 'Silk'), $T('Coton biologique', 'Organic cotton'), $T('Cuir végétal', 'Vegetable-tanned leather')], 'tone' => 'light', 'style' => 'outline', 'size' => 64]),
                S::look($theme, [
                    'photo' => $silhouette, 'bg' => 'white', 'ratio' => '3:4',
                    'eyebrow' => $T('La silhouette', 'Get the look'), 'title' => $T('Une tenue, quatre pièces', 'One outfit, four pieces'),
                    'intro' => $T('Touchez les points de la photo, puis composez la vôtre.', 'Tap the dots in the photo, then build your own.'),
                    'spots' => [[39, 33, $T('Foulard en soie Rive', 'Rive silk scarf'), $T('45 €', '$45')], [34, 62, $T('Manteau en laine Brume', 'Brume wool coat'), $T('289 €', '$289')], [50, 80, $T('Sac Arche en cuir', 'Arche leather bag'), $T('189 €', '$189')]],
                    'products' => ['manteau', 'pull', 'sac', 'foulard'], 'button' => false,
                ]),
                S::categories($theme, ['title' => $T('Par rayon', 'Shop by category'), 'cols' => 4, 'ratio' => '3:4', 'gap' => 12, 'bg' => 'light']),
                L::statement($theme, ['eyebrow' => $T('Notre idée de la mode', 'Our idea of fashion'), 'before' => $T('Acheter moins souvent,', 'Buy less often,'), 'highlight' => $T('choisir mieux', 'choose better'), 'after' => $T('et porter longtemps.', 'and wear it for years.'),
                    'text' => $T('Chaque modèle est produit en petite série, dans des ateliers que nous visitons, puis réparé gratuitement pendant deux ans.', 'Every style is made in small batches, in workshops we visit, then repaired free of charge for two years.'), 'buttons' => [[$T('Découvrir la marque', 'Meet the brand'), $brand]]]),
                S::perks($theme, ['items' => [
                    ['truck', $T('Livraison offerte', 'Free delivery'), $T('Dès 120 € d’achat', 'On orders over $120')],
                    ['refresh-cw', $T('Retours sous 30 jours', '30-day returns'), $T('Étiquette prépayée', 'Prepaid label')],
                    ['scissors', $T('Réparations', 'Repairs'), $T('Gratuites pendant 2 ans', 'Free for 2 years')],
                    ['lock', $T('Paiement sécurisé', 'Secure payment'), $T('Carte ou paiement mobile', 'Card or mobile payment')],
                ]]),
            ]];

        $pages[] = ['key' => 'lookbook', 'slug' => 'lookbook', 'title' => 'Lookbook',
            'description' => $T('Le lookbook de la saison : silhouettes, matières et pièces à associer.', 'This season’s lookbook: outfits, fabrics and pieces to combine.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Automne – hiver', 'Fall – winter'), 'title' => $T('Le lookbook', 'The lookbook'), 'intro' => $T('Trois ambiances, douze pièces, et mille façons de les porter.', 'Three moods, twelve pieces and a thousand ways to wear them.')]),
                S::editorial($theme, ['position' => 'left', 'photo' => $ph('look-ville', 'Femme en manteau marchant dans une rue de ville', 'Woman in a coat walking down a city street'), 'eyebrow' => '01', 'title' => $T('En ville', 'In the city'), 'text' => $T('Des volumes amples et des couleurs sourdes.', 'Relaxed volumes and muted colors.'), 'products' => ['manteau', 'trench', 'veste', 'sac'], 'ratio' => '3:4', 'button' => false]),
                S::editorial($theme, ['photo' => $ph('look-campagne', 'Femme en robe dans un paysage de campagne au coucher du soleil', 'Woman in a dress in a rural landscape at sunset'), 'eyebrow' => '02', 'title' => $T('À la campagne', 'In the country'), 'text' => $T('Du lin, des fleurs et un chapeau de paille.', 'Linen, flowers and a straw hat.'), 'products' => ['robe-imprimee', 'robe-longue', 'chemise', 'chapeau'], 'ratio' => '3:4', 'button' => false, 'reverse' => true, 'bg' => 'light']),
                S::editorial($theme, ['photo' => $ph('look-soir', 'Femme en tenue de soirée noire dans une lumière tamisée', 'Woman in black evening wear in dim light'), 'eyebrow' => '03', 'title' => $T('Le soir', 'After dark'), 'text' => $T('Une seule pièce suffit.', 'One piece is all it takes.'), 'products' => ['robe-noire', 'foulard', 'ceinture', 'sac'], 'ratio' => '3:4', 'button' => false]),
            ]];

        $pages[] = ['key' => 'brand', 'slug' => $u('la-marque', 'our-brand'), 'title' => $T('La marque', 'Our brand'),
            'description' => $T('Notre histoire, nos ateliers et nos matières : une marque de mode indépendante en petites séries.', 'Our story, workshops and fabrics: an independent fashion brand working in small batches.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('La marque', 'Our brand'), 'title' => $T('Née d’une machine à coudre', 'Born from a sewing machine'), 'text' => $T('Nous avons commencé par retoucher les vêtements de nos amis. Aujourd’hui, nous dessinons une petite collection par saison, et nous connaissons le prénom de celles et ceux qui la cousent.', 'We started by altering our friends’ clothes. Today we design one small collection a season, and we know the first names of the people who sew it.'), 'photo' => $atelier, 'tone' => 'light', 'buttons' => [[$T('Voir la collection', 'See the collection'), $all]]]),
                L::numbered($theme, ['title' => $T('Ce que nous ne négocions pas', 'What we won’t compromise on'), 'items' => [
                    [$T('Des matières naturelles', 'Natural fabrics'), $T('Laine, lin, soie, coton biologique. Le polyester n’entre que dans les fils de couture, pour la solidité.', 'Wool, linen, silk, organic cotton. Polyester is only used in sewing thread, for strength.')],
                    [$T('De petites séries', 'Small batches'), $T('Entre 80 et 200 exemplaires par modèle. Quand c’est épuisé, nous ouvrons une liste d’attente.', 'Between 80 and 200 pieces per style. When one sells out, we open a waiting list.')],
                    [$T('Des ateliers visités', 'Workshops we visit'), $T('Nous travaillons avec quatre ateliers, vus au moins deux fois par an.', 'We work with four workshops, each visited at least twice a year.')],
                    [$T('La réparation comprise', 'Repairs included'), $T('Un bouton, un ourlet, une couture : renvoyez la pièce, nous la réparons pendant deux ans.', 'A button, a hem, a seam: send the piece back and we will repair it for two years.')],
                ]]),
                L::masonry($theme, ['cols' => 4, 'title' => $T('Dans l’atelier', 'In the workshop'), 'bg' => 'light', 'photos' => [
                    [...$ph('galerie-tissus', 'Rouleaux de tissus naturels rangés sur une étagère', 'Rolls of natural fabric on a shelf', 'layers'), $T('Matières', 'Fabrics')],
                    [...$ph('galerie-patron', 'Mains traçant un patron à la craie sur du tissu', 'Hands tracing a pattern in chalk on fabric', 'scissors'), $T('Coupe', 'Cutting')],
                    [...$ph('galerie-fils', 'Bobines de fil de couleur alignées', 'Colorful spools of thread in a row', 'palette'), $T('Matières', 'Fabrics')],
                    [...$ph('galerie-portant', 'Vêtements suspendus à un portant dans un showroom', 'Clothes hanging on a rack in a showroom'), 'Showroom'],
                ]]),
            ]];

        $pages[] = ['key' => 'sizes', 'slug' => $u('guide-des-tailles', 'size-guide'), 'title' => $T('Guide des tailles', 'Size guide'),
            'description' => $T('Tableau des tailles, conseils pour prendre vos mesures et coupes de nos vêtements.', 'Size chart, measuring tips and how our clothes fit.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Conseils', 'Advice'), 'title' => $T('Guide des tailles', 'Size guide'), 'intro' => $T('Un mètre ruban, trois mesures, et vous commandez sans hésiter.', 'A tape measure, three numbers, and you can order with confidence.')]),
                M::table($theme, ['title' => $T('Nos mesures', 'Our measurements'), 'bg' => 'white', 'rows' => [
                    [$size, $T('Tour de poitrine', 'Bust'), $T('Tour de taille', 'Waist'), $T('Tour de hanches', 'Hips')],
                    ['XS', '80 – 83 cm', '60 – 63 cm', '86 – 89 cm'], ['S', '84 – 88 cm', '64 – 68 cm', '90 – 94 cm'], ['M', '89 – 93 cm', '69 – 73 cm', '95 – 99 cm'], ['L', '94 – 99 cm', '74 – 79 cm', '100 – 105 cm'], ['XL', '100 – 106 cm', '80 – 86 cm', '106 – 112 cm'],
                ], 'note' => $T('Mesures du corps, pas du vêtement. Entre deux tailles, prenez la plus grande pour les manteaux.', 'Body measurements, not garment measurements. Between sizes, size up for coats.')]),
                B::steps($theme, ['title' => $T('Prendre ses mesures', 'How to measure'), 'bg' => 'light', 'items' => [
                    [$T('Poitrine', 'Bust'), $T('Passez le mètre à l’endroit le plus fort, bien à l’horizontale.', 'Measure around the fullest part, keeping the tape level.')],
                    [$T('Taille', 'Waist'), $T('Au creux, juste au-dessus du nombril, sans serrer.', 'At the narrowest point, just above the navel, without pulling tight.')],
                    [$T('Hanches', 'Hips'), $T('Pieds joints, à l’endroit le plus large.', 'Feet together, around the widest part.')],
                ]]),
                B::cta($theme, ['title' => $T('Un doute sur une coupe ?', 'Not sure about a fit?'), 'text' => $T('Donnez-nous vos mesures : nous vous répondons dans la journée.', 'Send us your measurements and we will reply the same day.'), 'buttons' => [[$T('Nous écrire', 'Write to us'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'delivery', 'slug' => $u('livraison-et-retours', 'shipping-and-returns'), 'title' => $T('Livraison et retours', 'Shipping and returns'),
            'description' => $T('Délais et frais de livraison, retrait en boutique, retours et échanges sous 30 jours.', 'Delivery times and costs, in-store pickup, 30-day returns and exchanges.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Service client', 'Customer care'), 'title' => $T('Livraison et retours', 'Shipping and returns'), 'intro' => $T('Commandé avant midi, expédié le jour même.', 'Ordered before noon, shipped the same day.')]),
                M::table($theme, ['title' => $T('Modes de livraison', 'Delivery options'), 'bg' => 'white', 'rows' => [
                    [$T('Mode', 'Option'), $T('Délai', 'Time'), $T('Frais', 'Cost')],
                    [$T('À domicile', 'Home delivery'), $T('2 à 4 jours ouvrés', '2 to 4 business days'), $T('6,90 €, offerte dès 120 €', '$6.90, free over $120')],
                    ['Express', $T('Le lendemain avant 13 h', 'Next day before 1 pm'), $T('14,90 €', '$14.90')],
                    [$T('Retrait en boutique', 'In-store pickup'), $T('Sous 2 heures', 'Within 2 hours'), $T('Gratuit', 'Free')],
                ]]),
                L::tabs($theme, ['align' => 'center', 'title' => $T('Retours et échanges', 'Returns and exchanges'), 'bg' => 'light', 'items' => [
                    [$T('Retourner', 'Return'), '<p>'.e($T('Vous avez 30 jours pour changer d’avis. La pièce doit être non portée, avec ses étiquettes. Collez l’étiquette prépayée sur le colis et déposez-le au point relais.', 'You have 30 days to change your mind. The piece must be unworn, with its tags. Stick the prepaid label on the parcel and drop it off.')).'</p>'],
                    [$T('Échanger', 'Exchange'), '<p>'.e($T('Demandez une autre taille par message : nous la réservons et l’envoyons dès que votre colis est en route.', 'Ask for another size by message: we set it aside and ship it as soon as your parcel is on its way.')).'</p>'],
                    [$T('Être remboursé', 'Get refunded'), '<p>'.e($T('Le remboursement part sous cinq jours après réception, sur le moyen de paiement utilisé.', 'Refunds are issued within five days of receipt, to your original payment method.')).'</p>'],
                ]]),
            ]];

        $pages[] = ['key' => 'faq', 'slug' => 'faq', 'title' => $T('Questions fréquentes', 'FAQ'),
            'description' => $T('Commande, paiement, tailles, entretien : les réponses aux questions les plus posées.', 'Orders, payment, sizing and care: answers to the most common questions.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => 'FAQ', 'title' => $T('Vos questions, nos réponses', 'Your questions, answered')]),
                L::faqSearch($theme, ['items' => [
                    [$T('Comment suivre ma commande ?', 'How do I track my order?'), $T('Après l’achat, une page de suivi vous est propre : gardez son lien. Elle indique chaque étape, de la préparation à l’expédition.', 'After checkout you get your own tracking page: keep the link. It shows every step, from preparation to shipping.')],
                    [$T('Quels moyens de paiement acceptez-vous ?', 'Which payment methods do you accept?'), $T('La carte bancaire, le paiement mobile, le virement, et le paiement au retrait en boutique.', 'Cards, mobile payment, bank transfer, and payment on pickup in store.')],
                    [$T('Une pièce épuisée va-t-elle revenir ?', 'Will a sold-out piece come back?'), $T('Souvent, oui. Écrivez-nous le nom du modèle et votre taille : nous vous prévenons avant la remise en vente.', 'Often, yes. Send us the style name and your size and we will let you know before it is back.')],
                    [$T('Comment laver la laine ?', 'How do I wash wool?'), $T('À la main ou en programme laine à froid, sans essorage fort. Séchez à plat, loin d’un radiateur.', 'By hand or on a cold wool cycle, without a hard spin. Dry flat, away from radiators.')],
                    [$T('Livrez-vous à l’étranger ?', 'Do you ship abroad?'), $T('Oui, dans la plupart des pays. Les frais et délais s’affichent avant le paiement.', 'Yes, to most countries. Costs and times are shown before payment.')],
                ]]),
            ]];

        $pages[] = ['key' => 'stores', 'slug' => $u('nos-boutiques', 'our-stores'), 'title' => $T('Nos boutiques', 'Our stores'),
            'description' => $T('Adresse, horaires et services de notre boutique : essayage, retrait et retouches.', 'Address, hours and services at our store: fitting, pickup and alterations.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('En vrai', 'In person'), 'title' => $T('Venez essayer', 'Come and try things on')]),
                L::hours($theme, ['photo' => $ph('boutique', 'Intérieur d’une boutique de vêtements lumineuse avec portants et miroir', 'Interior of a bright clothing store with racks and a mirror', 'store'), 'title' => $T('Boutique du centre', 'Downtown store'), 'hours' => [
                    [$T('Lundi', 'Monday'), $T('Fermé', 'Closed')], [$T('Mardi – vendredi', 'Tuesday – Friday'), $T('10 h 30 – 19 h', '10:30 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('10 h – 19 h 30', '10 am – 7:30 pm'), true], [$T('Dimanche', 'Sunday'), $T('14 h – 18 h', '2 pm – 6 pm')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                B::pillars($theme, ['title' => $T('Sur place', 'In store'), 'bg' => 'light', 'items' => [
                    ['package', $T('Retrait en 2 heures', '2-hour pickup'), $T('Commandez en ligne, essayez en cabine, repartez avec ce qui vous va.', 'Order online, try it on, leave with what fits.')],
                    ['scissors', $T('Retouches', 'Alterations'), $T('Ourlets et cintrages faits en trois jours par notre couturière.', 'Hems and fittings done in three days by our seamstress.')],
                    ['recycle', $T('Seconde vie', 'Second life'), $T('Rapportez une pièce de la marque : elle est reprise en bon d’achat.', 'Bring back one of our pieces and get store credit.')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question sur une commande, une taille ou un retour ? Écrivez-nous.', 'A question about an order, a size or a return? Write to us.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Une personne vous répond', 'A real person will reply'), 'intro' => $T('Du lundi au samedi, le plus souvent dans la journée.', 'Monday to Saturday, usually the same day.'), 'items' => [
                    ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => 'journal', 'title' => 'Journal',
                'categories' => ['style' => 'Style', 'matieres' => $T('Matières', 'Fabrics')],
                'posts' => [
                    ['key' => 'manteau', 'slug' => $u('choisir-son-manteau', 'choosing-a-coat'), 'category' => 'style', 'title' => $T('Choisir un manteau pour dix hivers', 'Choosing a coat for ten winters'), 'excerpt' => $T('Épaules, longueur, composition : les trois points à regarder avant d’acheter.', 'Shoulders, length, fabric: three things to check before you buy.'),
                        'photo' => $ph('article-manteau', 'Manteaux en laine suspendus sur un portant', 'Wool coats hanging on a rack'), 'heading' => $T('Commencez par les épaules', 'Start with the shoulders'),
                        'body' => [$T('La couture doit tomber au bord de l’épaule, même avec un gros pull dessous. C’est le seul endroit difficile à retoucher.', 'The seam should sit at the edge of your shoulder, even over a thick sweater. It is the one thing that is hard to alter.'), $T('Pour la chaleur, cherchez au moins 70 % de laine. Un peu de polyamide renforce les coudes et les poches.', 'For warmth, look for at least 70% wool. A little nylon strengthens elbows and pockets.'), $T('Enfin, une couleur que vous portez déjà : un manteau se met tous les jours, il doit aller avec tout.', 'Finally, pick a color you already wear: a coat is worn every day and has to go with everything.')]],
                    ['key' => 'lin', 'slug' => $u('le-lin-se-froisse', 'linen-wrinkles'), 'category' => 'matieres', 'title' => $T('Oui, le lin se froisse (et c’est très bien)', 'Yes, linen wrinkles (and that’s fine)'), 'excerpt' => $T('Pourquoi nous l’aimons, et comment en prendre soin sans y passer ses dimanches.', 'Why we love it, and how to care for it without losing your Sundays.'),
                        'photo' => $ph('article-lin', 'Tissu de lin froissé de couleur naturelle en gros plan', 'Close-up of wrinkled natural linen fabric', 'layers'), 'quote' => $T('« Un vêtement en lin est à son meilleur au bout de vingt lavages. »', '“A linen garment is at its best after twenty washes.”'),
                        'body' => [$T('Le lin pousse avec peu d’eau et absorbe l’humidité mieux que le coton : il est frais l’été et sèche vite.', 'Flax grows with little water and absorbs moisture better than cotton: it is cool in summer and dries quickly.'), $T('Lavez-le à 30 degrés, secouez-le encore humide et suspendez-le. La plupart des plis disparaissent seuls.', 'Wash it at 30 degrees, shake it out while damp and hang it up. Most wrinkles drop out on their own.'), $T('Si vous tenez au fer, passez-le quand le tissu est encore humide, sur l’envers.', 'If you insist on ironing, do it while the fabric is still damp, inside out.')]],
                    ['key' => 'capsule', 'slug' => $u('garde-robe-en-douze-pieces', 'twelve-piece-wardrobe'), 'category' => 'style', 'title' => $T('Une garde-robe en douze pièces', 'A twelve-piece wardrobe'), 'excerpt' => $T('La liste courte qui permet de s’habiller en cinq minutes, toute l’année.', 'The short list that gets you dressed in five minutes, all year round.'),
                        'photo' => $ph('article-capsule', 'Petite garde-robe minimaliste de vêtements neutres sur cintres', 'Small minimalist wardrobe of neutral clothes on hangers'), 'heading' => $T('Trois couleurs, pas plus', 'Three colors, no more'),
                        'body' => [$T('Choisissez deux couleurs neutres et une couleur que vous aimez. Tout s’associe, et la valise se fait toute seule.', 'Pick two neutrals and one color you love. Everything matches, and packing takes care of itself.'), $T('Deux manteaux, deux mailles, trois hauts, deux bas, une robe, deux paires de chaussures : c’est la base.', 'Two coats, two knits, three tops, two bottoms, one dress, two pairs of shoes: that is the base.'), $T('Le reste, ce sont les accessoires. Un foulard change une tenue pour le prix d’un déjeuner.', 'The rest is accessories. A scarf changes an outfit for the price of a lunch.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Boutique', 'Shop'), 'url' => $all], ['label' => $T('Robes', 'Dresses'), 'url' => S::url('robes')], ['label' => $T('Manteaux', 'Coats'), 'url' => S::url('manteaux')],
                    ['label' => 'Lookbook', 'url' => $lookbook], ['label' => $T('La marque', 'Our brand'), 'url' => $brand],
                ],
                'cta_label' => $T('Voir la boutique', 'Visit the shop'), 'cta_url' => $all,
                'footer_text' => $T('Vêtements et accessoires en petites séries, dans des matières naturelles, réparés gratuitement pendant deux ans.', 'Clothing and accessories in small batches and natural fabrics, repaired free for two years.'),
                'footer_links' => [
                    ['label' => $T('Guide des tailles', 'Size guide'), 'url' => $sizesPage], ['label' => $T('Livraison et retours', 'Shipping and returns'), 'url' => $delivery], ['label' => 'FAQ', 'url' => '/faq'],
                    ['label' => 'Journal', 'url' => $journal], ['label' => $T('Nos boutiques', 'Our stores'), 'url' => $u('/nos-boutiques', '/our-stores')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
