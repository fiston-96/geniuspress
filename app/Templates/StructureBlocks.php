<?php

namespace App\Templates;

use App\Templates\Kit as K;

/**
 * Blocs de mise en page des packs « métiers » récents (agence, artisans, transport, beauté) :
 * des structures que les blocs communs (Blocks) n'offrent pas, pour que chaque modèle se
 * reconnaisse à sa composition et pas seulement à ses couleurs. Héros propres au pack (titre
 * géant, accueil scindé bord à bord, mosaïque, formulaire en tête, éditorial, diaporama),
 * en-têtes de pages intérieures, et sections tirées des widgets avancés du builder (texte
 * défilant, avant/après, carte des prix, accordéon d'images, cartes retournables, points sur
 * une carte, formulaire avancé…). Couleurs globales uniquement.
 *
 * Photos : ['slot', 'icône lucide', 'texte alternatif'].
 */
final class StructureBlocks
{
    private const NONE = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

    // ─── Éléments communs ───────────────────────────────────────────────

    private static function corners(int $r): array
    {
        return ['t' => $r, 'r' => $r, 'b' => $r, 'l' => $r];
    }

    private static function bg(string $tone): array
    {
        return match ($tone) {
            'light' => ['background_color' => 'global:clair'],
            'dark' => ['background_color' => 'global:secondary', 'text_color' => '#ffffff'],
            'primary' => ['background_color' => 'global:primary', 'text_color' => '#ffffff'],
            'accent' => ['background_color' => 'global:accent', 'text_color' => 'global:secondary'],
            default => ['background_color' => '#ffffff'],
        };
    }

    private static function dark(string $tone): bool
    {
        return in_array($tone, ['dark', 'primary'], true);
    }

    /**
     * Titre géant (plus de 80 px sur ordinateur) posé dans un cadre « overflow: hidden », comme les
     * noms géants des pieds de page : un affichage décoratif. La marge basse garde les jambages.
     */
    private static function display(array $heading, int $size): array
    {
        return K::box([$heading], ['padding' => ['t' => 0, 'r' => 0, 'b' => (int) ceil($size * 0.16), 'l' => 0], 'overflow' => 'hidden', 'gap' => 0]);
    }

