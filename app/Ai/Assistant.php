<?php

namespace App\Ai;

use App\Builder\ContentMigrator;
use App\Builder\ContentSanitizer;
use App\Builder\DesignTokens;
use App\Builder\Renderer;
use App\Builder\Schema;
use App\Builder\WidgetRegistry;
use App\Http\Controllers\Admin\SettingController;
use App\Models\AiRequest;
use App\Models\Media;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Assistant IA de GeniusPress : génération de pages, rédaction, traduction,
 * conseils SEO et accessibilité. Tout contenu produit passe par
 * ContentSanitizer avant d'atteindre le builder ou la base.
 */
class Assistant
{
    public const TEXT_ACTIONS = [
        'write' => 'Write new text for this element from the instructions.',
        'improve' => 'Improve the text: clearer, more engaging, better structured. Keep the meaning and roughly the same length.',
        'shorten' => 'Make the text noticeably shorter and punchier while keeping the key message.',
        'expand' => 'Expand the text with useful, concrete details. Do not invent facts, figures, names or contacts.',
        'fix' => 'Fix spelling, grammar and punctuation only. Change nothing else.',
        'formal' => 'Rewrite in a professional, institutional tone suitable for partners and donors.',
        'friendly' => 'Rewrite in a warm, simple and friendly tone suitable for the general public.',
    ];

    public function __construct(private LlmGateway $llm, private ContentSanitizer $sanitizer, private WidgetRegistry $widgets, private Capabilities $capabilities) {}

    public function isConfigured(): bool
    {
        return $this->llm->isConfigured();
    }

    // ─── Génération de page ──────────────────────────────────────────────

    /**
     * Le résultat n'est pas enregistré : le builder l'ajoute au brouillon. « notice » explique,
     * dans la langue de l'interface, ce que l'IA a fait à la place d'une demande hors cadre.
     *
     * @return array{content: array, meta_title: ?string, meta_description: ?string, notice: ?string}
     */
    public function generatePage(Page $page, string $brief): array
    {
        $system = $this->baseSystem($page->locale, 'generate_page').<<<'TXT'

        You design web pages for the GeniusPress page builder. A page is a list of sections; each section has 1 to 4 columns; each column holds widgets.

        Design rules:
        - Build a complete, persuasive page of 4 to 8 sections that follows a clear story: hero (h1 + short pitch + main call to action), then the sections the brief needs (about/mission, services or programs, impact or key figures, testimonials, how to help/donate or pricing, FAQ, contact/final call to action).
        - Exactly one h1 per page, in the first section. Use h2 for section titles and h3 for card titles.
        - Use multi-column sections for cards (2–4 columns), each column with a heading + text (+ optional button).
        - Alternate section backgrounds for rhythm (white, a very light tint, and one or two dark or brand-coloured sections with light text_color). Ensure strong text/background contrast (WCAG AA).
        - Use the global colours ("global:primary", "global:secondary", "global:accent"…) for buttons, accents and brand-coloured sections; other colours are hex codes.
        - Set the section "anchor" setting for sections that buttons link to (for example "contact").
        - Set every setting you do not need to null. Prefer sensible defaults over over-styling.

        Also return an SEO meta title (max 60 characters) and meta description (120–160 characters) for the page.
        TXT;
        $content = [['type' => 'text', 'text' => "Page title: {$page->title}\n\nBrief from the user:\n".Str::limit($brief, 4000)]];

        $result = $this->call('generate_page', $page, $system, $content, [
            'type' => 'object',
            'properties' => [
                'meta_title' => ['type' => 'string'],
                'meta_description' => ['type' => 'string'],
                'sections' => ['type' => 'array', 'items' => $this->sectionSchema()],
                'notice' => ['type' => 'string'],
            ],
            'required' => ['meta_title', 'meta_description', 'sections', 'notice'],
            'additionalProperties' => false,
        ], 'medium', 32000);

        $notice = $this->notice($result);
        $content = $this->sanitizer->sanitize(['sections' => $this->withIds($this->onlyKnown((array) ($result['sections'] ?? [])))]);
        // Demande hors cadre sans rien d'utilisable : on explique plutôt que de vider la page.
        if ($content['elements'] === [] && $notice !== null) {
            throw new AiException(__('Cette demande dépasse ce que GeniusPress sait faire.').' '.$notice);
        }

        return [
            'content' => $content,
            'meta_title' => Str::limit((string) ($result['meta_title'] ?? ''), 190, '') ?: null,
            'meta_description' => Str::limit((string) ($result['meta_description'] ?? ''), 320, '') ?: null,
            'notice' => $notice,
        ];
    }

