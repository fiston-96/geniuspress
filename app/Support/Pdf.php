<?php

namespace App\Support;

/**
 * Petit générateur de PDF sans dépendance : pages A4, texte Helvetica (normal et gras), traits et
 * rectangles. Suffit aux documents d'une ou deux pages (factures, reçus). Unités : points, origine
 * en haut à gauche. Les polices standard ne couvrent que l'alphabet latin : le reste est translittéré.
 */
final class Pdf
{
    public const WIDTH = 595.28;

    public const HEIGHT = 841.89;

    /** Largeurs des caractères 32 à 255 (Windows-1252), en millièmes de la taille. */
    private const WIDTHS = [
        'F1' => '278 278 355 556 556 889 667 191 333 333 389 584 278 333 278 278 556 556 556 556 556 556 556 556 556 556 278 278 584 584 584 556 1015 667 667 722 722 667 611 778 722 278 500 667 556 833 722 778 667 778 722 667 611 722 667 944 667 667 611 278 278 278 469 556 333 556 556 500 556 556 278 556 556 222 222 500 222 833 556 556 556 556 333 500 278 556 500 722 500 500 500 334 260 334 584 0 556 350 222 556 333 1000 556 556 333 1000 667 333 1000 350 611 350 350 222 222 333 333 350 556 1000 333 1000 500 333 944 350 500 667 278 333 556 556 556 556 260 556 333 737 370 556 584 333 737 333 400 584 333 333 333 556 537 278 333 333 365 556 834 834 834 611 667 667 667 667 667 667 1000 722 667 667 667 667 278 278 278 278 722 722 778 778 778 778 778 584 778 722 722 722 722 667 667 611 556 556 556 556 556 556 889 500 556 556 556 556 278 278 278 278 556 556 556 556 556 556 556 584 611 556 556 556 556 500 556 500',
        'F2' => '278 333 474 556 556 889 722 238 333 333 389 584 278 333 278 278 556 556 556 556 556 556 556 556 556 556 333 333 584 584 584 611 975 722 722 722 722 667 611 778 722 278 556 722 611 833 722 778 667 778 722 667 611 722 667 944 667 667 611 333 278 333 584 556 333 556 611 556 611 556 333 611 611 278 278 556 278 889 611 611 611 611 389 556 333 611 556 778 556 556 500 389 280 389 584 0 556 350 278 556 500 1000 556 556 333 1000 667 333 1000 350 611 350 350 278 278 500 500 350 556 1000 333 1000 556 333 944 350 500 667 278 333 556 556 556 556 280 556 333 737 370 556 584 333 737 333 400 584 333 333 333 611 556 278 333 333 365 556 834 834 834 611 722 722 722 722 722 722 1000 722 667 667 667 667 278 278 278 278 722 722 778 778 778 778 778 584 778 722 722 722 722 667 667 611 556 556 556 556 556 556 889 556 556 556 556 556 278 278 278 278 611 611 611 611 611 611 611 584 611 611 611 611 611 556 611 556',
    ];

    /** @var array<string, array<int, int>> */
    private static array $widths = [];

    /** @var list<string> contenu de chaque page */
    private array $pages = [''];

    public function __construct(private string $title = '') {}

