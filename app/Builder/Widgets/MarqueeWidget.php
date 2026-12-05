<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;
use App\Builder\Schema;

/**
 * Texte défilant (bandeau « marquee ») : de grands mots qui défilent sans fin, en plein ou en
 * contour, séparés par un symbole. Animation en CSS seulement ; mouvement réduit : bandeau immobile.
 */
class MarqueeWidget extends Widget
{
    /** Séparateurs entre les mots. */
    public const SEPARATORS = ['star' => '✦', 'dot' => '•', 'dash' => '—', 'slash' => '/', 'none' => ''];

    public function type(): string { return 'marquee'; }

    public function label(): string { return __('Texte défilant'); }

    public function rules(): array
    {
        return [
            'items' => 'list:20:text=string:200',
            'separator' => 'enum:'.implode(',', array_keys(self::SEPARATORS)),
            'style' => 'enum:fill,outline',
            'direction' => 'enum:left,right',
            'speed' => 'int:5:200',
            'pause' => 'bool',
            'rotate' => 'int:-10:10',
            'font_size' => 'int:12:240@r',
            'gap' => 'int:0:200',
            'color' => 'color',
            'separator_color' => 'color',
            'bg_color' => 'color',
            'padding' => 'int:0:120',
        ] + Schema::TYPOGRAPHY;
    }

    public function translatable(): array { return ['items.*.text']; }

    /** Mots, répétés pour qu'un passage remplisse un écran large (au moins 80 caractères). */
    public static function words(array $s): array
    {
        $words = array_values(array_filter(array_map(fn ($i) => trim((string) ($i['text'] ?? '')), $s['items'] ?? []), fn ($w) => $w !== ''));
        if (! $words) {
            return [];
        }
        $length = max(1, mb_strlen(implode('', $words)));

        return array_merge(...array_fill(0, (int) min(20, max(1, ceil(80 / $length))), $words));
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $words = self::words($s);
        if (! $words) {
            return '';
        }
        $ctx->rule($id, [
            '--gp-marquee-duration' => ($s['speed'] ?? 30).'s',
            '--gp-marquee-gap' => isset($s['gap']) ? $s['gap'].'px' : null,
            'background' => $s['bg_color'] ?? null,
            'color' => $s['color'] ?? null,
            'padding-block' => isset($s['padding']) ? $s['padding'].'px' : null,
            'transform' => ! empty($s['rotate']) ? 'rotate('.$s['rotate'].'deg)' : null,
        ], false, ' .gp-marquee');
        $ctx->responsive($id, $s, 'font_size', fn ($v) => ['font-size' => $v.'px'], ' .gp-marquee');
        $ctx->rule($id, ['color' => $s['separator_color'] ?? null], false, ' .gp-marquee__sep');
        $ctx->typography($id, $s, ' .gp-marquee');

        $sep = self::SEPARATORS[$s['separator'] ?? 'star'] ?? '';
        $group = '';
        foreach ($words as $word) {
            $group .= '<li>'.e($word).'</li>'.($sep !== '' ? '<li class="gp-marquee__sep" aria-hidden="true">'.$sep.'</li>' : '');
        }
        $classes = 'gp-marquee gp-marquee--'.(($s['direction'] ?? 'left') === 'right' ? 'right' : 'left')
            .(($s['style'] ?? 'fill') === 'outline' ? ' gp-marquee--outline' : '')
            .(($s['pause'] ?? true) ? ' gp-marquee--pause' : '');
        // Le texte n'est lu qu'une fois par les lecteurs d'écran : la copie qui assure la boucle est cachée.
        $label = implode(' · ', array_slice($words, 0, count(array_unique($words))));

        return '<div class="'.$classes.'"><p class="gp-sr-only">'.e($label).'</p>'
            .'<div class="gp-marquee__track" aria-hidden="true"><ul class="gp-marquee__group">'.$group.'</ul><ul class="gp-marquee__group">'.$group.'</ul></div></div>';
    }
}
