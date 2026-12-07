<?php

/*
 * Pack « High-tech » (secteur Boutiques en ligne) : 8 pages, en français et en
 * anglais, et une boutique de démonstration (12 appareils et accessoires,
 * 4 rayons). Esprit lancement de produit : produit vedette sur fond sombre, acheté
 * dès le premier écran, tableau comparatif, grille « bento », reprise et
 * réparation. Les textes sont des exemples réalistes à personnaliser. Les liens
 * internes sont écrits avec les adresses de la langue de la page, sans préfixe.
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
        'keywords' => ['high-tech', 'électronique', 'informatique', 'téléphones', 'ordinateurs', 'accessoires', 'reconditionné', 'jeux vidéo', 'electronics', 'computers', 'phones', 'gadgets', 'refurbished'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = $T;
        $ph = fn (string $slot, string $fr, string $en, string $icon = 'headphones') => ['boutique-tech-'.$slot, $icon, $T($fr, $en)];
        $color = $T('Couleur', 'Color');
        $storage = $T('Stockage', 'Storage');

        $shop = S::shop($theme, $lang, [
            'prefix' => 'TEC', 'ratio' => '1:1',
            'categories' => [
                'audio' => ['Audio', $T('Casques, écouteurs et enceintes.', 'Headphones, earbuds and speakers.'), $ph('rayon-audio', 'Casque audio posé sur un fond uni', 'Headphones on a plain background')],
                'ordinateurs' => [$T('Ordinateurs', 'Computers'), $T('Portables, écrans et claviers.', 'Laptops, monitors and keyboards.'), $ph('rayon-ordinateurs', 'Ordinateur portable ouvert sur un bureau', 'Open laptop on a desk', 'laptop')],
                'mobiles' => [$T('Téléphones et montres', 'Phones and watches'), $T('Neufs et reconditionnés, garantis deux ans.', 'New and refurbished, two-year warranty.'), $ph('rayon-mobiles', 'Téléphone posé à côté d’une montre connectée', 'Phone next to a smartwatch', 'smartphone')],
                'photo' => [$T('Photo et jeu', 'Photo and gaming'), $T('Appareils, objectifs et manettes.', 'Cameras, lenses and controllers.'), $ph('rayon-photo', 'Appareil photo sur un fond sombre', 'Camera on a dark background', 'camera')],
            ],
            'products' => [
                'cable' => [$T('Câble tressé USB-C, 2 m', 'Braided USB-C cable, 2 m'), 'mobiles', 14, $T("Charge jusqu’à 100 W, testé 20 000 fois.\nCompatible ordinateur, tablette et téléphone.", "Charges up to 100 W, bend-tested 20,000 times.\nFor laptops, tablets and phones."), $ph('produit-cable', 'Câble de charge tressé', 'Braided charging cable', 'zap')],
                'souris' => [$T('Souris Glide sans fil', 'Glide wireless mouse'), 'ordinateurs', 39, $T("Silencieuse, trois appareils mémorisés.\nUne charge tient deux mois.", "Silent clicks, remembers three devices.\nTwo months per charge."), $ph('produit-souris', 'Souris d’ordinateur sans fil', 'Wireless computer mouse', 'laptop')],
                'clavier' => [$T('Clavier mécanique Tactile 75', 'Tactile 75 mechanical keyboard'), 'ordinateurs', 99, $T("Format compact, touches remplaçables, rétroéclairage réglable.\nFilaire ou Bluetooth.", "Compact layout, hot-swappable keys, adjustable backlight.\nWired or Bluetooth."), $ph('produit-clavier', 'Clavier mécanique rétroéclairé', 'Backlit mechanical keyboard', 'laptop')],
                'manette' => [$T('Manette Arena', 'Arena controller'), 'photo', 59, $T("Gâchettes réglables et prise casque.\nOrdinateur, téléphone et console.", "Adjustable triggers and a headset jack.\nFor PC, phone and console."), $ph('produit-manette', 'Manette de jeu noire', 'Black game controller', 'gamepad-2'), ['options' => [$color => [$T('Noir', 'Black'), $T('Blanc', 'White')]]]],
                'ecran' => [$T('Écran Panorama 27 pouces', 'Panorama 27-inch monitor'), 'ordinateurs', 329, $T("4K, couleurs calibrées en usine, un seul câble pour l’image et la charge.\nPied réglable en hauteur.", "4K, factory-calibrated color, a single cable for video and charging.\nHeight-adjustable stand."), $ph('produit-ecran', 'Écran d’ordinateur sur un bureau épuré', 'Monitor on a tidy desk', 'monitor'), ['compare' => 379]],
                'objectif' => [$T('Objectif 50 mm f/1,8', '50 mm f/1.8 lens'), 'photo', 189, $T("Lumineux et léger, idéal pour le portrait.\nMise au point silencieuse.", "Bright and light, ideal for portraits.\nSilent autofocus."), $ph('produit-objectif', 'Objectif d’appareil photo', 'Camera lens', 'camera')],
                'appareil' => [$T('Appareil hybride Focale X', 'Focale X mirrorless camera'), 'photo', 749, $T("24 mégapixels, stabilisé, vidéo 4K.\nLivré avec batterie, courroie et carte 64 Go.", "24 megapixels, stabilized, 4K video.\nComes with battery, strap and a 64 GB card."), $ph('produit-appareil', 'Appareil photo hybride posé sur une table', 'Mirrorless camera on a table', 'camera')],
                'enceinte' => [$T('Enceinte Galet', 'Pebble speaker'), 'audio', 79, $T("Étanche, douze heures d’autonomie, se couple par deux.\nTissu recyclé.", "Waterproof, twelve-hour battery, pairs in stereo.\nRecycled fabric."), $ph('produit-enceinte', 'Petite enceinte sans fil en tissu', 'Small fabric wireless speaker', 'music'), ['featured' => true]],
                'montre' => [$T('Montre Pulse 2', 'Pulse 2 watch'), 'mobiles', 199, $T("Sommeil, cœur et sport, sans abonnement.\nSept jours d’autonomie.", "Sleep, heart and workouts, with no subscription.\nSeven-day battery."), $ph('produit-montre', 'Montre connectée au poignet', 'Smartwatch on a wrist', 'watch'), ['featured' => true, 'options' => [$color => [$T('Noir', 'Black'), $T('Sable', 'Sand')]]]],
                'telephone' => [$T('Téléphone Nova 5, reconditionné', 'Nova 5 phone, refurbished'), 'mobiles', 349, $T("Batterie neuve, écran contrôlé, garanti deux ans.\nLivré débloqué.", "New battery, inspected screen, two-year warranty.\nUnlocked."), $ph('produit-telephone', 'Téléphone noir tenu en main', 'Black phone held in a hand', 'smartphone'), ['featured' => true, 'compare' => 599, 'options' => [$storage => [$T('128 Go', '128 GB'), $T('256 Go', '256 GB')]], 'prices' => [$T('256 Go', '256 GB') => 399]]],
                'portable' => [$T('Portable Air 14', 'Air 14 laptop'), 'ordinateurs', 999, $T("1,2 kg, quinze heures d’autonomie, clavier rétroéclairé.\nMémoire et disque remplaçables.", "1.2 kg, fifteen-hour battery, backlit keyboard.\nReplaceable memory and drive."), $ph('produit-portable', 'Ordinateur portable fin ouvert', 'Thin open laptop', 'laptop'), ['featured' => true, 'options' => [$storage => [$T('512 Go', '512 GB'), $T('1 To', '1 TB')]], 'prices' => [$T('1 To', '1 TB') => 1149]]],
                'casque' => [$T('Casque Onde Pro', 'Wave Pro headphones'), 'audio', 249, $T("Réduction de bruit active, trente-huit heures d’autonomie, coussinets remplaçables.\nPliable, livré avec son étui.", "Active noise cancelling, thirty-eight-hour battery, replaceable ear pads.\nFoldable, with a case."), $ph('produit-casque', 'Casque audio noir haut de gamme', 'Premium black headphones'), ['featured' => true, 'compare' => 299, 'options' => [$color => [$T('Noir', 'Black'), $T('Argent', 'Silver')]], 'gallery' => [$ph('produit-casque-porte', 'Personne écoutant de la musique au casque', 'Person listening to music on headphones')]]],
            ],
            'delivery' => [
                [$T('Livraison standard', 'Standard delivery'), 4.9, 60, $T('2 à 3 jours ouvrés', '2 to 3 business days')],
                [$T('Livraison demain', 'Next-day delivery'), 9.9, 0, $T('Commandez avant 16 h', 'Order by 4 pm')],
            ],
            'pickup' => [$T('Magasin et atelier', 'Store and workshop'), $T('[Numéro et rue], [Ville]', '[Street address], [City]')],
        ]);

        $all = S::url();
        $compare = $u('/comparer', '/compare');
        $repair = $u('/reparation', '/repair');
        $tradeIn = $u('/reprise', '/trade-in');
        $warranty = $u('/garantie-et-livraison', '/warranty-and-shipping');
        $workshop = $ph('atelier', 'Technicienne réparant un appareil électronique', 'Technician repairing an electronic device', 'wrench');

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('High-tech en ligne : audio, ordinateurs, téléphones et photo, neufs ou reconditionnés, garantis deux ans et réparés chez nous.', 'Electronics online: audio, computers, phones and cameras, new or refurbished, two-year warranty, repaired in-house.'),
            'sections' => [
                S::heroProduct($theme, [
                    'eyebrow' => $T('Nouveau · Onde Pro', 'New · Wave Pro'), 'title' => $T('Le silence. Puis la musique.', 'Silence. Then music.'), 'text' => $T('Le casque qui efface le métro, le bureau et l’avion, et tient toute la semaine sur une charge.', 'The headphones that erase the subway, the office and the plane, and last all week on one charge.'),
                    'product' => 'casque', 'buy' => $T('Acheter', 'Buy now'), 'buttons' => [[$T('Comparer', 'Compare'), $compare]],
                    'photo' => $ph('accueil', 'Casque audio noir éclairé sur fond sombre', 'Black headphones lit against a dark background'),
                    'facts' => [['clock', $T('38 h d’autonomie', '38 h battery')], ['shield-check', $T('Garanti 2 ans', '2-year warranty')], ['refresh-cw', $T('30 jours d’essai', '30-day trial')]],
                ]),
                S::perks($theme, ['style' => 'dark', 'items' => [
                    ['truck', $T('Livré demain', 'Next-day delivery'), $T('Commandez avant 16 h', 'Order by 4 pm')],
                    ['wrench', $T('Réparé chez nous', 'Repaired in-house'), $T('Sous 5 jours en moyenne', '5 days on average')],
                    ['recycle', $T('Reprise immédiate', 'Instant trade-in'), $T('De votre ancien appareil', 'For your old device')],
                    ['credit-card', $T('Paiement sécurisé', 'Secure payment'), $T('Carte, mobile ou virement', 'Card, mobile or transfer')],
                ]]),
                S::products($theme, ['title' => $T('Les meilleures ventes', 'Best sellers'), 'more' => [$T('Tout le magasin', 'Shop all'), $all], 'products' => ['portable', 'telephone', 'montre', 'enceinte'], 'cols' => 4, 'bg' => 'light', 'show_category' => true]),
                S::aisles($theme, ['title' => $T('Trouvez votre rayon', 'Find your aisle'), 'bg' => 'white', 'items' => [
                    [$ph('tuile-ordinateurs', 'Bureau avec ordinateur et écran', 'Desk with a computer and monitor', 'monitor'), $T('Ordinateurs', 'Computers'), S::url('ordinateurs'), $T('Travailler, créer, étudier', 'Work, create, study')],
                    [$ph('tuile-audio', 'Écouteurs sans fil dans leur boîtier', 'Wireless earbuds in their case'), 'Audio', S::url('audio'), $T('S’isoler ou partager', 'Tune out or share')],
                    [$ph('tuile-mobiles', 'Téléphone tenu en main dans la rue', 'Phone held in the street', 'smartphone'), $T('Téléphones et montres', 'Phones and watches'), S::url('mobiles'), $T('Neufs ou reconditionnés', 'New or refurbished')],
                    [$ph('tuile-photo', 'Photographe tenant un appareil photo', 'Photographer holding a camera', 'camera'), $T('Photo et jeu', 'Photo and gaming'), S::url('photo'), $T('Pour le plaisir', 'Just for fun')],
                ]]),
                Y::bento($theme, ['eyebrow' => $T('Pourquoi chez nous', 'Why us'), 'title' => $T('Des appareils faits pour rester', 'Devices made to stay'), 'feature' => $workshop, 'items' => [
                    ['wrench', $T('Un atelier derrière le magasin', 'A workshop behind the store'), $T('Batterie, écran, connecteur : nos techniciens réparent ce que nous vendons, pièces d’origine en stock.', 'Battery, screen, connector: our technicians repair what we sell, with original parts in stock.')],
                    ['shield-check', $T('Deux ans, vraiment', 'Two years, really'), $T('Même sur le reconditionné, batterie comprise.', 'Even on refurbished devices, battery included.')],
                    ['star', $T('Testé avant d’être vendu', 'Tested before we sell it'), $T('Nous refusons un produit sur trois.', 'We turn down one product in three.')],
                    ['message-circle', $T('Conseil sans commission', 'No-commission advice'), $T('Nos vendeurs ne touchent rien de plus sur le modèle cher.', 'Our staff earn nothing extra on the pricier model.')],
                    ['recycle', $T('Rien à la poubelle', 'Nothing binned'), $T('Les pièces des appareils repris en réparent d’autres.', 'Parts from traded-in devices fix other ones.')],
                ]]),
                S::deal($theme, [
                    'eyebrow' => $T('Offre de la semaine', 'Deal of the week'), 'title' => $T('Écran Panorama 27 pouces, 50 € de moins', 'Panorama 27-inch monitor, $50 off'), 'text' => $T('Un seul câble, une image 4K et un bureau enfin dégagé.', 'One cable, a 4K picture and a desk that’s finally clear.'),
                    'date' => '2026-01-04T22:00', 'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('min', 'min'), $T('s', 'sec')], 'expired' => $T('Une nouvelle offre arrive.', 'A new deal is on its way.'),
                    'product' => 'ecran', 'buy' => $T('En profiter', 'Get the deal'), 'photo' => $ph('offre', 'Grand écran sur un bureau minimaliste', 'Large monitor on a minimalist desk', 'monitor'), 'tone' => 'dark', 'reverse' => true,
                ]),
                L::faqSearch($theme, ['title' => $T('Questions rapides', 'Quick questions'), 'items' => [
                    [$T('Que veut dire « reconditionné » ?', 'What does “refurbished” mean?'), $T('L’appareil a déjà servi. Nous le testons sur 42 points, changeons la batterie, puis le garantissons deux ans.', 'The device has been used before. We run 42 checks, replace the battery, then guarantee it for two years.')],
                    [$T('Puis-je essayer chez moi ?', 'Can I try it at home?'), $T('Oui, trente jours. Renvoyez-le dans son emballage, nous remboursons sous cinq jours.', 'Yes, for thirty days. Send it back in its packaging and we refund you within five days.')],
                    [$T('Transférez-vous mes données ?', 'Will you transfer my data?'), $T('Gratuitement en magasin, en une heure environ.', 'For free in store, in about an hour.')],
                ]]),
            ]];

        $pages[] = ['key' => 'compare', 'slug' => $u('comparer', 'compare'), 'title' => $T('Comparer', 'Compare'),
            'description' => $T('Nos casques et nos ordinateurs comparés en un tableau, avec notre avis sans détour.', 'Our headphones and computers compared in one table, with our honest opinion.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Comparatif', 'Comparison'), 'title' => $T('Lequel est fait pour vous ?', 'Which one is right for you?'), 'intro' => $T('Les chiffres qui comptent, et rien d’autre.', 'The numbers that matter, and nothing else.')], 'rule'),
                M::table($theme, ['title' => 'Audio', 'bg' => 'white', 'rows' => [
                    ['', $T('Casque Onde Pro', 'Wave Pro headphones'), $T('Enceinte Galet', 'Pebble speaker')],
                    [$T('Pour', 'Best for'), $T('Trajets, bureau, avion', 'Commute, office, plane'), $T('Cuisine, jardin, plage', 'Kitchen, garden, beach')],
                    [$T('Autonomie', 'Battery'), $T('38 heures', '38 hours'), $T('12 heures', '12 hours')],
                    [$T('Réduction de bruit', 'Noise cancelling'), $T('Oui', 'Yes'), $T('Non', 'No')],
                    [$T('Résiste à l’eau', 'Water-resistant'), $T('Pluie légère', 'Light rain'), $T('Immersion 30 min', '30 min submerged')],
                    [$T('Prix', 'Price'), $T('249 €', '$249'), $T('79 €', '$79')],
                ]]),
                S::products($theme, ['title' => $T('Les modèles comparés', 'The models compared'), 'products' => ['casque', 'enceinte', 'portable', 'ecran'], 'cols' => 4, 'bg' => 'light']),
                B::cta($theme, ['title' => $T('Toujours un doute ?', 'Still not sure?'), 'text' => $T('Dites-nous ce que vous en ferez et votre budget.', 'Tell us how you’ll use it and your budget.'), 'buttons' => [[$T('Demander un avis', 'Ask for advice'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'repair', 'slug' => $u('reparation', 'repair'), 'title' => $T('Réparation', 'Repair'),
            'description' => $T('Réparation de téléphones, ordinateurs et casques : tarifs fixes, devis gratuit, garantie six mois.', 'Phone, laptop and headphone repair: fixed prices, free quote, six-month warranty.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('L’atelier', 'The workshop'), 'title' => $T('Réparez avant de remplacer', 'Repair before you replace'), 'text' => $T('Huit appareils sur dix repartent réparés, acheté chez nous ou non.', 'Eight out of ten devices leave fixed, whether you bought them here or not.'), 'photo' => $workshop, 'tone' => 'dark']),
                L::priceMenu($theme, ['title' => $T('Tarifs fixes', 'Fixed prices'), 'bg' => 'white', 'groups' => [
                    [$T('Téléphones', 'Phones'), [[$T('Batterie', 'Battery'), $T('49 €', '$49'), $T('En 45 minutes', 'In 45 minutes')], [$T('Écran', 'Screen'), $T('dès 89 €', 'from $89'), $T('Le jour même', 'Same day')], [$T('Connecteur de charge', 'Charging port'), $T('59 €', '$59')]]],
                    [$T('Ordinateurs', 'Computers'), [[$T('Nettoyage complet', 'Full cleaning'), $T('39 €', '$39'), $T('Poussière, pâte thermique', 'Dust and thermal paste')], [$T('Disque et transfert', 'Drive and transfer'), $T('dès 119 €', 'from $119'), $T('Données copiées', 'Data copied over')], [$T('Clavier', 'Keyboard'), $T('dès 99 €', 'from $99')]]],
                ], 'note' => $T('Diagnostic gratuit. Si vous refusez le devis, vous ne payez rien.', 'Free diagnosis. If you decline the quote, you pay nothing.')]),
                L::formSection($theme, ['anchor' => 'devis', 'title' => $T('Demander un devis', 'Get a quote'), 'intro' => $T('Réponse dans la journée, du lundi au samedi.', 'Same-day reply, Monday to Saturday.'), 'items' => [['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['shield-check', $T('Réparation garantie six mois', 'Six-month repair warranty')]],
                    'form_name' => $T('Devis de réparation', 'Repair quote'),
                    'fields' => [['text', $T('Nom', 'Name'), 'nom', true, '50'], ['email', 'E-mail', 'email', true, '50'], ['text', $T('Appareil et modèle', 'Device and model'), 'appareil', true, '100'], ['textarea', $T('Que se passe-t-il ?', 'What’s wrong?'), 'message', true, '100']],
                    'button' => $T('Envoyer', 'Send'), 'success' => $T('Merci ! Votre devis arrive dans la journée.', 'Thank you! Your quote is coming today.')]),
            ]];

        $pages[] = ['key' => 'tradein', 'slug' => $u('reprise', 'trade-in'), 'title' => $T('Reprise', 'Trade-in'),
            'description' => $T('Faites reprendre votre ancien appareil et déduisez sa valeur de votre achat.', 'Trade in your old device and take its value off your purchase.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Reprise', 'Trade-in'), 'title' => $T('Votre ancien appareil vaut encore quelque chose', 'Your old device is still worth something')], 'rule'),
                B::steps($theme, ['title' => $T('En trois temps', 'In three steps'), 'bg' => 'white', 'items' => [
                    [$T('Décrivez-le', 'Describe it'), $T('Modèle, état, accessoires : deux minutes par message.', 'Model, condition, accessories: two minutes by message.')],
                    [$T('Recevez un prix', 'Get a price'), $T('Ferme pendant quatorze jours.', 'Guaranteed for fourteen days.')],
                    [$T('Apportez ou envoyez', 'Drop off or ship'), $T('La somme est déduite de votre achat, ou versée sous trois jours.', 'The amount comes off your purchase, or is paid within three days.')],
                ]]),
                M::table($theme, ['title' => $T('Exemples de reprise', 'Trade-in examples'), 'rows' => [
                    [$T('Appareil', 'Device'), $T('Très bon état', 'Very good'), $T('Traces d’usage', 'Signs of use'), $T('En panne', 'Not working')],
                    [$T('Téléphone, 2 ans', 'Phone, 2 years old'), $T('180 €', '$180'), $T('130 €', '$130'), $T('35 €', '$35')],
                    [$T('Portable, 3 ans', 'Laptop, 3 years old'), $T('290 €', '$290'), $T('210 €', '$210'), $T('60 €', '$60')],
                    [$T('Montre connectée', 'Smartwatch'), $T('70 €', '$70'), $T('45 €', '$45'), $T('10 €', '$10')],
                ], 'note' => $T('Vos données sont effacées devant vous, avec une attestation.', 'Your data is wiped in front of you, with a certificate.')]),
                B::cta($theme, ['title' => $T('Estimer mon appareil', 'Value my device'), 'text' => $T('Une photo et le modèle suffisent.', 'A photo and the model are enough.'), 'buttons' => [[$T('Envoyer une photo', 'Send a photo'), '/contact', 'accent']]]),
            ]];

        $pages[] = ['key' => 'warranty', 'slug' => $u('garantie-et-livraison', 'warranty-and-shipping'), 'title' => $T('Garantie et livraison', 'Warranty and shipping'),
            'description' => $T('Deux ans de garantie, trente jours d’essai, livraison demain : tout est expliqué ici.', 'Two-year warranty, thirty-day trial, next-day delivery: it’s all explained here.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Service', 'Service'), 'title' => $T('Garantie et livraison', 'Warranty and shipping')], 'rule'),
                L::tabs($theme, ['align' => 'center', 'bg' => 'white', 'title' => $T('L’essentiel', 'The essentials'), 'items' => [
                    [$T('Garantie', 'Warranty'), '<p>'.e($T('Tous nos appareils sont garantis deux ans, pièces et main-d’œuvre. Pendant la réparation, nous vous prêtons un modèle équivalent.', 'All our devices come with a two-year warranty, parts and labor. While we repair yours, we lend you an equivalent one.')).'</p>'],
                    [$T('Livraison', 'Shipping'), '<p>'.e($T('Standard à 4,90 €, offerte dès 60 €. Demain pour 9,90 €, si vous commandez avant 16 h. Retrait gratuit au magasin en deux heures.', 'Standard for $4.90, free over $60. Next day for $9.90 if you order by 4 pm. Free store pickup in two hours.')).'</p>'],
                    [$T('Retours', 'Returns'), '<p>'.e($T('Trente jours pour changer d’avis. L’appareil peut avoir été allumé, pas abîmé. L’étiquette de retour est offerte.', 'Thirty days to change your mind. The device may have been switched on, not damaged. The return label is free.')).'</p>'],
                ]]),
                B::stats($theme, ['items' => [[42, '', $T('points contrôlés', 'checks per device')], [2, $T(' ans', ' years'), $T('de garantie', 'of warranty')], [5, $T(' jours', ' days'), $T('de réparation en moyenne', 'average repair time')], [30, $T(' jours', ' days'), $T('pour essayer', 'to try it')]]]),
            ]];

        $pages[] = ['key' => 'business', 'slug' => $u('entreprises', 'business'), 'title' => $T('Entreprises', 'Business'),
            'description' => $T('Équiper une équipe : postes prêts à l’emploi, location, maintenance et facture à 30 jours.', 'Equip a team: ready-to-use workstations, leasing, maintenance and 30-day invoicing.'),
            'sections' => [
                L::heroSplit($theme, ['eyebrow' => $T('Entreprises', 'Business'), 'title' => $T('Un poste prêt en arrivant', 'A workstation ready on day one'), 'text' => $T('Nous installons, configurons et livrons. Votre nouvelle recrue n’a plus qu’à ouvrir l’écran.', 'We install, configure and deliver. Your new hire just opens the lid.'), 'photo' => $ph('entreprises', 'Équipe travaillant sur des ordinateurs portables', 'Team working on laptops', 'laptop'), 'tone' => 'primary', 'buttons' => [[$T('Parler à un conseiller', 'Talk to an adviser'), '/contact']]]),
                L::numbered($theme, ['title' => $T('Ce que nous prenons en charge', 'What we take care of'), 'items' => [
                    [$T('Le choix', 'Choosing'), $T('Trois configurations au plus, adaptées à vos métiers.', 'Three configurations at most, matched to your teams.')],
                    [$T('La préparation', 'Setting up'), $T('Comptes, logiciels et sécurité installés avant la livraison.', 'Accounts, software and security installed before delivery.')],
                    [$T('Le remplacement', 'Replacing'), $T('Un appareil en panne est échangé le lendemain.', 'A broken device is swapped the next day.')],
                    [$T('La fin de vie', 'End of life'), $T('Reprise, effacement certifié des données et recyclage.', 'Trade-in, certified data wiping and recycling.')],
                ]]),
                S::products($theme, ['title' => $T('Pour commencer', 'To get started'), 'category' => 'ordinateurs', 'count' => 4, 'cols' => 4, 'bg' => 'light']),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('le-magasin', 'our-store'), 'title' => $T('Le magasin', 'Our store'),
            'description' => $T('Un magasin, un atelier et une équipe qui essaie tout avant de vendre.', 'A store, a workshop and a team that tries everything before selling it.'),
            'sections' => [
                Y::pageTitle($theme, ['eyebrow' => $T('Le magasin', 'Our store'), 'title' => $T('Venez toucher, écouter, comparer', 'Come touch, listen, compare')], 'rule'),
                L::hours($theme, ['photo' => $ph('magasin', 'Magasin d’électronique avec des appareils exposés', 'Electronics store with devices on display', 'store'), 'title' => $T('Horaires', 'Opening hours'), 'hours' => [
                    [$T('Lundi', 'Monday'), $T('14 h – 19 h', '2 – 7 pm')], [$T('Mardi – samedi', 'Tuesday – Saturday'), $T('10 h – 19 h', '10 am – 7 pm'), true], [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
                ], 'items' => [['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000']], 'buttons' => [[$T('Nous contacter', 'Contact us'), '/contact']]]),
                B::testimonials($theme, ['title' => $T('Ce que disent nos clients', 'What customers say'), 'items' => [
                    [$T('On m’a déconseillé le modèle le plus cher. J’ai compris que j’étais au bon endroit.', 'They talked me out of the most expensive model. That’s when I knew I was in the right place.'), 'Julien P.', $T('Monteur vidéo', 'Video editor')],
                    [$T('Batterie changée en quarante minutes, le temps d’un café.', 'Battery replaced in forty minutes, the time for a coffee.'), 'Amina K.', $T('Étudiante', 'Student')],
                    [$T('Douze postes livrés, douze postes qui marchent. Rare.', 'Twelve workstations delivered, twelve that work. That’s rare.'), 'Sofia N.', $T('Directrice administrative', 'Office director')],
                ]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Conseil, commande ou réparation : écrivez-nous ou passez au magasin.', 'Advice, orders or repairs: write to us or drop by the store.'),
            'sections' => [
                B::contact($theme, ['bg' => 'white', 'eyebrow' => 'Contact', 'title' => $T('Posez votre question', 'Ask your question'), 'intro' => $T('Une personne de l’équipe vous répond, jamais un robot.', 'Someone from the team replies, never a bot.'), 'items' => [
                    ['mail', 'bonjour@exemple.org', 'mailto:bonjour@exemple.org'], ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'], ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                ]]),
            ]];

        return [
            'pages' => $pages,
            'shop' => $shop,
            'blog' => [
                'base' => $u('guides', 'guides'), 'title' => 'Guides',
                'categories' => ['achat' => $T('Bien acheter', 'Buying'), 'entretien' => $T('Entretien', 'Care')],
                'posts' => [
                    ['key' => 'casque', 'slug' => $u('choisir-un-casque', 'choosing-headphones'), 'category' => 'achat', 'title' => $T('Choisir un casque en quatre questions', 'Choosing headphones in four questions'), 'excerpt' => $T('Où, combien de temps, avec quel appareil et pour quel budget.', 'Where, how long, with which device and on what budget.'),
                        'photo' => $ph('article-casque', 'Casque audio posé sur un bureau', 'Headphones on a desk'), 'heading' => $T('Commencez par le lieu', 'Start with where'),
                        'body' => [$T('Dans les transports, la réduction de bruit change tout. À la maison, elle ne sert presque jamais : mettez plutôt le budget dans le confort.', 'On public transport, noise cancelling changes everything. At home you’ll hardly use it: spend on comfort instead.'), $T('Portez le casque dix minutes avant de décider. S’il serre un peu, il serrera beaucoup au bout de deux heures.', 'Wear them for ten minutes before deciding. If they pinch a little, they’ll pinch a lot after two hours.'), $T('Et vérifiez que les coussinets se remplacent : c’est la première pièce à s’user.', 'And check the ear pads can be replaced: they’re the first part to wear out.')]],
                    ['key' => 'batterie', 'slug' => $u('faire-durer-sa-batterie', 'making-your-battery-last'), 'category' => 'entretien', 'title' => $T('Faire durer sa batterie trois ans de plus', 'Making your battery last three more years'), 'excerpt' => $T('Deux habitudes simples suffisent.', 'Two simple habits are enough.'),
                        'photo' => $ph('article-batterie', 'Téléphone en charge posé sur une table', 'Phone charging on a table', 'smartphone'), 'quote' => $T('« La chaleur abîme plus une batterie que les années. »', '“Heat damages a battery more than age does.”'),
                        'body' => [$T('Restez entre 20 et 80 % quand vous le pouvez. Les charges complètes fatiguent la batterie, surtout la nuit sous un oreiller.', 'Stay between 20 and 80% when you can. Full charges wear a battery out, especially overnight under a pillow.'), $T('Évitez la voiture en plein soleil et retirez la coque si l’appareil chauffe en charge.', 'Avoid hot cars, and take the case off if the device warms up while charging.'), $T('Et quand elle faiblit, changez-la : c’est dix fois moins cher qu’un téléphone.', 'And when it fades, replace it: that’s a tenth of the price of a phone.')]],
                    ['key' => 'bureau', 'slug' => $u('bureau-a-la-maison', 'home-office-setup'), 'category' => 'achat', 'title' => $T('Un bureau à la maison, sans se ruiner', 'A home office without breaking the bank'), 'excerpt' => $T('Dans quel ordre s’équiper quand on ne peut pas tout acheter.', 'What to buy first when you can’t buy everything.'),
                        'photo' => $ph('article-bureau', 'Bureau à domicile avec écran et clavier', 'Home office with a monitor and keyboard', 'monitor'), 'heading' => $T('L’écran d’abord', 'The monitor first'),
                        'body' => [$T('Un écran à hauteur des yeux soulage la nuque dès le premier jour. C’est l’achat le plus utile, avant même un ordinateur neuf.', 'A monitor at eye level eases your neck from day one. It’s the most useful purchase, even before a new computer.'), $T('Ensuite un clavier et une souris séparés, puis une bonne lampe.', 'Then a separate keyboard and mouse, then a good lamp.'), $T('Le casque vient en dernier, sauf si vous partagez la pièce.', 'Headphones come last, unless you share the room.')]],
                ],
            ],
            'navigation' => [
                'menu' => [
                    ['label' => $T('Boutique', 'Shop'), 'url' => $all], ['label' => 'Audio', 'url' => S::url('audio')], ['label' => $T('Ordinateurs', 'Computers'), 'url' => S::url('ordinateurs')],
                    ['label' => $T('Comparer', 'Compare'), 'url' => $compare], ['label' => $T('Réparation', 'Repair'), 'url' => $repair],
                ],
                'cta_label' => $T('Voir la boutique', 'Visit the shop'), 'cta_url' => $all,
                'footer_text' => $T('Des appareils choisis, testés et réparés par la même équipe.', 'Devices chosen, tested and repaired by the same team.'),
                'footer_links' => [
                    ['label' => $T('Reprise', 'Trade-in'), 'url' => $tradeIn], ['label' => $T('Garantie et livraison', 'Warranty and shipping'), 'url' => $warranty], ['label' => $T('Entreprises', 'Business'), 'url' => $u('/entreprises', '/business')],
                    ['label' => 'Guides', 'url' => '/guides'], ['label' => $T('Le magasin', 'Our store'), 'url' => $u('/le-magasin', '/our-store')], ['label' => 'Contact', 'url' => '/contact'],
                ],
            ],
        ];
    },
];
