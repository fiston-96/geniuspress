<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/**
 * Lecteur audio : fichier de la médiathèque (prédication, podcast, émission) ou flux d'une
 * radio en direct. Sans script, le lecteur du navigateur ; site.js ([data-gp-audio]) le
 * remplace par des commandes aux couleurs du site.
 */
class AudioWidget extends Widget
{
    public function type(): string { return 'audio'; }

    public function label(): string { return __('Lecteur audio'); }

    public function rules(): array
    {
        return [
            'url' => 'url',
            'media_id' => 'int:0:2147483647',
            'title' => 'string:200',
            'subtitle' => 'string:200',
            'cover' => 'url',
            'cover_media_id' => 'int:0:2147483647',
            'live' => 'bool',
            'download' => 'bool',
            'accent' => 'color',
            'bg_color' => 'color',
            'text_color' => 'color',
            'radius' => 'int:0:60',
        ];
    }

    public function translatable(): array { return ['title', 'subtitle']; }

    public function aiExcluded(): array { return ['url', 'media_id', 'cover', 'cover_media_id']; }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $src = $ctx->media($s['media_id'] ?? null)?->url ?? ($s['url'] ?? null);
        if (! $src) {
            return '';
        }
        $cover = $ctx->media($s['cover_media_id'] ?? null)?->url ?? ($s['cover'] ?? null);
        $locale = $ctx->site?->locale ?? app()->getLocale();
        $live = ! empty($s['live']);

        $ctx->rule($id, [
            '--gp-audio-accent' => $s['accent'] ?? null,
            'background' => $s['bg_color'] ?? null,
            'color' => $s['text_color'] ?? null,
            'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null,
        ], false, ' .gp-audio');

        $title = trim((string) ($s['title'] ?? ''));
        $label = $title !== '' ? $title : __('Lecteur audio', [], $locale);
        $html = '<div class="gp-audio'.($live ? ' gp-audio--live' : '').($cover ? ' gp-audio--cover' : '').'" data-gp-audio>';
        if ($cover) {
            $html .= '<img class="gp-audio__cover" src="'.e($cover).'" alt="" loading="lazy" decoding="async">';
        }
        $html .= '<div class="gp-audio__body">';
        if ($title !== '' || ! empty($s['subtitle']) || $live) {
            $html .= '<div class="gp-audio__head">';
            if ($live) {
                $html .= '<span class="gp-audio__live">'.e(__('En direct', [], $locale)).'</span>';
            }
            if ($title !== '') {
                $html .= '<p class="gp-audio__title">'.e($title).'</p>';
            }
            if (! empty($s['subtitle'])) {
                $html .= '<p class="gp-audio__subtitle">'.e($s['subtitle']).'</p>';
            }
            $html .= '</div>';
        }
        $html .= '<audio class="gp-audio__native" controls preload="none" src="'.e($src).'" aria-label="'.e($label).'"></audio>'
            .'<div class="gp-audio__ui" hidden>'
            .'<button type="button" class="gp-audio__play" aria-label="'.e(__('Lire : :title', ['title' => $label], $locale)).'" data-play="'.e(__('Lire : :title', ['title' => $label], $locale)).'" data-pause="'.e(__('Mettre en pause', [], $locale)).'">'
            .'<svg class="gp-audio__icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg>'
            .'<svg class="gp-audio__icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/></svg>'
            .'</button>'
            .($live ? '' : '<input class="gp-audio__seek" type="range" min="0" max="1000" step="1" value="0" aria-label="'.e(__('Position dans l’enregistrement', [], $locale)).'">')
            .'<span class="gp-audio__time" aria-live="off">'.($live ? e(__('En direct', [], $locale)) : '0:00').'</span>'
            .'</div>';
        if (! empty($s['download']) && ! $live) {
            $html .= '<a class="gp-audio__download" href="'.e($src).'" download>'.e(__('Télécharger', [], $locale)).'</a>';
        }

        return $html.'</div></div>';
    }
}
