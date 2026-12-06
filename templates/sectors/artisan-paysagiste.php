<?php

/*
 * Pack « Paysagiste » (secteur Artisans et BTP) : 8 pages, en français et en anglais.
 * Création, aménagement et entretien de jardins et de terrasses. Esprit nature : chaque
 * page s'ouvre sur une grande photo plein cadre (l'en-tête est transparent), formulaire
 * d'estimation dans le héros, travaux de saison en onglets, réalisations en carrousel,
 * contrats d'entretien et journal du jardin. Textes d'exemple réalistes à personnaliser ;
 * les liens internes sont écrits sans préfixe de langue.
 */

use App\Templates\Blocks as B;
use App\Templates\StructureBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Artisans et BTP', 'en' => 'Trades and construction'],
        'icon' => 'tree-pine',
        'keywords' => ['paysagiste', 'jardin', 'jardinier', 'aménagement paysager', 'entretien de jardin', 'terrasse', 'élagage', 'tonte', 'espaces verts', 'arrosage', 'landscaper', 'landscaping', 'landscape design', 'garden design', 'gardener', 'lawn care', 'garden maintenance', 'patio', 'hardscaping', 'tree trimming'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $design = $u('/creation-de-jardins', '/garden-design');
        $maintenance = $u('/entretien', '/maintenance');
        $projects = $u('/realisations', '/projects');
        $plans = $u('/contrats-et-tarifs', '/plans-and-pricing');
        $team = $u('/equipe', '/team');
        $journal = $u('/journal-du-jardin', '/garden-journal');
        $contact = '/contact';
        $cur = $T('€', '$');
        $p = 'artisan-paysagiste-';

        // Réalisations : [slot, icône, alt, catégorie, légende, texte].
        $works = [
            [$p.'realisation-1', 'leaf', $T('Jardin naturel avec graminées, vivaces fleuries et allée en pas japonais', 'Natural garden with ornamental grasses, flowering perennials and a stepping-stone path'), $T('Jardins', 'Gardens'), $T('Jardin de graminées', 'Ornamental grass garden'), $T('Un jardin sec et vivant, arrosé deux fois par mois en été.', 'A dry, lively garden watered twice a month in summer.')],
            [$p.'realisation-2', 'house', $T('Terrasse en bois exotique au bord d’une pelouse avec salon de jardin', 'Hardwood deck at the edge of a lawn with outdoor furniture'), $T('Terrasses', 'Terraces'), $T('Terrasse bois de 40 m²', '430 sq ft wooden deck'), $T('Lames posées sur plots réglables, à fleur de pelouse.', 'Boards on adjustable pedestals, flush with the lawn.')],
            [$p.'realisation-3', 'waves', $T('Bassin naturel avec nénuphars, pierres plates et plantes de berge', 'Natural pond with water lilies, flat stones and marginal plants'), $T('Bassins', 'Water features'), $T('Bassin naturel', 'Natural pond'), $T('Filtration par les plantes, sans produit chimique.', 'Plant-based filtration, no chemicals.')],
            [$p.'realisation-4', 'sprout', $T('Potager en carrés surélevés en bois avec allées en gravier', 'Raised wooden vegetable beds with gravel paths'), $T('Jardins', 'Gardens'), $T('Potager en carrés', 'Raised-bed vegetable garden'), $T('Six carrés à hauteur de taille, arrosage goutte-à-goutte.', 'Six waist-high beds with drip irrigation.')],
            [$p.'realisation-5', 'map', $T('Terrasse en pierre naturelle avec muret et massifs de lavande', 'Natural stone patio with a low wall and lavender beds'), $T('Terrasses', 'Terraces'), $T('Terrasse en pierre et lavandes', 'Stone patio with lavender'), $T('Dallage posé sur lit de sable, joints enherbés.', 'Pavers laid on sand, with planted joints.')],
            [$p.'realisation-6', 'flower-2', $T('Jardin de ville clos de murs avec arbre en cépée et massifs ombragés', 'Walled city garden with a multi-stem tree and shade beds'), $T('Jardins', 'Gardens'), $T('Jardin de ville', 'City courtyard garden'), $T('Une cour sombre devenue pièce à vivre végétale.', 'A dark courtyard turned into a green outdoor room.')],
            [$p.'realisation-7', 'waves', $T('Fontaine murale en pierre entourée de fougères dans un jardin ombragé', 'Stone wall fountain surrounded by ferns in a shady garden'), $T('Bassins', 'Water features'), $T('Fontaine murale', 'Wall fountain'), $T('Le bruit de l’eau pour couvrir celui de la rue.', 'The sound of water to mask street noise.')],
            [$p.'realisation-8', 'sun', $T('Allée bordée de bordures en acier et de vivaces menant à une terrasse', 'Path edged with steel borders and perennials leading to a patio'), $T('Terrasses', 'Terraces'), $T('Allée et bordures acier', 'Path with steel edging'), $T('Des lignes nettes qui structurent un jardin libre.', 'Clean lines that give structure to a loose garden.')],
            [$p.'realisation-9', 'droplet', $T('Petit étang avec ponton en bois et roseaux au coucher du soleil', 'Small pond with a wooden pontoon and reeds at sunset'), $T('Bassins', 'Water features'), $T('Étang et ponton', 'Pond and pontoon'), $T('Un refuge pour les libellules et les grenouilles.', 'A refuge for dragonflies and frogs.')],
        ];
        $contracts = [
            [$T('Essentiel', 'Essential'), $T('89', '95'), $cur, $T('/ mois', '/ month'), $T('Pour un petit jardin toujours net.', 'For a small garden that always looks neat.'), [$T('1 passage par mois', '1 visit a month'), $T('Tonte et bordures', 'Mowing and edging'), $T('Désherbage manuel des massifs', 'Hand weeding of beds'), '-'.$T('Taille des haies', 'Hedge trimming')], $T('Choisir Essentiel', 'Choose Essential')],
            [$T('Sérénité', 'Serenity'), $T('169', '179'), $cur, $T('/ mois', '/ month'), $T('Le jardin entretenu toute l’année.', 'Your garden cared for all year.'), [$T('2 passages par mois', '2 visits a month'), $T('Tonte, bordures et désherbage', 'Mowing, edging and weeding'), $T('Taille des haies deux fois par an', 'Hedge trimming twice a year'), $T('Ramassage des feuilles en automne', 'Fall leaf cleanup')], $T('Choisir Sérénité', 'Choose Serenity'), true, $T('Le plus choisi', 'Most popular')],
            [$T('Prestige', 'Prestige'), $T('290', '310'), $cur, $T('/ mois', '/ month'), $T('Pour les grands jardins et les absents.', 'For large gardens and frequent travelers.'), [$T('Passage chaque semaine', 'Weekly visits'), $T('Tout le contrat Sérénité', 'Everything in Serenity'), $T('Suivi de l’arrosage automatique', 'Irrigation system monitoring'), $T('Fleurissement de saison', 'Seasonal planting')], $T('Choisir Prestige', 'Choose Prestige')],
        ];
        $reviews = [
            [$T('Ils ont dessiné un jardin qui demande deux fois moins d’eau que notre ancienne pelouse, et il est bien plus beau.', 'They designed a garden that needs half the water of our old lawn, and it looks far better.'), '[Prénom Nom]', $T('Création de jardin', 'Garden design')],
            [$T('Contrat Sérénité depuis trois ans : la même équipe, ponctuelle, qui connaît chaque plante du jardin.', 'Serenity plan for three years: the same punctual crew, who know every plant in the garden.'), '[Prénom Nom]', $T('Entretien sous contrat', 'Maintenance plan')],
            [$T('Notre terrasse en pierre a été posée en une semaine, sans abîmer la pelouse. Travail d’orfèvre.', 'Our stone patio was laid in a week without damaging the lawn. Meticulous work.'), '[Prénom Nom]', $T('Terrasse et allées', 'Patio and paths')],
        ];
        $cta = ['title' => $T('Et si votre jardin changeait de saison ?', 'Ready for a new season in your garden?'), 'text' => $T('Visite gratuite, conseils sur place et estimation sous une semaine.', 'Free visit, on-site advice and an estimate within a week.'),
            'buttons' => [[$T('Demander une visite', 'Book a visit'), $contact, 'accent'], [$T('Voir les contrats', 'See plans'), $plans, 'outline-light']]];
        $html = fn (string $text, array $items) => '<p>'.e($text).'</p><ul>'.implode('', array_map(fn ($i) => '<li>'.e($i).'</li>', $items)).'</ul>';

        $pages = [];

        // ─── Accueil ────────────────────────────────────────────────────
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Paysagiste : création de jardins, terrasses, bassins et entretien sous contrat. Plantes adaptées, eau économisée, visite et estimation gratuites.', 'Landscaper: garden design, patios, ponds and maintenance plans. Plants suited to your soil, water-wise gardens, free visit and estimate.'),
            'sections' => [
                L::heroForm($theme, [
                    'eyebrow' => $T('Paysagiste créateur et jardinier', 'Landscape designer and gardener'),
                    'title' => $T('Un jardin qui vous ressemble, en toute saison', 'A garden that feels like you, in every season'),
                    'text' => $T('Nous dessinons, aménageons et entretenons jardins, terrasses et bassins, avec des plantes choisies pour votre sol et votre climat.', 'We design, build and care for gardens, patios and ponds, with plants chosen for your soil and climate.'),
                    'badges' => [['leaf', $T('Plantes adaptées à votre sol', 'Plants suited to your soil')], ['calendar-check', $T('Visite et estimation gratuites', 'Free visit and estimate')], ['recycle', $T('Déchets verts valorisés', 'Green waste recycled')]],
                    'photo' => [$p.'accueil', 'tree-pine', $T('Jardin luxuriant avec allée en pierre, massifs fleuris et grand arbre dans la lumière du matin', 'Lush garden with a stone path, flower beds and a large tree in morning light')],
                    'shape' => 'waves',
                    'form' => [
                        'title' => $T('Estimation gratuite', 'Free estimate'),
                        'text' => $T('Nous vous rappelons sous 48 heures.', 'We will call you back within 48 hours.'),
                        'form_name' => $T('Demande d’estimation', 'Estimate request'),
                        'fields' => [
                            ['text', $T('Nom', 'Name'), 'nom', true],
                            ['tel', $T('Téléphone', 'Phone'), 'telephone', true],
                            ['select', $T('Type de projet', 'Project type'), 'projet', true, '50', [$T('Création de jardin', 'Garden design'), $T('Terrasse et allées', 'Patio and paths'), $T('Bassin', 'Pond or water feature'), $T('Entretien régulier', 'Regular maintenance'), $T('Taille et élagage', 'Pruning and tree work')]],
                            ['select', $T('Surface du jardin', 'Garden size'), 'surface', false, '50', [$T('Moins de 200 m²', 'Under 2,000 sq ft'), $T('200 à 500 m²', '2,000 to 5,000 sq ft'), $T('500 à 1 000 m²', '5,000 to 10,000 sq ft'), $T('Plus de 1 000 m²', 'Over 10,000 sq ft')]],
                        ],
                        'button' => $T('Être rappelé', 'Request a call back'),
                        'success' => $T('Merci ! Un paysagiste vous rappelle sous 48 heures.', 'Thank you! A landscaper will call you back within 48 hours.'),
                    ],
                ]),
                B::pillars($theme, ['eyebrow' => $T('Nos engagements', 'Our commitments'), 'title' => $T('Des jardins beaux, et sobres', 'Beautiful gardens that tread lightly'), 'items' => [
                    ['sprout', $T('La bonne plante au bon endroit', 'The right plant in the right place'), $T('Des espèces adaptées au sol, à l’exposition et au climat : moins de soins, moins de pertes.', 'Species suited to the soil, sun and climate: less care, fewer losses.')],
                    ['droplet', $T('L’eau économisée', 'Water saved'), $T('Paillage, récupération d’eau de pluie et goutte-à-goutte dans chaque projet.', 'Mulch, rainwater harvesting and drip irrigation in every project.')],
                    ['recycle', $T('Rien ne se perd', 'Nothing goes to waste'), $T('Tontes et tailles broyées sur place en paillis ou compostées.', 'Clippings and prunings chipped on site into mulch or composted.')],
                ]]),
                L::tabs($theme, [
                    'eyebrow' => $T('Au fil des saisons', 'Through the seasons'),
                    'title' => $T('Ce que nous faisons pour votre jardin, saison après saison', 'What we do for your garden, season by season'),
                    'photo' => [$p.'saisons', 'leaf', $T('Jardinière plantant des vivaces dans un massif fraîchement paillé', 'Gardener planting perennials in a freshly mulched bed')],
                    'items' => [
                        [$T('Printemps', 'Spring'), $html($T('Le jardin se réveille : c’est le moment de planter et de préparer l’été.', 'The garden wakes up: time to plant and get ready for summer.'), [$T('Plantation des vivaces et des massifs', 'Planting perennials and beds'), $T('Première tonte et scarification du gazon', 'First mowing and lawn dethatching'), $T('Mise en route de l’arrosage automatique', 'Starting up the irrigation system')])],
                        [$T('Été', 'Summer'), $html($T('Garder le jardin vert sans gaspiller l’eau.', 'Keeping the garden green without wasting water.'), [$T('Tonte haute pour protéger le gazon', 'High mowing to protect the lawn'), $T('Paillage et arrosage au pied des plantes', 'Mulching and watering at the roots'), $T('Taille douce des haies après la floraison', 'Light hedge trimming after flowering')])],
                        [$T('Automne', 'Fall'), $html($T('La meilleure saison pour planter arbres et arbustes.', 'The best season to plant trees and shrubs.'), [$T('Plantation des arbres, haies et bulbes', 'Planting trees, hedges and bulbs'), $T('Ramassage et compostage des feuilles', 'Leaf cleanup and composting'), $T('Regarnissage du gazon', 'Lawn overseeding')])],
                        [$T('Hiver', 'Winter'), $html($T('Le jardin se repose, nous préparons la suite.', 'The garden rests while we plan ahead.'), [$T('Taille des arbres fruitiers et élagage', 'Fruit tree pruning and tree work'), $T('Protection des plantes fragiles contre le froid', 'Frost protection for tender plants'), $T('Conception des projets du printemps', 'Designing spring projects')])],
                    ],
                ]),
                L::photoBand($theme, [
                    'photo' => [$p.'bandeau', 'sun', $T('Terrasse en bois entourée de graminées dorées au soleil couchant', 'Wooden deck surrounded by golden grasses at sunset')],
                    'eyebrow' => $T('Notre philosophie', 'Our philosophy'),
                    'title' => $T('Un jardin se pense pour dix ans, pas pour une saison', 'A garden is designed for ten years, not one season'),
                    'text' => $T('Nous plantons petit, nous plantons juste, et nous laissons le temps faire le reste.', 'We plant small, we plant right, and we let time do the rest.'),
                    'buttons' => [[$T('Découvrir la création de jardins', 'Explore garden design'), $design]],
                ]),
                L::carousel($theme, [
                    'eyebrow' => $T('Réalisations', 'Projects'),
                    'title' => $T('Quelques jardins que nous avons créés', 'A few gardens we have created'),
                    'items' => array_map(fn ($w) => [$w[0], $w[1], $w[2], $w[4], $w[5], $projects], array_slice($works, 0, 6)),
                ]),
                B::pricing($theme, ['eyebrow' => $T('Contrats d’entretien', 'Maintenance plans'), 'title' => $T('Un jardin soigné, sans y penser', 'A well-kept garden, without the hassle'), 'url' => $plans, 'items' => $contracts]),
                B::testimonials($theme, ['eyebrow' => $T('Ils nous confient leur jardin', 'They trust us with their gardens'), 'title' => $T('La parole à nos clients', 'What our clients say'), 'rating' => 5, 'bg' => 'white', 'items' => $reviews]),
                L::faqSearch($theme, ['eyebrow' => 'FAQ', 'title' => $T('Vos questions sur le jardin', 'Your garden questions'), 'placeholder' => $T('Rechercher : arrosage, haie, devis…', 'Search: watering, hedges, quote…'), 'bg' => 'light', 'items' => [
                    [$T('Quand faut-il prévoir la création d’un jardin ?', 'When should I plan a new garden?'), $T('Idéalement à la fin de l’été : la conception se fait en septembre et la plantation à l’automne, saison où les végétaux s’enracinent le mieux.', 'Ideally in late summer: design in September and planting in the fall, when plants root best.')],
                    [$T('Faut-il être présent lors des passages d’entretien ?', 'Do I need to be home for maintenance visits?'), $T('Non. Un accès au jardin suffit ; vous recevez un court compte rendu après chaque passage.', 'No. Access to the garden is enough; you receive a short report after each visit.')],
                    [$T('Les déchets verts sont-ils évacués ?', 'Do you remove green waste?'), $T('Oui, ils sont broyés sur place pour pailler vos massifs ou emportés vers une plateforme de compostage.', 'Yes, they are chipped on site to mulch your beds or taken to a composting facility.')],
                    [$T('Garantissez-vous les plantations ?', 'Do you guarantee the plants?'), $T('Les végétaux plantés par nos soins sont garantis un an, si l’arrosage conseillé est respecté ou confié à notre équipe.', 'Plants we install are guaranteed for one year, provided the recommended watering is followed or handled by our team.')],
                    [$T('Comment se passe le paiement ?', 'How does payment work?'), $T('Par carte bancaire, virement ou paiement mobile : chaque mois pour les contrats, avec un acompte de 30 % pour les créations.', 'By card, bank transfer or mobile payment: monthly for plans, with a 30% deposit for design projects.')],
                ]]),
            ]];

        // ─── Création de jardins ────────────────────────────────────────
        $pages[] = ['key' => 'design', 'slug' => $u('creation-de-jardins', 'garden-design'), 'title' => $T('Création de jardins', 'Garden design'),
            'description' => $T('Création et aménagement de jardins : plan paysager, terrasses, allées, bassins, éclairage et plantations adaptées. Du croquis à la première floraison.', 'Garden design and landscaping: landscape plans, patios, paths, ponds, lighting and well-suited planting. From first sketch to first bloom.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Création de jardins', 'Garden design'), 'title' => $T('Du croquis à la première floraison', 'From first sketch to first bloom'), 'intro' => $T('Un plan pensé pour votre terrain, votre façon de vivre dehors et le temps que vous voulez y consacrer.', 'A plan designed for your site, the way you live outdoors and the time you want to spend on it.'),
                    'photo' => [$p.'page-creation', 'pen-tool', $T('Paysagiste dessinant un plan de jardin sur une table en extérieur, entouré de plantes en pot', 'Landscape designer sketching a garden plan at an outdoor table, surrounded by potted plants')]]),
                L::overlap($theme, [
                    'photo' => [$p.'conception', 'compass', $T('Plan de jardin aquarellé avec échantillons de pierres et de feuillages posés dessus', 'Watercolor garden plan with stone and foliage samples laid on top')],
                    'eyebrow' => $T('La conception', 'The design'),
                    'title' => $T('Un plan avant la première pelletée', 'A plan before the first shovelful'),
                    'html' => '<p>'.e($T('Nous étudions le sol, l’ensoleillement, les vues et l’écoulement de l’eau, puis nous dessinons un plan d’aménagement avec la liste des plantes, des matériaux et un chiffrage détaillé. Vous pouvez réaliser le jardin en une fois ou par étapes.', 'We study the soil, sun exposure, views and drainage, then draw a landscape plan with a plant list, materials and itemized pricing. You can build the garden all at once or in phases.')).'</p>',
                    'bullets' => [$T('Analyse du sol et de l’exposition', 'Soil and sun analysis'), $T('Plan coté et vues en perspective', 'Scaled plan and perspective views'), $T('Palette végétale de saison en saison', 'Planting palette for every season')],
                    'buttons' => [[$T('Demander une visite', 'Book a visit'), $contact]],
                ]),
                M::timeline($theme, ['eyebrow' => $T('Le déroulé', 'How it unfolds'), 'title' => $T('Votre projet, étape par étape', 'Your project, step by step'), 'items' => [
                    [$T('Semaine 1', 'Week 1'), $T('Visite et écoute', 'Visit and listening'), $T('Une heure au jardin pour comprendre vos envies, vos contraintes et votre budget.', 'An hour in the garden to understand your wishes, constraints and budget.')],
                    [$T('Semaines 2-3', 'Weeks 2-3'), $T('Esquisse et plan', 'Sketch and plan'), $T('Deux pistes d’aménagement, puis un plan définitif chiffré.', 'Two layout options, then a final priced plan.')],
                    [$T('Semaines 4-6', 'Weeks 4-6'), $T('Travaux', 'Construction'), $T('Terrassement, terrasses, allées, bassin et réseaux d’arrosage.', 'Grading, patios, paths, pond and irrigation lines.')],
                    [$T('Semaine 7', 'Week 7'), $T('Plantation', 'Planting'), $T('Arbres, arbustes, vivaces et gazon, puis paillage de tous les massifs.', 'Trees, shrubs, perennials and lawn, then mulch on every bed.')],
                    [$T('Première année', 'First year'), $T('Suivi', 'Follow-up'), $T('Trois visites de contrôle offertes pour accompagner la reprise.', 'Three free check-ins to help the garden establish.')],
                ]]),
                B::features($theme, ['eyebrow' => $T('Savoir-faire', 'Expertise'), 'title' => $T('Tout l’aménagement extérieur', 'Every part of the outdoor space'), 'bg' => 'light', 'items' => [
                    ['layout-grid', $T('Terrasses', 'Patios and decks'), $T('Bois, pierre naturelle ou dalles sur plots, avec marches et emmarchements.', 'Wood, natural stone or pavers on pedestals, with steps and landings.')],
                    ['map', $T('Allées et bordures', 'Paths and edging'), $T('Gravier stabilisé, pas japonais, pavés et bordures en acier.', 'Stabilized gravel, stepping stones, pavers and steel edging.')],
                    ['waves', $T('Bassins et fontaines', 'Ponds and fountains'), $T('Bassins naturels filtrés par les plantes et fontaines murales.', 'Natural plant-filtered ponds and wall fountains.')],
                    ['droplet', $T('Arrosage automatique', 'Irrigation'), $T('Goutte-à-goutte programmable et récupération d’eau de pluie.', 'Programmable drip lines and rainwater harvesting.')],
                    ['lamp', $T('Éclairage', 'Lighting'), $T('Mise en lumière des arbres et des allées, basse consommation.', 'Low-energy lighting for trees and paths.')],
                    ['tree-pine', $T('Haies et arbres', 'Hedges and trees'), $T('Haies variées pour la biodiversité et arbres d’ombrage.', 'Mixed hedgerows for wildlife and shade trees.')],
                ]]),
                L::imageAccordion($theme, [
                    'eyebrow' => $T('Inspirations', 'Inspiration'),
                    'title' => $T('Quel jardin vous ressemble ?', 'Which garden suits you?'),
                    'items' => [
                        [$p.'style-1', 'sun', $T('Jardin méditerranéen avec oliviers, lavandes et gravier clair', 'Mediterranean garden with olive trees, lavender and pale gravel'), $T('Méditerranéen', 'Mediterranean'), $T('Oliviers, aromatiques et gravier : un jardin qui aime le soleil et boit peu.', 'Olives, herbs and gravel: a garden that loves sun and drinks little.'), $projects],
                        [$p.'style-2', 'leaf', $T('Jardin naturel avec prairie fleurie, haie champêtre et nichoirs', 'Wildlife garden with a flower meadow, mixed hedgerow and bird boxes'), $T('Naturel', 'Wildlife'), $T('Prairie fleurie, haie variée et mare pour accueillir la petite faune.', 'Flower meadow, mixed hedge and pond to welcome wildlife.'), $projects],
                        [$p.'style-3', 'layout-grid', $T('Jardin contemporain avec dalles de béton, graminées et bacs en acier', 'Contemporary garden with concrete pavers, grasses and steel planters'), $T('Contemporain', 'Contemporary'), $T('Lignes nettes, matériaux bruts et graminées en mouvement.', 'Clean lines, raw materials and swaying grasses.'), $projects],
                        [$p.'style-4', 'sprout', $T('Jardin nourricier avec potager, arbres fruitiers et petits fruits', 'Edible garden with vegetable beds, fruit trees and berry bushes'), $T('Nourricier', 'Edible'), $T('Potager, verger et petits fruits, à cueillir de juin à octobre.', 'Vegetables, orchard and berries to pick from June to October.'), $projects],
                    ],
                ]),
                B::cta($theme, $cta),
            ]];

        // ─── Entretien ──────────────────────────────────────────────────
        $pages[] = ['key' => 'maintenance', 'slug' => $u('entretien', 'maintenance'), 'title' => $T('Entretien', 'Maintenance'),
            'description' => $T('Entretien de jardins ponctuel ou sous contrat : tonte, taille des haies, désherbage, élagage, ramassage des feuilles et suivi de l’arrosage.', 'One-off or contract garden maintenance: mowing, hedge trimming, weeding, tree work, leaf cleanup and irrigation monitoring.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Entretien', 'Maintenance'), 'title' => $T('Votre jardin entre de bonnes mains', 'Your garden in good hands'), 'intro' => $T('Une équipe régulière qui connaît votre jardin, à chaque passage ou selon un contrat annuel.', 'A regular crew who know your garden, visit by visit or on a yearly plan.'),
                    'photo' => [$p.'page-entretien', 'scissors', $T('Jardinier taillant une haie de buis au cordeau dans un jardin soigné', 'Gardener trimming a boxwood hedge with a string line in a well-kept garden')]]),
                L::numbered($theme, [
                    'eyebrow' => $T('Nos prestations', 'Our services'),
                    'title' => $T('Tout l’entretien, au bon moment', 'Every task, at the right time'),
                    'intro' => $T('Ponctuellement ou intégrées à un contrat d’entretien.', 'As one-off visits or included in a maintenance plan.'),
                    'buttons' => [[$T('Voir les contrats', 'See plans'), $plans]],
                    'items' => [
                        [$T('Tonte et soin du gazon', 'Mowing and lawn care'), $T('Tonte à la bonne hauteur, bordures nettes, scarification et regarnissage.', 'Mowing at the right height, crisp edges, dethatching and overseeding.')],
                        [$T('Taille des haies et arbustes', 'Hedge and shrub trimming'), $T('Taille de formation ou d’entretien, au bon moment pour chaque espèce.', 'Shaping or maintenance pruning, timed for each species.')],
                        [$T('Désherbage sans chimie', 'Chemical-free weeding'), $T('Désherbage manuel ou thermique, paillage pour limiter les repousses.', 'Hand or thermal weeding, plus mulch to limit regrowth.')],
                        [$T('Élagage', 'Tree work'), $T('Taille raisonnée des arbres, abattage délicat et dessouchage.', 'Careful tree pruning, technical removals and stump grinding.')],
                        [$T('Feuilles et nettoyage', 'Leaves and cleanup'), $T('Ramassage des feuilles, nettoyage des terrasses et des massifs.', 'Leaf removal, patio and bed cleanup.')],
                    ],
                ]),
                M::table($theme, ['eyebrow' => $T('Calendrier', 'Calendar'), 'title' => $T('Un an d’entretien en un coup d’œil', 'A year of care at a glance'), 'bg' => 'light', 'rows' => [
                    [$T('Période', 'Period'), $T('Pelouse', 'Lawn'), $T('Haies et arbustes', 'Hedges and shrubs'), $T('Massifs', 'Beds')],
                    [$T('Mars – mai', 'March – May'), $T('Scarification, première tonte', 'Dethatching, first mow'), $T('Taille des arbustes d’été', 'Prune summer shrubs'), $T('Plantation, paillage', 'Planting, mulching')],
                    [$T('Juin – août', 'June – August'), $T('Tonte haute tous les 15 jours', 'High mow every 2 weeks'), $T('Taille douce des haies', 'Light hedge trim'), $T('Arrosage, désherbage', 'Watering, weeding')],
                    [$T('Septembre – novembre', 'September – November'), $T('Regarnissage, feuilles', 'Overseeding, leaves'), $T('Taille de structure', 'Structural pruning'), $T('Division des vivaces', 'Divide perennials')],
                    [$T('Décembre – février', 'December – February'), $T('Repos', 'Rest'), $T('Élagage, fruitiers', 'Tree work, fruit trees'), $T('Protection contre le gel', 'Frost protection')],
                ], 'note' => $T('Calendrier indicatif, ajusté selon votre climat et vos plantations.', 'Indicative calendar, adjusted to your climate and plantings.')]),
                B::split($theme, [
                    'eyebrow' => $T('Ponctuel ou sous contrat', 'One-off or under contract'),
                    'title' => $T('La même équipe à chaque passage', 'The same crew every visit'),
                    'html' => '<p>'.e($T('Avec un contrat, vos jardiniers connaissent vos plantes, vos habitudes et les recoins de votre terrain. Ils adaptent le programme à la météo et vous envoient un court compte rendu avec photos après chaque intervention.', 'With a plan, your gardeners know your plants, your habits and every corner of your yard. They adapt the schedule to the weather and send you a short report with photos after each visit.')).'</p>',
                    'bullets' => [$T('Passages planifiés à l’année', 'Visits scheduled for the year'), $T('Compte rendu photo après chaque passage', 'Photo report after each visit'), $T('Interventions ponctuelles en supplément', 'One-off jobs available as extras')],
                    'buttons' => [[$T('Comparer les contrats', 'Compare plans'), $plans]],
                    'photo' => [$p.'entretien-tonte', 'leaf', $T('Jardinière passant la tondeuse sur une pelouse bordée de massifs fleuris', 'Gardener mowing a lawn bordered by flower beds')],
                    'reverse' => true,
                ]),
                B::cta($theme, $cta),
            ]];

        // ─── Réalisations ───────────────────────────────────────────────
        $pages[] = ['key' => 'projects', 'slug' => $u('realisations', 'projects'), 'title' => $T('Réalisations', 'Projects'),
            'description' => $T('Nos réalisations de paysagiste : jardins naturels, terrasses en bois et en pierre, bassins et fontaines. Galerie filtrable et projets détaillés.', 'Our landscaping projects: wildlife gardens, wood and stone patios, ponds and fountains. Filterable gallery and detailed projects.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Réalisations', 'Projects'), 'title' => $T('Des jardins qui ont pris racine', 'Gardens that have taken root'), 'intro' => $T('Photographiés à la livraison, puis revisités quelques saisons plus tard.', 'Photographed at completion, then revisited a few seasons later.'),
                    'photo' => [$p.'page-realisations', 'flower-2', $T('Grand jardin fleuri vu depuis une terrasse avec chaises longues', 'Large flowering garden seen from a patio with lounge chairs')]]),
                L::masonry($theme, [
                    'eyebrow' => $T('Galerie', 'Gallery'),
                    'title' => $T('Jardins, terrasses et bassins', 'Gardens, patios and water features'),
                    'filters' => true, 'all' => $T('Tout voir', 'View all'), 'captions' => true,
                    'photos' => array_map(fn ($w) => [$w[0], $w[1], $w[2], $w[3], $w[4]], $works),
                ]),
                L::caseStudies($theme, [
                    'eyebrow' => $T('Projets en détail', 'Projects in detail'),
                    'title' => $T('Avant la pelle, il y a une histoire', 'Every garden starts with a story'),
                    'bg' => 'light',
                    'items' => [
                        [$p.'cas-1', 'leaf', $T('Ancien terrain en friche devenu jardin sec avec graminées, rocaille et arbre d’ombrage', 'Former overgrown lot turned into a dry garden with grasses, rock beds and a shade tree'), $T('Jardin sec', 'Dry garden'), $T('Une pelouse grillée remplacée par un jardin sec', 'A scorched lawn replaced by a dry garden'), $T('Gazon supprimé, sol décompacté, 600 vivaces et graminées résistantes à la sécheresse plantées à l’automne. Dès le deuxième été, plus aucun arrosage.', 'Lawn removed, soil loosened, 600 drought-tolerant perennials and grasses planted in the fall. By the second summer, no watering at all.'), [['70 %', $T('d’eau économisée', 'less water')], ['600', $T('plantes installées', 'plants installed')]]],
                        [$p.'cas-2', 'waves', $T('Terrasse en pierre au bord d’un bassin naturel, entourée de plantes aquatiques', 'Stone patio by a natural pond, surrounded by aquatic plants'), $T('Terrasse et bassin', 'Patio and pond'), $T('Un bassin naturel au pied de la terrasse', 'A natural pond at the edge of the patio'), $T('Terrasse en pierre prolongée par un bassin de 12 m² filtré par les plantes. Les libellules sont arrivées dès le premier printemps.', 'Stone patio extended by a 130 sq ft plant-filtered pond. Dragonflies arrived the very first spring.'), [['5', $T('semaines de travaux', 'weeks of work')], ['0', $T('produit chimique', 'chemicals used')]]],
                    ],
                ]),
                L::statsLine($theme, ['items' => [
                    [320, '+', $T('jardins créés', 'gardens created')],
                    [140, '', $T('jardins entretenus sous contrat', 'gardens on maintenance plans')],
                    [12000, '', $T('arbres et arbustes plantés', 'trees and shrubs planted')],
                    [100, ' %', $T('de déchets verts valorisés', 'green waste recycled')],
                ]]),
                B::cta($theme, $cta),
            ]];

        // ─── Contrats et tarifs ─────────────────────────────────────────
        $pages[] = ['key' => 'plans', 'slug' => $u('contrats-et-tarifs', 'plans-and-pricing'), 'title' => $T('Contrats et tarifs', 'Plans and pricing'),
            'description' => $T('Contrats d’entretien de jardin Essentiel, Sérénité et Prestige, tarifs des interventions ponctuelles et de la création de jardins. Sans frais cachés.', 'Essential, Serenity and Prestige garden maintenance plans, plus pricing for one-off jobs and garden design. No hidden fees.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Contrats et tarifs', 'Plans and pricing'), 'title' => $T('Des prix clairs, en toute saison', 'Clear prices, in every season'), 'intro' => $T('Contrats mensuels sans frais de dossier, résiliables chaque année, et interventions ponctuelles sur devis.', 'Monthly plans with no setup fees, renewable yearly, and one-off jobs on quote.'),
                    'photo' => [$p.'page-tarifs', 'calendar-check', $T('Pelouse fraîchement tondue avec rayures régulières devant une maison', 'Freshly mowed lawn with neat stripes in front of a house')]]),
                B::pricing($theme, ['eyebrow' => $T('Contrats d’entretien', 'Maintenance plans'), 'title' => $T('Choisissez votre rythme', 'Choose your pace'), 'intro' => $T('Tarifs pour un jardin jusqu’à 500 m². Au-delà, nous établissons un devis après visite.', 'Prices for gardens up to 5,000 sq ft. For larger gardens, we quote after a visit.'), 'url' => $contact, 'bg' => 'white', 'items' => $contracts]),
                M::table($theme, ['eyebrow' => $T('À la demande', 'On demand'), 'title' => $T('Interventions ponctuelles', 'One-off jobs'), 'bg' => 'light', 'rows' => [
                    [$T('Prestation', 'Service'), $T('Unité', 'Unit'), $T('À partir de', 'From')],
                    [$T('Tonte et bordures', 'Mowing and edging'), $T('passage (jusqu’à 300 m²)', 'visit (up to 3,000 sq ft)'), $T('45 €', '$50')],
                    [$T('Taille de haie', 'Hedge trimming'), $T('mètre linéaire', 'linear yard'), $T('6 €', '$6')],
                    [$T('Élagage d’un arbre moyen', 'Pruning a medium tree'), $T('arbre', 'tree'), $T('180 €', '$195')],
                    [$T('Création de massif planté', 'Planted bed installation'), $T('m²', 'sq yd'), $T('55 €', '$55')],
                    [$T('Plan d’aménagement paysager', 'Landscape design plan'), $T('projet', 'project'), $T('450 €, déduits des travaux', '$490, credited toward construction')],
                ], 'note' => $T('Prix indicatifs hors taxes, évacuation des déchets verts comprise.', 'Indicative prices before tax, green waste removal included.')]),
                B::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions sur les contrats', 'Questions about plans'), 'items' => [
                    [$T('Puis-je changer de formule en cours d’année ?', 'Can I switch plans during the year?'), $T('Oui, à tout moment : le nouveau tarif s’applique dès le mois suivant.', 'Yes, at any time: the new rate applies from the following month.')],
                    [$T('Que se passe-t-il s’il pleut le jour du passage ?', 'What if it rains on visit day?'), $T('Le passage est décalé de quelques jours, sans frais ; nous vous prévenons par message.', 'The visit is moved by a few days at no charge; we let you know by message.')],
                    [$T('Le contrat est-il payé même en hiver ?', 'Do I pay for the plan in winter too?'), $T('Le montant est lissé sur douze mois : les passages d’hiver, moins nombreux, sont compensés par ceux du printemps.', 'The price is spread over twelve months: fewer winter visits balance out the busier spring.')],
                ]]),
                B::cta($theme, $cta),
            ]];

        // ─── Équipe ─────────────────────────────────────────────────────
        $pages[] = ['key' => 'team', 'slug' => $u('equipe', 'team'), 'title' => $T('Équipe', 'Team'),
            'description' => $T('L’équipe de paysagistes et de jardiniers : concepteurs, chefs de chantier et élagueurs passionnés par les jardins vivants et économes en eau.', 'Our team of landscapers and gardeners: designers, crew leads and arborists who love living, water-wise gardens.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Équipe', 'Team'), 'title' => $T('Des mains vertes, et des têtes bien faites', 'Green thumbs, sharp minds'), 'intro' => $T('Paysagistes concepteurs, jardiniers et élagueurs : une équipe formée au végétal et au respect du sol.', 'Landscape designers, gardeners and arborists: a team trained in plants and soil care.'),
                    'photo' => [$p.'page-equipe', 'users', $T('Équipe de jardiniers en tenue de travail souriant dans un jardin fleuri', 'Team of gardeners in work clothes smiling in a flowering garden')]]),
                L::statement($theme, [
                    'eyebrow' => $T('Ce qui nous anime', 'What drives us'),
                    'before' => $T('Nous ne fabriquons pas des jardins, nous les aidons à', 'We don’t manufacture gardens, we help them'),
                    'highlight' => $T('pousser', 'grow'),
                    'after' => '.',
                    'text' => $T('Un jardin réussi est un jardin qui vit sans nous : sol couvert, plantes à leur place, eau de pluie gardée sur le terrain.', 'A successful garden is one that thrives without us: covered soil, plants in the right place, rainwater kept on site.'),
                    'bg' => 'white',
                ]),
                B::team($theme, ['eyebrow' => $T('Les visages du jardin', 'The faces behind the gardens'), 'title' => $T('Ceux qui viendront chez vous', 'The people who will visit you'), 'bg' => 'light', 'items' => [
                    ['[Prénom Nom]', $T('Fondatrice, paysagiste conceptrice', 'Founder, landscape designer'), $p.'equipe-1'],
                    ['[Prénom Nom]', $T('Chef de chantier', 'Crew lead'), $p.'equipe-2'],
                    ['[Prénom Nom]', $T('Jardinier, responsable entretien', 'Gardener, maintenance lead'), $p.'equipe-3'],
                    ['[Prénom Nom]', $T('Arboriste élagueur', 'Arborist'), $p.'equipe-4'],
                ]]),
                L::overlap($theme, [
                    'photo' => [$p.'pepiniere', 'sprout', $T('Rangées de jeunes plants en pot dans une pépinière sous un ciel clair', 'Rows of young potted plants in a nursery under a clear sky')],
                    'eyebrow' => $T('Nos partenaires', 'Our partners'),
                    'title' => $T('Des plantes élevées près de chez vous', 'Plants grown close to home'),
                    'html' => '<p>'.e($T('Nous travaillons avec des pépinières locales qui cultivent des plantes déjà habituées à notre climat. Elles reprennent mieux, demandent moins d’eau et vivent plus longtemps.', 'We work with local nurseries that grow plants already used to our climate. They establish better, need less water and live longer.')).'</p>',
                    'bullets' => [$T('Jeunes plants vigoureux plutôt que gros sujets fragiles', 'Vigorous young plants rather than fragile large specimens'), $T('Espèces locales et mellifères', 'Native and pollinator-friendly species'), $T('Terreau et paillis sans tourbe', 'Peat-free compost and mulch')],
                    'reverse' => true,
                    'bg' => 'white',
                ]),
                B::cta($theme, ['title' => $T('Envie de jardiner avec nous ?', 'Want to garden with us?'), 'text' => $T('Nous recrutons chaque printemps des jardiniers et accueillons des apprentis. Candidatures spontanées bienvenues.', 'We hire gardeners every spring and welcome apprentices. Open applications welcome.'),
                    'buttons' => [[$T('Envoyer ma candidature', 'Send my application'), $contact, 'accent']]]),
            ]];

        // ─── Journal du jardin (blog) ───────────────────────────────────
        $pages[] = ['key' => 'journal', 'slug' => $u('journal-du-jardin', 'garden-journal'), 'title' => $T('Journal du jardin', 'Garden journal'),
            'description' => $T('Le journal du jardin : gestes de saison, potager, jardin sec et économies d’eau. Conseils pratiques de nos paysagistes et jardiniers.', 'The garden journal: seasonal tasks, vegetable gardening, dry gardens and saving water. Practical tips from our landscapers and gardeners.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => $T('Journal du jardin', 'Garden journal'), 'title' => $T('Carnet de saison', 'Seasonal notebook'), 'intro' => $T('Ce qu’il faut faire au jardin ce mois-ci, et pourquoi.', 'What to do in the garden this month, and why.'),
                    'photo' => [$p.'page-journal', 'book-open', $T('Carnet de jardin ouvert sur une table en bois avec sécateur et graines', 'Open garden notebook on a wooden table with pruners and seeds')]]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire l’article', 'Read the article')]),
                L::marquee($theme, ['items' => [$T('Semer', 'Sow'), $T('Planter', 'Plant'), $T('Pailler', 'Mulch'), $T('Tailler', 'Prune'), $T('Récolter', 'Harvest'), $T('Composter', 'Compost')], 'tone' => 'primary', 'separator' => 'dot', 'size' => 56]),
                B::cta($theme, $cta),
            ]];

        // ─── Contact ────────────────────────────────────────────────────
        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez votre paysagiste : visite gratuite, estimation sous une semaine, zone d’intervention et horaires. Réponse à chaque message sous 48 heures.', 'Contact your landscaper: free visit, estimate within a week, service area and hours. We reply to every message within 48 hours.'),
            'sections' => [
                L::pageTitle($theme, 'photo', ['eyebrow' => 'Contact', 'title' => $T('Parlons de votre jardin', 'Let’s talk about your garden'), 'intro' => $T('Un premier échange, une visite gratuite et une estimation sous une semaine.', 'A first conversation, a free visit and an estimate within a week.'),
                    'photo' => [$p.'page-contact', 'mail', $T('Portail en bois ouvert sur un jardin verdoyant avec une allée en gravier', 'Wooden gate opening onto a green garden with a gravel path')]]),
                B::contact($theme, [
                    'title' => $T('Écrivez-nous', 'Write to us'),
                    'intro' => $T('Quelques mots sur votre jardin et, si possible, une ou deux photos : nous vous répondons sous 48 heures.', 'A few words about your garden and, if possible, a photo or two: we reply within 48 hours.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                    ],
                    'social' => ['instagram', 'facebook', 'pinterest'],
                    'subject' => true,
                    'button' => $T('Envoyer', 'Send'),
                    'bg' => 'white',
                ]),
                L::zones($theme, [
                    'eyebrow' => $T('Zone d’intervention', 'Service area'),
                    'title' => $T('Nos jardiniers se déplacent près de chez vous', 'Our gardeners come to you'),
                    'intro' => $T('Pour l’entretien, nous regroupons les passages par secteur : moins de route, plus de temps au jardin.', 'For maintenance we group visits by area: less driving, more time in your garden.'),
                    'radius' => [25, ' km', $T('autour de notre dépôt', 'around our yard')],
                    'note' => $T('Créations au-delà sur demande.', 'Design projects farther out on request.'),
                    'zones' => ['[Ville 1]', '[Ville 2]', '[Ville 3]', '[Quartier nord]', '[Quartier sud]', '[Quartier ouest]', '[Commune voisine 1]', '[Commune voisine 2]'],
                    'bg' => 'light',
                ]),
                L::hours($theme, [
                    'photo' => [$p.'depot', 'warehouse', $T('Camionnette de jardinier chargée d’outils et de plantes devant un dépôt', 'Gardener’s van loaded with tools and plants outside a yard')],
                    'eyebrow' => $T('Horaires', 'Hours'),
                    'title' => $T('Quand nous joindre', 'When to reach us'),
                    'hours' => [
                        [$T('Lundi – vendredi', 'Monday – Friday'), $T('7 h 30 – 17 h 30', '7:30 am – 5:30 pm')],
                        [$T('Samedi', 'Saturday'), $T('8 h – 12 h, visites sur rendez-vous', '8 am – noon, visits by appointment'), true],
                        [$T('Dimanche', 'Sunday'), $T('Fermé', 'Closed')],
                    ],
                    'items' => [['phone', '+00 0 00 00 00 00', 'tel:+000000000000']],
                ]),
            ]];

        $blogData = [
            'base' => $u('journal-du-jardin', 'garden-journal'),
            'title' => $T('Journal du jardin', 'Garden journal'),
            'categories' => ['saison' => $T('Gestes de saison', 'Seasonal tasks'), 'potager' => $T('Potager', 'Vegetable garden'), 'durable' => $T('Jardin durable', 'Sustainable garden')],
            'posts' => [
                ['key' => 'haie', 'slug' => $u('planter-une-haie-variee', 'planting-a-mixed-hedge'), 'category' => 'saison', 'tags' => [$T('Automne', 'Fall')],
                    'title' => $T('Planter une haie variée à l’automne', 'Planting a mixed hedge in the fall'),
                    'excerpt' => $T('Pourquoi mélanger les essences, comment les espacer et quand planter pour une haie dense en trois ans.', 'Why mix species, how to space them and when to plant for a dense hedge in three years.'),
                    'photo' => [$p.'article-haie', 'tree-pine', $T('Jeune haie champêtre fraîchement plantée avec paillis de copeaux le long d’une clôture', 'Freshly planted young mixed hedge with wood chip mulch along a fence')],
                    'heading' => $T('Mélanger pour mieux résister', 'Mix it up to stay resilient'),
                    'body' => [
                        $T('Une haie d’une seule espèce est vulnérable : une maladie ou une sécheresse suffit à la dégarnir. En mélangeant cinq ou six essences, vous gagnez en résistance, en floraisons et en oiseaux.', 'A single-species hedge is vulnerable: one disease or drought can leave it bare. Mixing five or six species adds resilience, blooms and birds.'),
                        $T('Plantez de jeunes sujets de 60 à 80 cm, en quinconce sur deux rangs, tous les 50 cm environ.', 'Plant young specimens 2 to 3 feet tall, staggered in two rows, about 20 inches apart.'),
                        $T('L’automne est idéal : la terre est encore chaude et les pluies installent les racines avant l’été suivant.', 'Fall is ideal: the soil is still warm and the rains settle the roots before next summer.'),
                    ]],
                ['key' => 'potager', 'slug' => $u('potager-en-carres', 'raised-bed-vegetable-garden'), 'category' => 'potager', 'tags' => [$T('Débutants', 'Beginners')],
                    'title' => $T('Réussir son premier potager en carrés', 'Your first raised-bed vegetable garden'),
                    'excerpt' => $T('Taille des carrés, remplissage, associations de légumes : un potager productif sur quelques mètres carrés.', 'Bed size, filling, companion planting: a productive garden in just a few square yards.'),
                    'photo' => [$p.'article-potager', 'sprout', $T('Carré potager en bois avec salades, radis et fleurs de capucine', 'Wooden raised bed with lettuce, radishes and nasturtium flowers')],
                    'quote' => $T('« Un carré de 1,20 m de côté suffit pour récolter des salades tout l’été. »', '“A 4-foot square bed is enough to harvest salad greens all summer long.”'),
                    'body' => [
                        $T('Un carré de 1,20 m de côté se cultive sans jamais marcher sur la terre : le sol reste meuble et l’on n’a pas besoin de bêcher.', 'A 4-foot square bed can be tended without ever stepping on the soil: it stays loose and never needs digging.'),
                        $T('Remplissez-le d’un mélange de compost mûr et de terre de jardin, puis couvrez de paille ou de feuilles pour garder l’humidité.', 'Fill it with a mix of mature compost and garden soil, then cover with straw or leaves to hold moisture.'),
                        $T('Associez des légumes qui s’entraident : carottes et poireaux, tomates et basilic, salades au pied des plantes hautes.', 'Pair vegetables that help each other: carrots and leeks, tomatoes and basil, lettuce at the foot of tall plants.'),
                    ]],
                ['key' => 'eau', 'slug' => $u('jardin-econome-en-eau', 'water-wise-garden'), 'category' => 'durable', 'tags' => [$T('Été', 'Summer')],
                    'title' => $T('Cinq gestes pour un jardin économe en eau', 'Five habits for a water-wise garden'),
                    'excerpt' => $T('Paillage, arrosage au pied, récupération de pluie : diviser sa consommation d’eau sans sacrifier le jardin.', 'Mulch, root watering, rain barrels: cut your water use without sacrificing the garden.'),
                    'photo' => [$p.'article-eau', 'droplet', $T('Tuyau de goutte-à-goutte au pied de plantes paillées dans un massif', 'Drip irrigation line at the base of mulched plants in a garden bed')],
                    'heading' => $T('Garder l’eau là où elle sert', 'Keep water where it counts'),
                    'body' => [
                        $T('Un sol nu perd son eau en quelques heures. Une couche de paillis de 5 à 8 cm réduit l’évaporation de moitié et nourrit la terre en se décomposant.', 'Bare soil loses its water within hours. A 2-to-3-inch layer of mulch halves evaporation and feeds the soil as it breaks down.'),
                        $T('Arrosez tôt le matin, au pied des plantes, et plutôt abondamment une fois par semaine que peu tous les jours : les racines descendent chercher la fraîcheur.', 'Water early in the morning, at the base of the plants, deeply once a week rather than lightly every day: roots grow down to find moisture.'),
                        $T('Enfin, une cuve de récupération reliée à une gouttière fournit plusieurs milliers de litres gratuits chaque année.', 'Finally, a rain barrel connected to a downspout provides hundreds of gallons of free water every year.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blogData,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Création', 'Design'), 'url' => $design],
                    ['label' => $T('Entretien', 'Maintenance'), 'url' => $maintenance],
                    ['label' => $T('Réalisations', 'Projects'), 'url' => $projects],
                    ['label' => $T('Contrats et tarifs', 'Plans'), 'url' => $plans],
                    ['label' => $T('Équipe', 'Team'), 'url' => $team],
                    ['label' => $T('Journal', 'Journal'), 'url' => $journal],
                ],
                'cta_label' => $T('Visite gratuite', 'Free visit'),
                'cta_url' => $contact,
                'footer_text' => $T('Paysagiste créateur et jardinier : création de jardins, terrasses et bassins, entretien sous contrat, avec des plantes adaptées et une eau économisée.', 'Landscape designer and gardener: gardens, patios and ponds, maintenance plans, with well-suited plants and water-wise care.'),
                'footer_links' => [
                    ['label' => $T('Création de jardins', 'Garden design'), 'url' => $design],
                    ['label' => $T('Contrats et tarifs', 'Plans and pricing'), 'url' => $plans],
                    ['label' => $T('Journal du jardin', 'Garden journal'), 'url' => $journal],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
