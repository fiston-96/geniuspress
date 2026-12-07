<?php

namespace App\Templates;

use App\Transfer\SiteExporter;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Construit un modèle du catalogue : une archive au format d'export de site
 * (pages en français et en anglais, réglages de design, menus, illustrations),
 * installable comme n'importe quelle sauvegarde, et sa fiche pour l'index.
 *
 * Un modèle = un pack de secteur (templates/sectors/{pack}.php : les pages et
 * leurs textes) + un thème (couleurs, polices, variantes des blocs).
 */
final class TemplateBuilder
{
    public const LOCALES = ['fr', 'en'];

    public const CATALOG_VERSION = 1;

    public function __construct(private string $sectorsPath) {}

    /** Charge un pack de secteur : ['sector' => […], 'build' => fn (string $lang, Theme $theme, array $options) => […]]. */
    public function pack(string $name): array
    {
        $file = $this->sectorsPath.'/'.$name.'.php';
        if (! preg_match('/^[a-z0-9-]+$/', $name) || ! is_file($file)) {
            throw new RuntimeException("Pack de secteur introuvable : {$name}");
        }

        return require $file;
    }

    /**
     * Options de construction d'un pack déclarées par ses modèles dans le catalogue (variante
     * d'accueil « layout »…), sans doublon ; au moins [[]]. Sert aux vérifications et aux photos,
     * qui doivent passer par toutes les variantes.
     *
     * @return list<array>
     */
    public static function packOptions(string $name, ?array $catalog = null): array
    {
        $catalog ??= require base_path('templates/catalog.php');
        $options = [];
        foreach ($catalog as $def) {
            if (($def['pack'] ?? $def['sector']) === $name) {
                $options[json_encode($def['options'] ?? [])] = $def['options'] ?? [];
            }
        }

        return array_values($options) ?: [[]];
    }

