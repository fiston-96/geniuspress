<?php

namespace App\Templates;

use App\Templates\Kit as K;

/**
 * Structures d'accueil et de sections qui distinguent les modèles au premier coup d'œil, au-delà
 * des quatre variantes du héros commun (Blocks::hero) : plein écran à titre géant, titre
 * typographique XXL, mosaïque, diaporama, accueil scindé pleine hauteur, carte en chevauchement,
 * portrait centré, une de magazine, index de projets, grille « bento », rangées en zigzag, liste
 * de dates. Couleurs globales seulement ; tailles de texte réglées par appareil (ResponsiveRules).
 *
 * Les très grands titres (au-delà de 80 px sur ordinateur) sont posés dans un cadre
 * « overflow: hidden » : un affichage décoratif, comme le nom géant d'un pied de page.
 */
final class LayoutBlocks
{
    private const ZERO = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

    /**
     * Cadre d'un très grand titre : « overflow: hidden » pour qu'un mot trop large ne déborde pas de l'écran,
     * avec une marge en haut pour les accents et en bas pour les jambages (une interligne serrée les fait sortir de la ligne).
     */
    private static function clip(int $size, array $extra = []): array
    {
        return $extra + ['padding' => ['t' => (int) ceil($size * 0.16), 'r' => 0, 'b' => (int) ceil($size * 0.16), 'l' => 0], 'overflow' => 'hidden'];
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

    private static function bg(string $tone): array
    {
        return match ($tone) {
            'light' => ['background_color' => 'global:clair'],
            'dark' => ['background_color' => 'global:secondary', 'text_color' => '#ffffff'],
            'primary' => ['background_color' => 'global:primary', 'text_color' => '#ffffff'],
            'accent' => ['background_color' => 'global:accent', 'text_color' => 'global:secondary'],
            default => [],
        };
    }

    private static function dark(string $tone): bool
    {
        return in_array($tone, ['dark', 'primary'], true);
    }

    /** Titre de section aligné à gauche, avec un filet et un lien « tout voir » à droite (rythme éditorial). */
    public static function heading(Theme $t, array $d): array
    {
        $dark = self::dark($d['bg'] ?? 'white');

        return K::section($t, [K::row([
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                K::h($d['title'], $d['tag'] ?? 'h2', ['font_size' => $d['size'] ?? 52, 'font_size_tablet' => 40, 'font_size_mobile' => 32, 'font_weight' => $d['weight'] ?? '800', 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
            ], '70%', ['gap' => 10, 'width_mobile' => '100%']),
            ! empty($d['link']) ? K::col([K::p('<p><a href="'.e($d['link'][1]).'">'.e($d['link'][0]).' →</a></p>', ['font_size' => 16, 'font_weight' => '700', 'link_color' => $dark ? 'global:accent' : 'global:primary', 'align' => 'right', 'align_mobile' => 'left'])], '30%', ['justify' => 'end', 'width_mobile' => '100%']) : null,
        ], ['align' => 'end', 'gap' => 24, 'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 2, 'l' => 0], 'border_color' => $dark ? 'rgba(255,255,255,0.25)' : 'global:texte', 'padding' => ['t' => 0, 'r' => 0, 'b' => 18, 'l' => 0]])],
            self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => $d['top'] ?? 80, 'r' => 20, 'b' => 8, 'l' => 20], 'padding_tablet' => ['t' => min(64, $d['top'] ?? 80), 'b' => 8], 'padding_mobile' => ['t' => min(48, $d['top'] ?? 80), 'b' => 8]]);
    }

    // ─── Accueils ───────────────────────────────────────────────────────

    /**
     * Plein écran : photo sur toute la hauteur, titre géant en bas à gauche, une ligne d'information.
     * $d : photo, eyebrow, title, text, buttons, meta (ligne en capitales), size (taille du titre).
     */
    public static function fullBleed(Theme $t, array $d): array
    {
        $size = $d['size'] ?? 128;

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:accent']) : null,
            K::box([K::h($d['title'], 'h1', [
                'font_size' => $size, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '900', 'line_height' => '0.92',
                'letter_spacing' => '-0.03em', 'text_transform' => $d['transform'] ?? 'uppercase', 'color' => '#ffffff',
            ])], self::clip($size)),
            K::row([
                K::col([! empty($d['text']) ? K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.55', 'color' => 'rgba(255,255,255,0.86)']) : null], '50%', ['width_mobile' => '100%']),
                K::col([self::buttons($t, $d['buttons'] ?? [], 'right', true)], '50%', ['justify' => 'end', 'width_mobile' => '100%']),
            ], ['align' => 'end', 'gap' => 32]),
            ! empty($d['meta']) ? K::p($d['meta'], ['font_size' => 13, 'font_weight' => '700', 'letter_spacing' => '0.18em', 'text_transform' => 'uppercase', 'color' => 'rgba(255,255,255,0.7)', 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => 'rgba(255,255,255,0.3)', 'padding' => ['t' => 16, 'r' => 0, 'b' => 0, 'l' => 0]]) : null,
        ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 1240, 'padding' => self::ZERO])], [
            'background_image' => K::photoUrl(...$d['photo']), 'background_size' => 'cover', 'background_position' => $d['position'] ?? 'center',
            'overlay_color' => 'global:secondary', 'overlay_opacity' => $d['overlay'] ?? 55, 'text_color' => '#ffffff',
            'min_height' => '100vh', 'min_height_tablet' => '80vh', 'min_height_mobile' => '88vh', 'justify' => 'end',
            'padding' => ['t' => 160, 'r' => 28, 'b' => 64, 'l' => 28], 'padding_tablet' => ['t' => 140, 'b' => 56], 'padding_mobile' => ['t' => 120, 'r' => 20, 'b' => 40, 'l' => 20],
        ]);
    }

