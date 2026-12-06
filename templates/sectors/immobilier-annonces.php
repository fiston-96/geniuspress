<?php

/*
 * Pack « Portail d'annonces » (secteur Immobilier) : 8 pages, en français et en anglais.
 * Structure propre, tournée vers la recherche de biens : accueil avec formulaire de recherche
 * posé sur la photo, chiffres qui chevauchent le héros, annonces en cartes (étiquette, prix,
 * caractéristiques), quartiers en carrousel ; catalogue filtrable, fiche d'un bien (mosaïque,
 * onglets, contact collant), locations, estimation par formulaire avancé, agents, guides.
 * Biens, prix et noms sont des exemples à remplacer.
 */

use App\Templates\Blocks as B;
use App\Templates\CreatorBlocks as C;
use App\Templates\SectorLayouts as L;
use App\Templates\Theme;

return [
    'sector' => [
        'name' => ['fr' => 'Immobilier', 'en' => 'Real estate'],
        'icon' => 'house',
        'keywords' => ['immobilier', 'annonces immobilières', 'portail immobilier', 'biens à vendre', 'location', 'agence', 'estimation', 'real estate listings', 'homes for sale', 'property search', 'rentals', 'realtor', 'brokerage'],
    ],
    'build' => function (string $lang, Theme $theme, array $o): array {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $u = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $sale = $u('/a-vendre', '/for-sale');
        $listing = $u('/bien-maison-jardin', '/listing-family-house');
        $rent = $u('/a-louer', '/for-rent');
        $valuation = $u('/estimation', '/valuation');
        $agents = $u('/agents', '/agents');
        $guides = $u('/guides', '/guides');
        $contact = '/contact';

        $sq = fn (int $m2) => $T($m2.' m²', number_format((int) round($m2 * 10.764)).' sq ft');
        $beds = fn (int $n) => $T($n.' ch.', $n.' bd');
        $baths = fn (int $n) => $T($n.' sdb', $n.' ba');
        $forSale = [
            ['immobilier-annonces-maison-jardin', 'house', $T('Maison familiale avec jardin', 'Family house with garden'), $T('Exclusivité', 'Exclusive'), $T('465 000 €', '$495,000'), [['bed', $beds(4)], ['droplet', $baths(2)], ['layout-grid', $sq(140)]], $listing, $T('Quartier des Écoles, [Ville]', 'School district, [City]')],
            ['immobilier-annonces-appartement-terrasse', 'building', $T('Appartement avec grande terrasse', 'Apartment with a large terrace'), $T('Nouveau', 'New'), $T('329 000 €', '$349,000'), [['bed', $beds(2)], ['droplet', $baths(1)], ['layout-grid', $sq(78)]], $listing, $T('Centre-ville, [Ville]', 'Downtown, [City]')],
            ['immobilier-annonces-villa-piscine', 'sun', $T('Villa contemporaine avec piscine', 'Contemporary villa with pool'), $T('Coup de cœur', 'Featured'), $T('790 000 €', '$845,000'), [['bed', $beds(5)], ['droplet', $baths(3)], ['layout-grid', $sq(220)]], $listing, $T('Les Hauts, [Ville]', 'The Heights, [City]')],
            ['immobilier-annonces-loft', 'warehouse', $T('Loft dans une ancienne usine', 'Loft in a converted factory'), $T('À vendre', 'For sale'), $T('412 000 €', '$439,000'), [['bed', $beds(2)], ['droplet', $baths(2)], ['layout-grid', $sq(125)]], $listing, $T('Quartier des Docks, [Ville]', 'Docklands, [City]')],
            ['immobilier-annonces-maison-ville', 'house', $T('Maison de ville rénovée', 'Renovated townhouse'), $T('Prix en baisse', 'Price drop'), $T('289 000 €', '$309,000'), [['bed', $beds(3)], ['droplet', $baths(1)], ['layout-grid', $sq(96)]], $listing, $T('Vieille ville, [Ville]', 'Old town, [City]')],
            ['immobilier-annonces-studio', 'key', $T('Studio meublé près du campus', 'Furnished studio near campus'), $T('Investisseur', 'Investor pick'), $T('118 000 €', '$126,000'), [['bed', $T('Studio', 'Studio')], ['droplet', $baths(1)], ['layout-grid', $sq(27)]], $listing, $T('Quartier universitaire, [Ville]', 'University district, [City]')],
            ['immobilier-annonces-chalet', 'mountain', $T('Chalet en bois avec vue', 'Timber chalet with a view'), $T('À vendre', 'For sale'), $T('540 000 €', '$575,000'), [['bed', $beds(4)], ['droplet', $baths(2)], ['layout-grid', $sq(160)]], $listing, $T('À 20 minutes de [Ville]', '20 minutes from [City]')],
            ['immobilier-annonces-terrain', 'tree-pine', $T('Terrain constructible viabilisé', 'Serviced building plot'), $T('Terrain', 'Land'), $T('96 000 €', '$102,000'), [['layout-grid', $sq(850)], ['zap', $T('Viabilisé', 'Serviced')]], $listing, $T('Lotissement des Vergers, [Ville]', 'Orchard subdivision, [City]')],
            ['immobilier-annonces-bureaux', 'briefcase', $T('Plateau de bureaux lumineux', 'Bright open-plan office floor'), $T('Professionnel', 'Commercial'), $T('620 000 €', '$660,000'), [['users', $T('40 postes', '40 desks')], ['car', $T('12 parkings', '12 spaces')], ['layout-grid', $sq(380)]], $listing, $T('Quartier d’affaires, [Ville]', 'Business district, [City]')],
        ];
        $forRent = [
            ['immobilier-annonces-location-meuble', 'sofa', $T('Deux-pièces meublé et équipé', 'Furnished one-bedroom apartment'), $T('Disponible', 'Available'), $T('890 € / mois', '$950 / month'), [['bed', $beds(1)], ['layout-grid', $sq(46)], ['calendar-check', $T('Tout de suite', 'Now')]], $contact, $T('Centre-ville, [Ville]', 'Downtown, [City]')],
            ['immobilier-annonces-location-maison', 'house', $T('Maison avec jardin pour famille', 'Family house with garden'), $T('Disponible', 'Available'), $T('1 450 € / mois', '$1,550 / month'), [['bed', $beds(3)], ['layout-grid', $sq(110)], ['calendar-check', $T('1er du mois', '1st of the month')]], $contact, $T('Quartier résidentiel, [Ville]', 'Residential area, [City]')],
            ['immobilier-annonces-location-colocation', 'users', $T('Grand appartement pour colocation', 'Large apartment for flatmates'), $T('Colocation', 'Shared'), $T('520 € / chambre', '$560 / room'), [['bed', $beds(4)], ['droplet', $baths(2)], ['layout-grid', $sq(120)]], $contact, $T('Quartier universitaire, [Ville]', 'University district, [City]')],
        ];
        $search = [
            ['select', $T('Je souhaite', 'I want to'), 'projet', false, '33', [$T('Acheter', 'Buy'), $T('Louer', 'Rent'), $T('Investir', 'Invest')]],
            ['select', $T('Type de bien', 'Property type'), 'type', false, '33', [$T('Maison', 'House'), $T('Appartement', 'Apartment'), $T('Terrain', 'Land'), $T('Bureau ou commerce', 'Office or retail')]],
            ['select', $T('Budget maximum', 'Maximum budget'), 'budget', false, '33', [$T('Jusqu’à 150 000 €', 'Up to $150,000'), $T('150 000 – 300 000 €', '$150,000 – $300,000'), $T('300 000 – 600 000 €', '$300,000 – $600,000'), $T('Plus de 600 000 €', 'Over $600,000')]],
            ['text', $T('Ville ou quartier', 'City or neighborhood'), 'lieu', false, '50', null, $T('Ex. : centre-ville', 'E.g. downtown')],
            ['email', $T('Votre e-mail pour recevoir les biens', 'Your email to receive matches'), 'email', true, '50', null, 'nom@exemple.org'],
        ];
        $reviews = ['eyebrow' => $T('Avis vérifiés', 'Verified reviews'), 'title' => $T('Ils ont trouvé leur bien ici', 'They found their place here'), 'score' => $T('4,9 / 5 · 640 avis clients', '4.9 / 5 · 640 client reviews'), 'items' => [
            [$T('L’alerte par e-mail nous a envoyé la maison deux jours avant sa mise en ligne. Visite le samedi, offre acceptée le lundi.', 'The email alert sent us the house two days before it went online. Viewing on Saturday, offer accepted on Monday.'), '[Prénom Nom]', $T('Acheteurs, maison familiale', 'Buyers, family home')],
            [$T('Des annonces honnêtes, avec les vraies surfaces et des photos à jour : aucune mauvaise surprise sur place.', 'Honest listings with real floor areas and up-to-date photos: no bad surprises in person.'), '[Prénom Nom]', $T('Locataire', 'Tenant')],
            [$T('Estimation précise, appartement vendu en trois semaines au prix demandé.', 'Accurate valuation, apartment sold in three weeks at the asking price.'), '[Prénom Nom]', $T('Vendeuse, appartement', 'Seller, apartment')],
            [$T('Le dossier de location s’est fait en ligne, et l’agent a répondu à toutes nos questions le soir même.', 'The rental application was done online and the agent answered all our questions the same evening.'), '[Prénom Nom]', $T('Colocataires', 'Flatmates')],
        ]];

        $pages = [];

        $pages[] = ['key' => 'home', 'home' => true, 'slug' => $u('accueil', 'home'), 'title' => $T('Accueil', 'Home'),
            'description' => $T('Portail immobilier : recherchez maisons, appartements, terrains et bureaux à vendre ou à louer, recevez les nouveaux biens et faites estimer le vôtre.', 'Real estate portal: search houses, apartments, land and offices for sale or rent, get new listings by email and value your own property.'),
            'sections' => [
                L::searchHero($theme, [
                    'eyebrow' => $T('Plus de 1 200 biens vérifiés', 'Over 1,200 verified listings'),
                    'title' => $T('Trouvez le bien qui vous ressemble', 'Find the home that fits your life'),
                    'text' => $T('Vente, location, neuf ou terrain : dites-nous ce que vous cherchez, nous vous envoyons les biens qui correspondent, avant tout le monde.', 'Sale, rental, new build or land: tell us what you are looking for and we send you matching properties before anyone else.'),
                    'photo' => ['immobilier-annonces-accueil', 'house', $T('Façade d’une maison moderne éclairée au crépuscule avec pelouse', 'Front of a modern house lit up at dusk with a lawn')],
                    'name' => $T('Recherche de bien', 'Property search'), 'fields' => $search, 'button' => $T('Voir les biens correspondants', 'See matching properties'),
                    'success' => $T('Merci ! Les biens correspondants arrivent dans votre boîte e-mail.', 'Thank you! Matching properties are on their way to your inbox.'),
                    'links' => [[$T('Biens à vendre', 'Homes for sale'), $sale], [$T('Locations', 'Rentals'), $rent], [$T('Estimer mon bien', 'Value my home'), $valuation]],
                ]),
                L::facts($theme, ['items' => [
                    ['house', '1 200+', $T('biens en ligne', 'listings online')],
                    ['bell', '48 h', $T('d’avance avec l’alerte', 'head start with alerts')],
                    ['timer', $T('38 jours', '38 days'), $T('délai moyen de vente', 'average time to sell')],
                    ['star', '4,9 / 5', $T('note des clients', 'client rating')],
                ]]),
                L::listings($theme, ['eyebrow' => $T('Nouveautés', 'Just listed'), 'title' => $T('Les biens de la semaine', 'This week’s listings'), 'intro' => $T('Visités et vérifiés par nos agents : surfaces mesurées, photos récentes, prix affichés honoraires inclus.', 'Visited and checked by our agents: measured floor areas, recent photos, prices shown including fees.'),
                    'more' => $T('Voir le bien', 'View listing'), 'items' => array_slice($forSale, 0, 6), 'buttons' => [[$T('Voir les 1 200 biens', 'Browse all 1,200 listings'), $sale]]]),
                L::carousel($theme, ['eyebrow' => $T('Quartiers', 'Neighborhoods'), 'title' => $T('Où aimeriez-vous vivre ?', 'Where would you like to live?'), 'intro' => $T('Prix moyens, écoles, transports : nos fiches quartier pour choisir en connaissance de cause.', 'Average prices, schools, transport: our neighborhood guides help you choose with confidence.'), 'bg' => 'light', 'per_view' => 4, 'items' => [
                    ['immobilier-annonces-quartier-centre', 'landmark', $T('Rue piétonne animée avec terrasses de cafés en centre-ville', 'Lively pedestrian street with café terraces downtown'), $T('Centre-ville', 'Downtown'), $T('À pied partout · 4 200 €/m²', 'Walk everywhere · $390/sq ft'), $guides],
                    ['immobilier-annonces-quartier-parc', 'tree-pine', $T('Allée bordée d’arbres dans un parc de quartier résidentiel', 'Tree-lined path in a residential neighborhood park'), $T('Les Parcs', 'Parkside'), $T('Familles et écoles · 3 100 €/m²', 'Families and schools · $290/sq ft'), $guides],
                    ['immobilier-annonces-quartier-port', 'waves', $T('Bord de l’eau avec voiliers et immeubles récents', 'Waterfront with sailboats and modern apartment buildings'), $T('Le Port', 'Harbor'), $T('Vue sur l’eau · 4 800 €/m²', 'Water views · $445/sq ft'), $guides],
                    ['immobilier-annonces-quartier-collines', 'mountain', $T('Maisons à flanc de colline entourées de verdure', 'Hillside houses surrounded by greenery'), $T('Les Collines', 'The Hills'), $T('Calme et grands terrains · 2 600 €/m²', 'Quiet, big lots · $240/sq ft'), $guides],
                ]]),
                L::overlap($theme, [
                    'photo' => ['immobilier-annonces-estimation', 'clipboard-check', $T('Agente immobilière remettant des clés à un couple souriant devant une maison', 'Real estate agent handing keys to a smiling couple in front of a house')],
                    'eyebrow' => $T('Vendre', 'Sell'), 'title' => $T('Combien vaut votre bien aujourd’hui ?', 'What is your home worth today?'),
                    'html' => '<p>'.e($T('Un agent du quartier compare votre bien aux ventes des douze derniers mois et vous remet un avis de valeur écrit sous 48 heures. Gratuit et sans engagement.', 'A local agent compares your home with sales from the last twelve months and gives you a written opinion of value within 48 hours. Free, no obligation.')).'</p>',
                    'bullets' => [$T('Comparaison avec les ventes réelles', 'Compared with actual sales'), $T('Photos et visite virtuelle offertes', 'Free photos and virtual tour'), $T('Diffusion auprès de 3 000 acheteurs inscrits', 'Shared with 3,000 registered buyers')],
                    'buttons' => [[$T('Estimer mon bien', 'Value my home'), $valuation]],
                ]),
                L::reviews($theme, $reviews),
                B::posts($theme, ['eyebrow' => $T('Guides', 'Guides'), 'title' => $T('Bien acheter, bien vendre', 'Buy smart, sell smart'), 'count' => 3, 'more' => $T('Lire le guide', 'Read the guide')]),
                C::newsletter($theme, ['eyebrow' => $T('Alerte', 'Alerts'), 'title' => $T('Les nouveaux biens, avant tout le monde', 'New listings, before everyone else'), 'text' => $T('Une sélection chaque mardi, selon vos critères. Désinscription en un clic.', 'A selection every Tuesday, matched to your criteria. Unsubscribe in one click.'), 'button' => $T('Recevoir les nouveautés', 'Get new listings'), 'name' => false, 'layout' => 'inline', 'tone' => 'dark']),
            ]];

        $pages[] = ['key' => 'sale', 'slug' => $u('a-vendre', 'for-sale'), 'title' => $T('À vendre', 'For sale'),
            'description' => $T('Maisons, appartements, lofts, terrains et bureaux à vendre : annonces vérifiées, prix honoraires inclus, filtres par type de bien et visites rapides.', 'Houses, apartments, lofts, land and offices for sale: verified listings, prices including fees, filters by property type and quick viewings.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('À vendre', 'For sale'), 'title' => $T('Tous nos biens à vendre', 'All our homes for sale'), 'intro' => $T('Filtrez par type de bien, puis demandez une visite en un clic : un agent vous rappelle dans la journée.', 'Filter by property type, then request a viewing in one click: an agent calls you back the same day.')]),
                C::gallery($theme, ['eyebrow' => $T('En images', 'At a glance'), 'title' => $T('Parcourez par type de bien', 'Browse by property type'), 'all' => $T('Tous', 'All'), 'captions' => true, 'cols' => 3, 'photos' => [
                    [$forSale[0][0], 'house', $forSale[0][2], $T('Maisons', 'Houses')],
                    [$forSale[1][0], 'building', $forSale[1][2], $T('Appartements', 'Apartments')],
                    [$forSale[2][0], 'sun', $forSale[2][2], $T('Maisons', 'Houses')],
                    [$forSale[3][0], 'warehouse', $forSale[3][2], $T('Appartements', 'Apartments')],
                    [$forSale[6][0], 'mountain', $forSale[6][2], $T('Maisons', 'Houses')],
                    [$forSale[7][0], 'tree-pine', $forSale[7][2], $T('Terrains', 'Land')],
                    [$forSale[8][0], 'briefcase', $forSale[8][2], $T('Professionnel', 'Commercial')],
                    [$forSale[5][0], 'key', $forSale[5][2], $T('Appartements', 'Apartments')],
                ]]),
                L::listings($theme, ['eyebrow' => $T('Annonces', 'Listings'), 'title' => $T('9 biens disponibles', '9 properties available'), 'more' => $T('Voir le bien', 'View listing'), 'bg' => 'light', 'items' => $forSale]),
                B::cta($theme, ['title' => $T('Pas encore le bon bien ?', 'Not the right one yet?'), 'text' => $T('Créez une alerte : vous recevez les nouveaux biens 48 heures avant leur publication.', 'Create an alert: you get new listings 48 hours before they are published.'),
                    'buttons' => [[$T('Créer mon alerte', 'Create my alert'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'listing', 'slug' => $u('bien-maison-jardin', 'listing-family-house'), 'title' => $T('Maison familiale avec jardin', 'Family house with garden'),
            'description' => $T('Exemple de fiche : maison familiale de 140 m² avec jardin, 4 chambres, garage, proche des écoles. Photos, plan, frais, quartier et demande de visite.', 'Sample listing: 1,500 sq ft family house with garden, 4 bedrooms, garage, near schools. Photos, layout, costs, neighborhood and viewing request.'),
            'sections' => [
                L::detail($theme, [
                    'photos' => [
                        ['immobilier-annonces-maison-jardin', 'house', $forSale[0][2]],
                        ['immobilier-annonces-fiche-salon', 'sofa', $T('Salon lumineux avec baie vitrée ouverte sur le jardin', 'Bright living room with a glass door opening onto the garden')],
                        ['immobilier-annonces-fiche-cuisine', 'utensils', $T('Cuisine ouverte moderne avec îlot central', 'Modern open kitchen with a central island')],
                        ['immobilier-annonces-fiche-chambre', 'bed', $T('Chambre parentale claire avec parquet', 'Bright main bedroom with wooden floor')],
                        ['immobilier-annonces-fiche-jardin', 'flower-2', $T('Jardin arboré avec terrasse en bois', 'Leafy garden with a wooden deck')],
                    ],
                    'eyebrow' => $T('Exclusivité · Réf. 2417', 'Exclusive · Ref. 2417'),
                    'title' => $forSale[0][2], 'place' => $forSale[0][7], 'price' => $forSale[0][4],
                    'facts' => [['bed', $T('4 chambres', '4 bedrooms')], ['droplet', $T('2 salles de bains', '2 bathrooms')], ['layout-grid', $sq(140)], ['tree-pine', $T('Terrain 600 m²', '0.15-acre lot')], ['car', $T('Garage', 'Garage')], ['leaf', $T('Classe énergie B', 'Energy rating B')]],
                    'html' => '<p>'.e($T('Au calme d’une rue sans issue, à cinq minutes à pied des écoles, cette maison des années 2000 a été entièrement rafraîchie. Au rez-de-chaussée, un grand séjour traversant ouvre sur le jardin ; à l’étage, quatre chambres et deux salles de bains.', 'On a quiet cul-de-sac, a five-minute walk from schools, this 2000s house has been fully refreshed. Downstairs, a large through-living room opens onto the garden; upstairs, four bedrooms and two bathrooms.')).'</p>',
                    'features_title' => $T('Points forts', 'Highlights'),
                    'features' => [$T('Séjour de 42 m² avec cheminée', '450 sq ft living room with fireplace'), $T('Cuisine équipée ouverte', 'Fitted open kitchen'), $T('Pompe à chaleur récente', 'Recent heat pump'), $T('Double vitrage partout', 'Double glazing throughout'), $T('Garage et atelier', 'Garage and workshop'), $T('Arbres fruitiers', 'Fruit trees')],
                    'tabs' => [
                        [$T('Pièces', 'Rooms'), L::tableHtml([[$T('Pièce', 'Room'), $T('Surface', 'Area'), $T('Niveau', 'Level')], [$T('Séjour', 'Living room'), $sq(42), $T('Rez-de-chaussée', 'Ground floor')], [$T('Cuisine', 'Kitchen'), $sq(16), $T('Rez-de-chaussée', 'Ground floor')], [$T('Chambres (4)', 'Bedrooms (4)'), $sq(52), $T('Étage', 'Upstairs')], [$T('Salles de bains (2)', 'Bathrooms (2)'), $sq(14), $T('Étage', 'Upstairs')]])],
                        [$T('Frais', 'Costs'), L::listHtml($T('Montants indicatifs, à confirmer selon votre situation.', 'Indicative amounts, to be confirmed for your situation.'), [[$T('Prix', 'Price'), $T('465 000 € honoraires inclus', '$495,000 including fees')], [$T('Taxe foncière', 'Property tax'), $T('1 450 € par an', '$1,600 per year')], [$T('Chauffage', 'Heating'), $T('environ 90 € par mois', 'about $95 per month')]])],
                        [$T('Quartier', 'Neighborhood'), L::listHtml(null, [[$T('Écoles', 'Schools'), $T('maternelle et primaire à 5 minutes à pied', 'elementary school 5 minutes on foot')], [$T('Transports', 'Transit'), $T('bus vers le centre à 300 m', 'bus to downtown 300 m away')], [$T('Commerces', 'Shops'), $T('supermarché et boulangerie à 800 m', 'grocery store and bakery 0.5 mi away')]])],
                    ],
                    'contact' => [
                        'title' => $T('Visiter ce bien', 'Tour this home'), 'text' => $T('Votre agent vous rappelle dans la journée pour fixer la visite, sur place ou en vidéo.', 'Your agent calls you back the same day to set up a viewing, in person or by video.'),
                        'person' => ['[Prénom Nom]', $T('Agente, quartier des Écoles', 'Agent, school district'), 'immobilier-annonces-equipe-1'],
                        'form_name' => $T('Demande de visite', 'Viewing request'),
                        'fields' => [['text', $T('Nom', 'Name'), 'nom', true], ['tel', $T('Téléphone', 'Phone'), 'telephone', true], ['select', $T('Visite', 'Viewing'), 'visite', false, '100', [$T('Sur place', 'In person'), $T('En vidéo', 'By video')]]],
                        'button' => $T('Demander une visite', 'Request a viewing'),
                        'buttons' => [['+00 0 00 00 00 00', 'tel:+000000000000', 'outline']],
                    ],
                ]),
                L::listings($theme, ['eyebrow' => $T('Dans le même esprit', 'You may also like'), 'title' => $T('Biens similaires', 'Similar homes'), 'more' => $T('Voir le bien', 'View listing'), 'bg' => 'light', 'items' => [$forSale[2], $forSale[4], $forSale[6]]]),
            ]];

        $pages[] = ['key' => 'rent', 'slug' => $u('a-louer', 'for-rent'), 'title' => $T('À louer', 'For rent'),
            'description' => $T('Locations vides et meublées, colocations : dossier en ligne, visites en soirée ou en vidéo, réponse sous 48 heures après dossier complet.', 'Unfurnished and furnished rentals, shared flats: online application, evening or video viewings, answer within 48 hours of a complete application.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('À louer', 'For rent'), 'title' => $T('Locations disponibles', 'Available rentals'), 'intro' => $T('Des logements visités par nos agents, un dossier en ligne et une réponse rapide.', 'Homes visited by our agents, an online application and a quick answer.')]),
                L::listings($theme, ['more' => $T('Demander une visite', 'Request a viewing'), 'items' => $forRent]),
                B::steps($theme, ['eyebrow' => $T('Votre dossier', 'Your application'), 'title' => $T('Louer en quatre étapes', 'Renting in four steps'), 'bg' => 'light', 'items' => [
                    [$T('La visite', 'Viewing'), $T('En soirée, le samedi ou en vidéo.', 'Evenings, Saturdays or by video.')],
                    [$T('Le dossier en ligne', 'Online application'), $T('Pièces d’identité et justificatifs déposés en toute sécurité.', 'ID and supporting documents uploaded securely.')],
                    [$T('La réponse', 'The answer'), $T('Sous 48 heures après un dossier complet.', 'Within 48 hours of a complete application.')],
                    [$T('Les clés', 'The keys'), $T('Bail signé en ligne et état des lieux avec photos.', 'Lease signed online and photo-based move-in inspection.')],
                ]]),
                C::faq($theme, ['eyebrow' => 'FAQ', 'title' => $T('Questions de locataires', 'Tenant questions'), 'placeholder' => $T('Rechercher une question…', 'Search a question…'), 'items' => [
                    [$T('Quelles pièces fournir ?', 'Which documents do I need?'), $T('Une pièce d’identité, des justificatifs de revenus et de domicile, et parfois un garant. La liste exacte dépend du pays et du logement.', 'Photo ID, proof of income and address, and sometimes a guarantor. The exact list depends on the country and the home.')],
                    [$T('Puis-je visiter à distance ?', 'Can I view remotely?'), $T('Oui, un agent vous fait visiter en vidéo en direct et répond à vos questions.', 'Yes, an agent gives you a live video tour and answers your questions.')],
                    [$T('Les charges sont-elles comprises ?', 'Are utilities included?'), $T('Chaque annonce précise le loyer hors charges et le montant des charges.', 'Each listing shows the base rent and the amount of service charges.')],
                    [$T('Les animaux sont-ils acceptés ?', 'Are pets allowed?'), $T('Selon le propriétaire : l’information figure sur l’annonce, sinon demandez-nous.', 'It depends on the owner: it is stated on the listing, otherwise just ask us.')],
                    [$T('Combien de temps dure le bail ?', 'How long is the lease?'), $T('Cela dépend du type de location et de la loi locale : nous vous l’indiquons avant la visite.', 'It depends on the rental type and local law: we tell you before the viewing.')],
                ]]),
            ]];

        $pages[] = ['key' => 'valuation', 'slug' => $u('estimation', 'valuation'), 'title' => $T('Estimation', 'Valuation'),
            'description' => $T('Estimation gratuite de votre maison ou appartement : formulaire détaillé, visite d’un agent du quartier et avis de valeur écrit sous 48 heures.', 'Free valuation of your house or apartment: detailed form, visit from a local agent and a written opinion of value within 48 hours.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Estimation gratuite', 'Free valuation'), 'title' => $T('Estimez votre bien en deux minutes', 'Value your home in two minutes'), 'intro' => $T('Plus vous êtes précis, plus l’avis de valeur l’est aussi.', 'The more precise you are, the more precise the valuation.')]),
                C::form($theme, ['eyebrow' => $T('Votre bien', 'Your property'), 'title' => $T('Parlez-nous de votre bien', 'Tell us about your property'), 'intro' => $T('Un agent du quartier vous rappelle, visite le bien et vous remet un avis de valeur écrit.', 'A local agent calls you back, visits the property and gives you a written opinion of value.'),
                    'bullets' => [$T('Gratuit et sans engagement', 'Free and no obligation'), $T('Réponse sous 48 heures', 'Answer within 48 hours'), $T('Données jamais revendues', 'Your data is never sold')],
                    'name' => $T('Estimation', 'Valuation'), 'button' => $T('Recevoir mon estimation', 'Get my valuation'), 'success' => $T('Merci ! Un agent vous rappelle sous 48 heures.', 'Thank you! An agent will call you within 48 hours.'),
                    'fields' => [
                        ['select', $T('Type de bien', 'Property type'), 'type', true, '50', [$T('Maison', 'House'), $T('Appartement', 'Apartment'), $T('Terrain', 'Land'), $T('Local professionnel', 'Commercial')]],
                        ['number', $T('Surface (m² ou pi²)', 'Area (sq ft or m²)'), 'surface', true, '50'],
                        ['number', $T('Nombre de pièces', 'Number of rooms'), 'pieces', false, '50'],
                        ['select', $T('État général', 'Overall condition'), 'etat', false, '50', [$T('Neuf ou rénové', 'New or renovated'), $T('Bon état', 'Good condition'), $T('Travaux à prévoir', 'Needs work')]],
                        ['text', $T('Adresse du bien', 'Property address'), 'adresse', true],
                        ['radio', $T('Votre projet', 'Your plan'), 'projet', false, '100', [$T('Vendre dans les 3 mois', 'Sell within 3 months'), $T('Vendre plus tard', 'Sell later'), $T('Simple curiosité', 'Just curious')]],
                        ['text', $T('Nom', 'Name'), 'nom', true, '50'],
                        ['tel', $T('Téléphone', 'Phone'), 'telephone', true, '50'],
                        ['email', 'E-mail', 'email', true],
                        ['acceptance', $T('J’accepte d’être recontacté au sujet de mon estimation.', 'I agree to be contacted about my valuation.'), 'consentement', true],
                    ]]),
                L::numbered($theme, ['eyebrow' => $T('Notre méthode', 'Our method'), 'title' => $T('Ce que nous regardons', 'What we look at'), 'items' => [
                    [$T('Les ventes comparables', 'Comparable sales'), $T('Les prix réellement signés dans votre rue et votre quartier ces douze derniers mois.', 'Prices actually signed on your street and in your area over the last twelve months.')],
                    [$T('L’emplacement précis', 'The exact location'), $T('Étage, vue, exposition, bruit, proximité des écoles et des transports.', 'Floor, view, orientation, noise, proximity to schools and transit.')],
                    [$T('L’état et les travaux', 'Condition and work'), $T('Toiture, chauffage, isolation, cuisine et salles de bains : ce qu’un acheteur devra prévoir.', 'Roof, heating, insulation, kitchen and bathrooms: what a buyer will need to budget for.')],
                    [$T('La demande du moment', 'Current demand'), $T('Le nombre d’acheteurs inscrits qui cherchent un bien comme le vôtre.', 'How many registered buyers are looking for a home like yours.')],
                ]]),
                B::stats($theme, ['items' => [[38, $T(' j', ' d'), $T('délai moyen de vente', 'average days to sell')], [97, ' %', $T('du prix estimé obtenu', 'of estimated price achieved')], [3000, '+', $T('acheteurs inscrits', 'registered buyers')]]]),
            ]];

        $pages[] = ['key' => 'agents', 'slug' => $u('agents', 'agents'), 'title' => $T('Nos agents', 'Our agents'),
            'description' => $T('Des agents spécialisés par quartier : vente, location, biens professionnels et investissement. Rencontrez l’équipe et ses engagements.', 'Agents specialized by neighborhood: sales, rentals, commercial property and investment. Meet the team and its commitments.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('L’équipe', 'The team'), 'title' => $T('Un agent par quartier', 'One agent per neighborhood'), 'intro' => $T('Chacun connaît les prix, les écoles et les projets de son secteur.', 'Each one knows the prices, schools and projects in their area.')]),
                B::team($theme, ['items' => [
                    ['[Prénom Nom]', $T('Quartier des Écoles', 'School district'), 'immobilier-annonces-equipe-1'],
                    ['[Prénom Nom]', $T('Centre-ville et vieille ville', 'Downtown and old town'), 'immobilier-annonces-equipe-2'],
                    ['[Prénom Nom]', $T('Le Port et les Docks', 'Harbor and docklands'), 'immobilier-annonces-equipe-3'],
                    ['[Prénom Nom]', $T('Locations et colocations', 'Rentals and shared flats'), 'immobilier-annonces-equipe-4'],
                ]]),
                L::bento($theme, ['eyebrow' => $T('Pourquoi nous', 'Why us'), 'title' => $T('Une agence, des outils de portail', 'An agency with portal tools'), 'bg' => 'light', 'rows' => [
                    [['color', 66, 'bell', $T('Alertes avant publication', 'Alerts before publication'), $T('Nos acheteurs inscrits voient les biens 48 heures avant tout le monde.', 'Our registered buyers see listings 48 hours before everyone else.'), 'primary'], ['stat', 34, '640', $T('avis clients vérifiés', 'verified client reviews'), 'accent']],
                    [['color', 34, 'layout-grid', $T('Surfaces mesurées', 'Measured areas'), $T('Chaque bien est mesuré par l’agent.', 'Every home is measured by the agent.'), 'light'], ['color', 33, 'video', $T('Visites vidéo', 'Video tours'), $T('Pour visiter de loin avant de vous déplacer.', 'Tour from afar before you travel.'), 'light'], ['color', 33, 'clipboard-check', $T('Dossier en ligne', 'Online paperwork'), $T('Offres, baux et documents signés en ligne.', 'Offers, leases and documents signed online.'), 'dark']],
                ]]),
                B::cta($theme, ['title' => $T('Vous êtes agent immobilier ?', 'Are you a real estate agent?'), 'text' => $T('Nous recrutons des agents qui aiment leur quartier. Parlons-en.', 'We are hiring agents who love their neighborhood. Let’s talk.'), 'buttons' => [[$T('Nous écrire', 'Write to us'), $contact, 'accent']]]),
            ]];

        $pages[] = ['key' => 'guides', 'slug' => $u('guides', 'guides'), 'title' => $T('Guides', 'Guides'),
            'description' => $T('Guides immobiliers pratiques : budget d’achat, visites, mise en vente, location et investissement. Les règles varient selon les pays : demandez-nous conseil.', 'Practical real estate guides: buying budget, viewings, selling, renting and investing. Rules vary by country: ask us for advice.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => $T('Guides', 'Guides'), 'title' => $T('Acheter, vendre, louer : nos guides', 'Buying, selling, renting: our guides'), 'intro' => $T('Rédigés par nos agents, mis à jour chaque trimestre.', 'Written by our agents, updated every quarter.')]),
                C::magazine($theme, ['source' => 'current', 'count' => 9, 'more' => $T('Lire le guide', 'Read the guide')]),
                C::categories($theme, ['eyebrow' => $T('Thèmes', 'Topics'), 'title' => $T('Par thème', 'By topic')]),
            ]];

        $pages[] = ['key' => 'contact', 'slug' => 'contact', 'title' => 'Contact',
            'description' => $T('Contactez le portail immobilier : visites, estimation, location, alertes. Horaires de l’agence, téléphone, e-mail et formulaire.', 'Contact the real estate portal: viewings, valuations, rentals, alerts. Office hours, phone, email and form.'),
            'sections' => [
                B::pageHeader($theme, ['eyebrow' => 'Contact', 'title' => $T('Une question sur un bien ?', 'A question about a property?'), 'intro' => $T('Indiquez la référence de l’annonce : l’agent concerné vous répond directement.', 'Include the listing reference: the agent in charge answers you directly.')]),
                B::contact($theme, ['title' => $T('Nous joindre', 'Reach us'), 'intro' => $T('Par téléphone, par e-mail ou à l’agence, six jours sur sept.', 'By phone, by email or at the office, six days a week.'),
                    'items' => [
                        ['map-pin', $T('[Numéro et rue], [Ville], [Pays]', '[Street address], [City], [Country]')],
                        ['phone', '+00 0 00 00 00 00', 'tel:+000000000000'],
                        ['mail', 'contact@exemple.org', 'mailto:contact@exemple.org'],
                        ['id-card', $T('Carte professionnelle [N° de carte]', 'Broker license [License no.]')],
                    ], 'social' => ['facebook', 'instagram', 'whatsapp'], 'subject' => true, 'bg' => 'white']),
                L::hours($theme, ['eyebrow' => $T('L’agence', 'The office'), 'title' => $T('Horaires d’ouverture', 'Opening hours'), 'bg' => 'light',
                    'photo' => ['immobilier-annonces-agence', 'store', $T('Vitrine d’agence immobilière avec annonces affichées', 'Real estate office storefront with listings on display')],
                    'hours' => [[$T('Lundi – vendredi', 'Monday – Friday'), $T('9 h – 19 h', '9 am – 7 pm')], [$T('Samedi', 'Saturday'), $T('9 h 30 – 17 h', '9:30 am – 5 pm'), true], [$T('Dimanche', 'Sunday'), $T('Visites sur rendez-vous', 'Viewings by appointment')]],
                    'items' => [['video', $T('Visites vidéo tous les jours', 'Video tours every day')], ['car', $T('Stationnement devant l’agence', 'Parking in front of the office')]]]),
            ]];

        $blog = [
            'base' => $u('guides', 'guides'),
            'title' => $T('Guides', 'Guides'),
            'categories' => ['acheter' => [$T('Acheter', 'Buying'), $T('Budget, visites, offre et financement.', 'Budget, viewings, offers and financing.')], 'vendre' => [$T('Vendre', 'Selling'), $T('Estimation, mise en valeur et négociation.', 'Valuation, staging and negotiation.')], 'louer' => [$T('Louer', 'Renting'), $T('Dossier, bail et vie de locataire.', 'Applications, leases and life as a tenant.')]],
            'posts' => [
                ['key' => 'visite', 'slug' => $u('reussir-une-visite', 'getting-the-most-from-a-viewing'), 'category' => 'acheter', 'tags' => [$T('Visites', 'Viewings')],
                    'title' => $T('Les 10 points à vérifier pendant une visite', '10 things to check during a viewing'),
                    'excerpt' => $T('Lumière, bruit, humidité, charges : la liste à garder sur son téléphone.', 'Light, noise, damp, running costs: the checklist to keep on your phone.'),
                    'photo' => ['immobilier-annonces-article-visite', 'search', $T('Couple visitant un appartement vide et lumineux avec une agente', 'Couple touring a bright empty apartment with an agent')],
                    'heading' => $T('Ce qui ne se voit pas sur les photos', 'What photos don’t show'),
                    'body' => [
                        $T('Visitez à une autre heure que la première fois : la lumière et le bruit changent beaucoup selon le moment de la journée.', 'Visit at a different time from the first viewing: light and noise change a lot during the day.'),
                        $T('Ouvrez les placards, regardez les angles des murs et le dessous des fenêtres : c’est là que l’humidité se trahit.', 'Open cupboards and look at wall corners and under windows: that is where damp shows itself.'),
                        $T('Demandez les factures d’énergie et les charges de l’année écoulée pour connaître le vrai coût mensuel.', 'Ask for last year’s energy bills and service charges to know the real monthly cost.'),
                    ]],
                ['key' => 'prix', 'slug' => $u('fixer-le-bon-prix', 'setting-the-right-price'), 'category' => 'vendre', 'tags' => [$T('Estimation', 'Valuation')],
                    'title' => $T('Fixer le bon prix de vente', 'Setting the right asking price'),
                    'excerpt' => $T('Trop haut, le bien s’use en ligne ; trop bas, vous perdez de l’argent. La méthode des comparables.', 'Too high and the listing goes stale; too low and you lose money. The comparables method.'),
                    'photo' => ['immobilier-annonces-article-prix', 'calculator', $T('Mains tenant une calculatrice au-dessus de plans de maison', 'Hands holding a calculator over house plans')],
                    'quote' => $T('« Les deux premières semaines en ligne font la moitié de la vente. »', '“The first two weeks online make half the sale.”'),
                    'body' => [
                        $T('Partez des ventes signées, pas des prix affichés : un bien affiché n’est pas un bien vendu.', 'Start from signed sales, not asking prices: a listed home is not a sold home.'),
                        $T('Ajustez selon l’étage, l’extérieur, l’état et les travaux à prévoir, critère par critère.', 'Adjust for floor level, outdoor space, condition and work needed, one factor at a time.'),
                        $T('Revoyez le prix après trois semaines si les visites ne débouchent sur aucune offre.', 'Review the price after three weeks if viewings lead to no offers.'),
                    ]],
                ['key' => 'dossier', 'slug' => $u('dossier-de-location', 'rental-application-tips'), 'category' => 'louer', 'tags' => [$T('Location', 'Renting')],
                    'title' => $T('Un dossier de location qui fait la différence', 'A rental application that stands out'),
                    'excerpt' => $T('Complet, clair et prêt avant la visite : comment passer en tête de liste.', 'Complete, clear and ready before the viewing: how to get to the top of the list.'),
                    'photo' => ['immobilier-annonces-article-location', 'file-text', $T('Personne remplissant un formulaire sur un ordinateur portable à une table', 'Person filling in a form on a laptop at a table')],
                    'heading' => $T('Prêt avant la visite', 'Ready before the viewing'),
                    'body' => [
                        $T('Rassemblez vos justificatifs dans un seul fichier, nommé clairement, avant même de visiter.', 'Gather your documents in a single, clearly named file before you even view.'),
                        $T('Ajoutez une courte présentation : qui vous êtes, pourquoi ce logement, quand vous pouvez emménager.', 'Add a short introduction: who you are, why this home, when you can move in.'),
                        $T('Répondez vite : dans les quartiers demandés, les logements partent en quelques jours.', 'Reply quickly: in popular areas, homes go within days.'),
                    ]],
            ],
            'layout' => ['share' => true],
        ];

        return [
            'pages' => $pages,
            'blog' => $blog,
            'navigation' => [
                'menu' => [
                    ['label' => $T('À vendre', 'For sale'), 'url' => $sale],
                    ['label' => $T('À louer', 'For rent'), 'url' => $rent],
                    ['label' => $T('Estimation', 'Valuation'), 'url' => $valuation],
                    ['label' => $T('Agents', 'Agents'), 'url' => $agents],
                    ['label' => $T('Guides', 'Guides'), 'url' => $guides],
                    ['label' => 'Contact', 'url' => $contact],
                ],
                'cta_label' => $T('Estimer mon bien', 'Value my home'),
                'cta_url' => $valuation,
                'announcement' => [$T('Nouveau', 'New'), $T('Recevez les biens 48 heures avant leur publication.', 'Get new listings 48 hours before they go public.'), $T('Créer une alerte', 'Create an alert'), $contact],
                'footer_text' => $T('Portail immobilier : biens à vendre et à louer vérifiés par nos agents, alertes avant publication et estimation gratuite. Biens présentés à titre d’exemple.', 'Real estate portal: homes for sale and rent checked by our agents, early alerts and free valuations. Listings shown as examples.'),
                'footer_links' => [
                    ['label' => $T('Exemple de fiche', 'Sample listing'), 'url' => $listing],
                    ['label' => $T('Estimation gratuite', 'Free valuation'), 'url' => $valuation],
                    ['label' => $T('Nos agents', 'Our agents'), 'url' => $agents],
                    ['label' => 'Contact', 'url' => $contact],
                ],
            ],
        ];
    },
];
