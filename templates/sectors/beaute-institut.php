<?php

/*
 * Pack « Institut de beauté » (secteur Beauté et bien-être) : 8 pages, en
 * français et en anglais. Soins du visage, regard, épilation, maquillage,
 * beauté des mains et des pieds, forfaits et cures, cartes cadeaux, conseils
 * beauté (blog). Esprit éditorial très photographique : titres à empattements,
 * carte des soins présentée comme une carte de restaurant. Les textes sont des
 * exemples réalistes à personnaliser. Les liens internes sont écrits avec les
 * adresses de la langue de la page, sans préfixe.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Beauté et bien-être', 'en' => 'Beauty and wellness'],
        'icon' => 'sparkles',
        'keywords' => ['institut de beauté', 'esthéticienne', 'soins du visage', 'épilation', 'maquillage', 'manucure', 'pédicure', 'beauté des mains', 'beauté des pieds', 'rehaussement de cils', 'beauty salon', 'beauty institute', 'esthetician', 'facial', 'waxing', 'makeup', 'manicure', 'pedicure', 'skincare'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $p = fn (string $n) => $T($n.' €', '$'.$n); // prix dans un texte
        $cur = $T('€', '$');
        $treatments = $u('/soins', '/treatments');
        $packages = $u('/forfaits-et-cures', '/packages');
        $institute = $u('/institut', '/about');
        $team = $u('/equipe', '/team');
        $gifts = $u('/cartes-cadeaux', '/gift-cards');
        $notes = $u('/conseils-beaute', '/beauty-notes');
        $contact = '/contact';
        $book = '/contact#reservation';

        // Photos réutilisées sur plusieurs pages (même emplacement, même texte alternatif).
        $ph = [
            'visage' => ['beaute-institut-visage', 'sparkles', $T('Esthéticienne appliquant un masque à l’argile au pinceau sur le visage d’une cliente allongée', 'Esthetician brushing a clay mask onto the face of a client lying on a treatment bed')],
            'regard' => ['beaute-institut-regard', 'eye', $T('Gros plan sur un rehaussement de cils en cours, yeux fermés, mains gantées de l’esthéticienne', 'Close-up of a lash lift in progress, eyes closed, the esthetician’s gloved hands at work')],
            'epilation' => ['beaute-institut-epilation', 'leaf', $T('Esthéticienne appliquant une cire tiède à la spatule sur une jambe, cabine claire', 'Esthetician applying warm wax with a spatula to a leg in a bright treatment room')],
            'maquillage' => ['beaute-institut-maquillage', 'brush', $T('Maquilleuse posant un fard à paupières sur une cliente assise devant un miroir lumineux', 'Makeup artist applying eyeshadow to a client seated in front of a lighted mirror')],
            'mains' => ['beaute-institut-mains', 'hand-heart', $T('Manucure soignée en cours, ongles vernis nude, coussin de manucure et flacons de vernis', 'Careful manicure in progress, nude polished nails, manicure cushion and polish bottles')],
            'pieds' => ['beaute-institut-pieds', 'droplet', $T('Pieds plongés dans un bain de pédicure avec pétales de fleurs et serviette roulée', 'Feet soaking in a pedicure bowl with flower petals and a rolled towel')],
            'cabine' => ['beaute-institut-cabine', 'bed', $T('Cabine de soins lumineuse avec table de massage, serviettes pliées et plantes vertes', 'Bright treatment room with a massage table, folded towels and green plants')],
            'comptoir' => ['beaute-institut-comptoir', 'store', $T('Comptoir d’accueil d’un institut de beauté avec bouquet de fleurs et étagères de soins', 'Beauty salon reception desk with a bouquet of flowers and shelves of skincare products')],
            'produits' => ['beaute-institut-produits', 'flask-conical', $T('Flacons de sérums et pots de crème posés sur un plateau en marbre, lumière naturelle', 'Serum bottles and cream jars on a marble tray in natural light')],
            'histoire' => ['beaute-institut-histoire', 'flower-2', $T('Esthéticienne souriante préparant sa cabine, bouquet de pivoines au premier plan', 'Smiling esthetician setting up her treatment room, peonies in the foreground')],
        ];
        $hours = [
            [$T('Lundi', 'Monday'), $T('Fermé', 'Closed')],
            [$T('Mardi – vendredi', 'Tuesday – Friday'), $T('9 h 30 – 19 h 30', '9:30 am – 7:30 pm')],
            [$T('Jeudi (nocturne)', 'Thursday (late night)'), $T('9 h 30 – 21 h', '9:30 am – 9 pm'), true],
            [$T('Samedi', 'Saturday'), $T('9 h – 18 h', '9 am – 6 pm')],
            [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
        ];
        $address = ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')];
        $phone = ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'];
        $mail = ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'];

        // Carte des soins : [titre, [[soin, prix, description (avec durée), étiquette?]], photo].
        $menu = [
            'visage' => [$T('Soins du visage', 'Facials'), [
                [$T('Soin éclat express', 'Express glow facial'), $p('45'), $T('30 min · nettoyage, gommage doux et masque', '30 min · cleanse, gentle exfoliation and mask')],
                [$T('Soin hydratation profonde', 'Deep hydration facial'), $p('69'), $T('60 min · pour les peaux sèches ou tiraillées', '60 min · for dry or tight skin')],
                [$T('Soin purifiant', 'Purifying facial'), $p('72'), $T('60 min · extraction douce, peaux mixtes à grasses', '60 min · gentle extractions, combination to oily skin'), $T('Ados bienvenus', 'Teens welcome')],
                [$T('Soin anti-âge liftant', 'Lifting anti-aging facial'), $p('95'), $T('75 min · massage sculptant et masque raffermissant', '75 min · sculpting massage and firming mask'), $T('Signature', 'Signature')],
                [$T('Soin homme', 'Men’s facial'), $p('59'), $T('45 min · nettoyage, rasage apaisé, hydratation', '45 min · cleanse, post-shave soothing, hydration')],
            ], $ph['visage']],
            'regard' => [$T('Regard', 'Brows and lashes'), [
                [$T('Rehaussement de cils', 'Lash lift'), $p('65'), $T('50 min · courbure naturelle pendant six à huit semaines', '50 min · natural curl for six to eight weeks')],
                [$T('Teinture des cils', 'Lash tint'), $p('22'), $T('20 min · cils plus visibles sans mascara', '20 min · defined lashes without mascara')],
                [$T('Restructuration des sourcils', 'Brow shaping'), $p('25'), $T('25 min · étude de la ligne, pince et cire', '25 min · brow mapping, tweezing and wax')],
                [$T('Teinture des sourcils', 'Brow tint'), $p('18'), $T('15 min · teinte choisie avec vous', '15 min · shade chosen with you')],
            ], $ph['regard']],
            'epilation' => [$T('Épilation', 'Waxing'), [
                [$T('Lèvre ou menton', 'Lip or chin'), $p('10'), $T('10 min · cire tiède adaptée au visage', '10 min · warm wax suited to the face')],
                [$T('Aisselles', 'Underarms'), $p('14'), $T('15 min · cire basse température', '15 min · low-temperature wax')],
                [$T('Maillot classique ou intégral', 'Bikini or Brazilian'), $T('18 € – 38 €', '$18 – $38'), $T('15 à 35 min · cire pelable pour les zones sensibles', '15 to 35 min · stripless wax for sensitive areas')],
                [$T('Demi-jambes ou jambes complètes', 'Half or full legs'), $T('24 € – 38 €', '$24 – $38'), $T('25 à 45 min · cire à bande ou tiède', '25 to 45 min · strip or warm wax')],
                [$T('Dos ou torse', 'Back or chest'), $p('32'), $T('30 min · épilation masculine', '30 min · men’s waxing')],
            ], $ph['epilation']],
            'maquillage' => [$T('Maquillage', 'Makeup'), [
                [$T('Maquillage jour', 'Daytime makeup'), $p('35'), $T('30 min · teint frais et regard souligné', '30 min · fresh complexion and defined eyes')],
                [$T('Maquillage soirée', 'Evening makeup'), $p('55'), $T('45 min · regard intense, tenue longue durée', '45 min · bold eyes, long-wear finish')],
                [$T('Cours d’auto-maquillage', 'Self-makeup lesson'), $p('75'), $T('75 min · vos produits, vos gestes, une fiche à emporter', '75 min · your products, your techniques, a take-home guide')],
                [$T('Maquillage de mariée', 'Bridal makeup'), $p('120'), $T('60 min · essai compris, tenue toute la journée', '60 min · trial included, lasts all day'), $T('Sur réservation', 'By appointment')],
            ], $ph['maquillage']],
            'mains' => [$T('Beauté des mains', 'Hands'), [
                [$T('Manucure express', 'Express manicure'), $p('25'), $T('30 min · limage, cuticules, vernis classique', '30 min · filing, cuticle care, classic polish')],
                [$T('Manucure soin', 'Spa manicure'), $p('39'), $T('50 min · gommage, masque et massage des mains', '50 min · scrub, mask and hand massage')],
                [$T('Vernis semi-permanent', 'Gel polish'), $p('35'), $T('45 min · tenue jusqu’à trois semaines', '45 min · lasts up to three weeks')],
                [$T('Dépose semi-permanent', 'Gel polish removal'), $p('12'), $T('20 min · sans abîmer l’ongle naturel', '20 min · without damaging the natural nail')],
            ], $ph['mains']],
            'pieds' => [$T('Beauté des pieds', 'Feet'), [
                [$T('Beauté des pieds express', 'Express pedicure'), $p('32'), $T('35 min · bain, limage et vernis', '35 min · soak, filing and polish')],
                [$T('Pédicure complète', 'Full pedicure'), $p('52'), $T('60 min · callosités, gommage, massage et vernis', '60 min · calluses, scrub, massage and polish')],
                [$T('Semi-permanent pieds', 'Gel polish for toes'), $p('38'), $T('45 min · couleur impeccable tout l’été', '45 min · flawless color all summer')],
                [$T('Soin pieds fatigués', 'Tired feet treatment'), $p('29'), $T('30 min · enveloppement rafraîchissant et réflexologie', '30 min · cooling wrap and reflexology')],
            ], $ph['pieds']],
        ];

        $teamItems = [
            ['[Prénom Nom]', $T('Fondatrice, esthéticienne diplômée', 'Founder, licensed esthetician'), 'beaute-institut-equipe-1'],
            ['[Prénom Nom]', $T('Experte soins du visage', 'Facial specialist'), 'beaute-institut-equipe-2'],
            ['[Prénom Nom]', $T('Maquilleuse professionnelle', 'Professional makeup artist'), 'beaute-institut-equipe-3'],
            ['[Prénom Nom]', $T('Technicienne cils et sourcils', 'Lash and brow technician'), 'beaute-institut-equipe-4'],
        ];
        $testimonials = ['eyebrow' => $T('Elles et ils en parlent', 'In their words'), 'title' => $T('Le plus beau compliment : revenir', 'The best compliment: coming back'), 'items' => [
            [$T('Une heure de soin anti-âge et une peau que je n’avais pas eue depuis des années. Les conseils pour la maison sont précieux.', 'One hour of the anti-aging facial and skin I hadn’t had in years. The at-home advice is priceless.'), '[Prénom Nom]', $T('Cliente depuis 3 ans', 'Client for 3 years')],
            [$T('Épilation rapide, presque indolore, et une cabine impeccable. Je ne vais plus ailleurs.', 'Quick, almost painless waxing and a spotless room. I don’t go anywhere else now.'), '[Prénom Nom]', $T('Cliente', 'Client')],
            [$T('Maquillage de mariage parfait du matin jusqu’au bout de la nuit, et l’essai m’avait complètement rassurée.', 'Wedding makeup that stayed perfect from morning until late at night, and the trial completely reassured me.'), '[Prénom Nom]', $T('Jeune mariée', 'Bride')],
            [$T('J’ai offert une carte cadeau à mon compagnon pour un soin homme : il a déjà repris rendez-vous.', 'I gave my partner a gift card for a men’s facial: he has already booked again.'), '[Prénom Nom]', $T('Cliente', 'Client')],
        ]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Institut de beauté : soins du visage, épilation, maquillage, beauté des mains et des pieds. Carte des soins, rituels et réservation en ligne.', 'Beauty institute: facials, waxing, makeup, manicures and pedicures. Treatment menu, signature rituals and online booking.'),
            'sections' => [
                L::heroEditorial($theme, [
                    'eyebrow' => $T('Institut de beauté', 'Beauty institute'),
                    'title' => $T('Le soin, avec le temps qu’il mérite', 'Skincare, with the time it deserves'),
                    'text' => $T('Visage, regard, épilation, maquillage, mains et pieds : des soins précis, des produits choisis avec exigence et une équipe qui prend le temps de vous écouter.', 'Face, brows and lashes, waxing, makeup, hands and feet: precise treatments, carefully chosen products and a team that takes time to listen.'),
                    'buttons' => [[$T('Réserver un soin', 'Book a treatment'), $book], [$T('Voir la carte des soins', 'See the treatment menu'), $treatments]],
                    'photo' => ['beaute-institut-accueil', 'sparkles', $T('Cliente détendue recevant un soin du visage, les mains de l’esthéticienne sur ses tempes, lumière douce', 'Relaxed client receiving a facial, the esthetician’s hands on her temples, soft light')],
                    'facts' => [
                        ['clock', $T('Ouvert jusqu’à 21 h', 'Open until 9 pm'), $T('Nocturne le jeudi, samedi en continu', 'Late night on Thursdays, open all day Saturday')],
                        ['leaf', $T('Produits choisis', 'Carefully chosen products'), $T('Formules douces, testées sous contrôle dermatologique', 'Gentle formulas, dermatologically tested')],
                        ['calendar-check', $T('Réservation simple', 'Easy booking'), $T('En ligne, par téléphone ou à l’accueil', 'Online, by phone or at the front desk')],
                    ],
                ]),
                L::priceMenu($theme, [
                    'eyebrow' => $T('La carte des soins', 'Treatment menu'),
                    'title' => $T('Choisissez votre moment', 'Choose your moment'),
                    'intro' => $T('Une sélection de nos soins les plus demandés. La durée indiquée comprend l’accueil et le conseil.', 'A selection of our most requested treatments. Times include welcome and consultation.'),
                    'groups' => [$menu['visage'], $menu['epilation'], $menu['maquillage'], $menu['mains']],
                    'note' => $T('Tarifs TTC. Paiement par carte bancaire, virement ou paiement mobile.', 'Prices include taxes. Payment by card, bank transfer or mobile payment.'),
                    'buttons' => [[$T('Toute la carte', 'Full menu'), $treatments, 'outline']],
                ]),
                L::overlap($theme, [
                    'photo' => $ph['cabine'],
                    'eyebrow' => $T('L’institut', 'The institute'),
                    'title' => $T('Un lieu calme, pensé pour vous', 'A calm place, designed around you'),
                    'html' => '<p>'.e($T('Quatre cabines lumineuses, une salle de manucure face au jardin et un salon de thé pour patienter. Chaque soin commence par un échange : votre peau, vos envies, votre rythme.', 'Four bright treatment rooms, a manicure lounge overlooking the garden and a tea corner while you wait. Every treatment begins with a conversation: your skin, your wishes, your pace.')).'</p>',
                    'bullets' => [$T('Diagnostic de peau offert au premier soin', 'Free skin analysis with your first facial'), $T('Linge et matériel à usage unique ou stérilisé', 'Single-use or sterilized linens and tools'), $T('Cabine accessible de plain-pied', 'Step-free treatment room')],
                    'buttons' => [[$T('Découvrir l’institut', 'Discover the institute'), $institute]],
                ]),
                L::promoGrid($theme, [
                    'eyebrow' => $T('Rituels et offres', 'Rituals and offers'),
                    'title' => $T('Nos rituels du moment', 'Our current rituals'),
                    'items' => [
                        ['beaute-institut-rituel-eclat', 'sun', $T('Cliente au teint lumineux se regardant dans un miroir après un soin, sourire naturel', 'Client with glowing skin looking in a mirror after a facial, natural smile'), $T('Rituel signature', 'Signature ritual'), $T('Éclat du teint · 90 min', 'Radiant skin · 90 min'), $T('Soin du visage, rehaussement de cils et manucure express pour un regard reposé.', 'Facial, lash lift and express manicure for a well-rested look.'), $T('Voir les forfaits', 'See packages'), $packages],
                        ['beaute-institut-rituel-mariee', 'heart', $T('Future mariée pendant son essai maquillage, voile posé sur les épaules', 'Bride-to-be during her makeup trial, veil over her shoulders'), $T('Mariage', 'Weddings'), $T('Beauté de la mariée', 'Bridal beauty'), $T('Essai, maquillage et soins du jour J.', 'Trial, makeup and big-day treatments.'), $T('Le forfait', 'The package'), $packages],
                        ['beaute-institut-rituel-duo', 'gift', $T('Coffret cadeau entrouvert avec carte manuscrite, ruban et petit flacon de soin', 'Half-open gift box with a handwritten card, ribbon and a small skincare bottle'), $T('À offrir', 'To give'), $T('Cartes cadeaux', 'Gift cards'), $T('Un soin ou un montant, envoyé le jour même.', 'A treatment or an amount, sent the same day.'), $T('Offrir', 'Give'), $gifts],
                    ],
                ]),
                B::team($theme, ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Des mains expertes et attentives', 'Skilled, attentive hands'), 'shape' => 'circle', 'bg' => 'white', 'items' => $teamItems]),
                L::testimonialSlider($theme, $testimonials),
                L::hours($theme, [
                    'photo' => $ph['comptoir'],
                    'eyebrow' => $T('Horaires', 'Opening hours'),
                    'title' => $T('Passez nous voir', 'Come and see us'),
                    'hours' => $hours,
                    'items' => [$address, $phone],
                    'buttons' => [[$T('Réserver', 'Book now'), $book]],
                ]),
            ]];

        $pages[] = ['key' => 'treatments', 'slug' => $u('soins', 'treatments'), 'title' => $T('Soins', 'Treatments'),
            'description' => $T('Carte complète de l’institut : soins du visage, regard, épilation, maquillage, beauté des mains et des pieds, avec durées et tarifs.', 'The institute’s full menu: facials, brows and lashes, waxing, makeup, manicures and pedicures, with times and prices.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('La carte', 'The menu'), 'title' => $T('Soins et tarifs', 'Treatments and prices'), 'intro' => $T('Six familles de soins, des gestes précis et des durées honnêtes. Un doute ? Nous vous conseillons au téléphone.', 'Six treatment families, precise techniques and honest timings. Not sure? We are happy to advise you by phone.')]),
                L::priceMenu($theme, [
                    'groups' => array_values($menu),
                    'note' => $T('Tarifs TTC. Les durées comprennent l’accueil et le conseil. Supplément de 10 € pour les soins après 19 h.', 'Prices include taxes. Times include welcome and consultation. $10 surcharge for treatments after 7 pm.'),
                    'buttons' => [[$T('Réserver un soin', 'Book a treatment'), $book]],
                ]),
                L::tabs($theme, [
                    'eyebrow' => $T('Bien préparer son soin', 'Getting ready'),
                    'title' => $T('Avant, pendant, après', 'Before, during, after'),
                    'photo' => $ph['produits'],
                    'bg' => 'light',
                    'items' => [
                        [$T('Avant', 'Before'), '<p>'.e($T('Venez démaquillée pour un soin du visage si possible, et laissez pousser les poils environ trois semaines avant une épilation.', 'Come without makeup for a facial if you can, and let hair grow for about three weeks before waxing.')).'</p><ul><li>'.e($T('Évitez le gommage la veille d’une épilation', 'Avoid exfoliating the day before waxing')).'</li><li>'.e($T('Signalez allergies, grossesse ou traitements', 'Let us know about allergies, pregnancy or medications')).'</li></ul>'],
                        [$T('Pendant', 'During'), '<p>'.e($T('Chaque soin commence par un court échange. Dites-nous si la pression, la chaleur ou la musique ne vous conviennent pas : le soin s’adapte à vous.', 'Every treatment starts with a short chat. Tell us if the pressure, warmth or music isn’t right: the treatment adapts to you.')).'</p>'],
                        [$T('Après', 'After'), '<p>'.e($T('Nous vous remettons une fiche de conseils. Après une épilation, pas de soleil, de sauna ni de piscine pendant 24 heures.', 'We give you an aftercare card. After waxing, avoid sun, saunas and pools for 24 hours.')).'</p><ul><li>'.e($T('Hydratez votre peau matin et soir', 'Moisturize morning and evening')).'</li><li>'.e($T('Protégez-la du soleil, même l’hiver', 'Protect it from the sun, even in winter')).'</li></ul>'],
                    ],
                ]),
                B::cta($theme, ['title' => $T('Vous hésitez entre deux soins ?', 'Torn between two treatments?'), 'text' => $T('Prenez un diagnostic de peau de quinze minutes, offert : nous vous orientons vers le soin le plus adapté.', 'Book a free fifteen-minute skin analysis: we will point you to the treatment that suits you best.'),
                    'buttons' => [[$T('Réserver mon diagnostic', 'Book my skin analysis'), $book, 'accent'], [$T('Forfaits et cures', 'Packages'), $packages, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'packages', 'slug' => $u('forfaits-et-cures', 'packages'), 'title' => $T('Forfaits et cures', 'Packages'),
            'description' => $T('Forfaits et cures de l’institut : rituels d’une demi-journée, cures visage en plusieurs séances, beauté de la mariée et abonnement épilation.', 'Institute packages: half-day rituals, multi-session facial courses, bridal beauty and a waxing membership.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Forfaits et cures', 'Packages'), 'title' => $T('Prendre soin de soi, dans la durée', 'Self-care that lasts'), 'intro' => $T('Des rituels pour une parenthèse, des cures pour des résultats visibles, des forfaits pour les grands jours.', 'Rituals for a moment out of time, courses for visible results, packages for the big days.')]),
                L::flipCards($theme, ['eyebrow' => $T('Les rituels', 'Rituals'), 'title' => $T('Une parenthèse, quatre façons', 'One break, four ways'), 'cols' => 4, 'items' => [
                    ['sun', $T('Éclat du teint', 'Radiant skin'), $T('90 min · visage, cils et mains', '90 min · face, lashes and hands'), $T('Soin éclat, rehaussement de cils et manucure express. '.$p('129').' au lieu de '.$p('145').'.', 'Glow facial, lash lift and express manicure. '.$p('129').' instead of '.$p('145').'.'), $T('Réserver', 'Book'), $book],
                    ['flower-2', $T('Douceur absolue', 'Pure softness'), $T('2 h · visage et pieds', '2 hrs · face and feet'), $T('Soin hydratation profonde et pédicure complète avec massage. '.$p('115').'.', 'Deep hydration facial and full pedicure with massage. '.$p('115').'.'), $T('Réserver', 'Book'), $book],
                    ['users', $T('Duo complice', 'Side by side'), $T('75 min · à deux', '75 min · for two'), $T('Deux soins éclat côte à côte, suivis d’un thé. '.$p('139').' pour deux.', 'Two glow facials side by side, followed by tea. '.$p('139').' for two.'), $T('Réserver', 'Book'), $book],
                    ['heart', $T('Avant l’événement', 'Before the big night'), $T('2 h · prête à sortir', '2 hrs · ready to go'), $T('Soin éclat, semi-permanent et maquillage soirée. '.$p('125').'.', 'Glow facial, gel polish and evening makeup. '.$p('125').'.'), $T('Réserver', 'Book'), $book],
                ]]),
                B::pricing($theme, ['eyebrow' => $T('Les cures', 'Treatment courses'), 'title' => $T('Des résultats qui se voient', 'Results you can see'), 'url' => $book, 'items' => [
                    [$T('Cure éclat', 'Glow course'), '190', $cur, $T('3 séances', '3 sessions'), $T('Pour retrouver un teint lumineux en un mois.', 'To get a glowing complexion back in a month.'), [$T('3 soins éclat de 45 min', '3 glow facials, 45 min'), $T('Diagnostic de peau', 'Skin analysis'), $T('Routine écrite pour la maison', 'Written home routine'), '-'.$T('Massage liftant', 'Lifting massage')], $T('Réserver', 'Book')],
                    [$T('Cure anti-âge', 'Anti-aging course'), '480', $cur, $T('6 séances', '6 sessions'), $T('Fermeté et rides atténuées sur deux mois.', 'Firmer skin and softened lines over two months.'), [$T('6 soins liftants de 75 min', '6 lifting facials, 75 min'), $T('Diagnostic au début et à la fin', 'Skin analysis at start and finish'), $T('Sérum de soin offert', 'Complimentary serum'), $T('Massage liftant à chaque séance', 'Lifting massage every session')], $T('Commencer la cure', 'Start the course'), true, $T('La plus choisie', 'Most popular')],
                    [$T('Beauté de la mariée', 'Bridal beauty'), '290', $cur, $T('forfait', 'package'), $T('Tout pour être sereine le jour J.', 'Everything for a calm wedding day.'), [$T('Essai maquillage', 'Makeup trial'), $T('Soin éclat la semaine du mariage', 'Glow facial the week of the wedding'), $T('Manucure semi-permanent', 'Gel manicure'), $T('Maquillage le jour J', 'Big-day makeup')], $T('Nous contacter', 'Contact us')],
                ]]),
                M::table($theme, ['eyebrow' => $T('Abonnement épilation', 'Waxing membership'), 'title' => $T('Plus vous venez, moins vous payez', 'The more you come, the less you pay'), 'bg' => 'white', 'rows' => [
                    [$T('Formule', 'Plan'), $T('Zones comprises', 'Areas included'), $T('Par mois', 'Per month')],
                    [$T('Essentielle', 'Essential'), $T('Aisselles et maillot classique', 'Underarms and bikini'), $T('25 €', '$25')],
                    [$T('Confort', 'Comfort'), $T('Demi-jambes, aisselles et maillot', 'Half legs, underarms and bikini'), $T('42 €', '$42')],
                    [$T('Intégrale', 'Complete'), $T('Jambes complètes, aisselles, maillot intégral et visage', 'Full legs, underarms, Brazilian and face'), $T('59 €', '$59')],
                ], 'note' => $T('Une séance toutes les quatre semaines. Sans engagement après trois mois.', 'One session every four weeks. Cancel anytime after three months.')]),
                L::statement($theme, ['eyebrow' => $T('Notre conviction', 'Our belief'), 'before' => $T('Une belle peau se construit', 'Beautiful skin is built'), 'highlight' => $T('séance après séance', 'session by session'), 'after' => $T('et jamais en un jour.', 'and never in a day.'), 'text' => $T('C’est pourquoi chaque cure commence et se termine par un diagnostic : vous voyez le chemin parcouru.', 'That is why every course begins and ends with a skin analysis: you see how far you have come.'), 'buttons' => [[$T('Réserver un diagnostic', 'Book a skin analysis'), $book]]]),
            ]];

        $pages[] = ['key' => 'institute', 'slug' => $u('institut', 'about'), 'title' => $T('L’institut', 'About us'),
            'description' => $T('L’institut de beauté : notre histoire, nos engagements d’hygiène et de conseil, nos produits et nos cabines en images.', 'The beauty institute: our story, our hygiene and advice commitments, our products and treatment rooms in pictures.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('L’institut', 'About us'), 'title' => $T('Une maison de beauté à taille humaine', 'A beauty house on a human scale'), 'intro' => $T('Depuis notre ouverture, une même idée : des soins sérieux, dans un lieu où l’on se sent bien.', 'Since we opened, one idea: serious skincare, in a place where you feel at ease.')]),
                L::overlap($theme, [
                    'photo' => $ph['histoire'],
                    'reverse' => true,
                    'bg' => 'white',
                    'eyebrow' => $T('Notre histoire', 'Our story'),
                    'title' => $T('D’une cabine à une équipe de six', 'From one room to a team of six'),
                    'html' => '<p>'.e($T('L’institut est né d’une cabine unique et d’un carnet de rendez-vous rempli par le bouche-à-oreille. Aujourd’hui, six professionnelles partagent la même exigence : comprendre chaque peau avant de la toucher.', 'The institute started with a single treatment room and an appointment book filled by word of mouth. Today, six professionals share the same standard: understand every skin before touching it.')).'</p>',
                    'buttons' => [[$T('Rencontrer l’équipe', 'Meet the team'), $team]],
                ]),
                B::pillars($theme, ['eyebrow' => $T('Nos engagements', 'Our commitments'), 'title' => $T('Ce qui ne change jamais', 'What never changes'), 'bg' => 'light', 'items' => [
                    ['shield-check', $T('Hygiène irréprochable', 'Impeccable hygiene'), $T('Matériel stérilisé, cire à usage unique et linge changé à chaque client.', 'Sterilized tools, single-use wax and fresh linens for every client.')],
                    ['leaf', $T('Produits choisis', 'Carefully chosen products'), $T('Des marques aux formules courtes, testées sous contrôle dermatologique.', 'Brands with short ingredient lists, dermatologically tested.')],
                    ['smile', $T('Écoute et conseil', 'Listening and advice'), $T('Un échange avant chaque soin, et une routine adaptée pour la maison.', 'A chat before every treatment, and a routine tailored for home.')],
                    ['heart-handshake', $T('Sans pression', 'No pressure'), $T('Aucune vente forcée : vous repartez avec des conseils, pas un sac de produits.', 'No hard selling: you leave with advice, not a bag of products.')],
                ]]),
                L::masonry($theme, ['eyebrow' => $T('En images', 'In pictures'), 'title' => $T('Bienvenue chez nous', 'Welcome to our place'), 'cols' => 3, 'mobile' => 2, 'photos' => [
                    [...$ph['cabine'], null],
                    [...$ph['comptoir'], null],
                    ['beaute-institut-salon-the', 'coffee', $T('Coin salon avec fauteuils en velours, théière et magazines près d’une fenêtre', 'Lounge corner with velvet armchairs, a teapot and magazines by a window'), null],
                    [...$ph['produits'], null],
                    ['beaute-institut-manucure-salle', 'hand-heart', $T('Espace manucure lumineux avec deux tables, lampes et présentoir de vernis colorés', 'Bright manicure area with two tables, lamps and a display of colorful polishes'), null],
                    ['beaute-institut-diagnostic', 'search', $T('Esthéticienne examinant la peau d’une cliente à la loupe lumineuse', 'Esthetician examining a client’s skin with a magnifying lamp'), null],
                ]]),
                L::statsLine($theme, ['items' => [
                    [12, $T(' ans', ' years'), $T('d’expérience', 'of experience')],
                    [6, '', $T('professionnelles diplômées', 'licensed professionals')],
                    [4, '', $T('cabines de soins', 'treatment rooms')],
                    [97, ' %', $T('de clientes satisfaites', 'satisfied clients')],
                ]]),
            ]];

        $pages[] = ['key' => 'team', 'slug' => $u('equipe', 'team'), 'title' => $T('L’équipe', 'Team'),
            'description' => $T('L’équipe de l’institut : esthéticiennes diplômées, experte du visage, maquilleuse et prothésiste ongulaire, formées chaque année.', 'The institute’s team: licensed estheticians, a facial specialist, a makeup artist and a nail technician, trained every year.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Six talents, une même exigence', 'Six talents, one standard'), 'intro' => $T('Chacune a sa spécialité ; toutes partagent le goût du travail bien fait.', 'Each has her specialty; all share a love of work done well.')]),
                B::team($theme, ['shape' => 'circle', 'bg' => 'white', 'items' => array_merge($teamItems, [
                    ['[Prénom Nom]', $T('Esthéticienne, spécialiste épilation', 'Esthetician, waxing specialist'), 'beaute-institut-equipe-5'],
                    ['[Prénom Nom]', $T('Responsable de l’accueil et des rendez-vous', 'Front desk and bookings manager'), 'beaute-institut-equipe-6'],
                ])]),
                L::numbered($theme, ['eyebrow' => $T('Notre façon de travailler', 'How we work'), 'title' => $T('Le savoir-faire ne s’improvise pas', 'Expertise is never improvised'), 'bg' => 'light', 'items' => [
                    [$T('Des diplômes reconnus', 'Recognized qualifications'), $T('Toute l’équipe est diplômée en esthétique, cosmétique ou maquillage professionnel.', 'The whole team holds qualifications in esthetics, cosmetics or professional makeup.')],
                    [$T('Une formation chaque année', 'Training every year'), $T('Nouvelles techniques de soin, de cire ou de rehaussement : nous nous formons au moins deux jours par an.', 'New facial, waxing or lash-lift techniques: we train at least two days a year.')],
                    [$T('Une fiche par cliente', 'A record for every client'), $T('Vos préférences, allergies et soins passés sont notés, avec votre accord, pour un suivi cohérent.', 'Your preferences, allergies and past treatments are recorded, with your consent, for consistent care.')],
                    [$T('La même praticienne si vous le souhaitez', 'The same practitioner if you wish'), $T('Pour une cure, vous gardez la même interlocutrice du début à la fin.', 'For a treatment course, you keep the same practitioner from start to finish.')],
                ]]),
                L::photoBand($theme, [
                    'photo' => ['beaute-institut-formation', 'graduation-cap', $T('Formatrice montrant un geste de massage du visage à une jeune esthéticienne', 'Trainer demonstrating a facial massage technique to a young esthetician')],
                    'eyebrow' => $T('Recrutement', 'Careers'),
                    'title' => $T('Vous aimez ce métier autant que nous ?', 'Love this job as much as we do?'),
                    'text' => $T('Nous accueillons régulièrement des apprenties et des esthéticiennes confirmées. Candidature spontanée bienvenue.', 'We regularly welcome apprentices and experienced estheticians. Open applications welcome.'),
                    'buttons' => [[$T('Envoyer ma candidature', 'Send my application'), $contact]],
                ]),
            ]];

        $pages[] = ['key' => 'gifts', 'slug' => $u('cartes-cadeaux', 'gift-cards'), 'title' => $T('Cartes cadeaux', 'Gift cards'),
            'description' => $T('Offrez un soin, un rituel ou un montant libre : cartes cadeaux de l’institut, valables un an, envoyées par e-mail ou à retirer.', 'Give a treatment, a ritual or any amount: institute gift cards, valid for one year, sent by email or picked up in store.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Cartes cadeaux', 'Gift cards'), 'title' => $T('Offrir un moment pour soi', 'Give the gift of time')]),
                B::split($theme, [
                    'eyebrow' => $T('Le cadeau qui fait toujours plaisir', 'The gift that always pleases'),
                    'title' => $T('Un soin ou un montant, au choix', 'A treatment or an amount, your choice'),
                    'html' => '<p>'.e($T('Choisissez un soin précis, un rituel ou laissez libre choix avec un montant. La carte est valable un an sur toute la carte de l’institut.', 'Choose a specific treatment, a ritual or leave the choice open with an amount. The card is valid for one year on the whole menu.')).'</p>',
                    'bullets' => [$T('Envoi par e-mail en quelques minutes', 'Emailed within minutes'), $T('Version imprimée dans un coffret, à retirer', 'Printed version in a gift box, to pick up'), $T('Message personnalisé', 'Personal message')],
                    'photo' => ['beaute-institut-carte-cadeau', 'gift', $T('Carte cadeau élégante glissée dans une enveloppe avec ruban de satin et branche d’eucalyptus', 'Elegant gift card in an envelope with a satin ribbon and a sprig of eucalyptus')],
                    'buttons' => [[$T('Commander une carte', 'Order a card'), $contact]],
                ]),
                B::steps($theme, ['eyebrow' => $T('Comment ça marche', 'How it works'), 'title' => $T('Offrir en quatre étapes', 'Give in four steps'), 'bg' => 'light', 'items' => [
                    [$T('Choisir', 'Choose'), $T('Un soin, un rituel ou un montant à partir de '.$p('30').'.', 'A treatment, a ritual or an amount from '.$p('30').'.')],
                    [$T('Personnaliser', 'Personalize'), $T('Le nom de la personne et votre message.', 'The recipient’s name and your message.')],
                    [$T('Recevoir', 'Receive'), $T('Par e-mail, ou en coffret à l’accueil.', 'By email, or in a gift box at the front desk.')],
                    [$T('Profiter', 'Enjoy'), $T('Réservation avec le numéro de la carte.', 'Booking with the card number.')],
                ]]),
                L::priceMenu($theme, ['eyebrow' => $T('Idées cadeaux', 'Gift ideas'), 'title' => $T('Nos cartes les plus offertes', 'Our most popular gift cards'), 'groups' => [
                    [$T('Montants libres', 'Open amounts'), [
                        [$T('Carte découverte', 'Discovery card'), $p('30'), $T('Une manucure ou une épilation', 'A manicure or a waxing')],
                        [$T('Carte plaisir', 'Treat card'), $p('60'), $T('Un soin du visage d’une heure', 'A one-hour facial')],
                        [$T('Carte prestige', 'Prestige card'), $p('120'), $T('Un rituel ou plusieurs soins', 'A ritual or several treatments')],
                    ]],
                    [$T('Coffrets', 'Gift boxes'), [
                        [$T('Coffret mains et pieds', 'Hands and feet box'), $p('85'), $T('Manucure soin et pédicure complète', 'Spa manicure and full pedicure')],
                        [$T('Coffret éclat', 'Glow box'), $p('129'), $T('Le rituel Éclat du teint', 'The Radiant skin ritual'), $T('Best-seller', 'Best seller')],
                        [$T('Coffret future maman', 'Mom-to-be box'), $p('99'), $T('Soin du visage adapté et beauté des pieds', 'Pregnancy-safe facial and pedicure')],
                    ]],
                ], 'buttons' => [[$T('Commander', 'Order'), $contact]]]),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur les cartes cadeaux', 'Gift card questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'bg' => 'light', 'items' => [
                    [$T('Combien de temps la carte est-elle valable ?', 'How long is the card valid?'), $T('Un an à partir de la date d’achat. Une prolongation de trois mois est possible sur demande, une fois.', 'One year from the date of purchase. A one-time three-month extension is available on request.')],
                    [$T('Peut-on changer de soin ?', 'Can the treatment be changed?'), $T('Oui, la valeur de la carte peut être utilisée sur un autre soin ; la différence éventuelle se règle sur place.', 'Yes, the card’s value can be used for another treatment; any difference is paid on site.')],
                    [$T('Comment la personne réserve-t-elle ?', 'How does the recipient book?'), $T('En ligne, par téléphone ou à l’accueil, en indiquant le numéro de la carte.', 'Online, by phone or at the front desk, quoting the card number.')],
                    [$T('Quels moyens de paiement acceptez-vous ?', 'Which payment methods do you accept?'), $T('Carte bancaire, virement ou paiement mobile.', 'Card, bank transfer or mobile payment.')],
                ]]),
            ]];

        $pages[] = ['key' => 'notes', 'slug' => $u('conseils-beaute', 'beauty-notes'), 'title' => $T('Conseils beauté', 'Beauty notes'),
            'description' => $T('Conseils beauté de nos esthéticiennes : routine de soin du visage, épilation sans irritation, mains et ongles en bonne santé toute l’année.', 'Beauty notes from our estheticians: facial routines, irritation-free waxing, and healthy hands and nails all year round.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Le carnet', 'The notebook'), 'title' => $T('Conseils beauté', 'Beauty notes'), 'intro' => $T('Les gestes que nous partageons en cabine, à refaire chez vous.', 'The tips we share in the treatment room, to repeat at home.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire le conseil', 'Read the tip')]),
                B::quote($theme, ['text' => $T('« La meilleure crème est celle que l’on applique tous les jours, avec douceur. »', '“The best cream is the one you apply every day, gently.”'), 'source' => $T('[Prénom Nom], fondatrice de l’institut', '[Prénom Nom], founder of the institute'), 'bg' => 'light']),
                B::cta($theme, ['title' => $T('Un conseil personnalisé ?', 'Want personal advice?'), 'text' => $T('Rien ne remplace un diagnostic de peau : quinze minutes offertes pour faire le point sur votre routine.', 'Nothing beats a skin analysis: fifteen free minutes to review your routine.'),
                    'buttons' => [[$T('Réserver mon diagnostic', 'Book my skin analysis'), $book, 'accent']]]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => $T('Contact et réservation', 'Contact and booking'),
            'description' => $T('Réservez votre soin à l’institut : choisissez le soin, la date et le créneau. Horaires, adresse, accès et conditions d’annulation.', 'Book your treatment at the institute: choose the treatment, date and time slot. Opening hours, address, access and cancellation policy.'),
            'sections' => [
                L::pageTitle($theme, 'serif', ['eyebrow' => $T('Réservation', 'Booking'), 'title' => $T('Réservez votre moment', 'Book your moment'), 'intro' => $T('Envoyez votre demande : nous confirmons votre rendez-vous par e-mail ou SMS dans la journée.', 'Send your request: we confirm your appointment by email or text the same day.')]),
                L::formSection($theme, [
                    'anchor' => 'reservation',
                    'eyebrow' => $T('Nous trouver', 'Find us'),
                    'title' => $T('L’institut', 'The institute'),
                    'intro' => $T('Pour une demande urgente ou un soin le jour même, appelez-nous.', 'For urgent requests or same-day treatments, please call us.'),
                    'items' => [$address, $phone, $mail],
                    'hours' => array_map(fn ($h) => [$h[0], $h[1]], $hours),
                    'form_title' => $T('Demande de rendez-vous', 'Appointment request'),
                    'form_name' => $T('Réservation', 'Booking'),
                    'fields' => [
                        ['select', $T('Soin souhaité', 'Treatment'), 'soin', true, '100', [$T('Soin du visage', 'Facial'), $T('Regard (cils, sourcils)', 'Brows and lashes'), $T('Épilation', 'Waxing'), $T('Maquillage', 'Makeup'), $T('Beauté des mains', 'Manicure'), $T('Beauté des pieds', 'Pedicure'), $T('Rituel ou cure', 'Ritual or course'), $T('Je ne sais pas encore', 'Not sure yet')]],
                        ['date', $T('Date souhaitée', 'Preferred date'), 'date', true, '50'],
                        ['select', $T('Créneau', 'Time slot'), 'creneau', true, '50', [$T('Matin (9 h – 12 h)', 'Morning (9 am – 12 pm)'), $T('Midi (12 h – 14 h)', 'Lunchtime (12 – 2 pm)'), $T('Après-midi (14 h – 18 h)', 'Afternoon (2 – 6 pm)'), $T('Soirée (après 18 h)', 'Evening (after 6 pm)')]],
                        ['text', $T('Nom et prénom', 'Full name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true, '100'],
                        ['textarea', $T('Précisions (allergies, première visite…)', 'Details (allergies, first visit…)'), 'message', false, '100'],
                    ],
                    'button' => $T('Envoyer ma demande', 'Send my request'),
                    'success' => $T('Merci ! Nous vous confirmons le rendez-vous dans la journée.', 'Thank you! We will confirm your appointment today.'),
                ]),
                B::schedule($theme, ['eyebrow' => $T('Bon à savoir', 'Good to know'), 'title' => $T('Infos pratiques', 'Practical information'), 'bg' => 'white', 'groups' => [
                    [$T('Venir à l’institut', 'Getting here'), [
                        ['bus', $T('Arrêt de transport en commun à 3 minutes à pied', 'Public transport stop 3 minutes’ walk away')],
                        ['car', $T('Parking public à 100 mètres', 'Public parking 100 meters away')],
                        ['accessibility', $T('Accès de plain-pied, une cabine adaptée', 'Step-free access, one accessible room')],
                    ]],
                    [$T('Votre rendez-vous', 'Your appointment'), [
                        ['clock', $T('Arrivez cinq minutes en avance', 'Arrive five minutes early')],
                        ['calendar', $T('Annulation gratuite jusqu’à 24 h avant', 'Free cancellation up to 24 hours before')],
                        ['credit-card', $T('Carte bancaire, virement ou paiement mobile', 'Card, bank transfer or mobile payment')],
                    ]],
                ]]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Avant de réserver', 'Before you book'), 'bg' => 'light', 'items' => [
                    [$T('Que se passe-t-il si je suis en retard ?', 'What if I am running late?'), $T('Prévenez-nous : nous ferons le maximum, mais le soin pourra être écourté pour ne pas retarder la cliente suivante.', 'Let us know: we will do our best, but the treatment may be shortened so the next client isn’t delayed.')],
                    [$T('Recevez-vous les hommes ?', 'Do you welcome men?'), $T('Bien sûr : soin du visage homme, épilation du dos ou du torse, beauté des mains et des pieds.', 'Of course: men’s facials, back or chest waxing, manicures and pedicures.')],
                    [$T('Puis-je venir enceinte ?', 'Can I come while pregnant?'), $T('Oui, plusieurs soins sont adaptés. Signalez-le à la réservation pour que nous choisissions les bons produits.', 'Yes, several treatments are suitable. Mention it when booking so we choose the right products.')],
                ]]),
            ]];

        $blogData = [
            'base' => $u('conseils-beaute', 'beauty-notes'),
            'title' => $T('Conseils beauté', 'Beauty notes'),
            'categories' => ['visage' => $T('Visage', 'Skincare'), 'epilation' => $T('Épilation', 'Waxing'), 'mains-pieds' => $T('Mains et pieds', 'Hands and feet')],
            'posts' => [
                ['key' => 'routine', 'slug' => $u('routine-visage-simple', 'simple-skincare-routine'), 'category' => 'visage', 'tags' => [$T('Routine', 'Routine')],
                    'title' => $T('Une routine visage simple, en trois gestes', 'A simple skincare routine in three steps'),
                    'excerpt' => $T('Nettoyer, hydrater, protéger : l’essentiel pour une peau en forme, sans dix produits sur l’étagère.', 'Cleanse, moisturize, protect: the essentials for healthy skin, without ten products on the shelf.'),
                    'photo' => ['beaute-institut-article-routine', 'droplet', $T('Femme appliquant une crème hydratante sur sa joue devant le miroir d’une salle de bain claire', 'Woman applying moisturizer to her cheek in front of a bright bathroom mirror')],
                    'heading' => $T('Moins, mais mieux', 'Less, but better'),
                    'body' => [
                        $T('Le matin, un nettoyant doux, une crème adaptée à votre type de peau et une protection solaire suffisent dans la plupart des cas.', 'In the morning, a gentle cleanser, a moisturizer suited to your skin type and sunscreen are enough in most cases.'),
                        $T('Le soir, démaquillez-vous toujours, même sans maquillage : la pollution et le sébum s’accumulent pendant la journée.', 'In the evening, always cleanse, even without makeup: pollution and oil build up during the day.'),
                        $T('Un gommage doux une fois par semaine et un masque adapté complètent la routine. Le reste, c’est la régularité.', 'A gentle exfoliation once a week and a suitable mask complete the routine. The rest is consistency.'),
                    ]],
                ['key' => 'epilation', 'slug' => $u('epilation-sans-irritation', 'waxing-without-irritation'), 'category' => 'epilation', 'tags' => [$T('Cire', 'Wax')],
                    'title' => $T('Épilation : éviter rougeurs et poils incarnés', 'Waxing: avoiding redness and ingrown hairs'),
                    'excerpt' => $T('Longueur idéale, gommage, hydratation : nos conseils avant et après la cire.', 'Ideal length, exfoliation, moisturizing: our tips before and after waxing.'),
                    'photo' => ['beaute-institut-article-epilation', 'leaf', $T('Jambes lisses étendues sur une serviette blanche, flacon d’huile apaisante à côté', 'Smooth legs stretched out on a white towel, a bottle of soothing oil beside them')],
                    'quote' => $T('« Le gommage, c’est deux jours après la cire, jamais la veille. »', '“Exfoliate two days after waxing, never the day before.”'),
                    'body' => [
                        $T('Pour une épilation efficace, les poils doivent mesurer environ cinq millimètres, soit trois semaines de repousse après un rasage.', 'For effective waxing, hair should be about five millimeters long, or three weeks of growth after shaving.'),
                        $T('Évitez soleil, sport intense et sauna pendant 24 heures : la peau est plus sensible juste après le soin.', 'Avoid sun, intense exercise and saunas for 24 hours: skin is more sensitive right after waxing.'),
                        $T('Un gommage doux deux fois par semaine, à partir du deuxième jour, limite nettement les poils incarnés.', 'A gentle scrub twice a week, starting on day two, greatly reduces ingrown hairs.'),
                    ]],
                ['key' => 'ongles', 'slug' => $u('ongles-en-bonne-sante', 'healthy-nails'), 'category' => 'mains-pieds', 'tags' => [$T('Ongles', 'Nails')],
                    'title' => $T('Des ongles en bonne santé entre deux poses', 'Healthy nails between appointments'),
                    'excerpt' => $T('Huile pour cuticules, pause entre deux semi-permanents, bonne dépose : l’ongle naturel vous remerciera.', 'Cuticle oil, breaks between gel manicures, proper removal: your natural nails will thank you.'),
                    'photo' => ['beaute-institut-article-ongles', 'hand-heart', $T('Mains appliquant une huile pour cuticules au compte-gouttes sur des ongles naturels courts', 'Hands applying cuticle oil with a dropper to short natural nails')],
                    'heading' => $T('La dépose, étape clé', 'Removal is key'),
                    'body' => [
                        $T('Ne retirez jamais un vernis semi-permanent en le décollant : vous arrachez les couches supérieures de l’ongle.', 'Never peel off gel polish: you strip away the top layers of the nail.'),
                        $T('Une goutte d’huile sur les cuticules chaque soir garde l’ongle souple et limite les cassures.', 'A drop of oil on the cuticles every evening keeps nails flexible and prevents breakage.'),
                        $T('Après plusieurs poses, une ou deux semaines de vernis classique permettent à l’ongle de respirer.', 'After several gel sets, one or two weeks of regular polish lets the nail recover.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Soins', 'Treatments'), 'url' => $treatments],
                    ['label' => $T('Forfaits et cures', 'Packages'), 'url' => $packages],
                    ['label' => $T('L’institut', 'About'), 'url' => $institute],
                    ['label' => $T('Équipe', 'Team'), 'url' => $team],
                    ['label' => $T('Cartes cadeaux', 'Gift cards'), 'url' => $gifts],
                    ['label' => $T('Conseils', 'Notes'), 'url' => $notes],
                ],
                'cta_label' => $T('Réserver', 'Book now'),
                'cta_url' => $book,
                'footer_text' => $T('Institut de beauté : soins du visage, regard, épilation, maquillage, beauté des mains et des pieds, dans un lieu calme et soigné.', 'Beauty institute: facials, brows and lashes, waxing, makeup, manicures and pedicures, in a calm and carefully kept space.'),
                'footer_links' => [
                    ['label' => $T('Carte des soins', 'Treatment menu'), 'url' => $treatments],
                    ['label' => $T('Cartes cadeaux', 'Gift cards'), 'url' => $gifts],
                    ['label' => $T('L’équipe', 'Team'), 'url' => $team],
                    ['label' => $T('Contact et réservation', 'Contact and booking'), 'url' => $contact],
                ],
            ],
        ];
    },
];
