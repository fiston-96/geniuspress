<?php

/*
 * Pack « Artistes et créateurs » — musicien, groupe ou artiste : 8 pages, en français et en anglais.
 * Lecteur audio (extraits de démonstration fabriqués à la construction, à remplacer), agenda
 * des concerts, galerie filtrable, animation Lottie, dossier de presse en PDF, newsletter des fans.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\LayoutBlocks as L;
use App\Templates\MediaBlocks as M;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Artistes et créateurs', 'en' => 'Artists and creators'],
        'icon' => 'music',
        'keywords' => ['musicien', 'musique', 'artiste', 'groupe', 'chanteur', 'chanteuse', 'concert', 'album', 'tournée', 'créateur', 'musician', 'music', 'band', 'singer', 'artist', 'tour', 'album', 'creator'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en; // adresses des pages
        $music = $u('/musique', '/music');
        $tour = $u('/concerts', '/tour');
        $bio = $u('/biographie', '/bio');
        $gallery = $u('/galerie', '/gallery');
        $press = $u('/presse', '/press');
        $news = $u('/actualites', '/news');
        $contact = '/contact';
        $post = fn (string $fr, string $en) => $news.'/'.$T($fr, $en);

        $platforms = [
            ['spotify', 'Spotify', 'https://open.spotify.com/'], ['youtube', 'YouTube', 'https://www.youtube.com/'], ['soundcloud', 'SoundCloud', 'https://soundcloud.com/'],
            ['instagram', 'Instagram'], ['tiktok', 'TikTok'], ['facebook', 'Facebook'],
        ];
        $album = [
            'cover' => ['musicien-pochette', 'music', $T('Pochette d’album : portrait d’une chanteuse dans une lumière bleutée', 'Album cover: portrait of a singer in bluish light')],
            'tracks' => [
                [$T('Lumières de la ville', 'City Lights'), $T('Single · 3:42', 'Single · 3:42'), 'musicien-titre-1', 'groove'],
                [$T('Après la pluie', 'After the Rain'), $T('Album « Horizons » · 4:15', '“Horizons” album · 4:15'), 'musicien-titre-2', 'ballade'],
                [$T('Danse jusqu’au matin', 'Dance Till Morning'), $T('Album « Horizons » · 3:28', '“Horizons” album · 3:28'), 'musicien-titre-3', 'soleil'],
            ],
        ];
        $dates = [
            ['14', $T('mars', 'Mar'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Salle de concert] · 20 h 30', '[Concert hall] · 8:30 pm'), $T('Billets', 'Tickets'), $contact],
            ['22', $T('mars', 'Mar'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Festival] · scène principale', '[Festival] · main stage'), $T('Billets', 'Tickets'), $contact],
            ['05', $T('avr.', 'Apr'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Club] · 21 h', '[Club] · 9 pm'), $T('Complet', 'Sold out'), $contact, true],
            ['18', $T('avr.', 'Apr'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Théâtre] · concert acoustique', '[Theater] · acoustic show'), $T('Billets', 'Tickets'), $contact],
        ];
        $more = [
            ['09', $T('mai', 'May'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Salle de concert] · 20 h', '[Concert hall] · 8 pm'), $T('Billets', 'Tickets'), $contact],
            ['24', $T('mai', 'May'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Festival d’été] · plein air', '[Summer festival] · open air'), $T('Billets', 'Tickets'), $contact],
            ['13', $T('juin', 'Jun'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Salle de concert] · date ajoutée', '[Concert hall] · new date'), $T('Billets', 'Tickets'), $contact],
            ['28', $T('juin', 'Jun'), $T('[Ville], [Pays]', '[City], [Country]'), $T('[Fête de la musique] · gratuit', '[Street music day] · free'), $T('Infos', 'Info'), $contact, true],
        ];
        $newsletter = ['eyebrow' => $T('Liste des fans', 'Fan list'), 'title' => $T('Les dates et les inédits en premier', 'Tour dates and unreleased tracks first'),
            'text' => $T('Une lettre par mois, pas plus : nouvelles chansons, concerts près de chez vous et prévente des billets.', 'One letter a month, no more: new songs, shows near you and ticket presales.'),
            'button' => $T('Je m’inscris', 'Sign me up'), 'consent' => $T('Désinscription en un clic, à tout moment.', 'Unsubscribe in one click, any time.'), 'tone' => 'dark'];
        $cta = ['title' => $T('Un concert, un festival, une collaboration ?', 'A show, a festival, a collaboration?'), 'text' => $T('Programmateurs, salles et marques : notre équipe vous répond sous 48 heures.', 'Promoters, venues and brands: our team replies within 48 hours.'),
            'buttons' => [[$T('Contacter le booking', 'Contact booking'), $contact, 'accent'], [$T('Dossier de presse', 'Press kit'), $press, 'outline-light']]];

        $pages = [];

        // Variante d'accueil : scene (plein écran, titre géant), studio (titre typographique, sortie
        // à venir), acoustique (accueil scindé éditorial). En-têtes des pages intérieures assortis.
        $layout = $o['layout'] ?? 'scene';
        $ph = fn (array $d) => match ($layout) {
            'scene' => L::pageTitle($theme, $d, 'giant'),
            'studio' => L::pageTitle($theme, $d, 'rule'),
            'acoustique' => L::pageTitle($theme, $d, 'tint'),
            default => $ph($d),
        };
        $photo = ['musicien-accueil', 'mic', $T('Chanteuse sur scène sous des projecteurs colorés, public en contre-jour', 'Singer on stage under colored spotlights, crowd in silhouette')];
        $listen = C::audio($theme, $album + ['eyebrow' => $T('À écouter', 'Listen'), 'title' => $T('Horizons, le nouvel album', 'Horizons, the new album'), 'intro' => $T('Douze titres enregistrés en live, entre soul, pop et rythmes d’ailleurs. Trois extraits pour commencer.', 'Twelve tracks recorded live, between soul, pop and rhythms from elsewhere. Three to start with.')]);
        $stage = [
            ['musicien-scene-1', 'mic', $T('Le groupe sur scène devant un public enthousiaste', 'The band on stage in front of an excited crowd')],
            ['musicien-studio-1', 'headphones', $T('Enregistrement en studio, casque et micro', 'Recording in the studio, headphones and microphone')],
            ['musicien-coulisses-1', 'music', $T('Guitares rangées en coulisses avant le concert', 'Guitars lined up backstage before the show')],
        ];
        $home = match ($layout) {
            'studio' => [
                C::particles(L::typeHero($theme, [
                    'eyebrow' => $T('Nouvel album · sortie le 21 juin', 'New album · out June 21'),
                    'lines' => ['Horizons', $T('bientôt.', 'soon.')],
                    'text' => $T('Douze titres entre électro, soul et rythmes d’ailleurs. Préenregistrez l’album et recevez le premier single avant tout le monde.', 'Twelve tracks between electro, soul and rhythms from elsewhere. Pre-save the album and get the first single before anyone else.'),
                    'buttons' => [[$T('Préenregistrer l’album', 'Pre-save the album'), $music], [$T('Écouter le single', 'Play the single'), $music]],
                    'tone' => 'dark', 'size' => 160,
                ]), 'links', 'global:accent', 60),
                L::countdown($theme, ['eyebrow' => $T('Sortie de l’album', 'Album release'), 'title' => $T('Plus que quelques jours', 'Just a few days left'), 'date' => '2027-06-21T00:00',
                    'labels' => [$T('jours', 'days'), $T('heures', 'hours'), $T('minutes', 'minutes'), $T('secondes', 'seconds')], 'expired' => $T('L’album est disponible partout.', 'The album is out everywhere.')]),
                C::marquee($theme, ['items' => [$T('Single disponible', 'Single out now'), $T('Clip en ligne', 'New video online'), $T('Tournée des clubs', 'Club tour'), $T('Préenregistrez l’album', 'Pre-save the album')], 'tone' => 'light', 'outline' => true, 'direction' => 'right', 'rotate' => -1]),
                $listen,
                C::lottie($theme, [
                    'animation' => ['musicien-egaliseur', 'equalizer', $T('Barres d’égaliseur qui bougent au rythme de la musique', 'Equalizer bars moving to the music')],
                    'eyebrow' => 'Live', 'title' => $T('Un set entre DJ et groupe', 'A set between DJ and live band'),
                    'html' => '<p>'.e($T('Machines, voix et percussions en direct : chaque date est un mix unique, pensé pour les clubs comme pour les festivals.', 'Machines, vocals and live percussion: every date is a unique mix, built for clubs and festivals alike.')).'</p>',
                    'bullets' => [$T('Set de 60 à 120 minutes', '60 to 120-minute set'), $T('Fiche technique disponible', 'Technical rider available'), $T('Version club ou scène', 'Club or stage version')],
                    'buttons' => [[$T('Réserver une date', 'Book a date'), $contact]],
                    'bg' => 'dark',
                ]),
                C::tour($theme, ['eyebrow' => $T('En tournée', 'On tour'), 'title' => $T('Prochaines dates', 'Upcoming dates'), 'items' => array_slice($dates, 0, 3)]),
                C::newsletter($theme, $newsletter + ['tone' => 'primary']),
            ],
            'acoustique' => [
                L::splitTall($theme, [
                    'eyebrow' => $T('Nouvel album « Horizons »', 'New album “Horizons”'),
                    'title' => $T('Des chansons pour la route et pour la nuit', 'Songs for the road and for the night'),
                    'text' => $T('Une voix, une guitare, et des histoires écrites entre deux trains. Le nouvel album est sorti : douze chansons à écouter au calme.', 'One voice, one guitar, and stories written between two trains. The new album is out: twelve songs to listen to quietly.'),
                    'buttons' => [[$T('Écouter', 'Listen'), $music], [$T('Concerts', 'Shows'), $tour]],
                    'photo' => ['musicien-portrait', 'mic', $T('Portrait d’une chanteuse avec sa guitare acoustique, lumière naturelle', 'Portrait of a singer with her acoustic guitar, natural light')],
                    'tone' => 'light', 'italic' => true, 'weight' => '500', 'size' => 66, 'position' => 'top',
                ]),
                B::quote($theme, ['text' => $T('« Une voix qui prend le temps, des chansons qui restent longtemps. »', '“A voice that takes its time, songs that stay with you.”'), 'source' => $T('[Nom du média], critique de l’album', '[Media name], album review')]),
                $listen,
                C::gallery($theme, ['eyebrow' => $T('Carnet de route', 'Road diary'), 'title' => $T('Entre deux concerts', 'Between two shows'), 'layout' => 'masonry', 'cols' => 3, 'captions' => true, 'photos' => [
                    $stage[0], $stage[2],
                    ['musicien-route-1', 'map-pin', $T('Route de campagne au coucher du soleil depuis le van de tournée', 'Country road at sunset seen from the tour van')],
                    $stage[1],
                    ['musicien-public-1', 'users', $T('Public assis lors d’un concert acoustique intimiste', 'Seated audience at an intimate acoustic show')],
                ]]),
                C::tour($theme, ['eyebrow' => $T('En tournée', 'On tour'), 'title' => $T('Prochains concerts', 'Upcoming shows'), 'items' => array_slice($dates, 0, 4), 'bg' => 'light']),
                C::newsletter($theme, $newsletter + ['tone' => 'light']),
            ],
            default => [
                L::fullBleed($theme, [
                    'eyebrow' => $T('Nouvel album « Horizons »', 'New album “Horizons”'),
                    'title' => $T('Horizons', 'Horizons'),
                    'text' => $T('Une voix, une guitare et un groupe qui fait danser les salles. Écoutez le nouvel album et retrouvez-nous en tournée.', 'One voice, one guitar and a band that gets venues dancing. Listen to the new album and catch us on tour.'),
                    'buttons' => [[$T('Écouter l’album', 'Listen to the album'), $music], [$T('Dates de concert', 'Tour dates'), $tour]],
                    'meta' => $T('Tournée 2027 · 24 dates · billets en vente', '2027 tour · 24 dates · tickets on sale'),
                    'photo' => $photo, 'size' => 170, 'overlay' => 50,
                ]),
                C::marquee($theme, ['items' => [$T('Nouvel album disponible', 'New album out now'), $T('Tournée en cours', 'On tour now'), $T('Concerts acoustiques', 'Acoustic shows'), $T('Clip en ligne', 'New video online')], 'tone' => 'accent']),
                L::dates($theme, ['eyebrow' => $T('En tournée', 'On tour'), 'title' => $T('Prochains concerts', 'Upcoming shows'), 'items' => $dates, 'link' => [$T('Toutes les dates', 'All dates'), $tour], 'bg' => 'dark']),
                $listen,
                C::gallery($theme, ['eyebrow' => $T('Galerie', 'Gallery'), 'title' => $T('Sur scène et en studio', 'On stage and in the studio'), 'layout' => 'grid', 'photos' => $stage]),
                C::newsletter($theme, $newsletter),
            ],
        };
        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Site officiel : nouvel album, extraits à écouter, dates de concert, galerie, actualités et contact pour le booking.', 'Official website: new album, tracks to listen to, tour dates, gallery, news and booking contact.'),
            'sections' => $home];

        $pages[] = ['key' => 'music', 'slug' => $u('musique', 'music'), 'title' => $T('Musique', 'Music'),
            'description' => $T('Discographie complète : albums, singles et extraits à écouter. Disponible sur toutes les plateformes de streaming.', 'Full discography: albums, singles and tracks to listen to. Available on every streaming platform.'),
            'sections' => [
                $ph(['eyebrow' => $T('Musique', 'Music'), 'title' => $T('Discographie', 'Discography'), 'intro' => $T('Trois albums, une dizaine de singles et beaucoup de scène.', 'Three albums, a dozen singles and plenty of stage time.')]),
                C::audio($theme, $album + ['eyebrow' => $T('Dernière sortie', 'Latest release'), 'title' => $T('Horizons', 'Horizons'), 'intro' => $T('Sorti cette année · 12 titres · produit par [Prénom Nom].', 'Out this year · 12 tracks · produced by [First Last].'), 'bg' => 'white']),
                B::cards($theme, ['eyebrow' => $T('Albums', 'Albums'), 'title' => $T('Tous les albums', 'All albums'), 'bg' => 'light', 'items' => [
                    ['musicien-album-1', 'music', $T('Horizons (album)', 'Horizons (album)'), $T('12 titres. Le plus personnel : écrit sur la route, enregistré en live.', '12 tracks. The most personal one: written on the road, recorded live.')],
                    ['musicien-album-2', 'music', $T('Nuits blanches (album)', 'Sleepless Nights (album)'), $T('10 titres. Des chansons de fin de soirée, entre soul et électro.', '10 tracks. Late-night songs, between soul and electronica.')],
                    ['musicien-album-3', 'music', $T('Premières lignes (EP)', 'First Lines (EP)'), $T('5 titres. Là où tout a commencé, guitare et voix.', '5 tracks. Where it all began, guitar and voice.')],
                ]]),
                M::platforms($theme, ['title' => $T('Écoutez sur votre plateforme préférée', 'Listen on your favorite platform'), 'items' => $platforms, 'bg' => 'white']),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'tour', 'slug' => $u('concerts', 'tour'), 'title' => $T('Concerts', 'Tour'),
            'description' => $T('Toutes les dates de la tournée, billetterie et informations pratiques. Organisez un concert ou un festival avec nous.', 'Every tour date, tickets and practical information. Book us for a show or a festival.'),
            'sections' => [
                $ph(['eyebrow' => $T('Tournée', 'Tour'), 'title' => $T('Venez nous voir en concert', 'Come see us live'), 'intro' => $T('Nouvelles dates ajoutées chaque mois : inscrivez-vous à la liste des fans pour la prévente.', 'New dates added every month: join the fan list for presales.')]),
                C::tour($theme, ['items' => array_merge($dates, $more)]),
                B::split($theme, [
                    'eyebrow' => $T('Programmateurs', 'Promoters'),
                    'title' => $T('Accueillir le concert chez vous', 'Bring the show to your venue'),
                    'html' => '<p>'.e($T('Salle, festival, entreprise ou événement privé : nous jouons en formule groupe (5 musiciens) ou acoustique (duo). La fiche technique et le dossier de presse sont à télécharger.', 'Venue, festival, company or private event: we play as a full band (5 musicians) or acoustic duo. The technical rider and press kit are available to download.')).'</p>',
                    'bullets' => [$T('Formule groupe : 1 h 30', 'Full band: 90 minutes'), $T('Formule acoustique : 1 h', 'Acoustic: 60 minutes'), $T('Ateliers d’écriture possibles', 'Songwriting workshops available')],
                    'buttons' => [[$T('Demander une date', 'Request a date'), $contact], [$T('Fiche technique', 'Technical rider'), $press]],
                    'photo' => ['musicien-scene-2', 'mic', $T('Bassiste et batteur pendant un concert en plein air', 'Bassist and drummer during an open-air concert')],
                    'bg' => 'light',
                ]),
                B::faq($theme, ['title' => $T('Billets et concerts', 'Tickets and shows'), 'items' => [
                    [$T('Où acheter les billets ?', 'Where can I buy tickets?'), $T('Chaque date renvoie vers la billetterie officielle de la salle ou du festival. Méfiez-vous des reventes non autorisées.', 'Each date links to the venue’s or festival’s official box office. Beware of unauthorized resale.')],
                    [$T('Les concerts sont-ils accessibles aux enfants ?', 'Are shows suitable for children?'), $T('Oui, accompagnés d’un adulte. Pensez aux protections auditives pour les plus jeunes.', 'Yes, with an adult. Bring ear protection for young children.')],
                    [$T('Peut-on vous rencontrer après le concert ?', 'Can we meet you after the show?'), $T('Nous passons au stand de disques après chaque concert, avec plaisir.', 'We stop by the merch stand after every show, with pleasure.')],
                ]]),
            ]];

        $pages[] = ['key' => 'bio', 'slug' => $u('biographie', 'bio'), 'title' => $T('Biographie', 'Bio'),
            'description' => $T('L’histoire du projet, des premières scènes au nouvel album : parcours, musiciens et dates clés.', 'The story of the project, from first gigs to the new album: journey, musicians and milestones.'),
            'sections' => [
                $ph(['eyebrow' => $T('Biographie', 'Bio'), 'title' => $T('De la rue aux grandes scènes', 'From street corners to big stages'), 'intro' => $T('Dix ans de chansons, de route et de rencontres.', 'Ten years of songs, roads and encounters.')]),
                B::split($theme, [
                    'eyebrow' => $T('L’histoire', 'The story'),
                    'title' => $T('Tout a commencé avec une guitare d’occasion', 'It all started with a second-hand guitar'),
                    'html' => '<p>'.e($T('Premiers concerts dans les cafés, premières chansons écrites dans le bus : le projet est né d’une envie simple, partager des histoires en musique.', 'First gigs in cafés, first songs written on the bus: the project was born from a simple wish, to share stories through music.')).'</p><p>'.e($T('Trois albums plus tard, le groupe a joué dans une quinzaine de pays et garde la même règle : chaque concert doit être une fête.', 'Three albums later, the band has played in some fifteen countries and keeps the same rule: every show must be a celebration.')).'</p>',
                    'photo' => ['musicien-portrait', 'user-round', $T('Portrait de l’artiste avec sa guitare dans un studio', 'Portrait of the artist with a guitar in a studio')],
                ]),
                B::stats($theme, ['items' => [
                    [3, '', $T('albums', 'albums')],
                    [150, '+', $T('concerts', 'shows')],
                    [15, '', $T('pays visités', 'countries')],
                    [8, ' M', $T('écoutes en streaming', 'streams')],
                ]]),
                M::timeline($theme, ['eyebrow' => $T('Repères', 'Milestones'), 'title' => $T('Les grandes étapes', 'Key moments'), 'items' => [
                    ['2016', $T('Premières lignes', 'First Lines'), $T('Un EP enregistré dans une chambre, partagé sur les réseaux.', 'An EP recorded in a bedroom, shared online.')],
                    ['2019', $T('Nuits blanches', 'Sleepless Nights'), $T('Premier album et première tournée hors du pays.', 'First album and first tour abroad.')],
                    ['2022', $T('Grands festivals', 'Major festivals'), $T('Scènes principales de plusieurs festivals d’été.', 'Main stages at several summer festivals.')],
                    ['2025', $T('Horizons', 'Horizons'), $T('Troisième album, enregistré en live avec le groupe.', 'Third album, recorded live with the band.')],
                ]]),
                B::team($theme, ['eyebrow' => $T('Le groupe', 'The band'), 'title' => $T('Les musiciens', 'The musicians'), 'shape' => 'circle', 'bg' => 'light', 'items' => [
                    ['[Prénom Nom]', $T('Chant et guitare', 'Vocals and guitar'), 'musicien-equipe-1'],
                    ['[Prénom Nom]', $T('Basse', 'Bass'), 'musicien-equipe-2'],
                    ['[Prénom Nom]', $T('Batterie', 'Drums'), 'musicien-equipe-3'],
                    ['[Prénom Nom]', $T('Claviers', 'Keys'), 'musicien-equipe-4'],
                ]]),
                B::quote($theme, ['text' => $T('« Une voix qui vous attrape dès la première note et ne vous lâche plus. »', '“A voice that grabs you from the first note and never lets go.”'), 'source' => $T('[Nom du média], critique de l’album', '[Media name], album review')]),
            ]];

        $pages[] = ['key' => 'gallery', 'slug' => $u('galerie', 'gallery'), 'title' => $T('Galerie', 'Gallery'),
            'description' => $T('Photos de concerts, de studio et de coulisses. Cliquez pour agrandir, filtrez par moment.', 'Photos from shows, the studio and backstage. Click to enlarge, filter by moment.'),
            'sections' => [
                $ph(['eyebrow' => $T('Galerie', 'Gallery'), 'title' => $T('Les images de la route', 'Pictures from the road'), 'intro' => $T('Photos libres d’utilisation pour la presse sur demande.', 'Photos available to the press on request.')]),
                C::gallery($theme, ['all' => $T('Tout', 'All'), 'photos' => [
                    ['musicien-scene-1', 'mic', $T('Le groupe sur scène devant un public enthousiaste', 'The band on stage in front of an excited crowd'), $T('Scène', 'Stage')],
                    ['musicien-studio-1', 'headphones', $T('Enregistrement en studio, casque et micro', 'Recording in the studio, headphones and microphone'), 'Studio'],
                    ['musicien-coulisses-1', 'music', $T('Guitares rangées en coulisses avant le concert', 'Guitars lined up backstage before the show'), $T('Coulisses', 'Backstage')],
                    ['musicien-scene-2', 'mic', $T('Bassiste et batteur pendant un concert en plein air', 'Bassist and drummer during an open-air concert'), $T('Scène', 'Stage')],
                    ['musicien-studio-2', 'headphones', $T('Table de mixage dans un studio d’enregistrement', 'Mixing desk in a recording studio'), 'Studio'],
                    ['musicien-scene-3', 'mic', $T('Public qui lève les mains pendant un concert', 'Crowd raising their hands during a concert'), $T('Scène', 'Stage')],
                    ['musicien-coulisses-2', 'music', $T('Musiciens qui répètent dans une petite salle', 'Musicians rehearsing in a small room'), $T('Coulisses', 'Backstage')],
                    ['musicien-studio-3', 'headphones', $T('Pianiste enregistrant une prise au clavier', 'Pianist recording a take on keys'), 'Studio'],
                    ['musicien-scene-4', 'mic', $T('Concert acoustique à la lumière des bougies', 'Acoustic concert by candlelight'), $T('Scène', 'Stage')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'press', 'slug' => $u('presse', 'press'), 'title' => $T('Presse', 'Press'),
            'description' => $T('Espace presse et professionnels : dossier de presse, fiche technique et biographie à télécharger, contact presse.', 'Press and industry area: press kit, technical rider and bio to download, press contact.'),
            'sections' => [
                $ph(['eyebrow' => $T('Presse et pros', 'Press and industry'), 'title' => $T('Tout pour parler de nous', 'Everything you need to cover us'), 'intro' => $T('Documents à jour, photos haute définition sur demande.', 'Up-to-date documents, high-resolution photos on request.')]),
                C::documents($theme, ['side' => true, 'eyebrow' => $T('Téléchargements', 'Downloads'), 'title' => $T('Kit média', 'Media kit'), 'intro' => $T('Merci de citer le nom du photographe pour toute photo publiée.', 'Please credit the photographer for any published photo.'), 'buttons' => [[$T('Contact presse', 'Press contact'), $contact]], 'items' => [
                    [$T('musicien-dossier-presse-fr', 'musicien-press-kit-en'), $T('Dossier de presse', 'Press kit'), $T('Biographie, discographie, citations et contacts.', 'Bio, discography, quotes and contacts.'), $T('Mis à jour ce mois-ci', 'Updated this month'), [
                        ['h', $T('Présentation', 'Overview')], $T('Projet musical entre soul, pop et rythmes du monde. Trois albums, plus de 150 concerts dans une quinzaine de pays.', 'A musical project between soul, pop and world rhythms. Three albums, over 150 shows in some fifteen countries.'),
                        ['h', $T('Discographie', 'Discography')], ['li', $T('Horizons (album, 12 titres)', 'Horizons (album, 12 tracks)')], ['li', $T('Nuits blanches (album, 10 titres)', 'Sleepless Nights (album, 10 tracks)')], ['li', $T('Premières lignes (EP, 5 titres)', 'First Lines (EP, 5 tracks)')],
                        ['h', 'Contact'], $T('Booking et presse : contact@exemple.org · +00 0 00 00 00 00', 'Booking and press: contact@exemple.org · +00 0 00 00 00 00'),
                        $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.'),
                    ]],
                    [$T('musicien-fiche-technique-fr', 'musicien-technical-rider-en'), $T('Fiche technique', 'Technical rider'), $T('Plan de scène, liste d’entrées, besoins son et lumière.', 'Stage plot, input list, sound and light needs.'), $T('Formules groupe et acoustique', 'Full band and acoustic'), [
                        ['h', $T('Formule groupe (5 musiciens)', 'Full band (5 musicians)')], ['li', $T('Scène minimum 8 × 6 m', 'Stage at least 8 × 6 m')], ['li', $T('16 entrées, 5 retours', '16 inputs, 5 monitor mixes')], ['li', $T('Balance : 1 h 30', 'Soundcheck: 90 minutes')],
                        ['h', $T('Formule acoustique (duo)', 'Acoustic (duo)')], ['li', $T('6 entrées, 2 retours', '6 inputs, 2 monitor mixes')], ['li', $T('Balance : 45 min', 'Soundcheck: 45 minutes')],
                        $T('Document d’exemple fourni avec le modèle : remplacez-le par le vôtre.', 'Sample document supplied with the template: replace it with your own.'),
                    ]],
                ]]),
                B::testimonials($theme, ['eyebrow' => $T('Ils en parlent', 'In the press'), 'title' => $T('Ce que dit la presse', 'What the press says'), 'bg' => 'white', 'items' => [
                    [$T('Un album lumineux, porté par une voix rare et des musiciens qui jouent ensemble depuis toujours.', 'A luminous album, carried by a rare voice and musicians who seem to have always played together.'), '[Nom du média]', $T('Critique de l’album', 'Album review')],
                    [$T('Sur scène, la magie opère : impossible de rester assis.', 'On stage, the magic happens: impossible to stay seated.'), '[Nom du média]', $T('Compte rendu de concert', 'Live review')],
                    [$T('L’une des révélations de l’année.', 'One of the breakthroughs of the year.'), '[Nom du média]', $T('Sélection de l’année', 'Best of the year')],
                ]]),
                B::cta($theme, $cta),
            ]];

        $pages[] = ['key' => 'news', 'slug' => $u('actualites', 'news'), 'title' => $T('Actualités', 'News'),
            'description' => $T('Les nouvelles du groupe : sorties, carnets de tournée, coulisses du studio et annonces de concerts.', 'News from the band: releases, tour diaries, studio stories and show announcements.'),
            'sections' => [
                $ph(['eyebrow' => $T('Actualités', 'News'), 'title' => $T('Les nouvelles du groupe', 'News from the band'), 'intro' => $T('Sorties, tournée et coulisses du studio.', 'Releases, tour and studio stories.')]),
                B::posts($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire', 'Read')]),
                C::newsletter($theme, $newsletter + ['tone' => 'primary']),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Booking, presse, partenariats ou message de fan : écrivez à l’équipe du groupe.', 'Booking, press, partnerships or fan mail: write to the band’s team.'),
            'sections' => [
                $ph(['eyebrow' => 'Contact', 'title' => $T('Écrivez-nous', 'Get in touch'), 'intro' => $T('Chaque message est lu par l’équipe, et souvent par le groupe.', 'Every message is read by the team, and often by the band.')]),
                B::features($theme, ['cols' => 3, 'items' => [
                    ['calendar-days', 'Booking', $T('Concerts, festivals, événements privés : précisez la date, le lieu et la jauge.', 'Shows, festivals, private events: give us the date, the place and the capacity.'), $tour, $T('Voir les dates', 'See the dates')],
                    ['newspaper', $T('Presse', 'Press'), $T('Interviews, sessions live et demandes de photos.', 'Interviews, live sessions and photo requests.'), $press, $T('Kit média', 'Media kit')],
                    ['heart', $T('Fans', 'Fans'), $T('Un mot, une dédicace, une idée de reprise ? On lit tout.', 'A note, a shout-out request, a cover idea? We read everything.')],
                ]]),
                B::contact($theme, [
                    'title' => $T('Management et booking', 'Management and booking'), 'intro' => $T('Réponse sous 48 heures ouvrées.', 'Reply within 48 business hours.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                    ],
                    'social' => ['spotify', 'youtube', 'instagram', 'tiktok'],
                    'subject' => true,
                ]),
            ]];

        $blog = [
            'base' => $u('actualites', 'news'),
            'title' => $T('Actualités', 'News'),
            'layout' => ['share' => true],
            'interval' => 10,
            'categories' => ['studio' => 'Studio', 'tournee' => $T('Tournée', 'Tour'), 'coulisses' => $T('Coulisses', 'Behind the scenes')],
            'posts' => [
                ['key' => 'album', 'slug' => $u('horizons-le-nouvel-album-est-sorti', 'horizons-the-new-album-is-out'), 'category' => 'studio', 'tags' => [$T('Album', 'Album'), $T('Sortie', 'Release')],
                    'title' => $T('Horizons, le nouvel album, est sorti', 'Horizons, the new album, is out'),
                    'excerpt' => $T('Douze titres enregistrés en live, deux ans de travail : l’album est disponible partout, en streaming et en vinyle.', 'Twelve tracks recorded live, two years of work: the album is out everywhere, streaming and on vinyl.'),
                    'photo' => ['musicien-article-album', 'music', $T('Disque vinyle posé sur une platine', 'Vinyl record on a turntable')],
                    'heading' => $T('Enregistré en live', 'Recorded live'),
                    'quote' => $T('« Nous voulions que l’album sonne comme un concert, avec ses accidents et son énergie. »', '“We wanted the album to sound like a show, with its accidents and its energy.”'),
                    'body' => [
                        $T('Après deux ans d’écriture sur la route, Horizons est enfin là. Douze chansons sur le départ, le retour et tout ce qui se passe entre les deux.', 'After two years of writing on the road, Horizons is finally here. Twelve songs about leaving, coming home and everything in between.'),
                        $T('Pour la première fois, le groupe a enregistré ensemble dans la même pièce, sans casque ni retouche excessive. Le résultat est plus brut, plus vivant.', 'For the first time, the band recorded together in the same room, with no headphones and little editing. The result is rawer and more alive.'),
                        $T('L’album est disponible sur toutes les plateformes, et en vinyle au stand de chaque concert.', 'The album is on every platform, and on vinyl at the merch stand of every show.'),
                    ]],
                ['key' => 'tournee', 'slug' => $u('carnet-de-tournee-dix-villes-en-trois-semaines', 'tour-diary-ten-cities-in-three-weeks'), 'category' => 'tournee', 'tags' => [$T('Tournée', 'Tour')],
                    'title' => $T('Carnet de tournée : dix villes en trois semaines', 'Tour diary: ten cities in three weeks'),
                    'excerpt' => $T('Bus de nuit, balances à l’aube et publics incroyables : le récit de la première partie de la tournée.', 'Night buses, dawn soundchecks and incredible crowds: the story of the first leg of the tour.'),
                    'photo' => ['musicien-article-tournee', 'bus', $T('Musiciens qui chargent des instruments dans un van', 'Musicians loading instruments into a van')],
                    'body' => [
                        $T('Dix concerts, trois pays, un van et cinq musiciens : la première partie de la tournée s’est terminée hier soir, à guichets fermés.', 'Ten shows, three countries, one van and five musicians: the first leg of the tour ended last night, sold out.'),
                        $T('Notre souvenir préféré ? Le concert acoustique improvisé sur une place, quand la salle a été privée d’électricité pendant une heure.', 'Our favorite memory? The acoustic show we improvised in a square when the venue lost power for an hour.'),
                        $T('Merci à toutes celles et ceux qui sont venus. Les prochaines dates sont en ligne.', 'Thank you to everyone who came. The next dates are online.'),
                    ]],
                ['key' => 'studio', 'slug' => $u('dans-le-studio-naissance-d-une-chanson', 'in-the-studio-how-a-song-is-born'), 'category' => 'coulisses', 'tags' => [$T('Écriture', 'Songwriting'), 'Studio'],
                    'title' => $T('Dans le studio : naissance d’une chanson', 'In the studio: how a song is born'),
                    'excerpt' => $T('D’une mélodie enregistrée sur un téléphone à la version finale : l’histoire de « Lumières de la ville ».', 'From a melody recorded on a phone to the final version: the story of “City Lights”.'),
                    'photo' => ['musicien-article-studio', 'headphones', $T('Carnet de paroles posé sur un piano', 'Lyric notebook resting on a piano')],
                    'body' => [
                        $T('Tout part souvent d’un mémo vocal : une mélodie fredonnée dans un taxi, trois mots notés à la hâte.', 'It often starts with a voice memo: a melody hummed in a taxi, three words scribbled down.'),
                        $T('Pour « Lumières de la ville », il a fallu six versions, deux tonalités et une nuit entière pour trouver le refrain.', 'For “City Lights”, it took six versions, two keys and an entire night to find the chorus.'),
                        $T('Nous partageons ici les étapes, les maquettes et les idées abandonnées en route.', 'Here we share the steps, the demos and the ideas we dropped along the way.'),
                    ]],
            ],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('Musique', 'Music'), 'url' => $music],
                    ['label' => $T('Concerts', 'Tour'), 'url' => $tour],
                    ['label' => $T('Biographie', 'Bio'), 'url' => $bio],
                    ['label' => $T('Galerie', 'Gallery'), 'url' => $gallery],
                    ['label' => $T('Actualités', 'News'), 'url' => $news],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Écouter', 'Listen'),
                'cta_url' => $music,
                'announcement' => [$T('Nouveau', 'New'), $T('L’album « Horizons » est disponible.', 'The album “Horizons” is out now.'), $T('Écouter', 'Listen'), $music],
                'footer_text' => $T('Site officiel du groupe : musique, concerts, actualités et booking.', 'Official band website: music, tour dates, news and booking.'),
                'footer_links' => [
                    ['label' => $T('Dates de concert', 'Tour dates'), 'url' => $tour],
                    ['label' => $T('Presse et pros', 'Press and industry'), 'url' => $press],
                    ['label' => $T('Galerie', 'Gallery'), 'url' => $gallery],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