    public function addPage(): void
    {
        $this->pages[] = '';
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    /** Texte dont $y est la ligne de base. $align : left, right (x = bord droit) ou center. */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, string $color = '#111827', string $align = 'left'): void
    {
        $encoded = self::encode($text);
        if ($encoded === '') {
            return;
        }
        $width = self::measure($encoded, $size, $bold);
        $x -= match ($align) { 'right' => $width, 'center' => $width / 2, default => 0 };
        $this->add(sprintf("BT %s rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", self::rgb($color), $bold ? 'F2' : 'F1', $size, $x, self::HEIGHT - $y, strtr($encoded, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' '])));
    }

    /** Texte coupé à la largeur donnée ; renvoie la ligne de base de la ligne suivante. */
    public function paragraph(float $x, float $y, float $width, string $text, float $size = 10, bool $bold = false, string $color = '#111827', float $leading = 1.4): float
    {
        foreach (self::wrap($text, $width, $size, $bold) as $line) {
            $this->text($x, $y, $line, $size, $bold, $color);
            $y += $size * $leading;
        }

        return $y;
    }

    public function line(float $x1, float $y1, float $x2, float $y2, string $color = '#d1d5db', float $width = .7): void
    {
        $this->add(sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S\n", self::rgb($color), $width, $x1, self::HEIGHT - $y1, $x2, self::HEIGHT - $y2));
    }

    public function rect(float $x, float $y, float $w, float $h, string $color): void
    {
        $this->add(sprintf("%s rg %.2F %.2F %.2F %.2F re f\n", self::rgb($color), $x, self::HEIGHT - $y - $h, $w, $h));
    }

    /** @return list<string> lignes d'un texte, coupées entre les mots (ou dans un mot trop long) */
    public static function wrap(string $text, float $width, float $size, bool $bold = false): array
    {
        $fits = fn (string $s) => self::measure(self::encode($s), $size, $bold) <= $width;
        $lines = [];
        foreach (preg_split('/\R/u', trim($text)) as $paragraph) {
            $line = '';
            foreach (preg_split('/ +/', $paragraph) as $word) {
                if ($line !== '' && ! $fits($line.' '.$word)) {
                    $lines[] = $line;
                    $line = '';
                }
                $line = $line === '' ? $word : $line.' '.$word;
                while (! $fits($line) && mb_strlen($line) > 1) {
                    for ($n = mb_strlen($line) - 1; $n > 1 && ! $fits(mb_substr($line, 0, $n)); $n--);
                    $lines[] = mb_substr($line, 0, $n);
                    $line = mb_substr($line, $n);
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }

    public function output(): string
    {
        $count = count($this->pages);
        // 1 catalogue, 2 pages, 3 et 4 polices, 5 informations, puis page et contenu pour chaque page.
        $kids = implode(' ', array_map(fn ($i) => (6 + 2 * $i).' 0 R', range(0, $count - 1)));
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            "<< /Type /Pages /Kids [{$kids}] /Count {$count} >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Title <FEFF'.bin2hex(mb_convert_encoding($this->title, 'UTF-16BE', 'UTF-8')).'> /Producer (GeniusPress) /CreationDate (D:'.gmdate('YmdHis').'Z) >>',
        ];
        foreach ($this->pages as $i => $content) {
            $objects[] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::WIDTH, self::HEIGHT, 7 + 2 * $i);
            $stream = gzcompress($content);
            $objects[] = '<< /Filter /FlateDecode /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $total = count($objects) + 1;

        return $pdf."xref\n0 {$total}\n0000000000 65535 f \n".implode('', array_map(fn ($o) => sprintf("%010d 00000 n \n", $o), $offsets))
            ."trailer\n<< /Size {$total} /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function add(string $operators): void
    {
        $this->pages[array_key_last($this->pages)] .= $operators;
    }

    private static function rgb(string $hex): string
    {
        return vsprintf('%.3F %.3F %.3F', array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2)));
    }

    private static function measure(string $encoded, float $size, bool $bold): float
    {
        $font = $bold ? 'F2' : 'F1';
        $widths = self::$widths[$font] ??= array_map('intval', explode(' ', self::WIDTHS[$font]));
        $sum = 0;
        foreach (unpack('C*', $encoded) ?: [] as $byte) {
            $sum += $widths[$byte - 32] ?? 0;
        }

        return $sum * $size / 1000;
    }

    /** UTF-8 → Windows-1252 ; un caractère hors de ce jeu est écrit en lettres latines, sinon « ? ». */
    private static function encode(string $text): string
    {
        $text = strtr($text, ["\u{202F}" => "\u{00A0}", "\u{2009}" => ' ', "\u{2212}" => '-', "\u{2192}" => '>', "\t" => ' ']);
        $out = '';
        foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
            $byte = mb_convert_encoding($char, 'Windows-1252', 'UTF-8');
            if ($byte === '?' && $char !== '?') {
                $latin = class_exists(\Transliterator::class) ? (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $char) : \Illuminate\Support\Str::ascii($char);
                $byte = preg_match('/^[\x20-\x7E]+$/D', $latin) ? $latin : '?';
            }
            $out .= $byte;
        }

        return $out;
    }
}
