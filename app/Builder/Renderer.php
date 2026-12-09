<?php

namespace App\Builder;

use App\Models\Media;
use App\Plugins\Hooks;
use App\Site\SiteContext;
use Throwable;

/**
 * Transforme l'arbre JSON d'une page en HTML + CSS.
 * Les conteneurs et les réglages communs sont rendus ici ; chaque widget est
 * rendu par sa classe, trouvée dans le WidgetRegistry (cœur ou plugin).
 */
class Renderer
{
    public function __construct(private ContentSanitizer $sanitizer, private WidgetRegistry $widgets) {}

    /**
     * @param  string|null  $owner  document qui reçoit les formulaires (« page:12 », « layout:3 »)
     * @param  array<string, true>  $taken  identifiants HTML déjà pris par les autres parties de la page
     * @param  string  $scope  suffixe des identifiants renommés (« h », « f », « p »)
     * @return array{html: string, css: string, fonts: string[], ids: string[]}
     */
    public function render(mixed $content, ?int $pageId = null, ?SiteContext $site = null, ?string $owner = null, array $taken = [], string $scope = 'x'): array
    {
        $tree = $this->sanitizer->sanitize($content);
        $tree = Hooks::filter('page.content', $tree);
        $ctx = new RenderContext($this->preloadMedia($tree['elements'] ?? []), $pageId, $site, $owner);
        $ctx->taken = $taken;
        $ctx->scope = $scope;

        $html = self::responsiveImages($this->children($tree['elements'] ?? [], null, 0, $ctx), $ctx->mediaItems());

        return ['html' => $html, 'css' => $ctx->stylesheet(), 'fonts' => $ctx->fonts(), 'ids' => array_keys($ctx->used)];
    }

    /**
     * Images de la médiathèque qui ont des versions réduites (App\Support\ImageVariants) :
     * « srcset » ajouté, le navigateur télécharge la taille utile à l'écran.
     *
     * @param  array<int, Media>  $media
     */
    public static function responsiveImages(string $html, array $media): string
    {
        $sets = [];
        foreach ($media as $item) {
            if ($set = $item->srcset()) {
                $sets[e($item->url)] = $set;
            }
        }
        if (! $sets || ! str_contains($html, '<img')) {
            return $html;
        }

        return preg_replace_callback('/<img\b[^>]*>/i', function ($m) use ($sets) {
            $tag = $m[0];
            if (str_contains($tag, 'srcset=') || ! preg_match('/\ssrc="([^"]+)"/', $tag, $src) || ! isset($sets[$src[1]])) {
                return $tag;
            }

            return substr($tag, 0, 4).' srcset="'.e($sets[$src[1]]).'" sizes="(max-width: 768px) 100vw, 75vw"'.substr($tag, 4);
        }, $html);
    }

    /** Parcourt tous les éléments de l'arbre, conteneurs compris. */
    public static function walk(array $elements, callable $fn, ?array $parent = null): void
    {
        foreach ($elements as $node) {
            $fn($node, $parent);
            if (($node['type'] ?? null) === 'container') {
                self::walk($node['children'] ?? [], $fn, $node);
            }
        }
    }

    /** Charge en une requête tous les médias référencés par un réglage « media_id » (ou « cover_media_id »…). */
    private function preloadMedia(array $elements): array
    {
        $ids = [];
        // « media_id » peut aussi se trouver dans une liste (images d'une galerie, photos d'une équipe…).
        $collect = function (array $values) use (&$collect, &$ids) {
            foreach ($values as $key => $value) {
                if (is_string($key) && str_ends_with($key, 'media_id') && is_int($value) && $value > 0) {
                    $ids[] = $value;
                } elseif (is_array($value)) {
                    $collect($value);
                }
            }
        };
        self::walk($elements, fn ($node) => $collect($node['settings'] ?? []));

        return $ids ? Media::query()->whereIn('id', array_unique($ids))->get()->keyBy('id')->all() : [];
    }

    private function children(array $nodes, ?array $parent, int $depth, RenderContext $ctx): string
    {
        $html = '';
        foreach ($nodes as $node) {
            $html .= $node['type'] === 'container'
                ? $this->container($node, $parent, $depth, $ctx)
                : $this->widget($node, $parent, $ctx);
        }

        return $html;
    }

