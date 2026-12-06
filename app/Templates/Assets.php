<?php

namespace App\Templates;

use RuntimeException;

/**
 * Fichiers d'exemple des modèles autres que des photos, fabriqués à la construction du
 * catalogue (rien n'est téléchargé) : extraits musicaux de démonstration (WAV), animations
 * Lottie (JSON) aux couleurs du thème et documents PDF d'une page (CV, statuts, rapport…).
 * Comme les illustrations d'attente, ils sont faits pour être remplacés par ceux du client.
 *
 * Kit::file('{pack}-…', 'wav', alt, ['audio', 'groove']) les déclare dans un pack.
 */
final class Assets
{
    public static function make(array $spec, Theme $theme): string
    {
        return match ($spec[0] ?? null) {
            'audio' => self::wav((string) ($spec[1] ?? 'groove')),
            'lottie' => self::lottie((string) ($spec[1] ?? 'pulse'), $theme),
            'pdf' => self::pdf((string) ($spec[1] ?? ''), (array) ($spec[2] ?? []), $theme),
            default => throw new RuntimeException('Fichier d’exemple inconnu : '.json_encode($spec)),
        };
    }

    // ─── Son ────────────────────────────────────────────────────────────

    /** Les morceaux : tempo, tonalité (fréquence de la fondamentale), suite d'accords (degrés), motif. */
    private const TRACKS = [
        'groove' => ['bpm' => 104, 'root' => 220.0, 'chords' => [0, 7, 9, 5], 'pattern' => [0, 2, 1, 2, 0, 2, 1, 3]],
        'ballade' => ['bpm' => 76, 'root' => 196.0, 'chords' => [9, 5, 0, 7], 'pattern' => [0, 1, 2, 1, 3, 2, 1, 2]],
        'soleil' => ['bpm' => 124, 'root' => 246.94, 'chords' => [0, 5, 7, 5], 'pattern' => [0, 1, 2, 3, 2, 1, 2, 3]],
    ];

