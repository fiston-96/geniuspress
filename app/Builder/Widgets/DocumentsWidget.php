<?php

namespace App\Builder\Widgets;

use App\Builder\RenderContext;

/**
 * Documents à télécharger (rapports, bulletins, textes officiels) : type du fichier, taille
 * et date, en liste ou en grille. Chaque document est un seul lien, lisible d'un trait.
 */
class DocumentsWidget extends Widget
{
    /** Familles de fichiers : extension => famille (couleur du badge). */
    public const FAMILIES = [
        'pdf' => 'pdf', 'doc' => 'word', 'docx' => 'word', 'odt' => 'word', 'xls' => 'sheet', 'xlsx' => 'sheet', 'ods' => 'sheet', 'csv' => 'sheet',
        'ppt' => 'slides', 'pptx' => 'slides', 'odp' => 'slides', 'zip' => 'archive', 'mp3' => 'audio', 'm4a' => 'audio', 'mp4' => 'video',
    ];

    public function type(): string { return 'documents'; }

    public function label(): string { return __('Documents'); }

    public function rules(): array
    {
        return [
            'items' => 'list:60:title=string:200;url=url;media_id=int:0:2147483647;description=string:300;date=string:60',
            'layout' => 'enum:list,grid',
            'columns' => 'int:1:4@r',
            'button_text' => 'string:40',
            'show_size' => 'bool',
            'accent' => 'color',
            'title_color' => 'color',
            'card_bg' => 'color',
            'radius' => 'int:0:40',
        ];
    }

    public function translatable(): array { return ['items.*.title', 'items.*.description', 'items.*.date', 'button_text']; }

    public function aiExcluded(): array { return ['items.*.url', 'items.*.media_id']; }

    public function aiHint(): ?string
    {
        return 'Downloadable documents ("items": [{title, description, date}]). Leave files empty: the user uploads them.';
    }

    public static function extension(string $url): string
    {
        return strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    /** Taille lisible : « 2,4 Mo », « 860 Ko » (séparateur décimal de la langue). */
    public static function size(int $bytes, string $locale): string
    {
        $comma = $locale === 'fr' ? ',' : '.';
        if ($bytes >= 1024 * 1024) {
            return str_replace('.', $comma, (string) round($bytes / 1048576, 1)).' '.($locale === 'fr' ? 'Mo' : 'MB');
        }

        return max(1, (int) round($bytes / 1024)).' '.($locale === 'fr' ? 'Ko' : 'KB');
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        $locale = $ctx->site?->locale ?? app()->getLocale();
        $items = [];
        foreach ($s['items'] ?? [] as $item) {
            $media = $ctx->media($item['media_id'] ?? null);
            $url = $media?->url ?? ($item['url'] ?? null);
            if (! $url) {
                continue;
            }
            $ext = self::extension($url);
            $title = trim((string) ($item['title'] ?? '')) ?: ($media ? pathinfo((string) $media->original_name, PATHINFO_FILENAME) : basename((string) parse_url($url, PHP_URL_PATH)));
            $meta = array_filter([
                $ext !== '' ? strtoupper($ext) : null,
                ($s['show_size'] ?? true) && $media?->size ? self::size((int) $media->size, $locale) : null,
                $item['date'] ?? null,
            ]);
            $items[] = compact('url', 'ext', 'title', 'meta') + ['description' => $item['description'] ?? null];
        }
        if (! $items) {
            return '';
        }

        $grid = ($s['layout'] ?? 'list') === 'grid';
        if ($grid) {
            $ctx->rule($id, ['grid-template-columns' => 'repeat('.($s['columns'] ?? 3).', minmax(0, 1fr))'], false, ' .gp-docs');
            foreach (['tablet', 'mobile'] as $device) {
                $cols = $s['columns_'.$device] ?? ($device === 'mobile' ? 1 : null);
                if ($cols) {
                    $ctx->rule($id, ['grid-template-columns' => 'repeat('.$cols.', minmax(0, 1fr))'], $device, ' .gp-docs');
                }
            }
        }
        $ctx->rule($id, ['--gp-docs-accent' => $s['accent'] ?? null], false, ' .gp-docs');
        $ctx->rule($id, ['color' => $s['title_color'] ?? null], false, ' .gp-docs__title');
        $ctx->rule($id, ['background' => $s['card_bg'] ?? null, 'border-radius' => isset($s['radius']) ? $s['radius'].'px' : null], false, ' .gp-docs__item');

        $button = trim((string) ($s['button_text'] ?? '')) ?: __('Télécharger', [], $locale);
        $html = '<ul class="gp-docs gp-docs--'.($grid ? 'grid' : 'list').'">';
        foreach ($items as $doc) {
            $family = self::FAMILIES[$doc['ext']] ?? 'file';
            $html .= '<li><a class="gp-docs__item" href="'.e($doc['url']).'" download>'
                .'<span class="gp-docs__badge gp-docs__badge--'.$family.'" aria-hidden="true">'.e(strtoupper($doc['ext'] ?: '?')).'</span>'
                .'<span class="gp-docs__body"><span class="gp-docs__title">'.e($doc['title']).'</span>'
                .($doc['description'] ? '<span class="gp-docs__text">'.e($doc['description']).'</span>' : '')
                .($doc['meta'] ? '<span class="gp-docs__meta">'.e(implode(' · ', $doc['meta'])).'</span>' : '')
                .'</span>'
                .'<span class="gp-docs__btn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 19h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'.e($button).'</span>'
                .'</a></li>';
        }

        return $html.'</ul>';
    }
}
