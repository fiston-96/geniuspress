<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/** Questions fréquentes (FAQ) ou contenu repliable. Fonctionne sans JavaScript. */
class AccordionWidget extends Widget
{
    public function type(): string { return 'accordion'; }

    public function label(): string { return __('Accordéon (FAQ)'); }

    public function rules(): array
    {
        return [
            'items' => 'list:40:title=string:300;html=html',
            'open_first' => 'bool',
            'style' => 'enum:boxed,plain',
            'title_color' => 'color',
            'accent' => 'color',
            'faq_schema' => 'bool',
            'search' => 'bool',
            'search_placeholder' => 'string:80',
        ];
    }

    public function translatable(): array { return ['items.*.title', 'items.*.html', 'search_placeholder']; }

    public function aiHint(): ?string
    {
        return 'FAQ: list of questions and answers ("items": [{title, html}]). Write real, useful questions visitors ask; keep answers short; never invent prices, dates or contacts.';
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $items = $s['items'] ?? [];
        if (! $items) {
            return '';
        }
        $ctx->rule($id, ['color' => $s['title_color'] ?? null], false, ' summary');
        $ctx->rule($id, ['--gp-acc-accent' => $s['accent'] ?? null], false, ' .gp-acc');

        // Recherche dans les questions et les réponses (site.js) : cachée sans script.
        $html = '';
        if (! empty($s['search'])) {
            $locale = $ctx->site?->locale ?? app()->getLocale();
            $placeholder = trim((string) ($s['search_placeholder'] ?? '')) ?: __('Rechercher une question…', [], $locale);
            $html .= '<div class="gp-acc__search" data-gp-acc-search hidden>'
                .'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
                .'<input type="search" placeholder="'.e($placeholder).'" aria-label="'.e($placeholder).'" autocomplete="off"></div>';
        }
        $html .= '<div class="gp-acc gp-acc--'.e($s['style'] ?? 'boxed').'">';
        foreach ($items as $i => $item) {
            $open = $i === 0 && ! empty($s['open_first']) ? ' open' : '';
            $html .= "<details{$open}><summary>".e($item['title'] ?? '').'</summary><div class="gp-acc__body">'.($item['html'] ?? '').'</div></details>';
        }
        $html .= '</div>';
        if (! empty($s['search'])) {
            $html .= '<p class="gp-acc__none" role="status" hidden>'.e(__('Aucune question ne correspond à votre recherche.', [], $locale)).'</p>';
        }

        // Données structurées FAQ (schema.org) pour les moteurs de recherche.
        if (! empty($s['faq_schema'])) {
            $data = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($item) => [
                '@type' => 'Question',
                'name' => $item['title'] ?? '',
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($item['html'] ?? ''))],
            ], $items)];
            $html .= '<script type="application/ld+json">'.json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).'</script>';
        }

        return $html;
    }
}