    // ─── Rédaction ───────────────────────────────────────────────────────

    /** Rédige ou retravaille le texte d'un widget. $format : 'plain' (titre, bouton) ou 'html' (bloc texte). */
    public function rewrite(?Page $page, string $action, string $format, string $current, string $instructions = '', string $context = ''): string
    {
        $locale = $page?->locale ?? $this->defaultLocale();
        $task = self::TEXT_ACTIONS[$action] ?? throw new AiException(__('Action inconnue.'));
        $formatRule = $format === 'html'
            ? 'Return simple HTML using only <p>, <strong>, <em>, <ul>, <ol>, <li> and <a href>. No headings, no inline styles.'
            : 'Return plain text only, on a single line, without quotes or markdown. Keep it short (a heading or button label).';

        $system = $this->baseSystem($locale, 'text')."\n\nYou are an expert copywriter for websites of businesses and NGOs. {$formatRule}";

        $user = "Task: {$task}\n";
        if ($instructions !== '') {
            $user .= "Additional instructions from the user: ".Str::limit($instructions, 1000)."\n";
        }
        if ($context !== '') {
            $user .= "\nContext — other text on the page (for consistency, do not repeat it):\n".Str::limit($context, 3000)."\n";
        }
        $user .= "\nCurrent text:\n".($current !== '' ? Str::limit($current, 8000) : '(empty)');

        $result = $this->call('text_'.$action, $page, $system, [['type' => 'text', 'text' => $user]], [
            'type' => 'object',
            'properties' => ['text' => ['type' => 'string'], 'notice' => ['type' => 'string']],
            'required' => ['text', 'notice'],
            'additionalProperties' => false,
        ], 'low', 8000);

        $text = trim((string) ($result['text'] ?? ''));
        // Demande hors cadre (créer une image, consulter un site…) : explication plutôt qu'un texte vide.
        if (trim(strip_tags($text)) === '' && ($notice = $this->notice($result)) !== null) {
            throw new AiException(__('Cette demande dépasse ce que GeniusPress sait faire.').' '.$notice);
        }

        return $format === 'html'
            ? $this->sanitizer->cleanHtml($text)
            : Str::limit(trim(strip_tags($text), " \"'«»"), 500, '');
    }

    // ─── Traduction ──────────────────────────────────────────────────────