    /**
     * @param  array{sector: string, pack?: string, theme: Theme, name: array, description: array, tags?: array, options?: array}  $def
     * @return array fiche de l'index du catalogue
     */
    public function build(string $id, array $def, string $outputDir): array
    {
        Kit::reset();
        $pack = $this->pack($def['pack'] ?? $def['sector']);
        $theme = $def['theme'];

        $pages = [];
        $terms = [];
        $posts = [];
        $layouts = [];
        $blog = ['locales' => [], 'per_page' => 9];
        $navigation = ['header' => ['enabled' => true, 'sticky' => true, 'style' => $def['header_style'] ?? 'light', 'cta_url' => null], 'footer' => ['enabled' => true, 'credit' => true], 'locales' => []];
        $summary = [];
        $navigations = [];
        $shop = [];
        $typography = [];
        foreach (self::LOCALES as $lang) {
            $site = ($pack['build'])($lang, $theme, $def['options'] ?? []);
            $prefix = $lang === 'fr' ? '' : '/'.$lang;
            foreach ($site['pages'] as $page) {
                $pages[] = array_filter([
                    // Page protégée : mot de passe par défaut, haché à l'installation (à changer ensuite).
                    'access_password' => $page['password'] ?? null,
                ]) + [
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'locale' => $lang,
                    'status' => 'published',
                    'is_home' => $page['home'] ?? false,
                    'translation_group' => 'tpl-'.$id.'-'.$page['key'],
                    'meta_title' => $page['meta_title'] ?? null,
                    'meta_description' => $page['description'] ?? null,
                    'content' => ['version' => 2, 'elements' => $this->localize($page['sections'], $prefix)],
                ];
                $summary[$page['key']]['title'][$lang] = $page['title'];
            }
            $navigations[$lang] = [$site['navigation'], $prefix];
            // Le message de la barre d'annonce ne sert qu'à l'en-tête de la bibliothèque (ThemeParts).
            $navigation['locales'][$lang] = $this->localize(array_diff_key($site['navigation'], ['announcement' => 1]), $prefix);
            if (! empty($site['blog'])) {
                $this->blog($id, $lang, $prefix, $theme, $site['blog'], $blog, $terms, $posts, $layouts);
            }
            // Boutique en ligne : produits de démonstration (mêmes identifiants dans chaque langue).
            if (! empty($site['shop'])) {
                $shop['locales'][$lang] = $site['shop'];
                // Boutons des pages de la boutique (panier, fiche produit) : la forme de ceux du modèle.
                $typography = ($site['typography'] ?? []) + ['buttons' => ['radius' => $theme->buttonRadius()]];
            }
        }

        // Photo libre de droits choisie pour l'emplacement, sinon illustration d'attente.
        $media = [];
        $files = [];
        $credits = [];
        $allCredits = PhotoLibrary::read('credits');
        foreach (Kit::slots() as $slot => $info) {
            $photo = PhotoLibrary::file($slot);
            $name = $slot.($photo ? '.jpg' : '.svg');
            $media[] = ['id' => $info['id'], 'file' => 'media/'.$name, 'path' => 'templates/'.$name, 'original_name' => $name, 'alt' => $info['alt']];
            $files['media/'.$name] = $photo ? (string) file_get_contents($photo) : Placeholder::svg($theme, $info['icon'], $id.'/'.$slot);
            if ($photo && isset($allCredits[$slot])) {
                $credits[] = ['slot' => $slot] + array_intersect_key($allCredits[$slot], array_flip(['source', 'photographer', 'photographer_url', 'url', 'license']));
            }
        }
        // Fichiers d'exemple (son, animation, PDF) fabriqués pour ce modèle.
        foreach (Kit::files() as $name => $info) {
            $file = $name.'.'.$info['ext'];
            $media[] = ['id' => $info['id'], 'file' => 'media/'.$file, 'path' => 'templates/'.$file, 'original_name' => $file, 'alt' => $info['alt']];
            $files['media/'.$file] = Assets::make($info['make'], $theme);
        }

        // En-tête et pied de page de la bibliothèque du thème, adaptés au modèle (après les médias :
        // la bibliothèque remet Kit à zéro pour chacun de ses modèles).
        foreach ($navigations as $lang => [$nav, $prefix]) {
            foreach (ThemeParts::layouts($def['parts'] ?? [], $lang, $nav, $theme, $prefix) as $layout) {
                $layouts[] = ['name' => $layout['name'], 'type' => $layout['type'], 'content' => $this->localize($layout['content'], $prefix)]
                    + ['id' => count($layouts) + 1, 'locale' => $lang, 'status' => 'published', 'priority' => 0, 'conditions' => [['mode' => 'include', 'target' => 'all']]];
            }
        }

        $settings = $theme->settings() + ['navigation' => $navigation, 'locales' => self::LOCALES] + ($blog['locales'] ? ['blog' => $blog] : []) + ($typography ? ['typography' => $typography] : []);

        @mkdir($outputDir, 0775, true);
        $path = $outputDir.'/'.$id.'.zip';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Impossible d'écrire {$path}");
        }
        $json = fn ($d) => json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $zip->addFromString('manifest.json', $json([
            'format' => SiteExporter::FORMAT,
            'format_version' => SiteExporter::FORMAT_VERSION,
            'geniuspress_version' => config('geniuspress.version'),
            'generator' => 'geniuspress:templates',
            'template' => ['id' => $id, 'sector' => $def['sector'], 'name' => $def['name']],
        ]));
        $zip->addFromString('settings.json', $json($settings));
        $zip->addFromString('pages.json', $json($pages));
        $zip->addFromString('media.json', $json($media));
        $zip->addFromString('terms.json', $json($terms));
        $zip->addFromString('posts.json', $json($posts));
        $zip->addFromString('layouts.json', $json($layouts));
        if ($shop) {
            $zip->addFromString('shop.json', $json($shop));
        }
        foreach ($files as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();

        return [
            'id' => $id,
            'sector' => $def['sector'],
            'name' => $def['name'],
            'description' => $def['description'],
            'tags' => $def['tags'] ?? [],
            'colors' => array_intersect_key($theme->colors, array_flip(['primary', 'secondary', 'accent', 'light'])),
            'fonts' => array_values(array_unique(array_filter([$theme->font, $theme->headingFont]))),
            'style' => ['hero' => $theme->hero, 'cards' => $theme->cards, 'buttons' => $theme->buttons]
                + array_filter(['header' => $def['parts']['header'] ?? null, 'footer' => $def['parts']['footer'] ?? null]),
            'locales' => self::LOCALES,
            'pages' => array_map(fn ($key, $p) => ['key' => $key, 'title' => $p['title']], array_keys($summary), $summary),
            'posts' => intdiv(count($posts), count(self::LOCALES)),
            'products' => count($shop['locales']['fr']['products'] ?? []),
            'photos' => count($media),
            // Photos libres de droits (licences Pixabay ou Pexels : usage libre, crédit apprécié) ; le reste est illustré.
            'credits' => $credits,
            'file' => $id.'.zip',
            'size' => filesize($path),
            'sha256' => hash_file('sha256', $path),
        ];
    }

