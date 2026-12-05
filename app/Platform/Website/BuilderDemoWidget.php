<?php

namespace App\Platform\Website;

use App\Builder\RenderContext;
use App\Builder\Widgets\Widget;
use Illuminate\Foundation\Vite;

/**
 * Démonstration du glisser-déposer (vitrine geniuspress.site) : un petit builder dessiné en HTML
 * où un curseur fictif construit une page en boucle, puis « À vous d'essayer » laisse le visiteur
 * glisser lui-même les blocs. Rien n'est enregistré. Script et styles à part
 * (resources/js/builder-demo.js), chargés seulement sur la page qui contient le widget.
 * Sans script, la page terminée reste visible.
 */
class BuilderDemoWidget extends Widget
{
    public const TYPE = 'platform-builder-demo';

    /** Tracés des icônes (Lucide, licence ISC), absentes du jeu d'icônes des sites. */
    private const ICONS = [
        'heading' => '<path d="M6 12h12"/><path d="M6 20V4"/><path d="M18 20V4"/>',
        'text' => '<path d="M15 18H3"/><path d="M17 6H3"/><path d="M21 12H3"/>',
        'image' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
        'button' => '<rect width="20" height="12" x="2" y="6" rx="3"/><path d="M8 12h8"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'back' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'pointer' => '<path d="M4.04 4.65a.5.5 0 0 1 .61-.61l15.5 5.5a.5.5 0 0 1-.06.96l-6.37 1.59a2 2 0 0 0-1.45 1.45l-1.59 6.37a.5.5 0 0 1-.96.06z"/>',
        'replay' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
    ];

    /** Blocs de la palette : type, nom. */
    private const BLOCKS = [['heading', 'Titre'], ['text', 'Texte'], ['image', 'Image'], ['button', 'Bouton']];

    /** Couleurs proposées pour l'élément sélectionné. */
    private const SWATCHES = ['#b4532a', '#1e3a8a', '#047857', '#7c3aed', '#1c1917'];

    public function type(): string
    {
        return self::TYPE;
    }

    public function label(): string
    {
        return __('Démonstration du glisser-déposer');
    }

    public function rules(): array
    {
        return [
            'site_name' => 'string:60',
            'try_url' => 'url',
        ];
    }

    public function translatable(): array
    {
        return ['site_name'];
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        // Textes dans la langue de la page (pas celle de l'interface).
        $previous = app()->getLocale();
        app()->setLocale($ctx->site?->locale ?? $previous);
        try {
            return $this->html($s);
        } finally {
            app()->setLocale($previous);
        }
    }

    private function html(array $s): string
    {
        $e = fn (string $text) => e($text);
        $name = $e(trim((string) ($s['site_name'] ?? '')) ?: __('Coopérative du lac'));
        $try = trim((string) ($s['try_url'] ?? '')) ?: '/compte/inscription';
        $icon = fn (string $name) => '<svg class="gp-bd__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.self::ICONS[$name].'</svg>';

        $palette = '';
        foreach (self::BLOCKS as [$type, $label]) {
            $palette .= '<li><button type="button" class="gp-bd__block" data-block="'.$type.'" aria-label="'.$e(__('Ajouter le bloc « :name »', ['name' => __($label)])).'">'
                .$icon($type).'<span>'.$e(__($label)).'</span></button></li>';
        }
        $swatches = '';
        foreach (self::SWATCHES as $color) {
            $swatches .= '<button type="button" class="gp-bd__swatch" data-color="'.$color.'" style="background:'.$color.'" aria-label="'.$e(__('Couleur :color', ['color' => $color])).'"></button>';
        }

        // Modèles des blocs, clonés par le script ; la page terminée (sans script) les reprend.
        $templates = [
            'heading' => '<h3 class="gp-bd__el gp-bd__h">'.$e(__('Bienvenue à la :name', ['name' => html_entity_decode($name)])).'</h3>',
            'text' => '<p class="gp-bd__el gp-bd__p">'.$e(__('Nous accompagnons les familles du quartier : santé, école et petits métiers.')).'</p>',
            'image' => '<div class="gp-bd__el gp-bd__img" role="img" aria-label="'.$e(__('Photo')).'"><svg viewBox="0 0 320 120" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="320" height="120" fill="#f6d7b8"/><circle cx="250" cy="38" r="18" fill="#f59e0b"/><path d="M0 120 L0 82 Q60 50 120 78 T240 70 T320 74 L320 120Z" fill="#b4532a" opacity=".75"/><path d="M0 120 L0 96 Q80 74 160 96 T320 92 L320 120Z" fill="#78350f" opacity=".85"/></svg></div>',
            'button' => '<p class="gp-bd__el gp-bd__btnwrap"><span class="gp-bd__btn">'.$e(__('Nous soutenir')).'</span></p>',
        ];
        $finished = implode('', $templates);
        $tpl = '';
        foreach ($templates as $type => $html) {
            $tpl .= '<template data-tpl="'.$type.'">'.$html.'</template>';
        }

        $html = '<div class="gp-bd" data-gp-builder-demo>'
            .'<div class="gp-bd__bar" aria-hidden="true"><i></i><i></i><i></i><span>geniuspress.site/admin</span></div>'
            .'<div class="gp-bd__body">'
            .'<aside class="gp-bd__side">'
            .'<div class="gp-bd__panel" data-panel="blocks"><p class="gp-bd__label">'.$e(__('Glissez un bloc')).'</p><ul class="gp-bd__blocks">'.$palette.'</ul></div>'
            .'<div class="gp-bd__panel" data-panel="style" hidden><p class="gp-bd__label">'.$e(__('Couleur')).'</p><div class="gp-bd__swatches">'.$swatches.'</div>'
            .'<button type="button" class="gp-bd__remove" data-remove>'.$icon('trash').'<span>'.$e(__('Supprimer')).'</span></button>'
            .'<button type="button" class="gp-bd__back" data-back>'.$icon('back').'<span>'.$e(__('Blocs')).'</span></button></div>'
            .'</aside>'
            .'<div class="gp-bd__page"><div class="gp-bd__nav" aria-hidden="true"><b>'.$name.'</b><span></span><span></span><span></span></div>'
            .'<div class="gp-bd__canvas" data-canvas>'.$finished.'</div>'
            .'<p class="gp-bd__hint" data-hint hidden>'.$e(__('Glissez un bloc ici, ou cliquez dessus à gauche.')).'</p></div>'
            .'</div>'
            .'<div class="gp-bd__actions">'
            .'<button type="button" class="gp-bd__try" data-try>'.$icon('pointer').'<span>'.$e(__('À vous d’essayer')).'</span></button>'
            .'<button type="button" class="gp-bd__replay" data-replay hidden>'.$icon('replay').'<span>'.$e(__('Revoir la démonstration')).'</span></button>'
            .'<a class="gp-bd__cta" href="'.$e($try).'">'.$e(__('Créer mon site')).'</a>'
            .'</div>'
            .'<span class="gp-bd__cursor" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 2l15 9-6.5 1.5L16 20l-3 1.5-3.5-7.5L4 18z" fill="#1c1917" stroke="#fff" stroke-width="1.5" stroke-linejoin="round"/></svg></span>'
            .$tpl
            .'</div>';

        return $html.$this->assets();
    }

    /** Script et styles de la démonstration (Vite) ; rien si les fichiers construits manquent. */
    private function assets(): string
    {
        return (string) rescue(fn () => app(Vite::class)('resources/js/builder-demo.js')->toHtml(), '', false);
    }
}
