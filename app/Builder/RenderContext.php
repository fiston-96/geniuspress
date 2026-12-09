<?php

namespace App\Builder;

use App\Models\Media;
use App\Site\SiteContext;

/**
 * Contexte passé aux widgets pendant le rendu : collecte du CSS (par appareil),
 * des polices utilisées, et accès aux médias de la page (préchargés en une
 * seule requête).
 */
class RenderContext
{
    /** @var array<string, string[]> règles CSS par appareil */
    private array $css = ['desktop' => [], 'tablet' => [], 'mobile' => []];

    /** @var array<string, true> */
    private array $fonts = [];

    /** @var string[] CSS déjà assemblé (contenu d'un article inclus dans un gabarit) */
    private array $embedded = [];

    /**
     * Identifiants HTML déjà pris par les autres parties de la page (contenu, en-tête…) : un élément
     * qui porte le même est renommé (Renderer::htmlId), sinon le CSS de l'un s'appliquerait à l'autre.
     *
     * @var array<string, true>
     */
    public array $taken = [];

    /** @var array<string, true> identifiants HTML produits par ce rendu */
    public array $used = [];

    /** Suffixe des identifiants renommés (« h » en-tête, « f » pied de page, « p » popup). */
    public string $scope = 'x';

    /**
     * @param  array<int, Media>  $media
     * @param  int|null  $pageId  page rendue (pour les formulaires), null dans un aperçu sans page
     * @param  SiteContext|null  $site  ce que regarde le visiteur (article, archive…), pour les widgets dynamiques
     */
    public function __construct(private array $media = [], public readonly ?int $pageId = null, public readonly ?SiteContext $site = null, public readonly ?string $owner = null) {}

    /**
     * Démonstration du catalogue (/catalogue/{modèle}) : les formulaires montrent leurs champs
     * comme sur un vrai site, mais rien n'est envoyé (aucun document ne les reçoit).
     */
    public static bool $demo = false;

    /** Document qui reçoit les formulaires de ce rendu (« page:12 », « layout:3 »), ou null dans un aperçu sans document. */
    public function formOwner(): ?string
    {
        return $this->owner ?? ($this->pageId ? 'page:'.$this->pageId : null);
    }

    /** Les formulaires s'affichent-ils ? Oui sur un document publié et en démonstration du catalogue. */
    public function showsForms(): bool
    {
        return $this->formOwner() !== null || self::$demo;
    }

    /** Attributs method/action d'un formulaire ; en démonstration, l'envoi est bloqué. */
    public function formTarget(string $route): string
    {
        if ($this->formOwner() === null && self::$demo) {
            return 'method="post" action="#" onsubmit="return false" data-gp-demo';
        }

        return 'method="post" action="'.e(route($route)).'"';
    }

    /** Ajoute le résultat d'un autre rendu (CSS et polices), par exemple le contenu d'un article. */
    public function embed(array $rendered): void
    {
        if (($rendered['css'] ?? '') !== '') {
            $this->embedded[] = $rendered['css'];
        }
        foreach ($rendered['fonts'] ?? [] as $font) {
            $this->fonts[$font] = true;
        }
    }

    /**
     * Ajoute une règle CSS pour l'élément #gp-{id}{suffixe}.
     * Les valeurs nulles ou vides sont ignorées.
     *
     * $device : false ou « desktop » (tous les écrans), « tablet » (1024 px et moins),
     * true ou « mobile » (767 px et moins). Pour le survol, utilisez le suffixe « :hover ».
     */
    public function rule(string $id, array $props, bool|string $device = false, string $suffix = ''): void
    {
        $device = match ($device) {
            true => 'mobile',
            false => 'desktop',
            default => $device,
        };
        $props = array_filter($props, fn ($v) => $v !== null && $v !== '');
        if (! $props || ! isset($this->css[$device])) {
            return;
        }
        if ($device === 'desktop') {
            foreach ($props as $k => $v) {
                $props[$k] = self::fit($k, (string) $v);
            }
        }
        $body = implode(';', array_map(fn ($k, $v) => $k.':'.self::value((string) $v), array_keys($props), $props));
        $this->css[$device][] = "#gp-{$id}{$suffix}{{$body}}";
    }

