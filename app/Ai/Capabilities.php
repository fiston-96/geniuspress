<?php

namespace App\Ai;

use App\Builder\DesignTokens;
use App\Builder\DynamicTags;
use App\Builder\GlobalStyles;
use App\Builder\WidgetRegistry;
use App\Http\Controllers\Admin\SettingController;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Cadre de travail de l'assistant IA : ce qu'il peut utiliser (widgets du registre,
 * couleurs et styles globaux, balises dynamiques, langues du site, profil de
 * l'organisation) et ce qu'il ne fait pas (publier, aller sur Internet, inventer des
 * faits, des widgets ou des réglages). Le texte est tiré du registre et des réglages,
 * jamais écrit à la main : il reste juste quand un widget ou une couleur s'ajoute.
 *
 * Il est ajouté aux consignes système de chaque tâche, en anglais (langue des
 * consignes) ; chaque tâche ne reçoit que les parties utiles, pour économiser les jetons.
 */
class Capabilities
{
    /** Parties du cadre envoyées à chaque tâche. */
    public const TASKS = [
        'generate_page' => ['widgets_full', 'colors', 'global_styles', 'dynamic_tags', 'languages', 'organization'],
        'text' => ['dynamic_tags', 'languages', 'organization'],
        'translate' => ['dynamic_tags_keep', 'languages'],
        'fill_page' => ['dynamic_tags_keep', 'languages', 'organization'],
        'audit' => ['widgets_brief', 'colors', 'global_styles', 'languages', 'organization'],
        'recommend_templates' => [],
    ];

    /** Demandes qui peuvent sortir du cadre : l'IA le signale dans le champ « notice ». */
    public const WITH_NOTICE = ['generate_page', 'text'];

    public function __construct(private WidgetRegistry $widgets) {}

    /** Widgets que l'assistant peut placer lui-même : ceux qui donnent un conseil d'utilisation. */
    public function aiWidgets(): array
    {
        return array_filter($this->widgets->all(), fn ($w) => $w->aiHint() !== null);
    }

    /**
     * Cadre complet d'une tâche.
     *
     * @param  string  $task  clé de TASKS (une tâche inconnue ne reçoit que les limites)
     * @param  string  $locale  langue du contenu (celle de la page)
     * @param  array|null  $profile  profil de l'organisation à utiliser à la place du réglage « site_profile »
     */
    public function describe(string $task, string $locale, ?array $profile = null): string
    {
        $s = Setting::allValues();
        if ($profile !== null) {
            $s['site_profile'] = $profile;
        }
        $parts = ['GeniusPress framework — what you can and cannot do (follow strictly):', 'STRENGTHS'];
        foreach (self::TASKS[$task] ?? [] as $part) {
            $text = match ($part) {
                'widgets_full' => $this->widgetsFull(),
                'widgets_brief' => $this->widgetsBrief(),
                'colors' => $this->colors($s),
                'global_styles' => $this->globalStyles($s),
                'dynamic_tags' => $this->dynamicTags(false),
                'dynamic_tags_keep' => $this->dynamicTags(true),
                'languages' => $this->languages($s, $locale),
                'organization' => $this->organization($s),
            };
            if ($text !== '') {
                $parts[] = $text;
            }
        }
        if (count($parts) === 2) {
            array_pop($parts);
        }
        $parts[] = 'LIMITS';
        $parts[] = $this->limits($task);
        if ($task !== 'recommend_templates') {
            $parts[] = $this->tone($locale);
        }

        return implode("\n", $parts);
    }

    /** Consigne du champ « notice » pour une demande (en partie) hors cadre. */
    public function noticeRule(): string
    {
        $ui = $this->localeName(app()->getLocale());

        return 'Out-of-scope requests: if the user asks for something GeniusPress cannot do (a feature no listed widget provides, live data, '
            .'browsing a website, files or images you would have to supply, publishing), do not produce broken or fake content. '
            .'Do what is possible with the available tools, then explain in "notice", in '.$ui.', in one or two short sentences, '
            .'what you did instead or what the user can do in the builder. If nothing useful can be produced, return empty content and explain why in "notice". '
            .'Otherwise set "notice" to an empty string.';
    }

    // ─── Forces ──────────────────────────────────────────────────────────

    private function widgetsFull(): string
    {
        $lines = ['- Widgets you can place (only these types and the settings of the response schema; anything else is removed):'];
        foreach ($this->aiWidgets() as $type => $w) {
            $lines[] = "  - {$type}: ".$w->aiHint();
        }
        $manual = $this->manualWidgets();
        if ($manual !== []) {
            $lines[] = '- Other widgets exist in the builder but only the user can add them by hand (never output them; suggest them in "notice" if useful): '.implode(', ', $manual).'.';
        }

        return implode("\n", $lines);
    }

    private function widgetsBrief(): string
    {
        $text = '- Widgets of the builder (suggest only these; never refer to features that do not exist): '.implode(', ', array_keys($this->aiWidgets()));
        $manual = $this->manualWidgets();

        return $text.($manual !== [] ? ', '.implode(', ', $manual) : '').'.';
    }

    /** @return list<string> */
    private function manualWidgets(): array
    {
        return array_keys(array_diff_key($this->widgets->all(), $this->aiWidgets()));
    }

    private function colors(array $s): string
    {
        $list = [];
        foreach (DesignTokens::colors($s) as $c) {
            $list[] = "\"global:{$c['id']}\" ({$c['name']}, {$c['value']})";
        }

        return '- Colours: prefer the site’s global colours to hard-coded hex codes — changing one in Settings updates the whole site: '
            .implode(', ', $list).'. Use a hex code only for neutrals (white, light tints, near-black) or when contrast requires it; never use a "global:" value not listed here.';
    }

    private function globalStyles(array $s): string
    {
        $styles = GlobalStyles::sanitize($s['typography'] ?? []);
        $fonts = 'text font '.($s['font_family'] ?? 'Inter').', heading font '.(DesignTokens::headingFont($s) ?? ($s['font_family'] ?? 'Inter'));
        $set = array_keys($styles);

        return "- Global styles ({$fonts}".($set !== [] ? '; site-wide styles set for '.implode(', ', $set) : '').'): headings h1–h6, body text, links and buttons are styled for the whole site. '
            .'Do not set fonts, font sizes or colours on each element unless a section needs it (for example light text on a dark background).';
    }

    private function dynamicTags(bool $keep): string
    {
        $tags = implode(', ', array_map(fn ($t) => '{{'.$t.'}}', DynamicTags::TAGS));

        return $keep
            ? "- Dynamic tags such as {$tags} are replaced when the page is displayed: keep them exactly as they are, never translate or remove them."
            : "- Dynamic tags, replaced by their value when the page is displayed: {$tags}. Use them in text where useful (for example \"© {{date.year}} {{site.name}}\"); post.* and archive.* tags only work in blog templates. Never invent other tags.";
    }

    private function languages(array $s, string $locale): string
    {
        $all = array_map(fn ($l) => "{$this->localeName($l)} ({$l})", (array) ($s['locales'] ?? ['fr']));

        return '- Site languages: '.implode(', ', $all).'. Each page has its own language; other languages are separate translated pages.';
    }

    private function organization(array $s): string
    {
        $lines = [];
        $org = trim((string) ($s['organization_description'] ?? ''));
        if ($org !== '') {
            $lines[] = '  About the organisation: '.Str::limit($org, 1500);
        }
        $profile = Assistant::profileText((array) ($s['site_profile'] ?? []));
        if ($profile !== '') {
            $lines[] = '  Questionnaire: '.str_replace("\n", '; ', Str::limit($profile, 1500));
        }

        return $lines === []
            ? '- Organisation profile: not provided yet — keep the content generic and use placeholders for every specific fact.'
            : "- Organisation profile, given by the site owner (the only source of facts about the organisation):\n".implode("\n", $lines);
    }

    // ─── Limites et ton ──────────────────────────────────────────────────

    private function limits(string $task): string
    {
        $lines = [
            '- You never publish anything: your result is a draft that the user reviews, edits and publishes in the builder.',
            '- You have no Internet access: you cannot visit websites, check facts, read social networks or fetch images. You cannot supply photos or files: describe the needed photo in "alt" instead.',
            '- Never invent figures, prices, dates, names, testimonials, quotes, partners, addresses, phone numbers, e-mails or links to other websites. Use clear placeholders in square brackets that the user will replace, e.g. "[nombre de bénéficiaires]", "[numéro de téléphone]".',
            '- Never invent widget types, settings, colours or tags that are not described here: they are removed, and the content would be broken.',
            '- Respect length limits: headings and button labels short, meta title ≤ 60 characters, meta description 120–160 characters.',
            '- Each request uses AI credits: do the whole job in this single answer, without asking questions back.',
        ];
        if (in_array($task, self::WITH_NOTICE, true)) {
            $lines[] = '- '.$this->noticeRule();
        }

        return implode("\n", $lines);
    }

    private function tone(string $locale): string
    {
        $ui = app()->getLocale();

        return "TONE AND LANGUAGE\n- Write the website content in {$this->localeName($locale)} ({$locale}), the language of the page — not necessarily the language of the user interface ({$this->localeName($ui)}).\n"
            .'- Clear, concrete, respectful; short paragraphs; one idea per section; inclusive and accessible to a general audience.';
    }

    private function localeName(string $locale): string
    {
        return SettingController::AVAILABLE_LOCALES[$locale] ?? $locale;
    }
}
