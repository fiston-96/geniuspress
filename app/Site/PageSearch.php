<?php

namespace App\Site;

use App\Builder\Renderer;
use App\Models\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Recherche du site dans les pages : pages publiées de la langue, sans mot de passe, dont le titre,
 * la description ou le texte visible (titres, paragraphes, boutons, listes…) contient tous les mots.
 * La base trie d'abord grossièrement (JSON brut), le texte visible confirme.
 */
final class PageSearch
{
    /** Réglages qui ne sont jamais du texte lu par le visiteur (adresses, styles, identifiants…). */
    private const SKIP = '/(url|link|href|image|src|color|icon|^id$|class|css|anim|video|size|width|height|align|font|style|^tag$|position|gap|padding|margin|radius|border|shadow|opacity|_tablet|_mobile|_hover|target|layout|ratio|effect|overlay|query|source|mode|type)/i';

    public const MAX = 8;

    /** @return Collection<int, array{page: Page, excerpt: string}> */
    public static function find(string $locale, string $search): Collection
    {
        $words = array_slice(array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($search))), fn ($w) => mb_strlen($w) >= 2)), 0, 6);
        if (! $words) {
            return collect();
        }
        $query = Page::query()->published()->where('locale', $locale)->whereNull('password');
        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('meta_description', 'like', $like)->orWhere('content', 'like', $like));
        }

        return $query->orderByDesc('is_home')->orderBy('title')->limit(60)->get()
            ->map(function (Page $page) use ($words) {
                $text = self::text($page);
                $haystack = mb_strtolower($page->title.' '.$page->meta_description.' '.$text);
                foreach ($words as $word) {
                    if (! str_contains($haystack, $word)) {
                        return null;
                    }
                }

                return ['page' => $page, 'excerpt' => self::excerpt($page->meta_description ?: $text, $words[0])];
            })
            ->filter()->take(self::MAX)->values();
    }

    /** Texte visible d'une page : chaînes des réglages de ses widgets, sans balises ni réglages techniques. */
    public static function text(Page $page): string
    {
        $parts = [];
        Renderer::walk((array) (($page->content ?? [])['elements'] ?? []), function ($node) use (&$parts) {
            self::collect((array) ($node['settings'] ?? []), $parts);
        });

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)));
    }

    private static function collect(array $settings, array &$parts): void
    {
        foreach ($settings as $key => $value) {
            if (is_string($key) && preg_match(self::SKIP, $key)) {
                continue;
            }
            if (is_array($value)) {
                self::collect($value, $parts);
            } elseif (is_string($value) && preg_match('/\p{L}{2}/u', $value) && ! preg_match('#^(https?:|/|\#|mailto:|tel:)#', $value)) {
                $parts[] = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>', '</h2>', '</h3>'], ' ', $value)), ENT_QUOTES);
            }
        }
    }

    /** Extrait autour du premier mot trouvé. */
    private static function excerpt(string $text, string $word): string
    {
        $pos = mb_stripos($text, $word);
        $start = $pos === false ? 0 : max(0, $pos - 70);

        return ($start > 0 ? '…' : '').Str::limit(mb_substr($text, $start), 180);
    }
}
