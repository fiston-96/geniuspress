<?php

/*
 * Pack « Habits et souliers » (secteur Boutiques en ligne) : 8 pages, en français et en
 * anglais, et une boutique de démonstration (18 articles, 6 rayons, tailles et pointures).
 * Esprit magasin de quartier haut en couleur, pour toute la famille : titre géant, bandeau
 * de photos, souliers et vêtements côte à côte, guide des pointures, cordonnerie, échanges.
 * Les textes sont des exemples réalistes à personnaliser. Les liens internes sont écrits
 * avec les adresses de la langue de la page, sans préfixe.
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
        'keywords' => ['chaussures', 'souliers', 'baskets', 'habits', 'vêtements', 'prêt-à-porter', 'enfants', 'sandales', 'cordonnerie', 'shoes', 'sneakers', 'clothes', 'apparel', 'kids'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'shirt') => ['boutique-chaussures-'.$slot, $icon, $T($fr, $en)];
        $size = $T('Taille', 'Size');
        $shoe = $T('Pointure', 'Shoe size');
        // Pointures européennes en français, américaines en anglais.
        $women = $lang === 'fr' ? ['36', '37', '38', '39', '40', '41'] : ['6', '6.5', '7.5', '8.5', '9', '10'];
        $men = $lang === 'fr' ? ['40', '41', '42', '43', '44', '45'] : ['7', '8', '8.5', '9.5', '10.5', '11.5'];
        $kids = $lang === 'fr' ? ['28', '30', '32', '34'] : ['11K', '12.5K', '1Y', '2.5Y'];
        $fit = ['S', 'M', 'L', 'XL'];

        $shop = S::shop($theme, $lang, [
            'prefix' => 'HAB', 'ratio' => '1:1',
            'categories' => [
                'baskets' => [$T('Baskets', 'Sneakers'), $T('Pour marcher, courir et sortir.', 'For walking, running and going out.'), $ph('rayon-baskets', 'Paire de baskets colorées', 'Colorful pair of sneakers')],
                'souliers' => [$T('Souliers', 'Shoes'), $T('Cuir, talons et sandales.', 'Leather, heels and sandals.'), $ph('rayon-souliers', 'Souliers en cuir alignés', 'Leather shoes lined up')],
                'femme' => [$T('Femme', 'Women'), $T('Robes, jeans et hauts.', 'Dresses, jeans and tops.'), $ph('rayon-femme', 'Femme souriante en tenue de ville', 'Smiling woman in city clothes')],
                'homme' => [$T('Homme', 'Men'), $T('Chemises, vestes et pantalons.', 'Shirts, jackets and pants.'), $ph('rayon-homme', 'Homme en chemise dans la rue', 'Man in a shirt on the street')],
                'enfant' => [$T('Enfant', 'Kids'), $T('Solide, lavable, de 3 à 12 ans.', 'Tough, washable, ages 3 to 12.'), $ph('rayon-enfant', 'Enfant habillé de couleurs vives', 'Child in bright clothes', 'baby')],
                'accessoires' => [$T('Accessoires', 'Accessories'), $T('Sacs, casquettes et ceintures.', 'Bags, caps and belts.'), $ph('rayon-accessoires', 'Sac et accessoires de mode', 'Bag and fashion accessories', 'shopping-bag')],
            ],
            'products' => [
                'ceinture' => [$T('Ceinture en cuir', 'Leather belt'), 'accessoires', 29, $T("Cuir pleine fleur, boucle mate.\nUn cran de plus sur demande.", "Full-grain leather, matte buckle.\nAn extra hole on request."), $ph('produit-ceinture', 'Ceinture en cuir marron', 'Brown leather belt')],
                'casquette' => [$T('Casquette brodée', 'Embroidered cap'), 'accessoires', 22, $T("Coton épais, réglable.\nUne taille pour tous.", "Heavy cotton, adjustable.\nOne size fits all."), $ph('produit-casquette', 'Casquette portée de face', 'Cap worn facing front'), ['options' => [$T('Couleur', 'Color') => [$T('Noir', 'Black'), $T('Beige', 'Beige')]]]],
                'sac' => [$T('Sac à dos toile', 'Canvas backpack'), 'accessoires', 49, $T("Vingt litres, poche pour ordinateur.\nToile déperlante.", "Twenty liters, laptop pocket.\nWater-repellent canvas."), $ph('produit-sac', 'Sac à dos en toile', 'Canvas backpack', 'backpack')],
                'tshirt' => [$T('T-shirt coton épais', 'Heavy cotton T-shirt'), 'homme', 19, $T("Ne se déforme pas au lavage.\nCoupe droite.", "Keeps its shape in the wash.\nStraight cut."), $ph('produit-tshirt', 'T-shirt blanc uni', 'Plain white T-shirt'), ['options' => [$size => $fit]]],
                'ensemble' => [$T('Ensemble enfant, veste et pantalon', 'Kids’ jacket and pants set'), 'enfant', 34, $T("Veste à capuche doublée, taille élastiquée.\nGenoux renforcés.", "Lined hooded jacket, elastic waist.\nReinforced knees."), $ph('produit-ensemble', 'Veste jaune, jean et chaussures d’enfant', 'Child’s yellow jacket, jeans and shoes', 'baby'), ['options' => [$T('Âge', 'Age') => [$T('4 ans', '4 yrs'), $T('6 ans', '6 yrs'), $T('8 ans', '8 yrs'), $T('10 ans', '10 yrs')]]]],
                'baskets-enfant' => [$T('Baskets enfant étoilées', 'Kids’ star sneakers'), 'enfant', 39, $T("Toile grise à étoiles, lacets.\nBout renforcé, semelle amovible.", "Grey canvas with stars, laces.\nReinforced toe, removable insole."), $ph('produit-baskets-enfant', 'Petites baskets d’enfant', 'Small children’s sneakers', 'baby'), ['options' => [$shoe => $kids]]],
                'sweat' => [$T('Sweat à capuche', 'Hoodie'), 'homme', 45, $T("Molleton gratté, capuche doublée.\nFemme ou homme, coupe ample.", "Brushed fleece, lined hood.\nUnisex, relaxed fit."), $ph('produit-sweat', 'Personne portant un sweat à capuche', 'Person wearing a hoodie'), ['options' => [$size => $fit], 'compare' => 55]],
                'chemise' => [$T('Chemise en lin', 'Linen shirt'), 'homme', 42, $T("Légère, se porte rentrée ou non.\nBoutons en nacre.", "Light, worn tucked in or out.\nMother-of-pearl buttons."), $ph('produit-chemise', 'Chemise claire pour homme', 'Light men’s shirt'), ['options' => [$size => $fit]]],
                'jean' => [$T('Jean taille haute', 'High-waisted jeans'), 'femme', 55, $T("Denim souple qui reprend sa forme.\nOurlet offert.", "Soft denim that keeps its shape.\nFree hemming."), $ph('produit-jean', 'Pile de jeans bleus pliés', 'Stack of folded blue jeans'), ['options' => [$size => ['36', '38', '40', '42', '44']]]],
                'sandales' => [$T('Sandales tressées', 'Braided sandals'), 'souliers', 48, $T("Cuir souple, semelle de 2 cm.\nFaites à la main.", "Soft leather, 2 cm sole.\nHandmade."), $ph('produit-sandales', 'Sandales en cuir pour femme', 'Women’s leather sandals'), ['options' => [$shoe => $women]]],
                'escarpins' => [$T('Escarpins talon 6 cm', '6 cm heels'), 'souliers', 69, $T("Talon stable, semelle matelassée.\nPour danser jusqu’au bout.", "Stable heel, padded insole.\nFor dancing to the end."), $ph('produit-escarpins', 'Escarpins à talon', 'High heels'), ['options' => [$shoe => $women]]],
                'bottines' => [$T('Bottines en cuir', 'Leather ankle boots'), 'souliers', 99, $T("Élastiques sur les côtés, semelle cousue.\nRessemelables à l’atelier.", "Elastic sides, stitched sole.\nCan be resoled in our workshop."), $ph('produit-bottines', 'Bottines en cuir', 'Leather ankle boots'), ['featured' => true, 'options' => [$shoe => $men]]],
                'veste' => [$T('Veste en jean', 'Denim jacket'), 'femme', 69, $T("Coupe courte, quatre poches.\nPlus belle à chaque lavage.", "Cropped fit, four pockets.\nBetter with every wash."), $ph('produit-veste', 'Veste en jean portée', 'Denim jacket being worn'), ['featured' => true, 'options' => [$size => $fit]]],
                'robe' => [$T('Robe fluide imprimée', 'Printed flowing dress'), 'femme', 59, $T("Tissu léger, poches cachées.\nLongueur sous le genou.", "Light fabric, hidden pockets.\nBelow-the-knee length."), $ph('produit-robe', 'Robe imprimée qui vole au vent', 'Printed dress flowing in the wind'), ['featured' => true, 'options' => [$size => $fit], 'compare' => 75]],
                'derbies' => [$T('Derbies en cuir', 'Leather derbies'), 'souliers', 119, $T("Cuir lisse, semelle cousue, boîte à cirage offerte.\nDu bureau au mariage.", "Smooth leather, stitched sole, free polish kit.\nFrom the office to a wedding."), $ph('produit-derbies', 'Souliers en cuir pour homme', 'Men’s leather shoes'), ['featured' => true, 'options' => [$shoe => $men]]],
                'running' => [$T('Baskets de course Élan', 'Élan running shoes'), 'baskets', 89, $T("Amorti souple, 240 grammes.\nEssayez-les une semaine, même dehors.", "Soft cushioning, 240 grams.\nTry them for a week, even outside."), $ph('produit-running', 'Chaussures de course', 'Running shoes'), ['featured' => true, 'options' => [$shoe => $men]]],
                'montantes' => [$T('Baskets montantes toile', 'Canvas high-tops'), 'baskets', 59, $T("Toile épaisse, semelle vulcanisée.\nLacets de rechange fournis.", "Thick canvas, vulcanized sole.\nSpare laces included."), $ph('produit-montantes', 'Baskets montantes en toile', 'Canvas high-top sneakers'), ['featured' => true, 'options' => [$shoe => $women]]],
                'blanches' => [$T('Baskets blanches Place', 'Place white sneakers'), 'baskets', 79, $T("Cuir blanc, semelle cousue, elles vont avec tout.\nNettoyage offert à l’atelier pendant un an.", "White leather, stitched sole, they go with everything.\nOne year of free cleaning in our workshop."), $ph('produit-blanches', 'Baskets blanches en cuir', 'White leather sneakers'), ['featured' => true, 'options' => [$shoe => $women], 'compare' => 95, 'gallery' => [$ph('produit-blanches-portees', 'Baskets blanches portées avec un jean', 'White sneakers worn with jeans')]]],
            ],
            'delivery' => [
                [$T('Livraison à domicile', 'Home delivery'), 5, 80, $T('2 à 4 jours ouvrés', '2 to 4 business days')],
                [$T('Point relais', 'Pickup point'), 3, 80, $T('3 à 5 jours ouvrés', '3 to 5 business days')],
            ],
            'pickup' => [$T('Essayage et retrait en boutique', 'Try on and collect in store'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $sizes = $u('/tailles-et-pointures', '/size-guide');
        $cobbler = $u('/cordonnerie', '/shoe-repair');
        $care = $u('/entretien', '/shoe-care');
        $swap = $u('/echanges-gratuits', '/free-exchanges');
        $story = $u('/notre-histoire', '/our-story');
        $stores = $u('/nos-boutiques', '/our-stores');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Habits et souliers pour femme, homme et enfant : baskets, cuir, robes et jeans, échanges gratuits et cordonnerie.', 'Clothes and shoes for women, men and kids: sneakers, leather, dresses and jeans, free exchanges and shoe repair.'),
            'sections' => [
                Y::typeHero($theme, ['tone' => 'accent', 'size' => 128, 'weight' => '800', 'eyebrow' => $T('Habits et souliers pour toute la famille', 'Clothes and shoes for the whole family'), 'lines' => [$T('Du bon pied', 'Best foot'), $T('chaque matin', 'forward')],
                    'text' => $T('Des paires qui tiennent, des habits qui se lavent, et quelqu’un pour vous dire franchement si ça vous va.', 'Shoes that last, clothes that wash well, and someone to tell you honestly whether it suits you.'),
                    'buttons' => [[$T('Voir les baskets', 'Shop sneakers'), S::url('baskets')], [$T('Voir les habits', 'Shop clothes'), S::url('femme')]],
                    'strip' => [$ph('accueil-1', 'Baskets colorées en pleine marche', 'Colorful sneakers mid-stride'), $ph('accueil-2', 'Portrait d’une personne en tenue colorée', 'Portrait of a person in colorful clothes'), $ph('accueil-3', 'Amis assis sur des marches', 'Friends sitting on steps', 'users')]]),
                L::marquee($theme, ['tone' => 'accent', 'size' => 34, 'items' => [$T('Échanges gratuits', 'Free exchanges'), $T('Du 28 au 46', 'Kids to adult sizes'), $T('Ressemelage à l’atelier', 'Resoling in our workshop'), $T('Ourlet offert', 'Free hemming')]]),
                S::products($theme, ['title' => $T('Les paires du moment', 'Shoes of the moment'), 'more' => [$T('Toutes les baskets', 'All sneakers'), S::url('baskets')], 'products' => ['blanches', 'running', 'montantes', 'derbies'], 'cols' => 4]),
                S::categories($theme, ['title' => $T('Pour qui ?', 'Who’s it for?'), 'bg' => 'light', 'count' => 6, 'cols' => 6, 'cols_tablet' => 3, 'ratio' => '3:4', 'gap' => 14]),
                S::editorial($theme, ['photo' => $ph('edito-femme', 'Femme marchant en ville, tenue légère', 'Woman walking in town in light clothes'), 'eyebrow' => $T('Côté habits', 'Clothes'), 'title' => $T('Une tenue, sans y penser', 'An outfit, no thinking needed'), 'text' => $T('Quatre pièces qui vont ensemble, et avec ce que vous avez déjà.', 'Four pieces that go together, and with what you already own.'), 'buttons' => [[$T('Rayon femme', 'Shop women'), S::url('femme')]], 'products' => ['robe', 'veste', 'jean', 'sandales']]),
                S::editorial($theme, ['photo' => $ph('edito-homme', 'Homme élégant laçant ses souliers', 'Well-dressed man tying his shoes'), 'eyebrow' => $T('Côté souliers', 'Shoes'), 'title' => $T('Le cuir se répare, alors il dure', 'Leather can be fixed, so it lasts'), 'text' => $T('Semelles cousues, ressemelées sur place en trois jours.', 'Stitched soles, resoled on site in three days.'), 'buttons' => [[$T('La cordonnerie', 'Shoe repair'), $cobbler]], 'products' => ['derbies', 'bottines', 'chemise', 'ceinture'], 'reverse' => true, 'bg' => 'light']),
                S::deal($theme, [
                    'eyebrow' => $T('Cette semaine', 'This week'), 'title' => $T('La paire blanche à 79 €', 'The white pair for $79'), 'text' => $T('16 € de moins, et un an de nettoyage offert à l’atelier.', '$16 off, plus a year of free cleaning in our workshop.'),
                    'date' => '2026-01-04T20:00', 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('min', 'min'), $T('s', 'sec')], 'expired' => $T('Une nouvelle offre arrive.', 'A new deal is on its way.'),
                    'product' => 'blanches', 'buy' => $T('Je les prends', 'I’ll take them'), 'photo' => $ph('offre', 'Baskets blanches aux pieds, en pleine lumière', 'White sneakers worn in full sunlight'), 'tone' => 'accent',
                ]),
                S::products($theme, ['title' => $T('Pour les enfants et le quotidien', 'For kids and every day'), 'more' => [$T('Toute la boutique', 'Shop all'), $all], 'products' => ['baskets-enfant', 'ensemble', 'sweat', 'sac'], 'cols' => 4]),
                S::perks($theme, ['style' => 'tiles', 'items' => [
                    ['refresh-cw', $T('Échange gratuit', 'Free exchange'), $T('De taille, pendant 30 jours', 'Of size, for 30 days')],
                    ['truck', $T('Livraison offerte', 'Free delivery'), $T('Dès 80 € d’achat', 'On orders over $80')],
                    ['scissors', $T('Retouches', 'Alterations'), $T('Ourlet offert en boutique', 'Free hemming in store')],
                    ['hammer', $T('Cordonnerie', 'Shoe repair'), $T('Talons, semelles, couture', 'Heels, soles, stitching')],
                ]]),
            ]];

        $pages[] = ['key' => 'sizes', 'slug' => $u('tailles-et-pointures', 'size-guide'), 'title' => $T('Tailles et pointures', 'Size guide'),
            'description' => $T('Mesurer son pied en une minute, convertir sa pointure, choisir sa taille de vêtement.', 'Measure your foot in a minute, convert your shoe size, pick your clothing size.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Guide', 'Guide'), 'title' => $T('Tailles et pointures', 'Size guide'), 'intro' => $T('Mesurez le soir : le pied gonfle un peu dans la journée.', 'Measure in the evening: feet swell a little during the day.')]),
                B::steps($theme, ['title' => $T('Mesurer son pied', 'Measure your foot'), 'bg' => 'white', 'items' => [
                    [$T('Posez', 'Stand'), $T('Debout, talon contre un mur, sur une feuille.', 'Heel against a wall, on a sheet of paper.')],
                    [$T('Marquez', 'Mark'), $T('Un trait au bout de l’orteil le plus long.', 'Draw a line at your longest toe.')],
                    [$T('Comparez', 'Compare'), $T('Gardez la plus grande des deux mesures.', 'Keep the larger of the two measurements.')],
                ]]),
                M::table($theme, ['title' => $T('Pointures', 'Shoe sizes'), 'bg' => 'light', 'rows' => [
                    [$T('Longueur du pied', 'Foot length'), 'EU', 'UK', $T('US femme', 'US women'), $T('US homme', 'US men')],
                    ['23 cm', '36', '3.5', '6', '4.5'], ['24 cm', '38', '5', '7.5', '6'], ['25 cm', '40', '6.5', '9', '7'], ['26,5 cm', '42', '8', '10.5', '8.5'], ['28 cm', '44', '9.5', '12', '10.5'],
                ], 'note' => $T('Entre deux pointures, prenez la plus grande pour des baskets, la plus petite pour du cuir souple.', 'Between sizes, go up for sneakers and down for soft leather.')]),
                M::table($theme, ['title' => $T('Vêtements', 'Clothing'), 'bg' => 'white', 'rows' => [
                    [$T('Taille', 'Size'), $T('Poitrine', 'Chest'), $T('Taille', 'Waist'), $T('Hanches', 'Hips')],
                    ['S', '84 – 90 cm', '66 – 72 cm', '90 – 96 cm'], ['M', '90 – 98 cm', '72 – 80 cm', '96 – 102 cm'], ['L', '98 – 106 cm', '80 – 88 cm', '102 – 110 cm'], ['XL', '106 – 116 cm', '88 – 98 cm', '110 – 118 cm'],
                ]]),
                B::cta($theme, ['title' => $T('Toujours un doute ?', 'Still unsure?'), 'text' => $T('Commandez deux tailles : le retour de l’autre est offert.', 'Order two sizes: returning the other one is free.'), 'buttons' => [[$T('Voir la boutique', 'Visit the shop'), $all, 'accent']]]),
            ]];

        $pages[] = ['key' => 'cobbler', 'slug' => $u('cordonnerie', 'shoe-repair'), 'title' => $T('Cordonnerie', 'Shoe repair'),
            'description' => $T('Talons, semelles, coutures, nettoyage de baskets : tarifs et délais de notre atelier.', 'Heels, soles, stitching, sneaker cleaning: our workshop’s prices and turnaround.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('L’atelier', 'The workshop'), 'title' => $T('Une seconde vie pour vos souliers', 'A second life for your shoes'), 'text' => $T('Achetés chez nous ou ailleurs. Trois jours, et vous repartez dedans.', 'Bought here or elsewhere. Three days, and you walk out in them.'), 'photo' => $ph('cordonnier', 'Cordonnier réparant un soulier', 'Cobbler repairing a shoe', 'hammer'), 'tone' => 'dark', 'buttons' => [[$T('Passer à l’atelier', 'Visit the workshop'), $stores]]]),
                L::priceMenu($theme, ['title' => $T('Tarifs', 'Prices'), 'bg' => 'white', 'groups' => [
                    [$T('Souliers', 'Shoes'), [[$T('Talons', 'Heels'), $T('12 €', '$12'), $T('En une heure', 'In an hour')], [$T('Patins', 'Half soles'), $T('22 €', '$22'), $T('Le lendemain', 'Next day')], [$T('Ressemelage complet', 'Full resole'), $T('65 €', '$65'), $T('Trois jours', 'Three days')], [$T('Couture', 'Stitching'), $T('dès 8 €', 'from $8')]]],
                    [$T('Baskets et sacs', 'Sneakers and bags'), [[$T('Nettoyage complet', 'Full cleaning'), $T('18 €', '$18'), $T('Lacets compris', 'Laces included')], [$T('Blanchiment des semelles', 'Sole whitening'), $T('15 €', '$15')], [$T('Fermeture éclair', 'Zipper'), $T('dès 20 €', 'from $20')], [$T('Anse de sac', 'Bag strap'), $T('dès 14 €', 'from $14')]]],
                ], 'note' => $T('Si la réparation coûte plus que la paire, nous vous le disons.', 'If the repair costs more than the shoes, we’ll tell you.')]),
                L::testimonialSlider($theme, ['bg' => 'light', 'title' => $T('Ils marchent encore', 'Still walking'), 'items' => [
                    [$T('Mes derbies ont sept ans et leur troisième semelle.', 'My derbies are seven years old and on their third sole.'), 'Victor A.', $T('Enseignant', 'Teacher')],
                    [$T('Les baskets de mon fils sont revenues plus blanches que neuves.', 'My son’s sneakers came back whiter than new.'), 'Leïla S.', $T('Maman de deux garçons', 'Mother of two boys')],
                    [$T('On m’a dit non pour une paire trop abîmée. J’ai apprécié.', 'They said no to a pair that was too far gone. I appreciated that.'), 'Hugo R.', $T('Serveur', 'Waiter')],
                ]]),
            ]];

        $pages[] = ['key' => 'care', 'slug' => $u('entretien', 'shoe-care'), 'title' => $T('Entretien', 'Shoe care'),
            'description' => $T('Cuir, toile, daim : les bons gestes pour garder vos souliers et vos habits longtemps.', 'Leather, canvas, suede: simple habits that keep shoes and clothes going.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Entretien', 'Care'), 'title' => $T('Cinq minutes par semaine', 'Five minutes a week'), 'intro' => $T('C’est tout ce que demande une paire pour durer cinq ans.', 'That’s all a pair needs to last five years.')]),
                L::tabs($theme, ['align' => 'center', 'bg' => 'white', 'title' => $T('Selon la matière', 'By material'), 'items' => [
                    [$T('Cuir lisse', 'Smooth leather'), '<p>'.e($T('Brossez, crème nourrissante une fois par mois, laissez sécher loin du soleil. Des embauchoirs en bois gardent la forme.', 'Brush, apply conditioner once a month, let dry away from the sun. Wooden shoe trees keep the shape.')).'</p>'],
                    [$T('Daim', 'Suede'), '<p>'.e($T('Jamais d’eau chaude. Une gomme pour les taches, une brosse douce dans le sens du poil, un imperméabilisant avant la saison des pluies.', 'Never hot water. An eraser for stains, a soft brush along the nap, a waterproofer before the rainy season.')).'</p>'],
                    [$T('Toile et baskets', 'Canvas and sneakers'), '<p>'.e($T('Retirez lacets et semelles, savon et vieille brosse à dents, séchage à l’air avec du papier à l’intérieur. Pas de machine.', 'Remove laces and insoles, use soap and an old toothbrush, air-dry stuffed with paper. No washing machine.')).'</p>'],
                    [$T('Habits', 'Clothes'), '<p>'.e($T('À l’envers, à 30 degrés, et le moins de sèche-linge possible. Le jean se lave toutes les cinq ou six sorties.', 'Inside out, at 30 degrees, and as little tumble-drying as possible. Wash jeans every five or six wears.')).'</p>'],
                ]]),
                B::posts($theme, ['bg' => 'light', 'title' => $T('À lire aussi', 'Read next'), 'source' => 'latest', 'count' => 3, 'cols' => 3]),
            ]];

        $pages[] = ['key' => 'swap', 'slug' => $u('echanges-gratuits', 'free-exchanges'), 'title' => $T('Échanges gratuits', 'Free exchanges'),
            'description' => $T('Trop petit, trop grand ? Échange gratuit pendant 30 jours, par la poste ou en boutique.', 'Too small, too big? Free exchanges for 30 days, by mail or in store.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Échanges', 'Exchanges'), 'title' => $T('Trop grand ? On échange', 'Too big? We’ll swap it'), 'intro' => $T('Trente jours, sans frais et sans discussion.', 'Thirty days, no fees, no arguing.')]),
                L::numbered($theme, ['bg' => 'white', 'title' => $T('Comment faire', 'How it works'), 'items' => [
                    [$T('Écrivez-nous', 'Write to us'), $T('Votre numéro de commande et la taille qu’il vous faut. Nous la mettons de côté.', 'Your order number and the size you need. We set it aside.')],
                    [$T('Renvoyez', 'Send it back'), $T('L’étiquette est dans le colis. Gardez la boîte des souliers.', 'The label is in the parcel. Keep the shoebox.')],
                    [$T('Recevez', 'Receive it'), $T('La bonne taille part dès que la poste a scanné votre colis.', 'The right size ships as soon as the post office scans your parcel.')],
                ]]),
                B::faq($theme, ['title' => $T('Livraison et retours', 'Shipping and returns'), 'items' => [
                    [$T('Combien coûte la livraison ?', 'How much is delivery?'), $T('5 € à domicile, 3 € en point relais, offerte dès 80 €.', '$5 to your door, $3 to a pickup point, free over $80.')],
                    [$T('Puis-je essayer les souliers dehors ?', 'Can I try the shoes outside?'), $T('Les baskets de course, oui, une semaine. Les autres, sur un sol propre, s’il vous plaît.', 'Running shoes, yes, for a week. The others on a clean floor, please.')],
                    [$T('Remboursez-vous ?', 'Do you give refunds?'), $T('Oui, sous cinq jours, sur le moyen de paiement utilisé.', 'Yes, within five days, to your original payment method.')],
                    [$T('Et les articles en promotion ?', 'What about sale items?'), $T('Mêmes règles que les autres.', 'Same rules as everything else.')],
                ]]),
            ]];

        $pages[] = ['key' => 'story', 'slug' => $u('notre-histoire', 'our-story'), 'title' => $T('Notre histoire', 'Our story'),
            'description' => $T('D’un étal de marché à trois boutiques : une famille qui habille et chausse le quartier.', 'From a market stall to three stores: a family that dresses the neighborhood.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Notre histoire', 'Our story'), 'title' => $T('Tout a commencé sur un étal', 'It all began on a market stall')]),
                B::split($theme, ['bg' => 'white', 'photo' => $ph('histoire', 'Vendeuse dans une boutique de vêtements', 'Shopkeeper in a clothing store', 'store'), 'title' => $T('Trois générations au comptoir', 'Three generations behind the counter'), 'html' => '<p>'.e($T('La grand-mère vendait des sandales le samedi. Ses enfants ont ouvert la première boutique, ses petits-enfants la vente en ligne.', 'Grandmother sold sandals on Saturdays. Her children opened the first store, her grandchildren the online one.')).'</p><p>'.e($T('La règle n’a pas changé : on ne vend pas une paire qui fait mal.', 'The rule hasn’t changed: we don’t sell a pair that hurts.')).'</p>', 'bullets' => [$T('Des fabricants visités chaque année', 'Makers visited every year'), $T('Des prix stables toute la saison', 'Steady prices all season'), $T('Les invendus donnés, jamais détruits', 'Unsold items donated, never destroyed')]]),
                B::stats($theme, ['items' => [[38, $T(' ans', ' years'), $T('de métier', 'in the trade')], [3, '', $T('boutiques', 'stores')], [9000, '+', $T('paires ressemelées', 'pairs resoled')], [46, '', $T('notre plus grande pointure', 'our largest EU size')]]]),
                L::masonry($theme, ['cols' => 4, 'bg' => 'light', 'title' => $T('Dans nos allées', 'In our aisles'), 'photos' => [
                    [...$ph('galerie-1', 'Mur de baskets en rayon', 'Wall of sneakers on display', 'store'), $T('Boutique', 'Store')], [...$ph('galerie-2', 'Vêtements colorés sur des cintres', 'Colorful clothes on hangers'), $T('Boutique', 'Store')],
                    [...$ph('galerie-3', 'Outils de cordonnier', 'Cobbler’s tools', 'hammer'), $T('Atelier', 'Workshop')], [...$ph('galerie-4', 'Cuirs de différentes couleurs', 'Leather in different colors', 'palette'), $T('Atelier', 'Workshop')],
                ]]),
            ]];

        $pages[] = ['key' => 'stores', 'slug' => $u('nos-boutiques', 'our-stores'), 'title' => $T('Nos boutiques', 'Our stores'),
            'description' => $T('Adresses, horaires et services de nos boutiques : essayage, retouches, cordonnerie.', 'Addresses, hours and services: fitting, alterations, shoe repair.'),
            'sections' => [
                L::pageTitle($theme, 'giant', ['eyebrow' => $T('Nos boutiques', 'Our stores'), 'title' => $T('Venez essayer', 'Come and try them on'), 'intro' => $T('Commandez en ligne, essayez sur place, payez si ça vous va.', 'Order online, try in store, pay if it fits.')]),
                L::hours($theme, ['photo' => $ph('boutique', 'Boutique de vêtements et de souliers', 'Clothing and shoe store', 'store'), 'title' => $T('Boutique principale et atelier', 'Main store and workshop'), 'hours' => [
                    [$T('Lundi', 'Monday'), $T('13 h – 19 h', '1 – 7 pm')], [$T('Mardi – samedi', 'Tuesday – Saturday'), $T('9 h 30 – 19 h', '9:30 am – 7 pm'), true], [$T('Dimanche', 'Sunday'), $T('10 h – 13 h', '10 am – 1 pm')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                B::features($theme, ['bg' => 'light', 'title' => $T('Sur place', 'In store'), 'items' => [
                    ['scissors', $T('Retouches', 'Alterations'), $T('Ourlet offert, prêt en une heure.', 'Free hemming, ready in an hour.')],
                    ['hammer', $T('Cordonnerie', 'Shoe repair'), $T('Talons pendant que vous patientez.', 'Heels while you wait.')],
                    ['gift', $T('Paquet cadeau', 'Gift wrapping'), $T('Avec un bon d’échange de taille.', 'With a size-exchange slip.')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une taille, une commande, une réparation : écrivez-nous.', 'A size, an order, a repair: write to us.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('On vous répond vite', 'We reply fast'), 'intro' => $T('Une photo vaut mieux qu’une longue description.', 'A photo beats a long description.'), 'items' => [
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('le-journal', 'journal'), 'title' => $T('Le journal', 'Journal'),
                'categories' => ['style' => 'Style', 'entretien' => $T('Entretien', 'Care')],
                'posts' => [
                    ['key' => 'blanches', 'slug' => $u('garder-ses-baskets-blanches', 'keeping-white-sneakers-white'), 'category' => 'entretien', 'title' => $T('Garder ses baskets blanches… blanches', 'Keeping white sneakers white'), 'excerpt' => $T('La méthode de l’atelier, avec ce que vous avez sous l’évier.', 'Our workshop’s method, with what’s under your sink.'),
                        'photo' => $ph('article-blanches', 'Nettoyage de baskets blanches', 'Cleaning white sneakers'), 'heading' => $T('Le jour même', 'The same day'),
                        'body' => [$T('Une trace s’enlève en dix secondes le soir même, en dix minutes une semaine plus tard. Gardez un chiffon près de l’entrée.', 'A mark takes ten seconds to remove that evening, ten minutes a week later. Keep a cloth by the door.'), $T('Pour un grand nettoyage : savon de Marseille, brosse à dents, eau tiède. Rincez au chiffon, jamais sous le robinet.', 'For a deep clean: plain soap, a toothbrush, lukewarm water. Rinse with a cloth, never under the tap.'), $T('Séchez à l’ombre avec du papier blanc à l’intérieur. Le journal déteint, le soleil jaunit.', 'Dry in the shade, stuffed with white paper. Newsprint stains, sunlight yellows.')]],
                    ['key' => 'mariage', 'slug' => $u('souliers-de-mariage', 'wedding-shoes'), 'category' => 'style', 'title' => $T('Souliers de mariage : tenir jusqu’à l’aube', 'Wedding shoes: lasting until dawn'), 'excerpt' => $T('Deux semaines suffisent pour les faire à votre pied.', 'Two weeks is enough to break them in.'),
                        'photo' => $ph('article-mariage', 'Souliers élégants préparés pour une cérémonie', 'Elegant shoes ready for a ceremony'), 'quote' => $T('« Un soulier neuf le jour J, c’est un invité qui s’impose. »', '“Brand-new shoes on the big day are an uninvited guest.”'),
                        'body' => [$T('Portez-les chez vous, vingt minutes par soir, avec des chaussettes épaisses.', 'Wear them at home, twenty minutes a night, with thick socks.'), $T('Faites poser un patin antidérapant : le parquet des salles de fête ne pardonne pas.', 'Have a non-slip half sole fitted: dance floors are unforgiving.'), $T('Et glissez une paire plate dans un sac. Personne ne regarde les pieds après minuit.', 'And pack a flat pair. Nobody looks at feet after midnight.')]],
                    ['key' => 'enfant', 'slug' => $u('chausser-un-enfant', 'fitting-kids-shoes'), 'category' => 'style', 'title' => $T('Chausser un enfant sans racheter tous les deux mois', 'Fitting kids’ shoes without buying every two months'), 'excerpt' => $T('La marge à laisser, et celle à éviter.', 'How much room to leave, and how much is too much.'),
                        'photo' => $ph('article-enfant', 'Enfant laçant ses chaussures', 'Child tying shoes', 'baby'), 'heading' => $T('La règle du pouce', 'The thumb rule'),
                        'body' => [$T('Un centimètre devant l’orteil, c’est trois mois de tranquillité. Deux centimètres, c’est une chute.', 'One centimeter in front of the toe means three months of peace. Two centimeters means a fall.'), $T('Mesurez les deux pieds, debout, en fin de journée.', 'Measure both feet, standing, at the end of the day.'), $T('Et refusez les souliers d’occasion pour les tout-petits : ils gardent la forme du pied d’avant.', 'And avoid second-hand shoes for toddlers: they keep the shape of the previous foot.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Baskets', 'Sneakers'), 'url' => S::url('baskets')], ['label' => $T('Souliers', 'Shoes'), 'url' => S::url('souliers')], ['label' => $T('Femme', 'Women'), 'url' => S::url('femme')],
                    ['label' => $T('Homme', 'Men'), 'url' => S::url('homme')], ['label' => $T('Enfant', 'Kids'), 'url' => S::url('enfant')], ['label' => $T('Cordonnerie', 'Repairs'), 'url' => $cobbler],
                ],
                'cta_label' => $T('Voir la boutique', 'Visit the shop'), 'cta_url' => $all,
                'footer_text' => $T('Habits et souliers pour toute la famille, réparés plutôt que jetés.', 'Clothes and shoes for the whole family, repaired rather than thrown away.'),
                'footer_links' => [
                    ['label' => $T('Tailles et pointures', 'Size guide'), 'url' => $sizes], ['label' => $T('Échanges gratuits', 'Free exchanges'), 'url' => $swap], ['label' => $T('Entretien', 'Shoe care'), 'url' => $care],
                    ['label' => $T('Nos boutiques', 'Our stores'), 'url' => $stores], ['label' => $T('Notre histoire', 'Our story'), 'url' => $story], ['label' => $T('Le journal', 'Journal'), 'url' => $u('/le-journal', '/journal')],
                ],
            ],
        ];
    },
];
