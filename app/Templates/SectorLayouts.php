<?php

namespace App\Templates;

use App\Templates\Kit as K;

/**
 * Blocs de mise en page des modèles qui changent la STRUCTURE d'une page, pas seulement ses
 * couleurs : accueils (recherche sur photo, carrousel plein écran, écran scindé, mosaïque, titre
 * géant, compte à rebours, accordéon d'images), annonces en cartes, fiche détaillée avec contact
 * collant, chiffres qui chevauchent la photo, points d'intérêt sur une image, bandes photo et texte
 * bord à bord, photo et carte superposées, grille « bento », liste éditoriale numérotée, onglets,
 * cartes à retourner, tarifs à la carte, horaires, avant/après, avis en carrousel.
 *
 * Comme Blocks, ils n'utilisent que les couleurs globales.
 * Nommée SectorLayouts pour ne pas entrer en collision avec LayoutBlocks (packs créateurs) ni StructureBlocks (packs métiers). Photos : [slot, icône lucide, alt].
 */
final class SectorLayouts
{
    private const ZERO = ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0];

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
            default => [],
        };
    }

    private static function dark(array $d, string $default = 'white'): bool
    {
        return in_array($d['bg'] ?? $default, ['dark', 'primary'], true);
    }

    private static function title(array $d, string $align = 'center', bool $dark = false): ?array
    {
        if (empty($d['title'])) {
            return null;
        }

        return K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => $align, 'color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], $d['tag'] ?? 'h2', ['align' => $align, 'font_size' => 40, 'font_size_tablet' => 34, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
            ! empty($d['intro']) ? K::p($d['intro'], ['align' => $align, 'font_size' => 18, 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux', 'line_height' => '1.65']) : null,
        ], ['gap' => 14, 'content_width' => 'boxed', 'max_width' => $align === 'center' ? 760 : 1140, 'padding' => self::ZERO]);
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

    /** Fond photo d'un conteneur (tuile de mosaïque, demi-écran, bande). */
    private static function photoBg(array $p): array
    {
        return ['background_image' => K::photoUrl($p[0], $p[1], $p[2]), 'background_size' => 'cover', 'background_position' => 'center'];
    }

    /** Petite étiquette (« À vendre », « Nouveau », « Complet »). */
    private static function badge(string $text, string $tone = 'accent'): array
    {
        return K::h($text, 'p', [
            'font_size' => 12, 'font_weight' => '800', 'text_transform' => 'uppercase', 'letter_spacing' => '0.08em',
            'background_color' => $tone === 'accent' ? 'global:accent' : '#ffffff', 'color' => 'global:secondary',
            'padding' => ['t' => 6, 'r' => 12, 'b' => 6, 'l' => 12], 'border_radius' => self::corners(999), 'align_self' => 'start',
        ]);
    }

    /** Liste d'icônes en ligne (caractéristiques d'une annonce, infos d'un voyage). */
    private static function inline(array $items, bool $dark = false): array
    {
        return K::w('icon-list', ['items' => array_map(fn ($i) => ['icon' => 'lucide:'.$i[0], 'text' => $i[1]], $items), 'layout' => 'horizontal',
            'icon_color' => $dark ? 'global:accent' : 'global:primary', 'icon_size' => 16, 'gap' => 16, 'text_color' => $dark ? 'rgba(255,255,255,0.85)' : 'global:doux']);
    }

    // ─── Accueils ───────────────────────────────────────────────────────

    /**
     * Grande photo avec un formulaire de recherche posé dessus (immobilier, voyages).
     * $d : eyebrow, title, text, photo, fields [[type, libellé, nom, obligatoire?, largeur 33|50|100, options, indication]],
     * button, success, links [[texte, lien]] (raccourcis sous le formulaire).
     */
    public static function searchHero(Theme $t, array $d): array
    {
        $fields = array_map(fn ($f) => array_filter([
            'type' => $f[0], 'label' => $f[1], 'name' => $f[2], 'required' => $f[3] ?? false, 'width' => (string) ($f[4] ?? '33'),
            'options' => isset($f[5]) ? implode("\n", (array) $f[5]) : null, 'placeholder' => $f[6] ?? null,
        ], fn ($v) => $v !== null && $v !== false), $d['fields']);
        $panel = K::box([
            K::w('form', array_filter([
                'form_name' => $d['name'] ?? null, 'fields' => $fields, 'button_text' => $d['button'], 'success_message' => $d['success'] ?? null,
                'button_color' => 'global:primary', 'button_align' => 'stretch', 'field_radius' => min(12, $t->radius), 'label_color' => 'global:texte',
            ])),
            ! empty($d['links']) ? K::w('icon-list', ['items' => array_map(fn ($l) => ['icon' => 'lucide:arrow-up-right', 'text' => $l[0], 'url' => $l[1]], $d['links']),
                'layout' => 'horizontal', 'icon_color' => 'global:primary', 'icon_size' => 15, 'gap' => 18, 'text_color' => 'global:texte']) : null,
        ], [
            'background_color' => '#ffffff', 'text_color' => 'global:texte', 'gap' => 14, 'content_width' => 'boxed', 'max_width' => 1040,
            'padding' => ['t' => 28, 'r' => 28, 'b' => 24, 'l' => 28], 'padding_mobile' => ['t' => 22, 'r' => 18, 'b' => 20, 'l' => 18],
            'border_radius' => self::corners(max(8, $t->radius)), 'box_shadow' => ['x' => 0, 'y' => 30, 'blur' => 70, 'spread' => -20, 'color' => 'rgba(15,23,42,0.45)'],
            'entrance' => 'fade-up', 'entrance_delay' => 200,
        ]);

        return K::section($t, [
            K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => 'global:accent']) : null,
                K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 62, 'font_size_tablet' => 48, 'font_size_mobile' => 34, 'font_weight' => '800', 'line_height' => '1.06', 'letter_spacing' => '-0.02em']),
                ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => 'rgba(255,255,255,0.85)']) : null,
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 900, 'padding' => self::ZERO]),
            $panel,
        ], self::photoBg($d['photo']) + [
            'overlay_color' => 'global:secondary', 'overlay_opacity' => 58, 'text_color' => '#ffffff', 'min_height' => '720px', 'min_height_mobile' => '0px',
            'justify' => 'center', 'gap' => 40, 'padding' => ['t' => 140, 'r' => 20, 'b' => 110, 'l' => 20], 'padding_tablet' => ['t' => 110, 'b' => 90], 'padding_mobile' => ['t' => 72, 'b' => 56],
        ]);
    }

    /**
     * Carrousel plein écran (biens d'exception, navires, destinations) : slides [[slot, icône, alt, sur-titre, titre, texte, bouton, lien]].
     */
    public static function slider(Theme $t, array $d): array
    {
        $slides = array_map(fn ($s) => array_filter(['url' => K::photoUrl($s[0], $s[1], $s[2]), 'media_id' => K::photoFields($s[0], $s[1], $s[2])['media_id'],
            'eyebrow' => $s[3] ?? null, 'title' => $s[4] ?? null, 'text' => $s[5] ?? null, 'button_text' => $s[6] ?? null, 'button_url' => $s[7] ?? null]), $d['slides']);

        return K::section($t, [K::w('slider', [
            'slides' => $slides, 'height' => $d['height'] ?? 760, 'height_tablet' => 600, 'height_mobile' => 520, 'align' => $d['align'] ?? 'left',
            'overlay' => 'global:secondary', 'overlay_opacity' => 52, 'color' => '#ffffff', 'autoplay' => true, 'interval' => 6, 'arrows' => true, 'dots' => true,
            'radius' => 0, 'title_size' => 64, 'title_size_tablet' => 48, 'title_size_mobile' => 34,
        ])], ['content_width' => 'full', 'padding' => self::ZERO, 'padding_tablet' => self::ZERO, 'padding_mobile' => self::ZERO, 'gap' => 0, 'gap_mobile' => 0]);
    }

    /**
     * Écran scindé bord à bord : un aplat de couleur avec le texte, une photo sur toute la hauteur.
     * $d : eyebrow, title, text, buttons, photo, tone (dark | primary | light), extra (éléments ajoutés sous le texte), reverse, tag.
     */
    public static function splitScreen(Theme $t, array $d): array
    {
        $tone = $d['tone'] ?? 'dark';
        $dark = $tone !== 'light';
        $text = K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['title'], $d['tag'] ?? 'h1', ['font_size' => 60, 'font_size_tablet' => 44, 'font_size_mobile' => 34, 'font_weight' => '800', 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
            ! empty($d['text']) ? K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
            ...($d['extra'] ?? []),
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], '50%', self::bg($tone) + ['gap' => 22, 'justify' => 'center', 'padding' => ['t' => 120, 'r' => 72, 'b' => 96, 'l' => 72],
            'padding_tablet' => ['t' => 96, 'r' => 40, 'b' => 72, 'l' => 40], 'padding_mobile' => ['t' => 56, 'r' => 20, 'b' => 48, 'l' => 20]]);
        $photo = K::col([], '50%', self::photoBg($d['photo']) + ['min_height' => '760px', 'min_height_tablet' => '600px', 'min_height_mobile' => '320px']);

        return K::section($t, [K::row(! empty($d['reverse']) ? [$photo, $text] : [$text, $photo], ['gap' => 0, 'gap_mobile' => 0, 'align' => 'stretch', 'direction_mobile' => empty($d['reverse']) ? 'column' : 'column-reverse'])],
            ['content_width' => 'full', 'padding' => self::ZERO, 'padding_tablet' => self::ZERO, 'padding_mobile' => self::ZERO, 'gap' => 0, 'gap_mobile' => 0]);
    }

    /** Tuile photo d'une mosaïque, avec une légende facultative. */
    private static function tile(array $p, string $h, string $hMobile, ?string $caption, Theme $t, string $width = '100%'): array
    {
        return K::box([$caption ? self::badge($caption, 'white') : null], self::photoBg($p) + [
            'width' => $width, 'min_height' => $h, 'min_height_mobile' => $hMobile, 'justify' => 'end', 'padding' => ['t' => 16, 'r' => 16, 'b' => 16, 'l' => 16],
            'border_radius' => self::corners($t->radius), 'overflow' => 'hidden', 'hover_effect' => 'lift', 'transition' => 300, 'grow' => $width !== '100%',
        ]);
    }

    /**
     * Accueil en mosaïque : titre et texte au-dessus, puis une grande photo et quatre petites.
     * $d : eyebrow, title, text, buttons, photos (5 × [slot, icône, alt, légende?]), bg.
     */
    public static function mosaicHero(Theme $t, array $d): array
    {
        $p = $d['photos'];
        $dark = self::dark($d);
        $small = fn (int $i) => self::tile($p[$i], '254px', '150px', $p[$i][3] ?? null, $t, '46%');

        return K::section($t, [
            K::row([
                K::col([
                    ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                    K::h($d['title'], 'h1', ['font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 36, 'font_weight' => '800', 'line_height' => '1.04', 'letter_spacing' => '-0.02em']),
                ], '58%', ['gap' => 14]),
                K::col([
                    K::p($d['text'], ['font_size' => 18, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']),
                    self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
                ], '42%', ['gap' => 18, 'justify' => 'end']),
            ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'end']),
            K::row([
                K::col([self::tile($p[0], '520px', '300px', $p[0][3] ?? null, $t)], '50%', ['padding' => self::ZERO]),
                K::box([$small(1), $small(2), $small(3), $small(4)], ['width' => '50%', 'direction' => 'row', 'direction_mobile' => 'row', 'wrap' => 'wrap', 'gap' => 12, 'padding' => self::ZERO]),
            ], ['gap' => 12, 'gap_mobile' => 12, 'align' => 'stretch']),
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 40, 'padding' => ['t' => 72, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 40, 'b' => 40]]);
    }

    /**
     * Titre géant typographique sur plusieurs lignes, en alternant les polices, puis une bande photo.
     * $d : eyebrow, lines [texte…] (la 2e ligne en italique, police des titres), text, buttons, photo, bg, animated [avant, mots, après].
     */
    public static function typeHero(Theme $t, array $d): array
    {
        $dark = self::dark($d);
        $lines = [];
        foreach (array_values($d['lines']) as $i => $line) {
            $lines[] = K::h($line, $i === 0 ? 'h1' : 'p', [
                'font_size' => 132, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => $i % 2 ? '400' : '900',
                'font_style' => $i % 2 ? 'italic' : 'normal', 'font_family' => 'global:heading', 'line_height' => '0.95', 'letter_spacing' => '-0.04em',
                'text_transform' => $i % 2 ? 'none' : 'uppercase', 'color' => $i % 2 ? ($dark ? 'global:accent' : 'global:primary') : null,
                'align' => $i % 2 ? 'right' : 'left', 'align_mobile' => 'left',
            ]);
        }
        $animated = ! empty($d['animated']) ? K::w('animated-heading', [
            'before' => $d['animated'][0], 'words' => implode("\n", $d['animated'][1]), 'after' => $d['animated'][2] ?? '', 'effect' => 'rotate', 'tag' => 'p',
            'font_size' => 30, 'font_size_mobile' => 22, 'font_weight' => '700', 'words_color' => $dark ? 'global:accent' : 'global:primary', 'align' => 'left',
        ]) : null;

        return K::section($t, [
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::box($lines, ['gap' => 4, 'padding' => self::ZERO, 'overflow' => 'hidden']),
            K::row([
                K::col([$animated, K::p($d['text'], ['font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux'])], '55%', ['gap' => 12]),
                K::col([self::buttons($t, $d['buttons'] ?? [], 'right', $dark)], '45%', ['justify' => 'end']),
            ], ['gap' => 40, 'gap_tablet' => 24, 'align' => 'end']),
            ! empty($d['photo']) ? K::box([], self::photoBg($d['photo']) + ['min_height' => '440px', 'min_height_tablet' => '360px', 'min_height_mobile' => '240px',
                'border_radius' => self::corners($t->radius * 2), 'background_parallax' => 3]) : null,
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 32, 'padding' => ['t' => 88, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 40]]);
    }

    /**
     * Accueil d'un événement : date et lieu, grand titre, compte à rebours, sur une photo sombre étoilée.
     * $d : eyebrow, title, text, date (AAAA-MM-JJTHH:MM), labels [jours, heures, minutes, secondes], expired, buttons, photo, particles.
     */
    public static function countdownHero(Theme $t, array $d): array
    {
        [$days, $hours, $minutes, $seconds] = $d['labels'];

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => 'global:accent', 'font_size' => 16]) : null,
            K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 96, 'font_size_tablet' => 56, 'font_size_mobile' => 40, 'font_weight' => '900', 'line_height' => '0.98', 'letter_spacing' => '-0.03em', 'text_transform' => 'uppercase']),
            ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 20, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => 'rgba(255,255,255,0.85)']) : null,
            K::w('countdown', ['date' => $d['date'], 'days_label' => $days, 'hours_label' => $hours, 'minutes_label' => $minutes, 'seconds_label' => $seconds,
                'expired_text' => $d['expired'] ?? null, 'number_color' => '#ffffff', 'label_color' => 'rgba(255,255,255,0.75)', 'box_color' => 'rgba(255,255,255,0.1)', 'align' => 'center']),
            self::buttons($t, $d['buttons'] ?? [], 'center', true),
        ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 1000, 'padding' => self::ZERO])], self::photoBg($d['photo']) + [
            'overlay_color' => 'global:secondary', 'overlay_opacity' => 80, 'text_color' => '#ffffff', 'min_height' => '760px', 'min_height_mobile' => '0px', 'justify' => 'center',
            'padding' => ['t' => 140, 'r' => 20, 'b' => 120, 'l' => 20], 'padding_tablet' => ['t' => 110, 'b' => 96], 'padding_mobile' => ['t' => 72, 'b' => 64],
        ] + (($d['particles'] ?? 'stars') ? ['particles' => $d['particles'] ?? 'stars', 'particles_color' => 'global:accent', 'particles_count' => 70, 'particles_speed' => 2] : []));
    }

    /**
     * Accordéon d'images en ouverture : titre à gauche, texte à droite, puis les volets en pleine largeur.
     * $d : eyebrow, title, text, buttons, items [[slot, icône, alt, titre, texte, lien?]], bg, tag.
     */
    public static function accordion(Theme $t, array $d): array
    {
        $dark = self::dark($d);
        $items = array_map(fn ($i) => array_filter(['url' => K::photoUrl($i[0], $i[1], $i[2]), 'media_id' => K::photoFields($i[0], $i[1], $i[2])['media_id'], 'title' => $i[3], 'text' => $i[4] ?? null, 'link' => $i[5] ?? null]), $d['items']);

        return K::section($t, [
            K::row([
                K::col([
                    ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                    K::h($d['title'], $d['tag'] ?? 'h2', ['font_size' => 56, 'font_size_tablet' => 44, 'font_size_mobile' => 32, 'font_weight' => '800', 'line_height' => '1.05']),
                ], '55%', ['gap' => 12]),
                K::col([
                    ! empty($d['text']) ? K::p($d['text'], ['font_size' => 18, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
                    self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
                ], '45%', ['gap' => 16, 'justify' => 'end']),
            ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'end']),
            // Sur mobile, les volets s'empilent (180 px chacun) : la hauteur doit les contenir tous
            // (900 px au plus, d'où des volets jointifs à partir de cinq).
            K::w('image-accordion', ['items' => $items, 'height' => 560, 'height_tablet' => 460,
                'height_mobile' => min(900, count($items) * 180 + (count($items) - 1) * (count($items) >= 5 ? 0 : 10)),
                'radius' => $t->radius, 'gap' => count($items) >= 5 ? 0 : 10]),
        ], self::bg($d['bg'] ?? 'white') + ['gap' => 40, 'padding' => ['t' => 80, 'r' => 20, 'b' => 80, 'l' => 20], 'padding_mobile' => ['t' => 44, 'b' => 44]]);
    }

    /**
     * Panorama : titre et texte centrés, grande photo panoramique, et chiffres clés dans une carte
     * qui chevauche le bas de la photo (entreprise, groupe, institution).
     * $d : eyebrow, title, text, buttons, photo, items [[icône, valeur, libellé]], bg.
     */
    public static function panoramaHero(Theme $t, array $d): array
    {
        $dark = self::dark($d, 'light');
        $items = array_map(fn ($i) => K::box([
            K::w('icon', ['icon' => 'lucide:'.$i[0], 'size' => 26, 'color' => 'global:primary', 'align' => 'left']),
            K::h($i[1], 'p', ['font_size' => 30, 'font_size_mobile' => 24, 'font_weight' => '800', 'line_height' => '1.1']),
            K::p($i[2], ['font_size' => 14, 'color' => 'global:doux']),
        ], ['gap' => 6, 'padding' => self::ZERO]), $d['items']);

        return K::section($t, [
            K::box([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['align' => 'center', 'color' => $dark ? 'global:accent' : 'global:primary']) : null,
                K::h($d['title'], 'h1', ['align' => 'center', 'font_size' => 64, 'font_size_tablet' => 48, 'font_size_mobile' => 34, 'font_weight' => '800', 'line_height' => '1.05', 'letter_spacing' => '-0.02em']),
                ! empty($d['text']) ? K::p($d['text'], ['align' => 'center', 'font_size' => 19, 'font_size_mobile' => 17, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']) : null,
                self::buttons($t, $d['buttons'] ?? [], 'center', $dark),
            ], ['gap' => 18, 'content_width' => 'boxed', 'max_width' => 920, 'padding' => self::ZERO]),
            K::box([], self::photoBg($d['photo']) + ['min_height' => '520px', 'min_height_tablet' => '420px', 'min_height_mobile' => '260px', 'border_radius' => self::corners($t->radius * 2)]),
            K::box([K::grid($items, count($items), ['gap' => 24, 'gap_mobile' => 22], '50%')], [
                'background_color' => '#ffffff', 'text_color' => 'global:texte', 'content_width' => 'boxed', 'max_width' => 1000, 'z_index' => 3,
                'padding' => ['t' => 30, 'r' => 36, 'b' => 30, 'l' => 36], 'padding_mobile' => ['t' => 22, 'r' => 20, 'b' => 22, 'l' => 20],
                'border_radius' => self::corners(max(8, $t->radius)), 'box_shadow' => ['x' => 0, 'y' => 24, 'blur' => 60, 'spread' => -24, 'color' => 'rgba(15,23,42,0.35)'],
                'margin' => ['t' => -120, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_mobile' => ['t' => -48, 'r' => 0, 'b' => 0, 'l' => 0],
            ]),
        ], self::bg($d['bg'] ?? 'light') + ['gap' => 40, 'padding' => ['t' => 96, 'r' => 20, 'b' => 64, 'l' => 20], 'padding_mobile' => ['t' => 52, 'b' => 40]]);
    }

    // ─── Annonces et fiches ─────────────────────────────────────────────

    /**
     * Annonces en cartes : photo avec étiquette, prix, titre, caractéristiques en ligne.
     * $d : eyebrow, title, intro, items [[slot, icône, titre, étiquette, prix, [[icône, texte]…], lien?, lieu?]], cols, more, buttons, bg.
     */
    public static function listings(Theme $t, array $d): array
    {
        $cards = array_map(fn ($i) => K::box([
            K::box([self::badge($i[3])], self::photoBg([$i[0], $i[1], $i[2]]) + ['min_height' => '240px', 'min_height_mobile' => '210px', 'padding' => ['t' => 16, 'r' => 16, 'b' => 16, 'l' => 16]]),
            K::box([
                K::h($i[4], 'p', ['font_size' => 24, 'font_weight' => '800', 'color' => 'global:primary', 'line_height' => '1.2']),
                K::h($i[2], 'h3', ['font_size' => 19, 'font_weight' => '700', 'line_height' => '1.3']),
                ! empty($i[7]) ? K::w('icon-list', ['items' => [['icon' => 'lucide:map-pin', 'text' => $i[7]]], 'icon_color' => 'global:doux', 'icon_size' => 15, 'text_color' => 'global:doux', 'gap' => 6]) : null,
                self::inline($i[5]),
                ! empty($i[6]) ? K::btn($t, $d['more'] ?? '→', $i[6], 'outline', ['size' => 'sm', 'align_self' => 'start']) : null,
            ], ['gap' => 10, 'padding' => ['t' => 20, 'r' => 22, 'b' => 24, 'l' => 22]]),
        ], $t->card(['padding' => self::ZERO, 'overflow' => 'hidden', 'gap' => 0])), $d['items']);

        return K::section($t, [
            self::title($d),
            K::grid($cards, $d['cols'] ?? 3),
            self::buttons($t, $d['buttons'] ?? [], 'center'),
        ], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Chiffres ou caractéristiques dans une carte qui chevauche le bas de la section précédente.
     * $d : items [[icône, valeur, libellé]], overlap (true par défaut), bg.
     */
    public static function facts(Theme $t, array $d): array
    {
        $overlap = $d['overlap'] ?? true;
        $items = array_map(fn ($i) => K::box([
            K::w('icon', ['icon' => 'lucide:'.$i[0], 'size' => 26, 'color' => 'global:primary', 'align' => 'left']),
            K::h($i[1], 'p', ['font_size' => 26, 'font_size_mobile' => 22, 'font_weight' => '800', 'line_height' => '1.15']),
            K::p($i[2], ['font_size' => 14, 'color' => 'global:doux']),
        ], ['gap' => 6, 'padding' => self::ZERO]), $d['items']);

        return K::section($t, [K::box([K::grid($items, count($items), ['gap' => 24, 'gap_mobile' => 22], '50%')], [
            'background_color' => '#ffffff', 'text_color' => 'global:texte', 'content_width' => 'boxed', 'max_width' => 1100, 'z_index' => 3,
            'padding' => ['t' => 32, 'r' => 36, 'b' => 32, 'l' => 36], 'padding_mobile' => ['t' => 24, 'r' => 20, 'b' => 24, 'l' => 20],
            'border_radius' => self::corners(max(8, $t->radius)), 'box_shadow' => ['x' => 0, 'y' => 24, 'blur' => 60, 'spread' => -24, 'color' => 'rgba(15,23,42,0.35)'],
        ] + ($overlap ? ['margin' => ['t' => -84, 'r' => 0, 'b' => 0, 'l' => 0], 'margin_mobile' => ['t' => -36, 'r' => 0, 'b' => 0, 'l' => 0]] : []))],
            self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 0, 'r' => 20, 'b' => 48, 'l' => 20], 'padding_tablet' => ['t' => 0, 'b' => 40], 'padding_mobile' => ['t' => 0, 'b' => 32]]);
    }

    /**
     * Fiche détaillée (un bien, un voyage, un espace) : mosaïque de photos, puis le descriptif à gauche
     * et une carte de contact collante à droite.
     * $d : photos (5 × [slot, icône, alt]), eyebrow, title, price, place, facts [[icône, texte]], html, features [texte…],
     * features_title, tabs [[titre, html]], contact [titre, texte, [nom, fonction, slot]?, boutons, champs du formulaire?, bouton du formulaire].
     */
    public static function detail(Theme $t, array $d): array
    {
        $p = $d['photos'];
        $small = fn (int $i) => self::tile($p[$i], '214px', '120px', null, $t, '46%');
        $c = $d['contact'];
        $person = ! empty($c['person']) ? K::w('team-member', ['name' => $c['person'][0], 'role' => $c['person'][1], 'image_shape' => 'circle', 'style' => 'plain', 'align' => 'left']
            + array_diff_key(K::photoFields($c['person'][2], 'user-round', $c['person'][0]), ['alt' => 1])) : null;
        $form = ! empty($c['fields']) ? K::w('form', [
            'form_name' => $c['form_name'] ?? null,
            'fields' => array_map(fn ($f) => array_filter(['type' => $f[0], 'label' => $f[1], 'name' => $f[2], 'required' => $f[3] ?? false, 'width' => (string) ($f[4] ?? '100'),
                'options' => isset($f[5]) ? implode("\n", (array) $f[5]) : null], fn ($v) => $v !== null && $v !== false), $c['fields']),
            'button_text' => $c['button'], 'button_color' => 'global:primary', 'button_align' => 'stretch', 'field_radius' => min(12, $t->radius),
        ]) : null;

        return K::section($t, [
            K::row([
                K::col([self::tile($p[0], '440px', '260px', null, $t)], '50%', ['padding' => self::ZERO]),
                K::box([$small(1), $small(2), $small(3), $small(4)], ['width' => '50%', 'direction' => 'row', 'direction_mobile' => 'row', 'wrap' => 'wrap', 'gap' => 10, 'padding' => self::ZERO]),
            ], ['gap' => 10, 'gap_mobile' => 10, 'align' => 'stretch']),
            K::row([
                K::col([
                    ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
                    K::h($d['title'], 'h1', ['font_size' => 42, 'font_size_tablet' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.12']),
                    ! empty($d['place']) ? K::w('icon-list', ['items' => [['icon' => 'lucide:map-pin', 'text' => $d['place']]], 'icon_color' => 'global:primary', 'icon_size' => 18, 'text_color' => 'global:doux']) : null,
                    ! empty($d['price']) ? K::h($d['price'], 'p', ['font_size' => 32, 'font_size_mobile' => 26, 'font_weight' => '800', 'color' => 'global:primary']) : null,
                    ! empty($d['facts']) ? K::box([self::inline($d['facts'])], ['padding' => ['t' => 16, 'r' => 0, 'b' => 16, 'l' => 0], 'border_style' => 'solid',
                        'border_width' => ['t' => 1, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => '#e2e8f0']) : null,
                    K::p($d['html'], ['font_size' => 17, 'line_height' => '1.75', 'color' => 'global:doux']),
                    ! empty($d['features']) ? K::h($d['features_title'] ?? '', 'h2', ['font_size' => 24, 'font_weight' => '800']) : null,
                    ! empty($d['features']) ? K::box([K::w('icon-list', ['items' => array_map(fn ($f) => ['icon' => 'lucide:check', 'text' => $f], $d['features']), 'icon_color' => 'global:primary', 'gap' => 10])],
                        ['padding' => self::ZERO]) : null,
                    ! empty($d['tabs']) ? K::w('tabs', ['items' => array_map(fn ($i) => ['title' => $i[0], 'html' => $i[1]], $d['tabs']), 'accent' => 'global:primary', 'style' => 'line']) : null,
                ], '62%', ['gap' => 18]),
                K::col([
                    K::h($c['title'], 'h2', ['font_size' => 22, 'font_weight' => '800']),
                    ! empty($c['text']) ? K::p($c['text'], ['font_size' => 15, 'color' => 'global:doux']) : null,
                    $person,
                    $form,
                    self::buttons($t, $c['buttons'] ?? []),
                ], '38%', $t->card(['gap' => 16, 'sticky' => 'top', 'sticky_offset' => 110, 'sticky_devices' => 'desktop', 'align_self' => 'start',
                    'padding' => ['t' => 28, 'r' => 26, 'b' => 28, 'l' => 26], 'padding_mobile' => ['t' => 24, 'r' => 20, 'b' => 24, 'l' => 20]])),
            ], ['gap' => 48, 'gap_tablet' => 28, 'align' => 'start']),
        ], ['gap' => 48, 'padding' => ['t' => 40, 'r' => 20, 'b' => 96, 'l' => 20], 'padding_mobile' => ['t' => 20, 'b' => 56]]);
    }

    /**
     * Points d'intérêt sur une photo (plan, façade, paysage) avec leur liste à côté.
     * $d : eyebrow, title, intro, photo, spots [[x %, y %, titre, texte]], side (titre de la liste), bg, reverse.
     */
    public static function hotspots(Theme $t, array $d): array
    {
        $dark = self::dark($d);
        $f = K::photoFields($d['photo'][0], $d['photo'][1], $d['photo'][2]);
        $image = K::col([K::w('hotspots', $f + ['spots' => array_map(fn ($s) => ['x' => $s[0], 'y' => $s[1], 'title' => $s[2], 'text' => $s[3]], $d['spots']),
            'dot_color' => 'global:accent', 'radius' => $t->radius])], '62%');
        $list = K::col([
            self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left', $dark),
            K::w('icon-list', ['items' => array_map(fn ($s, $n) => ['icon' => 'lucide:map-pin', 'text' => ($n + 1).'. '.$s[2]], $d['spots'], array_keys($d['spots'])),
                'icon_color' => $dark ? 'global:accent' : 'global:primary', 'gap' => 12, 'text_color' => $dark ? '#ffffff' : null]),
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], '38%', ['gap' => 22, 'justify' => 'center']);

        return K::section($t, [K::row(! empty($d['reverse']) ? [$list, $image] : [$image, $list], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    // ─── Rythme et mise en page ─────────────────────────────────────────

    /**
     * Bandes photo et texte bord à bord, en alternance (sans marges ni arrondis).
     * $d : items [[slot, icône, alt, sur-titre, titre, texte, bouton?, lien?]], tones (fond des textes, en alternance).
     */
    public static function strips(Theme $t, array $d): array
    {
        $tones = $d['tones'] ?? ['light', 'white'];
        $rows = [];
        foreach (array_values($d['items']) as $n => $i) {
            $tone = $tones[$n % count($tones)];
            $dark = in_array($tone, ['dark', 'primary'], true);
            $photo = K::col([], '50%', self::photoBg([$i[0], $i[1], $i[2]]) + ['min_height' => '560px', 'min_height_tablet' => '440px', 'min_height_mobile' => '280px']);
            $text = K::col([
                ! empty($i[3]) ? K::eyebrow($i[3], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
                K::h($i[4], 'h2', ['font_size' => 40, 'font_size_tablet' => 32, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.12']),
                K::p($i[5], ['font_size' => 17, 'line_height' => '1.75', 'color' => $dark ? 'rgba(255,255,255,0.82)' : 'global:doux']),
                ! empty($i[6]) ? self::buttons($t, [[$i[6], $i[7] ?? '/contact', $dark ? 'accent' : 'primary']], 'left', $dark) : null,
            ], '50%', self::bg($tone) + ['gap' => 18, 'justify' => 'center', 'padding' => ['t' => 72, 'r' => 72, 'b' => 72, 'l' => 72],
                'padding_tablet' => ['t' => 48, 'r' => 36, 'b' => 48, 'l' => 36], 'padding_mobile' => ['t' => 40, 'r' => 20, 'b' => 44, 'l' => 20]]);
            $rows[] = K::row($n % 2 ? [$text, $photo] : [$photo, $text], ['gap' => 0, 'gap_mobile' => 0, 'align' => 'stretch', 'direction_mobile' => $n % 2 ? 'column-reverse' : 'column']);
        }

        return K::section($t, [! empty($d['title']) ? K::box([self::title($d)], ['padding' => ['t' => 88, 'r' => 20, 'b' => 48, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 32]]) : null, ...$rows],
            ['content_width' => 'full', 'padding' => self::ZERO, 'padding_tablet' => self::ZERO, 'padding_mobile' => self::ZERO, 'gap' => 0, 'gap_mobile' => 0]);
    }

    /**
     * Grande photo et carte de texte qui la chevauche (composition asymétrique).
     * $d : photo, eyebrow, title, html, bullets, buttons, reverse, bg.
     */
    public static function overlap(Theme $t, array $d): array
    {
        $reverse = ! empty($d['reverse']);
        $photo = K::col([], '62%', self::photoBg($d['photo']) + ['min_height' => '580px', 'min_height_tablet' => '460px', 'min_height_mobile' => '280px', 'border_radius' => self::corners($t->radius * 2)]);
        $card = K::col([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
            K::h($d['title'], 'h2', ['font_size' => 36, 'font_size_tablet' => 30, 'font_size_mobile' => 26, 'font_weight' => '800', 'line_height' => '1.15']),
            K::p($d['html'], ['font_size' => 17, 'line_height' => '1.7', 'color' => 'global:doux']),
            ! empty($d['bullets']) ? K::w('icon-list', ['items' => array_map(fn ($b) => ['icon' => 'lucide:circle-check', 'text' => $b], $d['bullets']), 'icon_color' => 'global:primary', 'gap' => 12]) : null,
            self::buttons($t, $d['buttons'] ?? []),
        ], '44%', [
            'background_color' => '#ffffff', 'text_color' => 'global:texte', 'gap' => 18, 'z_index' => 2, 'justify' => 'center',
            'padding' => ['t' => 48, 'r' => 44, 'b' => 48, 'l' => 44], 'padding_mobile' => ['t' => 28, 'r' => 22, 'b' => 30, 'l' => 22],
            'border_radius' => self::corners(max(8, $t->radius)), 'box_shadow' => ['x' => 0, 'y' => 30, 'blur' => 70, 'spread' => -24, 'color' => 'rgba(15,23,42,0.35)'],
            'margin' => $reverse ? ['t' => 0, 'r' => -120, 'b' => 0, 'l' => 0] : ['t' => 0, 'r' => 0, 'b' => 0, 'l' => -120],
            'margin_tablet' => $reverse ? ['t' => 0, 'r' => -60, 'b' => 0, 'l' => 0] : ['t' => 0, 'r' => 0, 'b' => 0, 'l' => -60],
            'margin_mobile' => ['t' => -48, 'r' => 12, 'b' => 0, 'l' => 12],
        ]);

        return K::section($t, [K::row($reverse ? [$card, $photo] : [$photo, $card], ['gap' => 0, 'gap_mobile' => 0, 'align' => 'center', 'direction_mobile' => $reverse ? 'column-reverse' : 'column'])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Grille « bento » : tuiles de tailles différentes, photos et aplats mêlés.
     * $d : eyebrow, title, intro, rows [[tuile…]…] ; tuile : ['photo', largeur %, [slot, icône, alt], titre, texte]
     * | ['color', largeur %, icône, titre, texte, ton (primary | dark | accent | light)] | ['stat', largeur %, chiffre, libellé, ton].
     */
    public static function bento(Theme $t, array $d): array
    {
        $r = self::corners(max(10, $t->radius + 4));
        $tile = function (array $c) use ($t, $r) {
            // Largeur de base un peu réduite (l'espace entre tuiles), puis la tuile grandit pour remplir la rangée.
            $base = ['width' => ((int) $c[1] - 3).'%', 'width_tablet' => ((int) $c[1]) < 50 ? '46%' : '100%', 'width_mobile' => '100%', 'grow' => true, 'border_radius' => $r, 'overflow' => 'hidden',
                'min_height' => '280px', 'min_height_mobile' => '200px', 'padding' => ['t' => 28, 'r' => 28, 'b' => 28, 'l' => 28], 'padding_mobile' => ['t' => 22, 'r' => 20, 'b' => 22, 'l' => 20], 'gap' => 10];
            if ($c[0] === 'photo') {
                return K::box([
                    K::h($c[3], 'h3', ['font_size' => 26, 'font_size_mobile' => 22, 'font_weight' => '800', 'color' => '#ffffff']),
                    ! empty($c[4]) ? K::p($c[4], ['color' => 'rgba(255,255,255,0.85)', 'font_size' => 16]) : null,
                ], self::photoBg($c[2]) + ['overlay_color' => 'global:secondary', 'overlay_opacity' => 45, 'justify' => 'end', 'hover_effect' => 'lift', 'transition' => 300] + $base);
            }
            $tone = $c[0] === 'stat' ? ($c[4] ?? 'primary') : ($c[5] ?? 'light');
            $dark = in_array($tone, ['primary', 'dark'], true);
            $bg = match ($tone) {
                'primary' => ['background_color' => 'global:primary', 'text_color' => '#ffffff'],
                'dark' => ['background_color' => 'global:secondary', 'text_color' => '#ffffff'],
                'accent' => ['background_color' => 'global:accent', 'text_color' => 'global:secondary'],
                default => ['background_color' => 'global:clair'],
            };
            if ($c[0] === 'stat') {
                return K::box([
                    K::h($c[2], 'p', ['font_size' => 64, 'font_size_tablet' => 52, 'font_size_mobile' => 40, 'font_weight' => '900', 'line_height' => '1', 'font_family' => 'global:heading']),
                    K::p($c[3], ['font_size' => 17, 'color' => $dark ? 'rgba(255,255,255,0.85)' : null]),
                ], $bg + ['justify' => 'end'] + $base);
            }

            return K::box([
                K::w('icon', ['icon' => 'lucide:'.$c[2], 'size' => 30, 'color' => $dark ? 'global:accent' : 'global:primary', 'align' => 'left']),
                K::h($c[3], 'h3', ['font_size' => 24, 'font_size_mobile' => 21, 'font_weight' => '800']),
                K::p($c[4], ['font_size' => 16, 'line_height' => '1.6', 'color' => $dark ? 'rgba(255,255,255,0.85)' : ($tone === 'accent' ? null : 'global:doux')]),
            ], $bg + ['justify' => 'end'] + $base);
        };
        $rows = array_map(fn ($row) => K::box(array_map($tile, $row), ['direction' => 'row', 'direction_mobile' => 'column', 'wrap' => 'wrap', 'gap' => 16, 'padding' => self::ZERO, 'align' => 'stretch']), $d['rows']);

        return K::section($t, [self::title($d), K::box($rows, ['gap' => 16, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Liste éditoriale numérotée (01, 02…) en lignes séparées par des filets : items [[titre, texte]].
     * $d : eyebrow, title, intro, items, bg, side (titre à gauche, liste à droite).
     */
    public static function numbered(Theme $t, array $d): array
    {
        $dark = self::dark($d);
        $rows = [];
        foreach (array_values($d['items']) as $n => $i) {
            $rows[] = K::box([
                K::h(str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT), 'p', ['width' => '90px', 'font_size' => 44, 'font_size_mobile' => 32, 'font_weight' => '300', 'line_height' => '1', 'font_family' => 'global:heading', 'color' => $dark ? 'global:accent' : 'global:primary']),
                K::h($i[0], 'h3', ['width' => '34%', 'width_mobile' => '100%', 'font_size' => 24, 'font_size_mobile' => 21, 'font_weight' => '700', 'line_height' => '1.25']),
                K::p($i[1], ['grow' => true, 'width' => '40%', 'width_mobile' => '100%', 'font_size' => 17, 'line_height' => '1.65', 'color' => $dark ? 'rgba(255,255,255,0.8)' : 'global:doux']),
            ], ['direction' => 'row', 'direction_mobile' => 'column', 'gap' => 32, 'gap_mobile' => 8, 'align' => 'start', 'padding' => ['t' => 28, 'r' => 0, 'b' => 28, 'l' => 0],
                'border_style' => 'solid', 'border_width' => ['t' => $n ? 0 : 1, 'r' => 0, 'b' => 1, 'l' => 0], 'border_color' => $dark ? 'rgba(255,255,255,0.2)' : '#d6d3d1']);
        }

        return K::section($t, [self::title($d, $d['align'] ?? 'left', $dark), K::box($rows, ['gap' => 0, 'padding' => self::ZERO, 'content_width' => 'boxed', 'max_width' => 1140])], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Grande déclaration éditoriale, alignée à gauche, police des titres (manifeste, promesse).
     * $d : eyebrow, text, source, buttons, bg.
     */
    public static function statement(Theme $t, array $d): array
    {
        $dark = self::dark($d);

        return K::section($t, [K::box([
            ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => $dark ? 'global:accent' : 'global:primary']) : null,
            K::h($d['text'], 'p', ['font_size' => 46, 'font_size_tablet' => 36, 'font_size_mobile' => 26, 'font_weight' => '500', 'line_height' => '1.25', 'font_family' => 'global:heading', 'letter_spacing' => '-0.01em']),
            ! empty($d['source']) ? K::p($d['source'], ['font_size' => 16, 'color' => $dark ? 'rgba(255,255,255,0.75)' : 'global:doux']) : null,
            self::buttons($t, $d['buttons'] ?? [], 'left', $dark),
        ], ['gap' => 22, 'content_width' => 'boxed', 'max_width' => 1080, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white') + ['padding' => ['t' => 120, 'r' => 20, 'b' => 120, 'l' => 20], 'padding_mobile' => ['t' => 64, 'b' => 64]]);
    }

    // ─── Widgets mis en scène ───────────────────────────────────────────

    /** Onglets (programme par jour, types de logements, saisons) : items [[titre, html]], photo facultative à côté. */
    public static function tabs(Theme $t, array $d): array
    {
        $tabs = K::w('tabs', ['items' => array_map(fn ($i) => ['title' => $i[0], 'html' => $i[1]], $d['items']), 'accent' => 'global:primary', 'style' => $d['style'] ?? 'pills']);
        if (! empty($d['photo'])) {
            return K::section($t, [K::row([
                K::col([self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'), $tabs], '58%', ['gap' => 24]),
                K::col([], '42%', self::photoBg($d['photo']) + ['min_height' => '520px', 'min_height_mobile' => '260px', 'border_radius' => self::corners($t->radius * 2)]),
            ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'stretch', 'direction_mobile' => 'column-reverse'])], self::bg($d['bg'] ?? 'white'));
        }

        return K::section($t, [self::title($d), K::box([$tabs], ['content_width' => 'boxed', 'max_width' => 980, 'padding' => self::ZERO])], self::bg($d['bg'] ?? 'white'));
    }

    /** Tableau HTML pour un onglet : [[cellule…]…], la première ligne sert d'en-tête. */
    public static function tableHtml(array $rows): string
    {
        $head = array_shift($rows);
        $html = '<table><thead><tr>'.implode('', array_map(fn ($c) => '<th>'.e($c).'</th>', $head)).'</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>'.implode('', array_map(fn ($c) => '<td>'.e($c).'</td>', $row)).'</tr>';
        }

        return $html.'</tbody></table>';
    }

    /** Liste HTML pour un onglet : un paragraphe d'introduction facultatif, puis les puces ([gras, texte] ou texte). */
    public static function listHtml(?string $intro, array $items): string
    {
        return ($intro ? '<p>'.e($intro).'</p>' : '').'<ul>'.implode('', array_map(fn ($i) => '<li>'.(is_array($i) ? '<strong>'.e($i[0]).'</strong> — '.e($i[1]) : e($i)).'</li>', $items)).'</ul>';
    }

    /**
     * Cartes à retourner au survol : items [[icône, titre recto, texte recto, titre verso, texte verso, bouton?, lien?]].
     */
    public static function flip(Theme $t, array $d): array
    {
        $cards = array_map(fn ($i) => K::w('flip-box', array_filter([
            'icon' => 'lucide:'.$i[0], 'front_title' => $i[1], 'front_text' => $i[2], 'back_title' => $i[3], 'back_text' => $i[4],
            'button_text' => $i[5] ?? null, 'button_url' => $i[6] ?? null, 'direction' => 'horizontal', 'height' => 320, 'height_mobile' => 280, 'radius' => $t->radius,
            'front_bg' => 'global:clair', 'front_color' => 'global:texte', 'back_bg' => 'global:primary', 'back_color' => '#ffffff',
        ])), $d['items']);

        return K::section($t, [self::title($d), K::grid($cards, $d['cols'] ?? min(4, count($cards)))], self::bg($d['bg'] ?? 'white'));
    }

    /**
     * Carte des tarifs façon menu, en colonnes : groups [[titre, [[intitulé, prix, description, étiquette?]…]]].
     */
    public static function priceList(Theme $t, array $d): array
    {
        $cols = array_map(fn ($g) => K::box([
            K::h($g[0], 'h3', ['font_size' => 24, 'font_weight' => '800']),
            K::w('price-list', ['items' => array_map(fn ($i) => array_filter(['title' => $i[0], 'price' => $i[1], 'description' => $i[2] ?? null, 'badge' => $i[3] ?? null]), $g[1]),
                'leader' => true, 'gap' => 20, 'price_color' => 'global:primary', 'text_color' => 'global:doux']),
        ], $t->card(['gap' => 18])), $d['groups']);

        return K::section($t, [self::title($d), K::grid($cols, min(2, count($cols)))], self::bg($d['bg'] ?? 'light'));
    }

    /** Horaires (widget dédié) et informations pratiques à côté d'une photo : hours [[jour, horaires, mis en avant?]], items [[icône, texte]]. */
    public static function hours(Theme $t, array $d): array
    {
        return K::section($t, [K::row([
            K::col([], '45%', self::photoBg($d['photo']) + ['min_height' => '460px', 'min_height_mobile' => '240px', 'border_radius' => self::corners($t->radius * 2)]),
            K::col([
                self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'),
                K::w('business-hours', ['items' => array_map(fn ($h) => ['day' => $h[0], 'hours' => $h[1], 'highlight' => $h[2] ?? false], $d['hours']), 'divider' => true, 'hours_color' => 'global:doux', 'highlight_color' => 'global:primary']),
                ! empty($d['items']) ? K::w('icon-list', ['items' => array_map(fn ($i) => array_filter(['icon' => 'lucide:'.$i[0], 'text' => $i[1], 'url' => $i[2] ?? null]), $d['items']), 'icon_color' => 'global:primary', 'gap' => 12]) : null,
                self::buttons($t, $d['buttons'] ?? []),
            ], '55%', ['gap' => 22, 'justify' => 'center']),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'stretch'])], self::bg($d['bg'] ?? 'white'));
    }

    /** Avant / après (terrain et réalisation, friche et verger) à côté d'un texte : before, after ([slot, icône, alt]), labels, eyebrow, title, html. */
    public static function beforeAfter(Theme $t, array $d): array
    {
        $b = K::photoFields($d['before'][0], $d['before'][1], $d['before'][2]);
        $a = K::photoFields($d['after'][0], $d['after'][1], $d['after'][2]);

        return K::section($t, [K::row([
            K::col([K::w('before-after', ['before_url' => $b['url'], 'before_media_id' => $b['media_id'], 'after_url' => $a['url'], 'after_media_id' => $a['media_id'],
                'before_label' => $d['labels'][0], 'after_label' => $d['labels'][1], 'alt' => $d['after'][2], 'start' => 50, 'radius' => $t->radius, 'handle_color' => 'global:accent'])], '58%'),
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow']) : null,
                K::h($d['title'], 'h2', ['font_size' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
                K::p($d['html'], ['font_size' => 17, 'line_height' => '1.7', 'color' => 'global:doux']),
                self::buttons($t, $d['buttons'] ?? []),
            ], '42%', ['gap' => 18, 'justify' => 'center']),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    /** Avis en carrousel, avec une note globale : items [[texte, nom, fonction, note]], score (« 4,9 / 5 · 320 avis »). */
    public static function reviews(Theme $t, array $d): array
    {
        $dark = self::dark($d, 'light');

        return K::section($t, [
            self::title($d, 'center', $dark),
            ! empty($d['score']) ? K::w('star-rating', ['rating' => 5, 'text' => $d['score'], 'align' => 'center', 'size' => 22, 'color' => 'global:accent', 'text_color' => $dark ? '#ffffff' : 'global:doux']) : null,
            K::w('testimonial-carousel', ['items' => array_map(fn ($i) => ['text' => $i[0], 'name' => $i[1], 'role' => $i[2], 'rating' => $i[3] ?? 5], $d['items']),
                'per_view' => 3, 'per_view_tablet' => 2, 'per_view_mobile' => 1, 'gap' => 24, 'autoplay' => true, 'interval' => 7, 'arrows' => true, 'dots' => true,
                'accent' => 'global:accent', 'card_bg' => '#ffffff']),
        ], self::bg($d['bg'] ?? 'light') + ['gap' => 28]);
    }

    /** Carrousel de cartes photo (destinations, cuvées, espaces) : items [[slot, icône, alt, titre, texte, lien?]], per_view. */
    public static function carousel(Theme $t, array $d): array
    {
        $dark = self::dark($d);

        return K::section($t, [
            self::title($d, $d['align'] ?? 'center', $dark),
            K::w('carousel', ['items' => array_map(fn ($i) => array_filter(['url' => K::photoUrl($i[0], $i[1], $i[2]), 'media_id' => K::photoFields($i[0], $i[1], $i[2])['media_id'], 'title' => $i[3], 'text' => $i[4] ?? null, 'link' => $i[5] ?? null]), $d['items']),
                'per_view' => $d['per_view'] ?? 3, 'per_view_tablet' => 2, 'per_view_mobile' => 1, 'gap' => 20, 'ratio' => $d['ratio'] ?? '3:4', 'card' => false,
                'autoplay' => false, 'arrows' => true, 'dots' => true, 'radius' => $t->radius, 'title_color' => $dark ? '#ffffff' : null]),
        ], self::bg($d['bg'] ?? 'white'));
    }

    /** Carte (adresse réelle ou zone) et points d'accès ou étapes à côté : address, zoom, items [[icône, titre, texte]]. */
    public static function map(Theme $t, array $d): array
    {
        $items = array_map(fn ($i) => K::w('icon-box', ['icon' => 'lucide:'.$i[0], 'title' => $i[1], 'text' => '<p>'.e($i[2]).'</p>', 'position' => 'left', 'align' => 'left',
            'icon_shape' => 'rounded', 'icon_size' => 20, 'icon_box' => 12, 'icon_color' => '#ffffff', 'icon_bg_color' => 'global:primary', 'title_size' => 18, 'text_color' => 'global:doux']), $d['items']);

        return K::section($t, [K::row([
            K::col([self::title(['eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'], 'intro' => $d['intro'] ?? null], 'left'), ...$items], '40%', ['gap' => 20]),
            K::col([K::w('map', ['address' => $d['address'], 'zoom' => $d['zoom'] ?? 11, 'height' => 520, 'height_mobile' => 320, 'radius' => $t->radius * 2, 'grayscale' => $d['grayscale'] ?? false])], '60%'),
        ], ['gap' => 56, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($d['bg'] ?? 'white'));
    }

    /** Compte à rebours en bandeau (ouverture de la billetterie, lancement des ventes) : title, text, date, labels, buttons. */
    public static function countdown(Theme $t, array $d): array
    {
        [$days, $hours, $minutes, $seconds] = $d['labels'];

        return K::section($t, [K::row([
            K::col([
                ! empty($d['eyebrow']) ? K::eyebrow($d['eyebrow'], ['color' => 'global:accent']) : null,
                K::h($d['title'], 'h2', ['font_size' => 36, 'font_size_mobile' => 28, 'font_weight' => '800', 'line_height' => '1.15']),
                ! empty($d['text']) ? K::p($d['text'], ['font_size' => 17, 'color' => 'rgba(255,255,255,0.82)']) : null,
                self::buttons($t, $d['buttons'] ?? [], 'left', true),
            ], '50%', ['gap' => 16, 'justify' => 'center']),
            K::col([K::w('countdown', ['date' => $d['date'], 'days_label' => $days, 'hours_label' => $hours, 'minutes_label' => $minutes, 'seconds_label' => $seconds,
                'expired_text' => $d['expired'] ?? null, 'number_color' => '#ffffff', 'label_color' => 'rgba(255,255,255,0.75)', 'box_color' => 'rgba(255,255,255,0.1)', 'align' => 'center'])], '50%', ['justify' => 'center']),
        ], ['gap' => 48, 'gap_tablet' => 32, 'align' => 'center'])], self::bg($d['bg'] ?? 'dark') + ['padding' => ['t' => 72, 'r' => 20, 'b' => 72, 'l' => 20], 'padding_mobile' => ['t' => 48, 'b' => 48]]);
    }

    /** Date d'exemple d'un compte à rebours : dans $days jours à partir de la construction du modèle. */
    public static function soon(int $days, string $time = '10:00'): string
    {
        return now()->startOfDay()->addDays($days)->format('Y-m-d').'T'.$time;
    }
}
