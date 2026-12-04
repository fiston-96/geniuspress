<?php

namespace App\Templates;

use App\Templates\Kit as K;
use App\Templates\ThemeLibrary\Archives;
use App\Templates\ThemeLibrary\Footers;
use App\Templates\ThemeLibrary\Headers;
use App\Templates\ThemeLibrary\NotFound;
use App\Templates\ThemeLibrary\Parts;
use App\Templates\ThemeLibrary\Searches;
use App\Templates\ThemeLibrary\Singles;

/**
 * Modèles de thème prêts à l'emploi : en-têtes, pieds de page, articles, page des articles
 * (blog), recherche et page 404, douze de chaque. Un clic les ajoute aux gabarits du site,
 * puis tout se modifie dans le builder. Comme les blocs des modèles de sites, ils n'utilisent
 * que les couleurs globales : ils prennent les couleurs du site.
 *
 * Les modèles sont décrits par type dans app/Templates/ThemeLibrary/ (pièces communes : Parts).
 */
final class ThemeLibrary
{
    public const TYPES = ['header', 'footer', 'single', 'archive', 'search', 'not_found'];

    /** Fichier qui décrit les modèles de chaque type. */
    private const GROUPS = [
        'header' => Headers::class,
        'footer' => Footers::class,
        'single' => Singles::class,
        'archive' => Archives::class,
        'search' => Searches::class,
        'not_found' => NotFound::class,
    ];

    /**
     * @return list<array{id: string, type: string, name: string, description: string, content: array}>
     */
    public static function all(string $lang = 'fr'): array
    {
        $parts = new Parts($lang);
        $items = [];
        foreach (self::GROUPS as $type => $group) {
            foreach ($group::items($parts) as [$id, $name, $description, $build]) {
                // Identifiants des éléments propres à chaque modèle, distincts de ceux des pages
                // des modèles de sites (c000000001…) et des autres modèles de la bibliothèque.
                K::reset('t'.substr(md5($id), 0, 4));
                $items[] = ['id' => $id, 'type' => $type, 'name' => $name, 'description' => $description, 'content' => ['version' => 2, 'elements' => $build()]];
            }
        }

        return $items;
    }

    public static function find(string $id, string $lang = 'fr'): ?array
    {
        return collect(self::all($lang))->firstWhere('id', $id);
    }
}