    private function container(array $node, ?array $parent, int $depth, RenderContext $ctx): string
    {
        $o = $node['settings'];
        ElementStyle::apply($node, $parent, array_keys(Schema::STYLE), $ctx);
        ElementStyle::container($node, $depth, $ctx);

        $inner = $this->children($node['children'], $node, $depth + 1, $ctx);
        $overlay = isset($o['overlay_color']) ? '<div class="gp-overlay"></div>' : '';
        // Calques de fond, sous le contenu : vidéo, voile, séparateurs de formes.
        if (isset($o['background_video']) && preg_match('#^(https?://|/(?!/))#i', $o['background_video'])) {
            $overlay = '<div class="gp-bg-video'.(empty($o['background_video_mobile']) ? ' gp-bg-video--no-mobile' : '').'" aria-hidden="true">'
                .'<video src="'.e($o['background_video']).'" autoplay muted loop playsinline preload="metadata"></video></div>'.$overlay;
        }
        if (isset($o['particles'])) {
            // Toile dessinée par site.js ; la couleur passe par « color » (couleurs globales comprises).
            $overlay .= '<canvas class="gp-particles" data-gp-particles="'.e($o['particles']).'" data-count="'.($o['particles_count'] ?? 60).'" data-speed="'.($o['particles_speed'] ?? 3).'"'
                .(isset($o['particles_color']) ? ' style="color:'.e(RenderContext::value($o['particles_color'])).'"' : '').' aria-hidden="true"></canvas>';
        }
        foreach (['top', 'bottom'] as $side) {
            if (isset($o['shape_'.$side])) {
                $overlay .= Shapes::layer($o['shape_'.$side], $side);
            }
        }
        $tag = $o['tag'] ?? 'div';

        return "<{$tag} id=\"{$this->htmlId($node, $ctx)}\" class=\"{$this->classes($node, 'gp-el gp-con')}\">{$overlay}<div class=\"gp-con-inner\">{$inner}</div></{$tag}>\n";
    }

    private function widget(array $node, ?array $parent, RenderContext $ctx): string
    {
        $type = $this->widgets->get($node['type']);
        if (! $type) {
            return ''; // Widget d'un plugin désactivé : on ne l'affiche pas, sans casser la page.
        }

        ElementStyle::apply($node, $parent, $this->widgets->styleKeys($node['type']), $ctx);

        try {
            $inner = $type->render($node['settings'], $node['id'], $ctx);
            // Balises dynamiques ({{site.name}}, {{page.title}}…) dans les textes du widget.
            $inner = DynamicTags::replace($inner, $ctx->site);
        } catch (Throwable $e) {
            // Un widget de plugin défaillant ne doit pas faire tomber toute la page.
            report($e);
            $inner = '';
        }

        return "<div id=\"{$this->htmlId($node, $ctx)}\" class=\"{$this->classes($node, 'gp-el gp-widget gp-'.$node['type'])}\">{$inner}</div>";
    }

    /** Une ancre (#contact) remplace l'identifiant technique de l'élément. */
    private function htmlId(array $node, RenderContext $ctx): string
    {
        if (isset($node['settings']['css_id'])) {
            $ctx->renameId($node['id'], $node['settings']['css_id']);
            $ctx->used[$node['settings']['css_id']] = true;

            return e($node['settings']['css_id']);
        }

        // Même identifiant qu'un élément d'une autre partie de la page (en-tête de la bibliothèque
        // ajouté à un site fait d'un modèle, par exemple) : renommé, avec son CSS.
        $html = 'gp-'.$node['id'];
        if (isset($ctx->taken[$html])) {
            $n = 1;
            do {
                $alt = $html.'-'.$ctx->scope.($n++ > 1 ? $n - 1 : '');
            } while (isset($ctx->taken[$alt]) || isset($ctx->used[$alt]));
            $ctx->renameId($node['id'], $alt);
            $html = $alt;
        }
        $ctx->used[$html] = true;

        return $html;
    }

    private function classes(array $node, string $base): string
    {
        $o = $node['settings'];
        foreach (['desktop', 'tablet', 'mobile'] as $device) {
            if (! empty($o['hide_'.$device])) {
                $base .= ' gp-hide-'.$device;
            }
        }
        // Animations (site.css) : apparition à l'écran, déclenchée par le script du site, et effet au survol.
        if (isset($o['entrance'])) {
            $base .= ' gp-anim gp-anim--'.$o['entrance'].(! empty($o['entrance_repeat']) ? ' gp-anim--repeat' : '');
        }
        if (isset($o['hover_effect'])) {
            $base .= ' gp-hv gp-hv--'.$o['hover_effect'];
        }
        // Défilement : élément collant, effet lié à la position, parallaxe de l'image de fond.
        if (isset($o['sticky'])) {
            $base .= ' gp-sticky gp-sticky--'.$o['sticky'];
        }
        if (isset($o['scroll_effect'])) {
            $base .= ' gp-sc gp-sc--'.$o['scroll_effect'];
        }
        if (isset($o['background_parallax'], $o['background_image']) && ($o['background_type'] ?? 'classic') !== 'gradient') {
            $base .= ' gp-parallax';
        }
        if (isset($o['css_classes'])) {
            $base .= ' '.$o['css_classes'];
        }

        return e($base);
    }
}