    /** CSS déjà limité à un élément (CSS personnalisé) : ajouté tel quel, couleurs globales comprises. */
    public function raw(string $css): void
    {
        if ($css !== '') {
            $this->css['desktop'][] = self::value($css);
        }
    }

    /**
     * Réglage réglable par appareil (« font_size », « font_size_tablet », « font_size_mobile ») :
     * $props reçoit la valeur et renvoie les propriétés CSS.
     */
    public function responsive(string $id, array $settings, string $key, callable $props, string $suffix = ''): void
    {
        foreach (Schema::DEVICES as $device => $sfx) {
            $v = $settings[$key.$sfx] ?? null;
            if ($v !== null && $v !== '') {
                $this->rule($id, self::fluid($props($v), $settings, $key, $device, $v), $device, $suffix);
            }
        }
    }

    /** Largeur d'écran (px) à laquelle la taille réglée pour l'ordinateur est atteinte (écran de 24 pouces). */
    public const FLUID_WIDE = 1920;

    /** Propriétés dont la valeur en px réglée pour l'ordinateur suit l'écran (voir fit()). */
    public const FIT = [
        'font-size', 'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'gap', 'row-gap', 'column-gap', 'min-height', 'height', 'width', 'max-width',
    ];

    /**
     * Proportions de l'ordinateur sur les portables : les tailles réglées pour l'ordinateur sont
     * pensées pour un écran de 1920 px (24 pouces) ; un portable de 14 ou 15,6 pouces affiche
     * 1280 à 1536 px, et les mêmes px y paraissent énormes. Une valeur en px devient
     * « V × --gp-u », l'unité fluide de site.css (1 px à 1920 px de large, 0,8 px à 1280 px et
     * moins), comme un zoom. Le texte ne descend pas sous 16 px ; les petites valeurs (8 px et
     * moins : bordures, petits écarts) ne bougent pas. Sans site.css, --gp-u vaut 1 px.
     * Miroir de fit() dans resources/js/builder/style.js.
     */
    public static function fit(string $property, string $value): string
    {
        if (! in_array($property, self::FIT, true)) {
            return $value;
        }
        $tokens = explode(' ', trim($value));
        foreach ($tokens as $t) {
            if ($t !== '0' && ! preg_match('/^-?\d*\.?\d+px$/', $t)) {
                return $value;
            }
        }
        if ($property === 'font-size') {
            $v = (float) $value;

            return count($tokens) === 1 && $v > 16 ? 'max(16px, calc('.self::number($v).' * var(--gp-u, 1px)))' : $value;
        }

        return implode(' ', array_map(function (string $t) {
            $v = (float) $t;

            return abs($v) > 8 ? 'calc('.self::number($v).' * var(--gp-u, 1px))' : $t;
        }, $tokens));
    }

    private static function number(float $v): string
    {
        return rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
    }

    /**
     * Taille de texte fluide : quand une taille est réglée pour deux appareils (ordinateur et
     * tablette, ou tablette et mobile), elle glisse de l'une à l'autre selon la largeur réelle
     * de l'écran au lieu de sauter au seuil (écrans de 14 pouces, tablettes en paysage).
     * Miroir de fluid() dans resources/js/builder/style.js.
     */
    public static function fluid(array $props, array $settings, string $key, string $device, mixed $value): array
    {
        if (! isset($props['font-size']) || ! is_numeric($value) || $props['font-size'] !== $value.'px') {
            return $props;
        }
        $devices = array_keys(Schema::DEVICES);
        foreach (array_slice($devices, array_search($device, $devices, true) + 1) as $smaller) {
            $small = $settings[$key.Schema::DEVICES[$smaller]] ?? null;
            if ($small === null || $small === '') {
                continue;
            }
            if (is_numeric($small) && $small < $value) {
                $lo = Schema::BREAKPOINTS[$smaller];
                $hi = $device === 'desktop' ? self::FLUID_WIDE : Schema::BREAKPOINTS['tablet'];
                $props['font-size'] = "clamp({$small}px, calc({$small}px + ".($value - $small)." * (100vw - {$lo}px) / ".($hi - $lo)."), {$value}px)";
            }
            break;
        }

        return $props;
    }

