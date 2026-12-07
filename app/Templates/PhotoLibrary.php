<?php

namespace App\Templates;

/**
 * Photos libres de droits des modèles (Pixabay, https://pixabay.com/service/license-summary/,
 * ou Pexels, https://www.pexels.com/license/).
 *
 * Seuls les choix sont versionnés, dans templates/photos/ :
 *   - candidates.json : pour chaque emplacement, les photos proposées par la recherche ;
 *   - queries.json    : mots-clés choisis à la main pour chaque emplacement (recherche par étiquettes) ;
 *   - choices.json    : l'identifiant de la photo retenue pour chaque emplacement ;
 *   - credits.json    : photographe et lien de chaque photo téléchargée.
 * Les fichiers (files/{emplacement}.jpg) se re-téléchargent à l'identique avec
 * « geniuspress:templates:photos --download ». Un emplacement sans photo garde
 * son illustration d'attente.
 */
final class PhotoLibrary
{
    /** Contexte ajouté aux recherches, par secteur (les photos doivent ressembler au public visé). */
    public const CONTEXT = [
        'ong' => 'african community',
        'eglise' => 'african church',
        'ecole' => 'african school',
        'gouvernement' => 'african city',
        'hopital' => 'african hospital',
        'tech' => 'african tech office',
        'commerce' => 'african shop',
        'art-deco' => 'african interior decor',
        'restaurant' => 'african restaurant',
        'cabinet' => 'african business office',
        // Secteur Médias et presse : un pack par type de média.
        'medias-journal' => 'african journalist newsroom',
        'medias-magazine' => 'african magazine',
        'medias-radio' => 'african radio studio',
        'medias-tv' => 'african television studio',
        'medias-journaliste' => 'african journalist reporter',
        'medias-podcast' => 'african podcast microphone',
        // Packs métiers internationaux : des photos de partout, sans origine imposée.
        'avocats' => 'law firm office',
        'comptable' => 'accountant office',
        'agence-marketing' => 'marketing agency team',
        'architecte' => 'architecture studio interior',
        'immobilier' => 'modern house real estate',
        'hotel' => 'boutique hotel',
        'voyage' => 'travel destination',
        'pharmacie' => 'pharmacy pharmacist',
        'dentiste' => 'dental clinic',
        'universite' => 'university campus',
        'formation' => 'adult professional training classroom',
        'club-sport' => 'amateur sports team training',
        'fitness' => 'gym workout fitness class',
        'culture' => 'theater stage performance audience',
        'mairie' => 'town hall city square',
        'artisan' => 'plumber electrician home repair',
        'btp' => 'construction site crane workers',
        'logistique' => 'freight truck warehouse logistics',
        'garage' => 'auto repair shop mechanic',
        'ferme' => 'farm vegetables harvest field',
        'salon' => 'hair salon',
        'spa' => 'spa massage relaxation',
        'evenementiel' => 'event planning wedding reception',
        'photographe' => 'professional photographer camera',
        'saas' => 'software team laptop dashboard',
        // Packs créateurs, associations et startups (internationaux).
        'musicien' => 'musician concert stage',
        'blog-createur' => 'lifestyle blogger',
        'portfolio' => 'graphic designer studio',
        'association' => 'community volunteers neighborhood',
        'startup' => 'smartphone app friends',
        'cooperative' => 'farmers cooperative harvest',
        // Immobilier, voyage, agriculture et événementiel : packs à structure propre.
        'immobilier-annonces' => 'house for sale real estate',
        'immobilier-prestige' => 'luxury villa architecture',
        'immobilier-promoteur' => 'new apartment building development',
        'voyage-aventure' => 'adventure travel hiking',
        'voyage-destination' => 'old town travel destination',
        'voyage-croisiere' => 'cruise ship sea',
        'ferme-cueillette' => 'pick your own farm orchard',
        'ferme-domaine' => 'vineyard winery estate',
        'ferme-agro' => 'agriculture field crops farming',
        'evenementiel-festival' => 'conference festival stage audience',
        'evenementiel-lieu' => 'event venue banquet hall',
        // Packs à mise en page propre (StructureBlocks) : agence, artisans, transport, beauté.
        'agence-studio' => 'creative design studio',
        'agence-communication' => 'communication agency public relations',
        'artisan-renovation' => 'home renovation carpenter',
        'artisan-paysagiste' => 'landscaping garden',
        'transport-demenagement' => 'moving company boxes truck',
        'transport-chauffeur' => 'chauffeur luxury car',
        'beaute-institut' => 'beauty salon facial',
        'beaute-ongles' => 'manicure nail salon',
        // Boutiques en ligne : surtout des photos de produits.
        'boutique-mode' => 'fashion woman clothing',
        'boutique-beaute' => 'cosmetics skincare product',
        'boutique-epicerie' => 'fresh food grocery',
        'boutique-tech' => 'electronics gadget product',
        'boutique-maison' => 'home decor interior',
        'boutique-bijoux' => 'jewelry',
    ];