    /** Crée (ou met à jour) la traduction d'une page dans une autre langue, en brouillon. */
    public function translatePage(Page $page, string $targetLocale, int $userId): Page
    {
        // Validé et converti au format actuel avant d'en extraire les textes.
        $source = $this->sanitizer->sanitize($page->editableContent());
        $strings = $this->extractStrings($source);
        $strings['__title'] = $page->title;
        if ($page->meta_title) {
            $strings['__meta_title'] = $page->meta_title;
        }
        if ($page->meta_description) {
            $strings['__meta_description'] = $page->meta_description;
        }

        $target = $this->localeName($targetLocale);
        $system = $this->baseSystem($targetLocale, 'translate')."\n\nYou are a professional translator for websites. Translate every item into {$target}. Keep HTML tags and attributes exactly as they are and translate only the visible text. Keep placeholders in square brackets, URLs, e-mail addresses and proper names unchanged. Adapt idioms naturally rather than word for word. Return every key exactly once.";

        $items = [];
        foreach ($strings as $key => $text) {
            $items[] = ['key' => $key, 'text' => $text];
        }

        $result = $this->call('translate', $page, $system, [[
            'type' => 'text',
            'text' => "Translate these items into {$target}:\n".json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ]], [
            'type' => 'object',
            'properties' => ['items' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => ['key' => ['type' => 'string'], 'text' => ['type' => 'string']],
                'required' => ['key', 'text'],
                'additionalProperties' => false,
            ]]],
            'required' => ['items'],
            'additionalProperties' => false,
        ], 'medium', 32000);

        $translated = [];
        foreach ($result['items'] ?? [] as $item) {
            if (isset($item['key'], $item['text']) && array_key_exists($item['key'], $strings)) {
                $translated[$item['key']] = (string) $item['text'];
            }
        }

        $content = $this->sanitizer->sanitize($this->applyStrings($source, $translated));
        $title = Str::limit($translated['__title'] ?? $page->title, 190, '');

        $existing = Page::query()->where('translation_group', $page->translation_group)->where('locale', $targetLocale)->first();
        $translation = $existing ?? new Page([
            'translation_group' => $page->translation_group,
            'locale' => $targetLocale,
            'author_id' => $userId,
            'status' => Page::STATUS_DRAFT,
            'is_home' => $page->is_home,
            'slug' => $this->uniqueSlug($title, $targetLocale),
        ]);

        $translation->title = $title;
        $translation->meta_title = $translated['__meta_title'] ?? null;
        $translation->meta_description = $translated['__meta_description'] ?? null;
        // Une traduction déjà publiée garde sa version en ligne : la nouvelle version part en brouillon.
        if ($translation->exists && $translation->isPublished()) {
            $translation->draft_content = $content;
        } else {
            $translation->content = $content;
        }
        $translation->save();

        return $translation;
    }

    // ─── Modèles de sites ────────────────────────────────────────────────

    /** Profil de l'organisation (questionnaire de la page Modèles), en texte pour le modèle. */
    public static function profileText(array $profile): string
    {
        $labels = [
            'name' => 'Name', 'sector' => 'Sector', 'description' => 'What they do', 'offerings' => 'Services, programs or products',
            'audience' => 'Audience', 'city' => 'City', 'country' => 'Country', 'tone' => 'Desired tone',
            'phone' => 'Phone', 'email' => 'E-mail', 'address' => 'Address', 'extra' => 'Other information',
        ];
        $lines = [];
        foreach ($labels as $key => $label) {
            if (! empty($profile[$key])) {
                $lines[] = $label.': '.Str::limit(trim((string) $profile[$key]), 2000);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Propose les 3 modèles du catalogue les mieux adaptés au profil, avec une raison
     * (dans la langue de l'interface). Les identifiants inconnus sont écartés.
     *
     * @return array{sector: ?string, items: list<array{id: string, reason: string}>}
     */
    public function recommendTemplates(array $profile, array $catalog): array
    {
        $templates = $catalog['templates'];
        $ids = array_column($templates, 'id');
        $sectors = array_keys($catalog['sectors']);
        $ui = $this->localeName(app()->getLocale());
        $list = implode("\n", array_map(fn ($t) => sprintf('%s | sector: %s | %s | %s | style: hero %s, cards %s | tags: %s',
            $t['id'], $t['sector'], $t['name']['en'] ?? $t['id'], $t['description']['en'] ?? '', $t['style']['hero'] ?? '', $t['style']['cards'] ?? '', implode(', ', $t['tags'] ?? [])), $templates));

        $system = "You help organisations choose a website template in GeniusPress, a website builder used by businesses and NGOs, especially in Africa.\n"
            ."Pick the sector that best matches the organisation, then the 3 best templates for it (prefer that sector; vary the visual styles). "
            ."For each, give one short sentence in {$ui} explaining why it suits this organisation (style, tone, pages). Do not invent facts about the organisation.\n\n"
            .$this->capabilities->describe('recommend_templates', app()->getLocale());
        $result = $this->call('recommend_templates', null, $system, [[
            'type' => 'text',
            'text' => "Organisation profile:\n".self::profileText($profile)."\n\nTemplates (id | sector | name | description | style | tags):\n".$list,
        ]], [
            'type' => 'object',
            'properties' => [
                'sector' => ['type' => 'string', 'enum' => [...$sectors, 'autre']],
                'items' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['id' => ['type' => 'string', 'enum' => $ids], 'reason' => ['type' => 'string']],
                    'required' => ['id', 'reason'],
                    'additionalProperties' => false,
                ]],
            ],
            'required' => ['sector', 'items'],
            'additionalProperties' => false,
        ], 'low', 4000);

        $items = [];
        foreach ($result['items'] ?? [] as $item) {
            if (in_array($item['id'] ?? null, $ids, true) && ! isset($items[$item['id']])) {
                $items[$item['id']] = ['id' => $item['id'], 'reason' => Str::limit(trim(strip_tags((string) ($item['reason'] ?? ''))), 300)];
            }
        }
        $sector = in_array($result['sector'] ?? null, $sectors, true) ? $result['sector'] : null;

        return ['sector' => $sector, 'items' => array_slice(array_values($items), 0, 3)];
    }

    /**
     * Réécrit les textes d'une page de modèle pour l'organisation : titres, textes, listes,
     * chiffres clés, prix, adresse de la carte, titre et description de la page (et le texte
     * du pied de page pour la page d'accueil). Rien n'est inventé : les faits inconnus restent
     * entre crochets. L'ancienne version est gardée dans l'historique.
     *
     * @param  list<string>  $siteTitles  titres des autres pages, pour la cohérence
     */
    public function fillPage(Page $page, array $profile, array $siteTitles, int $userId): Page
    {
        $source = $this->sanitizer->sanitize($page->editableContent());
        $strings = $this->extractStrings($source, 'fillable');
        $strings['__title'] = $page->title;
        if ($page->meta_description) {
            $strings['__meta_description'] = $page->meta_description;
        }
        $navigation = \App\Site\Navigation::all();
        if ($page->is_home && ! empty($navigation['locales'][$page->locale]['footer_text'])) {
            $strings['__footer_text'] = $navigation['locales'][$page->locale]['footer_text'];
        }

        $system = $this->baseSystem($page->locale, 'fill_page', $profile)."\n\n".SectorKnowledge::for($profile['sector'] ?? null)
            ."\n\nYou receive the texts of one page of a ready-made website template. Rewrite every item so the page fits this organisation, in {$this->localeName($page->locale)}. "
            .'Keep each item’s purpose and approximate length, keep HTML tags and their structure, keep text in square brackets as placeholders unless the profile gives the real value. '
            .'Items ending in “.number” are key figures: return digits only, or 0 if the profile does not give the figure. Items ending in “.price” are prices: return the profile’s price or [à compléter]. '
            .'Use the profile’s contact details (phone, e-mail, address, city) wherever the template shows sample contact details. Return every key exactly once.';

        $items = [];
        foreach ($strings as $key => $text) {
            $items[] = ['key' => $key, 'text' => $text];
        }
        $result = $this->call('fill_page', $page, $system, [[
            'type' => 'text',
            'text' => 'Other pages of the website: '.implode(', ', $siteTitles)."\nPage: {$page->title}\nItems:\n".json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ]], [
            'type' => 'object',
            'properties' => ['items' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => ['key' => ['type' => 'string'], 'text' => ['type' => 'string']],
                'required' => ['key', 'text'],
                'additionalProperties' => false,
            ]]],
            'required' => ['items'],
            'additionalProperties' => false,
        ], 'medium', 32000);

        $filled = [];
        foreach ($result['items'] ?? [] as $item) {
            if (isset($item['key'], $item['text']) && array_key_exists($item['key'], $strings)) {
                $text = (string) $item['text'];
                // Chiffres clés : un nombre entier, ou 0 s'il est inconnu.
                $filled[$item['key']] = str_ends_with($item['key'], '.number') ? (int) preg_replace('/[^\d-]/', '', $text) : $text;
            }
        }

        $content = $this->sanitizer->sanitize($this->applyStrings($source, array_diff_key($filled, array_flip(['__title', '__meta_description', '__footer_text']))));

        \App\Models\PageRevision::create(['page_id' => $page->id, 'user_id' => $userId, 'content' => $source, 'note' => 'Avant l’assistant IA']);
        // Une page publiée qui a déjà un brouillon garde sa version en ligne ; sinon on écrit directement.
        if ($page->isPublished() && $page->hasUnpublishedChanges()) {
            $page->draft_content = $content;
        } else {
            $page->content = $content;
        }
        if (! empty($filled['__title'])) {
            $page->title = Str::limit(trim(strip_tags($filled['__title'])), 190, '');
        }
        if (isset($filled['__meta_description'])) {
            $page->meta_description = Str::limit(trim(strip_tags($filled['__meta_description'])), 320, '');
        }
        $page->save();

        if (! empty($filled['__footer_text'])) {
            $navigation['locales'][$page->locale]['footer_text'] = Str::limit(trim(strip_tags($filled['__footer_text'])), 500, '');
            \App\Site\Navigation::save($navigation, (array) Setting::read('locales', ['fr']));
        }

        return $page;
    }

    // ─── SEO et accessibilité ────────────────────────────────────────────

    public function audit(Page $page, array $content): array
    {
        $content = $this->sanitizer->sanitize($content);
        $outline = $this->outline($content);
        $images = $this->imagesForVision($content);

        $system = $this->baseSystem($page->locale, 'audit').<<<'TXT'

        You audit web pages for SEO and accessibility (WCAG 2.2 AA) for non-technical users of businesses and NGOs.
        - Give a score from 0 to 100 and a two-sentence summary.
        - List concrete issues, most important first (max 12). Each fix must be an action the user can do in a visual page builder, in plain language, no code.
        - Fixes may only use the builder's existing widgets and settings listed above; "global:…" colours are the site colours listed above.
        - Check: one h1, logical heading order, meta title (≤ 60 characters) and description (120–160), clear calls to action, link texts, images without alt text, colour contrast between text_color/color and background colours, text length and readability, missing contact information, placeholders left in square brackets.
        - Propose an improved meta title and meta description.
        - For each image provided, propose a concise, descriptive alt text (max 125 characters) in the page language, keyed by its widget id.
        TXT;

        $blocks = [['type' => 'text', 'text' => sprintf(
            "Page title: %s\nURL path: /%s\nCurrent meta title: %s\nCurrent meta description: %s\n\nPage structure (JSON):\n%s",
            $page->title, $page->slug, $page->meta_title ?: '(none)', $page->meta_description ?: '(none)',
            json_encode($outline, JSON_UNESCAPED_UNICODE),
        )]];
        foreach ($images as $id => $image) {
            $blocks[] = ['type' => 'text', 'text' => "Image widget id: {$id}"];
            $blocks[] = $image;
        }

        $result = $this->call('audit', $page, $system, $blocks, [
            'type' => 'object',
            'properties' => [
                'score' => ['type' => 'integer'],
                'summary' => ['type' => 'string'],
                'meta_title' => ['type' => 'string'],
                'meta_description' => ['type' => 'string'],
                'issues' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'severity' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
                        'category' => ['type' => 'string', 'enum' => ['seo', 'accessibility', 'content']],
                        'message' => ['type' => 'string'],
                        'fix' => ['type' => 'string'],
                    ],
                    'required' => ['severity', 'category', 'message', 'fix'],
                    'additionalProperties' => false,
                ]],
                'image_alts' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['widget_id' => ['type' => 'string'], 'alt' => ['type' => 'string']],
                    'required' => ['widget_id', 'alt'],
                    'additionalProperties' => false,
                ]],
            ],
            'required' => ['score', 'summary', 'meta_title', 'meta_description', 'issues', 'image_alts'],
            'additionalProperties' => false,
        ], 'medium', 16000);

        $alts = [];
        foreach ($result['image_alts'] ?? [] as $a) {
            if (isset($images[$a['widget_id'] ?? null])) {
                $alts[] = ['widget_id' => $a['widget_id'], 'alt' => Str::limit(strip_tags((string) $a['alt']), 300, '')];
            }
        }

        return [
            'score' => max(0, min(100, (int) ($result['score'] ?? 0))),
            'summary' => (string) ($result['summary'] ?? ''),
            'meta_title' => Str::limit((string) ($result['meta_title'] ?? ''), 190, ''),
            'meta_description' => Str::limit((string) ($result['meta_description'] ?? ''), 320, ''),
            'issues' => array_slice(array_values(array_filter($result['issues'] ?? [], 'is_array')), 0, 12),
            'image_alts' => $alts,
        ];
    }

    // ─── Outils internes ─────────────────────────────────────────────────

    private function call(string $action, ?Page $page, string $system, array $content, array $schema, string $effort, int $maxTokens): array
    {
        if (! $this->llm->isConfigured()) {
            throw new AiException((config('geniuspress.platform.enabled') ? __('L’assistant IA n’est pas configuré : ajoutez une clé API Anthropic dans Réglages.') : __('L’assistant IA n’est pas activé : dans Réglages, cliquez sur « Connecter mon compte GeniusPress ».')));
        }

        $started = microtime(true);
        $log =['user_id' => auth()->id(), 'page_id' => $page?->id, 'action' => $action, 'model' => (string) config('geniuspress.ai.model')];

        try {
            $response = $this->llm->json($system, $content, $schema, $effort, $maxTokens);
            AiRequest::create($log + [
                'model' => $response['model'] ?: $log['model'],
                'input_tokens' => $response['usage']['input'],
                'output_tokens' => $response['usage']['output'],
                'status' => 'ok',
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            ]);

            return $response['data'];
        } catch (AiRefusedException $e) {
            AiRequest::create($log + ['input_tokens' => $e->usage['input'], 'output_tokens' => $e->usage['output'], 'status' => 'refused', 'duration_ms' => (int) ((microtime(true) - $started) * 1000)]);
            throw $e;
        } catch (Throwable $e) {
            AiRequest::create($log + ['status' => 'error', 'error' => Str::limit($e->getMessage(), 490), 'duration_ms' => (int) ((microtime(true) - $started) * 1000)]);
            throw $e instanceof AiException ? $e : new AiException(__('L’assistant IA a rencontré une erreur. Réessayez.'), 0, $e);
        }
    }

    /**
     * Consignes communes : identité du site, langue du contenu, puis le cadre de la tâche
     * (forces et limites, voir Capabilities).
     */
    private function baseSystem(string $locale, string $task, ?array $profile = null): string
    {
        $s = Setting::allValues();
        $lang = $this->localeName($locale);

        return "You are the AI assistant of GeniusPress, a website builder used by businesses and NGOs, especially in Africa.\n"
            ."Always write the website content in {$lang} ({$locale}).\n"
            ."Website name: {$s['site_name']}\n"
            .(! empty($s['site_tagline']) ? "Tagline: {$s['site_tagline']}\n" : '')
            ."\n".$this->capabilities->describe($task, $locale, $profile);
    }

    /** Explication d'une demande hors cadre, ou null (texte simple, court). */
    private function notice(array $result): ?string
    {
        $notice = Str::limit(trim(strip_tags((string) ($result['notice'] ?? ''))), 400);

        return $notice !== '' ? $notice : null;
    }

    /**
     * Ne garde que les widgets que l'IA a le droit de placer et les couleurs globales qui
     * existent : un type inventé serait sinon conservé comme widget « orphelin » par le
     * ContentSanitizer, et une couleur globale inconnue ne s'afficherait pas.
     */
    private function onlyKnown(array $sections): array
    {
        $allowed = $this->capabilities->aiWidgets();
        $colors = array_map(fn ($c) => 'global:'.$c['id'], DesignTokens::colors(Setting::allValues()));
        $clean = function (mixed $settings) use ($colors): array {
            $settings = is_array($settings) ? $settings : [];
            array_walk_recursive($settings, function (&$v) use ($colors) {
                if (is_string($v) && str_starts_with(strtolower(trim($v)), 'global:') && ! in_array(strtolower(trim($v)), $colors, true)) {
                    $v = null;
                }
            });

            return $settings;
        };

        $out = [];
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }
            $columns = [];
            foreach ((array) ($section['columns'] ?? []) as $column) {
                if (! is_array($column)) {
                    continue;
                }
                $widgets = [];
                foreach ((array) ($column['widgets'] ?? []) as $w) {
                    if (is_array($w) && is_string($w['type'] ?? null) && isset($allowed[$w['type']])) {
                        $widgets[] = ['type' => $w['type'], 'settings' => $clean($w['settings'] ?? [])];
                    }
                }
                $columns[] = ['settings' => $clean($column['settings'] ?? []), 'widgets' => $widgets];
            }
            if (array_filter($columns, fn ($c) => $c['widgets'] !== []) !== []) {
                $out[] = ['settings' => $clean($section['settings'] ?? []), 'columns' => $columns];
            }
        }

        return $out;
    }

    private function localeName(string $locale): string
    {
        return SettingController::AVAILABLE_LOCALES[$locale] ?? $locale;
    }

    private function defaultLocale(): string
    {
        return ((array) Setting::read('locales', ['fr']))[0] ?? 'fr';
    }

    /** Widgets proposés à l'IA : ceux du cœur et des plugins qui fournissent un conseil d'utilisation. */
    private function aiWidgets(): array
    {
        return $this->capabilities->aiWidgets();
    }

    /** Schéma JSON d'une section générée par l'IA, dérivé des règles de validation. */
    private function sectionSchema(): array
    {
        $skip = ['media_id', 'background_image', 'hide_desktop', 'hide_mobile', 'min_height'];

        $widgets = [];
        foreach ($this->aiWidgets() as $type => $widget) {
            $rules = $this->aiRules($widget->rules()) + ContentMigrator::V1_WIDGET;
            $rules = array_diff_key($rules, array_flip($widget->aiExcluded()));
            $widgets[] = [
                'type' => 'object',
                'properties' => ['type' => ['type' => 'string', 'enum' => [$type]], 'settings' => $this->settingsSchema($rules, $skip)],
                'required' => ['type', 'settings'],
                'additionalProperties' => false,
            ];
        }

        return [
            'type' => 'object',
            'properties' => [
                'settings' => $this->settingsSchema(ContentMigrator::V1_SECTION, $skip),
                'columns' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'settings' => $this->settingsSchema(ContentMigrator::V1_COLUMN, $skip),
                        'widgets' => ['type' => 'array', 'items' => ['anyOf' => $widgets]],
                    ],
                    'required' => ['settings', 'widgets'],
                    'additionalProperties' => false,
                ]],
            ],
            'required' => ['settings', 'columns'],
            'additionalProperties' => false,
        ];
    }

    /**
     * Réglages d'un widget proposés à l'IA : réglages simples seulement (pas de
     * typographie fine, d'ombre ni d'espacement), version ordinateur et mobile.
     */
    private function aiRules(array $rules): array
    {
        $out = [];
        foreach (array_diff_key($rules, array_flip(['font_family', 'font_style', 'text_transform', 'line_height', 'letter_spacing'])) as $key => $rule) {
            [$base, $flags] = Schema::split($rule);
            if (in_array(explode(':', $base)[0], ['dim', 'spacing', 'shadow', 'font', 'classes'], true)) {
                continue;
            }
            $out[$key] = $base;
            if (str_contains($flags, 'r')) {
                $out[$key.'_mobile'] = $base;
            }
        }

        return $out;
    }

    private function settingsSchema(array $rules, array $skip): array
    {
        $props = [];
        foreach ($rules as $key => $rule) {
            if (in_array($key, $skip, true)) {
                continue;
            }
            [$type, $args] = array_pad(explode(':', $rule, 2), 2, '');
            $props[$key] = match ($type) {
                'int' => ['type' => ['integer', 'null']],
                'bool' => ['type' => ['boolean', 'null']],
                'enum' => ['anyOf' => [['type' => 'string', 'enum' => explode(',', $args)], ['type' => 'null']]],
                'links' => ['anyOf' => [['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['label' => ['type' => 'string'], 'url' => ['type' => 'string']],
                    'required' => ['label', 'url'],
                    'additionalProperties' => false,
                ]], ['type' => 'null']]],
                // Liste d'éléments : chaque élément décrit par ses champs (sans les images, que l'IA ne fournit pas).
                'list' => ['anyOf' => [['type' => 'array', 'items' => $this->settingsSchema(
                    array_diff_key(ContentSanitizer::listFields($args), ['media_id' => 1, 'image' => 1]), []
                )], ['type' => 'null']]],
                default => ['type' => ['string', 'null']],
            };
        }

        return [
            'type' => 'object',
            'properties' => $props,
            'required' => array_keys($props),
            'additionalProperties' => false,
        ];
    }

    private function withIds(array $sections): array
    {
        $id = fn () => Str::lower(Str::random(10));
        foreach ($sections as &$s) {
            $s['id'] = $id();
            foreach ($s['columns'] ?? [] as &$c) {
                $c['id'] = $id();
                foreach ($c['widgets'] ?? [] as &$w) {
                    $w['id'] = $id();
                }
            }
        }

        return $sections;
    }

    /**
     * Textes traduisibles de l'arbre, indexés par "idWidget.clé" ou, dans une
     * liste, "idWidget.clé.position.champ" (un widget déclare alors « items.*.title »).
     */
    private function extractStrings(array $content, string $which = 'translatable'): array
    {
        $out = [];
        Renderer::walk($content['elements'] ?? [], function ($w) use (&$out, $which) {
            $widget = $this->widgets->get($w['type']);
            foreach ($widget ? ($which === 'fillable' ? $widget->fillable() : $widget->translatable()) : [] as $key) {
                if (str_contains($key, '.*.')) {
                    [$list, $field] = explode('.*.', $key, 2);
                    foreach ((array) ($w['settings'][$list] ?? []) as $i => $item) {
                        if (is_array($item) && is_string($item[$field] ?? null) && $item[$field] !== '') {
                            $out[$w['id'].'.'.$list.'.'.$i.'.'.$field] = $item[$field];
                        }
                    }
                } elseif (isset($w['settings'][$key]) && (is_string($w['settings'][$key]) || is_int($w['settings'][$key])) && $w['settings'][$key] !== '') {
                    $out[$w['id'].'.'.$key] = (string) $w['settings'][$key];
                }
            }
        });

        return $out;
    }

    private function applyStrings(array $content, array $translated): array
    {
        $byNode = [];
        foreach ($translated as $key => $text) {
            [$id, $path] = array_pad(explode('.', $key, 2), 2, null);
            if ($path !== null) {
                $byNode[$id][$path] = $text;
            }
        }
        $apply = function (array $nodes) use (&$apply, $byNode): array {
            foreach ($nodes as &$node) {
                foreach ($byNode[$node['id']] ?? [] as $path => $text) {
                    // Seuls les textes existants sont remplacés (pas de nouveau réglage inventé).
                    if (\Illuminate\Support\Arr::has($node['settings'], $path)) {
                        \Illuminate\Support\Arr::set($node['settings'], $path, $text);
                    }
                }
                if (($node['type'] ?? null) === 'container') {
                    $node['children'] = $apply($node['children'] ?? []);
                }
            }

            return $nodes;
        };
        $content['elements'] = $apply($content['elements'] ?? []);

        return $content;
    }

    /** Version allégée de la page pour l'audit (structure, textes, couleurs). */
    private function outline(array $content): array
    {
        $map = function (array $nodes) use (&$map): array {
            $out = [];
            foreach ($nodes as $n) {
                $o = $n['settings'];
                if ($n['type'] === 'container') {
                    $out[] = array_filter([
                        'type' => 'container',
                        'anchor' => $o['css_id'] ?? null,
                        'background_color' => $o['background_color'] ?? null,
                        'text_color' => $o['text_color'] ?? null,
                        'overlay_color' => $o['overlay_color'] ?? null,
                        'children' => $map($n['children']),
                    ], fn ($v) => $v !== null);

                    continue;
                }
                $out[] = array_filter([
                    'id' => $n['id'],
                    'type' => $n['type'],
                    'tag' => $o['tag'] ?? null,
                    'text' => isset($o['html']) ? Str::limit(trim(strip_tags($o['html'])), 600) : ($o['text'] ?? null),
                    'color' => $o['color'] ?? $o['bg_color'] ?? $o['text_color'] ?? null,
                    'url' => $o['url'] ?? $o['link'] ?? null,
                    'alt' => $n['type'] === 'image' ? ($o['alt'] ?? '') : null,
                    'has_image' => $n['type'] === 'image' ? ! empty($o['url']) : null,
                ], fn ($v) => $v !== null);
            }

            return $out;
        };

        return $map($content['elements'] ?? []);
    }

    /** Images de la médiathèque envoyées au modèle pour proposer des textes alternatifs (max 8). */
    private function imagesForVision(array $content): array
    {
        $ids = [];
        Renderer::walk($content['elements'] ?? [], function ($w) use (&$ids) {
            if ($w['type'] === 'image' && ! empty($w['settings']['media_id'])) {
                $ids[$w['id']] = $w['settings']['media_id'];
            }
        });

        $media = Media::query()->whereIn('id', array_values($ids))->get()->keyBy('id');
        $out = [];
        foreach (array_slice($ids, 0, 8, true) as $widgetId => $mediaId) {
            $m = $media[$mediaId] ?? null;
            if (! $m || ! in_array($m->mime_type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true) || $m->size > 4 * 1024 * 1024) {
                continue;
            }
            $data = Storage::disk($m->disk)->get($m->path);
            if ($data === null) {
                continue;
            }
            $out[$widgetId] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $m->mime_type, 'data' => base64_encode($data)]];
        }

        return $out;
    }

    private function uniqueSlug(string $title, string $locale): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        $i = 2;
        while (Page::withTrashed()->where('locale', $locale)->where('slug', $slug)->exists() || in_array($slug, ['admin', 'install', 'storage', 'build', 'up'], true)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
