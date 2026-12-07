<?php

/*
 * Pack « Épicerie et marché » (secteur Boutiques en ligne) : 8 pages, en français
 * et en anglais, et une boutique de démonstration (16 produits, 4 rayons).
 * Esprit supermarché de quartier : recherche de produits dans l'en-tête, vitrine
 * en tuiles, offre de la semaine avec compte à rebours, rayons, recettes, zones et
 * créneaux de livraison. Les textes sont des exemples réalistes à personnaliser.
 * Les liens internes sont écrits avec les adresses de la langue de la page.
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
        'keywords' => ['épicerie en ligne', 'courses en ligne', 'supermarché', 'fruits et légumes', 'produits frais', 'primeur', 'alimentation', 'livraison de courses', 'grocery', 'online grocery', 'supermarket', 'fresh produce', 'food delivery'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'shopping-cart') => ['boutique-epicerie-'.$slot, $icon, $T($fr, $en)];
        $weight = $T('Poids', 'Weight');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'EPI', 'ratio' => '4:3',
            'categories' => [
                'fruits-legumes' => [$T('Fruits et légumes', 'Fruit and vegetables'), $T('Cueillis la veille, livrés le matin.', 'Picked the day before, delivered in the morning.'), $ph('rayon-legumes', 'Étal de légumes frais et colorés', 'Stall of fresh colorful vegetables', 'leaf')],
                'boulangerie' => [$T('Pain et petit déjeuner', 'Bread and breakfast'), $T('Cuit chaque nuit au levain.', 'Baked every night with sourdough.'), $ph('rayon-pain', 'Pains de campagne croustillants', 'Crusty country loaves', 'wheat')],
                'cremerie' => [$T('Crémerie et œufs', 'Dairy and eggs'), $T('Fermes voisines, lait entier.', 'Neighboring farms, whole milk.'), $ph('rayon-cremerie', 'Fromages variés sur une planche en bois', 'Assorted cheeses on a wooden board')],
                'epicerie' => [$T('Épicerie', 'Pantry'), $T('Huiles, miels, cafés et conserves.', 'Oils, honeys, coffees and preserves.'), $ph('rayon-epicerie', 'Bocaux et produits secs rangés sur des étagères', 'Jars and dry goods on shelves', 'store')],
            ],
            'products' => [
                'confiture' => [$T('Confiture d’abricot', 'Apricot jam'), 'epicerie', 5.2, $T('65 % de fruits, cuite au chaudron. 250 g.', '65% fruit, cooked in a cauldron. 250 g.'), $ph('produit-confiture', 'Pot de confiture orange avec une cuillère', 'Jar of orange jam with a spoon')],
                'pates' => [$T('Pâtes artisanales', 'Artisan pasta'), 'epicerie', 3.4, $T('Blé dur, séchage lent à basse température. 500 g.', 'Durum wheat, slow-dried at low temperature. 500 g.'), $ph('produit-pates', 'Pâtes sèches artisanales', 'Artisan dry pasta', 'wheat')],
                'huile' => [$T('Huile d’olive vierge extra', 'Extra virgin olive oil'), 'epicerie', 12.5, $T('Première pression à froid, fruité vert. 500 ml.', 'First cold press, green and fruity. 500 ml.'), $ph('produit-huile', 'Bouteille d’huile d’olive avec des olives', 'Bottle of olive oil with olives', 'droplet')],
                'cafe' => [$T('Café en grains, torréfaction locale', 'Coffee beans, locally roasted'), 'epicerie', 8.9, $T("Arabica d’altitude, notes de cacao et d’agrumes.\nTorréfié chaque lundi.", "High-altitude arabica with cocoa and citrus notes.\nRoasted every Monday."), $ph('produit-cafe', 'Grains de café torréfiés', 'Roasted coffee beans', 'coffee'), ['options' => [$weight => ['250 g', '1 kg']], 'prices' => ['1 kg' => 31]]],
                'miel' => [$T('Miel de fleurs', 'Wildflower honey'), 'epicerie', 9.5, $T('Récolté à douze kilomètres d’ici, non chauffé. 500 g.', 'Harvested twelve kilometers away, unheated. 500 g.'), $ph('produit-miel', 'Pot de miel avec une cuillère en bois', 'Jar of honey with a wooden dipper'), ['featured' => true]],
                'oeufs' => [$T('Œufs de plein air', 'Free-range eggs'), 'cremerie', 3.9, $T('Boîte de 6, pondus dans les trois jours.', 'Box of 6, laid within three days.'), $ph('produit-oeufs', 'Œufs frais dans une boîte', 'Fresh eggs in a box'), ['featured' => true]],
                'yaourt' => [$T('Yaourt fermier nature', 'Plain farmhouse yogurt'), 'cremerie', 1.6, $T('Lait entier, pot en verre consigné.', 'Whole milk, returnable glass jar.'), $ph('produit-yaourt', 'Yaourt nature dans un pot en verre', 'Plain yogurt in a glass jar')],
                'fromage' => [$T('Tomme de montagne', 'Mountain tomme cheese'), 'cremerie', 7.8, $T('Affinée quatre mois, au lait cru.', 'Aged four months, raw milk.'), $ph('produit-fromage', 'Morceau de fromage à pâte pressée', 'Wedge of pressed cheese'), ['options' => [$weight => ['250 g', '500 g']], 'prices' => ['500 g' => 14.9]]],
                'croissants' => [$T('Croissants pur beurre', 'All-butter croissants'), 'boulangerie', 5.4, $T('Par 4, à réchauffer deux minutes au four.', 'Pack of 4, two minutes in the oven to warm.'), $ph('produit-croissants', 'Croissants dorés', 'Golden croissants', 'coffee')],
                'brioche' => [$T('Brioche tressée', 'Braided brioche'), 'boulangerie', 6.5, $T('Beurre, œufs frais et une nuit de repos. 400 g.', 'Butter, fresh eggs and an overnight rest. 400 g.'), $ph('produit-brioche', 'Brioche tressée dorée', 'Golden braided brioche', 'wheat'), ['compare' => 7.9]],
                'pain' => [$T('Pain au levain', 'Sourdough loaf'), 'boulangerie', 4.8, $T('Farine de meule, vingt heures de fermentation. 750 g.', 'Stone-ground flour, twenty hours of fermentation. 750 g.'), $ph('produit-pain', 'Miche de pain au levain farinée', 'Floury sourdough loaf', 'wheat'), ['featured' => true]],
                'avocats' => [$T('Avocats mûrs à point', 'Ripe avocados'), 'fruits-legumes', 3.6, $T('Par 3, prêts à manger aujourd’hui ou demain.', 'Pack of 3, ready to eat today or tomorrow.'), $ph('produit-avocats', 'Avocats coupés en deux', 'Halved avocados', 'leaf')],
                'fraises' => [$T('Fraises', 'Strawberries'), 'fruits-legumes', 4.5, $T('Barquette de 250 g, cueillies le matin même.', '250 g punnet, picked the same morning.'), $ph('produit-fraises', 'Fraises rouges fraîches', 'Fresh red strawberries', 'leaf'), ['compare' => 5.9]],
                'bananes' => [$T('Bananes', 'Bananas'), 'fruits-legumes', 2.2, $T('Environ 1 kg, commerce équitable.', 'About 1 kg, fair trade.'), $ph('produit-bananes', 'Régime de bananes mûres', 'Bunch of ripe bananas', 'leaf')],
                'tomates' => [$T('Tomates de plein champ', 'Field-grown tomatoes'), 'fruits-legumes', 3.9, $T('Mûries au soleil, vendues au kilo.', 'Sun-ripened, sold by the kilo.'), $ph('produit-tomates', 'Tomates rouges en grappe', 'Red tomatoes on the vine', 'leaf'), ['featured' => true]],
                'panier' => [$T('Panier de la semaine', 'Weekly basket'), 'fruits-legumes', 24, $T("Six à huit légumes et deux fruits de saison, pour deux à trois personnes.\nLa composition change chaque lundi.", "Six to eight vegetables and two seasonal fruits, for two to three people.\nContents change every Monday."), $ph('produit-panier', 'Panier rempli de légumes de saison', 'Basket full of seasonal vegetables', 'shopping-cart'), ['compare' => 29, 'featured' => true]],
            ],
            'delivery' => [
                [$T('Livraison le matin (7 h – 10 h)', 'Morning delivery (7 – 10 am)'), 3.5, 50, $T('Commande avant 20 h la veille', 'Order by 8 pm the day before')],
                [$T('Livraison le soir (17 h – 20 h)', 'Evening delivery (5 – 8 pm)'), 3.5, 50, $T('Commande avant midi', 'Order before noon')],
            ],
            'pickup' => [$T('Magasin du marché', 'Market store'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $delivery = $u('/livraison', '/delivery');
        $basket = $u('/panier-de-la-semaine', '/weekly-basket');
        $farms = $u('/nos-producteurs', '/our-producers');
        $recipes = $u('/recettes', '/recipes');
        $store = $ph('magasin', 'Intérieur d’une épicerie de quartier avec des cageots de fruits', 'Inside a neighborhood grocery with crates of fruit', 'store');

        $pages = [];

        $hours = [
            [$T('Lundi', 'Monday'), $T('14 h – 19 h 30', '2 – 7:30 pm')], [$T('Mardi – vendredi', 'Tuesday – Friday'), $T('8 h – 19 h 30', '8 am – 7:30 pm')], [$T('Samedi', 'Saturday'), $T('8 h – 19 h', '8 am – 7 pm'), true], [$T('Dimanche', 'Sunday'), $T('8 h 30 – 13 h', '8:30 am – 1 pm')],
        ];
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Épicerie en ligne : fruits, légumes, pain, crémerie et produits de petits producteurs, livrés chez vous matin et soir.', 'Online grocery: fruit, vegetables, bread, dairy and small-producer goods delivered morning and evening.'),
            'sections' => [
                S::heroTiles($theme, [
                    'photo' => $ph('accueil', 'Légumes frais et colorés disposés sur une table', 'Fresh colorful vegetables laid out on a table', 'leaf'),
                    'eyebrow' => $T('Livré demain matin', 'Delivered tomorrow morning'), 'title' => $T('Le marché arrive à votre porte', 'The market comes to your door'), 'text' => $T('Cueilli la veille, préparé à l’aube, livré avant 10 h.', 'Picked the day before, packed at dawn, delivered by 10 am.'),
                    'buttons' => [[$T('Faire mes courses', 'Start shopping'), $all]],
                    'tiles' => [
                        [$ph('tuile-pain', 'Pains et viennoiseries sortant du four', 'Bread and pastries fresh from the oven', 'wheat'), $T('Pain du matin', 'Morning bread'), S::url('boulangerie')],
                        [$ph('tuile-fruits', 'Fruits d’été variés', 'Assorted summer fruit', 'leaf'), $T('Fruits de saison', 'Seasonal fruit'), S::url('fruits-legumes')],
                    ],
                ]),
                S::perks($theme, ['style' => 'tiles', 'items' => [
                    ['truck', $T('Deux tournées par jour', 'Two rounds a day'), $T('Le matin et le soir', 'Morning and evening')],
                    ['sprout', $T('38 producteurs', '38 producers'), $T('À moins de 80 km', 'Within 80 km')],
                    ['refresh-cw', $T('Frais ou remboursé', 'Fresh or refunded'), $T('Une photo suffit', 'A photo is enough')],
                    ['wallet', $T('Payez à la livraison', 'Pay on delivery'), $T('Ou par carte et mobile', 'Or by card and mobile')],
                ]]),
                S::products($theme, ['title' => $T('Dans tous les paniers', 'In every basket'), 'more' => [$T('Tout le magasin', 'Whole store'), $all], 'products' => ['tomates', 'fraises', 'pain', 'oeufs', 'avocats', 'miel', 'bananes', 'yaourt'], 'cols' => 4, 'ratio' => '4:3', 'gap' => 18, 'button_text' => $T('Ajouter', 'Add')]),
                S::deal($theme, [
                    'eyebrow' => $T('L’offre de la semaine', 'Deal of the week'), 'title' => $T('Le panier de saison à 24 € au lieu de 29', 'The seasonal basket for $24 instead of $29'), 'text' => $T('Six à huit légumes et deux fruits, choisis chaque lundi avec les producteurs. De quoi cuisiner quatre repas.', 'Six to eight vegetables and two fruits, chosen every Monday with our producers. Enough for four meals.'),
                    'date' => '2026-01-04T20:00', 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('min', 'min'), $T('s', 'sec')], 'expired' => $T('L’offre revient lundi.', 'The deal is back on Monday.'),
                    'product' => 'panier', 'buy' => $T('Ajouter le panier', 'Add the basket'), 'photo' => $ph('offre', 'Caisse de légumes de saison tenue à deux mains', 'Crate of seasonal vegetables held in two hands', 'shopping-cart'), 'tone' => 'primary',
                ]),
                S::categories($theme, ['title' => $T('Parcourir les rayons', 'Browse the aisles'), 'cols' => 4, 'ratio' => '1:1', 'gap' => 18]),
                S::products($theme, ['title' => $T('Sorti du four cette nuit', 'Out of the oven last night'), 'more' => [$T('Pain et petit déjeuner', 'Bread and breakfast'), S::url('boulangerie')], 'products' => ['pain', 'croissants', 'brioche', 'confiture'], 'cols' => 4, 'ratio' => '4:3', 'gap' => 18, 'bg' => 'light', 'button_text' => $T('Ajouter', 'Add')]),
                B::posts($theme, ['title' => $T('Que cuisiner ce soir ?', 'What’s for dinner?'), 'intro' => $T('Des recettes de vingt minutes, avec ce qu’il y a dans le panier.', 'Twenty-minute recipes with what’s in the basket.'), 'source' => 'latest', 'count' => 3, 'cols' => 3, 'bg' => 'white']),
                L::zones($theme, ['title' => $T('Livrons-nous chez vous ?', 'Do we deliver to you?'), 'bg' => 'light', 'radius' => [15, ' km', $T('autour du magasin', 'around the store')], 'zones' => [$T('Centre-ville', 'Downtown'), $T('Quartier de la gare', 'Station district'), $T('Les Jardins', 'The Gardens'), $T('Port et quais', 'Harbor and docks'), $T('Université', 'University'), $T('Zone d’activités', 'Business park'), $T('Colline nord', 'North Hill'), $T('Vieux bourg', 'Old Town')],
                    'note' => $T('Plus loin ? Écrivez-nous : une tournée s’ouvre dès dix foyers.', 'Further away? Write to us: we open a round as soon as ten homes ask.'), 'buttons' => [[$T('Voir les créneaux', 'See delivery times'), $delivery]]]),
            ]];

        $pages[] = ['key' => 'basket', 'slug' => $u('panier-de-la-semaine', 'weekly-basket'), 'title' => $T('Panier de la semaine', 'Weekly basket'),
            'description' => $T('Le contenu du panier de saison, ses formats et son fonctionnement, sans engagement.', 'What’s in the seasonal basket, its sizes and how it works, with no commitment.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Sans engagement', 'No commitment'), 'title' => $T('Le panier de la semaine', 'The weekly basket'), 'text' => $T('Vous ne choisissez pas, et c’est tant mieux : on redécouvre le chou-rave, on mange de saison, on jette moins.', 'You don’t choose, and that’s the point: rediscover kohlrabi, eat in season, waste less.'), 'photo' => $ph('panier-detail', 'Légumes de saison variés dans un cageot en bois', 'Assorted seasonal vegetables in a wooden crate', 'leaf'), 'tone' => 'primary']),
                S::spotlight($theme, ['product' => 'panier', 'bg' => 'white', 'button' => $T('Ajouter au panier', 'Add to cart')]),
                M::table($theme, ['title' => $T('Dans le panier en ce moment', 'In the basket right now'), 'rows' => [
                    [$T('Produit', 'Item'), $T('Quantité', 'Quantity'), $T('Producteur', 'Producer'), $T('Se garde', 'Keeps')],
                    [$T('Carottes', 'Carrots'), '800 g', $T('Ferme du Chêne', 'Oak Farm'), $T('2 semaines', '2 weeks')],
                    [$T('Poireaux', 'Leeks'), $T('1 botte', '1 bunch'), $T('Ferme du Chêne', 'Oak Farm'), $T('10 jours', '10 days')],
                    [$T('Épinards', 'Spinach'), '400 g', $T('Les Serres d’Anna', 'Anna’s Greenhouses'), $T('3 jours', '3 days')],
                    [$T('Pommes de terre', 'Potatoes'), '1,5 kg', $T('Domaine des Sables', 'Sandy Fields'), $T('1 mois', '1 month')],
                    [$T('Pommes', 'Apples'), '1 kg', $T('Vergers du Haut', 'Upper Orchards'), $T('3 semaines', '3 weeks')],
                ], 'note' => $T('La liste est mise à jour chaque lundi matin.', 'The list is updated every Monday morning.')]),
                B::faq($theme, ['title' => $T('Bon à savoir', 'Good to know'), 'bg' => 'white', 'items' => [
                    [$T('Puis-je retirer un légume ?', 'Can I leave something out?'), $T('Oui : écrivez dans la remarque ce que vous n’aimez pas, nous le remplaçons.', 'Yes: tell us in the order note what you don’t like and we will swap it.')],
                    [$T('Faut-il rendre le cageot ?', 'Do I return the crate?'), $T('Oui, au livreur suivant. Il sert une trentaine de fois.', 'Yes, to the next driver. Each one is used about thirty times.')],
                    [$T('Et si je pars en vacances ?', 'What if I’m away?'), $T('Rien à faire : vous commandez seulement quand vous le souhaitez.', 'Nothing to do: you only order when you want to.')],
                ]]),
            ]];

        $pages[] = ['key' => 'producers', 'slug' => $u('nos-producteurs', 'our-producers'), 'title' => $T('Nos producteurs', 'Our producers'),
            'description' => $T('Qui cultive, qui pétrit, qui affine : les femmes et les hommes derrière nos rayons.', 'Who grows, kneads and ages: the people behind our shelves.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Nos producteurs', 'Our producers'), 'title' => $T('Nous savons qui a fait quoi', 'We know who made what'), 'intro' => $T('Trente-huit fermes et ateliers, payés au prix qu’ils fixent et sous quinze jours.', 'Thirty-eight farms and workshops, paid the price they set, within fifteen days.')]),
                L::caseStudies($theme, ['bg' => 'white', 'items' => [
                    [...$ph('producteur-maraicher', 'Maraîcher dans son champ de légumes', 'Market gardener in a vegetable field', 'sprout'), $T('Légumes', 'Vegetables'), $T('Ferme du Chêne', 'Oak Farm'), $T('Paul et Awa cultivent quatre hectares sans chimie. Ils récoltent à la lampe, pour que les salades partent encore fraîches.', 'Paul and Awa farm four hectares without chemicals. They harvest by lamplight so the lettuce leaves still crisp.'), [['4 ha', $T('cultivés', 'farmed')], ['12 km', $T('du magasin', 'from the store')]]],
                    [...$ph('producteur-boulanger', 'Boulanger façonnant des pains', 'Baker shaping loaves', 'wheat'), $T('Pain', 'Bread'), $T('Le Fournil de nuit', 'The Night Bakery'), $T('Samir pétrit à deux heures du matin, avec un levain qu’il nourrit depuis onze ans.', 'Samir kneads at two in the morning with a starter he has been feeding for eleven years.'), [['20 h', $T('de fermentation', 'of fermentation')], ['3', $T('farines locales', 'local flours')]]],
                    [...$ph('producteur-fromager', 'Fromager contrôlant des meules en cave', 'Cheesemaker checking wheels in a cellar'), $T('Fromage', 'Cheese'), $T('La Cave de Marthe', 'Martha’s Cellar'), $T('Marthe affine quarante meules à la fois et les retourne à la main, deux fois par semaine.', 'Martha ages forty wheels at a time and turns them by hand, twice a week.'), [[$T('4 mois', '4 months'), $T('d’affinage', 'of aging')], ['26', $T('vaches, toutes nommées', 'cows, all named')]]],
                ]]),
                B::cta($theme, ['title' => $T('Vous produisez près d’ici ?', 'Do you produce nearby?'), 'text' => $T('Nous cherchons toujours de bons produits, même en petite quantité.', 'We are always looking for good products, even in small amounts.'), 'buttons' => [[$T('Présenter mes produits', 'Introduce my products'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'delivery', 'slug' => $u('livraison', 'delivery'), 'title' => $T('Livraison', 'Delivery'),
            'description' => $T('Créneaux, frais et zones de livraison, retrait au magasin.', 'Delivery times, costs and areas, and store pickup.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Livraison', 'Delivery'), 'title' => $T('Matin ou soir, vous choisissez', 'Morning or evening, you choose'), 'intro' => $T('Nos livreurs sont salariés et roulent à vélo cargo en centre-ville.', 'Our drivers are employees and ride cargo bikes downtown.')]),
                M::table($theme, ['title' => $T('Créneaux et frais', 'Times and costs'), 'bg' => 'white', 'rows' => [
                    [$T('Créneau', 'Slot'), $T('Commandez avant', 'Order by'), $T('Frais', 'Cost')],
                    [$T('7 h – 10 h', '7 – 10 am'), $T('20 h la veille', '8 pm the day before'), $T('3,50 €, offerts dès 50 €', '$3.50, free over $50')],
                    [$T('17 h – 20 h', '5 – 8 pm'), $T('Midi le jour même', 'Noon the same day'), $T('3,50 €, offerts dès 50 €', '$3.50, free over $50')],
                    [$T('Retrait au magasin', 'Store pickup'), $T('1 heure avant', '1 hour before'), $T('Gratuit', 'Free')],
                ]]),
                B::steps($theme, ['title' => $T('Comment ça se passe', 'How it works'), 'bg' => 'light', 'items' => [
                    [$T('Vous commandez', 'You order'), $T('En ligne, à l’heure qui vous arrange.', 'Online, whenever suits you.')],
                    [$T('Nous préparons', 'We pack'), $T('À l’aube, avec des sacs isothermes pour le frais.', 'At dawn, with insulated bags for chilled items.')],
                    [$T('Nous appelons', 'We call'), $T('Dix minutes avant d’arriver.', 'Ten minutes before we arrive.')],
                    [$T('Vous vérifiez', 'You check'), $T('Un produit ne va pas ? Le livreur le reprend.', 'Something not right? The driver takes it back.')],
                ]]),
                L::faqSearch($theme, ['items' => [
                    [$T('Je ne serai pas là, que faire ?', 'I won’t be home. What then?'), $T('Indiquez un voisin, un gardien ou un endroit à l’ombre dans la remarque de la commande.', 'Give us a neighbor, a concierge or a shady spot in the order note.')],
                    [$T('Puis-je payer en espèces ?', 'Can I pay cash?'), $T('Oui, à la livraison. Vous pouvez aussi payer en ligne par carte ou paiement mobile.', 'Yes, on delivery. You can also pay online by card or mobile payment.')],
                    [$T('Un produit manque dans mon colis', 'Something is missing'), $T('Écrivez-nous le jour même : remboursé ou livré à la tournée suivante.', 'Write to us the same day: refunded or delivered on the next round.')],
                ]]),
            ]];

        $pages[] = ['key' => 'pros', 'slug' => $u('professionnels', 'businesses'), 'title' => $T('Professionnels', 'Businesses'),
            'description' => $T('Restaurants, bureaux et écoles : livraison de produits frais en quantité, facture mensuelle.', 'Restaurants, offices and schools: fresh produce delivered in volume, monthly invoice.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Professionnels', 'Businesses'), 'title' => $T('Restaurants, bureaux, écoles', 'Restaurants, offices, schools'), 'intro' => $T('Les mêmes produits, en caisses, avec une facture par mois.', 'The same products by the crate, with one invoice a month.')]),
                B::pillars($theme, ['title' => $T('Ce que nous faisons pour vous', 'What we do for you'), 'bg' => 'white', 'items' => [
                    ['package', $T('Conditionnement en gros', 'Bulk packaging'), $T('Caisses de 5 et 10 kg, sans emballage individuel.', '5 and 10 kg crates with no individual wrapping.')],
                    ['coffee', $T('Corbeilles de fruits', 'Fruit baskets'), $T('Pour le bureau, chaque lundi avant 9 h.', 'For the office, every Monday before 9 am.')],
                    ['calendar', $T('Commandes régulières', 'Standing orders'), $T('La même liste chaque semaine, modifiable jusqu’à la veille.', 'The same list every week, editable until the day before.')],
                ]]),
                L::formSection($theme, ['anchor' => 'devis', 'title' => $T('Demander un tarif', 'Request pricing'), 'intro' => $T('Dites-nous ce que vous cuisinez et pour combien de personnes.', 'Tell us what you cook and for how many people.'), 'items' => [['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['mail', 'pro@exemple.org', 'mailto:pro@exemple.org']],
                    'form_name' => $T('Demande professionnelle', 'Business request'),
                    'fields' => [['text', $T('Établissement', 'Business name'), 'etablissement', true, '50'], ['email', 'E-mail', 'email', true, '50'], ['tel', $T('Téléphone', 'Phone'), 'telephone', false, '50'], ['select', $T('Activité', 'Type'), 'activite', true, '50', $T("Restaurant\nBureau\nÉcole\nAutre", "Restaurant\nOffice\nSchool\nOther")], ['textarea', $T('Vos besoins', 'What you need'), 'message', true, '100']],
                    'button' => $T('Envoyer', 'Send'), 'success' => $T('Merci ! Nous vous rappelons demain.', 'Thank you! We will call you tomorrow.')]),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('le-magasin', 'our-store'), 'title' => $T('Le magasin', 'Our store'),
            'description' => $T('Adresse, horaires et histoire de notre épicerie de quartier.', 'Address, hours and story of our neighborhood grocery.'),
            'sections' => [
                L::hours($theme, ['photo' => $store, 'title' => $T('Passez nous voir', 'Come and see us'), 'hours' => $hours, 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                B::stats($theme, ['items' => [[38, '', $T('producteurs', 'producers')], [2, '', $T('tournées par jour', 'rounds a day')], [94, ' %', $T('de produits locaux en été', 'local products in summer')], [0, '', $T('invendu jeté : tout est donné', 'food wasted: it is all donated')]]]),
                B::testimonials($theme, ['title' => $T('Ils font leurs courses ici', 'They shop here'), 'bg' => 'white', 'items' => [
                    [$T('Je commande à 19 h 50 et le pain est là au réveil. Je ne reviendrai pas en arrière.', 'I order at 7:50 pm and the bread is there when I wake up. There’s no going back.'), 'Nadia B.', $T('Maman de deux enfants', 'Mother of two')],
                    [$T('Les tomates ont le goût de celles de ma grand-mère. C’est tout dire.', 'The tomatoes taste like my grandmother’s. That says it all.'), 'Marc L.', $T('Retraité', 'Retired')],
                    [$T('Une corbeille de fruits le lundi, et plus personne n’est en retard à la réunion.', 'A fruit basket on Monday, and nobody is late for the meeting any more.'), 'Grace O.', $T('Cheffe de bureau', 'Office manager')],
                ]]),
            ]];

        $pages[] = ['key' => 'recipes', 'slug' => $u('recettes', 'recipes'), 'title' => $T('Recettes', 'Recipes'),
            'description' => $T('Des recettes simples et de saison, en vingt minutes.', 'Simple seasonal recipes in twenty minutes.'),
            'sections' => [
                L::pageTitle($theme, 'band', ['eyebrow' => $T('Recettes', 'Recipes'), 'title' => $T('Vingt minutes, pas plus', 'Twenty minutes, no more'), 'intro' => $T('Nous les cuisinons toutes avant de les publier.', 'We cook every one before we publish it.')]),
                B::posts($theme, ['source' => 'current', 'cols' => 3, 'bg' => 'white']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question sur une commande ou un produit ? Écrivez-nous ou appelez le magasin.', 'A question about an order or a product? Write to us or call the store.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Nous sommes au magasin', 'We’re at the store'), 'intro' => $T('Le plus rapide reste le téléphone, dès 8 h.', 'The quickest way is by phone, from 8 am.'), 'items' => [
                    ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('recettes', 'recipes'), 'title' => $T('Recettes', 'Recipes'),
                'categories' => ['plats' => $T('Plats', 'Mains'), 'douceurs' => $T('Douceurs', 'Sweets')],
                'posts' => [
                    ['key' => 'tartine', 'slug' => $u('tartines-avocat-oeuf', 'avocado-egg-toast'), 'category' => 'plats', 'title' => $T('Tartines avocat et œuf coulant', 'Avocado toast with a runny egg'), 'excerpt' => $T('Le dîner du dimanche soir, prêt en dix minutes.', 'Sunday night dinner, ready in ten minutes.'),
                        'photo' => $ph('recette-tartine', 'Tartine d’avocat et œuf sur du pain grillé', 'Avocado and egg on toasted bread', 'utensils'), 'heading' => $T('Pour deux personnes', 'Serves two'),
                        'body' => [$T('Deux grandes tranches de pain au levain, un avocat mûr, deux œufs, un demi-citron, sel et piment.', 'Two large slices of sourdough, one ripe avocado, two eggs, half a lemon, salt and chili.'), $T('Faites cuire les œufs six minutes dans l’eau bouillante, puis passez-les sous l’eau froide. Grillez le pain pendant ce temps.', 'Boil the eggs for six minutes, then run them under cold water. Toast the bread meanwhile.'), $T('Écrasez l’avocat à la fourchette avec le citron, étalez, posez l’œuf ouvert en deux. Mangez tout de suite.', 'Mash the avocado with a fork and the lemon, spread, and top with the halved egg. Eat right away.')]],
                    ['key' => 'soupe', 'slug' => $u('soupe-de-carottes', 'carrot-soup'), 'category' => 'plats', 'title' => $T('Soupe de carottes au gingembre', 'Carrot and ginger soup'), 'excerpt' => $T('Avec les carottes du panier, et leurs fanes pour la décoration.', 'With the carrots from the basket, and their tops to garnish.'),
                        'photo' => $ph('recette-soupe', 'Bol de soupe de légumes orange', 'Bowl of orange vegetable soup', 'utensils'), 'heading' => $T('Pour quatre personnes', 'Serves four'),
                        'body' => [$T('Huit cents grammes de carottes, un oignon, un morceau de gingembre, un litre d’eau, une cuillère d’huile d’olive.', 'Eight hundred grams of carrots, one onion, a piece of ginger, one liter of water, a spoon of olive oil.'), $T('Faites revenir l’oignon et le gingembre, ajoutez les carottes en rondelles et l’eau. Quinze minutes à petits bouillons.', 'Soften the onion and ginger, add the sliced carrots and water. Simmer for fifteen minutes.'), $T('Mixez, salez, terminez avec un filet d’huile et les fanes hachées.', 'Blend, season and finish with a drizzle of oil and the chopped tops.')]],
                    ['key' => 'fraises', 'slug' => $u('fraises-yaourt-miel', 'strawberries-yogurt-honey'), 'category' => 'douceurs', 'title' => $T('Fraises, yaourt et miel', 'Strawberries, yogurt and honey'), 'excerpt' => $T('Trois produits, aucune cuisson.', 'Three ingredients, no cooking.'),
                        'photo' => $ph('recette-fraises', 'Coupe de yaourt aux fraises', 'Bowl of yogurt with strawberries', 'utensils'), 'quote' => $T('« Une fraise se lave avant d’être équeutée, jamais après. »', '“Wash strawberries before you hull them, never after.”'),
                        'body' => [$T('Coupez les fraises en quatre, ajoutez une cuillère de miel et laissez reposer dix minutes : elles font leur propre sirop.', 'Quarter the strawberries, add a spoon of honey and leave for ten minutes: they make their own syrup.'), $T('Versez sur un yaourt bien froid. Quelques miettes de brioche grillée, et c’est un dessert du dimanche.', 'Pour over cold yogurt. Add a few toasted brioche crumbs and it’s a Sunday dessert.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Tous les rayons', 'All aisles'), 'url' => $all], ['label' => $T('Panier de la semaine', 'Weekly basket'), 'url' => $basket], ['label' => $T('Producteurs', 'Producers'), 'url' => $farms],
                    ['label' => $T('Recettes', 'Recipes'), 'url' => $recipes], ['label' => $T('Livraison', 'Delivery'), 'url' => $delivery],
                ],
                'hours' => $hours,
                'cta_label' => $T('Faire mes courses', 'Start shopping'), 'cta_url' => $all,
                'footer_text' => $T('L’épicerie de quartier en ligne : des produits frais et locaux, livrés matin et soir.', 'The neighborhood grocery, online: fresh local food delivered morning and evening.'),
                'footer_links' => [
                    ['label' => $T('Fruits et légumes', 'Fruit and vegetables'), 'url' => S::url('fruits-legumes')], ['label' => $T('Crémerie et œufs', 'Dairy and eggs'), 'url' => S::url('cremerie')], ['label' => $T('Professionnels', 'Businesses'), 'url' => $u('/professionnels', '/businesses')],
                    ['label' => $T('Le magasin', 'Our store'), 'url' => $u('/le-magasin', '/our-store')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
