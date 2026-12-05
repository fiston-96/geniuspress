<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Site\Navigation;

/**
 * Menu latéral (hors-canevas) : un bouton ouvre, sur le côté de l'écran, le menu du site
 * (réglé dans Apparence), le choix de la langue et le bouton d'action. Fonctionne sans
 * script (case à cocher) ; site.js ([data-gp-offcanvas]) ajoute Échap, le focus et le défilement bloqué.
 */
class OffcanvasWidget extends ThemeWidget
{
    public function type(): string { return 'offcanvas'; }

    public function label(): string { return __('Menu latéral'); }

    public function rules(): array
    {
        return [
            'label' => 'string:40',
            'side' => 'enum:left,right',
            'width' => 'int:220:640',
            'show_languages' => 'bool',
            'show_cta' => 'bool',
            'align' => 'enum:left,center,right@r',
            'color' => 'color',
            'panel_bg' => 'color',
            'link_color' => 'color@h',
            'font_size' => 'int:12:48',
        ];
    }

    public function translatable(): array { return ['label']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $site = $ctx->site;
        if (! $site) {
            return '';
        }
        $nav = Navigation::forContext($site);
        $locale = $site->locale;
        $languages = ($s['show_languages'] ?? true) ? $nav['languages'] : [];
        $cta = ($s['show_cta'] ?? true) && $nav['cta_label'] && $nav['cta_url'];
        if (! $nav['menu'] && ! $languages && ! $cta) {
            return '';
        }

        $ctx->responsive($id, $s, 'align', fn ($v) => ['justify-content' => ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$v]], ' .gp-offcanvas');
        $ctx->rule($id, ['color' => $s['color'] ?? null], false, ' .gp-offcanvas__open');
        $ctx->rule($id, ['width' => isset($s['width']) ? 'min('.$s['width'].'px, 92vw)' : null, 'background' => $s['panel_bg'] ?? null], false, ' .gp-offcanvas__panel');
        $ctx->rule($id, ['color' => $s['link_color'] ?? null, 'font-size' => isset($s['font_size']) ? $s['font_size'].'px' : null], false, ' .gp-offcanvas__list a');
        $ctx->rule($id, ['color' => $s['link_color_hover'] ?? null], false, ' .gp-offcanvas__list a:hover');

        $key = 'oc-'.e($id);
        $label = trim((string) ($s['label'] ?? ''));
        $current = rtrim('/'.trim(request()->path(), '/'), '/');
        $html = '<div class="gp-offcanvas gp-offcanvas--'.e($s['side'] ?? 'right').'" data-gp-offcanvas>'
            .'<input type="checkbox" id="'.$key.'" class="gp-offcanvas__toggle" tabindex="-1" aria-hidden="true">'
            .'<label for="'.$key.'" class="gp-offcanvas__open" role="button" tabindex="0" aria-controls="'.$key.'-panel" aria-expanded="false"'
            .($label === '' ? ' aria-label="'.e(__('Ouvrir le menu', [], $locale)).'"' : '').'>'
            .'<span class="gp-offcanvas__burger" aria-hidden="true"><span></span></span>'.($label !== '' ? '<span>'.e($label).'</span>' : '').'</label>'
            .'<label for="'.$key.'" class="gp-offcanvas__overlay" aria-hidden="true"></label>'
            .'<div class="gp-offcanvas__panel" id="'.$key.'-panel" role="dialog" aria-modal="true" aria-label="'.e(__('Menu principal', [], $locale)).'">'
            .'<label for="'.$key.'" class="gp-offcanvas__close" role="button" tabindex="0" aria-label="'.e(__('Fermer le menu', [], $locale)).'">'
            .'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></label>';
        if ($nav['menu']) {
            $html .= '<nav aria-label="'.e(__('Menu principal', [], $locale)).'"><ul class="gp-offcanvas__list">';
            foreach ($nav['menu'] as $link) {
                $path = rtrim(parse_url($link['url'], PHP_URL_PATH) ?: '/', '/');
                $here = ! str_contains($link['url'], '://') && ! str_starts_with($link['url'], '#') && $path === $current;
                $html .= '<li><a href="'.e($link['url']).'"'.($here ? ' aria-current="page"' : '').'>'.e($link['label']).'</a></li>';
            }
            $html .= '</ul></nav>';
        }
        if ($languages) {
            $html .= '<ul class="gp-offcanvas__langs" aria-label="'.e(__('Langue', [], $locale)).'">';
            foreach ($languages as $lang) {
                $html .= '<li><a href="'.e($lang['url']).'" hreflang="'.e($lang['code']).'" lang="'.e($lang['code']).'" title="'.e($lang['name']).'"'.($lang['current'] ? ' aria-current="true"' : '').'>'.e(strtoupper($lang['code'])).'</a></li>';
            }
            $html .= '</ul>';
        }
        if ($cta) {
            $html .= '<a class="gp-btn gp-offcanvas__cta" href="'.e($nav['cta_url']).'">'.e($nav['cta_label']).'</a>';
        }

        return $html.'</div></div>';
    }
}
