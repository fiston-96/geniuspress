<?php

/*
 * Pack « Bar à ongles, cils et sourcils » (secteur Beauté et bien-être) :
 * 8 pages, en français et en anglais. Manucure, semi-permanent, gel et nail art,
 * extensions et rehaussement de cils, sourcils, galerie filtrable, abonnements,
 * réservation, tendances (blog). Esprit pop et coloré : accueil scindé, bandeau
 * défilant incliné, cartes retournables. Les textes sont des exemples réalistes
 * à personnaliser. Les liens internes sont écrits avec les adresses de la langue
 * de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Beauté et bien-être', 'en' => 'Beauty and wellness'],
        'icon' => 'sparkles',
        'keywords' => ['bar à ongles', 'onglerie', 'prothésiste ongulaire', 'manucure', 'semi-permanent', 'nail art', 'extensions de cils', 'rehaussement de cils', 'sourcils', 'brow lift', 'nail bar', 'nail salon', 'lash bar', 'lash extensions', 'gel nails', 'brows', 'lash lift'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $p = fn (string $n) => $T($n.' €', '$'.$n); // prix dans un texte
        $cur = $T('€', '$');
        $services = $u('/prestations', '/services');
        $gallery = $u('/galerie', '/gallery');
        $memberships = $u('/abonnements', '/memberships');
        $book = $u('/reserver', '/book');
        $studio = $u('/le-studio', '/the-studio');
        $trends = $u('/tendances', '/trends');
        $contact = '/contact';

        // En-tête « giant » (grand titre à gauche) sur toutes les pages intérieures.
        $pageTitle = fn (array $d) => L::pageTitle($theme, 'giant', $d);

        $nails = $T('Ongles', 'Nails');
        $lashes = $T('Cils', 'Lashes');
        $brows = $T('Sourcils', 'Brows');
        // Galerie : [slot, icône, alt, catégorie] (réutilisée sur plusieurs pages, même texte alternatif).
        $g = [
            ['beaute-ongles-galerie-ongles-1', 'palette', $T('Ongles en amande avec nail art graphique rose, orange et doré', 'Almond nails with pink, orange and gold graphic nail art'), $nails],
            ['beaute-ongles-galerie-cils-1', 'eye', $T('Gros plan sur un œil maquillé avec extensions de cils volume russe', 'Close-up of an eye with Russian volume lash extensions'), $lashes],
            ['beaute-ongles-galerie-ongles-2', 'palette', $T('Main posée sur un tissu pastel, vernis semi-permanent lilas et paillettes', 'Hand resting on pastel fabric, lilac gel polish with glitter'), $nails],
            ['beaute-ongles-galerie-sourcils-1', 'sparkles', $T('Sourcils restructurés et laminés, effet brossé naturel, en gros plan', 'Close-up of shaped, laminated brows with a natural brushed-up look'), $brows],
            ['beaute-ongles-galerie-ongles-3', 'palette', $T('Ongles courts carrés en french manucure colorée arc-en-ciel', 'Short square nails with a colorful rainbow French manicure'), $nails],
            ['beaute-ongles-galerie-cils-2', 'eye', $T('Rehaussement de cils naturel avec teinture, yeux ouverts, peau sans maquillage', 'Natural lash lift with tint, eyes open, makeup-free skin'), $lashes],
            ['beaute-ongles-galerie-ongles-4', 'palette', $T('Ongles longs en gel avec motifs de fleurs peints à la main', 'Long gel nails with hand-painted flower designs'), $nails],
            ['beaute-ongles-galerie-sourcils-2', 'sparkles', $T('Esthéticienne dessinant la ligne des sourcils au crayon avant une teinture au henné', 'Brow artist mapping the brow line with a pencil before a henna tint'), $brows],
            ['beaute-ongles-galerie-cils-3', 'eye', $T('Pose d’extensions de cils à la pince sur une cliente allongée, cils inférieurs protégés', 'Lash artist applying extensions with tweezers to a client lying down, lower lashes taped'), $lashes],
            ['beaute-ongles-galerie-ongles-5', 'palette', $T('Mains tenant une tasse de café, ongles chromés effet miroir', 'Hands holding a coffee cup, mirror-effect chrome nails'), $nails],
            ['beaute-ongles-galerie-cils-4', 'eye', $T('Profil d’une cliente aux extensions de cils effet œil de biche', 'Profile of a client with doe-eye lash extensions'), $lashes],
            ['beaute-ongles-galerie-sourcils-3', 'sparkles', $T('Brow lift avant le brossage, produit appliqué sur des sourcils épais', 'Brow lamination in progress, product applied to thick brows'), $brows],
        ];
        $comptoir = ['beaute-ongles-comptoir', 'store', $T('Comptoir d’accueil coloré d’un bar à ongles avec néon lumineux et présentoir de vernis', 'Colorful nail bar reception desk with a neon sign and a polish display')];
        $studioPhoto = ['beaute-ongles-studio', 'armchair', $T('Bar à ongles lumineux avec fauteuils roses alignés, lampes et mur de vernis colorés', 'Bright nail bar with a row of pink chairs, lamps and a wall of colorful polishes')];
        $address = ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')];
        $phone = ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'];
        $mail = ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'];
        $hours = [
            [$T('Lundi', 'Monday'), $T('12 h – 20 h', '12 pm – 8 pm')],
            [$T('Mardi – vendredi', 'Tuesday – Friday'), $T('10 h – 20 h', '10 am – 8 pm')],
            [$T('Samedi', 'Saturday'), $T('9 h – 19 h', '9 am – 7 pm'), true],
            [$T('Dimanche', 'Sunday'), $T('11 h – 17 h (un dimanche sur deux)', '11 am – 5 pm (every other Sunday)')],
        ];
        $serviceOptions = [$T('Manucure semi-permanent', 'Gel manicure'), $T('Gel ou capsules', 'Gel or tips extensions'), $T('Nail art', 'Nail art'), $T('Beauté des pieds', 'Pedicure'), $T('Extensions de cils', 'Lash extensions'), $T('Rehaussement de cils', 'Lash lift'), $T('Sourcils', 'Brows'), $T('Remplissage', 'Infill')];

        $plans = [
            [$T('Nails Club', 'Nails Club'), '39', $cur, $T('/ mois', '/ month'), $T('Des mains toujours prêtes.', 'Hands always ready.'), [$T('1 semi-permanent mains par mois', '1 gel manicure a month'), $T('Dépose comprise', 'Removal included'), $T('−10 % sur le nail art', '10% off nail art'), '-'.$T('Remplissage cils', 'Lash infill')], $T('Rejoindre', 'Join')],
            [$T('Lash Club', 'Lash Club'), '59', $cur, $T('/ mois', '/ month'), $T('Des cils impeccables toute l’année.', 'Flawless lashes all year round.'), [$T('1 remplissage cils toutes les 3 semaines', '1 lash infill every 3 weeks'), $T('Pose complète offerte au bout de 6 mois', 'Free full set after 6 months'), $T('Réservation prioritaire', 'Priority booking'), $T('−10 % sur les sourcils', '10% off brows')], $T('Rejoindre', 'Join'), true, $T('Le plus populaire', 'Most popular')],
            [$T('Total Glam', 'Total Glam'), '89', $cur, $T('/ mois', '/ month'), $T('Ongles, cils et sourcils, tout compris.', 'Nails, lashes and brows, all included.'), [$T('1 semi-permanent mains par mois', '1 gel manicure a month'), $T('1 remplissage cils par mois', '1 lash infill a month'), $T('1 entretien sourcils par mois', '1 brow tidy a month'), $T('Une invitée −20 % chaque trimestre', 'A guest at 20% off every quarter')], $T('Rejoindre', 'Join')],
        ];
        $testimonials = ['eyebrow' => $T('Avis clientes', 'Reviews'), 'title' => $T('On repart avec le sourire (et des photos)', 'Leave smiling (and with photos)'), 'items' => [
            [$T('Mon nail art a tenu trois semaines sans un éclat, et l’équipe a reproduit exactement l’inspiration que j’avais apportée.', 'My nail art lasted three weeks without a chip, and the team recreated exactly the inspo I brought in.'), '[Prénom Nom]', $T('Abonnée Nails Club', 'Nails Club member')],
            [$T('Les extensions sont légères, je les oublie. Et le remplissage se prend en deux clics.', 'The extensions are so light I forget them. And booking an infill takes two clicks.'), '[Prénom Nom]', $T('Abonnée Lash Club', 'Lash Club member')],
            [$T('Premier brow lift de ma vie : mes sourcils n’ont jamais été aussi nets. Ambiance top, musique top.', 'First brow lift ever: my brows have never looked so neat. Great vibe, great music.'), '[Prénom Nom]', $T('Cliente', 'Client')],
            [$T('Venue entre copines pour un anniversaire : manucures, boissons et fous rires. On revient !', 'Came with friends for a birthday: manicures, drinks and lots of laughs. We’ll be back!'), '[Prénom Nom]', $T('Cliente', 'Client')],
        ]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Bar à ongles, cils et sourcils : semi-permanent, gel, nail art, extensions et rehaussement de cils, brow lift. Abonnements et réservation en ligne.', 'Nail, lash and brow bar: gel polish, extensions, nail art, lash extensions and lifts, brow lamination. Memberships and online booking.'),
            'sections' => [
                L::heroSplit($theme, [
                    'tone' => 'primary',
                    'reverse' => true,
                    'eyebrow' => $T('Nail & lash bar', 'Nail & lash bar'),
                    'title' => $T('Des ongles qui parlent, des cils qui volent', 'Nails that talk, lashes that fly'),
                    'text' => $T('Semi-permanent, nail art, extensions de cils et sourcils parfaits : réservez en une minute, repartez en beauté.', 'Gel polish, nail art, lash extensions and perfect brows: book in a minute, leave looking amazing.'),
                    'buttons' => [[$T('Réserver', 'Book now'), $book], [$T('Voir les prestations', 'See services'), $services]],
                    'photo' => ['beaute-ongles-accueil', 'palette', $T('Mains aux ongles colorés en nail art pop tenant des flacons de vernis vifs sur fond rose', 'Hands with bold pop-art nails holding bright polish bottles on a pink background')],
                ]),
                L::marquee($theme, ['tone' => 'accent', 'rotate' => -2, 'size' => 48, 'items' => [
                    $T('Semi-permanent', 'Gel polish'), 'Nail art', $T('Extensions de cils', 'Lash extensions'), $T('Rehaussement', 'Lash lift'), 'Brow lift', $T('Gel et capsules', 'Gel and tips'),
                ]]),
                L::flipCards($theme, ['eyebrow' => $T('Prestations', 'Services'), 'title' => $T('Retournez la carte, choisissez votre style', 'Flip the card, pick your style'), 'cols' => 4, 'items' => [
                    ['palette', $T('Semi-permanent', 'Gel polish'), $T('Couleur brillante, zéro éclat pendant trois semaines.', 'Glossy color, zero chips for three weeks.'), $T('Mains '.$p('35').' · pieds '.$p('39').' · dépose offerte', 'Hands '.$p('35').' · feet '.$p('39').' · free removal'), $T('Réserver', 'Book'), $book],
                    ['gem', 'Nail art', $T('Dessins, chromes, strass : vos idées sur vos ongles.', 'Designs, chrome, rhinestones: your ideas on your nails.'), $T('À partir de '.$p('5').' l’ongle · '.$p('20').' les dix', 'From '.$p('5').' per nail · '.$p('20').' for ten'), $T('Réserver', 'Book'), $book],
                    ['eye', $T('Extensions de cils', 'Lash extensions'), $T('Cil à cil, mixte ou volume russe.', 'Classic, hybrid or Russian volume.'), $T('Pose complète dès '.$p('79').' · remplissage dès '.$p('45'), 'Full set from '.$p('79').' · infill from '.$p('45')), $T('Réserver', 'Book'), $book],
                    ['sparkles', $T('Sourcils', 'Brows'), $T('Restructuration, teinture ou brow lift.', 'Shaping, tint or lamination.'), $T('Restructuration '.$p('20').' · brow lift '.$p('49'), 'Shaping '.$p('20').' · lamination '.$p('49')), $T('Réserver', 'Book'), $book],
                ]]),
                L::masonry($theme, ['eyebrow' => $T('Galerie', 'Gallery'), 'title' => $T('Fraîchement sorti du studio', 'Fresh from the studio'), 'filters' => true, 'all' => $T('Tout', 'All'), 'cols' => 4, 'mobile' => 2, 'bg' => 'light',
                    'photos' => array_slice($g, 0, 9)]),
                B::pricing($theme, ['eyebrow' => $T('Abonnements', 'Memberships'), 'title' => $T('Toujours prête, prix doux', 'Always ready, sweet prices'), 'bg' => 'white', 'url' => $memberships, 'items' => $plans]),
                L::testimonialSlider($theme, $testimonials),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Vos questions', 'Your questions'), 'placeholder' => $T('Rechercher : dépose, allergie, durée…', 'Search: removal, allergy, how long…'), 'items' => [
                    [$T('Combien de temps tient le semi-permanent ?', 'How long does gel polish last?'), $T('Deux à trois semaines selon la pousse de l’ongle et vos activités. Nous recommandons une dépose en studio pour protéger l’ongle naturel.', 'Two to three weeks depending on nail growth and your activities. We recommend an in-studio removal to protect your natural nails.')],
                    [$T('Les extensions de cils abîment-elles les cils naturels ?', 'Do lash extensions damage natural lashes?'), $T('Non si elles sont bien posées : nous adaptons la longueur et le poids à chaque cil, sans jamais coller plusieurs cils naturels entre eux.', 'Not when properly applied: we match length and weight to each lash and never glue natural lashes together.')],
                    [$T('Et si je suis allergique ?', 'What if I have allergies?'), $T('Signalez-le à la réservation. Un test de tolérance gratuit est proposé 48 heures avant toute première pose de cils ou teinture.', 'Let us know when booking. A free patch test is offered 48 hours before any first lash set or tint.')],
                    [$T('Combien de temps dure un rendez-vous ?', 'How long does an appointment take?'), $T('45 minutes pour un semi-permanent, 1 h 30 à 2 h pour une pose complète de cils, 45 minutes pour un brow lift.', '45 minutes for gel polish, 1.5 to 2 hours for a full lash set, 45 minutes for brow lamination.')],
                    [$T('Puis-je venir avec mon inspiration ?', 'Can I bring my own inspo?'), $T('Avec plaisir ! Montrez-nous une photo : nous vous disons ce qui est réalisable et le temps nécessaire.', 'Please do! Show us a photo: we will tell you what is possible and how long it takes.')],
                ]]),
                L::formSection($theme, [
                    'anchor' => 'reservation-rapide',
                    'eyebrow' => $T('Réservation rapide', 'Quick booking'),
                    'title' => $T('Un créneau ? On vous rappelle', 'Want a slot? We’ll call you back'),
                    'intro' => $T('Laissez votre demande : nous vous proposons un horaire par SMS dans l’heure, pendant l’ouverture du studio.', 'Leave your request: we text you a time slot within the hour during opening hours.'),
                    'items' => [$address, $phone],
                    'form_title' => $T('Ma demande', 'My request'),
                    'form_name' => $T('Réservation rapide', 'Quick booking'),
                    'fields' => [
                        ['select', $T('Prestation', 'Service'), 'prestation', true, '100', $serviceOptions],
                        ['text', $T('Prénom', 'First name'), 'prenom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                    ],
                    'button' => $T('Être rappelée', 'Get a call back'),
                    'success' => $T('C’est noté ! Nous vous envoyons un créneau par SMS très vite.', 'Got it! We will text you a time slot shortly.'),
                ]),
            ]];

        $pages[] = ['key' => 'services', 'slug' => $u('prestations', 'services'), 'title' => $T('Prestations', 'Services'),
            'description' => $T('Toutes les prestations du bar à ongles : manucure, semi-permanent, gel, nail art, beauté des pieds, extensions et rehaussement de cils, sourcils.', 'All nail bar services: manicures, gel polish, extensions, nail art, pedicures, lash extensions and lifts, brows.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Prestations', 'Services'), 'title' => $T('Le menu', 'The menu'), 'intro' => $T('Ongles, cils, sourcils : prix clairs, durées honnêtes, dépose toujours comprise dans le semi-permanent.', 'Nails, lashes, brows: clear prices, honest timings, removal always included with gel polish.')]),
                L::priceMenu($theme, ['groups' => [
                    [$T('Ongles des mains', 'Hands'), [
                        [$T('Manucure express', 'Express manicure'), $p('20'), $T('25 min · forme, cuticules, vernis classique', '25 min · shape, cuticles, regular polish')],
                        [$T('Semi-permanent', 'Gel polish'), $p('35'), $T('45 min · une couleur, dépose comprise', '45 min · one color, removal included'), $T('Best-seller', 'Best seller')],
                        [$T('Gel sur ongles naturels', 'Gel overlay'), $p('45'), $T('60 min · renforce les ongles fragiles', '60 min · strengthens weak nails')],
                        [$T('Capsules et gel', 'Gel extensions with tips'), $p('59'), $T('1 h 30 · longueur et forme au choix', '1.5 hrs · length and shape of your choice')],
                        [$T('Remplissage gel', 'Gel infill'), $p('42'), $T('60 min · toutes les trois à quatre semaines', '60 min · every three to four weeks')],
                    ]],
                    [$T('Pieds et nail art', 'Feet and nail art'), [
                        [$T('Semi-permanent pieds', 'Gel pedicure'), $p('39'), $T('45 min · bain, limage, couleur', '45 min · soak, filing, color')],
                        [$T('Beauté des pieds complète', 'Full pedicure'), $p('49'), $T('60 min · callosités, gommage, massage', '60 min · calluses, scrub, massage')],
                        [$T('Nail art simple', 'Simple nail art'), $p('5'), $T('par ongle · points, lignes, paillettes', 'per nail · dots, lines, glitter')],
                        [$T('Nail art complet', 'Full nail art'), $T('20 € – 35 €', '$20 – $35'), $T('10 ongles · chrome, dessins, strass', '10 nails · chrome, designs, rhinestones')],
                    ]],
                    [$T('Cils', 'Lashes'), [
                        [$T('Rehaussement et teinture', 'Lash lift and tint'), $p('59'), $T('50 min · tient six à huit semaines', '50 min · lasts six to eight weeks')],
                        [$T('Extensions cil à cil', 'Classic lash extensions'), $p('79'), $T('1 h 45 · effet naturel, mascara', '1 hr 45 · natural, mascara-like look')],
                        [$T('Extensions mixtes', 'Hybrid lash extensions'), $p('89'), $T('2 h · un peu plus de densité', '2 hrs · a little more fullness')],
                        [$T('Volume russe', 'Russian volume'), $p('105'), $T('2 h 15 · regard intense et léger', '2 hrs 15 · bold yet lightweight'), $T('Signature', 'Signature')],
                        [$T('Remplissage', 'Infill'), $T('45 € – 65 €', '$45 – $65'), $T('45 à 75 min · sous trois semaines', '45 to 75 min · within three weeks')],
                    ]],
                    [$T('Sourcils', 'Brows'), [
                        [$T('Restructuration', 'Brow shaping'), $p('20'), $T('25 min · cire et pince, ligne étudiée', '25 min · wax and tweeze, mapped line')],
                        [$T('Teinture ou henné', 'Tint or henna'), $p('22'), $T('25 min · effet poudré jusqu’à quatre semaines', '25 min · powdery look up to four weeks')],
                        [$T('Brow lift', 'Brow lamination'), $p('49'), $T('45 min · effet brossé six semaines', '45 min · brushed-up look for six weeks')],
                        [$T('Brow lift et teinture', 'Lamination and tint'), $p('62'), $T('60 min · le duo le plus demandé', '60 min · our most requested combo')],
                    ]],
                ], 'note' => $T('Prix TTC. Paiement par carte bancaire, virement ou paiement mobile.', 'Prices include taxes. Payment by card, bank transfer or mobile payment.'), 'buttons' => [[$T('Réserver', 'Book now'), $book]]]),
                L::imageAccordion($theme, ['eyebrow' => $T('Nos univers', 'Our worlds'), 'title' => $T('Quatre ateliers sous un même toit', 'Four studios under one roof'), 'bg' => 'light', 'items' => [
                    ['beaute-ongles-pose-gel', 'palette', $T('Prothésiste ongulaire sculptant un ongle en gel sous une lampe, pinceau à la main', 'Nail technician sculpting a gel nail under a lamp, brush in hand'), $T('Le bar à ongles', 'The nail bar'), $T('Six places côte à côte, lampes à LED et plus de 300 teintes.', 'Six seats side by side, LED lamps and over 300 shades.'), $gallery],
                    ['beaute-ongles-pose-cils', 'eye', $T('Technicienne posant des extensions de cils dans une cabine calme, lampe loupe', 'Lash artist applying extensions in a quiet room under a magnifying lamp'), $T('La cabine cils', 'The lash room'), $T('Lit confortable, lumière douce : beaucoup de clientes s’y endorment.', 'Comfy bed, soft light: many clients fall asleep.'), $gallery],
                    ['beaute-ongles-sourcils-henne', 'sparkles', $T('Application de henné sur des sourcils au pinceau fin, cliente allongée', 'Henna being applied to brows with a fine brush, client lying down'), $T('Le coin sourcils', 'The brow corner'), $T('Ligne étudiée au fil, puis teinte choisie ensemble.', 'Brows mapped with thread, then a shade chosen together.'), $gallery],
                    ['beaute-ongles-pedicure', 'armchair', $T('Fauteuil de pédicure avec bain à remous et pieds aux ongles vernis corail', 'Pedicure chair with a whirlpool foot bath and coral-polished toes'), $T('L’espace pieds', 'The pedicure lounge'), $T('Fauteuils massants et bain chaud, idéal à deux.', 'Massage chairs and warm foot baths, perfect for two.'), $gallery],
                ]]),
                L::numbered($theme, ['eyebrow' => $T('Votre rendez-vous', 'Your appointment'), 'title' => $T('Comment ça se passe', 'How it works'), 'buttons' => [[$T('Réserver', 'Book now'), $book]], 'items' => [
                    [$T('On écoute votre envie', 'We hear your idea'), $T('Photo d’inspiration, couleur, longueur : on valide ensemble ce qui vous ira le mieux.', 'Inspo photo, color, length: we agree together on what will suit you best.')],
                    [$T('On prépare', 'We prep'), $T('Ongles nettoyés, cuticules repoussées, cils et sourcils démaquillés. Outils stérilisés à chaque cliente.', 'Nails cleaned, cuticles pushed back, lashes and brows cleansed. Tools sterilized for every client.')],
                    [$T('On crée', 'We create'), $T('Le temps qu’il faut, avec des produits professionnels sans formaldéhyde.', 'As long as it takes, with formaldehyde-free professional products.')],
                    [$T('Vous repartez prête', 'You leave ready'), $T('Conseils d’entretien et rappel par SMS pour votre prochain remplissage.', 'Aftercare tips and a text reminder for your next infill.')],
                ]]),
            ]];

        $pages[] = ['key' => 'gallery', 'slug' => $u('galerie', 'gallery'), 'title' => $T('Galerie', 'Gallery'),
            'description' => $T('Galerie du studio : nail art, semi-permanent, gel, extensions et rehaussement de cils, sourcils. Filtrez par prestation et trouvez votre inspiration.', 'Studio gallery: nail art, gel polish, extensions, lash extensions and lifts, brows. Filter by service and find your inspiration.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Galerie', 'Gallery'), 'title' => $T('Inspiration', 'Inspo'), 'intro' => $T('Nos dernières créations, à filtrer par prestation. Une idée vous plaît ? Montrez-la-nous au rendez-vous.', 'Our latest work, filterable by service. Like something? Show us at your appointment.')]),
                L::masonry($theme, ['filters' => true, 'all' => $T('Tout', 'All'), 'cols' => 4, 'mobile' => 2, 'photos' => $g]),
                L::marquee($theme, ['tone' => 'dark', 'style' => 'outline', 'size' => 72, 'items' => ['#NailArt', '#LashGoals', '#BrowLift', '#ChromeNails', '#VolumeLashes']]),
                L::statement($theme, ['eyebrow' => $T('Partagez', 'Share'), 'before' => $T('Postez votre look et identifiez-nous :', 'Post your look and tag us:'), 'highlight' => $T('le plus beau du mois', 'the best one each month'), 'after' => $T(' gagne un nail art offert.', ' wins free nail art.'), 'buttons' => [[$T('Réserver mon prochain look', 'Book my next look'), $book]]]),
            ]];

        $pages[] = ['key' => 'memberships', 'slug' => $u('abonnements', 'memberships'), 'title' => $T('Abonnements', 'Memberships'),
            'description' => $T('Abonnements du bar à ongles : Nails Club, Lash Club et Total Glam. Semi-permanent, remplissage cils et sourcils chaque mois à prix doux.', 'Nail bar memberships: Nails Club, Lash Club and Total Glam. Gel polish, lash infills and brows every month at sweet prices.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Abonnements', 'Memberships'), 'title' => $T('Le club', 'The club'), 'intro' => $T('Un prix mensuel, des rendez-vous réservés en priorité et toujours une raison de sourire devant le miroir.', 'One monthly price, priority booking and always a reason to smile in the mirror.')]),
                B::pricing($theme, ['url' => $book, 'bg' => 'white', 'items' => $plans]),
                M::table($theme, ['eyebrow' => $T('Comparer', 'Compare'), 'title' => $T('Ce que vous économisez', 'What you save'), 'bg' => 'light', 'rows' => [
                    [$T('Formule', 'Plan'), $T('Sans abonnement', 'Pay as you go'), $T('Avec abonnement', 'With membership'), $T('Économie par mois', 'Monthly savings')],
                    ['Nails Club', $T('35 € + dépose', '$35 + removal'), $T('39 €, dépose et réductions comprises', '$39, removal and discounts included'), $T('jusqu’à 8 €', 'up to $8')],
                    ['Lash Club', $T('environ 75 €', 'about $75'), $T('59 €', '$59'), $T('environ 16 €', 'about $16')],
                    ['Total Glam', $T('environ 120 €', 'about $120'), $T('89 €', '$89'), $T('environ 31 €', 'about $31')],
                ], 'note' => $T('Montants indicatifs selon les prestations choisies.', 'Indicative amounts depending on the services chosen.')]),
                B::steps($theme, ['eyebrow' => $T('Comment ça marche', 'How it works'), 'title' => $T('Rejoindre le club en trois étapes', 'Join the club in three steps'), 'items' => [
                    [$T('Choisissez', 'Choose'), $T('Votre formule au studio ou lors de votre réservation.', 'Your plan at the studio or when booking.')],
                    [$T('Réservez', 'Book'), $T('Vos rendez-vous en priorité, jusqu’à huit semaines à l’avance.', 'Your appointments first, up to eight weeks ahead.')],
                    [$T('Profitez', 'Enjoy'), $T('Prélèvement mensuel, suspendable un mois par an.', 'Monthly payment, can be paused one month a year.')],
                ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur les abonnements', 'Membership questions'), 'bg' => 'light', 'items' => [
                    [$T('Y a-t-il un engagement ?', 'Is there a minimum term?'), $T('Trois mois minimum, puis résiliable à tout moment avec un mois de préavis.', 'Three months minimum, then cancel anytime with one month’s notice.')],
                    [$T('Une prestation non utilisée est-elle reportée ?', 'Do unused services roll over?'), $T('Oui, sur le mois suivant uniquement.', 'Yes, to the following month only.')],
                    [$T('Comment payer ?', 'How do I pay?'), $T('Par carte bancaire, virement ou paiement mobile, chaque mois à la même date.', 'By card, bank transfer or mobile payment, on the same date every month.')],
                    [$T('Puis-je changer de formule ?', 'Can I switch plans?'), $T('Oui, à tout moment : le changement s’applique le mois suivant.', 'Yes, anytime: the change applies from the next month.')],
                ]]),
            ]];

        $pages[] = ['key' => 'booking', 'slug' => $u('reserver', 'book'), 'title' => $T('Réserver', 'Book'),
            'description' => $T('Réservez votre rendez-vous au bar à ongles : prestation, date, créneau et prothésiste au choix. Confirmation par SMS, horaires et accès.', 'Book your nail bar appointment: service, date, time slot and technician of your choice. Text confirmation, hours and directions.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Réserver', 'Book now'), 'intro' => $T('Choisissez votre prestation et votre créneau : confirmation par SMS dans l’heure.', 'Choose your service and time slot: text confirmation within the hour.')]),
                L::formSection($theme, [
                    'anchor' => 'reservation',
                    'bg' => 'white',
                    'eyebrow' => $T('Le studio', 'The studio'),
                    'title' => $T('On vous attend', 'We’re waiting for you'),
                    'intro' => $T('Première visite ? −20 % sur votre première prestation, appliqués automatiquement.', 'First visit? 20% off your first service, applied automatically.'),
                    'items' => [$address, $phone, $mail],
                    'form_title' => $T('Mon rendez-vous', 'My appointment'),
                    'form_name' => $T('Réservation', 'Booking'),
                    'fields' => [
                        ['select', $T('Prestation', 'Service'), 'prestation', true, '100', $serviceOptions],
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['select', $T('Créneau', 'Time slot'), 'creneau', true, '50', [$T('Matin', 'Morning'), $T('Midi', 'Lunchtime'), $T('Après-midi', 'Afternoon'), $T('Soirée', 'Evening')]],
                        ['select', $T('Avec', 'With'), 'praticienne', false, '100', [$T('Peu importe', 'No preference'), '[Prénom Nom]']],
                        ['text', $T('Prénom et nom', 'Full name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', false, '100'],
                        ['textarea', $T('Votre inspiration ou une précision', 'Your inspo or any details'), 'message', false, '100'],
                    ],
                    'button' => $T('Envoyer ma réservation', 'Send my booking'),
                    'success' => $T('Merci ! Vous recevez la confirmation par SMS très bientôt.', 'Thank you! You will get a text confirmation shortly.'),
                ]),
                B::pillars($theme, ['eyebrow' => $T('Avant de venir', 'Before you come'), 'title' => $T('Trois petites choses', 'Three little things'), 'bg' => 'light', 'items' => [
                    ['droplet', $T('Cils sans mascara', 'No mascara'), $T('Venez démaquillée pour une pose ou un rehaussement de cils.', 'Come without eye makeup for lash extensions or a lift.')],
                    ['palette', $T('Votre inspiration', 'Your inspo'), $T('Gardez vos photos préférées sous la main pour le nail art.', 'Keep your favorite photos handy for nail art.')],
                    ['clock', $T('Cinq minutes d’avance', 'Five minutes early'), $T('Retard de plus de 15 minutes : la prestation peut être raccourcie.', 'Over 15 minutes late: your service may be shortened.')],
                ]]),
                L::hours($theme, [
                    'photo' => $comptoir,
                    'eyebrow' => $T('Horaires', 'Opening hours'),
                    'title' => $T('Ouvert sept jours sur sept', 'Open seven days a week'),
                    'hours' => $hours,
                    'items' => [$address, ['calendar', $T('Annulation gratuite jusqu’à 24 h avant', 'Free cancellation up to 24 hours before')]],
                ]),
            ]];

        $pages[] = ['key' => 'studio', 'slug' => $u('le-studio', 'the-studio'), 'title' => $T('Le studio', 'The studio'),
            'description' => $T('Le studio : un bar à ongles, cils et sourcils coloré, une équipe de prothésistes et techniciennes passionnées, des produits professionnels.', 'The studio: a colorful nail, lash and brow bar, a team of passionate technicians and artists, professional products.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Le studio', 'The studio'), 'title' => $T('Bienvenue au bar', 'Welcome to the bar')]),
                L::statement($theme, ['eyebrow' => $T('Notre idée', 'Our idea'), 'bg' => 'white', 'before' => $T('La beauté, ça doit être', 'Beauty should be'), 'highlight' => $T('fun, rapide et soigné', 'fun, quick and flawless'), 'after' => $T('en même temps.', 'all at once.'), 'text' => $T('Nous avons ouvert un studio où l’on vient entre deux rendez-vous ou entre copines, avec de la musique, des couleurs et des techniciennes qui ne transigent pas sur la qualité.', 'We opened a studio you can drop into between meetings or with friends, with music, color and artists who never compromise on quality.')]),
                B::split($theme, [
                    'eyebrow' => $T('Nos exigences', 'Our standards'),
                    'title' => $T('Pop dehors, sérieux dedans', 'Pop on the outside, serious inside'),
                    'html' => '<p>'.e($T('Derrière les néons, des règles strictes : outils stérilisés, limes à usage unique, produits professionnels et formation continue pour toute l’équipe.', 'Behind the neon lights, strict rules: sterilized tools, single-use files, professional products and ongoing training for the whole team.')).'</p>',
                    'bullets' => [$T('Vernis sans formaldéhyde ni toluène', 'Formaldehyde- and toluene-free polishes'), $T('Colles à cils pour yeux sensibles', 'Lash adhesives for sensitive eyes'), $T('Aspiration des poussières à chaque table', 'Dust extraction at every table')],
                    'photo' => $studioPhoto,
                    'bg' => 'light',
                ]),
                B::team($theme, ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Les artistes', 'The artists'), 'items' => [
                    ['[Prénom Nom]', $T('Fondatrice, prothésiste ongulaire', 'Founder, nail technician'), 'beaute-ongles-equipe-1'],
                    ['[Prénom Nom]', $T('Experte nail art', 'Nail art specialist'), 'beaute-ongles-equipe-2'],
                    ['[Prénom Nom]', $T('Lash artist, volume russe', 'Lash artist, Russian volume'), 'beaute-ongles-equipe-3'],
                    ['[Prénom Nom]', $T('Brow artist', 'Brow artist'), 'beaute-ongles-equipe-4'],
                ]]),
                L::statsLine($theme, ['bg' => 'light', 'items' => [
                    [300, '+', $T('teintes de vernis', 'polish shades')],
                    [6, '', $T('places au bar', 'seats at the bar')],
                    [4, '', $T('artistes passionnées', 'passionate artists')],
                    [21, $T(' jours', ' days'), $T('de tenue moyenne', 'average wear')],
                ]]),
            ]];

        $pages[] = ['key' => 'trends', 'slug' => $u('tendances', 'trends'), 'title' => $T('Tendances', 'Trends'),
            'description' => $T('Tendances ongles, cils et sourcils : couleurs de la saison, nail art, conseils d’entretien et idées à montrer à votre prothésiste.', 'Nail, lash and brow trends: shades of the season, nail art, aftercare tips and ideas to show your technician.'),
            'sections' => [
                $pageTitle(['eyebrow' => $T('Le blog', 'The blog'), 'title' => $T('Tendances', 'Trends'), 'intro' => $T('Couleurs, formes et astuces : ce qu’on adore en ce moment au studio.', 'Colors, shapes and tips: what we love at the studio right now.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                L::carousel($theme, ['eyebrow' => $T('Le moodboard', 'The moodboard'), 'title' => $T('Ce qu’on réalise le plus en ce moment', 'What we’re doing most right now'), 'bg' => 'light', 'ratio' => '1:1', 'per_view' => 4, 'items' => [
                    [$g[0][0], $g[0][1], $g[0][2], $T('Graphique et doré', 'Graphic and gold'), $T('Lignes nettes et touches métalliques.', 'Clean lines and metallic touches.'), $gallery],
                    [$g[9][0], $g[9][1], $g[9][2], $T('Chrome miroir', 'Mirror chrome'), $T('Effet perle ou argent, sur ongles courts.', 'Pearl or silver finish, on short nails.'), $gallery],
                    [$g[1][0], $g[1][1], $g[1][2], $T('Volume léger', 'Soft volume'), $T('Densité sans lourdeur.', 'Fullness without weight.'), $gallery],
                    [$g[3][0], $g[3][1], $g[3][2], $T('Sourcils brossés', 'Brushed-up brows'), $T('Le brow lift, naturel et net.', 'Lamination, natural and neat.'), $gallery],
                ]]),
                B::cta($theme, ['title' => $T('Une tendance vous tente ?', 'Tempted by a trend?'), 'text' => $T('Réservez et apportez votre inspiration : on l’adapte à vos ongles et à votre style.', 'Book and bring your inspo: we adapt it to your nails and style.'),
                    'buttons' => [[$T('Réserver', 'Book now'), $book, 'accent'], [$T('Voir la galerie', 'See the gallery'), $gallery, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez le bar à ongles, cils et sourcils : adresse, téléphone, e-mail, accès. Questions, événements privés et cartes cadeaux.', 'Contact the nail, lash and brow bar: address, phone, email, directions. Questions, private events and gift cards.'),
            'sections' => [
                $pageTitle(['eyebrow' => 'Contact', 'title' => $T('Dites-nous tout', 'Tell us everything'), 'intro' => $T('Une question, un anniversaire au studio, une carte cadeau ? Écrivez-nous, on répond vite.', 'A question, a birthday party at the studio, a gift card? Write to us, we reply fast.')]),
                B::contact($theme, [
                    'title' => $T('Nous écrire', 'Write to us'),
                    'intro' => $T('Pour réserver, le plus rapide reste la page de réservation.', 'To book, the booking page is the quickest way.'),
                    'items' => [$address, $phone, $mail, ['clock', $T('Ouvert 7 j/7, voir les horaires', 'Open 7 days, see hours')]],
                    'social' => ['instagram', 'tiktok', 'pinterest', 'facebook'],
                    'subject' => true,
                    'button' => $T('Envoyer', 'Send'),
                    'bg' => 'white',
                ]),
                B::schedule($theme, ['eyebrow' => $T('Infos pratiques', 'Practical info'), 'title' => $T('Venir au studio', 'Getting to the studio'), 'groups' => [
                    [$T('Accès', 'Access'), [
                        ['bus', $T('Arrêt de transport en commun à 2 minutes', 'Public transport stop 2 minutes away')],
                        ['car', $T('Parking public au coin de la rue', 'Public parking around the corner')],
                        ['accessibility', $T('Studio de plain-pied', 'Step-free studio')],
                    ]],
                    [$T('Événements et cadeaux', 'Events and gifts'), [
                        ['party-popper', $T('Anniversaires et EVJF jusqu’à 6 personnes', 'Birthdays and bachelorette parties up to 6 guests')],
                        ['gift', $T('Cartes cadeaux dès '.$p('20'), 'Gift cards from '.$p('20'))],
                        ['credit-card', $T('Carte bancaire, virement ou paiement mobile', 'Card, bank transfer or mobile payment')],
                    ]],
                ]]),
                L::photoBand($theme, [
                    'photo' => ['beaute-ongles-vitrine', 'store', $T('Façade vitrée colorée d’un bar à ongles avec néon rose, vue depuis la rue le soir', 'Colorful glass storefront of a nail bar with a pink neon sign, seen from the street at dusk')],
                    'title' => $T('Passez nous dire bonjour', 'Come and say hi'),
                    'text' => $T('Sans rendez-vous pour une manucure express quand une place se libère.', 'Walk in for an express manicure when a seat is free.'),
                    'buttons' => [[$T('Réserver', 'Book now'), $book]],
                ]),
            ]];

        $blogData = [
            'base' => $u('tendances', 'trends'),
            'title' => $T('Tendances', 'Trends'),
            'categories' => ['ongles' => $nails, 'cils' => $lashes, 'sourcils' => $brows],
            'posts' => [
                ['key' => 'couleurs', 'slug' => $u('couleurs-de-la-saison', 'shades-of-the-season'), 'category' => 'ongles', 'tags' => [$T('Couleurs', 'Colors')],
                    'title' => $T('Les couleurs d’ongles de la saison', 'This season’s nail colors'),
                    'excerpt' => $T('Du lilas laiteux au rouge cerise, les teintes que l’on pose le plus au studio en ce moment.', 'From milky lilac to cherry red, the shades we paint most at the studio right now.'),
                    'photo' => ['beaute-ongles-article-couleurs', 'palette', $T('Nuancier de vernis colorés disposé en éventail sur une table rose', 'Fan of colorful nail polish swatches on a pink table')],
                    'heading' => $T('Choisir selon sa carnation', 'Choosing for your skin tone'),
                    'body' => [
                        $T('Chaque saison a ses teintes phares, mais la meilleure couleur reste celle qui vous donne envie de regarder vos mains.', 'Every season has its star shades, but the best color is still the one that makes you want to look at your hands.'),
                        $T('Les tons froids (lilas, bleu glacier) illuminent les carnations aux reflets rosés ; les tons chauds (corail, terracotta) subliment les carnations dorées.', 'Cool tones (lilac, icy blue) brighten pink-undertone skin; warm tones (coral, terracotta) flatter golden undertones.'),
                        $T('Un doute ? Nous posons deux teintes sur un ongle test avant de commencer.', 'Not sure? We test two shades on one nail before starting.'),
                    ]],
                ['key' => 'cils', 'slug' => $u('entretenir-ses-extensions-de-cils', 'lash-extension-aftercare'), 'category' => 'cils', 'tags' => [$T('Entretien', 'Aftercare')],
                    'title' => $T('Entretenir ses extensions de cils', 'Caring for your lash extensions'),
                    'excerpt' => $T('Pas d’eau pendant 24 heures, une brosse chaque matin : les gestes pour garder vos cils jusqu’au remplissage.', 'No water for 24 hours, a brush every morning: how to keep your lashes until your infill.'),
                    'photo' => ['beaute-ongles-article-cils', 'eye', $T('Femme brossant ses extensions de cils avec un goupillon devant un miroir', 'Woman brushing her lash extensions with a spoolie in front of a mirror')],
                    'quote' => $T('« Un cil brossé chaque matin, c’est une semaine de tenue en plus. »', '“Brushing your lashes every morning buys an extra week of wear.”'),
                    'body' => [
                        $T('Évitez l’eau, la vapeur et le sauna pendant les 24 heures qui suivent la pose : la colle termine de sécher.', 'Avoid water, steam and saunas for 24 hours after your appointment: the adhesive is still curing.'),
                        $T('Nettoyez vos cils avec un nettoyant sans huile et brossez-les chaque matin.', 'Clean your lashes with an oil-free cleanser and brush them every morning.'),
                        $T('Prévoyez un remplissage toutes les deux à trois semaines, selon le cycle naturel de vos cils.', 'Plan an infill every two to three weeks, depending on your natural lash cycle.'),
                    ]],
                ['key' => 'brow-lift', 'slug' => $u('brow-lift-mode-emploi', 'brow-lamination-guide'), 'category' => 'sourcils', 'tags' => ['Brow lift'],
                    'title' => $T('Brow lift : mode d’emploi', 'Brow lamination: the guide'),
                    'excerpt' => $T('Pour qui, combien de temps, quel entretien : tout savoir avant votre premier brow lift.', 'Who it’s for, how long it lasts, how to care for it: everything before your first lamination.'),
                    'photo' => ['beaute-ongles-article-sourcils', 'sparkles', $T('Gros plan sur des sourcils fraîchement laminés, brossés vers le haut', 'Close-up of freshly laminated brows brushed upward')],
                    'heading' => $T('Pour qui ?', 'Who is it for?'),
                    'body' => [
                        $T('Le brow lift discipline les sourcils rebelles et donne un effet plus fourni aux sourcils clairsemés, sans maquillage.', 'Lamination tames unruly brows and makes sparse brows look fuller, without makeup.'),
                        $T('L’effet dure environ six semaines. Évitez l’eau et le maquillage des sourcils pendant 24 heures.', 'Results last about six weeks. Avoid water and brow makeup for 24 hours.'),
                        $T('Un sérum nourrissant le soir garde les poils souples entre deux séances.', 'A nourishing serum at night keeps brow hairs soft between sessions.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Prestations', 'Services'), 'url' => $services],
                    ['label' => $T('Galerie', 'Gallery'), 'url' => $gallery],
                    ['label' => $T('Abonnements', 'Memberships'), 'url' => $memberships],
                    ['label' => $T('Le studio', 'Studio'), 'url' => $studio],
                    ['label' => $T('Tendances', 'Trends'), 'url' => $trends],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Réserver', 'Book now'),
                'cta_url' => $book,
                'announcement' => [$T('Première visite', 'First visit'), $T('−20 % sur votre première prestation, ongles, cils ou sourcils.', '20% off your first service: nails, lashes or brows.'), $T('Réserver', 'Book now'), $book],
                'footer_text' => $T('Bar à ongles, cils et sourcils : semi-permanent, nail art, extensions et rehaussement de cils, brow lift. Pop, rapide et impeccable.', 'Nail, lash and brow bar: gel polish, nail art, lash extensions and lifts, brow lamination. Pop, quick and flawless.'),
                'footer_links' => [
                    ['label' => $T('Prestations', 'Services'), 'url' => $services],
                    ['label' => $T('Abonnements', 'Memberships'), 'url' => $memberships],
                    ['label' => $T('Réserver', 'Book now'), 'url' => $book],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