    /**
     * Blog d'un modèle dans une langue : réglage (adresse, titre), catégories,
     * articles d'exemple (photos du pack) et gabarits « Article » et « Archive ».
     * $data : base, title, categories [clé => nom ou [nom, description]], posts [[key, slug, title, excerpt, category, photo, body, heading?, quote?, tags?]],
     * layout (options des gabarits des médias, voir MediaBlocks::blogLayouts), interval (jours entre deux articles, 14 par défaut).
     */
    private function blog(string $id, string $lang, string $prefix, Theme $theme, array $data, array &$blog, array &$terms, array &$posts, array &$layouts): void
    {
        $T = fn (string $fr, string $en) => $lang === 'fr' ? $fr : $en;
        $blog['locales'][$lang] = ['base' => $data['base'], 'title' => $data['title']];

        $termIds = [];
        foreach ($data['categories'] as $key => $category) {
            // Une catégorie : son nom, ou [nom, description] (affichée par les cartes de catégories).
            [$name, $description] = (array) $category + [1 => null];
            $termIds[$key] = count($terms) + 1;
            $terms[] = array_filter(['id' => $termIds[$key], 'taxonomy' => 'category', 'name' => $name, 'slug' => Str::slug($name), 'description' => $description, 'locale' => $lang, 'translation_group' => 'tpl-'.$id.'-cat-'.$key]);
        }
        foreach (array_values($data['posts']) as $i => $p) {
            $tags = [];
            foreach ($p['tags'] ?? [] as $tag) {
                $tagId = collect($terms)->first(fn ($t) => $t['taxonomy'] === 'tag' && $t['locale'] === $lang && $t['name'] === $tag)['id'] ?? null;
                if (! $tagId) {
                    $tagId = count($terms) + 1;
                    $terms[] = ['id' => $tagId, 'taxonomy' => 'tag', 'name' => $tag, 'slug' => Str::slug($tag), 'locale' => $lang, 'translation_group' => 'tpl-'.$id.'-tag-'.Str::slug($tag)];
                }
                $tags[] = $tagId;
            }
            $photo = Kit::photoFields(...$p['photo']);
            $posts[] = [
                'id' => count($posts) + 1,
                'title' => $p['title'],
                'slug' => $p['slug'],
                'locale' => $lang,
                'translation_group' => 'tpl-'.$id.'-post-'.$p['key'],
                'status' => 'published',
                'excerpt' => $p['excerpt'],
                'featured_media_id' => $photo['media_id'],
                // Articles récents : le premier il y a 3 jours, puis toutes les deux semaines
                // (ou selon le rythme du blog : « interval » jours, un média publie chaque jour).
                'published_at' => now()->startOfDay()->subDays(3 + ($data['interval'] ?? 14) * $i)->setTime(9, 0)->toIso8601String(),
                'content' => $this->localize(BlogKit::body($p['body'], $p['heading'] ?? null, $p['quote'] ?? null), $prefix),
                'terms' => [...(isset($termIds[$p['category']]) ? [$termIds[$p['category']]] : []), ...$tags],
            ];
        }
        foreach (MediaBlocks::blogLayouts(BlogKit::layouts($theme, $T), $theme, $T, $data['layout'] ?? []) as $layout) {
            $layouts[] = $layout + ['id' => count($layouts) + 1, 'locale' => $lang, 'status' => 'published', 'priority' => 0, 'conditions' => [['mode' => 'include', 'target' => 'all']]];
        }
    }

    /**
     * Les liens internes des packs sont écrits pour le français (« /contact ») ;
     * en anglais, ils reçoivent le préfixe de langue (« /en/contact »).
     */
    private function localize(array $tree, string $prefix): array
    {
        if ($prefix === '') {
            return $tree;
        }
        array_walk_recursive($tree, function (&$v, $k) use ($prefix) {
            if (in_array($k, ['url', 'link', 'button_url', 'cta_url'], true) && is_string($v) && preg_match('#^/(?!/|storage/)#', $v)) {
                $v = $v === '/' ? $prefix : $prefix.$v;
            }
        });

        return $tree;
    }
}
