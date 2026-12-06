<?php

/*
 * Pack « Tech et agences numériques » — startup d'application mobile : 8 pages, en français et
 * en anglais. Héros à particules, animations Lottie, texte défilant, formulaire avancé d'accès
 * anticipé (bêta). Les textes décrivent une application d'organisation de sorties et de dépenses
 * en groupe, à remplacer par votre produit.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\Kit as K;
use App\Templates\LayoutBlocks as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Tech et agences numériques', 'en' => 'Tech and digital agencies'],
        'icon' => 'rocket',
        'keywords' => ['startup', 'application', 'appli', 'mobile', 'android', 'ios', 'bêta', 'lancement', 'produit', 'startup', 'app', 'mobile app', 'beta', 'launch', 'product'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $features = $u('/fonctionnalites', '/features');
        $pricing = $u('/tarifs', '/pricing');
        $business = $u('/entreprises', '/business');
        $about = $u('/a-propos', '/about');
        $blog = '/blog';
        $beta = $u('/acces-anticipe', '/early-access');
        $contact = '/contact';
        $dark = $theme->hero !== 'split';

        $featureItems = [
            ['calendar-days', $T('Un sondage pour la date', 'A poll for the date'), $T('Proposez plusieurs dates, chacun vote, l’appli retient la meilleure.', 'Suggest a few dates, everyone votes, the app picks the best one.')],
            ['wallet', $T('Les comptes faits', 'Expenses sorted'), $T('Chacun note ce qu’il a payé : l’appli calcule qui doit combien à qui.', 'Everyone logs what they paid: the app works out who owes whom.')],
            ['message-circle', $T('Une discussion par sortie', 'One chat per outing'), $T('Fini les fils de messages interminables : tout est rangé au même endroit.', 'No more endless threads: everything lives in one place.')],
            ['map-pin', $T('Le lieu et l’itinéraire', 'Place and directions'), $T('Adresse, plan et heure de départ partagés avec tout le groupe.', 'Address, map and departure time shared with the whole group.')],
            ['bell', $T('Des rappels utiles', 'Helpful reminders'), $T('Une notification la veille, et une autre si quelqu’un n’a pas encore répondu.', 'A notification the day before, and another if someone hasn’t replied.')],
            ['refresh-cw', $T('Hors ligne d’abord', 'Offline first'), $T('L’appli fonctionne sans réseau et se synchronise dès que la connexion revient.', 'The app works without signal and syncs as soon as you’re back online.')],
        ];
        $testimonials = ['eyebrow' => $T('Ils l’utilisent', 'What users say'), 'title' => $T('Des sorties enfin simples', 'Outings made simple, at last'), 'rating' => 5, 'items' => [
            [$T('Notre week-end à douze s’est organisé en deux jours, sans un seul message perdu.', 'Our weekend for twelve came together in two days, without a single lost message.'), '[Prénom Nom]', $T('Utilisatrice depuis la bêta', 'User since the beta')],
            [$T('Plus besoin de tableur pour les comptes : tout le monde sait ce qu’il doit.', 'No more spreadsheets for expenses: everyone knows what they owe.'), '[Prénom Nom]', $T('Organisateur d’un club de randonnée', 'Hiking club organizer')],
            [$T('Le mode hors ligne a sauvé notre voyage en montagne.', 'Offline mode saved our mountain trip.'), '[Prénom Nom]', $T('Utilisateur', 'User')],
        ]];
        $cta = ['title' => $T('Votre prochaine sortie commence ici', 'Your next outing starts here'), 'text' => $T('Gratuit pour commencer, sur Android et iOS. Rejoignez l’accès anticipé pour tester les nouveautés en premier.', 'Free to start, on Android and iOS. Join early access to try new features first.'),
            'buttons' => [[$T('Rejoindre la bêta', 'Join the beta'), $beta, 'accent'], [$T('Voir les fonctionnalités', 'See features'), $features, 'outline-light']]];

        // Variante d'accueil : lancement (bandeau en dégradé, capture qui chevauche, bento) ou appli
        // (accueil scindé clair, fonctionnalités en zigzag). En-têtes des pages intérieures assortis.
        $layout = $o['layout'] ?? 'lancement';
        $ph = fn (array $d) => $layout === 'appli' ? L::pageTitle($theme, $d, 'rule') : B::pageHeader($theme, $d);
        $shot = ['startup-accueil', 'smartphone', $T('Amis qui consultent la même application sur leurs téléphones', 'Friends looking at the same app on their phones')];
        $marquee = C::marquee($theme, ['items' => [$T('Android et iOS', 'Android and iOS'), $T('Fonctionne hors ligne', 'Works offline'), $T('Gratuit pour commencer', 'Free to start'), $T('100 000 téléchargements', '100,000 downloads'), $T('Disponible en 12 langues', 'Available in 12 languages')], 'tone' => 'dark', 'separator' => 'dot']);
        $lottie = C::lottie($theme, [
                    'animation' => ['startup-synchro', 'orbit', $T('Animation : des points tournent autour d’un téléphone, symbole de synchronisation', 'Animation: dots orbiting a phone, a symbol of syncing')],
                    'eyebrow' => $T('Synchronisation', 'Sync'),
                    'title' => $T('Pensée pour les réseaux qui coupent', 'Built for patchy networks'),
                    'html' => '<p>'.e($T('Ajoutez une dépense dans le métro ou au fond de la vallée : l’appli enregistre tout sur votre téléphone et synchronise le groupe dès que le réseau revient.', 'Add an expense on the subway or deep in the valley: the app saves everything on your phone and syncs the group as soon as you’re back online.')).'</p>',
                    'bullets' => [$T('Moins de 15 Mo à télécharger', 'Under 15 MB to download'), $T('Économe en données mobiles', 'Light on mobile data'), $T('Fonctionne sur les téléphones d’entrée de gamme', 'Runs on entry-level phones')],
                    'bg' => 'light',
                ]);
        $steps = B::steps($theme, ['eyebrow' => $T('Comment ça marche', 'How it works'), 'title' => $T('Trois minutes, trois étapes', 'Three minutes, three steps'), 'items' => [
                    [$T('Créez la sortie', 'Create the outing'), $T('Un titre, quelques dates possibles, et c’est parti.', 'A title, a few possible dates, and you’re off.')],
                    [$T('Invitez le groupe', 'Invite the group'), $T('Un lien suffit : vos amis répondent même sans installer l’appli.', 'One link is enough: friends can reply without installing the app.')],
                    [$T('Profitez', 'Enjoy'), $T('L’appli s’occupe des rappels et des comptes, vous de la sortie.', 'The app handles reminders and expenses, you handle the fun.')],
                ]]);
        $stats = B::stats($theme, ['bg' => 'primary', 'items' => [
                    [100, ' k', $T('téléchargements', 'downloads')],
                    [96, $T(' %', '%'), $T('d’avis positifs', 'positive reviews')],
                    [12, '', $T('langues', 'languages')],
                    [35, '', $T('pays', 'countries')],
                ]]);
        $home = match ($layout) {
            'appli' => [
                L::splitTall($theme, [
                    'eyebrow' => $T('Nouvelle version disponible', 'New version available'),
                    'title' => $T('Organisez vos sorties entre amis en trois minutes', 'Plan outings with friends in three minutes'),
                    'text' => $T('Date, lieu, discussion et partage des dépenses : une seule appli pour tout le groupe, même sans réseau.', 'Date, place, chat and shared expenses: one app for the whole group, even offline.'),
                    'buttons' => [[$T('Télécharger', 'Download'), $beta], [$T('Voir les fonctionnalités', 'See features'), $features]],
                    'photo' => $shot, 'tone' => 'white', 'size' => 60, 'weight' => '800',
                    'extra' => [K::w('star-rating', ['rating' => 10, 'size' => 18, 'color' => 'global:accent', 'text' => $T('Noté 4,8/5 par plus de 9 000 utilisateurs', 'Rated 4.8/5 by over 9,000 users'), 'text_color' => 'global:doux'])],
                ]),
                L::zigzag($theme, ['eyebrow' => $T('Fonctionnalités', 'Features'), 'title' => $T('Tout le groupe, au même endroit', 'The whole group, in one place'), 'items' => [
                    ['startup-sondage', 'calendar-days', $T('Écran d’un sondage de dates sur un téléphone', 'A date poll on a phone screen'), $T('Sondage', 'Polls'), $T('La bonne date en un vote', 'The right date in one vote'), $T('Proposez plusieurs dates, chacun vote, l’appli retient celle qui convient au plus grand nombre.', 'Suggest a few dates, everyone votes, the app picks the one that suits the most people.'), [$T('Rappel automatique aux retardataires', 'Automatic reminder to latecomers')]],
                    ['startup-depenses', 'wallet', $T('Écran de téléphone affichant un partage de dépenses', 'Phone screen showing a shared expense list'), $T('Dépenses', 'Expenses'), $T('Les bons comptes font les bons amis', 'Clear accounts keep friendships'), $T('Chacun note ce qu’il a payé : l’appli calcule le minimum de remboursements.', 'Everyone logs what they paid: the app works out the fewest repayments.'), [$T('Plusieurs devises', 'Multiple currencies'), $T('Photo du ticket', 'Receipt photo')]],
                    ['startup-hors-ligne', 'refresh-cw', $T('Randonneurs qui consultent un téléphone en montagne', 'Hikers checking a phone in the mountains'), $T('Hors ligne', 'Offline'), $T('Même sans réseau', 'Even with no signal'), $T('Tout est enregistré sur le téléphone et se synchronise dès que la connexion revient.', 'Everything is saved on the phone and syncs as soon as you’re back online.')],
                ]]),
                $stats,
                B::testimonials($theme, $testimonials),
                B::faq($theme, ['eyebrow' => $T('Questions', 'Questions'), 'title' => $T('Avant de télécharger', 'Before you download'), 'items' => [
                    [$T('L’appli est-elle gratuite ?', 'Is the app free?'), $T('Oui, pour les groupes jusqu’à 10 personnes. L’offre Plus débloque les grands groupes.', 'Yes, for groups of up to 10 people. Plus unlocks larger groups.')],
                    [$T('Mes amis doivent-ils l’installer ?', 'Do my friends need to install it?'), $T('Non : un lien suffit pour voter et répondre depuis le navigateur.', 'No: a link is enough to vote and reply from the browser.')],
                    [$T('Mes données sont-elles revendues ?', 'Is my data sold?'), $T('Jamais. Pas de publicité, et vous pouvez tout supprimer en un geste.', 'Never. No ads, and you can delete everything in one tap.')],
                ]]),
                B::cta($theme, $cta),
            ],
            default => [
                L::appHero($theme, [
                    'eyebrow' => $T('Nouveau : le mode hors ligne', 'New: offline mode'),
                    'title' => $T('Organisez vos sorties entre amis en trois minutes', 'Plan outings with friends in three minutes'),
                    'text' => $T('Date, lieu, discussion et partage des dépenses : une seule appli pour tout le groupe, même sans réseau.', 'Date, place, chat and shared expenses: one app for the whole group, even offline.'),
                    'buttons' => [[$T('Rejoindre la bêta', 'Join the beta'), $beta], [$T('Découvrir', 'Discover'), $features]],
                    'badges' => [['smartphone', 'Android'], ['smartphone', 'iOS'], ['star', $T('4,8/5 sur 9 000 avis', '4.8/5 from 9,000 reviews')]],
                    'photo' => $shot, 'particles' => 'links',
                ]),
                $marquee,
                L::bento($theme, ['eyebrow' => $T('Fonctionnalités', 'Features'), 'title' => $T('Tout le groupe, au même endroit', 'The whole group, in one place'), 'feature' => ['startup-depenses', 'wallet', $T('Écran de téléphone affichant un partage de dépenses', 'Phone screen showing a shared expense list')], 'items' => [
                    $featureItems[1], $featureItems[0], $featureItems[2], $featureItems[4], $featureItems[5],
                ]]),
                $lottie,
                $steps,
                B::testimonials($theme, $testimonials),
                B::cta($theme, $cta),
            ],
        };

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('L’application mobile pour organiser vos sorties en groupe : sondage de date, discussion, partage des dépenses, mode hors ligne.', 'The mobile app to plan group outings: date polls, chat, shared expenses, offline mode.'),
            'sections' => $home];

        $pages[] = ['key' => 'features', 'slug' => $u('fonctionnalites', 'features'), 'title' => $T('Fonctionnalités', 'Features'),
            'description' => $T('Toutes les fonctionnalités de l’appli : sondage de date, partage des dépenses, discussion, rappels, mode hors ligne.', 'Every feature of the app: date polls, shared expenses, chat, reminders, offline mode.'),
            'sections' => [
                $ph(['eyebrow' => $T('Fonctionnalités', 'Features'), 'title' => $T('Moins de messages, plus de sorties', 'Fewer messages, more outings'), 'intro' => $T('Chaque fonctionnalité règle un vrai casse-tête d’organisation.', 'Each feature solves a real planning headache.')]),
                B::features($theme, ['items' => $featureItems]),
                B::split($theme, [
                    'eyebrow' => $T('Partage des dépenses', 'Shared expenses'),
                    'title' => $T('Les bons comptes font les bons amis', 'Clear accounts keep friendships'),
                    'html' => '<p>'.e($T('Chacun ajoute ses achats, en plusieurs devises si besoin. À la fin, l’appli propose le minimum de remboursements pour équilibrer les comptes.', 'Everyone adds what they bought, in several currencies if needed. At the end, the app suggests the fewest repayments to settle up.')).'</p>',
                    'bullets' => [$T('Partage égal ou à la part', 'Equal or custom split'), $T('Photo du ticket en pièce jointe', 'Receipt photo attached'), $T('Export en tableur', 'Spreadsheet export')],
                    'photo' => ['startup-depenses', 'wallet', $T('Écran de téléphone affichant un partage de dépenses', 'Phone screen showing a shared expense list')],
                ]),
                C::marquee($theme, ['items' => [$T('Sondages', 'Polls'), $T('Dépenses', 'Expenses'), $T('Discussion', 'Chat'), $T('Rappels', 'Reminders'), $T('Itinéraires', 'Directions'), $T('Hors ligne', 'Offline')], 'tone' => 'light', 'outline' => true, 'direction' => 'right']),
                B::split($theme, [
                    'eyebrow' => $T('Confidentialité', 'Privacy'),
                    'title' => $T('Vos sorties restent entre vous', 'Your outings stay between you'),
                    'html' => '<p>'.e($T('Aucune publicité, aucune revente de données. Les groupes sont privés, et vous pouvez tout supprimer en un geste.', 'No ads, no data resale. Groups are private, and you can delete everything in one tap.')).'</p>',
                    'bullets' => [$T('Données chiffrées', 'Encrypted data'), $T('Suppression du compte en un clic', 'One-tap account deletion'), $T('Hébergement conforme au RGPD', 'GDPR-compliant hosting')],
                    'photo' => ['startup-confidentialite', 'shield-check', $T('Téléphone posé sur une table avec un cadenas affiché', 'Phone on a table showing a padlock')],
                    'reverse' => true, 'bg' => 'light',
                ]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'pricing', 'slug' => $u('tarifs', 'pricing'), 'title' => $T('Tarifs', 'Pricing'),
            'description' => $T('Gratuit pour commencer, une offre Plus pour les grands groupes, une offre pour les associations et entreprises.', 'Free to start, a Plus plan for large groups, and a plan for clubs and companies.'),
            'sections' => [
                $ph(['eyebrow' => $T('Tarifs', 'Pricing'), 'title' => $T('Gratuit pour la plupart des groupes', 'Free for most groups'), 'intro' => $T('Payez seulement si vous organisez beaucoup.', 'Only pay if you organize a lot.')]),
                B::pricing($theme, ['url' => $beta, 'items' => [
                    [$T('Gratuit', 'Free'), '0', $T('€', '$'), $T('/ mois', '/ month'), $T('Pour les sorties entre amis.', 'For outings with friends.'), [$T('Jusqu’à 10 personnes par groupe', 'Up to 10 people per group'), $T('Sondages et discussion', 'Polls and chat'), $T('Partage des dépenses', 'Shared expenses'), '-'.$T('Export en tableur', 'Spreadsheet export')], $T('Télécharger', 'Download')],
                    [$T('Plus', 'Plus'), '3', $T('€', '$'), $T('/ mois', '/ month'), $T('Pour les grands groupes et les voyages.', 'For big groups and trips.'), [$T('Groupes illimités', 'Unlimited groups'), $T('Plusieurs devises', 'Multiple currencies'), $T('Export en tableur', 'Spreadsheet export'), $T('Thèmes et icônes', 'Themes and icons')], $T('Essayer 30 jours', 'Try 30 days'), true, $T('Populaire', 'Popular')],
                    [$T('Équipes', 'Teams'), '29', $T('€', '$'), $T('/ mois', '/ month'), $T('Pour les clubs, associations et entreprises.', 'For clubs, nonprofits and companies.'), [$T('Tout Plus pour 50 membres', 'All of Plus for 50 members'), $T('Espace d’administration', 'Admin space'), $T('Statistiques de participation', 'Attendance stats'), $T('Assistance prioritaire', 'Priority support')], $T('Nous contacter', 'Contact us')],
                ]]),
                B::faq($theme, ['eyebrow' => $T('Questions', 'Questions'), 'title' => $T('Questions fréquentes', 'Frequently asked questions'), 'intro' => $T('Une autre question ? Écrivez-nous.', 'Another question? Write to us.'), 'buttons' => [[$T('Nous écrire', 'Contact us'), $contact]], 'items' => [
                    [$T('Mes amis doivent-ils payer ?', 'Do my friends need to pay?'), $T('Non : seul l’organisateur a besoin de l’offre Plus pour en profiter dans son groupe.', 'No: only the organizer needs Plus for the group to benefit.')],
                    [$T('Puis-je annuler à tout moment ?', 'Can I cancel anytime?'), $T('Oui, en deux gestes dans l’appli. Vos sorties restent accessibles en lecture.', 'Yes, in two taps in the app. Your outings stay readable.')],
                    [$T('Quels moyens de paiement ?', 'Which payment methods?'), $T('Ceux de votre magasin d’applications, et le paiement mobile dans de nombreux pays.', 'Those of your app store, and mobile payment in many countries.')],
                    [$T('L’appli gère-t-elle l’argent ?', 'Does the app handle money?'), $T('Non : elle calcule qui doit combien, les remboursements se font par vos moyens habituels.', 'No: it works out who owes what; repayments happen through your usual methods.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'business', 'slug' => $u('entreprises', 'business'), 'title' => $T('Entreprises', 'Business'),
            'description' => $T('L’appli pour les clubs, associations et entreprises : sorties d’équipe, séminaires, inscriptions et statistiques.', 'The app for clubs, nonprofits and companies: team outings, retreats, sign-ups and stats.'),
            'sections' => [
                $ph(['eyebrow' => $T('Clubs et entreprises', 'Clubs and companies'), 'title' => $T('Des événements d’équipe sans tableur', 'Team events without spreadsheets'), 'intro' => $T('Séminaires, sorties de club, afterworks : inscriptions, rappels et budget au même endroit.', 'Retreats, club outings, afterworks: sign-ups, reminders and budget in one place.')]),
                B::features($theme, ['cols' => 4, 'items' => [
                    ['users', $T('Membres illimités', 'Unlimited members'), $T('Importez votre liste, l’appli envoie les invitations.', 'Import your list, the app sends the invitations.')],
                    ['list-checks', $T('Inscriptions', 'Sign-ups'), $T('Places limitées, liste d’attente et rappels automatiques.', 'Limited places, waiting list and automatic reminders.')],
                    ['chart-line', $T('Statistiques', 'Stats'), $T('Participation, budget par événement, membres actifs.', 'Attendance, budget per event, active members.')],
                    ['shield-check', $T('Administration', 'Admin'), $T('Rôles, modération et export des données.', 'Roles, moderation and data export.')],
                ]]),
                B::split($theme, [
                    'eyebrow' => $T('Témoignage', 'Case study'),
                    'title' => $T('Un club de 300 membres, zéro tableur', 'A 300-member club, zero spreadsheets'),
                    'html' => '<p>'.e($T('« Nous organisons quarante sorties par an. Les inscriptions, les rappels et les comptes se font tout seuls : les bénévoles ont retrouvé du temps. »', '“We run forty outings a year. Sign-ups, reminders and accounts take care of themselves: our volunteers got their time back.”')).'</p><p><strong>[Prénom Nom]</strong>, '.e($T('président d’un club de randonnée', 'chair of a hiking club')).'</p>',
                    'photo' => ['startup-club', 'users', $T('Groupe de randonneurs au sommet d’une colline', 'Group of hikers at the top of a hill')],
                    'buttons' => [[$T('Demander une démo', 'Request a demo'), $contact]],
                ]),
                B::steps($theme, ['eyebrow' => $T('Mise en place', 'Setup'), 'title' => $T('Prêt en une après-midi', 'Ready in an afternoon'), 'bg' => 'light', 'items' => [
                    [$T('Démo de 20 minutes', '20-minute demo'), $T('Nous regardons ensemble vos besoins.', 'We look at your needs together.')],
                    [$T('Import des membres', 'Member import'), $T('Depuis un tableur ou votre outil actuel.', 'From a spreadsheet or your current tool.')],
                    [$T('Premier événement', 'First event'), $T('Nous vous accompagnons pour le premier lancement.', 'We help you launch the first one.')],
                ]]),
                B::cta($theme, ['title' => $T('Parlons de votre équipe', 'Let’s talk about your team'), 'text' => $T('Tarif dégressif pour les associations et l’enseignement.', 'Discounts for nonprofits and education.'), 'buttons' => [[$T('Demander une démo', 'Request a demo'), $contact, 'accent'], [$T('Voir les tarifs', 'See pricing'), $pricing, 'outline-light']]]),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('a-propos', 'about'), 'title' => $T('À propos', 'About'),
            'description' => $T('L’histoire de la startup, son équipe répartie dans plusieurs pays et ses engagements.', 'The startup’s story, its team spread across several countries and its commitments.'),
            'sections' => [
                $ph(['eyebrow' => $T('À propos', 'About'), 'title' => $T('Une petite équipe, une grande envie de se retrouver', 'A small team that loves getting together'), 'intro' => $T('Née d’un voyage entre amis mal organisé.', 'Born from a badly planned trip with friends.')]),
                B::split($theme, [
                    'eyebrow' => $T('Notre histoire', 'Our story'),
                    'title' => $T('Trois cents messages pour un week-end', 'Three hundred messages for one weekend'),
                    'html' => '<p>'.e($T('C’est ce qu’il a fallu pour organiser notre premier voyage ensemble. Nous avons créé l’outil qui nous manquait, puis l’avons partagé avec nos amis, et leurs amis.', 'That’s what it took to plan our first trip together. We built the tool we were missing, then shared it with our friends, and their friends.')).'</p><p>'.e($T('Aujourd’hui, l’appli est utilisée dans 35 pays et traduite en 12 langues.', 'Today the app is used in 35 countries and translated into 12 languages.')).'</p>',
                    'photo' => ['startup-equipe', 'users', $T('L’équipe de la startup autour d’une table de travail', 'The startup team around a work table')],
                ]),
                B::pillars($theme, ['eyebrow' => $T('Nos engagements', 'Our commitments'), 'title' => $T('Ce qui ne changera pas', 'What won’t change'), 'bg' => 'light', 'items' => [
                    ['shield-check', $T('Pas de publicité', 'No ads'), $T('Notre modèle, ce sont les abonnements, pas vos données.', 'Our model is subscriptions, not your data.')],
                    ['refresh-cw', $T('Sobriété', 'Lightweight'), $T('Une appli légère, qui marche sur tous les téléphones.', 'A light app that works on every phone.')],
                    ['languages', $T('Pour tous', 'For everyone'), $T('Traduite par notre communauté, accessible au plus grand nombre.', 'Translated by our community, accessible to as many people as possible.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Douze personnes, cinq fuseaux horaires', 'Twelve people, five time zones'), 'items' => [
                    ['[Prénom Nom]', $T('Cofondatrice, produit', 'Co-founder, product'), 'startup-equipe-1'],
                    ['[Prénom Nom]', $T('Cofondateur, technique', 'Co-founder, engineering'), 'startup-equipe-2'],
                    ['[Prénom Nom]', $T('Design', 'Design'), 'startup-equipe-3'],
                    ['[Prénom Nom]', $T('Communauté', 'Community'), 'startup-equipe-4'],
                ]]),
                B::cta($theme, ['title' => $T('Envie de nous rejoindre ?', 'Want to join us?'), 'text' => $T('Nous recrutons régulièrement, en télétravail.', 'We hire regularly, fully remote.'), 'buttons' => [[$T('Nous écrire', 'Write to us'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'blog', 'slug' => 'blog', 'title' => 'Blog',
            'description' => $T('Nouveautés de l’appli, conseils pour organiser vos sorties et coulisses de la startup.', 'App updates, tips for planning outings and behind the scenes at the startup.'),
            'sections' => [
                $ph(['eyebrow' => 'Blog', 'title' => $T('Nouveautés et conseils', 'Updates and tips'), 'intro' => $T('Ce que nous construisons, et comment mieux s’organiser.', 'What we’re building, and how to plan better.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::marquee($theme, ['items' => [$T('Nouvelle version chaque mois', 'New release every month'), $T('Proposez vos idées', 'Suggest your ideas'), $T('Rejoignez la bêta', 'Join the beta')], 'tone' => 'primary']),
            ]];

        $pages[] = ['key' => 'beta', 'slug' => $u('acces-anticipe', 'early-access'), 'title' => $T('Accès anticipé', 'Early access'),
            'description' => $T('Inscrivez-vous à la bêta : testez les nouvelles fonctionnalités avant tout le monde et aidez-nous à améliorer l’appli.', 'Sign up for the beta: try new features before everyone else and help us improve the app.'),
            'sections' => [
                $dark ? C::particles($ph(['eyebrow' => $T('Bêta', 'Beta'), 'title' => $T('Testez les nouveautés en premier', 'Try new features first'), 'intro' => $T('Mille places par mois pour notre programme d’accès anticipé.', 'A thousand places a month in our early access program.')]), 'dots', 'global:accent', 50)
                    : $ph(['eyebrow' => $T('Bêta', 'Beta'), 'title' => $T('Testez les nouveautés en premier', 'Try new features first'), 'intro' => $T('Mille places par mois pour notre programme d’accès anticipé.', 'A thousand places a month in our early access program.')]),
                C::form($theme, [
                    'anchor' => 'inscription',
                    'eyebrow' => $T('Inscription', 'Sign up'), 'title' => $T('Rejoindre l’accès anticipé', 'Join early access'),
                    'intro' => $T('Dites-nous comment vous utilisez l’appli : nous choisissons les testeurs pour couvrir tous les usages.', 'Tell us how you use the app: we pick testers to cover every use case.'),
                    'bullets' => [$T('Nouveautés deux semaines avant tout le monde', 'New features two weeks early'), $T('Un canal direct avec l’équipe', 'A direct line to the team'), $T('Trois mois d’offre Plus offerts', 'Three months of Plus for free')],
                    'name' => $T('Inscription à la bêta', 'Beta sign-up'), 'subject' => $T('Nouvelle inscription à la bêta', 'New beta sign-up'),
                    'button' => $T('Demander mon accès', 'Request access'), 'success' => $T('Merci ! Vous recevrez votre invitation par e-mail dans les prochains jours.', 'Thanks! You will receive your invitation by email in the coming days.'),
                    'fields' => [
                        ['text', $T('Prénom', 'First name'), 'prenom', true, '50'],
                        ['email', $T('E-mail', 'Email'), 'email', true, '50'],
                        ['select', $T('Votre téléphone', 'Your phone'), 'systeme', true, '50', ['Android', 'iOS', $T('Les deux', 'Both')]],
                        ['select', $T('Votre pays', 'Your country'), 'pays', false, '50', [$T('Afrique', 'Africa'), $T('Amériques', 'Americas'), $T('Asie', 'Asia'), $T('Europe', 'Europe'), $T('Océanie', 'Oceania')]],
                        ['checkboxes', $T('Vous organisez surtout', 'You mostly organize'), 'usages', false, '100', [$T('Sorties entre amis', 'Outings with friends'), $T('Voyages', 'Trips'), $T('Événements de club ou d’association', 'Club or nonprofit events'), $T('Sorties d’entreprise', 'Company events')]],
                        ['radio', $T('À quelle fréquence ?', 'How often?'), 'frequence', false, '100', [$T('Chaque semaine', 'Every week'), $T('Chaque mois', 'Every month'), $T('Quelques fois par an', 'A few times a year')]],
                        ['textarea', $T('La fonctionnalité dont vous rêvez', 'The feature you dream of'), 'idee', false, '100', null, $T('Facultatif', 'Optional')],
                        ['acceptance', $T('J’accepte de recevoir les e-mails du programme bêta.', 'I agree to receive beta program emails.'), 'accord', true, '100'],
                    ],
                ]),
                C::lottie($theme, [
                    'animation' => ['startup-signal', 'pulse', $T('Animation : un signal qui pulse doucement', 'Animation: a gently pulsing signal')],
                    'eyebrow' => $T('Le programme', 'The program'),
                    'title' => $T('Vos retours font l’appli', 'Your feedback shapes the app'),
                    'html' => '<p>'.e($T('Chaque mois, les testeurs reçoivent une version en avant-première et un court questionnaire. La moitié de nos fonctionnalités vient de leurs idées.', 'Each month, testers get a preview build and a short survey. Half of our features come from their ideas.')).'</p>',
                    'reverse' => true, 'bg' => 'white',
                ]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez l’équipe : assistance, presse, partenariats et démos pour les clubs et entreprises.', 'Contact the team: support, press, partnerships and demos for clubs and companies.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Une question, une idée ?', 'A question, an idea?'), 'intro' => $T('Réponse sous 24 heures ouvrées.', 'Reply within one business day.')]),
                B::contact($theme, [
                    'title' => $T('Écrivez-nous', 'Write to us'), 'intro' => $T('Assistance, presse ou partenariat : un message suffit.', 'Support, press or partnership: one message is enough.'),
                    'items' => [
                        ['mail', 'bonjour@exemple.app', 'mailto:bonjour@exemple.app'],
                        ['message-circle', $T('Assistance dans l’appli : Réglages, Aide', 'In-app support: Settings, Help')],
                        ['globe', $T('Équipe en télétravail dans cinq pays', 'Remote team in five countries')],
                        ['clock', $T('Lundi – vendredi', 'Monday – Friday')],
                    ],
                    'social' => ['instagram', 'tiktok', 'x', 'discord'],
                    'subject' => true,
                ]),
                B::cta($theme, $cta),
            ]];

        $blogDef = [
            'base' => 'blog',
            'title' => 'Blog',
            'layout' => ['share' => true],
            'categories' => ['nouveautes' => $T('Nouveautés', 'Updates'), 'conseils' => $T('Conseils', 'Tips'), 'coulisses' => $T('Coulisses', 'Behind the scenes')],
            'posts' => [
                ['key' => 'hors-ligne', 'slug' => $u('le-mode-hors-ligne-est-la', 'offline-mode-is-here'), 'category' => 'nouveautes', 'tags' => [$T('Version', 'Release')],
                    'title' => $T('Le mode hors ligne est là', 'Offline mode is here'),
                    'excerpt' => $T('Ajoutez des dépenses et des messages sans réseau : tout se synchronise au retour de la connexion.', 'Add expenses and messages without signal: everything syncs when you’re back online.'),
                    'photo' => ['startup-article-hors-ligne', 'refresh-cw', $T('Randonneur qui consulte son téléphone en montagne', 'Hiker checking a phone in the mountains')],
                    'body' => [
                        $T('C’était votre demande numéro un : l’appli fonctionne désormais entièrement hors ligne.', 'It was your number one request: the app now works fully offline.'),
                        $T('Les modifications sont enregistrées sur le téléphone, puis fusionnées intelligemment avec celles du groupe.', 'Changes are saved on the phone, then smartly merged with the group’s.'),
                        $T('Merci aux 800 testeurs de la bêta qui ont trouvé les derniers bogues.', 'Thanks to the 800 beta testers who found the last bugs.'),
                    ]],
                ['key' => 'week-end', 'slug' => $u('organiser-un-week-end-a-douze', 'planning-a-weekend-for-twelve'), 'category' => 'conseils', 'tags' => [$T('Voyage', 'Travel')],
                    'title' => $T('Organiser un week-end à douze sans se fâcher', 'Planning a weekend for twelve without falling out'),
                    'excerpt' => $T('Date, budget, logement : notre méthode en cinq étapes, testée par la communauté.', 'Date, budget, lodging: our five-step method, tested by the community.'),
                    'photo' => ['startup-article-week-end', 'map-pin', $T('Groupe d’amis autour d’une carte routière', 'Group of friends around a road map')],
                    'body' => [
                        $T('Commencez par la date, pas par la destination : un sondage avec trois propositions suffit.', 'Start with the date, not the destination: a poll with three options is enough.'),
                        $T('Fixez un budget par personne avant de réserver, et notez chaque avance dans l’appli.', 'Set a budget per person before booking, and log every advance in the app.'),
                        $T('Désignez un responsable par sujet : logement, trajet, repas. Le reste suit.', 'Name one lead per topic: lodging, travel, food. The rest follows.'),
                    ]],
                ['key' => 'langues', 'slug' => $u('douze-langues-grace-a-la-communaute', 'twelve-languages-thanks-to-the-community'), 'category' => 'coulisses', 'tags' => [$T('Communauté', 'Community')],
                    'title' => $T('Douze langues grâce à la communauté', 'Twelve languages thanks to the community'),
                    'excerpt' => $T('Comment des utilisateurs bénévoles ont traduit l’appli en un an.', 'How volunteer users translated the app in one year.'),
                    'photo' => ['startup-article-langues', 'languages', $T('Personnes de plusieurs pays en visioconférence', 'People from several countries on a video call')],
                    'body' => [
                        $T('Au départ, l’appli n’existait qu’en deux langues. Les demandes de traduction sont arrivées très vite.', 'At first, the app existed in only two languages. Translation requests came in quickly.'),
                        $T('Nous avons ouvert un outil de traduction collaboratif : 140 bénévoles y contribuent aujourd’hui.', 'We opened a collaborative translation tool: 140 volunteers contribute today.'),
                        $T('Votre langue manque ? Écrivez-nous, nous vous ouvrons l’accès.', 'Is your language missing? Write to us and we’ll give you access.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogDef,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Fonctionnalités', 'Features'), 'url' => $features],
                    ['label' => $T('Tarifs', 'Pricing'), 'url' => $pricing],
                    ['label' => $T('Entreprises', 'Business'), 'url' => $business],
                    ['label' => $T('À propos', 'About'), 'url' => $about],
                    ['label' => 'Blog', 'url' => $blog],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Rejoindre la bêta', 'Join the beta'),
                'cta_url' => $beta,
                'announcement' => [$T('Nouveau', 'New'), $T('le mode hors ligne est disponible pour tous.', 'offline mode is now available to everyone.'), $T('En savoir plus', 'Learn more'), $blog],
                'footer_text' => $T('L’application mobile pour organiser vos sorties en groupe, même sans réseau. Disponible sur Android et iOS.', 'The mobile app to plan group outings, even offline. Available on Android and iOS.'),
                'footer_links' => [
                    ['label' => $T('Accès anticipé', 'Early access'), 'url' => $beta],
                    ['label' => $T('Tarifs', 'Pricing'), 'url' => $pricing],
                    ['label' => 'Blog', 'url' => $blog],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