    /** Sur-titre, titre et introduction (alignés à gauche par défaut) ; $d['title_size'] réduit le titre (colonne étroite). */
    private static function title(array $d, string $align = 'left', bool $dark = false, int $max = 820): ?array
    {
        if (empty($d['title'])) {
            return null;
        }

        return K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], $d['tag'] ?? 'h2', ['align' => $align, 'font_size' => $d['title_size'] ?? 44, 'font_size_tablet' => min(36, $d['title_size'] ?? 44), 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.12', 'letter_spacing' => '-0.01em']),
            ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 18, 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux', 'line_height' => '1.65']) : null,
        ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => $max, 'padding' => self::NONE]);
    }

    /** Boutons : [[texte, lien, variante?]] ; le premier est plein, les suivants en contour. */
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

    /**
     * Tuile photo : la photo couvre un cadre d'une hauteur donnée (recadrage, comme une mosaïque).
     * $h = [ordinateur, tablette, mobile].
     */
    private static function tile(array $p, array $h, int $radius = 0, array $s = [], array $children = []): array
    {
        return K::box($children, $s + array_filter([
            'background_image' => K::photoUrl($p[0], $p[1], $p[2]), 'background_size' => 'cover', 'background_position' => 'center',
            'min_height' => $h[0].'px', 'min_height_tablet' => ($h[1] ?? $h[0]).'px', 'min_height_mobile' => ($h[2] ?? $h[1] ?? $h[0]).'px',
            'border_radius' => $radius ? self::corners($radius) : null, 'overflow' => $radius ? 'hidden' : null, 'padding' => self::NONE,
        ]));
    }

    /** Champs du formulaire avancé : [[type, libellé, nom, requis?, largeur?, options (une par ligne)?, indication?]]. */
    private static function form(Theme $t, array $d): array
    {
        return K::w('form', [
            'form_name' => $d['form_name'] ?? null,
            'fields' => array_map(fn ($f) => array_filter([
                'type' => $f[0], 'label' => $f[1], 'name' => $f[2], 'required' => $f[3] ?? false, 'width' => $f[4] ?? '100',
                'options' => isset($f[5]) ? implode("\n", (array) $f[5]) : null, 'placeholder' => $f[6] ?? null,
            ], fn ($v) => $v !== null && $v !== false), $d['fields']),
            'button_text' => $d['button'] ?? null, 'success_message' => $d['success'] ?? null,
            'button_color' => 'global:primary', 'button_align' => 'stretch', 'field_radius' => min(12, $t->radius),
        ]);
    }

    // ─── Héros des pages d'accueil ──────────────────────────────────────

    /**
     * Titre typographique géant, sans photo ou avec une large bande photo dessous (studio, agence).
     * $d : eyebrow, title, words (mots qui défilent, un par ligne, facultatif), after, text, buttons, tone (white|dark), photo.
     */
    public static function heroGiant(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'white';
        $dark = self::dark($tone);
        $size = ['font_size' => 112, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '800', 'line_height' => '1.02', 'letter_spacing' => '-0.035em'];
        $title = self::display(! empty($d['words'])
            ? K::w('animated-heading', $size + ['before' => $d['title'], 'words' => $d['words'], 'after' => $d['after'] ?? null, 'effect' => 'rotate', 'tag' => 'h1', 'words_color' => $dark ? 'global:accent' : 'global:primary', 'loop' => true])
            : K::h($d['title'], 'h1', $size), 112);

        return K::section($t, [
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            $title,
            K::row([
                K::col([K::p($d['text'], ['font_size' => 21, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux'])], '58%'),
                K::col([self::buttons($t, $d['buttons'] ?? [], 'right', $dark)], '42%', ['justify' => 'end']),
            ], ['align' => 'end', 'gap' => 48, 'gap_tablet' => 32, 'direction_tablet' => 'column', 'align_tablet' => 'start']),
            ! empty($d['photo']) ? self::tile($d['photo'], [560, 420, 260], $t->radius, ['margin' => ['t' => 32, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_mobile' => ['t' => 12, 'r' => 0, 'b' => 0, 'l' => 0]]) : null,
        ], self::bg($tone) + ['gap' => 28, 'padding' => ['t' => 128, 'r' => 20, 'b' => 104, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 56]]);
    }

    /**
     * Accueil scindé bord à bord : un panneau de couleur pleine hauteur d'un côté, une photo de l'autre.
     * $d : eyebrow, title, text, buttons, photo, tone (dark|primary|light), reverse (photo à gauche), extra (éléments sous les boutons).
     */
    public static function heroSplit(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'dark';
        $dark = self::dark($tone);
        $panel = K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], 'h1', ['font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 36, 'font_weight' => '800', 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
            K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']),
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
            ...($d['extra'] ?? []),
        ], '50%', self::bg($tone) + ['gap' => 22, 'justify' => 'center', 'padding' => ['t' => 96, 'r' => 64, 'b' => 96, 'l' => 64], 'padding_tablet' => ['t' => 72, 'r' => 40, 'b' => 72, 'l' => 40], 'padding_mobile' => ['t' => 56, 'r' => 20, 'b' => 56, 'l' => 20], 'width_tablet' => '100%']);
        $photo = self::tile($d['photo'], [680, 420, 300], 0, ['width' => '50%', 'width_tablet' => '100%']);

        return K::section($t, [K::box(! empty($d['reverse']) ? [$photo, $panel] : [$panel, $photo], [
            'direction' => 'row', 'direction_tablet' => 'column', 'direction_mobile' => 'column', 'gap' => 0, 'align' => 'stretch', 'padding' => self::NONE,
        ])], ['content_width' => 'full', 'gap' => 0, 'padding' => self::NONE, 'padding_tablet' => self::NONE, 'padding_mobile' => self::NONE]);
    }

    /**
     * Texte à gauche, mosaïque de trois photos à droite (une haute, deux superposées).
     * $d : eyebrow, title, text, buttons, badges [[icône, texte]], photos [3 photos], tone.
     */
    public static function heroMosaic(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'light';
        $r = max(4, $t->radius);
        [$a, $b, $c] = $d['photos'];

        return K::section($t, [K::row([
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:primary']) : null,
                K::h($d['title'], 'h1', ['font_size' => 60, 'font_size_tablet' => 46, 'font_size_mobile' => 34, 'font_weight' => '800', 'line_height' => '1.06', 'letter_spacing' => '-0.02em']),
                K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.65', 'color' => 'global:doux']),
                self::buttons($t, $d['buttons'] ?? []),
                ! empty($d['badges']) ? K::w('icon-list', ['items' => array_map(fn ($i) => ['icon' => 'lucide:'.$i[0], 'text' => $i[1]], $d['badges']), 'layout' => 'horizontal', 'icon_color' => 'global:primary', 'gap' => 20, 'icon_size' => 20]) : null,
            ], '46%', ['gap' => 22, 'justify' => 'center']),
            K::col([K::box([
                self::tile($a, [540, 440, 300], $r, ['width' => '56%']),
                K::box([self::tile($b, [262, 212, 142], $r), self::tile($c, [262, 212, 142], $r)], ['width' => '44%', 'gap' => 16, 'padding' => self::NONE]),
            ], ['direction' => 'row', 'direction_mobile' => 'row', 'gap' => 16, 'padding' => self::NONE])], '54%'),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center', 'direction_tablet' => 'column'])], self::bg($tone) + ['padding' => ['t' => 88, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 48]]);
    }

    /**
     * Photo plein cadre et formulaire dans le héros (devis, réservation, suivi).
     * $d : eyebrow, title, text, badges [[icône, texte]], photo, form [title, text, fields, button, success, form_name], shape (séparateur bas).
     */
    public static function heroForm(Theme $t, array $d): array
    {
        $f = $d['form'];

        return K::section($t, [K::row([
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:accent']) : null,
                K::h($d['title'], 'h1', ['font_size' => 60, 'font_size_tablet' => 46, 'font_size_mobile' => 34, 'font_weight' => '800', 'line_height' => '1.06']),
                K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => 'rgba(255,255,255,0.85)']),
                ! empty($d['badges']) ? K::w('icon-list', ['items' => array_map(fn ($i) => ['icon' => 'lucide:'.$i[0], 'text' => $i[1]], $d['badges']), 'icon_color' => 'global:accent', 'gap' => 12, 'icon_size' => 20]) : null,
                self::buttons($t, $d['buttons'] ?? [], 'left', true),
            ], '54%', ['gap' => 20, 'justify' => 'center']),
            K::col([
                K::h($f['title'], 'h2', ['font_size' => 24, 'font_weight' => '800', 'color' => 'global:texte']),
                ! empty($f['text']) ? K::p($f['text'], ['color' => 'global:doux', 'font_size' => 15]) : null,
                self::form($t, $f),
            ], '46%', [
                'background_color' => '#ffffff', 'text_color' => 'global:texte', 'gap' => 14, 'border_radius' => self::corners($t->radius),
                'padding' => ['t' => 36, 'r' => 32, 'b' => 36, 'l' => 32], 'padding_mobile' => ['t' => 28, 'r' => 20, 'b' => 28, 'l' => 20],
                'box_shadow' => ['x' => 0, 'y' => 30, 'blur' => 60, 'spread' => -20, 'color' => 'rgba(15,23,42,0.45)'],
            ]),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center', 'direction_tablet' => 'column'])], array_filter([
            'background_image' => K::photoUrl($d['photo'][0], $d['photo'][1], $d['photo'][2]), 'background_size' => 'cover', 'background_position' => 'center',
            'overlay_color' => 'global:secondary', 'overlay_opacity' => 74, 'text_color' => '#ffffff', 'min_height' => '680px', 'min_height_mobile' => '0px',
            'padding' => ['t' => 104, 'r' => 20, 'b' => 120, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 72], 'justify' => 'center',
            'shape_bottom' => $d['shape'] ?? null, 'shape_bottom_color' => isset($d['shape']) ? ($d['shape_color'] ?? '#ffffff') : null, 'shape_bottom_height' => isset($d['shape']) ? 70 : null, 'shape_bottom_height_mobile' => isset($d['shape']) ? 32 : null,
        ]));
    }

    /**
     * Accueil éditorial : grand titre à empattements centré, large photo dessous et carte
     * d'informations qui la chevauche (beauté, bien-être). $d : eyebrow, title, text, buttons, photo, facts [[icône, titre, texte]].
     */
    public static function heroEditorial(Theme $t, array $d): array
    {
        $facts = array_map(fn ($f) => K::w('icon-box', [
            'icon' => 'lucide:'.$f[0], 'title' => $f[1], 'text' => '<p>'.e($f[2]).'</p>', 'position' => 'top', 'align' => 'center',
            'icon_size' => 24, 'icon_color' => 'global:primary', 'title_size' => 18, 'text_color' => 'global:doux',
        ]), $d['facts'] ?? []);

        return K::section($t, [
            K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => 'global:primary']) : null,
                self::display(K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 92, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '400', 'line_height' => '1.02', 'letter_spacing' => '-0.02em', 'font_family' => 'global:heading']), 92),
                K::p($d['text'], ['align' => 'center', 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.65', 'color' => 'global:doux']),
                self::buttons($t, $d['buttons'] ?? [], 'center'),
            ], ['gap' => 20, 'content_width' => 'boxed', 'max_width' => 900, 'padding' => self::NONE]),
            self::tile($d['photo'], [600, 460, 320], $t->radius * 2, ['margin' => ['t' => 24, 'r' => 0, 'b' => 0, 'l' => 0]]),
            $facts ? K::grid($facts, count($facts), [
                'content_width' => 'boxed', 'max_width' => 940, 'background_color' => '#ffffff', 'border_radius' => self::corners($t->radius),
                'padding' => ['t' => 32, 'r' => 32, 'b' => 32, 'l' => 32], 'padding_mobile' => ['t' => 24, 'r' => 16, 'b' => 24, 'l' => 16],
                'margin' => ['t' => -110, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_tablet' => ['t' => -80, 'r' => 24, 'b' => 0, 'l' => 24], 'margin_mobile' => ['t' => -48, 'r' => 12, 'b' => 0, 'l' => 12],
                'box_shadow' => ['x' => 0, 'y' => 24, 'blur' => 60, 'spread' => -24, 'color' => 'rgba(15,23,42,0.35)'], 'z_index' => 2,
            ]) : null,
        ], self::bg($d['tone'] ?? 'light') + ['gap' => 24, 'padding' => ['t' => 96, 'r' => 20, 'b' => 88, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 56]]);
    }

    /**
     * Diaporama pleine largeur : slides [[slot, icône, alt, sur-titre, titre, texte, bouton, lien]].
     */
    public static function heroSlider(Theme $t, array $d): array
    {
        return K::section($t, [K::w('slider', [
            'slides' => array_map(fn ($s) => K::photoFields($s[0], $s[1], $s[2]) + ['eyebrow' => $s[3], 'title' => $s[4], 'text' => $s[5], 'button_text' => $s[6] ?? null, 'button_url' => $s[7] ?? null], $d['slides']),
            'height' => 680, 'height_tablet' => 540, 'height_mobile' => 480, 'align' => $d['align'] ?? 'left', 'overlay' => 'global:secondary', 'overlay_opacity' => 58,
            'color' => '#ffffff', 'autoplay' => true, 'interval' => 6, 'arrows' => true, 'dots' => true, 'title_size' => 60, 'title_size_tablet' => 46, 'title_size_mobile' => 32,
        ])], ['content_width' => 'full', 'gap' => 0, 'padding' => self::NONE, 'padding_tablet' => self::NONE, 'padding_mobile' => self::NONE]);
    }

    // ─── En-têtes des pages intérieures ─────────────────────────────────

    /**
     * En-tête d'une page intérieure, dans le style du pack : giant (grand titre à gauche, filet),
     * photo (photo de fond assombrie), band (titre et introduction côte à côte sur la couleur
     * principale), serif (titre à empattements centré sur fond clair). $d : eyebrow, title, intro, photo.
     */
    public static function pageTitle(Theme $t, string $style, array $d): array
    {
        $eyebrow = fn (bool $dark, string $align = 'left') => ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary']) : null;
        $intro = fn (bool $dark, string $align = 'left') => ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null;

        return match ($style) {
            'photo' => K::section($t, [K::box([
                $eyebrow(true),
                K::h($d['title'], 'h1', ['font_size' => 56, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.08']),
                $intro(true),
            ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => 1140, 'padding' => ['t' => 0, 'r' => 360, 'b' => 0, 'l' => 0], 'padding_tablet' => ['r' => 80], 'padding_mobile' => ['r' => 0]])], [
                'background_image' => K::photoUrl($d['photo'][0], $d['photo'][1], $d['photo'][2]), 'background_size' => 'cover', 'background_position' => 'center',
                'overlay_color' => 'global:secondary', 'overlay_opacity' => 70, 'text_color' => '#ffffff', 'min_height' => '400px', 'min_height_mobile' => '0px', 'justify' => 'end',
                'padding' => ['t' => 120, 'r' => 20, 'b' => 64, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 40],
            ]),
            'band' => K::section($t, [K::row([
                K::col([$eyebrow(true), K::h($d['title'], 'h1', ['font_size' => 52, 'font_size_tablet' => 42, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.08'])], '55%', ['gap' => 12]),
                K::col([$intro(true)], '45%', ['justify' => 'end']),
            ], ['align' => 'end', 'gap' => 48, 'gap_tablet' => 24, 'direction_tablet' => 'column', 'align_tablet' => 'start'])], self::bg('primary') + ['padding' => ['t' => 88, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 52, 'b' => 44]]),
            'serif' => K::section($t, [K::box([
                $eyebrow(false, 'center'),
                K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 68, 'font_size_tablet' => 52, 'font_size_mobile' => 36, 'font_weight' => '400', 'line_height' => '1.05', 'font_family' => 'global:heading']),
                $intro(false, 'center'),
            ], ['gap' => 16, 'content_width' => 'boxed', 'max_width' => 820, 'padding' => self::NONE])], self::bg('light') + ['padding' => ['t' => 96, 'r' => 20, 'b' => 80, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 48]]),
            default => K::section($t, [
                $eyebrow(false),
                self::display(K::h($d['title'], 'h1', ['font_size' => 96, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '800', 'line_height' => '1', 'letter_spacing' => '-0.035em']), 96),
                K::box([$intro(false)], ['content_width' => 'boxed', 'max_width' => 680, 'padding' => self::NONE, 'margin' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
            ], self::bg('white') + ['gap' => 20, 'padding' => ['t' => 112, 'r' => 20, 'b' => 56, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 36],
                'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => 'global:clair']),
        };
    }

    // ─── Sections ───────────────────────────────────────────────────────

    /** Texte défilant en grands caractères : items [mots], tone, style (fill|outline), size. */
    public static function marquee(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'dark';
        $size = $d['size'] ?? 64;

        return K::section($t, [K::w('marquee', [
            'items' => array_map(fn ($w) => ['text' => $w], $d['items']), 'separator' => $d['separator'] ?? 'star', 'style' => $d['style'] ?? 'fill',
            'speed' => $d['speed'] ?? 40, 'rotate' => $d['rotate'] ?? 0, 'font_size' => $size, 'font_size_tablet' => min(48, $size), 'font_size_mobile' => min(30, $size),
            'font_weight' => '800', 'text_transform' => $d['transform'] ?? null, 'gap' => 36,
            'color' => match ($tone) { 'accent' => 'global:secondary', 'light', 'white' => 'global:texte', default => '#ffffff' },
            'separator_color' => match ($tone) { 'accent' => 'global:primary', 'light', 'white' => 'global:primary', default => 'global:accent' },
        ])], self::bg($tone) + ['content_width' => 'full', 'gap' => 0, 'overflow' => 'hidden', 'padding' => ['t' => 30, 'r' => 0, 'b' => 30, 'l' => 0], 'padding_mobile' => ['t' => 20, 'b' => 20]]);
    }

    /**
     * Études de cas en grand, alternées : items [[slot, icône, alt, catégorie, titre, texte, [[valeur, libellé]], lien?]].
     * $d : eyebrow, title, intro, more (texte du lien), bg.
     */
    public static function caseStudies(Theme $t, array $d): array
    {
        $rows = [];
        foreach (array_values($d['items']) as $n => $i) {
            $metrics = array_map(fn ($m) => K::box([
                K::h($m[0], 'p', ['font_size' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'color' => 'global:primary', 'line_height' => '1']),
                K::p($m[1], ['font_size' => 14, 'color' => 'global:doux']),
            ], ['gap' => 6, 'width' => '50%', 'padding' => self::NONE]), $i[6] ?? []);
            $text = K::col([
                K::eyebrow(sprintf('%02d — %s', $n + 1, $i[3]), ['color' => 'global:primary']),
                K::h($i[4], 'h3', ['font_size' => 36, 'font_size_tablet' => 30, 'font_size_mobile' => 26, 'font_weight' => '800', 'line_height' => '1.12']),
                K::p($i[5], ['font_size' => 17, 'line_height' => '1.7', 'color' => 'global:doux']),
                $metrics ? K::box($metrics, ['direction' => 'row', 'direction_mobile' => 'row', 'gap' => 20, 'padding' => ['t' => 8, 'r' => 0, 'b' => 8, 'l' => 0]]) : null,
                ! empty($i[7]) ? K::btn($t, $d['more'] ?? '→', $i[7], 'outline', ['size' => 'md']) : null,
            ], '42%', ['gap' => 16, 'justify' => 'center']);
            $photo = self::tile([$i[0], $i[1], $i[2]], [520, 420, 260], $t->radius, ['width' => '58%', 'hover_effect' => 'grow', 'transition' => 400]);
            $rows[] = K::box([$photo, $text], ['direction' => $n % 2 ? 'row-reverse' : 'row', 'direction_tablet' => 'column', 'direction_mobile' => 'column', 'gap' => 56, 'gap_tablet' => 28, 'align' => 'center', 'padding' => self::NONE]);
        }

        return K::section($t, [self::title($d), K::box($rows, ['gap' => 96, 'gap_tablet' => 72, 'gap_mobile' => 56, 'padding' => self::NONE])], self::bg($d['bg'] ?? 'white') + ['gap' => 64]);
    }

    /**
     * Index des réalisations en lignes (numéro, titre en grand, discipline, année, lien) : items [[titre, discipline, année, lien?]].
     */
    public static function workIndex(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';
        $dark = self::dark($tone);
        $rows = [];
        foreach (array_values($d['items']) as $n => $i) {
            $rows[] = K::box([
                K::h(sprintf('%02d', $n + 1), 'p', ['font_size' => 16, 'font_weight' => '700', 'color' => $dark ? 'global:accent' : 'global:primary', 'width' => '8%', 'width_mobile' => '12%']),
                K::h($i[0], 'h3', ['font_size' => 40, 'font_size_tablet' => 32, 'font_size_mobile' => 22, 'font_weight' => '700', 'line_height' => '1.1', 'width' => '52%', 'width_mobile' => '88%']),
                K::p($i[1], ['color' => $dark ? 'rgba(255,255,255,0.75)' : 'global:doux', 'width' => '22%', 'width_mobile' => '60%']),
                K::p($i[2], ['color' => $dark ? 'rgba(255,255,255,0.75)' : 'global:doux', 'width' => '8%', 'width_mobile' => '20%']),
                ! empty($i[3]) ? K::w('button', ['text' => '→', 'url' => $i[3], 'variant' => 'outline', 'size' => 'sm', 'bg_color' => $dark ? '#ffffff' : 'global:primary', 'text_color' => $dark ? '#ffffff' : null, 'border_radius' => 999, 'width' => '10%', 'width_mobile' => '20%', 'align' => 'right']) : null,
            ], ['direction' => 'row', 'wrap' => 'nowrap', 'wrap_mobile' => 'wrap', 'align' => 'center', 'gap' => 16, 'gap_mobile' => 8,
                'padding' => ['t' => 26, 'r' => 0, 'b' => 26, 'l' => 0], 'padding_mobile' => ['t' => 18, 'b' => 18],
                'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => $dark ? 'rgba(255,255,255,0.2)' : '#e2e8f0', 'border_color_hover' => $dark ? 'global:accent' : 'global:primary', 'transition' => 250]);
        }

        return K::section($t, [self::title($d, 'left', $dark), K::box($rows, ['gap' => 0, 'padding' => self::NONE])], self::bg($tone));
    }

    /** Manifeste : une phrase très grande avec un mot mis en valeur. $d : eyebrow, before, highlight, after, text, buttons, bg. */
    public static function statement(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';
        $dark = self::dark($tone);

        return K::section($t, [
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::w('dual-heading', ['before' => $d['before'], 'highlight' => $d['highlight'], 'after' => $d['after'] ?? null, 'tag' => 'h2', 'style' => $d['style'] ?? 'marker',
                'highlight_color' => $dark ? 'global:accent' : 'global:primary', 'font_size' => 54, 'font_size_tablet' => 42, 'font_size_mobile' => 30, 'font_weight' => '700', 'line_height' => '1.18']),
            ! empty($d['text']) ? K::box([K::p($d['text'], ['font_size' => 18, 'line_height' => '1.7', 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux'])], ['content_width' => 'boxed', 'max_width' => 680, 'padding' => self::NONE, 'margin' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], self::bg($tone) + ['gap' => 24, 'max_width' => 1040]);
    }

    /** Services en accordéon d'images (les panneaux s'ouvrent au survol) : items [[slot, icône, alt, titre, texte, lien?]]. */
    public static function imageAccordion(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';

        return K::section($t, [self::title($d, $d['align'] ?? 'left', self::dark($tone)), K::w('image-accordion', [
            'items' => array_map(fn ($i) => array_diff_key(K::photoFields($i[0], $i[1], $i[2]), ['alt' => 1]) + array_filter(['title' => $i[3], 'text' => $i[4], 'link' => $i[5] ?? null]), $d['items']),
            'height' => 520, 'height_tablet' => 440, 'radius' => $t->radius, 'gap' => 12,
            // Voile uniforme et translucide (le réglage remplace le dégradé) : texte lisible sur toute la photo.
            'overlay' => 'rgba(15,23,42,0.55)',
        ])], self::bg($tone));
    }

    /** Cartes qui se retournent au survol : items [[icône, titre, texte au recto, texte au verso, bouton?, lien?]]. */
    public static function flipCards(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';
        $cards = array_map(fn ($i) => K::w('flip-box', [
            'icon' => 'lucide:'.$i[0], 'front_title' => $i[1], 'front_text' => $i[2], 'back_title' => $i[1], 'back_text' => $i[3],
            'button_text' => $i[4] ?? null, 'button_url' => $i[5] ?? null, 'direction' => 'horizontal', 'height' => 300, 'radius' => $t->radius,
            'front_bg' => $tone === 'light' ? '#ffffff' : 'global:clair', 'front_color' => 'global:texte', 'back_bg' => 'global:primary', 'back_color' => '#ffffff',
        ]), $d['items']);

        return K::section($t, [self::title($d, $d['align'] ?? 'center'), K::grid($cards, $d['cols'] ?? 3)], self::bg($tone));
    }

    /**
     * Avant / après à curseur : items [[photo avant, photo après, icône, texte alternatif, titre, texte]].
     * $d : eyebrow, title, intro, before, after (libellés), bg.
     */
    public static function beforeAfter(Theme $t, array $d): array
    {
        // Chaque photo a son propre texte alternatif (« Avant : … », « Après : … »).
        $alt = fn (?string $label, string $text) => $label ? $label.' : '.$text : $text;
        $items = array_map(fn ($i) => K::box([
            K::w('before-after', ['before_url' => K::slotUrl($i[0]), 'before_media_id' => K::photoFields($i[0], $i[2], $alt($d['before'] ?? null, $i[3]))['media_id'], 'after_url' => K::slotUrl($i[1]),
                'after_media_id' => K::photoFields($i[1], $i[2], $alt($d['after'] ?? null, $i[3]))['media_id'], 'alt' => $i[3], 'before_label' => $d['before'] ?? null, 'after_label' => $d['after'] ?? null,
                'start' => 50, 'radius' => $t->radius, 'handle_color' => 'global:accent']),
            K::h($i[4], 'h3', ['font_size' => 22]),
            K::p($i[5], ['color' => 'global:doux']),
        ], ['gap' => 12, 'padding' => self::NONE]), $d['items']);

        return K::section($t, [self::title($d, $d['align'] ?? 'center'), K::grid($items, min(2, count($items)))], self::bg($d['bg'] ?? 'white'));
    }

    /** Galerie en mosaïque filtrable : photos [[slot, icône, alt, catégorie, légende?]]. */
    public static function masonry(Theme $t, array $d): array
    {
        return K::section($t, [self::title($d, $d['align'] ?? 'center'), K::w('gallery', [
            'images' => array_map(fn ($p) => K::photoFields($p[0], $p[1], $p[2]) + array_filter(['caption' => $p[4] ?? null, 'category' => $p[3] ?? null]), $d['photos']),
            'layout' => 'masonry', 'filters' => ! empty($d['filters']), 'all_label' => $d['all'] ?? null, 'captions' => ! empty($d['captions']),
            'columns' => $d['cols'] ?? 3, 'columns_tablet' => 2, 'columns_mobile' => $d['mobile'] ?? 1, 'gap' => 14, 'ratio' => 'auto', 'radius' => $t->radius, 'lightbox' => true,
        ])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Carte des prestations façon carte de restaurant : groups [[titre, [[prestation, prix, description?, étiquette?]]]],
     * en deux colonnes, avec une photo facultative en tête de colonne. $d : eyebrow, title, intro, note, buttons, bg.
     */
    public static function priceMenu(Theme $t, array $d): array
    {
        $groups = array_map(fn ($g) => K::box([
            ! empty($g[2]) ? self::tile($g[2], [200, 180, 160], $t->radius) : null,
            K::h($g[0], 'h3', ['font_size' => 26, 'font_weight' => '700', 'font_family' => 'global:heading', 'padding' => ['t' => 0, 'r' => 0, 'b' => 10, 'l' => 0],
                'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 2, 'l' => 0], 'border_color' => 'global:accent']),
            K::w('price-list', ['items' => array_map(fn ($i) => array_filter(['title' => $i[0], 'price' => $i[1], 'description' => $i[2] ?? null, 'badge' => $i[3] ?? null]), $g[1]),
                'leader' => true, 'gap' => 18, 'price_color' => 'global:primary', 'text_color' => 'global:doux']),
        ], ['gap' => 18, 'padding' => self::NONE]), $d['groups']);

        return K::section($t, [
            self::title($d, 'center'),
            K::grid($groups, 2, ['gap' => 56, 'gap_mobile' => 44, 'align' => 'start']),
            ! empty($d['note']) ? K::p($d['note'], ['align' => 'center', 'color' => 'global:doux', 'font_size' => 15]) : null,
            self::buttons($t, $d['buttons'] ?? [], 'center'),
        ], self::bg($d['bg'] ?? 'white'));
    }

    /** Onglets (saisons, catégories) : items [[titre, html]], avec titre de section et photo facultative à côté. */
    public static function tabs(Theme $t, array $d): array
    {
        $tabs = K::w('tabs', ['items' => array_map(fn ($i) => ['title' => $i[0], 'html' => $i[1]], $d['items']), 'accent' => 'global:primary', 'style' => $d['style'] ?? 'pills']);
        $body = ! empty($d['photo'])
            ? K::row([K::col([$tabs], '58%'), K::col([self::tile($d['photo'], [460, 360, 260], $t->radius)], '42%')], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'start'])
            : $tabs;

        return K::section($t, [self::title($d, $d['align'] ?? 'left'), $body], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Grille asymétrique de cartes photo : une grande à gauche, deux superposées à droite.
     * items [[slot, icône, alt, sur-titre, titre, texte, bouton?, lien?]] (3 cartes).
     */
    public static function promoGrid(Theme $t, array $d): array
    {
        $box = fn (array $i, array $h) => K::w('promo-box', array_diff_key(K::photoFields($i[0], $i[1], $i[2]), ['alt' => 1]) + [
            'eyebrow' => $i[3], 'title' => $i[4], 'text' => $i[5], 'button_text' => $i[6] ?? null, 'button_url' => $i[7] ?? null,
            'align' => 'left', 'valign' => 'bottom', 'height' => $h[0], 'height_tablet' => $h[1], 'height_mobile' => $h[2], 'radius' => $t->radius,
            'overlay' => 'global:secondary', 'overlay_opacity' => 55, 'color' => '#ffffff', 'zoom' => true,
        ]);
        [$a, $b, $c] = $d['items'];

        return K::section($t, [self::title($d, $d['align'] ?? 'left'), K::row([
            K::col([$box($a, [560, 420, 360])], '58%'),
            K::col([$box($b, [272, 260, 300]), $box($c, [272, 260, 300])], '42%'),
        ], ['gap' => 16, 'align' => 'stretch'])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Formulaire avancé à côté d'informations (devis, réservation, brief). $d : eyebrow, title, intro, items [[icône, texte, lien?]],
     * hours [[jour, heures]], fields, button, success, form_name, form_title, bg, anchor.
     */
    public static function formSection(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';
        $dark = self::dark($tone);

        return K::section($t, [K::row([
            K::col([
                self::title($d + ['title_size' => 36], 'left', $dark),
                ! empty($d['items']) ? K::w('icon-list', ['items' => array_map(fn ($i) => array_filter(['icon' => 'lucide:'.$i[0], 'text' => $i[1], 'url' => $i[2] ?? null]), $d['items']), 'icon_color' => $dark ? 'global:accent' : 'global:primary', 'icon_size' => 22, 'gap' => 14]) : null,
                ! empty($d['hours']) ? K::w('business-hours', ['items' => array_map(fn ($h) => ['day' => $h[0], 'hours' => $h[1]], $d['hours']), 'divider' => true, 'hours_color' => $dark ? null : 'global:primary']) : null,
            ], '40%', ['gap' => 24]),
            K::col([
                ! empty($d['form_title']) ? K::h($d['form_title'], 'h3', ['font_size' => 24, 'font_weight' => '800', 'color' => 'global:texte']) : null,
                self::form($t, $d),
            ], '60%', $t->card(['background_color' => '#ffffff', 'text_color' => 'global:texte', 'gap' => 16, 'padding' => ['t' => 40, 'r' => 36, 'b' => 40, 'l' => 36], 'padding_mobile' => ['t' => 28, 'r' => 20, 'b' => 28, 'l' => 20]])),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'start'])], self::bg($tone) + ['css_id' => $d['anchor'] ?? 'devis']);
    }

    /**
     * Zone d'intervention : rayon et délai mis en avant, communes desservies en colonnes.
     * $d : eyebrow, title, intro, radius [nombre, suffixe, libellé], zones [noms], note, buttons, bg.
     */
    public static function zones(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';
        $half = (int) ceil(count($d['zones']) / 2);
        $list = fn (array $names) => K::w('icon-list', ['items' => array_map(fn ($n) => ['icon' => 'lucide:map-pin', 'text' => $n], $names), 'icon_color' => 'global:primary', 'gap' => 12]);

        return K::section($t, [K::row([
            K::col([
                self::title($d),
                K::box([
                    K::w('counter', ['number' => $d['radius'][0], 'suffix' => $d['radius'][1], 'label' => $d['radius'][2], 'number_color' => 'global:accent', 'label_color' => 'rgba(255,255,255,0.85)', 'number_size' => 64, 'number_size_tablet' => 52, 'number_size_mobile' => 40, 'align' => 'left']),
                    ! empty($d['note']) ? K::p($d['note'], ['color' => 'rgba(255,255,255,0.85)', 'font_size' => 15]) : null,
                ], self::bg('dark') + ['gap' => 8, 'border_radius' => self::corners($t->radius), 'padding' => ['t' => 28, 'r' => 28, 'b' => 28, 'l' => 28]]),
                self::buttons($t, $d['buttons'] ?? []),
            ], '44%', ['gap' => 24]),
            K::col([K::box([$list(array_slice($d['zones'], 0, $half)), $list(array_slice($d['zones'], $half))], ['direction' => 'row', 'direction_mobile' => 'row', 'gap' => 24, 'padding' => self::NONE])], '56%',
                $t->card(['padding' => ['t' => 36, 'r' => 32, 'b' => 36, 'l' => 32], 'padding_mobile' => ['t' => 24, 'r' => 20, 'b' => 24, 'l' => 20]])),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($tone));
    }

    /** Points sur une photo ou une carte (réseau, agences, zones) : photo, spots [[x, y, titre, texte]]. */
    public static function hotspots(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';

        return K::section($t, [self::title($d, $d['align'] ?? 'center', self::dark($tone)), K::w('hotspots', K::photoFields($d['photo'][0], $d['photo'][1], $d['photo'][2]) + [
            'spots' => array_map(fn ($s) => ['x' => $s[0], 'y' => $s[1], 'title' => $s[2], 'text' => $s[3] ?? null], $d['spots']),
            'dot_color' => 'global:primary', 'radius' => $t->radius,
        ])], self::bg($tone));
    }

    /** Bandeau photo pleine largeur à effet de parallaxe, avec une phrase et un bouton. $d : photo, eyebrow, title, text, buttons, align. */
    public static function photoBand(Theme $t, array $d): array
    {
        $align = $d['align'] ?? 'center';

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align]) : null,
            K::h($d['title'], 'h2', ['align' => $align, 'font_size' => 52, 'font_size_tablet' => 42, 'font_size_mobile' => 30, 'font_weight' => '800', 'line_height' => '1.12']),
            ! empty($d['text']) ? K::p($d['text'], ['align' => $align, 'font_size' => 19, 'font_size_mobile' => 17, 'color' => 'rgba(255,255,255,0.85)']) : null,
            self::buttons($t, $d['buttons'] ?? [], $align, true),
        ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => $align === 'center' ? 820 : 1140, 'padding' => self::NONE])], [
            'background_image' => K::photoUrl($d['photo'][0], $d['photo'][1], $d['photo'][2]), 'background_size' => 'cover', 'background_position' => 'center', 'background_fixed' => true,
            'overlay_color' => 'global:secondary', 'overlay_opacity' => 60, 'text_color' => '#ffffff', 'min_height' => '540px', 'min_height_tablet' => '440px', 'min_height_mobile' => '0px',
            'justify' => 'center', 'padding' => ['t' => 120, 'r' => 20, 'b' => 120, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72],
        ]);
    }

    /** Horaires et adresse à côté d'une photo : photo, hours [[jour, heures, mis en avant?]], items [[icône, texte, lien?]], buttons. */
    public static function hours(Theme $t, array $d): array
    {
        return K::section($t, [K::row([
            K::col([self::tile($d['photo'], [520, 400, 280], $t->radius * 2)], '50%'),
            K::col([
                self::title($d),
                K::w('business-hours', ['items' => array_map(fn ($h) => array_filter(['day' => $h[0], 'hours' => $h[1], 'highlight' => $h[2] ?? false]), $d['hours']), 'divider' => true, 'hours_color' => 'global:primary', 'highlight_color' => 'global:primary', 'font_size' => 17]),
                ! empty($d['items']) ? K::w('icon-list', ['items' => array_map(fn ($i) => array_filter(['icon' => 'lucide:'.$i[0], 'text' => $i[1], 'url' => $i[2] ?? null]), $d['items']), 'icon_color' => 'global:primary', 'gap' => 12]) : null,
                self::buttons($t, $d['buttons'] ?? []),
            ], '50%', ['gap' => 22, 'justify' => 'center']),
        ], ['gap' => 64, 'gap_tablet' => 40, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    /** Témoignages en carrousel : items [[texte, nom, fonction]]. */
    public static function testimonialSlider(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'light';

        return K::section($t, [self::title($d, $d['align'] ?? 'center', self::dark($tone)), K::w('testimonial-carousel', [
            'items' => array_map(fn ($i) => ['text' => $i[0], 'name' => $i[1], 'role' => $i[2], 'rating' => $d['rating'] ?? 5], $d['items']),
            'per_view' => $d['per_view'] ?? 2, 'per_view_tablet' => 1, 'per_view_mobile' => 1, 'gap' => 24, 'autoplay' => true, 'interval' => 7, 'arrows' => false, 'dots' => true,
            // Cartes toujours claires : leur texte ne prend pas la couleur blanche d'une section sombre.
            'accent' => 'global:primary', 'card_bg' => $tone === 'light' ? '#ffffff' : 'global:clair', 'text_color' => 'global:texte',
        ])], self::bg($tone));
    }

    /** Chiffres en ligne sur fond clair, séparés par des filets : items [[nombre, suffixe, libellé]]. */
    public static function statsLine(Theme $t, array $d): array
    {
        $items = array_map(fn ($i) => K::box([K::w('counter', [
            'number' => $i[0], 'suffix' => $i[1], 'label' => $i[2], 'align' => 'left', 'number_color' => 'global:primary', 'label_color' => 'global:doux',
            'number_size' => 56, 'number_size_tablet' => 48, 'number_size_mobile' => 34,
        ])], ['padding' => ['t' => 4, 'r' => 0, 'b' => 4, 'l' => 20], 'padding_mobile' => ['t' => 4, 'r' => 0, 'b' => 4, 'l' => 12], 'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 2], 'border_color' => 'global:accent']), $d['items']);

        return K::section($t, [self::title($d), K::grid($items, count($items), ['gap' => 24, 'gap_mobile' => 16], '50%')], self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 72, 'r' => 20, 'b' => 72, 'l' => 20]]);
    }

    /** Services en liste numérotée (grand numéro, titre, texte), titre de section à gauche : items [[titre, texte]]. */
    public static function numbered(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';
        $dark = self::dark($tone);
        $rows = [];
        foreach (array_values($d['items']) as $n => $i) {
            $rows[] = K::box([
                K::h(sprintf('%02d', $n + 1), 'p', ['font_size' => 15, 'font_weight' => '800', 'color' => $dark ? 'global:accent' : 'global:primary', 'width' => '12%', 'width_mobile' => '100%']),
                K::box([
                    K::h($i[0], 'h3', ['font_size' => 28, 'font_size_mobile' => 22, 'font_weight' => '700']),
                    K::p($i[1], ['color' => $dark ? 'rgba(255,255,255,0.78)' : 'global:doux', 'line_height' => '1.65']),
                ], ['gap' => 8, 'width' => '88%', 'width_mobile' => '100%', 'padding' => self::NONE]),
            ], ['direction' => 'row', 'direction_mobile' => 'column', 'gap' => 12, 'gap_mobile' => 6, 'padding' => ['t' => 26, 'r' => 0, 'b' => 26, 'l' => 0],
                'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => $dark ? 'rgba(255,255,255,0.2)' : '#e2e8f0']);
        }

        return K::section($t, [K::row([
            K::col([self::title($d + ['title_size' => 36], 'left', $dark), self::buttons($t, $d['buttons'] ?? [], 'left', $dark)], '36%', ['gap' => 20]),
            K::col([K::box($rows, ['gap' => 0, 'padding' => self::NONE])], '64%'),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'start', 'direction_tablet' => 'column'])], self::bg($tone));
    }

    /** Appel final en très grands caractères, avec une adresse e-mail cliquable. $d : eyebrow, title, email, buttons, bg. */
    public static function ctaGiant(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'dark';
        $dark = self::dark($tone);

        return K::section($t, [
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            self::display(K::h($d['title'], 'h2', ['font_size' => 112, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '800', 'line_height' => '1', 'letter_spacing' => '-0.04em']), 112),
            ! empty($d['email']) ? K::p('<p><a href="mailto:'.e($d['email']).'">'.e($d['email']).' →</a></p>', ['font_size' => 30, 'font_size_mobile' => 20, 'link_color' => $dark ? 'global:accent' : 'global:primary']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], self::bg($tone) + ['gap' => 24, 'padding' => ['t' => 128, 'r' => 20, 'b' => 128, 'l' => 20], 'padding_mobile' => ['t' => 72, 'b' => 72]]);
    }

    /** Questions fréquentes avec champ de recherche, centrées : items [[question, réponse]]. */
    public static function faqSearch(Theme $t, array $d): array
    {
        return K::section($t, [self::title($d, 'center'), K::box([K::w('accordion', [
            'items' => array_map(fn ($i) => ['title' => $i[0], 'html' => '<p>'.e($i[1]).'</p>'], $d['items']),
            'open_first' => false, 'faq_schema' => true, 'accent' => 'global:primary', 'style' => $d['style'] ?? 'plain', 'search' => true, 'search_placeholder' => $d['placeholder'] ?? null,
        ])], ['content_width' => 'boxed', 'max_width' => 860, 'padding' => self::NONE])], self::bg($d['bg'] ?? 'white'));
    }

    /** Carrousel de cartes photo (flotte, réalisations) : items [[slot, icône, alt, titre, texte, lien?]]. */
    public static function carousel(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'white';

        return K::section($t, [self::title($d, $d['align'] ?? 'left', self::dark($tone)), K::w('carousel', [
            'items' => array_map(fn ($i) => array_diff_key(K::photoFields($i[0], $i[1], $i[2]), ['alt' => 1]) + array_filter(['title' => $i[3], 'text' => $i[4], 'link' => $i[5] ?? null]), $d['items']),
            'per_view' => $d['per_view'] ?? 3, 'per_view_tablet' => 2, 'per_view_mobile' => 1, 'gap' => 24, 'ratio' => $d['ratio'] ?? '4:3', 'card' => true,
            'arrows' => true, 'dots' => true, 'radius' => $t->radius, 'title_color' => self::dark($tone) ? '#ffffff' : null,
        ])], self::bg($tone));
    }

    /**
     * Photo et texte qui se chevauchent : la carte de texte déborde sur la photo (édito, présentation).
     * $d : photo, eyebrow, title, html, bullets, buttons, reverse, bg.
     */
    public static function overlap(Theme $t, array $d): array
    {
        $reverse = ! empty($d['reverse']);
        $card = K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:primary']) : null,
            K::h($d['title'], 'h2', ['font_size' => 38, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
            K::p($d['html'], ['font_size' => 17, 'line_height' => '1.7', 'color' => 'global:doux']),
            ! empty($d['bullets']) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:check', 'text' => $b], $d['bullets']), 'icon_color' => 'global:primary', 'gap' => 10]) : null,
            self::buttons($t, $d['buttons'] ?? []),
        ], '46%', [
            'background_color' => '#ffffff', 'text_color' => 'global:texte', 'gap' => 18, 'z_index' => 2, 'border_radius' => self::corners($t->radius),
            'padding' => ['t' => 48, 'r' => 44, 'b' => 48, 'l' => 44], 'padding_mobile' => ['t' => 28, 'r' => 20, 'b' => 28, 'l' => 20],
            'margin' => $reverse ? ['t' => 0, 'r' => -96, 'b' => 0, 'l' => 0] : ['t' => 0, 'r' => 0, 'b' => 0, 'l' => -96],
            'margin_tablet' => ['t' => -64, 'r' => 24, 'b' => 0, 'l' => 24], 'margin_mobile' => ['t' => -40, 'r' => 12, 'b' => 0, 'l' => 12],
            'box_shadow' => ['x' => 0, 'y' => 24, 'blur' => 60, 'spread' => -20, 'color' => 'rgba(15,23,42,0.3)'],
        ]);
        $photo = self::tile($d['photo'], [560, 420, 280], $t->radius, ['width' => '62%', 'width_tablet' => '100%']);

        return K::section($t, [K::box($reverse ? [$card, $photo] : [$photo, $card], [
            'direction' => 'row', 'direction_tablet' => 'column', 'direction_mobile' => 'column', 'align' => 'center', 'gap' => 0, 'padding' => self::NONE,
        ])], self::bg($d['bg'] ?? 'light'));
    }
}