    /** Réglages de Schema::TYPOGRAPHY appliqués à #gp-{id}{suffixe}. */
    public function typography(string $id, array $s, string $suffix = ''): void
    {
        $this->rule($id, [
            'font-family' => isset($s['font_family']) ? $this->fontFamily($s['font_family']) : null,
            'font-weight' => $s['font_weight'] ?? null,
            'font-style' => $s['font_style'] ?? null,
            'text-transform' => $s['text_transform'] ?? null,
        ], false, $suffix);
        $this->responsive($id, $s, 'line_height', fn ($v) => ['line-height' => $v], $suffix);
        $this->responsive($id, $s, 'letter_spacing', fn ($v) => ['letter-spacing' => $v], $suffix);
    }

    /** Valeur CSS d'une police (« global:heading », « Poppins »…), chargée automatiquement. */
    public function fontFamily(string $family): string
    {
        return match ($family) {
            'global:heading' => 'var(--gp-heading-font)',
            'global:body' => 'var(--gp-font)',
            default => $this->useFont($family),
        };
    }

    private function useFont(string $family): string
    {
        $this->fonts[$family] = true;

        return "'".str_replace("'", '', $family)."', system-ui, sans-serif";
    }

    /** @return string[] polices à charger en plus de celles du site */
    public function fonts(): array
    {
        return array_keys($this->fonts);
    }

    /** Remplace les couleurs globales (« global:primary ») par leur variable CSS. */
    public static function value(string $v): string
    {
        return str_contains($v, 'global:')
            ? preg_replace_callback('/global:([a-z0-9-]+)/', fn ($m) => self::globalColor($m[1]), $v)
            : $v;
    }

    public static function globalColor(string $name): string
    {
        return in_array($name, ['primary', 'secondary', 'accent'], true) ? "var(--gp-{$name})" : "var(--gp-color-{$name})";
    }

    public static function px(?int $v): ?string
    {
        return $v === null ? null : $v.'px';
    }

    public function media(?int $id): ?Media
    {
        return $id ? ($this->media[$id] ?? null) : null;
    }

    /** @return array<int, Media> médias préchargés pour ce rendu */
    public function mediaItems(): array
    {
        return $this->media;
    }

    /** Remplace #gp-{id} par #{ancre} dans les règles déjà collectées. */
    public function renameId(string $id, string $htmlId): void
    {
        $pattern = '/#gp-'.preg_quote($id, '/').'(?![\w-])/';
        // Une ancre qui commence par un chiffre (« 2024 ») s'échappe en CSS : #\32 024.
        $selector = '#'.(preg_match('/^\d/', $htmlId) ? '\3'.$htmlId[0].' '.substr($htmlId, 1) : $htmlId);
        foreach ($this->css as $device => $lines) {
            $this->css[$device] = preg_replace_callback($pattern, fn () => $selector, $lines);
        }
    }

    public function stylesheet(): string
    {
        // Le CSS inclus (contenu d'un article) vient d'abord : celui du gabarit peut le compléter.
        $css = implode("\n", [...$this->embedded, ...$this->css['desktop']]);
        foreach (Schema::BREAKPOINTS as $device => $max) {
            if ($this->css[$device]) {
                $css .= "\n@media (max-width: {$max}px) {\n".implode("\n", $this->css[$device])."\n}";
            }
        }

        return $css;
    }
}
