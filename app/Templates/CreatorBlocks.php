<?php

namespace App\Templates;

use App\Templates\Kit as K;

/**
 * Blocs des modèles qui exploitent les widgets récents du builder : lecteur audio, galerie
 * filtrable, animation Lottie, documents à télécharger, moyens de don, texte défilant,
 * parallaxe à couches, titre rempli d'une image, particules, grille magazine, catégories
 * en cartes, FAQ avec recherche, formulaire avancé et newsletter. Comme Blocks, ils
 * n'utilisent que les couleurs globales.
 *
 * Fichiers d'exemple : ['nom', …] → Kit::file (son, animation, PDF), toujours préfixés par le pack.
 */
final class CreatorBlocks
{
    private const ZERO = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

    private static function title(array $d, string $align = 'center', bool $dark = false): ?array
    {
        if (empty($d['title'])) {
            return null;
        }

        return K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], $d['tag'] ?? 'h2', ['align' => $align, 'font_size' => 40, 'font_size_tablet' => 34, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
            ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 18, 'color' => $dark ? 'rgba(255,255,255,0.78)' : 'global:doux', 'line_height' => '1.65']) : null,
        ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => $align === 'center' ? 760 : 1140, 'padding' => self::ZERO]);
    }

    private static function bg(string $tone): array
    {
        return match ($tone) {
            'light' => ['background_color' => 'global:clair'],
            'dark' => ['background_color' => 'global:secondary', 'text_color' => '#ffffff'],
            'primary' => ['background_color' => 'global:primary', 'text_color' => '#ffffff'],
            default => [],
        };
    }

    private static function corners(int $r): array
    {
        return ['t' => $r, 'r' => $r, 'b' => $r, 'l' => $r];
    }

    private static function buttons(Theme $t, array $buttons, string $align = 'left', bool $dark = false): ?array
    {
        if (! $buttons) {
            return null;
        }
        $out = [];
        foreach (array_values($buttons) as $i => $b) {
            $out[] = K::btn($t, $b[0], $b[1], $b[2] ?? ($i === 0 ? ($dark ? 'accent' : 'primary') : ($dark ? 'outline-light' : 'outline')));
        }

        return K::buttons($out, $align);
    }

    /** Colonne de texte commune : sur-titre, titre, paragraphes, puces, boutons. */
    private static function text(Theme $t, array $d, string $width, bool $dark = false): array
    {
        return K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], $dark ? ['color' => 'global:accent'] : []) : null,
            K::h($d['title'], 'h2', ['font_size' => 38, 'font_size_tablet' => 34, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
            ! empty($d['html']) ? K::p($d['html'], ['font_size' => 17, 'line_height' => '1.7', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
            ! empty($d['bullets']) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:circle-check', 'text' => $b], $d['bullets']), 'icon_color' => $dark ? 'global:accent' : 'global:primary', 'gap' => 12]) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], $width, ['gap' => 18, 'justify' => 'center']);
    }

    /** Fichier d'exemple : [nom, extension, texte alternatif, fabrication]. */
    private static function file(array $f): array
    {
        return K::file($f[0], $f[1], $f[2], $f[3]);
    }

    // ─── Accueil ────────────────────────────────────────────────────────

    /** Particules animées en fond d'une section (héros foncé, bandeau) : $kind = dots | links | snow | bubbles | stars. */
    public static function particles(array $section, string $kind = 'links', string $color = 'global:accent', int $count = 60): array
    {
        $section['settings'] += ['particles' => $kind, 'particles_color' => $color, 'particles_count' => $count, 'particles_speed' => 3];

        return $section;
    }

    /** Séparateur de forme en bas d'une section (vague, courbe…), de la couleur de la section suivante. */
    public static function shape(array $section, string $shape = 'wave', string $color = '#ffffff', int $height = 70): array
    {
        $section['settings'] += ['shape_bottom' => $shape, 'shape_bottom_color' => $color, 'shape_bottom_height' => $height, 'shape_bottom_height_mobile' => (int) round($height / 2)];

        return $section;
    }

    /**
     * Très grand titre rempli d'une photo (texte image), sous-titre et boutons, centrés.
     * $d : word, photo [slot, icône, alt], eyebrow, text, buttons, bg.
     */
    public static function imageText(Theme $t, array $d): array
    {
        $dark = in_array($d['bg'] ?? 'white', ['dark', 'primary'], true);
        $photo = K::photoFields($d['photo'][0], $d['photo'][1], $d['photo'][2]);

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['word'], $d['tag'] ?? 'h2', [
                'fill_image' => $photo['url'], 'fill_media_id' => $photo['media_id'], 'color' => 'global:secondary',
                'align' => 'center', 'font_size' => 150, 'font_size_tablet' => 56, 'font_size_mobile' => 40,
                'font_weight' => '900', 'line_height' => '0.95', 'letter_spacing' => '-0.03em', 'text_transform' => 'uppercase',
            ]),
            ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'center', $dark),
            // Cadre « overflow: hidden » : le mot géant est décoratif, comme le nom géant d'un pied de page.
        ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 1000, 'align' => 'center', 'overflow' => 'hidden', 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Parallaxe à couches : photos superposées qui bougent à des vitesses différentes, à côté d'un texte.
     * $d : layers [[slot, icône, alt, profondeur, x %, y %, largeur %]], eyebrow, title, html, bullets, buttons, reverse, bg, trigger.
     */
    public static function parallax(Theme $t, array $d): array
    {
        $dark = in_array($d['bg'] ?? 'white', ['dark', 'primary'], true);
        $layers = array_map(function ($l) {
            $f = K::photoFields($l[0], $l[1], $l[2]);

            return ['url' => $f['url'], 'media_id' => $f['media_id'], 'depth' => $l[3], 'x' => $l[4], 'y' => $l[5], 'width' => $l[6]];
        }, $d['layers']);
        $visual = K::col([K::w('parallax-layers', [
            'layers' => $layers, 'trigger' => $d['trigger'] ?? 'both', 'alt' => $d['alt'] ?? $d['layers'][0][2],
            'height' => 520, 'height_tablet' => 440, 'height_mobile' => 340, 'radius' => $t->radius * 2,
            'bg_color' => $dark ? 'rgba(255,255,255,0.06)' : 'global:clair',
        ])], '55%');
        $text = self::text($t, $d, '45%', $dark);

        return K::section($t, [K::row(! empty($d['reverse']) ? [$text, $visual] : [$visual, $text], ['gap' => 64, 'gap_tablet' => 40, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Animation Lottie à côté d'un texte. $d : animation [nom, type (pulse | equalizer | orbit), alt],
     * eyebrow, title, html, bullets, buttons, reverse, bg.
     */
    public static function lottie(Theme $t, array $d): array
    {
        $dark = in_array($d['bg'] ?? 'white', ['dark', 'primary'], true);
        [$name, $kind, $alt] = $d['animation'];
        $visual = K::col([K::w('lottie', self::file([$name, 'json', $alt, ['lottie', $kind]]) + [
            'alt' => $alt, 'trigger' => 'view', 'loop' => true, 'max_width' => 420, 'max_width_mobile' => 280, 'align' => 'center',
        ])], '45%', ['justify' => 'center']);
        $text = self::text($t, $d, '55%', $dark);

        return K::section($t, [K::row(! empty($d['reverse']) ? [$text, $visual] : [$visual, $text], ['gap' => 64, 'gap_tablet' => 40, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    /** Texte défilant en bandeau : items (textes), tone (primary | dark | accent | light), outline. */
    public static function marquee(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'primary';
        $color = match ($tone) {
            'accent' => 'global:secondary',
            'light' => 'global:secondary',
            default => '#ffffff',
        };
        $bg = match ($tone) {
            'accent' => ['background_color' => 'global:accent'],
            'light' => ['background_color' => 'global:clair'],
            'dark' => ['background_color' => 'global:secondary'],
            default => ['background_color' => 'global:primary'],
        };

        return K::section($t, [K::w('marquee', [
            'items' => array_map(fn ($text) => ['text' => $text], $d['items']),
            'separator' => $d['separator'] ?? 'star', 'style' => ! empty($d['outline']) ? 'outline' : 'fill', 'direction' => $d['direction'] ?? 'left',
            'speed' => $d['speed'] ?? 40, 'pause' => true, 'rotate' => $d['rotate'] ?? 0,
            'font_size' => 44, 'font_size_tablet' => 36, 'font_size_mobile' => 26, 'font_weight' => '800', 'text_transform' => 'uppercase',
            'gap' => 36, 'color' => $color, 'separator_color' => $tone === 'accent' ? 'global:primary' : 'global:accent',
        ])], $bg + ['content_width' => 'full', 'padding' => ['t' => 26, 'r' => 0, 'b' => 26, 'l' => 0], 'overflow' => 'hidden']);
    }

    // ─── Musique et médias ──────────────────────────────────────────────

    /**
     * Lecteur audio : une pochette et une liste de morceaux.
     * $d : eyebrow, title, intro, cover [slot, icône, alt], tracks [[titre, sous-titre, fichier, type de morceau]], bg, html.
     */
    public static function audio(Theme $t, array $d): array
    {
        $cover = K::photoFields($d['cover'][0], $d['cover'][1], $d['cover'][2]);
        $players = array_map(fn ($tr) => K::w('audio', self::file([$tr[2], 'wav', $tr[0], ['audio', $tr[3] ?? 'groove']]) + [
            'title' => $tr[0], 'subtitle' => $tr[1], 'cover' => $cover['url'], 'cover_media_id' => $cover['media_id'],
            'download' => false, 'accent' => 'global:primary', 'bg_color' => '#ffffff', 'text_color' => 'global:texte', 'radius' => min(20, $t->radius),
        ]), $d['tracks']);

        return K::section($t, [K::row([
            K::col([
                self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'),
                K::box([K::photo($d['cover'][0], $d['cover'][1], $d['cover'][2])], ['padding' => self::ZERO, 'border_radius' => self::corners($t->radius), 'overflow' => 'hidden', 'max_width' => 420, 'max_width_mobile' => 320]),
            ], '40%', ['gap' => 24]),
            K::col($players, '60%', ['gap' => 14, 'justify' => 'center']),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($d['bg'] ?? 'light'));
    }

    /** Agenda de concerts ou de dates : items [[jour, mois, ville, lieu, bouton, lien]] en lignes. */
    public static function tour(Theme $t, array $d): array
    {
        $rows = array_map(fn ($i) => K::box([
            K::box([
                K::h($i[0], 'p', ['align' => 'center', 'font_size' => 30, 'font_weight' => '800', 'line_height' => '1', 'color' => '#ffffff']),
                K::h($i[1], 'p', ['align' => 'center', 'font_size' => 13, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.1em', 'color' => 'rgba(255,255,255,0.85)']),
            ], ['width' => '84px', 'gap' => 4, 'justify' => 'center', 'background_color' => 'global:primary', 'border_radius' => self::corners(max(6, $t->radius - 4)), 'padding' => ['t' => 14, 'r' => 8, 'b' => 14, 'l' => 8]]),
            K::box([
                K::h($i[2], 'h3', ['font_size' => 21, 'font_size_mobile' => 19, 'font_weight' => '700']),
                K::p($i[3], ['color' => 'global:doux', 'font_size' => 15]),
            ], ['gap' => 4, 'grow' => true, 'width' => 'auto', 'justify' => 'center', 'padding' => self::ZERO]),
            K::btn($t, $i[4], $i[5] ?? '/contact', ($i[6] ?? false) ? 'outline' : 'primary', ['size' => 'md']),
        ], $t->card(['direction' => 'row', 'direction_mobile' => 'row', 'wrap' => 'wrap', 'align' => 'center', 'gap' => 24, 'gap_mobile' => 16,
            'padding' => ['t' => 18, 'r' => 24, 'b' => 18, 'l' => 18], 'padding_mobile' => ['t' => 16, 'r' => 16, 'b' => 16, 'l' => 16]])), $d['items']);

        return K::section($t, [self::title($d), K::box($rows, ['gap' => 14, 'content_width' => 'boxed', 'max_width' => 920, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /** Galerie filtrable en mosaïque : photos [[slot, icône, alt, catégorie]]. */
    public static function gallery(Theme $t, array $d): array
    {
        return K::section($t, [
            self::title($d),
            K::w('gallery', [
                'images' => array_map(fn ($p) => K::photoFields($p[0], $p[1], $p[2]) + array_filter(['caption' => $p[2], 'category' => $p[3] ?? null]), $d['photos']),
                'layout' => $d['layout'] ?? 'masonry', 'filters' => ! empty($d['all']), 'all_label' => $d['all'] ?? null,
                'columns' => $d['cols'] ?? 3, 'columns_tablet' => 2, 'columns_mobile' => 1, 'gap' => 16, 'ratio' => ($d['layout'] ?? 'masonry') === 'masonry' ? 'auto' : '4:3',
                'radius' => $t->radius, 'lightbox' => true, 'captions' => $d['captions'] ?? false,
            ]),
        ], self::bg($d['bg'] ?? 'white'));
    }

    // ─── Blog ───────────────────────────────────────────────────────────

    /** Grille d'articles « magazine » (un grand article à la une, les autres autour). */
    public static function magazine(Theme $t, array $d): array
    {
        return K::section($t, [self::title($d), K::w('posts', array_filter([
            'source' => $d['source'] ?? 'latest', 'count' => $d['count'] ?? 5, 'layout' => 'magazine', 'gap' => 24,
            'style' => ['shadow' => 'shadow', 'border' => 'border', 'flat' => 'flat', 'tinted' => 'border'][$t->cards] ?? 'shadow',
            'accent' => 'global:primary', 'show_category' => true, 'show_date' => true, 'show_excerpt' => true,
            'more_text' => $d['more'] ?? null, 'title_size' => 22, 'title_size_mobile' => 19, 'pagination' => ($d['source'] ?? 'latest') === 'current',
        ]))], self::bg($d['bg'] ?? 'white'));
    }

    /** Catégories du blog en cartes (description et nombre d'articles). */
    public static function categories(Theme $t, array $d): array
    {
        return K::section($t, [self::title($d), K::w('terms-list', [
            'taxonomy' => 'category', 'layout' => 'cards', 'columns' => $d['cols'] ?? 3, 'columns_tablet' => 2, 'columns_mobile' => 1,
            'show_description' => true, 'show_count' => true, 'hide_empty' => false, 'order' => 'name', 'accent' => 'global:primary', 'font_size' => 20,
        ])], self::bg($d['bg'] ?? 'light'));
    }

    // ─── Associations, coopératives ─────────────────────────────────────

    /** FAQ avec champ de recherche, en pleine largeur : items [[question, réponse]]. */
    public static function faq(Theme $t, array $d): array
    {
        return K::section($t, [self::title($d), K::box([K::w('accordion', [
            'items' => array_map(fn ($i) => ['title' => $i[0], 'html' => '<p>'.e($i[1]).'</p>'], $d['items']),
            'open_first' => false, 'faq_schema' => true, 'accent' => 'global:primary', 'style' => 'boxed',
            'search' => true, 'search_placeholder' => $d['placeholder'] ?? null,
        ])], ['content_width' => 'boxed', 'max_width' => 860, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Documents à télécharger (PDF fabriqués à la construction) :
     * items [[nom du fichier, titre, description, date, [lignes du PDF]]], layout list | grid, html à gauche facultatif.
     */
    public static function documents(Theme $t, array $d): array
    {
        $items = array_map(fn ($i) => array_filter(['title' => $i[1]] + self::file([$i[0], 'pdf', $i[1], ['pdf', $i[1], $i[4] ?? []]]) + ['description' => $i[2], 'date' => $i[3] ?? null]), $d['items']);
        $grid = ($d['layout'] ?? 'list') === 'grid';
        $widget = K::w('documents', [
            'items' => $items, 'layout' => $grid ? 'grid' : 'list', 'columns' => $grid ? ($d['cols'] ?? 3) : null, 'columns_tablet' => $grid ? 2 : null,
            'button_text' => $d['button'] ?? null, 'show_size' => false, 'accent' => 'global:primary', 'card_bg' => '#ffffff', 'radius' => min(16, $t->radius),
        ]);
        if (! empty($d['side'])) {
            return K::section($t, [K::row([
                K::col([self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'), self::buttons($t, $d['buttons'] ?? [])], '38%', ['gap' => 20]),
                K::col([$widget], '62%'),
            ], ['gap' => 56, 'gap_tablet' => 32])], self::bg($d['bg'] ?? 'light'));
        }

        return K::section($t, [self::title($d), K::box([$widget], ['content_width' => 'boxed', 'max_width' => $grid ? 1140 : 860, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'light'));
    }

    /**
     * Moyens de donner ou de cotiser (carte, virement, paiement mobile…) avec bouton « copier » :
     * items [[type (card | bank | mobile | other), libellé, numéro, titulaire, note, lien?, bouton?]].
     */
    public static function donation(Theme $t, array $d): array
    {
        $widget = K::w('donation', [
            'items' => array_map(fn ($i) => array_filter(['kind' => $i[0], 'label' => $i[1], 'number' => $i[2], 'holder' => $i[3], 'note' => $i[4], 'url' => $i[5] ?? null, 'button_text' => $i[6] ?? null]), $d['items']),
            'columns' => min(3, count($d['items'])), 'columns_tablet' => count($d['items']) >= 2 ? 2 : 1, 'columns_mobile' => 1,
            'copy_label' => $d['copy'] ?? null, 'accent' => 'global:primary', 'card_bg' => '#ffffff', 'radius' => min(16, $t->radius),
        ]);

        return K::section($t, [self::title($d), $widget], self::bg($d['bg'] ?? 'light') + ['css_id' => $d['anchor'] ?? 'donner']);
    }

    /** Bandeau d'inscription à la newsletter : titre et texte à gauche, formulaire à droite. */
    public static function newsletter(Theme $t, array $d): array
    {
        $dark = ($d['tone'] ?? 'primary') !== 'light';
        $box = K::box([K::row([
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], $dark ? ['color' => 'global:accent'] : []) : null,
                K::h($d['title'], 'h2', ['font_size' => 32, 'font_size_tablet' => 30, 'font_size_mobile' => 26, 'font_weight' => '800', 'line_height' => '1.2']),
                K::p($d['text'], ['font_size' => 17, 'color' => $dark ? 'rgba(255,255,255,0.85)' : 'global:doux']),
            ], '50%', ['gap' => 12, 'justify' => 'center']),
            K::col([K::w('newsletter', [
                'layout' => $d['layout'] ?? 'stacked', 'show_name' => $d['name'] ?? true, 'button_text' => $d['button'],
                'consent_text' => $d['consent'] ?? null, 'button_color' => $dark ? 'global:accent' : 'global:primary', 'field_radius' => min(12, $t->radius),
            ] + ($dark ? ['custom_css' => 'selector .gp-news .gp-btn { color: var(--gp-secondary); }'] : []))], '50%', ['justify' => 'center']),
        ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'center'])], ($dark ? ['background_color' => ($d['tone'] ?? 'primary') === 'dark' ? 'global:secondary' : 'global:primary', 'text_color' => '#ffffff'] : ['background_color' => 'global:clair']) + [
            'padding' => ['t' => 56, 'r' => 48, 'b' => 56, 'l' => 48], 'padding_tablet' => ['t' => 48, 'r' => 36, 'b' => 48, 'l' => 36], 'padding_mobile' => ['t' => 36, 'r' => 22, 'b' => 36, 'l' => 22],
            'border_radius' => self::corners($t->radius * 2), 'content_width' => 'boxed', 'max_width' => 1080,
        ]);

        return K::section($t, [$box], ['padding' => ['t' => 48, 'r' => 20, 'b' => 48, 'l' => 20], 'css_id' => $d['anchor'] ?? 'newsletter']);
    }

    /**
     * Formulaire avancé (inscription, adhésion, candidature) à côté d'un texte d'introduction.
     * fields [[type, libellé, nom, obligatoire?, largeur (100 | 50 | 33), options (une par ligne), indication]].
     */
    public static function form(Theme $t, array $d): array
    {
        $fields = array_map(fn ($f) => array_filter([
            'type' => $f[0], 'label' => $f[1], 'name' => $f[2], 'required' => $f[3] ?? false, 'width' => (string) ($f[4] ?? '100'),
            'options' => isset($f[5]) ? implode("\n", (array) $f[5]) : null, 'placeholder' => $f[6] ?? null,
        ], fn ($v) => $v !== null && $v !== false), $d['fields']);
        $form = K::col([K::w('form', array_filter([
            'form_name' => $d['name'] ?? null, 'fields' => $fields, 'button_text' => $d['button'], 'success_message' => $d['success'] ?? null,
            'email_subject' => $d['subject'] ?? null, 'button_color' => 'global:primary', 'button_align' => 'stretch', 'field_radius' => min(12, $t->radius),
        ]))], '58%', $t->card(['padding' => ['t' => 40, 'r' => 36, 'b' => 40, 'l' => 36], 'padding_mobile' => ['t' => 28, 'r' => 20, 'b' => 28, 'l' => 20]]));

        return K::section($t, [K::row([
            K::col([
                self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'),
                ! empty($d['bullets']) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:circle-check', 'text' => $b], $d['bullets']), 'icon_color' => 'global:primary', 'gap' => 12]) : null,
            ], '42%', ['gap' => 24]),
            $form,
        ], ['gap' => 56, 'gap_tablet' => 32])], self::bg($d['bg'] ?? 'light') + ['css_id' => $d['anchor'] ?? 'formulaire']);
    }

    /** Encadré « espace réservé » : explique l'accès par mot de passe (page protégée), lien vers la page. */
    public static function members(Theme $t, array $d): array
    {
        return K::section($t, [K::box([K::row([
            K::col([K::w('icon', ['icon' => 'lucide:lock', 'size' => 40, 'color' => 'global:primary'])], '15%', ['width_mobile' => '100%']),
            K::col([
                K::h($d['title'], 'h2', ['font_size' => 28, 'font_size_mobile' => 24, 'font_weight' => '800']),
                K::p($d['text'], ['color' => 'global:doux', 'font_size' => 17]),
                self::buttons($t, $d['buttons'] ?? []),
            ], '85%', ['gap' => 12, 'width_mobile' => '100%']),
        ], ['gap' => 24, 'align' => 'center'])], $t->card(['content_width' => 'boxed', 'max_width' => 900, 'padding' => ['t' => 36, 'r' => 36, 'b' => 36, 'l' => 36], 'padding_mobile' => ['t' => 28, 'r' => 22, 'b' => 28, 'l' => 22]]))],
            self::bg($d['bg'] ?? 'white'));
    }
}