    /** Packs dont les portraits d'équipe ne précisent pas d'origine (public international). */
    private const INTERNATIONAL = ['avocats', 'comptable', 'agence-marketing', 'architecte', 'immobilier', 'hotel', 'voyage', 'pharmacie', 'dentiste', 'universite', 'formation', 'club-sport', 'fitness', 'culture', 'mairie', 'artisan', 'btp', 'logistique', 'garage', 'ferme', 'salon', 'spa', 'evenementiel', 'photographe', 'saas', 'musicien', 'blog-createur', 'portfolio', 'association', 'startup', 'cooperative', 'immobilier-annonces', 'immobilier-prestige', 'immobilier-promoteur', 'voyage-aventure', 'voyage-destination', 'voyage-croisiere', 'ferme-cueillette', 'ferme-domaine', 'ferme-agro', 'evenementiel-festival', 'evenementiel-lieu', 'agence-studio', 'agence-communication', 'artisan-renovation', 'artisan-paysagiste', 'transport-demenagement', 'transport-chauffeur', 'beaute-institut', 'beaute-ongles', 'boutique-mode', 'boutique-beaute', 'boutique-epicerie', 'boutique-tech', 'boutique-maison', 'boutique-bijoux'];

    public static function path(string $file = ''): string
    {
        return rtrim((string) config('geniuspress.catalog.photos_path'), '/\\').($file !== '' ? '/'.$file : '');
    }

    /** Fichier de la photo d'un emplacement, s'il a été téléchargé. */
    public static function file(string $slot): ?string
    {
        // Captures d'écran des démonstrations (vitrine) : dist/website/captures/{modèle}.jpg.
        if (str_starts_with($slot, 'capture-')) {
            $file = base_path('dist/website/captures/'.substr($slot, 8).'.jpg');

            return preg_match('/^capture-[a-z0-9-]{2,80}$/', $slot) && is_file($file) ? $file : null;
        }
        $file = self::path('files/'.$slot.'.jpg');

        return preg_match('/^[a-z0-9-]{2,80}$/', $slot) && is_file($file) ? $file : null;
    }

    public static function read(string $name): array
    {
        $data = json_decode((string) @file_get_contents(self::path($name.'.json')), true);

        return is_array($data) ? $data : [];
    }

    public static function write(string $name, array $data): void
    {
        @mkdir(self::path(), 0775, true);
        ksort($data);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
        // Sous Windows, le fichier peut être verrouillé un instant par un autre programme (antivirus, éditeur).
        retry(40, fn () => file_put_contents(self::path($name.'.json'), $json), 500);
    }

    /** Mots trop vagues pour une recherche courte. */
    private const STOPWORDS = ['a', 'an', 'the', 'of', 'in', 'on', 'at', 'to', 'for', 'with', 'and', 'or', 'by', 'from', 'our', 'their', 'its', 'his', 'her', 'during', 'into', 'over', 'under', 'near', 'some', 'two', 'three', 'four', 'several', 'group', 'people', 'person'];

    /**
     * Requêtes de recherche d'un emplacement, de la plus précise à la plus générale :
     * ses mots-clés (queries.json) s'ils existent, sinon son texte alternatif en anglais
     * avec le contexte du secteur, puis ses mots principaux, puis le contexte seul.
     * Les portraits d'équipe (« [Prénom Nom] ») cherchent un portrait.
     *
     * @return list<string>
     */
    public static function queries(string $slot, string $alt, string $sector): array
    {
        $context = self::CONTEXT[$sector] ?? 'africa';
        $chosen = trim((string) (self::read('queries')[$slot] ?? ''));
        if ($chosen !== '') {
            $words = explode(' ', $chosen);

            return array_values(array_unique(array_filter([$chosen, count($words) > 2 ? implode(' ', array_slice($words, 0, 2)) : null, $context])));
        }
        $international = in_array($sector, self::INTERNATIONAL, true);
        if (str_contains($slot, '-equipe-') || str_contains($slot, '-team-') || str_starts_with(trim($alt), '[')) {
            return $international
                ? array_values(array_unique(['professional portrait '.$context, 'professional portrait', 'portrait']))
                : array_values(array_unique(['african professional portrait '.str_replace('african ', '', $context), 'african professional portrait', 'african portrait']));
        }
        $alt = strtolower(trim(preg_replace('/\s+/', ' ', preg_replace('/\[[^\]]*\]|[^\pL\pN\s-]/u', ' ', $alt))));
        $words = array_values(array_filter(explode(' ', $alt), fn ($w) => strlen($w) > 2 && ! in_array($w, self::STOPWORDS, true)));

        return array_values(array_unique(array_filter([
            trim($alt.' '.$context),
            trim(implode(' ', array_slice($words, 0, 2)).($international ? '' : ' african')),
            $context,
        ])));
    }

    public static function query(string $slot, string $alt, string $sector): string
    {
        return self::queries($slot, $alt, $sector)[0];
    }
}
