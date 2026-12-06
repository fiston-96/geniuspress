<?php

/*
 * Pack « Artistes et créateurs » — blog personnel, créateur ou créatrice de contenu : 8 pages,
 * en français et en anglais. Grille d'articles « magazine », rubriques en cartes (avec leur
 * description), présentation de l'auteur et commentaires des lecteurs sous chaque article,
 * newsletter, kit média et guides gratuits en PDF.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\LayoutBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Artistes et créateurs', 'en' => 'Artists and creators'],
        'icon' => 'pencil',
        'keywords' => ['blog', 'blogueur', 'blogueuse', 'créateur', 'créatrice', 'contenu', 'influence', 'newsletter', 'écriture', 'blogger', 'creator', 'content', 'writer', 'newsletter', 'lifestyle'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $articles = $u('/articles', '/articles');
        $topics = $u('/rubriques', '/topics');
        $about = $u('/a-propos', '/about');
        $subscribe = $u('/newsletter', '/newsletter');
        $work = $u('/collaborations', '/work-with-me');
        $resources = $u('/ressources', '/resources');
        $contact = '/contact';
        $post = fn (string $fr, string $en) => $articles.'/'.$T($fr, $en);
        $cat = fn (string $fr, string $en) => $articles.$u('/categorie/', '/category/').$T($fr, $en);

        $newsletter = ['eyebrow' => $T('La lettre du dimanche', 'The Sunday letter'), 'title' => $T('Un e-mail par semaine, rien de plus', 'One email a week, nothing more'),
            'text' => $T('Le nouvel article, trois liens qui m’ont inspiré et une idée à essayer. Plus de 12 000 lecteurs, désinscription en un clic.', 'The new post, three links that inspired me and one idea to try. Over 12,000 readers, unsubscribe in one click.'),
            'button' => $T('Je m’abonne', 'Subscribe'), 'consent' => $T('Pas de spam, jamais. Votre adresse n’est jamais partagée.', 'No spam, ever. Your address is never shared.')];

        $pages = [];

        // Variante d'accueil : journal (une de magazine dense), carnet (portrait et colonne de
        // lecture), pop (titre XXL, lettre en tête, carrousel). En-têtes des pages assortis.
        $layout = $o['layout'] ?? 'journal';
        $ph = fn (array $d) => match ($layout) {
            'journal' => L::pageTitle($theme, $d, 'rule'),
            'carnet' => L::pageTitle($theme, $d, 'tint'),
            'pop' => B::pageHeader($theme, $d),
            default => B::pageHeader($theme, $d),
        };
        $portrait = ['blog-createur-portrait', 'user-round', $T('Portrait d’une personne qui écrit dans un carnet près d’une fenêtre', 'Portrait of a person writing in a notebook by a window')];
        $readers = B::testimonials($theme, ['eyebrow' => $T('Lecteurs', 'Readers'), 'title' => $T('Ils lisent la lettre du dimanche', 'They read the Sunday letter'), 'bg' => 'white', 'items' => [
            [$T('Le seul e-mail que j’ouvre dès qu’il arrive. Toujours une idée à garder.', 'The only email I open as soon as it lands. Always one idea worth keeping.'), '[Prénom Nom]', $T('Abonnée depuis 3 ans', 'Subscriber for 3 years')],
            [$T('Les recettes sont simples et vraiment bonnes. Ma famille les réclame.', 'The recipes are simple and really good. My family asks for them.'), '[Prénom Nom]', $T('Lecteur', 'Reader')],
            [$T('Ses guides de voyage m’ont fait partir seule pour la première fois.', 'Their travel guides got me traveling solo for the first time.'), '[Prénom Nom]', $T('Lectrice', 'Reader')],
        ]]);
        $home = match ($layout) {
            'carnet' => [
                L::portraitIntro($theme, [
                    'photo' => $portrait, 'hello' => $T('Bonjour, moi c’est [Prénom].', 'Hello, I’m [First name].'),
                    'title' => $T('Vivre plus simplement, créer plus souvent', 'Live more simply, create more often'),
                    'text' => $T('J’écris ici depuis 2018 sur ce qui rend la vie plus légère : partir sans trop prévoir, cuisiner avec ce qu’on a, et créer un peu chaque jour.', 'I’ve been writing here since 2018 about what makes life lighter: traveling without overplanning, cooking with what you have, and making something every day.'),
                    'buttons' => [[$T('Lire le carnet', 'Read the notebook'), $articles], [$T('Mon histoire', 'My story'), $about]],
                    'social' => ['instagram', 'pinterest', 'youtube'],
                ]),
                L::postList($theme, ['eyebrow' => $T('Dernières pages', 'Latest pages'), 'title' => $T('Dans le carnet cette semaine', 'In the notebook this week'), 'count' => 4, 'more' => $T('Lire la suite', 'Keep reading')]),
                B::quote($theme, ['text' => $T('« Écrire, c’est garder une trace de ce qui compte. »', '“Writing is keeping a record of what matters.”'), 'source' => '[Prénom]', 'bg' => 'light']),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Par où commencer ?', 'Where to start?'), 'cols' => 2]),
                C::newsletter($theme, $newsletter + ['tone' => 'light']),
            ],
            'pop' => [
                L::typeHero($theme, [
                    'eyebrow' => $T('Le blog et la lettre de [Prénom]', '[First name]’s blog and letter'),
                    'lines' => [$T('Créer.', 'Create.'), $T('Partager.', 'Share.')],
                    'text' => $T('Des idées pour voyager léger, cuisiner de saison et créer un peu chaque jour. Chaque dimanche dans votre boîte, et ici chaque semaine.', 'Ideas to travel light, cook with the seasons and make something every day. Every Sunday in your inbox, and here every week.'),
                    'buttons' => [[$T('Recevoir la lettre', 'Get the letter'), $subscribe, 'primary'], [$T('Lire le blog', 'Read the blog'), $articles, 'outline']],
                    'tone' => 'accent', 'size' => 150, 'transform' => 'uppercase',
                    'strip' => [
                        ['blog-createur-accueil', 'pencil', $T('Carnet, appareil photo et tasse de café sur une table en bois', 'Notebook, camera and a cup of coffee on a wooden table')],
                        ['blog-createur-cuisine', 'utensils', $T('Assiette colorée de légumes de saison vue de dessus', 'Colorful plate of seasonal vegetables seen from above')],
                        ['blog-createur-voyage', 'map-pin', $T('Sac à dos et carte routière sur un banc de gare', 'Backpack and road map on a station bench')],
                    ],
                ]),
                C::newsletter($theme, $newsletter + ['tone' => 'primary']),
                L::postList($theme, ['layout' => 'carousel', 'eyebrow' => $T('Nouveau', 'New'), 'title' => $T('Les derniers articles', 'Latest posts'), 'count' => 6]),
                C::marquee($theme, ['items' => [$T('Voyages', 'Travel'), $T('Cuisine de saison', 'Seasonal food'), $T('Créativité', 'Creativity'), $T('Vie simple', 'Simple living')], 'tone' => 'dark', 'rotate' => -1]),
                C::categories($theme, ['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Choisissez votre humeur', 'Pick your mood'), 'cols' => 4, 'bg' => 'light']),
                $readers,
            ],
            default => [
                L::heading($theme, ['eyebrow' => $T('Édition de la semaine', 'This week’s edition'), 'title' => $T('À la une', 'Front page'), 'link' => [$T('Tous les articles', 'All posts'), $articles], 'top' => 56, 'size' => 64, 'weight' => '400']),
                L::featured($theme, ['count' => 5]),
                L::heading($theme, ['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Lire par thème', 'Read by topic'), 'link' => [$T('Toutes les rubriques', 'All topics'), $topics], 'top' => 48, 'weight' => '400']),
                C::categories($theme, ['cols' => 4]),
                L::manifesto($theme, ['eyebrow' => $T('La ligne éditoriale', 'Our editorial line'), 'text' => $T('Des récits lents, des recettes de saison et des idées pour créer un peu chaque jour. Ni publicité, ni article sponsorisé caché.', 'Slow stories, seasonal recipes and ideas to make something every day. No ads, no hidden sponsored posts.'), 'source' => '[Prénom Nom], '.$T('rédaction', 'editor'), 'bg' => 'light', 'size' => 40]),
                C::newsletter($theme, $newsletter + ['tone' => 'dark']),
            ],
        };
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Blog personnel : voyages, cuisine, créativité et vie simple. Des récits, des guides pratiques et une lettre chaque dimanche.', 'Personal blog: travel, food, creativity and simple living. Stories, practical guides and a letter every Sunday.'),
            'sections' => $home];

        $pages[] = ['key' => 'articles', 'slug' => $u('articles', 'articles'), 'title' => $T('Articles', 'Articles'),
            'description' => $T('Tous les articles du blog : voyages, cuisine, créativité et vie simple. Lisez, commentez, partagez.', 'Every post on the blog: travel, food, creativity and simple living. Read, comment, share.'),
            'sections' => [
                $ph(['eyebrow' => $T('Le blog', 'The blog'), 'title' => $T('Tous les articles', 'All posts'), 'intro' => $T('Un nouvel article chaque semaine, et vos commentaires sous chacun.', 'A new post every week, and your comments under each one.')]),
                M::terms($theme, ['bg' => 'light', 'count' => false]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::newsletter($theme, $newsletter + ['tone' => 'light']),
            ]];

        $pages[] = ['key' => 'topics', 'slug' => $u('rubriques', 'topics'), 'title' => $T('Rubriques', 'Topics'),
            'description' => $T('Les quatre rubriques du blog et ce que vous y trouverez : récits, recettes, méthodes et idées pratiques.', 'The blog’s four topics and what you will find there: stories, recipes, methods and practical ideas.'),
            'sections' => [
                $ph(['eyebrow' => $T('Rubriques', 'Topics'), 'title' => $T('Quatre façons de lire le blog', 'Four ways to read the blog'), 'intro' => $T('Choisissez votre porte d’entrée.', 'Pick your way in.')]),
                C::categories($theme, ['cols' => 2, 'bg' => 'white']),
                B::features($theme, ['eyebrow' => $T('Les formats', 'Formats'), 'title' => $T('Ce que vous trouverez ici', 'What you will find here'), 'bg' => 'light', 'items' => [
                    ['book-open', $T('Récits', 'Stories'), $T('Des voyages racontés au jour le jour, avec les bons plans et les ratés.', 'Trips told day by day, with the good tips and the misses.'), $cat('voyages', 'travel'), $T('Lire les récits', 'Read the stories')],
                    ['utensils', $T('Recettes', 'Recipes'), $T('Des plats de saison en moins de 30 minutes, testés plusieurs fois.', 'Seasonal dishes in under 30 minutes, tested several times.'), $cat('cuisine', 'food'), $T('Voir les recettes', 'See the recipes')],
                    ['lightbulb', $T('Méthodes', 'Methods'), $T('Écrire, dessiner, photographier : des exercices pour créer chaque jour.', 'Writing, drawing, photography: exercises to create every day.'), $cat('creativite', 'creativity'), $T('Essayer', 'Try them')],
                ]]),
                B::posts($theme, ['eyebrow' => $T('À lire', 'Must-reads'), 'title' => $T('Les articles préférés des lecteurs', 'Readers’ favorite posts'), 'count' => 3, 'more' => $T('Lire', 'Read')]),
            ]];

        $pages[] = ['key' => 'about', 'slug' => $u('a-propos', 'about'), 'title' => $T('À propos', 'About'),
            'description' => $T('Qui écrit ce blog, pourquoi, et comment il est financé. L’histoire du blog depuis 2018.', 'Who writes this blog, why, and how it is funded. The blog’s story since 2018.'),
            'sections' => [
                $ph(['eyebrow' => $T('À propos', 'About'), 'title' => $T('Derrière le blog', 'Behind the blog'), 'intro' => $T('Une personne, un carnet et beaucoup de curiosité.', 'One person, one notebook and a lot of curiosity.')]),
                B::split($theme, [
                    'eyebrow' => $T('Mon histoire', 'My story'),
                    'title' => $T('Un carnet de voyage devenu blog', 'A travel journal that became a blog'),
                    'html' => '<p>'.e($T('Tout a commencé par un carnet tenu pendant un long voyage. Des amis voulaient le lire ; je l’ai mis en ligne. Six ans plus tard, des milliers de personnes lisent chaque semaine.', 'It all began with a journal kept on a long trip. Friends wanted to read it, so I put it online. Six years later, thousands of people read every week.')).'</p><p>'.e($T('Le blog est indépendant : pas de publicité intrusive, des partenariats choisis et toujours signalés.', 'The blog is independent: no intrusive ads, chosen partnerships, always disclosed.')).'</p>',
                    'photo' => ['blog-createur-histoire', 'camera', $T('Personne qui photographie un paysage de montagne au lever du soleil', 'Person photographing a mountain landscape at sunrise')],
                ]),
                B::stats($theme, ['items' => [
                    [320, '+', $T('articles publiés', 'posts published')],
                    [12000, '', $T('abonnés à la lettre', 'newsletter subscribers')],
                    [28, '', $T('pays racontés', 'countries covered')],
                    [6, $T(' ans', ' years'), $T('d’écriture', 'of writing')],
                ]]),
                M::timeline($theme, ['eyebrow' => $T('Repères', 'Milestones'), 'title' => $T('L’histoire du blog', 'The blog’s story'), 'items' => [
                    ['2018', $T('Le carnet', 'The journal'), $T('Premier article, lu par 40 personnes.', 'First post, read by 40 people.')],
                    ['2020', $T('La lettre du dimanche', 'The Sunday letter'), $T('Premier envoi à 300 abonnés.', 'First send to 300 subscribers.')],
                    ['2022', $T('Les rubriques', 'Topics'), $T('Cuisine et créativité rejoignent les voyages.', 'Food and creativity join travel.')],
                    ['2025', $T('10 000 abonnés', '10,000 subscribers'), $T('Et un premier atelier d’écriture en ligne.', 'And a first online writing workshop.')],
                ]]),
                B::quote($theme, ['text' => $T('« Écrire, c’est d’abord apprendre à regarder. »', '“Writing is first learning how to look.”'), 'source' => '[Prénom]', 'bg' => 'light']),
                B::faq($theme, ['title' => $T('Les questions qu’on me pose', 'Questions I often get'), 'items' => [
                    [$T('Comment financez-vous le blog ?', 'How do you fund the blog?'), $T('Par quelques partenariats choisis, les ateliers et le soutien de lecteurs. Chaque partenariat est indiqué dans l’article.', 'Through a few chosen partnerships, workshops and reader support. Every partnership is disclosed in the post.')],
                    [$T('Puis-je reprendre un article ?', 'Can I republish a post?'), $T('Un extrait avec un lien, oui. Pour un article entier, écrivez-moi.', 'An excerpt with a link, yes. For a full post, write to me.')],
                    [$T('Répondez-vous aux commentaires ?', 'Do you reply to comments?'), $T('Oui, à tous, en général dans la semaine. Les commentaires sont relus avant publication.', 'Yes, all of them, usually within the week. Comments are reviewed before they appear.')],
                ]]),
            ]];

        $pages[] = ['key' => 'newsletter', 'slug' => $u('newsletter', 'newsletter'), 'title' => 'Newsletter',
            'description' => $T('La lettre du dimanche : le nouvel article, trois liens inspirants et une idée à essayer. Gratuite, sans publicité.', 'The Sunday letter: the new post, three inspiring links and one idea to try. Free, no ads.'),
            'sections' => [
                $ph(['eyebrow' => 'Newsletter', 'title' => $T('La lettre du dimanche', 'The Sunday letter'), 'intro' => $T('Gratuite, sans publicité, lue en cinq minutes.', 'Free, ad-free, a five-minute read.')]),
                B::features($theme, ['cols' => 3, 'items' => [
                    ['pencil', $T('Le nouvel article', 'The new post'), $T('En avant-première, avec quelques lignes que vous ne lirez pas ailleurs.', 'Before anyone else, with a few lines you won’t read anywhere else.')],
                    ['link', $T('Trois liens', 'Three links'), $T('Un livre, un outil, une découverte : ce qui m’a inspiré cette semaine.', 'A book, a tool, a discovery: what inspired me this week.')],
                    ['sparkles', $T('Une idée à essayer', 'One idea to try'), $T('Un petit défi concret pour la semaine, à faire en dix minutes.', 'A small, concrete challenge for the week, ten minutes tops.')],
                ]]),
                C::newsletter($theme, $newsletter + ['tone' => 'dark']),
                B::faq($theme, ['title' => $T('Avant de vous abonner', 'Before you subscribe'), 'bg' => 'light', 'items' => [
                    [$T('À quelle fréquence ?', 'How often?'), $T('Une fois par semaine, le dimanche matin. Jamais plus.', 'Once a week, on Sunday morning. Never more.')],
                    [$T('Que faites-vous de mon adresse ?', 'What do you do with my address?'), $T('Elle sert uniquement à envoyer la lettre. Elle n’est jamais vendue ni partagée.', 'It is only used to send the letter. It is never sold or shared.')],
                    [$T('Comment me désinscrire ?', 'How do I unsubscribe?'), $T('Un lien en bas de chaque lettre : un clic suffit.', 'A link at the bottom of every letter: one click is enough.')],
                ]]),
            ]];

        $pages[] = ['key' => 'work', 'slug' => $u('collaborations', 'work-with-me'), 'title' => $T('Collaborations', 'Work with me'),
            'description' => $T('Marques, offices de tourisme et éditeurs : formats de collaboration, audience du blog et kit média à télécharger.', 'Brands, tourism boards and publishers: collaboration formats, blog audience and media kit to download.'),
            'sections' => [
                $ph(['eyebrow' => $T('Collaborations', 'Work with me'), 'title' => $T('Travaillons ensemble', 'Let’s work together'), 'intro' => $T('Peu de partenariats, choisis avec soin, toujours signalés aux lecteurs.', 'Few partnerships, carefully chosen, always disclosed to readers.')]),
                B::stats($theme, ['items' => [
                    [85000, '', $T('lecteurs par mois', 'monthly readers')],
                    [12000, '', $T('abonnés à la lettre', 'newsletter subscribers')],
                    [58, ' %', $T('d’ouverture de la lettre', 'newsletter open rate')],
                    [4, $T(' min', ' min'), $T('de lecture moyenne', 'average reading time')],
                ]]),
                B::pricing($theme, ['eyebrow' => $T('Formats', 'Formats'), 'title' => $T('Ce que je propose', 'What I offer'), 'url' => $contact, 'items' => [
                    [$T('Article', 'Post'), '450', $T('€', '$'), $T('/ article', '/ post'), $T('Un article complet, écrit et photographié par moi.', 'A full post, written and photographed by me.'), [$T('Rédaction et photos', 'Writing and photos'), $T('Relecture des faits par vous', 'Fact check by you'), $T('Partage sur les réseaux', 'Shared on social media'), '-'.$T('Mention dans la lettre', 'Newsletter mention')], $T('Demander', 'Inquire')],
                    [$T('Article et lettre', 'Post and letter'), '750', $T('€', '$'), $T('/ campagne', '/ campaign'), $T('L’article et une présentation dans la lettre du dimanche.', 'The post and a feature in the Sunday letter.'), [$T('Tout l’offre Article', 'Everything in Post'), $T('Mention dans la lettre', 'Newsletter mention'), $T('Statistiques à 30 jours', '30-day statistics'), $T('Photos réutilisables', 'Reusable photos')], $T('Demander', 'Inquire'), true, $T('Le plus demandé', 'Most requested')],
                    [$T('Atelier', 'Workshop'), '1200', $T('€', '$'), $T('/ demi-journée', '/ half day'), $T('Un atelier d’écriture ou de photo pour vos équipes ou vos clients.', 'A writing or photography workshop for your team or customers.'), [$T('Sur place ou en ligne', 'On site or online'), $T('Jusqu’à 15 personnes', 'Up to 15 people'), $T('Supports fournis', 'Materials provided'), $T('Programme sur mesure', 'Tailored program')], $T('Demander', 'Inquire')],
                ]]),
                C::documents($theme, ['side' => true, 'bg' => 'white', 'eyebrow' => $T('Kit média', 'Media kit'), 'title' => $T('Les chiffres et les formats', 'Figures and formats'), 'intro' => $T('Audience, lectorat et exemples de collaborations, sur une page.', 'Audience, readership and past collaborations, on one page.'), 'items' => [
                    [$T('blog-createur-kit-media-fr', 'blog-createur-media-kit-en'), $T('Kit média', 'Media kit'), $T('Audience, lectorat, formats et tarifs.', 'Audience, readership, formats and rates.'), $T('Mis à jour chaque trimestre', 'Updated every quarter'), [
                        ['h', $T('Audience', 'Audience')], ['li', $T('85 000 lecteurs par mois', '85,000 monthly readers')], ['li', $T('12 000 abonnés à la lettre (58 % d’ouverture)', '12,000 newsletter subscribers (58% open rate)')], ['li', $T('Lectorat : 25-45 ans, curieux et voyageur', 'Readership: aged 25-45, curious travelers')],
                        ['h', $T('Formats', 'Formats')], ['li', $T('Article : 450 €', 'Post: $450')], ['li', $T('Article et lettre : 750 €', 'Post and letter: $750')], ['li', $T('Atelier : 1 200 € la demi-journée', 'Workshop: $1,200 per half day')],
                        $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.'),
                    ]],
                ]]),
                B::cta($theme, ['title' => $T('Une idée de collaboration ?', 'A collaboration idea?'), 'text' => $T('Présentez votre projet en quelques lignes : je réponds à chaque demande sous une semaine.', 'Describe your project in a few lines: I answer every request within a week.'), 'buttons' => [[$T('Me contacter', 'Contact me'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'resources', 'slug' => $u('ressources', 'resources'), 'title' => $T('Ressources', 'Resources'),
            'description' => $T('Guides gratuits à télécharger et outils que j’utilise vraiment pour écrire, voyager et cuisiner.', 'Free guides to download and the tools I actually use to write, travel and cook.'),
            'sections' => [
                $ph(['eyebrow' => $T('Ressources', 'Resources'), 'title' => $T('Guides gratuits et outils', 'Free guides and tools'), 'intro' => $T('Tout ce qui m’aide au quotidien, à télécharger ou à essayer.', 'Everything that helps me every day, to download or to try.')]),
                C::documents($theme, ['eyebrow' => $T('À télécharger', 'Downloads'), 'title' => $T('Guides gratuits', 'Free guides'), 'layout' => 'grid', 'cols' => 3, 'button' => $T('Télécharger', 'Download'), 'items' => [
                    [$T('blog-createur-guide-ecrire-fr', 'blog-createur-guide-writing-en'), $T('Écrire chaque semaine', 'Write every week'), $T('La méthode en 5 étapes pour tenir un rythme.', 'The 5-step method to keep a rhythm.'), $T('12 pages', '12 pages'), [
                        ['h', $T('Les 5 étapes', 'The 5 steps')], ['li', $T('Noter toutes les idées au même endroit', 'Write every idea down in one place')], ['li', $T('Choisir un jour fixe', 'Pick a fixed day')], ['li', $T('Écrire mal d’abord, corriger ensuite', 'Write badly first, edit later')], ['li', $T('Publier avant d’être prêt', 'Publish before you feel ready')], ['li', $T('Relire ses anciens textes', 'Reread your old pieces')],
                    ]],
                    [$T('blog-createur-liste-voyage-fr', 'blog-createur-travel-list-en'), $T('Voyager léger', 'Travel light'), $T('La liste pour partir deux semaines avec un sac de cabine.', 'The list to travel for two weeks with a carry-on.'), $T('1 page', '1 page'), [
                        ['h', $T('Dans le sac', 'In the bag')], ['li', $T('3 hauts, 2 bas, 1 veste', '3 tops, 2 bottoms, 1 jacket')], ['li', $T('Trousse de toilette en format voyage', 'Travel-size toiletries')], ['li', $T('Carnet, stylo, chargeur', 'Notebook, pen, charger')], ['li', $T('Copie des documents en ligne', 'Copies of documents online')],
                    ]],
                    [$T('blog-createur-calendrier-fr', 'blog-createur-calendar-en'), $T('Calendrier éditorial', 'Editorial calendar'), $T('Le modèle que j’utilise pour planifier un trimestre.', 'The template I use to plan a quarter.'), $T('2 pages', '2 pages'), [
                        ['h', $T('Un trimestre en 13 semaines', 'A quarter in 13 weeks')], $T('Une ligne par semaine : sujet, rubrique, photo à prévoir, date de la lettre.', 'One row per week: topic, category, photo to plan, letter date.'), $T('Gardez deux semaines libres pour l’imprévu.', 'Keep two weeks free for the unexpected.'),
                    ]],
                ]]),
                B::features($theme, ['eyebrow' => $T('Ma boîte à outils', 'My toolbox'), 'title' => $T('Les outils que j’utilise vraiment', 'The tools I actually use'), 'intro' => $T('Aucun lien affilié : seulement ce qui me sert chaque semaine.', 'No affiliate links: only what I use every week.'), 'cols' => 4, 'bg' => 'white', 'items' => [
                    ['notebook-pen', $T('Un carnet papier', 'A paper notebook'), $T('Pour les idées, toujours dans la poche.', 'For ideas, always in my pocket.')],
                    ['camera', $T('Un appareil compact', 'A compact camera'), $T('Léger, discret, suffisant pour le blog.', 'Light, discreet, enough for the blog.')],
                    ['laptop', $T('Un ordinateur léger', 'A light laptop'), $T('Pour écrire en voyage, sur batterie.', 'For writing on the road, on battery.')],
                    ['calendar-check', $T('Un agenda partagé', 'A shared calendar'), $T('Le calendrier éditorial, rempli chaque lundi.', 'The editorial calendar, filled every Monday.')],
                ]]),
                C::newsletter($theme, $newsletter + ['tone' => 'primary']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Une question, une suggestion d’article, une collaboration ? Écrivez-moi : je lis tous les messages.', 'A question, a post idea, a collaboration? Write to me: I read every message.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Écrivez-moi', 'Write to me'), 'intro' => $T('Je lis tout, et je réponds dès que possible.', 'I read everything and reply as soon as I can.')]),
                B::features($theme, ['cols' => 3, 'items' => [
                    ['message-circle', $T('Une question', 'A question'), $T('Sur un article, une recette ou un voyage : les meilleures deviennent des articles.', 'About a post, a recipe or a trip: the best ones become posts.')],
                    ['handshake', $T('Une collaboration', 'A collaboration'), $T('Marques, éditeurs, offices de tourisme : voyez d’abord les formats.', 'Brands, publishers, tourism boards: see the formats first.'), $work, $T('Les formats', 'Formats')],
                    ['mail', $T('La lettre', 'The letter'), $T('Un souci avec la lettre du dimanche ? Dites-le-moi.', 'An issue with the Sunday letter? Let me know.'), $subscribe, 'Newsletter'],
                ]]),
                B::contact($theme, [
                    'title' => $T('Me joindre', 'Reach me'), 'intro' => $T('Réponse sous une semaine, souvent plus vite.', 'Reply within a week, often sooner.'),
                    'items' => [
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['map-pin', $T('[Ville], [Pays]', '[City], [Country]')],
                        ['clock', $T('Nouvel article chaque jeudi', 'New post every Thursday')],
                    ],
                    'social' => ['instagram', 'pinterest', 'youtube', 'tiktok'],
                    'subject' => true,
                ]),
            ]];

        $blog = [
            'base' => $u('articles', 'articles'),
            'title' => $T('Articles', 'Articles'),
            'layout' => ['share' => true, 'terms' => true, 'author' => true, 'comments' => true],
            'interval' => 7,
            'categories' => [
                'voyages' => [$T('Voyages', 'Travel'), $T('Récits au jour le jour, itinéraires et conseils pour partir léger.', 'Day-by-day stories, itineraries and tips to travel light.')],
                'cuisine' => [$T('Cuisine', 'Food'), $T('Recettes de saison en moins de 30 minutes, testées et approuvées.', 'Seasonal recipes in under 30 minutes, tested and approved.')],
                'creativite' => [$T('Créativité', 'Creativity'), $T('Écrire, dessiner, photographier : méthodes et exercices.', 'Writing, drawing, photography: methods and exercises.')],
                'vie-simple' => [$T('Vie simple', 'Simple living'), $T('Moins de choses, plus de temps : idées concrètes pour le quotidien.', 'Fewer things, more time: concrete ideas for everyday life.')],
            ],
            'posts' => [
                ['key' => 'carnet', 'slug' => $u('dix-jours-sur-la-cote-avec-un-sac-a-dos', 'ten-days-on-the-coast-with-a-backpack'), 'category' => 'voyages', 'tags' => [$T('Itinéraire', 'Itinerary'), $T('Voyage léger', 'Light travel')],
                    'title' => $T('Dix jours sur la côte avec un sac à dos', 'Ten days on the coast with a backpack'),
                    'excerpt' => $T('Bus locaux, petites pensions et marchés du matin : l’itinéraire complet, avec le budget jour par jour.', 'Local buses, small guesthouses and morning markets: the full itinerary, with a day-by-day budget.'),
                    'photo' => ['blog-createur-article-cote', 'waves', $T('Sentier côtier au-dessus d’une plage au coucher du soleil', 'Coastal path above a beach at sunset')],
                    'heading' => $T('L’itinéraire', 'The itinerary'),
                    'quote' => $T('« Le meilleur souvenir du voyage n’était prévu dans aucun guide. »', '“The best memory of the trip wasn’t in any guidebook.”'),
                    'body' => [
                        $T('Partir dix jours sans réserver à l’avance, c’était le défi. Un sac de cabine, une carte et l’envie de marcher.', 'Leaving for ten days without booking ahead was the challenge. A carry-on, a map and a wish to walk.'),
                        $T('Jour après jour, je raconte les étapes, les rencontres et ce que j’aurais fait autrement. Le budget détaillé est en bas de l’article.', 'Day by day, I share the stops, the people I met and what I would do differently. The detailed budget is at the end.'),
                        $T('Et vous, quelle est votre plus belle étape improvisée ? Dites-le-moi en commentaire.', 'What about you, what was your best improvised stop? Tell me in the comments.'),
                    ]],
                ['key' => 'soupe', 'slug' => $u('trois-soupes-de-saison-en-vingt-minutes', 'three-seasonal-soups-in-twenty-minutes'), 'category' => 'cuisine', 'tags' => [$T('Recette', 'Recipe'), $T('Saison', 'Seasonal')],
                    'title' => $T('Trois soupes de saison en vingt minutes', 'Three seasonal soups in twenty minutes'),
                    'excerpt' => $T('Une base, trois variantes, et de quoi tenir toute la semaine. Les recettes que je refais le plus.', 'One base, three variations, and enough for the whole week. The recipes I make most often.'),
                    'photo' => ['blog-createur-article-soupe', 'utensils', $T('Bols de soupe colorée sur une table de cuisine', 'Bowls of colorful soup on a kitchen table')],
                    'body' => [
                        $T('Une casserole, des légumes de saison et vingt minutes : voilà tout ce qu’il faut.', 'One pot, seasonal vegetables and twenty minutes: that’s all it takes.'),
                        $T('La base reste la même ; les épices et la garniture changent tout. Je vous donne les trois versions préférées à la maison.', 'The base stays the same; spices and toppings change everything. Here are the three versions we love most at home.'),
                        $T('Astuce : doublez les quantités et congelez en portions.', 'Tip: double the quantities and freeze in portions.'),
                    ]],
                ['key' => 'ecrire', 'slug' => $u('ecrire-dix-minutes-par-jour', 'writing-ten-minutes-a-day'), 'category' => 'creativite', 'tags' => [$T('Écriture', 'Writing'), $T('Habitude', 'Habit')],
                    'title' => $T('Écrire dix minutes par jour pendant un mois', 'Writing ten minutes a day for a month'),
                    'excerpt' => $T('Ce que l’expérience m’a appris, les consignes que j’ai utilisées et celles que j’ai abandonnées.', 'What the experiment taught me, the prompts I used and the ones I dropped.'),
                    'photo' => ['blog-createur-article-ecrire', 'notebook-pen', $T('Main qui écrit dans un carnet à côté d’une tasse de thé', 'Hand writing in a notebook next to a cup of tea')],
                    'body' => [
                        $T('Dix minutes, chaque matin, sans relire. Le principe est simple ; s’y tenir l’est beaucoup moins.', 'Ten minutes, every morning, no rereading. The rule is simple; sticking to it is much harder.'),
                        $T('Au bout de trente jours : 47 pages, deux idées d’articles et une habitude qui tient toujours.', 'After thirty days: 47 pages, two post ideas and a habit that still holds.'),
                        $T('Les consignes sont dans le guide gratuit « Écrire chaque semaine ».', 'The prompts are in the free guide “Write every week”.'),
                    ]],
                ['key' => 'tri', 'slug' => $u('vider-un-placard-par-semaine', 'clearing-one-cupboard-a-week'), 'category' => 'vie-simple', 'tags' => [$T('Maison', 'Home')],
                    'title' => $T('Vider un placard par semaine', 'Clearing one cupboard a week'),
                    'excerpt' => $T('La méthode douce pour désencombrer sans y passer un week-end entier.', 'The gentle way to declutter without spending a whole weekend on it.'),
                    'photo' => ['blog-createur-article-placard', 'house', $T('Étagères bien rangées avec des bocaux et des livres', 'Tidy shelves with jars and books')],
                    'body' => [
                        $T('Plutôt qu’un grand tri épuisant, un seul placard par semaine. Trente minutes, pas plus.', 'Instead of one exhausting big clear-out, a single cupboard a week. Thirty minutes, no more.'),
                        $T('Trois boîtes : garder, donner, recycler. Ce qui n’a pas servi depuis un an part sans regret.', 'Three boxes: keep, give, recycle. What hasn’t been used in a year goes without regret.'),
                        $T('En trois mois, la maison respire. Et vous, par où commenceriez-vous ?', 'In three months, the house can breathe. Where would you start?'),
                    ]],
                ['key' => 'photo', 'slug' => $u('photographier-avec-son-telephone', 'taking-better-phone-photos'), 'category' => 'creativite', 'tags' => ['Photo'],
                    'title' => $T('Mieux photographier avec son téléphone', 'Taking better photos with your phone'),
                    'excerpt' => $T('Lumière, cadrage, patience : cinq réglages simples qui changent vraiment les photos.', 'Light, framing, patience: five simple habits that really change your photos.'),
                    'photo' => ['blog-createur-article-photo', 'camera', $T('Téléphone qui photographie une rue ensoleillée', 'Phone taking a photo of a sunny street')],
                    'body' => [
                        $T('Toutes les photos du blog sont prises au téléphone. Pas besoin de matériel coûteux pour de belles images.', 'Every photo on the blog is taken with a phone. You don’t need expensive gear for beautiful pictures.'),
                        $T('Chercher la lumière, nettoyer l’objectif, baisser l’exposition, cadrer moins large, attendre le bon moment : cinq habitudes à prendre.', 'Look for light, clean the lens, lower the exposure, frame tighter, wait for the right moment: five habits to build.'),
                        $T('Partagez vos essais en commentaire !', 'Share your attempts in the comments!'),
                    ]],
                ['key' => 'marche', 'slug' => $u('le-marche-du-samedi-matin', 'the-saturday-morning-market'), 'category' => 'cuisine', 'tags' => [$T('Marché', 'Market'), $T('Saison', 'Seasonal')],
                    'title' => $T('Le marché du samedi matin', 'The Saturday morning market'),
                    'excerpt' => $T('Comment je fais les courses de la semaine en une heure, et ce que je cuisine ensuite.', 'How I shop for the week in an hour, and what I cook afterward.'),
                    'photo' => ['blog-createur-article-marche', 'shopping-bag', $T('Étals de fruits et légumes sur un marché en plein air', 'Fruit and vegetable stalls at an open-air market')],
                    'body' => [
                        $T('Le samedi matin, une liste courte et un panier : c’est le rendez-vous de la semaine.', 'Saturday morning, a short list and a basket: the weekly ritual.'),
                        $T('J’achète ce qui est de saison, puis j’improvise : une soupe, une tarte, une salade composée.', 'I buy what’s in season, then improvise: a soup, a tart, a big salad.'),
                        $T('Mes recettes de la semaine sont dans la rubrique Cuisine.', 'This week’s recipes are in the Food section.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Articles', 'Articles'), 'url' => $articles],
                    ['label' => $T('Rubriques', 'Topics'), 'url' => $topics],
                    ['label' => $T('À propos', 'About'), 'url' => $about],
                    ['label' => $T('Ressources', 'Resources'), 'url' => $resources],
                    ['label' => $T('Collaborations', 'Work with me'), 'url' => $work],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('S’abonner', 'Subscribe'),
                'cta_url' => $subscribe,
                'announcement' => [$T('Gratuit', 'Free'), $T('Le guide « Écrire chaque semaine » est disponible.', 'The “Write every week” guide is available.'), $T('Télécharger', 'Download'), $resources],
                'footer_text' => $T('Un blog indépendant sur les voyages, la cuisine, la créativité et la vie simple. Nouvel article chaque jeudi.', 'An independent blog about travel, food, creativity and simple living. New post every Thursday.'),
                'footer_links' => [
                    ['label' => $T('Tous les articles', 'All posts'), 'url' => $articles],
                    ['label' => 'Newsletter', 'url' => $subscribe],
                    ['label' => $T('Ressources gratuites', 'Free resources'), 'url' => $resources],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