    /**
     * Titre typographique XXL, sans photo de fond : lignes géantes (la seconde en couleur d'accent),
     * puis une colonne de texte décalée à droite. $d : lines [l1, l2], eyebrow, text, buttons,
     * tone (dark | light | white | primary), strip (photos [[slot, icône, alt]] en bandeau), size.
     */
    public static function typeHero(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'dark';
        $dark = self::dark($tone);
        $size = $d['size'] ?? 150;
        $lines = array_map(fn ($line, $i) => K::h($line, $i === 0 ? 'h1' : 'p', [
            'font_size' => $size, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => $d['weight'] ?? '900', 'line_height' => ($d['transform'] ?? 'none') === 'uppercase' ? '0.9' : '1.12',
            'letter_spacing' => '-0.04em', 'text_transform' => $d['transform'] ?? 'none',
            // Seconde ligne : l'accent sur fond foncé ; sur la couleur principale, la couleur foncée (contraste suffisant).
            'color' => $i === 0 ? ($dark ? '#ffffff' : 'global:texte') : ($tone === 'primary' ? 'global:secondary' : ($dark ? 'global:accent' : 'global:primary')),
            'align' => $i === 0 ? 'left' : 'right', 'align_mobile' => 'left',
            'font_family' => 'global:heading',
        ] + ($i === 0 ? [] : ['custom_css' => 'selector p { margin: 0; }'])), $d['lines'], array_keys($d['lines']));
        $strip = ! empty($d['strip']) ? K::row(array_map(fn ($p, $i) => K::box([], [
            'width' => [40, 25, 35][$i % 3].'%', 'min_height' => '280px', 'min_height_tablet' => '220px', 'min_height_mobile' => '200px',
            'background_image' => K::photoUrl(...$p), 'background_size' => 'cover', 'border_radius' => self::corners($t->radius), 'padding' => self::ZERO,
            'hide_mobile' => $i > 0,
        ] + ($i === 0 ? ['width_mobile' => '100%'] : [])), $d['strip'], array_keys($d['strip'])), ['gap' => 16, 'direction_mobile' => 'column', 'margin' => ['t' => 28, 'r' => 0, 'b' => 0, 'l' => 0]]) : null;

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::box($lines, self::clip($size, ['gap' => 0])),
            K::row([
                K::col([], '45%', ['hide_mobile' => true, 'hide_tablet' => true]),
                K::col([
                    ! empty($d['text']) ? K::p($d['text'], ['font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.55', 'color' => $dark ? 'rgba(255,255,255,0.82)' : ($tone === 'accent' ? 'global:texte' : 'global:doux')]) : null,
                    self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
                ], '55%', ['gap' => 22, 'width_tablet' => '100%', 'width_mobile' => '100%']),
            ], ['gap' => 32, 'margin' => ['t' => 18, 'r' => 0, 'b' => 0, 'l' => 0]]),
            $strip,
        ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 1240, 'padding' => self::ZERO])],
            self::bg($tone) + ['padding' => ['t' => 150, 'r' => 24, 'b' => 96, 'l' => 24], 'padding_tablet' => ['t' => 120, 'b' => 80], 'padding_mobile' => ['t' => 72, 'r' => 20, 'b' => 56, 'l' => 20]]);
    }

    /**
     * Mosaïque : titre et texte sur une ligne éditoriale, puis grille asymétrique de photos
     * (une grande, deux empilées, une haute). $d : title, eyebrow, text, buttons, photos (4), bg.
     */
    public static function mosaic(Theme $t, array $d): array
    {
        $tile = fn (array $p, string $h, string $hm = '220px') => K::box([], [
            'background_image' => K::photoUrl(...$p), 'background_size' => 'cover', 'min_height' => $h, 'min_height_tablet' => $hm, 'min_height_mobile' => $hm,
            'border_radius' => self::corners($t->radius), 'padding' => self::ZERO, 'grow' => true,
        ]);
        $p = $d['photos'];
        $dark = self::dark($d['bg'] ?? 'white');

        return K::section($t, [
            K::row([
                K::col([
                    ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                    K::h($d['title'], 'h1', ['font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 36, 'font_weight' => '700', 'line_height' => '1.02', 'letter_spacing' => '-0.02em']),
                ], '58%', ['gap' => 12, 'width_mobile' => '100%']),
                K::col([
                    ! empty($d['text']) ? K::p($d['text'], ['font_size' => 18, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux']) : null,
                    self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
                ], '42%', ['gap' => 18, 'width_mobile' => '100%']),
            ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'end']),
            K::row([
                K::col([$tile($p[0], '560px', '300px')], '46%', ['width_tablet' => '100%', 'width_mobile' => '100%']),
                K::col([$tile($p[1], '272px'), $tile($p[2], '272px')], '27%', ['gap' => 16, 'width_tablet' => '50%', 'width_mobile' => '100%']),
                K::col([$tile($p[3], '560px', '220px')], '27%', ['width_tablet' => '50%', 'width_mobile' => '100%', 'hide_mobile' => true]),
            ], ['gap' => 16, 'wrap' => 'nowrap', 'wrap_tablet' => 'wrap', 'direction_mobile' => 'column', 'margin' => ['t' => 40, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_mobile' => ['t' => 28]]),
        ], self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 120, 'r' => 20, 'b' => 80, 'l' => 20], 'padding_tablet' => ['t' => 96, 'b' => 64], 'padding_mobile' => ['t' => 56, 'b' => 48]]);
    }

    /** Diaporama plein largeur : slides [[slot, icône, alt, sur-titre, titre, texte, bouton, lien]]. */
    public static function slider(Theme $t, array $d): array
    {
        return K::section($t, [K::w('slider', [
            'slides' => array_map(fn ($s) => K::photoFields($s[0], $s[1], $s[2]) + array_filter(['eyebrow' => $s[3], 'title' => $s[4], 'text' => $s[5], 'button_text' => $s[6] ?? null, 'button_url' => $s[7] ?? null]), $d['slides']),
            'height' => 640, 'height_tablet' => 520, 'height_mobile' => 460, 'align' => $d['align'] ?? 'left',
            'overlay' => 'global:secondary', 'overlay_opacity' => 55, 'color' => '#ffffff', 'autoplay' => true, 'interval' => 6, 'arrows' => true, 'dots' => true,
            'radius' => 0, 'title_size' => 60, 'title_size_tablet' => 44, 'title_size_mobile' => 32,
        ])], ['content_width' => 'full', 'padding' => self::ZERO]);
    }

    /**
     * Accueil scindé pleine hauteur : bloc de couleur à gauche (texte et contenu libre), photo
     * bord à bord à droite. $d : eyebrow, title, text, buttons, photo, tone, extra (éléments), reverse.
     */
    public static function splitTall(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'light';
        $dark = self::dark($tone);
        $text = K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], 'h1', ['font_size' => $d['size'] ?? 72, 'font_size_tablet' => 52, 'font_size_mobile' => 38, 'font_weight' => $d['weight'] ?? '700', 'line_height' => '1.0', 'letter_spacing' => '-0.02em', 'font_style' => ($d['italic'] ?? false) ? 'italic' : null]),
            ! empty($d['text']) ? K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
            ...($d['extra'] ?? []),
        ], '50%', self::bg($tone) + [
            'gap' => 22, 'justify' => 'center', 'width_tablet' => '100%', 'width_mobile' => '100%',
            'padding' => ['t' => 120, 'r' => 64, 'b' => 80, 'l' => 64], 'padding_tablet' => ['t' => 110, 'r' => 40, 'b' => 56, 'l' => 40], 'padding_mobile' => ['t' => 48, 'r' => 20, 'b' => 44, 'l' => 20],
        ]);
        $photo = K::col([], '50%', [
            'background_image' => K::photoUrl(...$d['photo']), 'background_size' => 'cover', 'background_position' => $d['position'] ?? 'center',
            'min_height' => '100vh', 'min_height_tablet' => '520px', 'min_height_mobile' => '380px', 'width_tablet' => '100%', 'width_mobile' => '100%', 'padding' => self::ZERO,
        ]);

        return K::box([K::row(! empty($d['reverse']) ? [$photo, $text] : [$text, $photo], ['gap' => 0, 'gap_mobile' => 0, 'align' => 'stretch', 'direction_tablet' => 'column', 'content_width' => 'full'])],
            ['content_width' => 'full', 'padding' => self::ZERO]);
    }

    /**
     * Photo en bandeau, puis une carte de texte qui la chevauche (décalée vers la gauche).
     * $d : photo, eyebrow, title, text, buttons, facts [[chiffre, libellé]].
     */
    public static function overlap(Theme $t, array $d): array
    {
        $facts = ! empty($d['facts']) ? K::row(array_map(fn ($f) => K::col([
            K::h($f[0], 'p', ['font_size' => 34, 'font_size_mobile' => 28, 'font_weight' => '800', 'color' => 'global:primary', 'line_height' => '1']),
            K::p($f[1], ['font_size' => 14, 'color' => 'global:doux']),
        ], (string) round(100 / count($d['facts']), 3).'%', ['gap' => 6, 'width_tablet' => '45%', 'width_mobile' => '45%']), $d['facts']), ['gap' => 20, 'wrap_tablet' => 'wrap', 'wrap_mobile' => 'wrap', 'direction_mobile' => 'row', 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => 'rgba(0,0,0,0.1)', 'padding' => ['t' => 22, 'r' => 0, 'b' => 0, 'l' => 0]]) : null;

        return K::box([
            K::box([], [
                'background_image' => K::photoUrl(...$d['photo']), 'background_size' => 'cover', 'content_width' => 'full',
                'min_height' => '78vh', 'min_height_tablet' => '520px', 'min_height_mobile' => '360px', 'padding' => self::ZERO,
            ]),
            K::box([K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:primary']) : null,
                K::h($d['title'], 'h1', ['font_size' => 56, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
                ! empty($d['text']) ? K::p($d['text'], ['font_size' => 18, 'font_size_mobile' => 16, 'line_height' => '1.65', 'color' => 'global:doux']) : null,
                self::buttons($t, $d['buttons'] ?? []),
                $facts,
            ], [
                'gap' => 20, 'width' => '64%', 'width_tablet' => '86%', 'width_mobile' => '100%', 'background_color' => '#ffffff', 'z_index' => 2,
                'padding' => ['t' => 56, 'r' => 56, 'b' => 52, 'l' => 56], 'padding_tablet' => ['t' => 44, 'r' => 40, 'b' => 40, 'l' => 40], 'padding_mobile' => ['t' => 32, 'r' => 22, 'b' => 30, 'l' => 22],
                'border_radius' => self::corners($t->radius), 'box_shadow' => ['x' => 0, 'y' => 24, 'blur' => 60, 'spread' => -18, 'color' => 'rgba(15,23,42,0.28)'],
                'margin' => ['t' => -220, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_tablet' => ['t' => -160], 'margin_mobile' => ['t' => -64],
            ])], ['content_width' => 'boxed', 'max_width' => 1180, 'padding' => ['t' => 0, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['b' => 48]]),
        ], ['content_width' => 'full', 'gap' => 0, 'padding' => self::ZERO, 'background_color' => 'global:clair']);
    }

    /**
     * Présentation personnelle centrée : portrait rond, salutation manuscrite, titre, texte court.
     * $d : photo, hello, title, text, buttons, social (marques), bg.
     */
    public static function portraitIntro(Theme $t, array $d): array
    {
        return K::section($t, [K::box([
            K::box([K::photo($d['photo'][0], $d['photo'][1], $d['photo'][2], ['border_radius' => 500, 'width' => 100])], ['width' => '190px', 'width_mobile' => '150px', 'padding' => self::ZERO, 'align_self' => 'center']),
            ! empty($d['hello']) ? K::h($d['hello'], 'p', ['align' => 'center', 'font_size' => 30, 'font_size_mobile' => 24, 'font_style' => 'italic', 'font_family' => 'global:heading', 'color' => 'global:primary']) : null,
            K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 54, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '700', 'line_height' => '1.1', 'font_family' => 'global:heading']),
            ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.7', 'color' => 'global:doux']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'center'),
            ! empty($d['social']) ? K::w('social-icons', ['items' => array_map(fn ($s) => ['icon' => 'brand:'.$s, 'url' => 'https://'], $d['social']), 'shape' => 'circle', 'size' => 16, 'align' => 'center']) : null,
        ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 720, 'align' => 'center', 'padding' => self::ZERO])],
            self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 96, 'r' => 20, 'b' => 80, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 48]]);
    }

    /** Une de magazine : grand article à la une et ses voisins (articles du blog, disposition magazine). */
    public static function featured(Theme $t, array $d): array
    {
        return K::section($t, [K::w('posts', [
            'source' => 'latest', 'count' => $d['count'] ?? 5, 'layout' => 'magazine', 'columns' => 2, 'columns_tablet' => 1, 'gap' => 28,
            'style' => 'flat', 'ratio' => '16:9', 'show_image' => true, 'show_category' => true, 'show_date' => true, 'show_excerpt' => true,
            'title_size' => 26, 'title_size_tablet' => 22, 'title_size_mobile' => 20, 'accent' => 'global:primary',
        ])], self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => $d['top'] ?? 32, 'r' => 20, 'b' => 64, 'l' => 20], 'padding_mobile' => ['t' => min(24, $d['top'] ?? 32), 'b' => 40]]);
    }

    /**
     * Index de projets, façon liste numérotée : numéro, titre lié, catégorie, année ; filets entre
     * les lignes. $d : items [[titre, catégorie, année, lien]], eyebrow, title, bg, size.
     */
    public static function indexList(Theme $t, array $d): array
    {
        $dark = self::dark($d['bg'] ?? 'white');
        $line = $dark ? 'rgba(255,255,255,0.18)' : 'rgba(0,0,0,0.12)';
        $rows = array_map(fn ($i, $n) => K::row([
            K::col([K::p(str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT), ['font_size' => 14, 'font_weight' => '700', 'color' => $dark ? 'global:accent' : 'global:primary', 'letter_spacing' => '0.08em'])], '8%', ['width_mobile' => '18%', 'padding' => self::ZERO]),
            K::col([K::p('<p><a href="'.e($i[3]).'">'.e($i[0]).'</a></p>', ['font_size' => $d['size'] ?? 40, 'font_size_tablet' => 32, 'font_size_mobile' => 22, 'font_weight' => '600', 'line_height' => '1.1', 'link_color' => $dark ? '#ffffff' : 'global:texte', 'font_family' => 'global:heading'])], '57%', ['width_mobile' => '82%']),
            K::col([K::p($i[1], ['font_size' => 15, 'color' => $dark ? 'rgba(255,255,255,0.7)' : 'global:doux'])], '25%', ['hide_mobile' => true]),
            K::col([K::p($i[2], ['font_size' => 15, 'align' => 'right', 'color' => $dark ? 'rgba(255,255,255,0.7)' : 'global:doux'])], '10%', ['hide_mobile' => true]),
        ], ['gap' => 16, 'align' => 'center', 'direction_mobile' => 'row', 'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => $line, 'padding' => ['t' => 26, 'r' => 0, 'b' => 26, 'l' => 0], 'padding_mobile' => ['t' => 18, 'b' => 18], 'hover_effect' => 'lift']),
            $d['items'], array_keys($d['items']));

        return K::section($t, [
            ! empty($d['title']) ? K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                K::h($d['title'], 'h2', ['font_size' => 20, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.12em']),
            ], ['gap' => 8, 'padding' => self::ZERO]) : null,
            K::box($rows, ['gap' => 0, 'padding' => self::ZERO, 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => $line]),
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 28]);
    }

    /**
     * Grille « bento » : tuiles de tailles différentes (une grande à gauche, quatre à droite).
     * $d : items [[icône, titre, texte]] (5), feature [slot, icône, alt] (photo de la grande tuile), title, eyebrow, bg.
     */
    public static function bento(Theme $t, array $d): array
    {
        $tile = fn (array $i, string $tone) => K::box([
            K::w('icon', ['icon' => 'lucide:'.$i[0], 'size' => 28, 'color' => $tone === 'primary' ? 'global:accent' : 'global:primary']),
            K::h($i[1], 'h3', ['font_size' => 22, 'font_size_mobile' => 20, 'font_weight' => '700']),
            K::p($i[2], ['font_size' => 16, 'line_height' => '1.6', 'color' => $tone === 'primary' ? 'rgba(255,255,255,0.84)' : 'global:doux']),
        ], self::bg($tone === 'primary' ? 'primary' : 'white') + [
            'gap' => 12, 'grow' => true, 'padding' => ['t' => 30, 'r' => 24, 'b' => 30, 'l' => 24], 'padding_mobile' => ['t' => 24, 'r' => 20, 'b' => 24, 'l' => 20],
            'border_radius' => self::corners(max(8, $t->radius)), 'border_style' => $tone === 'primary' ? 'none' : 'solid', 'border_width' => self::corners(1), 'border_color' => 'rgba(0,0,0,0.08)',
        ]);
        $i = $d['items'];
        $big = K::box([
            K::box([], ['background_image' => K::photoUrl(...$d['feature']), 'background_size' => 'cover', 'min_height' => '260px', 'min_height_mobile' => '200px', 'border_radius' => self::corners(max(6, $t->radius - 4)), 'padding' => self::ZERO, 'grow' => true]),
            K::h($i[0][1], 'h3', ['font_size' => 30, 'font_size_mobile' => 24, 'font_weight' => '800']),
            K::p($i[0][2], ['font_size' => 17, 'line_height' => '1.6', 'color' => 'global:doux']),
        ], ['gap' => 14, 'grow' => true, 'background_color' => '#ffffff', 'padding' => ['t' => 18, 'r' => 18, 'b' => 30, 'l' => 18], 'border_radius' => self::corners(max(8, $t->radius)), 'border_style' => 'solid', 'border_width' => self::corners(1), 'border_color' => 'rgba(0,0,0,0.08)']);

        return K::section($t, [
            ! empty($d['title']) ? K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:primary']) : null,
                K::h($d['title'], 'h2', ['font_size' => 44, 'font_size_tablet' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.1', 'letter_spacing' => '-0.02em']),
            ], ['gap' => 12, 'padding' => ['t' => 0, 'r' => 10, 'b' => 0, 'l' => 10], 'width' => '70%', 'width_tablet' => '100%', 'width_mobile' => '100%']) : null,
            K::row([
                K::col([$big], '38%', ['width_tablet' => '100%', 'width_mobile' => '100%']),
                // Tuiles sans marge intérieure de colonne : le texte garde assez de largeur sur un portable (1366 px).
                K::col([
                    K::row([K::col([$tile($i[1], 'primary')], '52%', ['width_mobile' => '100%', 'padding' => self::ZERO]), K::col([$tile($i[2], 'white')], '48%', ['width_mobile' => '100%', 'padding' => self::ZERO])], ['gap' => 16, 'align' => 'stretch']),
                    K::row([K::col([$tile($i[3], 'white')], '48%', ['width_mobile' => '100%', 'padding' => self::ZERO]), K::col([$tile($i[4], 'white')], '52%', ['width_mobile' => '100%', 'padding' => self::ZERO])], ['gap' => 16, 'align' => 'stretch']),
                ], '62%', ['gap' => 16, 'width_tablet' => '100%', 'width_mobile' => '100%']),
            ], ['gap' => 16, 'align' => 'stretch', 'direction_tablet' => 'column']),
        ], self::bg($d['bg'] ?? 'light') + ['gap' => 36]);
    }

    /**
     * Rangées en zigzag : photo et texte alternés, la photo débordant légèrement de son bloc.
     * $d : items [[slot, icône, alt, sur-titre, titre, texte, puces?]], bg.
     */
    public static function zigzag(Theme $t, array $d): array
    {
        $rows = array_map(function ($i, $n) use ($t) {
            $photo = K::col([K::box([K::photo($i[0], $i[1], $i[2])], ['padding' => self::ZERO, 'overflow' => 'hidden', 'border_radius' => self::corners($t->radius * 2), 'box_shadow' => ['x' => 0, 'y' => 30, 'blur' => 60, 'spread' => -24, 'color' => 'rgba(15,23,42,0.35)']])], '54%');
            $text = K::col([
                K::eyebrow($i[3], ['color' => 'global:primary']),
                K::h($i[4], 'h3', ['font_size' => 34, 'font_size_mobile' => 26, 'font_weight' => '800', 'line_height' => '1.15']),
                K::p($i[5], ['font_size' => 17, 'line_height' => '1.7', 'color' => 'global:doux']),
                ! empty($i[6]) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:circle-check', 'text' => $b], $i[6]), 'icon_color' => 'global:primary', 'gap' => 10]) : null,
            ], '46%', ['gap' => 14, 'justify' => 'center']);

            return K::row($n % 2 ? [$text, $photo] : [$photo, $text], ['gap' => 72, 'gap_tablet' => 40, 'align' => 'center', 'direction_mobile' => $n % 2 ? 'column-reverse' : 'column']);
        }, $d['items'], array_keys($d['items']));

        return K::section($t, [
            ! empty($d['title']) ? K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => 'global:primary']) : null,
                K::h($d['title'], 'h2', ['align' => 'center', 'font_size' => 42, 'font_size_tablet' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.12']),
            ], ['gap' => 12, 'padding' => self::ZERO, 'max_width' => 760, 'content_width' => 'boxed']) : null,
            ...$rows,
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 88, 'gap_tablet' => 64, 'gap_mobile' => 48]);
    }

    /**
     * Dates en rangées façon billetterie : grand jour et mois, ville en capitales, salle, bouton.
     * $d : items [[jour, mois, ville, salle, bouton, lien, complet?]], title, eyebrow, bg, link.
     */
    public static function dates(Theme $t, array $d): array
    {
        $dark = self::dark($d['bg'] ?? 'dark');
        $line = $dark ? 'rgba(255,255,255,0.16)' : 'rgba(0,0,0,0.12)';
        $rows = array_map(fn ($i) => K::row([
            K::col([K::h($i[0], 'p', ['font_size' => 54, 'font_size_tablet' => 46, 'font_size_mobile' => 36, 'font_weight' => '900', 'line_height' => '0.9', 'color' => $dark ? 'global:accent' : 'global:primary', 'font_family' => 'global:heading']),
                K::p($i[1], ['font_size' => 13, 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => '0.16em'])], '14%', ['gap' => 4, 'width_tablet' => '18%', 'width_mobile' => '26%']),
            K::col([K::h($i[2], 'h3', ['font_size' => 28, 'font_size_mobile' => 20, 'font_weight' => '800', 'text_transform' => 'uppercase', 'letter_spacing' => '0.02em']),
                K::p($i[3], ['font_size' => 16, 'color' => $dark ? 'rgba(255,255,255,0.7)' : 'global:doux'])], '58%', ['gap' => 4, 'width_tablet' => '52%', 'width_mobile' => '74%']),
            K::col([K::btn($t, $i[4], $i[5], ! empty($i[6]) ? ($dark ? 'outline-light' : 'outline') : ($dark ? 'accent' : 'primary'), ['align' => 'right', 'align_mobile' => 'left'])], '28%', ['justify' => 'center', 'width_tablet' => '30%', 'width_mobile' => '100%']),
        ], ['gap' => 20, 'align' => 'center', 'wrap_mobile' => 'wrap', 'direction_mobile' => 'row', 'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => $line, 'padding' => ['t' => 24, 'r' => 0, 'b' => 24, 'l' => 0]]), $d['items']);

        return K::section($t, [
            ! empty($d['title']) ? K::row([
                K::col([
                    ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                    K::h($d['title'], 'h2', ['font_size' => 56, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '900', 'text_transform' => 'uppercase', 'line_height' => '1', 'letter_spacing' => '-0.01em']),
                ], '70%', ['gap' => 10, 'width_mobile' => '100%']),
                ! empty($d['link']) ? K::col([K::p('<p><a href="'.e($d['link'][1]).'">'.e($d['link'][0]).' →</a></p>', ['font_size' => 16, 'font_weight' => '700', 'link_color' => $dark ? 'global:accent' : 'global:primary', 'align' => 'right', 'align_mobile' => 'left'])], '30%', ['width_mobile' => '100%']) : null,
            ], ['align' => 'end', 'gap' => 20]) : null,
            K::box($rows, ['gap' => 0, 'padding' => self::ZERO, 'border_style' => 'solid', 'border_width' => ['t' => 1, 'r' => 0, 'b' => 0, 'l' => 0], 'border_color' => $line]),
        ], self::bg($d['bg'] ?? 'dark') + ['gap' => 32]);
    }

    /**
     * Accueil d'application : bandeau de couleur (dégradé, particules possibles) avec titre centré,
     * boutons et badges des magasins, puis la capture de l'appli qui chevauche la section suivante.
     * $d : eyebrow, title, text, buttons, badges [textes], photo, particles (type), tone (gradient | dark).
     */
    public static function appHero(Theme $t, array $d): array
    {
        $band = K::box([K::box([
            ! empty($d['eyebrow']) ? K::h($d['eyebrow'], 'p', ['align' => 'center', 'font_size' => 14, 'font_weight' => '700', 'color' => 'global:secondary', 'background_color' => 'global:accent', 'padding' => ['t' => 6, 'r' => 16, 'b' => 6, 'l' => 16], 'border_radius' => self::corners(40), 'align_self' => 'center']) : null,
            K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 68, 'font_size_tablet' => 52, 'font_size_mobile' => 36, 'font_weight' => '800', 'line_height' => '1.04', 'letter_spacing' => '-0.03em', 'color' => '#ffffff']),
            ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => 'rgba(255,255,255,0.82)']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'center', true),
            ! empty($d['badges']) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:'.$b[0], 'text' => $b[1]], $d['badges']), 'layout' => 'horizontal', 'align' => 'center', 'icon_color' => 'global:accent', 'text_color' => 'rgba(255,255,255,0.86)', 'gap' => 26, 'icon_size' => 18]) : null,
        ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 860, 'align' => 'center', 'padding' => self::ZERO])], ($d['tone'] ?? 'gradient') === 'dark'
            ? ['background_color' => 'global:secondary', 'text_color' => '#ffffff']
            : ['background_type' => 'gradient', 'gradient_from' => 'global:secondary', 'gradient_to' => 'global:primary', 'gradient_angle' => 160, 'text_color' => '#ffffff']);
        $band['settings'] += ['content_width' => 'full', 'padding' => ['t' => 150, 'r' => 20, 'b' => 260, 'l' => 20], 'padding_tablet' => ['t' => 130, 'b' => 200], 'padding_mobile' => ['t' => 64, 'b' => 120]]
            + (! empty($d['particles']) ? ['particles' => $d['particles'], 'particles_color' => 'global:accent', 'particles_count' => 70, 'particles_speed' => 2] : []);
        // Capture en fond (et non image) : une image en chargement différé, sans hauteur avant d'être
        // chargée, ne se déclenche pas toujours sous la bande dont elle chevauche le bas.
        $shot = K::box([K::box([], [
            'background_image' => K::photoUrl($d['photo'][0], $d['photo'][1], $d['photo'][2]), 'background_size' => 'cover', 'background_position' => 'center',
            'min_height' => '540px', 'min_height_tablet' => '420px', 'min_height_mobile' => '240px',
            'padding' => self::ZERO, 'overflow' => 'hidden', 'border_radius' => self::corners(max(12, $t->radius * 2)), 'z_index' => 2,
            'border_style' => 'solid', 'border_width' => self::corners(8), 'border_color' => '#ffffff',
            'box_shadow' => ['x' => 0, 'y' => 40, 'blur' => 80, 'spread' => -30, 'color' => 'rgba(15,23,42,0.45)'],
        ])], ['content_width' => 'boxed', 'max_width' => 980, 'padding' => ['t' => 0, 'r' => 20, 'b' => 40, 'l' => 20], 'margin' => ['t' => -200, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_tablet' => ['t' => -150], 'margin_mobile' => ['t' => -90]]);

        return K::box([$band, $shot], ['content_width' => 'full', 'gap' => 0, 'padding' => self::ZERO]);
    }

    /**
     * En-tête des pages intérieures, selon la variante du modèle : rule (titre à gauche, filet),
     * giant (capitales géantes sur fond foncé), tint (fond clair, titre centré en italique).
     */
    public static function pageTitle(Theme $t, array $d, string $style): array
    {
        $eyebrow = fn (bool $dark, string $align = 'left') => ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary']) : null;
        $intro = fn (bool $dark, string $align = 'left') => ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux']) : null;

        return match ($style) {
            'giant' => K::section($t, [K::box([
                $eyebrow(true),
                K::box([K::h($d['title'], 'h1', ['font_size' => 96, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '900', 'line_height' => '0.95', 'letter_spacing' => '-0.03em', 'text_transform' => 'uppercase'])], self::clip(96)),
                $intro(true),
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 1240, 'padding' => self::ZERO])],
                self::bg('dark') + ['padding' => ['t' => 150, 'r' => 24, 'b' => 72, 'l' => 24], 'padding_tablet' => ['t' => 130, 'b' => 64], 'padding_mobile' => ['t' => 64, 'r' => 20, 'b' => 48, 'l' => 20]]),
            'tint' => K::section($t, [K::box([
                $eyebrow(false, 'center'),
                K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 56, 'font_size_tablet' => 46, 'font_size_mobile' => 34, 'font_weight' => '500', 'font_style' => 'italic', 'line_height' => '1.1', 'font_family' => 'global:heading']),
                $intro(false, 'center'),
            ], ['gap' => 16, 'content_width' => 'boxed', 'max_width' => 760, 'align' => 'center', 'padding' => self::ZERO])],
                self::bg('light') + ['padding' => ['t' => 88, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 56, 'b' => 44]]),
            default => K::section($t, [K::box([
                $eyebrow(false),
                K::h($d['title'], 'h1', ['font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 34, 'font_weight' => '700', 'line_height' => '1.02', 'letter_spacing' => '-0.02em', 'font_family' => 'global:heading']),
                $intro(false),
            ], ['gap' => 16, 'content_width' => 'boxed', 'max_width' => 1140, 'padding' => ['t' => 0, 'r' => 0, 'b' => 28, 'l' => 0], 'border_style' => 'solid', 'border_width' => ['t' => 0, 'r' => 0, 'b' => 2, 'l' => 0], 'border_color' => 'global:texte'])],
                ['padding' => ['t' => 96, 'r' => 20, 'b' => 24, 'l' => 20], 'padding_tablet' => ['t' => 80, 'b' => 24], 'padding_mobile' => ['t' => 48, 'b' => 16]]),
        };
    }

    /** Bandeau de compte à rebours (sortie, événement) : titre à gauche, compteur à droite. */
    public static function countdown(Theme $t, array $d): array
    {
        return K::section($t, [K::row([
            K::col([
                K::eyebrow($d['eyebrow'], ['color' => 'global:secondary']),
                K::h($d['title'], 'h2', ['font_size' => 36, 'font_size_tablet' => 32, 'font_size_mobile' => 26, 'font_weight' => '800', 'line_height' => '1.1']),
            ], '40%', ['gap' => 8, 'justify' => 'center', 'width_mobile' => '100%']),
            K::col([K::w('countdown', [
                'date' => $d['date'], 'days_label' => $d['labels'][0], 'hours_label' => $d['labels'][1], 'minutes_label' => $d['labels'][2], 'seconds_label' => $d['labels'][3],
                'expired_text' => $d['expired'], 'number_color' => '#ffffff', 'label_color' => 'rgba(255,255,255,0.8)', 'box_color' => 'global:secondary', 'align' => 'right',
            ])], '60%', ['justify' => 'center', 'width_mobile' => '100%']),
        ], ['gap' => 32, 'align' => 'center'])], ['background_color' => 'global:accent', 'text_color' => 'global:secondary', 'padding' => ['t' => 40, 'r' => 20, 'b' => 40, 'l' => 20]]);
    }

    /**
     * Articles en liste (une colonne de lecture) ou en carrousel. $d : layout (list | carousel),
     * count, eyebrow, title, more, bg, narrow (colonne de 760 px).
     */
    public static function postList(Theme $t, array $d): array
    {
        $list = ($d['layout'] ?? 'list') === 'list';

        return K::section($t, [K::box([
            ! empty($d['title']) ? K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:primary']) : null,
                K::h($d['title'], 'h2', ['font_size' => 36, 'font_size_tablet' => 32, 'font_size_mobile' => 26, 'font_weight' => '700', 'font_family' => 'global:heading']),
            ], ['gap' => 10, 'padding' => self::ZERO]) : null,
            K::w('posts', [
                'source' => 'latest', 'count' => $d['count'] ?? ($list ? 5 : 6), 'layout' => $list ? 'list' : 'carousel', 'columns' => $list ? 1 : 3, 'columns_tablet' => $list ? 1 : 2, 'columns_mobile' => 1,
                'gap' => $list ? 28 : 20, 'style' => $list ? 'flat' : 'shadow', 'ratio' => $list ? '4:3' : '1:1', 'show_image' => true, 'show_category' => true, 'show_date' => true,
                'show_excerpt' => $list, 'show_more' => $list, 'more_text' => $d['more'] ?? null, 'title_size' => $list ? 26 : 20, 'title_size_mobile' => 20, 'accent' => 'global:primary',
                'autoplay' => ! $list, 'interval' => 5, 'arrows' => ! $list, 'dots' => ! $list,
            ]),
        ], ['gap' => 28, 'content_width' => 'boxed', 'max_width' => ($d['narrow'] ?? $list) ? 780 : 1140, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /** Grande phrase-manifeste en capitales, mots clés soulignés à l'accent ; source facultative. */
    public static function manifesto(Theme $t, array $d): array
    {
        $tone = $d['bg'] ?? 'primary';
        $dark = self::dark($tone);

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['text'], $d['tag'] ?? 'p', ['font_size' => $d['size'] ?? 48, 'font_size_tablet' => 38, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.12', 'letter_spacing' => '-0.01em', 'font_family' => 'global:heading', 'text_transform' => $d['transform'] ?? 'none']),
            ! empty($d['source']) ? K::p($d['source'], ['font_size' => 15, 'font_weight' => '700', 'letter_spacing' => '0.1em', 'text_transform' => 'uppercase', 'color' => $dark ? 'rgba(255,255,255,0.75)' : 'global:doux']) : null,
        ], ['gap' => 20, 'content_width' => 'boxed', 'max_width' => 1040, 'padding' => self::ZERO])], self::bg($tone));
    }
}
