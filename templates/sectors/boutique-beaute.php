<?php

/*
 * Pack « Cosmétiques » (secteur Boutiques en ligne) : 8 pages, en français et en
 * anglais, et une boutique de démonstration (12 soins, 4 gammes). Esprit marque
 * de soins : grand titre à empattements, rayons en pastilles rondes, rituel pas à
 * pas avec le produit de chaque geste, liste d'ingrédients. Les textes sont des
 * exemples réalistes à personnaliser. Les liens internes sont écrits avec les
 * adresses de la langue de la page, sans préfixe.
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
        'keywords' => ['cosmétiques en ligne', 'soins naturels', 'produits de beauté', 'maquillage', 'parfumerie', 'savonnerie', 'boutique de cosmétiques', 'skincare', 'cosmetics', 'beauty products', 'soap'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'droplet') => ['boutique-beaute-'.$slot, $icon, $T($fr, $en)];
        $format = $T('Format', 'Size');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'SOIN', 'ratio' => '1:1',
            'categories' => [
                'visage' => [$T('Visage', 'Face'), $T('Nettoyer, hydrater, protéger.', 'Cleanse, hydrate, protect.'), $ph('rayon-visage', 'Femme appliquant une crème sur son visage', 'Woman applying cream to her face', 'sparkles')],
                'corps' => [$T('Corps', 'Body'), $T('Huiles, gommages et baumes nourrissants.', 'Oils, scrubs and nourishing balms.'), $ph('rayon-corps', 'Huile de soin pour le corps versée dans une main', 'Body oil poured into a hand')],
                'cheveux' => [$T('Cheveux', 'Hair'), $T('Des soins doux pour toutes les textures.', 'Gentle care for every hair type.'), $ph('rayon-cheveux', 'Femme aux cheveux bouclés brillants', 'Woman with shiny curly hair', 'flower-2')],
                'coffrets' => [$T('Coffrets', 'Gift sets'), $T('Des routines complètes, prêtes à offrir.', 'Complete routines, ready to give.'), $ph('rayon-coffrets', 'Coffret cadeau de produits de soin avec un ruban', 'Gift box of skincare products with a ribbon', 'gift')],
            ],
            'products' => [
                'savon' => [$T('Savon surgras à l’argile', 'Clay superfatted soap'), 'corps', 9, $T("Saponifié à froid, 8 % de surgras, argile rose.\nPour le visage et le corps. 100 g.", "Cold-processed, 8% superfat, pink clay.\nFor face and body. 100 g."), $ph('produit-savon', 'Savons artisanaux empilés', 'Stacked handmade soaps')],
                'baume-levres' => [$T('Baume à lèvres au karité', 'Shea lip balm'), 'visage', 8, $T("Karité brut, cire d’abeille et huile de coco.\nTube en carton, sans plastique.", "Raw shea, beeswax and coconut oil.\nPlastic-free paper tube."), $ph('produit-baume', 'Petit pot de baume ouvert', 'Small open pot of balm')],
                'gommage' => [$T('Gommage corps café et sucre', 'Coffee and sugar body scrub'), 'corps', 24, $T("Marc de café récupéré chez un torréfacteur, sucre roux, huile d’amande.\nUne fois par semaine, sur peau humide.", "Coffee grounds rescued from a local roaster, brown sugar, almond oil.\nOnce a week, on damp skin."), $ph('produit-gommage', 'Gommage au café dans un bol en bois', 'Coffee scrub in a wooden bowl')],
                'shampoing' => [$T('Shampoing solide avoine', 'Oat shampoo bar'), 'cheveux', 13, $T("Remplace deux flacons. Mousse douce, sans sulfates.\nPour cuirs chevelus sensibles.", "Replaces two bottles. Gentle lather, sulfate-free.\nFor sensitive scalps."), $ph('produit-shampoing', 'Shampoing solide rond posé sur une pierre', 'Round shampoo bar on a stone')],
                'masque-cheveux' => [$T('Masque cheveux à l’avocat', 'Avocado hair mask'), 'cheveux', 26, $T("Huile d’avocat et protéines de riz : répare les longueurs.\nDix minutes, puis rincer.", "Avocado oil and rice protein repair dry lengths.\nTen minutes, then rinse."), $ph('produit-masque-cheveux', 'Masque crémeux dans un bol à côté d’un avocat', 'Creamy mask in a bowl next to an avocado')],
                'huile-corps' => [$T('Huile sèche Fleurs blanches', 'White Flowers dry oil'), 'corps', 34, $T("Jojoba, monoï et vitamine E. Pénètre sans coller.\nCorps et pointes des cheveux.", "Jojoba, monoi and vitamin E. Absorbs without stickiness.\nFor body and hair ends."), $ph('produit-huile', 'Flacon d’huile avec une pipette et des fleurs blanches', 'Dropper bottle of oil with white flowers'), ['options' => [$format => ['50 ml', '100 ml']], 'prices' => ['100 ml' => 54]]],
                'argile' => [$T('Masque à l’argile verte', 'Green clay mask'), 'visage', 22, $T("Purifie sans dessécher grâce au miel.\nUne à deux fois par semaine.", "Purifies without drying, thanks to honey.\nOnce or twice a week."), $ph('produit-argile', 'Femme avec un masque à l’argile sur le visage', 'Woman with a clay mask on her face')],
                'nettoyant' => [$T('Lait nettoyant Coton', 'Cotton cleansing milk'), 'visage', 21, $T("Démaquille et nettoie en un geste, sans frotter.\nParfum très léger. 150 ml.", "Removes makeup and cleanses in one step, no rubbing.\nBarely scented. 150 ml."), $ph('produit-nettoyant', 'Flacon pompe blanc de lait nettoyant', 'White pump bottle of cleansing milk')],
                'tonique' => [$T('Eau de rose', 'Rose water'), 'visage', 18, $T("Distillée à la vapeur, sans alcool ni conservateur.\nÀ vaporiser après le nettoyage. 100 ml.", "Steam-distilled, no alcohol or preservatives.\nSpray on after cleansing. 100 ml."), $ph('produit-rose', 'Flacon d’eau de rose entouré de pétales', 'Bottle of rose water surrounded by petals', 'flower-2')],
                'creme' => [$T('Crème légère Matin', 'Morning light cream'), 'visage', 36, $T("Aloe vera, squalane d’olive et acide hyaluronique.\nUne base fraîche, parfaite sous le maquillage.", "Aloe vera, olive squalane and hyaluronic acid.\nA fresh base that sits well under makeup."), $ph('produit-creme', 'Pot de crème ouvert à la texture onctueuse', 'Open jar of cream with a rich texture'), ['featured' => true, 'options' => [$format => ['30 ml', '50 ml']], 'prices' => ['50 ml' => 52]]],
                'serum' => [$T('Sérum éclat vitamine C', 'Vitamin C glow serum'), 'visage', 42, $T("12 % de vitamine C stabilisée et extrait de grenade.\nTrois gouttes le matin : le teint s’unifie en quatre semaines.", "12% stabilized vitamin C with pomegranate extract.\nThree drops every morning for a more even tone in four weeks."), $ph('produit-serum', 'Flacon de sérum ambré avec sa pipette', 'Amber serum bottle with its dropper'), ['featured' => true, 'gallery' => [$ph('produit-serum-texture', 'Goutte de sérum transparente tombant d’une pipette', 'Clear drop of serum falling from a dropper')]]],
                'coffret' => [$T('Coffret Premier rituel', 'First Ritual gift set'), 'coffrets', 79, $T("Lait nettoyant, eau de rose et sérum éclat, dans une boîte en carton recyclé.\nUne carte écrite à la main si vous le souhaitez.", "Cleansing milk, rose water and glow serum in a recycled cardboard box.\nWith a handwritten card if you like."), $ph('produit-coffret', 'Ensemble de flacons de soin présentés ensemble', 'Set of skincare bottles presented together', 'gift'), ['compare' => 93, 'featured' => true]],
            ],
            'delivery' => [
                [$T('Point relais', 'Pickup point'), 3.9, 45, $T('3 à 5 jours ouvrés', '3 to 5 business days')],
                [$T('À domicile', 'Home delivery'), 5.9, 60, $T('2 à 3 jours ouvrés', '2 to 3 business days')],
            ],
            'pickup' => [$T('L’atelier', 'The workshop'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $ritual = $u('/rituels', '/rituals');
        $ingredients = $u('/ingredients', '/ingredients');
        $story = $u('/notre-histoire', '/our-story');
        $diagnosis = $u('/conseil-personnalise', '/personal-advice');
        $plants = $ph('ingredients', 'Plantes, fleurs et huiles disposées sur une table claire', 'Plants, flowers and oils on a light table', 'leaf');
        $lab = $ph('atelier', 'Préparation artisanale de cosmétiques dans un petit laboratoire', 'Handmade cosmetics being prepared in a small lab', 'flask-conical');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Cosmétiques naturels fabriqués en petites quantités : soins du visage, du corps et des cheveux, formules courtes et lisibles.', 'Natural cosmetics made in small batches: face, body and hair care with short, readable formulas.'),
            'sections' => [
                L::heroEditorial($theme, [
                    'eyebrow' => $T('Soins naturels', 'Natural skincare'), 'title' => $T('Peu d’ingrédients, beaucoup de soin', 'Few ingredients, plenty of care'),
                    'text' => $T('Des formules courtes, préparées chaque semaine dans notre atelier, pour les peaux qui en ont assez des promesses.', 'Short formulas, made every week in our workshop, for skin that has had enough of promises.'),
                    'buttons' => [[$T('Découvrir les soins', 'Shop skincare'), $all], [$T('Trouver ma routine', 'Find my routine'), $diagnosis]],
                    'photo' => $ph('accueil', 'Flacons et pots de soin posés dans une lumière douce avec des fleurs', 'Skincare bottles and jars in soft light with flowers', 'sparkles'),
                    'facts' => [['leaf', $T('98 % naturel', '98% natural'), $T('En moyenne sur la gamme', 'Average across the range')], ['flask-conical', $T('12 ingrédients', '12 ingredients'), $T('Au maximum par formule', 'At most per formula')], ['recycle', $T('Flacons repris', 'Bottles returned'), $T('1 bon d’achat pour 5 rendus', 'Store credit for every 5')]],
                ]),
                S::categories($theme, ['title' => $T('Par où commencer ?', 'Where to start?'), 'cols' => 4, 'round' => true, 'gap' => 36]),
                S::products($theme, ['title' => $T('Les plus aimés', 'Best loved'), 'more' => [$T('Tous les soins', 'All products'), $all], 'products' => ['serum', 'creme', 'huile-corps', 'tonique'], 'cols' => 4, 'excerpt' => false, 'bg' => 'white', 'weight' => '500']),
                S::routine($theme, ['eyebrow' => $T('Le rituel du matin', 'The morning ritual'), 'title' => $T('Trois gestes, quatre minutes', 'Three steps, four minutes'), 'weight' => '500', 'items' => [
                    [$T('Nettoyer', 'Cleanse'), $T('Une noisette sur peau sèche, en petits cercles, puis on rince à l’eau tiède.', 'A small amount on dry skin, in gentle circles, then rinse with lukewarm water.'), 'nettoyant'],
                    [$T('Rafraîchir', 'Refresh'), $T('Deux vaporisations sur le visage, sans essuyer : la peau reste humide.', 'Two sprays over the face. Don’t wipe: skin should stay damp.'), 'tonique'],
                    [$T('Illuminer', 'Glow'), $T('Trois gouttes de sérum, du centre du visage vers l’extérieur.', 'Three drops of serum, from the center of the face outwards.'), 'serum'],
                ]]),
                L::tabs($theme, ['align' => 'center', 'title' => $T('Ce qu’il y a dedans', 'What’s inside'), 'bg' => 'white', 'photo' => $plants, 'items' => [
                    [$T('Karité', 'Shea'), '<p>'.e($T('Brut, non raffiné, acheté directement à une coopérative de productrices. Il nourrit et répare les peaux sèches.', 'Raw and unrefined, bought directly from a women’s cooperative. It nourishes and repairs dry skin.')).'</p>'],
                    [$T('Vitamine C', 'Vitamin C'), '<p>'.e($T('Sous une forme stable, qui ne brunit pas dans le flacon. Elle unifie le teint et protège des effets de la pollution.', 'In a stable form that won’t turn brown in the bottle. It evens skin tone and helps protect against pollution.')).'</p>'],
                    [$T('Rose', 'Rose'), '<p>'.e($T('Distillée à la vapeur dans l’heure qui suit la cueillette. Elle apaise les rougeurs et rafraîchit.', 'Steam-distilled within an hour of picking. It soothes redness and refreshes.')).'</p>'],
                ]]),
                S::spotlight($theme, ['product' => 'coffret', 'bg' => 'accent', 'button' => $T('Offrir ce coffret', 'Give this set')]),
                L::testimonialSlider($theme, ['title' => $T('Elles et ils l’ont adopté', 'They made the switch'), 'items' => [
                    [$T('Ma peau tiraillait tous les hivers. Deux semaines de crème Matin, et je n’y pense plus.', 'My skin felt tight every winter. Two weeks of the Morning cream and I forgot about it.'), 'Inès M.', $T('Cliente depuis 2 ans', 'Customer for 2 years')],
                    [$T('Enfin une liste d’ingrédients que je comprends du début à la fin.', 'Finally an ingredient list I can understand from start to finish.'), 'Thomas R.', $T('Peau sensible', 'Sensitive skin')],
                    [$T('J’ai rendu cinq flacons et reçu mon bon d’achat le jour même.', 'I returned five bottles and got my store credit the same day.'), 'Aïcha D.', $T('Cliente de l’atelier', 'Workshop customer')],
                ]]),
                S::perks($theme, ['items' => [
                    ['truck', $T('Livraison offerte', 'Free delivery'), $T('Dès 45 € en point relais', 'Over $45 to a pickup point')],
                    ['gift', $T('Deux échantillons', 'Two samples'), $T('Dans chaque colis', 'In every parcel')],
                    ['heart', $T('Jamais testé', 'Cruelty-free'), $T('Sur les animaux', 'Never tested on animals')],
                    ['lock', $T('Paiement sécurisé', 'Secure payment'), $T('Carte ou paiement mobile', 'Card or mobile payment')],
                ]]),
            ]];

        $pages[] = ['key' => 'rituals', 'slug' => $u('rituels', 'rituals'), 'title' => $T('Rituels', 'Rituals'),
            'description' => $T('Nos routines du matin, du soir et de la semaine, avec le produit de chaque geste.', 'Our morning, evening and weekly routines, with the product for each step.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Rituels', 'Rituals'), 'title' => $T('Prendre le temps, sans en perdre', 'Take your time without losing it'), 'intro' => $T('Des routines courtes : si vous ne gardez qu’un geste, gardez le premier.', 'Short routines: if you only keep one step, keep the first.')], 'tint'),
                S::routine($theme, ['title' => $T('Le soir', 'In the evening'), 'bg' => 'white', 'weight' => '500', 'items' => [
                    [$T('Démaquiller', 'Remove makeup'), $T('Massez une minute, même sans maquillage : la pollution aussi s’enlève.', 'Massage for a minute even without makeup: pollution comes off too.'), 'nettoyant'],
                    [$T('Nourrir', 'Nourish'), $T('Une noisette de crème, réchauffée entre les doigts.', 'A small amount of cream, warmed between your fingers.'), 'creme'],
                    [$T('Protéger les lèvres', 'Protect your lips'), $T('En couche épaisse avant de dormir.', 'A thick layer before bed.'), 'baume-levres'],
                ]]),
                S::routine($theme, ['title' => $T('Une fois par semaine', 'Once a week'), 'weight' => '500', 'items' => [
                    [$T('Gommer', 'Exfoliate'), $T('Sous la douche, en remontant vers le cœur.', 'In the shower, working up towards the heart.'), 'gommage'],
                    [$T('Purifier', 'Purify'), $T('Dix minutes de masque, avant qu’il ne sèche complètement.', 'Ten minutes of mask, before it dries completely.'), 'argile'],
                    [$T('Réparer', 'Repair'), $T('Sur les longueurs, sous une serviette chaude.', 'On your lengths, under a warm towel.'), 'masque-cheveux'],
                ]]),
                B::cta($theme, ['title' => $T('Vous hésitez ?', 'Not sure?'), 'text' => $T('Décrivez votre peau, nous composons votre routine gratuitement.', 'Describe your skin and we will put together a routine for free.'), 'buttons' => [[$T('Demander conseil', 'Ask for advice'), $diagnosis, 'accent']]]),
            ]];

        $pages[] = ['key' => 'ingredients', 'slug' => 'ingredients', 'title' => $T('Ingrédients', 'Ingredients'),
            'description' => $T('D’où viennent nos ingrédients, à quoi ils servent, et ceux que nous refusons.', 'Where our ingredients come from, what they do, and the ones we refuse.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Ingrédients', 'Ingredients'), 'title' => $T('Douze, pas un de plus', 'Twelve, and not one more'), 'text' => $T('Chaque formule tient sur une étiquette lisible. Si un ingrédient ne sert qu’à faire joli, il n’entre pas.', 'Every formula fits on a readable label. If an ingredient is only there to look good, it stays out.'), 'photo' => $plants, 'tone' => 'light', 'buttons' => [[$T('Voir les soins', 'See the products'), $all]]]),
                B::features($theme, ['title' => $T('Nos préférés', 'Our favorites'), 'bg' => 'white', 'items' => [
                    ['sprout', $T('Aloe vera', 'Aloe vera'), $T('Hydrate et calme les peaux échauffées. Pressé à froid.', 'Hydrates and calms irritated skin. Cold-pressed.')],
                    ['droplet', $T('Squalane d’olive', 'Olive squalane'), $T('Proche du sébum : il nourrit sans laisser de film gras.', 'Close to natural sebum: nourishes without a greasy film.')],
                    ['flower-2', $T('Eau de rose', 'Rose water'), $T('Apaise les rougeurs, resserre les pores.', 'Soothes redness and tightens pores.')],
                    ['wheat', $T('Avoine', 'Oat'), $T('Adoucit les cuirs chevelus qui démangent.', 'Softens an itchy scalp.')],
                    ['sun', $T('Vitamine C', 'Vitamin C'), $T('Unifie le teint et ravive l’éclat.', 'Evens skin tone and restores glow.')],
                    ['leaf', $T('Argile verte', 'Green clay'), $T('Absorbe l’excès de sébum, en douceur avec du miel.', 'Absorbs excess oil, gently, with honey.')],
                ]]),
                M::table($theme, ['title' => $T('Ce que vous ne trouverez pas', 'What you won’t find'), 'rows' => [
                    [$T('Ingrédient', 'Ingredient'), $T('Pourquoi nous l’évitons', 'Why we avoid it'), $T('Ce que nous utilisons', 'What we use instead')],
                    [$T('Sulfates', 'Sulfates'), $T('Ils décapent le film naturel de la peau', 'They strip the skin’s natural film'), $T('Tensioactifs doux de coco', 'Mild coconut surfactants')],
                    [$T('Silicones', 'Silicones'), $T('Effet lisse, mais aucun soin', 'Smooth feel, no actual care'), $T('Huiles de jojoba et d’avocat', 'Jojoba and avocado oils')],
                    [$T('Parfums de synthèse', 'Synthetic fragrance'), $T('Première cause d’allergie', 'A leading cause of allergies'), $T('Eaux florales', 'Floral waters')],
                ]]),
            ]];

        $pages[] = ['key' => 'story', 'slug' => $u('notre-histoire', 'our-story'), 'title' => $T('Notre histoire', 'Our story'),
            'description' => $T('Une cuisine, une peau réactive et dix ans de recettes : l’histoire de notre atelier.', 'A kitchen, reactive skin and ten years of recipes: the story of our workshop.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Notre histoire', 'Our story'), 'title' => $T('Tout a commencé dans une cuisine', 'It all started in a kitchen')], 'tint'),
                L::overlap($theme, ['photo' => $lab, 'eyebrow' => $T('L’atelier', 'The workshop'), 'title' => $T('Fabriqué le mardi, expédié le mercredi', 'Made on Tuesday, shipped on Wednesday'), 'bg' => 'white',
                    'html' => '<p>'.e($T('Nous préparons de petites quantités chaque semaine : les crèmes arrivent chez vous fraîches, et nous n’avons pas besoin de conservateurs puissants.', 'We make small amounts every week, so creams reach you fresh and we don’t need strong preservatives.')).'</p>',
                    'bullets' => [$T('Chaque lot porte la date et le prénom de la personne qui l’a préparé', 'Every batch carries a date and the first name of its maker'), $T('Analyses par un laboratoire indépendant', 'Tested by an independent lab'), $T('Visites de l’atelier le premier samedi du mois', 'Workshop visits on the first Saturday of the month')]]),
                M::timeline($theme, ['title' => $T('Dix ans en quatre dates', 'Ten years in four dates'), 'items' => [
                    ['2016', $T('Le premier baume', 'The first balm'), $T('Pour une peau réactive que rien ne calmait. Les amis en ont redemandé.', 'For reactive skin that nothing would calm. Friends asked for more.')],
                    ['2018', $T('L’atelier', 'The workshop'), $T('Quarante mètres carrés, une cuve de dix litres et les premières formules déposées.', 'Forty square meters, a ten-liter tank and the first registered formulas.')],
                    ['2021', $T('La consigne', 'Bottle returns'), $T('Les flacons en verre reviennent, sont lavés et remplis à nouveau.', 'Glass bottles come back, get washed and are filled again.')],
                    [$T('Aujourd’hui', 'Today'), $T('Huit personnes', 'Eight people'), $T('Et toujours la même règle : douze ingrédients au maximum.', 'And still the same rule: twelve ingredients at most.')],
                ]]),
                L::statsLine($theme, ['items' => [[12, '', $T('produits, pas cent', 'products, not a hundred')], [98, ' %', $T('d’origine naturelle', 'natural origin')], [31, ' %', $T('de flacons rapportés', 'of bottles returned')]]]),
            ]];

        $pages[] = ['key' => 'advice', 'slug' => $u('conseil-personnalise', 'personal-advice'), 'title' => $T('Conseil personnalisé', 'Personal advice'),
            'description' => $T('Décrivez votre peau et recevez une routine composée par notre équipe, gratuitement.', 'Describe your skin and get a routine put together by our team, free of charge.'),
            'sections' => [
                L::formSection($theme, ['anchor' => 'conseil', 'eyebrow' => $T('Gratuit', 'Free'), 'title' => $T('Votre routine, composée par une personne', 'Your routine, put together by a person'), 'intro' => $T('Pas de questionnaire automatique : Léa lit votre message et vous répond sous deux jours, parfois pour vous conseiller de ne rien changer.', 'No automated quiz: Léa reads your message and replies within two days, sometimes to tell you not to change a thing.'),
                    'items' => [['clock', $T('Réponse sous 48 heures', 'Reply within 48 hours')], ['droplet', $T('Échantillons offerts avec la première commande', 'Free samples with your first order')], ['lock', $T('Vos réponses restent entre nous', 'Your answers stay between us')]],
                    'form_title' => $T('Parlez-nous de votre peau', 'Tell us about your skin'), 'form_name' => $T('Conseil personnalisé', 'Personal advice'),
                    'fields' => [
                        ['text', $T('Prénom', 'First name'), 'prenom', true, '50'], ['email', 'E-mail', 'email', true, '50'],
                        ['select', $T('Type de peau', 'Skin type'), 'peau', true, '50', $T("Sèche\nMixte\nGrasse\nSensible\nJe ne sais pas", "Dry\nCombination\nOily\nSensitive\nI don’t know")],
                        ['select', $T('Priorité', 'Priority'), 'priorite', false, '50', $T("Éclat\nHydratation\nImperfections\nRougeurs\nCheveux", "Glow\nHydration\nBlemishes\nRedness\nHair")],
                        ['textarea', $T('Ce que vous utilisez aujourd’hui', 'What you use today'), 'message', true, '100'],
                    ],
                    'button' => $T('Envoyer', 'Send'), 'success' => $T('Merci ! Nous vous répondons sous deux jours.', 'Thank you! We will reply within two days.')]),
                B::faq($theme, ['title' => $T('Avant de commencer', 'Before you start'), 'bg' => 'white', 'items' => [
                    [$T('Puis-je tester avant d’acheter ?', 'Can I try before I buy?'), $T('Oui : deux échantillons au choix dans chaque colis, et des testeurs à l’atelier.', 'Yes: two samples of your choice in every parcel, and testers at the workshop.')],
                    [$T('Les soins conviennent-ils pendant la grossesse ?', 'Are the products suitable during pregnancy?'), $T('Nos formules ne contiennent pas d’huiles essentielles. En cas de doute, montrez la liste à votre médecin.', 'Our formulas contain no essential oils. If in doubt, show the list to your doctor.')],
                    [$T('Combien de temps se gardent-ils ?', 'How long do they keep?'), $T('Six mois après ouverture pour les crèmes, douze pour les huiles. La date est sur chaque flacon.', 'Six months after opening for creams, twelve for oils. The date is on every bottle.')],
                ]]),
            ]];

        $pages[] = ['key' => 'refill', 'slug' => $u('rapporter-ses-flacons', 'return-your-bottles'), 'title' => $T('Rapporter ses flacons', 'Return your bottles'),
            'description' => $T('Comment rapporter vos flacons en verre et recevoir un bon d’achat.', 'How to return your glass bottles and get store credit.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('La consigne', 'Bottle returns'), 'title' => $T('Un flacon peut vivre dix fois', 'A bottle can live ten times'), 'text' => $T('Rincez-le, gardez-le, renvoyez-le par cinq. Nous le lavons, le stérilisons et le remplissons à nouveau.', 'Rinse it, keep it, send back five at a time. We wash, sterilize and refill them.'), 'photo' => $ph('flacons', 'Flacons en verre vides alignés près d’une fenêtre', 'Empty glass bottles lined up by a window', 'recycle'), 'tone' => 'primary', 'reverse' => true]),
                B::steps($theme, ['title' => $T('Comment faire', 'How it works'), 'bg' => 'white', 'items' => [
                    [$T('Rincez', 'Rinse'), $T('À l’eau chaude, sans retirer l’étiquette.', 'With hot water; leave the label on.')],
                    [$T('Regroupez', 'Group'), $T('Cinq flacons ou plus, dans le carton de votre commande.', 'Five bottles or more, in the box from your order.')],
                    [$T('Envoyez', 'Send'), $T('L’étiquette de retour est offerte : demandez-la par message.', 'The return label is free: just ask by message.')],
                    [$T('Profitez', 'Enjoy'), $T('Votre bon de 10 € arrive le jour de la réception.', 'Your $10 credit arrives the day we receive them.')],
                ]]),
                B::cta($theme, ['title' => $T('Demander une étiquette', 'Ask for a label'), 'text' => $T('Indiquez votre numéro de commande et le nombre de flacons.', 'Tell us your order number and how many bottles you have.'), 'buttons' => [[$T('Nous écrire', 'Write to us'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'delivery', 'slug' => $u('livraison', 'shipping'), 'title' => $T('Livraison et retours', 'Shipping and returns'),
            'description' => $T('Frais et délais de livraison, retours et remboursements.', 'Shipping costs and times, returns and refunds.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Infos pratiques', 'Good to know'), 'title' => $T('Livraison et retours', 'Shipping and returns')], 'tint'),
                M::table($theme, ['title' => $T('Combien, et quand', 'How much and when'), 'bg' => 'white', 'rows' => [
                    [$T('Mode', 'Option'), $T('Délai', 'Time'), $T('Frais', 'Cost')],
                    [$T('Point relais', 'Pickup point'), $T('3 à 5 jours ouvrés', '3 to 5 business days'), $T('3,90 €, offerts dès 45 €', '$3.90, free over $45')],
                    [$T('À domicile', 'Home delivery'), $T('2 à 3 jours ouvrés', '2 to 3 business days'), $T('5,90 €, offerts dès 60 €', '$5.90, free over $60')],
                    [$T('Retrait à l’atelier', 'Workshop pickup'), $T('Le jour même', 'Same day'), $T('Gratuit', 'Free')],
                ]]),
                L::faqSearch($theme, ['items' => [
                    [$T('Un produit ne me convient pas, que faire ?', 'A product doesn’t suit me. What now?'), $T('Écrivez-nous dans les 30 jours, même s’il est entamé : nous le remplaçons ou le remboursons.', 'Write to us within 30 days, even if it has been opened: we will replace or refund it.')],
                    [$T('Mon colis est arrivé abîmé', 'My parcel arrived damaged'), $T('Envoyez une photo, un nouveau colis part le jour même.', 'Send us a photo and a new parcel leaves the same day.')],
                    [$T('Puis-je faire livrer un cadeau ?', 'Can I ship a gift?'), $T('Oui, indiquez l’adresse du destinataire et votre message dans la remarque : aucun prix dans le colis.', 'Yes: enter the recipient’s address and your message in the note. No prices in the parcel.')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question sur un soin ou une commande ? Écrivez à l’atelier.', 'A question about a product or an order? Write to the workshop.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Écrire à l’atelier', 'Write to the workshop'), 'intro' => $T('Nous répondons du mardi au samedi.', 'We reply Tuesday to Saturday.'), 'items' => [
                    ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['clock', $T('Atelier ouvert du mardi au samedi, 10 h – 18 h', 'Workshop open Tuesday to Saturday, 10 am – 6 pm')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => 'journal', 'title' => 'Journal',
                'categories' => ['peau' => $T('Peau', 'Skin'), 'plantes' => $T('Plantes', 'Plants')],
                'posts' => [
                    ['key' => 'etiquette', 'slug' => $u('lire-une-etiquette', 'reading-a-label'), 'category' => 'peau', 'title' => $T('Lire une étiquette en trente secondes', 'Reading a label in thirty seconds'), 'excerpt' => $T('Les cinq premiers ingrédients disent presque tout.', 'The first five ingredients tell you almost everything.'),
                        'photo' => $ph('article-etiquette', 'Main tenant un flacon de soin pour en lire l’étiquette', 'Hand holding a skincare bottle to read its label'), 'heading' => $T('L’ordre compte', 'Order matters'),
                        'body' => [$T('Les ingrédients sont classés du plus présent au moins présent. Si l’actif vanté sur la boîte arrive en quinzième position, il n’y en a presque pas.', 'Ingredients are listed from most to least. If the star ingredient on the box comes fifteenth, there is hardly any.'), $T('Les noms latins désignent des plantes, les noms anglais des molécules transformées. Les deux peuvent être très bons.', 'Latin names are plants, English ones are processed molecules. Both can be excellent.'), $T('Enfin, cherchez le petit pot ouvert : il indique combien de mois garder le produit.', 'Finally, look for the small open jar: it tells you how many months the product keeps.')]],
                    ['key' => 'rose', 'slug' => $u('une-journee-de-cueillette', 'a-day-of-picking'), 'category' => 'plantes', 'title' => $T('Une journée de cueillette', 'A day of picking'), 'excerpt' => $T('Cinq heures du matin, quarante kilos de pétales et une odeur inoubliable.', 'Five in the morning, forty kilos of petals and an unforgettable smell.'),
                        'photo' => $ph('article-rose', 'Champ de roses au lever du soleil', 'Rose field at sunrise', 'flower-2'), 'quote' => $T('« La rose se cueille fermée ; à dix heures, il est déjà trop tard. »', '“Roses are picked closed; by ten o’clock it’s already too late.”'),
                        'body' => [$T('Nous passons une journée par an chez notre distillateur. Les fleurs sont cueillies avant que le soleil n’évapore leurs arômes.', 'We spend a day a year with our distiller. Flowers are picked before the sun burns off their aroma.'), $T('Une heure plus tard, elles sont dans l’alambic. Il faut trois kilos de pétales pour un litre d’eau de rose.', 'An hour later they are in the still. It takes three kilos of petals to make one liter of rose water.'), $T('C’est pour cela que la nôtre sent la fleur, et pas le bonbon.', 'That is why ours smells like a flower, not like candy.')]],
                    ['key' => 'hiver', 'slug' => $u('peau-en-hiver', 'winter-skin'), 'category' => 'peau', 'title' => $T('Trois réflexes pour la peau en hiver', 'Three habits for winter skin'), 'excerpt' => $T('Moins d’eau chaude, plus de gras, et un peu de patience.', 'Less hot water, more oil, and a little patience.'),
                        'photo' => $ph('article-hiver', 'Mains appliquant une crème hydratante', 'Hands applying moisturizer'), 'heading' => $T('Baissez la température', 'Turn down the heat'),
                        'body' => [$T('L’eau très chaude dissout le film qui protège la peau. Tiède, et pas plus de cinq minutes.', 'Very hot water dissolves the film that protects your skin. Lukewarm, and no more than five minutes.'), $T('Appliquez l’huile ou la crème sur peau encore humide : elle retient l’eau au lieu de la remplacer.', 'Apply oil or cream to damp skin: it locks water in rather than replacing it.'), $T('Et comptez quatre semaines avant de juger un soin, le temps que la peau se renouvelle.', 'And give a product four weeks before judging it: that is how long skin takes to renew.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Boutique', 'Shop'), 'url' => $all], ['label' => $T('Visage', 'Face'), 'url' => S::url('visage')], ['label' => $T('Coffrets', 'Gift sets'), 'url' => S::url('coffrets')],
                    ['label' => $T('Rituels', 'Rituals'), 'url' => $ritual], ['label' => $T('Ingrédients', 'Ingredients'), 'url' => $ingredients],
                ],
                'announcement' => [$T('Livraison offerte', 'Free shipping'), $T('dès 60 € à domicile, dès 45 € en point relais.', 'at home over $60, at a pickup point over $45.'), $T('Voir les soins', 'Shop skincare'), $all],
                'cta_label' => $T('Voir les soins', 'Shop skincare'), 'cta_url' => $all,
                'footer_text' => $T('Cosmétiques naturels préparés en petites quantités, avec douze ingrédients au maximum.', 'Natural cosmetics made in small batches, with twelve ingredients at most.'),
                'footer_links' => [
                    ['label' => $T('Notre histoire', 'Our story'), 'url' => $story], ['label' => $T('Conseil personnalisé', 'Personal advice'), 'url' => $diagnosis], ['label' => $T('Rapporter ses flacons', 'Return your bottles'), 'url' => $u('/rapporter-ses-flacons', '/return-your-bottles')],
                    ['label' => $T('Livraison et retours', 'Shipping and returns'), 'url' => $u('/livraison', '/shipping')], ['label' => 'Journal', 'url' => '/journal'], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
