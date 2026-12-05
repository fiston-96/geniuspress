<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/**
 * Faire un don ou payer : moyens de paiement de l'organisation (Mobile Money, compte bancaire,
 * carte, autre), avec le numéro à copier d'un geste (site.js, [data-gp-copy]) et un lien de
 * paiement en ligne si l'organisation en a un. GeniusPress n'encaisse rien : il affiche.
 */
class DonationWidget extends Widget
{
    /** Icônes (Lucide) : téléphone, banque, carte, cœur. */
    public const ICONS = [
        'mobile' => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
        'bank' => '<path d="M3 21h18M5 21V10m4 11V10m6 11V10m4 11V10M2 10l10-6 10 6z"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'other' => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
    ];

    public function type(): string { return 'donation'; }

    public function label(): string { return __('Faire un don'); }

    public function rules(): array
    {
        return [
            'items' => 'list:12:kind=enum:mobile,bank,card,other;label=string:80;number=string:160;holder=string:160;note=string:300;url=url;button_text=string:60',
            'columns' => 'int:1:4@r',
            'copy_label' => 'string:40',
            'accent' => 'color',
            'card_bg' => 'color',
            'radius' => 'int:0:40',
        ];
    }

    public function translatable(): array { return ['items.*.label', 'items.*.note', 'items.*.button_text', 'copy_label']; }

    public function aiHint(): ?string
    {
        return 'Ways to give or pay ("items": [{kind: mobile|bank|card|other, label, number, holder, note}]). Use "[numéro]" placeholders: never invent account numbers.';
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $items = array_values(array_filter($s['items'] ?? [], fn ($i) => ! empty($i['label']) || ! empty($i['number']) || ! empty($i['url'])));
        if (! $items) {
            return '';
        }
        $locale = $ctx->site?->locale ?? app()->getLocale();
        $ctx->rule($id, ['grid-template-columns' => 'repeat('.($s['columns'] ?? min(3, count($items))).', minmax(0, 1fr))', '--gp-donate-accent' => $s['accent'] ?? null], false, ' .gp-donate');
        foreach (['tablet', 'mobile'] as $device) {
            $cols = $s['columns_'.$device] ?? ($device === 'mobile' ? 1 : null);
            if ($cols) {
                $ctx->rule($id, ['grid-template-columns' => 'repeat('.$cols.', minmax(0, 1fr))'], $device, ' .gp-donate');
            }
        }
        $ctx->rule($id, ['background' => $s['card_bg'] ?? null, 'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-donate__card');

        $copy = trim((string) ($s['copy_label'] ?? '')) ?: __('Copier', [], $locale);
        $html = '<div class="gp-donate">';
        foreach ($items as $item) {
            $kind = $item['kind'] ?? 'mobile';
            $html .= '<div class="gp-donate__card gp-donate__card--'.e($kind).'">'
                .'<span class="gp-donate__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.self::ICONS[$kind].'</svg></span>';
            if (! empty($item['label'])) {
                $html .= '<p class="gp-donate__label">'.e($item['label']).'</p>';
            }
            if (! empty($item['number'])) {
                $html .= '<p class="gp-donate__number"><span>'.e($item['number']).'</span>'
                    .'<button type="button" class="gp-donate__copy" data-gp-copy="'.e($item['number']).'" data-done="'.e(__('Copié', [], $locale)).'" aria-label="'.e(__('Copier : :value', ['value' => $item['number']], $locale)).'" hidden>'.e($copy).'</button></p>';
            }
            if (! empty($item['holder'])) {
                $html .= '<p class="gp-donate__holder">'.e(__('Au nom de :name', ['name' => $item['holder']], $locale)).'</p>';
            }
            if (! empty($item['note'])) {
                $html .= '<p class="gp-donate__note">'.e($item['note']).'</p>';
            }
            if (! empty($item['url'])) {
                $html .= '<a class="gp-btn gp-btn-sm gp-donate__link" href="'.e($item['url']).'" target="_blank" rel="noopener">'.e(trim((string) ($item['button_text'] ?? '')) ?: __('Payer en ligne', [], $locale)).'</a>';
            }
            $html .= '</div>';
        }

        return $html.'</div>';
    }
}
