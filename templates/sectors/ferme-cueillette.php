<?php

/*
 * Pack « Ferme de cueillette » (secteur Agriculture et alimentation) : 8 pages, en français et en anglais.
 * Structure propre, tournée vers la sortie en famille : accueil au titre géant typographique
 * (mots qui changent au fil des saisons), horaires du jour, calendrier des cueillettes en
 * tableau, activités en grille « bento », tarifs façon ardoise, fêtes de la ferme, avis,
 * galerie en mosaïque ; calendrier par saison, ateliers en cartes à retourner, boutique,
 * anniversaires avec réservation, accès, journal. Prix, horaires et noms sont des exemples.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Agriculture et alimentation', 'en' => 'Farming and food'],
        'icon' => 'sprout',
        'keywords' => ['cueillette', 'ferme de cueillette', 'libre-service', 'agritourisme', 'ferme pédagogique', 'labyrinthe de maïs', 'fraises', 'potirons', 'sortie en famille', 'pick your own', 'u-pick farm', 'agritourism', 'corn maze', 'pumpkin patch', 'petting farm', 'family day out'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $calendar = $u('/calendrier-des-cueillettes', '/picking-calendar');
        $visits = $u('/visites-et-ateliers', '/tours-and-workshops');
        $shop = $u('/boutique-de-la-ferme', '/farm-shop');
        $parties = $u('/anniversaires-et-groupes', '/parties-and-groups');
        $access = $u('/horaires-et-acces', '/hours-and-directions');
        $journal = $u('/journal-de-la-ferme', '/farm-journal');
        $contact = '/contact';

        $p = fn (string $slot, string $icon, string $fr, string $en) => ['ferme-cueillette-'.$slot, $icon, $T($fr, $en)];
        $strawberries = $p('fraises', 'heart', 'Enfant cueillant des fraises rouges dans un rang de fraisiers', 'Child picking red strawberries in a row of strawberry plants');
        $raspberries = $p('framboises', 'leaf', 'Mains cueillant des framboises mûres sur des cannes', 'Hands picking ripe raspberries from the canes');
        $apples = $p('pommes', 'tree-pine', 'Panier en osier rempli de pommes sous un pommier du verger', 'Wicker basket full of apples under an orchard tree');
        $pumpkins = $p('potirons', 'sun', 'Champ de potirons orange avant la récolte d’automne', 'Field of orange pumpkins before the autumn harvest');
        $sunflowers = $p('tournesols', 'flower-2', 'Champ de tournesols en fleurs sous un ciel bleu', 'Field of blooming sunflowers under a blue sky');
        $family = $p('famille-panier', 'users', 'Famille marchant entre les rangs avec des paniers de fruits', 'Family walking between rows carrying baskets of fruit');
        $maze = $p('labyrinthe', 'map', 'Allée d’un labyrinthe de maïs haut en plein été', 'Path through a tall corn maze in midsummer');
        $animals = $p('animaux', 'baby', 'Enfants caressant des chèvres dans un enclos de ferme', 'Children petting goats in a farm pen');
        $snack = $p('gouter', 'cake', 'Goûter de crêpes et jus de pommes sur une table en bois dans un pré', 'Snack of crepes and apple juice on a wooden table in a meadow');
        $workshop = $p('atelier', 'chef-hat', 'Enfants préparant de la confiture avec une animatrice dans une cuisine de ferme', 'Children making jam with an instructor in a farm kitchen');
        $wagon = $p('remorque', 'tractor', 'Tracteur tirant une remorque de visiteurs dans les champs', 'Tractor pulling a wagon of visitors through the fields');
        $harvestFest = $p('fete-recolte', 'party-popper', 'Fête de la récolte avec stands et bottes de paille dans une cour de ferme', 'Harvest festival with stalls and straw bales in a farmyard');
        $school = $p('groupe-scolaire', 'school', 'Groupe d’écoliers écoutant un fermier devant une serre', 'Group of schoolchildren listening to a farmer outside a greenhouse');

        $reviews = ['eyebrow' => $T('Avis des visiteurs', 'Visitor reviews'), 'title' => $T('Des paniers pleins et des sourires', 'Full baskets and big smiles'), 'score' => $T('4,8 / 5 · 1 150 avis', '4.8 / 5 · 1,150 reviews'), 'items' => [
            [$T('Nos enfants ont cueilli leurs premières fraises et fini au labyrinthe : une journée parfaite, et des fruits bien meilleurs qu’en magasin.', 'Our kids picked their first strawberries and ended up in the corn maze: a perfect day, and fruit far better than in stores.'), '[Prénom Nom]', $T('Famille, 2 enfants', 'Family with 2 kids')],
            [$T('Les rangs sont bien indiqués, on sait tout de suite où cueillir. La pesée à la sortie est rapide, même le dimanche.', 'Rows are clearly marked, so you know right away where to pick. Weighing on the way out is quick, even on Sundays.'), '[Prénom Nom]', $T('Habituée du dimanche', 'Sunday regular')],
            [$T('Anniversaire de ma fille à la ferme : atelier confiture, goûter dans le pré et chèvres à nourrir. Les invités en parlent encore.', 'My daughter’s birthday at the farm: jam workshop, snack in the meadow and goats to feed. The guests still talk about it.'), '[Prénom Nom]', $T('Maman d’une petite fille de 7 ans', 'Mom of a 7-year-old')],
            [$T('Sortie scolaire très bien préparée : les élèves ont semé, cueilli et compris d’où viennent les légumes.', 'A very well-prepared school trip: pupils sowed, picked and understood where vegetables come from.'), '[Prénom Nom]', $T('Enseignante, classe de CE1', 'Second-grade teacher')],
        ]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Ferme de cueillette en libre-service : fraises, pommes, potirons et tournesols à cueillir en famille, labyrinthe de maïs, ferme pédagogique et fêtes de saison.', 'Pick-your-own farm: strawberries, apples, pumpkins and sunflowers to pick as a family, corn maze, petting farm and seasonal festivals.'),
            'sections' => [
                ...(($o['layout'] ?? null) === 'tournesol'
                    // Variante du catalogue : écran scindé, la photo d'accueil propre au modèle dès le premier écran.
                    ? [L::splitScreen($theme, ['tone' => 'light',
                        'photo' => $p('accueil-tournesols', 'sun', 'Champ de tournesols en fleurs sous un ciel d’été', 'Field of blooming sunflowers under a summer sky'),
                        'eyebrow' => $T('Ferme de cueillette · ouverte de mai à octobre', 'Pick-your-own farm · open May to October'),
                        'title' => $T('Cueillez vous-même, en famille', 'Pick your own, as a family'),
                        'text' => $T('Fraises, pommes, potirons et tournesols à cueillir en plein champ. Paniers fournis, rangs fléchés, pesée à la sortie, et un goûter dans le pré pour finir la journée.', 'Strawberries, apples, pumpkins and sunflowers to pick right in the field. Baskets provided, rows signposted, weighed on the way out, and a snack in the meadow to end the day.'),
                        'buttons' => [[$T('Que cueille-t-on cette semaine ?', 'What’s in season this week?'), $calendar], [$T('Horaires et accès', 'Hours and directions'), $access]],
                    ])]
                    : [L::typeHero($theme, [
                    'bg' => 'light',
                    'eyebrow' => $T('Ferme de cueillette · ouverte de mai à octobre', 'Pick-your-own farm · open May to October'),
                    'lines' => [$T('Cueillez', 'Pick'), $T('vous-même', 'your own'), $T('en famille', 'as a family')],
                    'animated' => [$T('Au fil des saisons :', 'Season after season:'), [$T('fraises', 'strawberries'), $T('pommes', 'apples'), $T('potirons', 'pumpkins'), $T('tournesols', 'sunflowers')], $T('à cueillir en plein champ.', 'to pick right in the field.')],
                    'text' => $T('Paniers fournis, rangs fléchés, pesée à la sortie. Ajoutez le labyrinthe de maïs, les animaux de la ferme et un goûter dans le pré : la journée est faite.', 'Baskets provided, rows signposted, weighed on the way out. Add the corn maze, the farm animals and a snack in the meadow, and your day is made.'),
                    'buttons' => [[$T('Que cueille-t-on cette semaine ?', 'What’s in season this week?'), $calendar], [$T('Horaires et accès', 'Hours and directions'), $access]],
                    'photo' => $family,
                ])]),
                L::hours($theme, [
                    'eyebrow' => $T('Ouvert aujourd’hui', 'Open today'), 'title' => $T('Les champs vous attendent', 'The fields are waiting for you'),
                    'intro' => $T('Horaires de la saison de cueillette. Par forte pluie ou orage, les champs ferment : l’info est mise à jour chaque matin à 8 h.', 'Picking-season hours. In heavy rain or storms the fields close: updates are posted every morning at 8 am.'),
                    'photo' => $p('ouvert', 'store', 'Entrée de la ferme avec une ardoise « cueillette du jour » et des paniers empilés', 'Farm entrance with a “picking today” chalkboard and stacked baskets'),
                    'hours' => [
                        [$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h – 19 h', '9 am – 7 pm')],
                        [$T('Samedi et dimanche', 'Saturday and Sunday'), $T('8 h 30 – 19 h 30', '8:30 am – 7:30 pm'), true],
                        [$T('Jours fériés', 'Public holidays'), $T('9 h – 19 h', '9 am – 7 pm')],
                        [$T('Novembre – avril', 'November – April'), $T('Boutique le samedi, 9 h – 13 h', 'Shop on Saturdays, 9 am – 1 pm')],
                    ],
                    'items' => [['sprout', $T('À cueillir aujourd’hui : fraises, framboises, haricots verts', 'Ready today: strawberries, raspberries, green beans')], ['shopping-bag', $T('Paniers et cagettes prêtés à l’accueil', 'Baskets and crates lent at the entrance')], ['car', $T('Grand parking gratuit, places pour poussettes', 'Large free parking, stroller-friendly')]],
                ]),
                M::table($theme, ['eyebrow' => $T('Calendrier', 'Calendar'), 'title' => $T('Quand cueillir quoi ?', 'When to pick what?'), 'intro' => $T('Les dates varient d’une à deux semaines selon la météo : vérifiez la cueillette du jour avant de venir.', 'Dates shift by one or two weeks depending on the weather: check what’s ready before you come.'), 'bg' => 'light',
                    'rows' => [
                        [$T('Produit', 'Crop'), $T('Saison', 'Season'), $T('Meilleure période', 'Peak'), $T('Notre conseil', 'Our tip')],
                        [$T('Fraises', 'Strawberries'), $T('mai – juillet', 'May – July'), $T('juin', 'June'), $T('Venez le matin, avant la chaleur', 'Come in the morning, before the heat')],
                        [$T('Framboises', 'Raspberries'), $T('juin – septembre', 'June – September'), $T('juillet', 'July'), $T('Prenez une barquette rigide', 'Bring a firm punnet')],
                        [$T('Haricots verts', 'Green beans'), $T('juillet – septembre', 'July – September'), $T('août', 'August'), $T('Cueillez-les fins, sans grains visibles', 'Pick them thin, before the beans bulge')],
                        [$T('Tournesols', 'Sunflowers'), $T('juillet – septembre', 'July – September'), $T('août', 'August'), $T('Sécateur prêté à l’accueil', 'Pruners lent at the entrance')],
                        [$T('Pommes et poires', 'Apples and pears'), $T('août – octobre', 'August – October'), $T('septembre', 'September'), $T('Tournez le fruit, ne tirez pas', 'Twist the fruit, don’t pull')],
                        [$T('Potirons et courges', 'Pumpkins and squash'), $T('septembre – octobre', 'September – October'), $T('octobre', 'October'), $T('Gardez 5 cm de tige', 'Keep 2 inches of stem')],
                    ],
                    'note' => $T('Calendrier indicatif, mis à jour chaque semaine sur la page « Calendrier des cueillettes ».', 'Indicative calendar, updated every week on the “Picking calendar” page.')]),
                L::bento($theme, ['eyebrow' => $T('Sur place', 'On site'), 'title' => $T('Bien plus qu’une cueillette', 'Much more than picking'), 'intro' => $T('Prévoyez la journée : il y a de quoi occuper les petits comme les grands.', 'Plan for the whole day: there is plenty for little ones and grown-ups alike.'), 'rows' => [
                    [['photo', 60, $maze, $T('Le labyrinthe de maïs', 'The corn maze'), $T('Un nouveau tracé chaque été, avec une chasse aux énigmes pour les enfants.', 'A new layout every summer, with a riddle hunt for kids.')], ['stat', 40, $T('3 ha', '7 acres'), $T('de maïs à explorer, de juillet à octobre', 'of corn to explore, July to October'), 'accent']],
                    [['photo', 34, $animals, $T('La ferme pédagogique', 'The petting farm'), $T('Chèvres, poules, lapins et ânes à nourrir.', 'Goats, hens, rabbits and donkeys to feed.')], ['photo', 33, $workshop, $T('Les ateliers', 'Workshops'), $T('Confiture, pain, jus de pommes pressé.', 'Jam, bread and fresh-pressed apple juice.')], ['color', 33, 'tractor', $T('Balade en remorque', 'Wagon ride'), $T('Le tour des champs en tracteur, toutes les heures le week-end.', 'A tractor tour of the fields, every hour on weekends.'), 'dark']],
                    [['photo', 50, $snack, $T('Les goûters à la ferme', 'Farm snacks'), $T('Crêpes, glaces aux fruits du jour et jus maison.', 'Crepes, ice cream made with today’s fruit, house juice.')], ['color', 50, 'utensils', $T('Aire de pique-nique', 'Picnic area'), $T('Tables à l’ombre des noyers, jeux en bois et toilettes avec table à langer.', 'Tables in the shade of walnut trees, wooden games and restrooms with changing tables.'), 'light']],
                ]]),
                L::priceList($theme, ['eyebrow' => $T('Tarifs', 'Prices'), 'title' => $T('Vous payez ce que vous cueillez', 'You pay for what you pick'), 'intro' => $T('Pesée à la sortie, paiement par carte bancaire ou en espèces. Entrée des champs gratuite.', 'Weighed on the way out, pay by card or cash. Free entry to the fields.'), 'groups' => [
                    [$T('Cueillette au poids', 'Picking by weight'), [
                        [$T('Fraises', 'Strawberries'), $T('6,50 € / kg', '$4.50 / lb'), $T('Gariguette, Charlotte et Mara des bois', 'Sweet early and everbearing varieties'), $T('En ce moment', 'Now')],
                        [$T('Framboises', 'Raspberries'), $T('11 € / kg', '$7 / lb'), $T('Variétés d’été puis d’automne', 'Summer then fall varieties')],
                        [$T('Pommes et poires', 'Apples and pears'), $T('2,80 € / kg', '$1.90 / lb'), $T('Huit variétés, du croquant au fondant', 'Eight varieties, from crisp to mellow')],
                        [$T('Potirons et courges', 'Pumpkins and squash'), $T('1,90 € / kg', '$0.90 / lb'), $T('Potimarron, butternut, citrouille à sculpter', 'Red kuri, butternut, carving pumpkins')],
                        [$T('Tournesols', 'Sunflowers'), $T('1,50 € la tige', '$1.50 a stem'), $T('Sécateur prêté à l’accueil', 'Pruners lent at the entrance')],
                    ]],
                    [$T('Entrées et activités', 'Admission and activities'), [
                        [$T('Labyrinthe de maïs', 'Corn maze'), $T('7 €', '$9'), $T('Gratuit pour les moins de 3 ans', 'Free for under-3s')],
                        [$T('Ferme pédagogique', 'Petting farm'), $T('5 €', '$7'), $T('Sachet de nourriture pour les animaux compris', 'Animal feed bag included')],
                        [$T('Pass journée', 'Day pass'), $T('10 €', '$14'), $T('Labyrinthe, animaux et balade en remorque', 'Maze, animals and wagon ride'), $T('Le plus choisi', 'Most popular')],
                        [$T('Atelier enfant', 'Kids’ workshop'), $T('12 €', '$15'), $T('1 h 30, pot de confiture à emporter', '90 min, take-home jar of jam')],
                    ]],
                ]]),
                B::events($theme, ['icon' => 'party-popper', 'eyebrow' => $T('Fêtes de la ferme', 'Farm festivals'), 'title' => $T('Quatre rendez-vous à ne pas manquer', 'Four dates not to miss'), 'bg' => 'light', 'items' => [
                    [$T('Fête de la fraise', 'Strawberry festival'), $T('Premier week-end de juin', 'First weekend of June'), $T('Concours de tartes, cueillette en musique et marché des producteurs', 'Pie contest, picking with live music and a growers’ market')],
                    [$T('Nuit du labyrinthe', 'Maze by night'), $T('Deux vendredis d’août, dès 20 h 30', 'Two Fridays in August, from 8:30 pm'), $T('Le labyrinthe à la lampe frontale, sur réservation', 'The maze by headlamp, booking required')],
                    [$T('Pressée de pommes', 'Apple pressing day'), $T('Fin septembre', 'Late September'), $T('Pressez votre jus à l’ancienne et repartez avec vos bouteilles', 'Press your own juice the old-fashioned way and take your bottles home')],
                    [$T('Fête des potirons', 'Pumpkin festival'), $T('Dernier week-end d’octobre', 'Last weekend of October'), $T('Sculpture de citrouilles, soupe au feu de bois et balade costumée', 'Pumpkin carving, wood-fired soup and a costume parade')],
                ]]),
                L::reviews($theme, $reviews + ['bg' => 'white']),
                C::gallery($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Une saison à la ferme', 'A season at the farm'), 'all' => $T('Tout', 'All'), 'cols' => 3, 'bg' => 'light', 'photos' => [
                    [...$strawberries, $T('Cueillette', 'Picking')],
                    [...$sunflowers, $T('Cueillette', 'Picking')],
                    [...$animals, $T('Animaux', 'Animals')],
                    [...$apples, $T('Cueillette', 'Picking')],
                    [...$maze, $T('Activités', 'Activities')],
                    [...$harvestFest, $T('Fêtes', 'Festivals')],
                    [...$raspberries, $T('Cueillette', 'Picking')],
                    [...$wagon, $T('Activités', 'Activities')],
                    [...$pumpkins, $T('Fêtes', 'Festivals')],
                    [...$school, $T('Activités', 'Activities')],
                    [...$snack, $T('Activités', 'Activities')],
                ]]),
            ]];

        $pages[] = ['key' => 'calendar', 'slug' => $u('calendrier-des-cueillettes', 'picking-calendar'), 'title' => $T('Calendrier des cueillettes', 'Picking calendar'),
            'description' => $T('Que cueillir et quand ? Fraises au printemps, framboises et tournesols l’été, pommes et potirons à l’automne : calendrier, variétés et conseils de cueillette.', 'What to pick and when? Strawberries in spring, raspberries and sunflowers in summer, apples and pumpkins in fall: calendar, varieties and picking tips.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Calendrier', 'Calendar'), 'title' => $T('La saison, rang par rang', 'The season, row by row'), 'intro' => $T('Chaque lundi, nous mettons à jour ce qui est prêt à cueillir. La nature garde le dernier mot.', 'Every Monday we update what is ready to pick. Nature has the final say.')]),
                L::tabs($theme, ['eyebrow' => $T('Saisons', 'Seasons'), 'title' => $T('Ce qui pousse en ce moment', 'What’s growing right now'), 'intro' => $T('Choisissez une saison pour voir les variétés et le meilleur moment pour venir.', 'Pick a season to see the varieties and the best time to come.'),
                    'photo' => $p('saisons', 'sprout', 'Cagettes en bois remplies de fruits et légumes de saison sur une table de ferme', 'Wooden crates filled with seasonal fruit and vegetables on a farm table'),
                    'items' => [
                        [$T('Printemps', 'Spring'), L::listHtml($T('Fin mai, les premiers rangs de fraises ouvrent ; les fleurs suivent de près.', 'In late May the first strawberry rows open, with flowers close behind.'), [[$T('Fraises', 'Strawberries'), $T('Gariguette précoce, puis Charlotte', 'early varieties, then mid-season')], [$T('Fleurs', 'Flowers'), $T('pivoines et renoncules à couper', 'cutting peonies and ranunculus')], [$T('Rhubarbe', 'Rhubarb'), $T('tiges à tirer, pas à couper', 'stalks to pull, not cut')]])],
                        [$T('Été', 'Summer'), L::listHtml($T('La pleine saison : venez tôt le week-end, les rangs les plus chargés partent vite.', 'Peak season: come early on weekends, the best rows go fast.'), [[$T('Framboises et mûres', 'Raspberries and blackberries'), $T('de juillet à septembre', 'July to September')], [$T('Légumes', 'Vegetables'), $T('haricots verts, courgettes, tomates anciennes', 'green beans, zucchini, heirloom tomatoes')], [$T('Tournesols', 'Sunflowers'), $T('à couper soi-même dès la fin juillet', 'cut your own from late July')]])],
                        [$T('Automne', 'Fall'), L::listHtml($T('Le verger et le champ de potirons prennent le relais jusqu’à la Toussaint.', 'The orchard and pumpkin patch take over until early November.'), [[$T('Pommes', 'Apples'), $T('huit variétés de fin août à octobre', 'eight varieties, late August to October')], [$T('Poires', 'Pears'), $T('Williams puis Conférence', 'Bartlett then Bosc')], [$T('Potirons et courges', 'Pumpkins and squash'), $T('en octobre, citrouilles à sculpter comprises', 'in October, carving pumpkins included')]])],
                    ]]),
                M::table($theme, ['eyebrow' => $T('Semaine type', 'Typical week'), 'title' => $T('Variétés et maturité', 'Varieties and ripeness'), 'bg' => 'light', 'rows' => [
                    [$T('Variété', 'Variety'), $T('Goût', 'Flavor'), $T('Idéale pour', 'Best for'), $T('Disponible', 'Available')],
                    [$T('Fraise Gariguette', 'Early strawberry'), $T('Acidulée, parfumée', 'Tangy, fragrant'), $T('À croquer', 'Eating fresh'), $T('fin mai – mi-juin', 'late May – mid-June')],
                    [$T('Fraise Mara des bois', 'Everbearing strawberry'), $T('Goût de fraise des bois', 'Wild-strawberry flavor'), $T('Confitures', 'Jam'), $T('juin – septembre', 'June – September')],
                    [$T('Pomme Reine des reinettes', 'Russet apple'), $T('Sucrée, acidulée', 'Sweet-tart'), $T('Tartes', 'Pies'), $T('septembre', 'September')],
                    [$T('Pomme Gala', 'Gala apple'), $T('Douce, croquante', 'Sweet, crisp'), $T('Goûters', 'Snacks'), $T('fin août – septembre', 'late August – September')],
                    [$T('Potimarron', 'Red kuri squash'), $T('Note de châtaigne', 'Chestnut notes'), $T('Soupes et purées', 'Soups and mash'), $T('octobre', 'October')],
                ], 'note' => $T('Disponibilités indicatives : la cueillette du jour est affichée à l’entrée de la ferme et en haut du site.', 'Indicative availability: today’s picking is posted at the farm entrance and at the top of the website.')]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Avant de venir cueillir', 'Before you come picking'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Faut-il apporter ses paniers ?', 'Should I bring my own baskets?'), $T('Non, nous prêtons paniers et cagettes à l’accueil. Vos propres contenants sont les bienvenus : nous les pesons à vide à l’arrivée.', 'No, we lend baskets and crates at the entrance. Your own containers are welcome: we weigh them empty when you arrive.')],
                    [$T('Peut-on goûter dans les rangs ?', 'Can we taste in the rows?'), $T('Une fraise pour goûter, bien sûr ! Pour le reste, tout ce qui est cueilli est pesé à la sortie.', 'A strawberry to taste, of course! Otherwise, everything picked is weighed on the way out.')],
                    [$T('Que se passe-t-il s’il pleut ?', 'What happens if it rains?'), $T('Sous une petite pluie, on cueille. En cas d’orage ou de forte pluie, les champs ferment : l’info est publiée à 8 h.', 'In light rain, we pick. In storms or heavy rain the fields close: we post updates at 8 am.')],
                    [$T('Les chiens sont-ils acceptés ?', 'Are dogs allowed?'), $T('Pour des raisons d’hygiène, les chiens ne vont pas dans les champs ; ils sont acceptés en laisse sur le parking et l’aire de pique-nique.', 'For hygiene reasons, dogs don’t go into the fields; they are welcome on a leash in the parking lot and picnic area.')],
                    [$T('Les poussettes passent-elles ?', 'Can strollers get through?'), $T('Les allées principales sont stabilisées. Dans les rangs de fraises, un porte-bébé est plus pratique.', 'Main paths are firm. In the strawberry rows, a baby carrier is easier.')],
                ]]),
            ]];

        $pages[] = ['key' => 'visits', 'slug' => $u('visites-et-ateliers', 'tours-and-workshops'), 'title' => $T('Visites et ateliers', 'Tours and workshops'),
            'description' => $T('Visites de la ferme pédagogique, ateliers confiture, pain et potager pour les enfants, sorties scolaires : programmes, durées, âges et tarifs.', 'Petting farm tours, jam, bread and garden workshops for kids, school field trips: programs, lengths, ages and prices.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Visites et ateliers', 'Tours and workshops'), 'title' => $T('Apprendre les mains dans la terre', 'Learning with your hands in the soil'), 'intro' => $T('Des ateliers courts, concrets et gourmands, animés par l’équipe de la ferme.', 'Short, hands-on and tasty workshops, led by the farm team.')]),
                L::flip($theme, ['eyebrow' => $T('Ateliers', 'Workshops'), 'title' => $T('Retournez une carte pour le détail', 'Flip a card for details'), 'items' => [
                    ['baby', $T('Les animaux de la ferme', 'Farm animals'), $T('Nourrir, brosser, ramasser les œufs.', 'Feed, brush, collect the eggs.'), $T('Dès 2 ans · 1 h', 'Age 2+ · 1 hour'), $T('Les enfants suivent la soigneuse : biberon des chevreaux au printemps, œufs du poulailler et brossage des ânes.', 'Kids follow the animal keeper: bottle-feeding kids in spring, collecting eggs and brushing the donkeys.'), $T('Réserver', 'Book'), $contact],
                    ['chef-hat', $T('Atelier confiture', 'Jam workshop'), $T('Du champ au pot en 1 h 30.', 'From field to jar in 90 minutes.'), $T('Dès 5 ans · 1 h 30', 'Age 5+ · 90 min'), $T('Cueillette des fruits, équeutage, cuisson surveillée et étiquette à dessiner. Chacun repart avec son pot.', 'Picking the fruit, hulling, supervised cooking and a label to draw. Everyone takes a jar home.'), $T('Réserver', 'Book'), $contact],
                    ['wheat', $T('Du blé au pain', 'From wheat to bread'), $T('Moudre, pétrir, cuire au four à bois.', 'Grind, knead, bake in the wood oven.'), $T('Dès 6 ans · 2 h', 'Age 6+ · 2 hours'), $T('On moud le grain au moulin à main, on pétrit sa boule et on la cuit dans le four à bois de la ferme.', 'We grind grain in a hand mill, knead our own loaf and bake it in the farm’s wood-fired oven.'), $T('Réserver', 'Book'), $contact],
                    ['sprout', $T('Petit potager', 'Little gardeners'), $T('Semer, planter, arroser.', 'Sow, plant, water.'), $T('Dès 4 ans · 1 h', 'Age 4+ · 1 hour'), $T('Chaque enfant sème ses graines dans un pot biodégradable et plante un légume dans le potager des visiteurs.', 'Each child sows seeds in a compostable pot and plants a vegetable in the visitors’ garden.'), $T('Réserver', 'Book'), $contact],
                ]]),
                B::pricing($theme, ['eyebrow' => $T('Formules', 'Packages'), 'title' => $T('Visiter la ferme', 'Visiting the farm'), 'url' => $parties, 'items' => [
                    [$T('Visite libre', 'Self-guided'), $T('5', '7'), $T('€', '$'), $T('/ personne', '/ person'), $T('À votre rythme, plan de la ferme fourni.', 'At your own pace, farm map provided.'), [$T('Ferme pédagogique', 'Petting farm'), $T('Sachet de nourriture', 'Animal feed bag'), $T('-Atelier encadré', '-Guided workshop')], $T('Voir les horaires', 'See opening hours')],
                    [$T('Visite guidée', 'Guided tour'), $T('9', '12'), $T('€', '$'), $T('/ personne', '/ person'), $T('Avec un fermier, le samedi à 10 h 30 et 15 h.', 'With a farmer, Saturdays at 10:30 am and 3 pm.'), [$T('Ferme pédagogique', 'Petting farm'), $T('Balade en remorque', 'Wagon ride'), $T('Dégustation de saison', 'Seasonal tasting')], $T('Réserver', 'Book'), true, $T('Le samedi', 'Saturdays')],
                    [$T('Sortie scolaire', 'School trip'), $T('7', '9'), $T('€', '$'), $T('/ élève', '/ pupil'), $T('Du lundi au vendredi, gratuit pour les accompagnateurs.', 'Monday to Friday, free for chaperones.'), [$T('Visite et un atelier', 'Tour and one workshop'), $T('Livret pédagogique', 'Activity booklet'), $T('Aire de pique-nique abritée', 'Covered picnic area')], $T('Demander un devis', 'Request a quote')],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Écoles et centres de loisirs', 'Schools and day camps'), 'title' => $T('Le déroulé d’une sortie scolaire', 'How a school trip works'), 'bg' => 'light', 'items' => [
                    [$T('Accueil et consignes', 'Welcome and safety talk'), $T('Lavage des mains, présentation de la ferme et répartition en petits groupes.', 'Hand washing, farm introduction and small groups.')],
                    [$T('Tour des animaux', 'Animal tour'), $T('Les élèves nourrissent les animaux et découvrent ce qu’ils mangent.', 'Pupils feed the animals and learn what they eat.')],
                    [$T('Atelier au choix', 'Workshop of your choice'), $T('Potager, confiture ou pain, adapté au niveau de la classe.', 'Garden, jam or bread, adapted to the grade level.')],
                    [$T('Cueillette et retour', 'Picking and wrap-up'), $T('Chaque élève cueille un fruit de saison à rapporter à la maison.', 'Each pupil picks a seasonal fruit to take home.')],
                ]]),
            ]];

        $pages[] = ['key' => 'shop', 'slug' => $u('boutique-de-la-ferme', 'farm-shop'), 'title' => $T('Boutique de la ferme', 'Farm shop'),
            'description' => $T('Boutique de la ferme : fruits et légumes cueillis du matin, confitures, jus de pommes, miel et paniers de saison, ouverte toute l’année le samedi matin.', 'Farm shop: fruit and vegetables picked this morning, jams, apple juice, honey and seasonal boxes, open year-round on Saturday mornings.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Boutique', 'Farm shop'), 'title' => $T('Pas le temps de cueillir ?', 'No time to pick?'), 'intro' => $T('Nous cueillons pour vous : fruits du matin, légumes, et tout ce que nous transformons à la ferme.', 'We pick for you: this morning’s fruit, vegetables, and everything we make at the farm.')]),
                L::priceList($theme, ['eyebrow' => $T('À l’étal', 'On the shelves'), 'title' => $T('Prix de la semaine', 'This week’s prices'), 'groups' => [
                    [$T('Cueilli pour vous', 'Picked for you'), [
                        [$T('Barquette de fraises', 'Strawberry punnet'), $T('4,50 € les 500 g', '$4.50 a pint'), $T('Cueillies le matin même', 'Picked this morning')],
                        [$T('Panier de légumes', 'Vegetable box'), $T('18 €', '$22'), $T('Six légumes de saison pour quatre personnes', 'Six seasonal vegetables for four'), $T('Sur commande', 'Pre-order')],
                        [$T('Sac de pommes', 'Bag of apples'), $T('6 € les 3 kg', '$6 for 5 lb'), $T('Calibres variés, idéal pour les compotes', 'Mixed sizes, great for applesauce')],
                        [$T('Bouquet champêtre', 'Field bouquet'), $T('9 €', '$10'), $T('Tournesols et fleurs du jour', 'Sunflowers and today’s flowers')],
                    ]],
                    [$T('Fait à la ferme', 'Made at the farm'), [
                        [$T('Confiture de fraises', 'Strawberry jam'), $T('5,20 € le pot', '$6.50 a jar'), $T('60 % de fruits, cuite en petits chaudrons', '60% fruit, cooked in small batches')],
                        [$T('Jus de pommes', 'Apple juice'), $T('3,80 € le litre', '$5 a quart'), $T('Pur jus, sans sucre ajouté', 'Pure juice, no added sugar')],
                        [$T('Miel de tournesol', 'Sunflower honey'), $T('8 € les 500 g', '$11 a pound'), $T('Des ruches posées au bord du champ', 'From hives at the edge of the field')],
                        [$T('Soupe de potimarron', 'Red kuri soup'), $T('4,90 € le bocal', '$6 a jar'), $T('En automne, recette de la ferme', 'In fall, the farm’s own recipe')],
                    ]],
                ]]),
                L::strips($theme, ['eyebrow' => $T('Nos produits', 'Our products'), 'title' => $T('Faits ici, avec nos fruits', 'Made here, with our fruit'), 'items' => [
                    [...$p('confitures', 'chef-hat', 'Pots de confiture maison alignés sur une étagère en bois', 'Jars of homemade jam lined up on a wooden shelf'), $T('Confitures', 'Jams'), $T('Cuites en petits chaudrons', 'Cooked in small batches'), $T('Fraise, framboise, pomme-cannelle, potiron-orange : nous cuisons par chaudrons de dix kilos, avec les fruits du jour et le moins de sucre possible.', 'Strawberry, raspberry, apple-cinnamon, pumpkin-orange: we cook in ten-kilo batches, with the day’s fruit and as little sugar as possible.'), $T('Voir les horaires', 'See opening hours'), $access],
                    [...$p('jus', 'droplet', 'Bouteilles de jus de pommes artisanal sur une caisse en bois', 'Bottles of craft apple juice on a wooden crate'), $T('Jus du verger', 'Orchard juice'), $T('Pressé à la ferme', 'Pressed at the farm'), $T('Nos pommes trop petites ou un peu tachées deviennent un jus pur, pressé et pasteurisé sur place. Rien ne se perd au verger.', 'Apples too small or slightly marked become pure juice, pressed and pasteurized on site. Nothing goes to waste in the orchard.'), $T('Commander pour un groupe', 'Order for a group'), $contact],
                    [...$p('legumes', 'shopping-bag', 'Étal de légumes frais dans une boutique de ferme', 'Display of fresh vegetables in a farm shop'), $T('Paniers de saison', 'Seasonal boxes'), $T('À réserver la veille', 'Order the day before'), $T('Un panier composé selon la récolte, à retirer le samedi matin. Réservez avant vendredi midi par téléphone ou par e-mail.', 'A box made up from the harvest, to collect on Saturday morning. Order by Friday noon by phone or email.'), $T('Réserver un panier', 'Order a box'), $contact],
                ]]),
                B::cta($theme, ['title' => $T('Des fruits pour votre événement ?', 'Fruit for your event?'), 'text' => $T('Cagettes de fraises, jus en bouteilles, citrouilles décoratives : nous préparons les commandes pour les écoles, les entreprises et les fêtes de quartier.', 'Crates of strawberries, bottled juice, decorative pumpkins: we prepare orders for schools, businesses and neighborhood parties.'), 'buttons' => [[$T('Demander un devis', 'Request a quote'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'parties', 'slug' => $u('anniversaires-et-groupes', 'parties-and-groups'), 'title' => $T('Anniversaires et groupes', 'Parties and groups'),
            'description' => $T('Fêtez un anniversaire à la ferme : atelier, goûter dans le pré, animaux à nourrir. Formules pour groupes, centres de loisirs et comités d’entreprise.', 'Celebrate a birthday at the farm: workshop, snack in the meadow, animals to feed. Packages for groups, day camps and company outings.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Anniversaires et groupes', 'Parties and groups'), 'title' => $T('Un anniversaire les bottes aux pieds', 'A birthday in rubber boots'), 'intro' => $T('De 6 à 15 enfants, de 4 à 11 ans : nous nous occupons de tout, vous profitez.', 'From 6 to 15 kids aged 4 to 11: we handle everything, you enjoy it.')]),
                L::overlap($theme, [
                    'photo' => $p('anniversaire', 'cake', 'Enfants autour d’un gâteau d’anniversaire sur une table de pique-nique à la ferme', 'Children around a birthday cake on a picnic table at the farm'),
                    'eyebrow' => $T('La fête', 'The party'), 'title' => $T('Deux heures et demie de bonheur', 'Two and a half hours of fun'),
                    'html' => $T('Accueil des invités, atelier au choix, chasse au trésor dans le labyrinthe puis goûter dans le pré, avec gâteau aux fruits de saison et jus de pommes de la ferme.', 'Welcome for the guests, a workshop of your choice, a treasure hunt in the maze, then a snack in the meadow with a seasonal fruit cake and the farm’s apple juice.'),
                    'bullets' => [$T('Une animatrice dédiée au groupe', 'A dedicated host for the group'), $T('Invitations à imprimer offertes', 'Free printable invitations'), $T('Petit sac de cueillette pour chaque enfant', 'A small picking bag for every child')],
                ]),
                B::steps($theme, ['eyebrow' => $T('Réserver', 'Booking'), 'title' => $T('Comment ça se passe', 'How it works'), 'items' => [
                    [$T('Choisissez la date', 'Pick a date'), $T('Le mercredi, le samedi ou le dimanche, de mai à octobre.', 'Wednesday, Saturday or Sunday, May to October.')],
                    [$T('Choisissez la formule', 'Choose a package'), $T('Goûter seul, avec atelier ou avec le labyrinthe.', 'Snack only, with a workshop or with the maze.')],
                    [$T('Recevez la confirmation', 'Get confirmation'), $T('Sous 48 heures, avec les invitations à imprimer.', 'Within 48 hours, with printable invitations.')],
                    [$T('Venez faire la fête', 'Come and celebrate'), $T('Règlement sur place, au nombre d’enfants présents.', 'Pay on the day, for the children who attend.')],
                ]]),
                C::form($theme, ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Réserver un anniversaire ou un groupe', 'Book a party or a group'), 'intro' => $T('Indiquez la date souhaitée et le nombre d’enfants : nous vous confirmons la disponibilité sous 48 heures.', 'Tell us your preferred date and number of children: we confirm availability within 48 hours.'),
                    'bullets' => [$T('Goûter seul : 14 € par enfant', 'Snack only: $18 per child'), $T('Goûter et atelier : 19 € par enfant', 'Snack and workshop: $24 per child'), $T('Goûter et labyrinthe : 17 € par enfant', 'Snack and maze: $21 per child')],
                    'name' => $T('Réservation anniversaire', 'Party booking'), 'button' => $T('Envoyer ma demande', 'Send my request'), 'success' => $T('Merci ! Nous vous confirmons la date sous 48 heures.', 'Thank you! We will confirm the date within 48 hours.'),
                    'fields' => [
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['number', $T('Nombre d’enfants', 'Number of children'), 'enfants', true, '50', null, $T('De 6 à 15', '6 to 15')],
                        ['select', $T('Formule', 'Package'), 'formule', true, '50', [$T('Goûter seul', 'Snack only'), $T('Goûter et atelier', 'Snack and workshop'), $T('Goûter et labyrinthe', 'Snack and maze'), $T('Groupe ou centre de loisirs', 'Group or day camp')]],
                        ['number', $T('Âge de l’enfant fêté', 'Age of the birthday child'), 'age', false, '50'],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['textarea', $T('Allergies ou demandes particulières', 'Allergies or special requests'), 'message', false],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de ma réservation.', 'I agree to be contacted about my booking.'), 'consentement', true],
                    ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions des parents', 'Parents’ questions'), 'intro' => $T('Une autre question ? Appelez-nous, nous répondons tous les jours de la saison.', 'Another question? Call us, we answer every day of the season.'), 'items' => [
                    [$T('Et s’il pleut le jour de la fête ?', 'What if it rains on the day?'), $T('La grange abritée accueille l’atelier et le goûter ; la chasse au trésor se fait sous les préaux.', 'The covered barn hosts the workshop and snack; the treasure hunt moves under the shelters.')],
                    [$T('Les parents peuvent-ils rester ?', 'Can parents stay?'), $T('Deux adultes accompagnent le groupe gratuitement ; les autres parents peuvent profiter de la ferme avec un pass journée.', 'Two adults join the group for free; other parents can enjoy the farm with a day pass.')],
                    [$T('Peut-on apporter son gâteau ?', 'Can we bring our own cake?'), $T('Oui, sans supplément. Sinon, nous préparons un gâteau aux fruits de saison.', 'Yes, at no extra cost. Otherwise, we bake a seasonal fruit cake.')],
                ]]),
            ]];

        $pages[] = ['key' => 'access', 'slug' => $u('horaires-et-acces', 'hours-and-directions'), 'title' => $T('Horaires et accès', 'Hours and directions'),
            'description' => $T('Horaires de la ferme de cueillette selon la saison, venir en voiture, en bus ou à vélo, stationnement, accessibilité et conseils pour préparer votre visite.', 'Pick-your-own farm hours by season, getting here by car, bus or bike, parking, accessibility and tips to plan your visit.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Infos pratiques', 'Plan your visit'), 'title' => $T('Horaires et accès', 'Hours and directions'), 'intro' => $T('À vingt minutes de [Ville], au bout du chemin bordé de tournesols.', 'Twenty minutes from [City], at the end of the sunflower-lined lane.')]),
                L::hours($theme, ['eyebrow' => $T('Saison de cueillette', 'Picking season'), 'title' => $T('De mai à octobre', 'May to October'), 'intro' => $T('Dernière entrée dans les champs une heure avant la fermeture.', 'Last entry to the fields one hour before closing.'),
                    'photo' => $p('acces', 'car', 'Chemin de campagne menant à une ferme avec un panneau en bois', 'Country lane leading to a farm with a wooden sign'),
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h – 19 h', '9 am – 7 pm')], [$T('Samedi et dimanche', 'Saturday and Sunday'), $T('8 h 30 – 19 h 30', '8:30 am – 7:30 pm'), true], [$T('Juillet – août', 'July – August'), $T('Nocturnes le vendredi jusqu’à 21 h', 'Late opening Fridays until 9 pm')], [$T('Novembre – avril', 'November – April'), $T('Boutique le samedi, 9 h – 13 h', 'Shop on Saturdays, 9 am – 1 pm')]],
                    'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['cloud-rain', $T('Fermeture des champs en cas d’orage', 'Fields close during storms')]]]),
                L::numbered($theme, ['eyebrow' => $T('Venir à la ferme', 'Getting here'), 'title' => $T('Quatre façons d’arriver', 'Four ways to get here'), 'bg' => 'light', 'items' => [
                    [$T('En voiture', 'By car'), $T('Sortie [N° de sortie] puis suivez les panneaux « Cueillette ». Parking gratuit de 300 places, dont 6 réservées aux personnes à mobilité réduite.', 'Exit [Exit no.] then follow the “Pick your own” signs. Free parking for 300 cars, including 6 accessible spaces.')],
                    [$T('En bus', 'By bus'), $T('Ligne [N° de ligne], arrêt « La Ferme », à 400 mètres par un chemin piéton. Navette le week-end en juillet et août.', 'Route [Route no.], “The Farm” stop, 400 yards along a footpath. Weekend shuttle in July and August.')],
                    [$T('À vélo', 'By bike'), $T('La voie verte passe à 1 km : arceaux et point d’eau à l’entrée.', 'The greenway passes half a mile away: bike racks and a water point at the entrance.')],
                    [$T('Accessibilité', 'Accessibility'), $T('Allées stabilisées, rangs surélevés de fraises et fauteuil tout-terrain à réserver gratuitement.', 'Firm paths, raised strawberry beds and an all-terrain wheelchair to book free of charge.')],
                ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Préparer sa visite', 'Planning your visit'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Combien de temps prévoir ?', 'How long should we plan?'), $T('Une heure pour cueillir, une demi-journée avec le labyrinthe et les animaux.', 'One hour to pick, half a day with the maze and the animals.')],
                    [$T('Comment payer ?', 'How can we pay?'), $T('Par carte bancaire, en espèces ou par paiement mobile, à la caisse de sortie.', 'By card, cash or mobile payment at the checkout on the way out.')],
                    [$T('Y a-t-il de quoi manger ?', 'Is there food on site?'), $T('La buvette sert crêpes, glaces et boissons ; l’aire de pique-nique est libre d’accès.', 'The snack bar serves crepes, ice cream and drinks; the picnic area is free to use.')],
                    [$T('Quelle tenue prévoir ?', 'What should we wear?'), $T('Chaussures fermées, chapeau l’été et bottes après la pluie. Les champs, c’est de la vraie terre !', 'Closed shoes, a hat in summer and boots after rain. The fields are real dirt!')],
                ]]),
            ]];

        $pages[] = ['key' => 'journal', 'slug' => $u('journal-de-la-ferme', 'farm-journal'), 'title' => $T('Journal de la ferme', 'Farm journal'),
            'description' => $T('Le journal de la ferme : conseils de cueillette, recettes avec les fruits de saison, nouvelles des champs et des animaux, coulisses de la saison.', 'The farm journal: picking tips, recipes with seasonal fruit, news from the fields and the animals, behind the scenes of the season.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Journal', 'Journal'), 'title' => $T('Nouvelles des champs', 'News from the fields'), 'intro' => $T('Conseils, recettes et petites histoires de la ferme, au fil des saisons.', 'Tips, recipes and little farm stories, season after season.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read more')]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Par rubrique', 'By topic')]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez la ferme de cueillette : réservations de groupes et d’anniversaires, commandes de paniers, questions pratiques. Téléphone, e-mail et formulaire.', 'Contact the pick-your-own farm: group and party bookings, box orders, practical questions. Phone, email and form.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Une question avant de venir ?', 'A question before you come?'), 'intro' => $T('Nous répondons tous les jours de la saison, et le samedi matin en hiver.', 'We answer every day of the season, and on Saturday mornings in winter.')]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Pour savoir ce qui est à cueillir aujourd’hui, le plus simple est d’appeler.', 'To find out what is ready to pick today, the easiest way is to call.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['clock', $T('Tous les jours de mai à octobre', 'Every day from May to October')],
                    ], 'social' => ['facebook', 'instagram', 'whatsapp'], 'subject' => true, 'bg' => 'white']),
                C::newsletter($theme, ['eyebrow' => $T('La lettre de la ferme', 'Farm newsletter'), 'title' => $T('Sachez quand ouvrent les rangs', 'Know when the rows open'), 'text' => $T('Un e-mail le jeudi : ce qui sera à cueillir le week-end, les fêtes et les ateliers. Désinscription en un clic.', 'One email on Thursdays: what will be ready to pick at the weekend, festivals and workshops. Unsubscribe in one click.'), 'button' => $T('Je m’inscris', 'Sign me up'), 'name' => false, 'layout' => 'inline', 'tone' => 'primary']),
            ]];

        $blog = [
            'base' => $u('journal-de-la-ferme', 'farm-journal'),
            'title' => $T('Journal de la ferme', 'Farm journal'),
            'categories' => [
                'cueillette' => [$T('Cueillette', 'Picking'), $T('Bien choisir, bien cueillir, bien conserver.', 'Choosing, picking and storing well.')],
                'recettes' => [$T('Recettes', 'Recipes'), $T('Que faire de son panier en rentrant.', 'What to do with your basket at home.')],
                'vie-ferme' => [$T('Vie de la ferme', 'Farm life'), $T('Les champs, les animaux et l’équipe.', 'The fields, the animals and the team.')],
            ],
            'posts' => [
                ['key' => 'fraises', 'slug' => $u('bien-cueillir-les-fraises', 'how-to-pick-strawberries'), 'category' => 'cueillette', 'tags' => [$T('Fraises', 'Strawberries')],
                    'title' => $T('Bien cueillir les fraises (et les garder trois jours)', 'How to pick strawberries (and keep them for three days)'),
                    'excerpt' => $T('Rouges jusqu’à la queue, cueillies avec leur collerette, jamais lavées avant le frigo.', 'Red right up to the stem, picked with their green cap, never washed before the fridge.'),
                    'photo' => ['ferme-cueillette-article-fraises', 'heart', $T('Gros plan sur des mains tenant des fraises fraîchement cueillies', 'Close-up of hands holding freshly picked strawberries')],
                    'heading' => $T('Le geste juste', 'The right technique'),
                    'body' => [
                        $T('Choisissez des fraises rouges jusqu’à la collerette : une fraise ne mûrit plus une fois cueillie.', 'Choose berries that are red right up to the cap: a strawberry stops ripening once picked.'),
                        $T('Pincez la tige entre le pouce et l’index, un centimètre au-dessus du fruit, et tournez légèrement.', 'Pinch the stem between thumb and forefinger, half an inch above the fruit, and twist gently.'),
                        $T('À la maison, étalez-les sur un torchon au réfrigérateur, sans les laver : elles tiennent alors deux à trois jours.', 'At home, spread them on a towel in the fridge, unwashed: they will keep two to three days.'),
                    ]],
                ['key' => 'confiture', 'slug' => $u('confiture-de-fraises-maison', 'homemade-strawberry-jam'), 'category' => 'recettes', 'tags' => [$T('Confiture', 'Jam')],
                    'title' => $T('La confiture de fraises de l’atelier', 'Our workshop strawberry jam'),
                    'excerpt' => $T('La recette que nous faisons avec les enfants : peu de sucre, beaucoup de fruit, quarante minutes.', 'The recipe we make with kids: little sugar, lots of fruit, forty minutes.'),
                    'photo' => ['ferme-cueillette-article-confiture', 'chef-hat', $T('Bassine de confiture de fraises en cuisson sur une cuisinière', 'Pan of strawberry jam simmering on a stove')],
                    'quote' => $T('« Une bonne confiture commence au champ, pas dans la casserole. »', '“Good jam starts in the field, not in the pan.”'),
                    'body' => [
                        $T('Pour un kilo de fraises équeutées, comptez 600 grammes de sucre et le jus d’un citron.', 'For two pounds of hulled strawberries, use about three cups of sugar and the juice of one lemon.'),
                        $T('Laissez macérer une nuit, puis faites cuire à feu vif en remuant, une dizaine de minutes après l’ébullition.', 'Let it sit overnight, then cook over high heat, stirring, for about ten minutes after it boils.'),
                        $T('Versez dans des pots ébouillantés, fermez et retournez-les jusqu’à refroidissement.', 'Pour into sterilized jars, close and turn them upside down until cool.'),
                    ]],
                ['key' => 'potirons', 'slug' => $u('choisir-son-potiron', 'choosing-your-pumpkin'), 'category' => 'vie-ferme', 'tags' => [$T('Automne', 'Fall')],
                    'title' => $T('Potiron, potimarron, citrouille : lequel choisir ?', 'Pumpkin, red kuri or squash: which one to pick?'),
                    'excerpt' => $T('À sculpter, à cuisiner ou à garder tout l’hiver : le guide du champ de courges.', 'For carving, cooking or keeping all winter: our squash patch guide.'),
                    'photo' => ['ferme-cueillette-article-potirons', 'sun', $T('Courges et potirons de formes variées posés sur de la paille', 'Squash and pumpkins of different shapes on straw')],
                    'heading' => $T('Du champ à la cave', 'From field to cellar'),
                    'body' => [
                        $T('La citrouille, grande et légère, se sculpte facilement ; le potimarron, dense et sucré, se cuisine sans l’éplucher.', 'Carving pumpkins are large and light; red kuri squash is dense and sweet and can be cooked without peeling.'),
                        $T('Une courge mûre sonne creux et garde une tige sèche et dure : coupez-la en laissant cinq centimètres.', 'A ripe squash sounds hollow and has a dry, hard stem: cut it leaving two inches.'),
                        $T('Stockées au sec, entre 10 et 15 °C, la plupart se conservent jusqu’en février.', 'Kept dry at 50 to 60 °F, most will last until February.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Calendrier', 'Calendar'), 'url' => $calendar],
                    ['label' => $T('Visites et ateliers', 'Tours and workshops'), 'url' => $visits],
                    ['label' => $T('Boutique', 'Farm shop'), 'url' => $shop],
                    ['label' => $T('Anniversaires', 'Parties'), 'url' => $parties],
                    ['label' => $T('Journal', 'Journal'), 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Horaires et accès', 'Hours and directions'),
                'cta_url' => $access,
                'announcement' => [$T('Aujourd’hui', 'Today'), $T('Fraises et framboises à cueillir, champs ouverts de 9 h à 19 h.', 'Strawberries and raspberries ready to pick, fields open 9 am to 7 pm.'), $T('Voir le calendrier', 'See the calendar'), $calendar],
                'footer_text' => $T('Ferme de cueillette et ferme pédagogique : fruits, légumes et fleurs à cueillir soi-même, ateliers, anniversaires et fêtes de saison. Prix et horaires présentés à titre d’exemple.', 'Pick-your-own and petting farm: fruit, vegetables and flowers to pick yourself, workshops, parties and seasonal festivals. Prices and hours shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Horaires et accès', 'Hours and directions'), 'url' => $access],
                    ['label' => $T('Calendrier des cueillettes', 'Picking calendar'), 'url' => $calendar],
                    ['label' => $T('Réserver un anniversaire', 'Book a party'), 'url' => $parties],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