    /** Extrait de 12 secondes (22 050 Hz, mono, 16 bits) : arpèges doux sur une basse, fondu au début et à la fin. */
    public static function wav(string $kind): string
    {
        $track = self::TRACKS[$kind] ?? self::TRACKS['groove'];
        $rate = 22050;
        $seconds = 12;
        $total = $rate * $seconds;
        $beat = 60 / $track['bpm'] / 2; // croches
        $major = [0, 4, 7, 12];
        $minor = [0, 3, 7, 12];
        $samples = array_fill(0, $total, 0.0);

        // Une note : sinus et deux harmoniques, attaque courte et extinction exponentielle.
        $note = function (float $freq, float $start, float $length, float $volume, float $decay) use (&$samples, $rate, $total) {
            $from = (int) ($start * $rate);
            $to = min($total, $from + (int) ($length * $rate));
            for ($i = $from; $i < $to; $i++) {
                $t = ($i - $from) / $rate;
                $env = min(1, $t / 0.008) * exp(-$t * $decay);
                $w = 2 * M_PI * $freq * $t;
                $samples[$i] += $volume * $env * (sin($w) + 0.35 * sin(2 * $w) + 0.12 * sin(3 * $w));
            }
        };

        $time = 0.0;
        $step = 0;
        while ($time < $seconds) {
            $chord = $track['chords'][intdiv($step, 8) % count($track['chords'])];
            $intervals = in_array($chord, [9, 2, 4], true) ? $minor : $major;
            $base = $track['root'] * 2 ** ($chord / 12);
            if ($step % 8 === 0) {
                $note($base / 2, $time, $beat * 8, 0.30, 0.9); // basse
            }
            $note($base * 2 ** ($intervals[$track['pattern'][$step % 8]] / 12), $time, $beat * 3, 0.20, 3.2);
            if ($step % 4 === 2) {
                $note(4200, $time, 0.05, 0.015, 60); // léger charleston
            }
            $time += $beat;
            $step++;
        }

        $peak = max(array_map('abs', $samples)) ?: 1;
        $pcm = '';
        foreach ($samples as $i => $v) {
            $fade = min(1, $i / ($rate * 0.6), ($total - $i) / ($rate * 1.5));
            $pcm .= pack('v', (int) round($v / $peak * 0.8 * $fade * 32767) & 0xFFFF);
        }

        return 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16)
            .'data'.pack('V', strlen($pcm)).$pcm;
    }

    // ─── Animations Lottie ──────────────────────────────────────────────

    /** Animation en boucle (2 à 4 s) aux couleurs du thème : equalizer, pulse ou orbit. */
    public static function lottie(string $kind, Theme $theme): string
    {
        $c = fn (string $hex) => array_map(fn ($x) => round(hexdec($x) / 255, 3), str_split(ltrim($hex, '#'), 2)) + [3 => 1];
        $primary = $c($theme->colors['primary']);
        $accent = $c($theme->colors['accent']);
        $dark = $c($theme->colors['secondary']);

        [$w, $h, $op, $layers] = match ($kind) {
            'equalizer' => self::equalizer($primary, $accent),
            'orbit' => self::orbit($primary, $accent, $dark),
            default => self::pulse($primary, $accent),
        };

        return json_encode([
            'v' => '5.7.4', 'fr' => 30, 'ip' => 0, 'op' => $op, 'w' => $w, 'h' => $h, 'nm' => $kind, 'ddd' => 0, 'assets' => [],
            'layers' => array_map(fn ($layer, $i) => $layer + ['ddd' => 0, 'ind' => $i + 1, 'ty' => 4, 'sr' => 1, 'ao' => 0, 'ip' => 0, 'op' => $op, 'st' => 0, 'bm' => 0], $layers, array_keys($layers)),
        ], JSON_UNESCAPED_SLASHES);
    }

    private static function v(mixed $value): array
    {
        return ['a' => 0, 'k' => $value];
    }

    /** Valeur animée : $keys = [[image, valeur], …], adoucie à chaque étape. */
    private static function anim(array $keys): array
    {
        // Deux étapes à la même image : la seconde l'emporte.
        $keys = array_values(array_column(array_map(fn ($k) => [$k[0], $k], $keys), 1, 0));
        $frames = [];
        foreach ($keys as $i => [$t, $value]) {
            $value = (array) $value;
            $n = count($value);
            $frames[] = ['t' => $t, 's' => $value] + ($i < count($keys) - 1 ? [
                'i' => ['x' => array_fill(0, $n, 0.45), 'y' => array_fill(0, $n, 1)],
                'o' => ['x' => array_fill(0, $n, 0.55), 'y' => array_fill(0, $n, 0)],
            ] : []);
        }

        return ['a' => 1, 'k' => $frames];
    }

    private static function transform(array $ks): array
    {
        return $ks + ['o' => self::v(100), 'r' => self::v(0), 'p' => self::v([0, 0, 0]), 'a' => self::v([0, 0, 0]), 's' => self::v([100, 100, 100])];
    }

    /** Groupe de formes : la forme, son remplissage ou son contour, sa transformation. */
    private static function group(array $shape, array $paint): array
    {
        return ['ty' => 'gr', 'nm' => 'g', 'it' => [$shape, $paint, [
            'ty' => 'tr', 'nm' => 't', 'p' => self::v([0, 0]), 'a' => self::v([0, 0]), 's' => self::v([100, 100]), 'r' => self::v(0), 'o' => self::v(100), 'sk' => self::v(0), 'sa' => self::v(0),
        ]]];
    }

    private static function fill(array $color): array
    {
        return ['ty' => 'fl', 'nm' => 'f', 'c' => self::v($color), 'o' => self::v(100), 'r' => 1, 'bm' => 0];
    }

    private static function stroke(array $color, int $width): array
    {
        return ['ty' => 'st', 'nm' => 's', 'c' => self::v($color), 'o' => self::v(100), 'w' => self::v($width), 'lc' => 2, 'lj' => 2, 'bm' => 0];
    }

    private static function ellipse(int $size): array
    {
        return ['ty' => 'el', 'nm' => 'e', 'd' => 1, 's' => self::v([$size, $size]), 'p' => self::v([0, 0])];
    }

    /** Barres d'un égaliseur qui montent et descendent, décalées. */
    private static function equalizer(array $primary, array $accent): array
    {
        $layers = [];
        $heights = [[35, 100, 55, 85, 35], [70, 40, 100, 50, 70], [100, 60, 80, 30, 100], [50, 90, 40, 100, 50], [80, 45, 95, 60, 80], [40, 75, 50, 90, 40], [65, 100, 35, 70, 65]];
        foreach ($heights as $i => $steps) {
            $keys = array_map(fn ($v, $k) => [$k * 15, [100, $v, 100]], $steps, array_keys($steps));
            $layers[] = [
                'nm' => 'barre '.($i + 1),
                'ks' => self::transform(['p' => self::v([80 + $i * 40, 250, 0]), 's' => self::anim($keys)]),
                'shapes' => [self::group(
                    ['ty' => 'rc', 'nm' => 'r', 'd' => 1, 's' => self::v([26, 200]), 'p' => self::v([0, -100]), 'r' => self::v(13)],
                    self::fill($i % 2 ? $accent : $primary),
                )],
            ];
        }

        return [400, 280, 60, $layers];
    }

    /** Ondes qui s'élargissent depuis un point central (signal, appel, rassemblement). */
    private static function pulse(array $primary, array $accent): array
    {
        $layers = [];
        foreach ([0, 30, 60] as $i => $start) {
            $layers[] = [
                'nm' => 'onde '.($i + 1),
                'ks' => self::transform([
                    'p' => self::v([200, 200, 0]),
                    's' => self::anim([[0, [30, 30, 100]], [$start, [30, 30, 100]], [$start + 60, [100, 100, 100]], [120, [100, 100, 100]]]),
                    'o' => self::anim([[0, [0]], [$start, [0]], [$start + 4, [90]], [$start + 60, [0]], [120, [0]]]),
                ]),
                'shapes' => [self::group(self::ellipse(340), self::stroke($i === 1 ? $accent : $primary, 8))],
            ];
        }
        $layers[] = [
            'nm' => 'centre',
            'ks' => self::transform(['p' => self::v([200, 200, 0]), 's' => self::anim([[0, [100, 100, 100]], [30, [112, 112, 100]], [60, [100, 100, 100]], [90, [112, 112, 100]], [120, [100, 100, 100]]])]),
            'shapes' => [self::group(self::ellipse(110), self::fill($primary))],
        ];
        $layers[] = [
            'nm' => 'point',
            'ks' => self::transform(['p' => self::v([200, 200, 0])]),
            'shapes' => [self::group(self::ellipse(38), self::fill($accent))],
        ];

        // Le dernier calque se dessine dessous : le point au-dessus du centre, puis les ondes.
        return [400, 400, 120, array_reverse($layers)];
    }

    /** Satellites qui tournent autour d'un noyau (application, réseau, communauté). */
    private static function orbit(array $primary, array $accent, array $dark): array
    {
        $layers = [];
        foreach ([[150, 0, 1, $accent, 34], [105, 120, -1, $primary, 26], [175, 240, 1, $accent, 20]] as $i => [$radius, $phase, $sense, $color, $size]) {
            $layers[] = [
                'nm' => 'satellite '.($i + 1),
                'ks' => self::transform([
                    'p' => self::v([200, 200, 0]),
                    'r' => ['a' => 1, 'k' => [['t' => 0, 's' => [$phase], 'i' => ['x' => [1], 'y' => [1]], 'o' => ['x' => [0], 'y' => [0]]], ['t' => 120, 's' => [$phase + 360 * $sense]]]],
                ]),
                'shapes' => [
                    ['ty' => 'gr', 'nm' => 'g', 'it' => [self::ellipse($size), self::fill($color), [
                        'ty' => 'tr', 'nm' => 't', 'p' => self::v([$radius, 0]), 'a' => self::v([0, 0]), 's' => self::v([100, 100]), 'r' => self::v(0), 'o' => self::v(100), 'sk' => self::v(0), 'sa' => self::v(0),
                    ]]],
                    self::group(self::ellipse($radius * 2), ['ty' => 'st', 'nm' => 's', 'c' => self::v($dark), 'o' => self::v(14), 'w' => self::v(2), 'lc' => 2, 'lj' => 2, 'bm' => 0]),
                ],
            ];
        }
        $layers[] = [
            'nm' => 'noyau',
            'ks' => self::transform(['p' => self::v([200, 200, 0]), 's' => self::anim([[0, [100, 100, 100]], [60, [108, 108, 100]], [120, [100, 100, 100]]])]),
            'shapes' => [self::group(self::ellipse(120), self::fill($primary))],
        ];

        return [400, 400, 120, array_reverse($layers)];
    }

    // ─── Documents PDF ──────────────────────────────────────────────────

    /**
     * Document PDF d'une page A4 : bandeau de couleur et titre, puis lignes de texte.
     * $lines : [['h', 'Intertitre'], ['p', 'Paragraphe'], ['li', 'Point de liste'], …] (ou chaînes = paragraphes).
     */
    public static function pdf(string $title, array $lines, Theme $theme): string
    {
        $text = fn (string $s) => '('.strtr((string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8'), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']).')';
        $rgb = fn (string $hex) => implode(' ', array_map(fn ($x) => round(hexdec($x) / 255, 3), str_split(ltrim($hex, '#'), 2)));

        $ops = ['q '.$rgb($theme->colors['primary']).' rg 0 752 595 90 re f Q'];
        $ops[] = 'BT /F2 22 Tf 1 1 1 rg 56 788 Td '.$text($title).' Tj ET';
        $y = 712;
        foreach ($lines as $line) {
            [$kind, $content] = is_array($line) ? $line : ['p', $line];
            [$font, $size, $indent, $before] = match ($kind) {
                'h' => ['F2', 13, 0, 14],
                'li' => ['F1', 10.5, 14, 2],
                default => ['F1', 10.5, 0, 6],
            };
            $y -= $before;
            if ($kind === 'h') {
                $ops[] = 'q '.$rgb($theme->colors['primary']).' rg 56 '.($y - 4).' 28 2 re f Q';
                $y -= 6;
            }
            $width = (int) floor((483 - $indent) / ($size * 0.5));
            foreach (explode("\n", wordwrap($content, $width, "\n", true)) as $n => $part) {
                if ($y < 60) {
                    break 2;
                }
                $color = $kind === 'h' ? $rgb($theme->colors['secondary']) : '0.2 0.25 0.33';
                if ($kind === 'li' && $n === 0) {
                    $ops[] = 'BT /F1 '.$size.' Tf '.$color.' rg 56 '.$y.' Td '.$text('•').' Tj ET';
                }
                $ops[] = 'BT /'.$font.' '.$size.' Tf '.$color.' rg '.(56 + $indent).' '.$y.' Td '.$text($part).' Tj ET';
                $y -= (int) round($size * 1.45);
            }
        }
        $stream = implode("\n", $ops);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Title '.$text($title).' /Producer (GeniusPress) >>',
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n".'0000000000 65535 f '."\n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        return $pdf.'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R /Info 7 0 R >>'."\n".'startxref'."\n".$xref."\n".'%%EOF'."\n";
    }
}
