<?php

namespace App\Commerce;

use InvalidArgumentException;

/**
 * QR code en SVG, sans dépendance ni service extérieur (norme ISO/IEC 18004) : versions 1 à 10,
 * niveau de correction Q (lisible avec un quart du dessin abîmé), mode alphanumérique quand le
 * texte le permet, sinon octets. Assez pour 151 octets.
 */
final class QrCode
{
    private const ALNUM = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    /** Niveau Q, versions 1 à 10 : mots de correction par bloc et nombre de blocs. */
    private const ECC = [1 => 13, 22, 18, 26, 18, 24, 18, 22, 20, 24];

    private const BLOCKS = [1 => 1, 1, 2, 2, 4, 4, 6, 6, 8, 8];

    /** @var array<int, array<int, bool>> */
    private array $modules;

    /** @var array<int, array<int, bool>> modules réservés (repères, format, version) */
    private array $fixed;

    private function __construct(private readonly int $version, private readonly int $size)
    {
        $this->modules = array_fill(0, $size, array_fill(0, $size, false));
        $this->fixed = $this->modules;
    }

    /** Dessin SVG (un seul tracé), marge blanche de 4 modules comprise. */
    public static function svg(string $text, ?string $label = null): string
    {
        $matrix = self::matrix($text);
        $size = count($matrix) + 8;
        $path = '';
        foreach ($matrix as $y => $row) {
            for ($x = 0; $x < count($row); $x++) {
                if (! $row[$x]) {
                    continue;
                }
                $start = $x;
                while ($row[$x + 1] ?? false) {
                    $x++;
                }
                $path .= 'M'.($start + 4).' '.($y + 4).'h'.($x - $start + 1).'v1h-'.($x - $start + 1).'z';
            }
        }
        $name = $label === null ? ' aria-hidden="true"' : ' role="img" aria-label="'.e($label).'"';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" shape-rendering="crispEdges"'.$name.'><path fill="#fff" d="M0 0h'.$size.'v'.$size.'H0z"/><path fill="#000" d="'.$path.'"/></svg>';
    }

    /** @return array<int, array<int, bool>> lignes de modules (true = noir), sans la marge */
    public static function matrix(string $text): array
    {
        [$version, $data] = self::encode($text);
        $best = null;
        $score = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $qr = new self($version, $version * 4 + 17);
            $qr->patterns();
            $qr->place(self::interleave($data, $version));
            $qr->mask($mask);
            $qr->format($mask);
            $penalty = $qr->penalty();
            if ($penalty < $score) {
                [$best, $score] = [$qr->modules, $penalty];
            }
        }

        return $best;
    }

    /** @return array{0: int, 1: array<int, int>} version et mots de données */
    private static function encode(string $text): array
    {
        $length = strlen($text);
        $alnum = $length > 0 && strspn($text, self::ALNUM) === $length;
        $payload = '';
        if ($alnum) {
            for ($i = 0; $i < $length; $i += 2) {
                $a = strpos(self::ALNUM, $text[$i]);
                $payload .= $i + 1 < $length ? self::bits($a * 45 + strpos(self::ALNUM, $text[$i + 1]), 11) : self::bits($a, 6);
            }
        } else {
            foreach (unpack('C*', $text) as $byte) {
                $payload .= self::bits($byte, 8);
            }
        }
        foreach (array_keys(self::ECC) as $version) {
            $countBits = $alnum ? ($version < 10 ? 9 : 11) : ($version < 10 ? 8 : 16);
            $capacity = (intdiv(self::rawModules($version), 8) - self::ECC[$version] * self::BLOCKS[$version]) * 8;
            $stream = ($alnum ? '0010' : '0100').self::bits($length, $countBits).$payload;
            if (strlen($stream) > $capacity) {
                continue;
            }
            $stream .= str_repeat('0', min(4, $capacity - strlen($stream)));
            $stream .= str_repeat('0', (8 - strlen($stream) % 8) % 8);
            $words = array_map('bindec', str_split($stream, 8));
            for ($pad = 0xEC; count($words) * 8 < $capacity; $pad ^= 0xEC ^ 0x11) {
                $words[] = $pad;
            }

            return [$version, $words];
        }
        throw new InvalidArgumentException('Texte trop long pour un QR code.');
    }

    private static function bits(int $value, int $length): string
    {
        return str_pad(decbin($value), $length, '0', STR_PAD_LEFT);
    }

    /** Modules disponibles pour les données et la correction. */
    private static function rawModules(int $version): int
    {
        $result = (16 * $version + 128) * $version + 64;
        if ($version >= 2) {
            $align = intdiv($version, 7) + 2;
            $result -= (25 * $align - 10) * $align - 55;
            $result -= $version >= 7 ? 36 : 0;
        }

        return $result;
    }

    /** Données découpées en blocs, correction de Reed-Solomon de chaque bloc, mots entrelacés. */
    private static function interleave(array $data, int $version): array
    {
        $ecc = self::ECC[$version];
        $count = self::BLOCKS[$version];
        $raw = intdiv(self::rawModules($version), 8);
        $short = intdiv($raw, $count) - $ecc;
        $long = $raw % $count; // derniers blocs : un mot de plus
        $generator = self::generator($ecc);
        $blocks = $checks = [];
        for ($i = 0, $at = 0; $i < $count; $i++) {
            $size = $short + ($i >= $count - $long ? 1 : 0);
            $blocks[$i] = array_slice($data, $at, $size);
            $checks[$i] = self::remainder($blocks[$i], $generator);
            $at += $size;
        }
        $out = [];
        for ($i = 0; $i <= $short; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $out[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecc; $i++) {
            foreach ($checks as $check) {
                $out[] = $check[$i];
            }
        }

        return $out;
    }

    /** Produit dans le corps GF(2^8), polynôme 0x11D. */
    private static function multiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private static function generator(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        for ($i = 0, $root = 1; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root) ^ ($result[$j + 1] ?? 0);
            }
            $root = self::multiply($root, 2);
        }

        return $result;
    }

    private static function remainder(array $data, array $generator): array
    {
        $result = array_fill(0, count($generator), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($generator as $i => $coefficient) {
                $result[$i] ^= self::multiply($coefficient, $factor);
            }
        }

        return $result;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->fixed[$y][$x] = true;
    }

    /** Repères : lignes de synchronisation, trois grands carrés, alignements, version, format réservé. */
    private function patterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    [$x, $y] = [$cx + $dx, $cy + $dy];
                    if ($x >= 0 && $x < $this->size && $y >= 0 && $y < $this->size) {
                        $distance = max(abs($dx), abs($dy));
                        $this->set($x, $y, $distance !== 2 && $distance !== 4);
                    }
                }
            }
        }
        $positions = $this->alignments();
        $last = count($positions) - 1;
        foreach ($positions as $i => $cx) {
            foreach ($positions as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->format(0);
        if ($this->version >= 7) {
            $rest = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25);
            }
            $bits = $this->version << 12 | $rest;
            for ($i = 0; $i < 18; $i++) {
                $dark = (bool) (($bits >> $i) & 1);
                [$a, $b] = [$this->size - 11 + $i % 3, intdiv($i, 3)];
                $this->set($a, $b, $dark);
                $this->set($b, $a, $dark);
            }
        }
    }

    /** @return array<int, int> centres des repères d'alignement */
    private function alignments(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $count = intdiv($this->version, 7) + 2;
        $step = intdiv($this->version * 8 + $count * 3 + 5, $count * 4 - 4) * 2;
        $positions = [];
        for ($at = $this->size - 7; count($positions) < $count - 1; $at -= $step) {
            array_unshift($positions, $at);
        }

        return [6, ...$positions];
    }

    /** Niveau de correction et masque, écrits deux fois. */
    private function format(int $mask): void
    {
        $data = 3 << 3 | $mask; // 3 : niveau Q
        $rest = $data;
        for ($i = 0; $i < 10; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 9) * 0x537);
        }
        $bits = ($data << 10 | $rest) ^ 0x5412;
        $bit = fn (int $i) => (bool) (($bits >> $i) & 1);
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $this->size - 15 + $i, $bit($i));
        }
        $this->set(8, $this->size - 8, true);
    }

    /** Mots posés en zigzag, deux colonnes à la fois, de droite à gauche. */
    private function place(array $words): void
    {
        $total = count($words) * 8;
        $i = 0;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $up = (($right + 1) & 2) === 0;
            for ($step = 0; $step < $this->size; $step++) {
                $y = $up ? $this->size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if (! $this->fixed[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (bool) (($words[$i >> 3] >> (7 - ($i & 7))) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    private function mask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($invert && ! $this->fixed[$y][$x]) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    /** Défauts de lisibilité du dessin : le masque qui en a le moins est gardé. */
    private function penalty(): int
    {
        $rows = array_map(fn ($row) => implode('', array_map('intval', $row)), $this->modules);
        $columns = [];
        for ($x = 0; $x < $this->size; $x++) {
            $columns[] = implode('', array_map(fn ($row) => (int) $row[$x], $this->modules));
        }
        $score = 0;
        foreach ([...$rows, ...$columns] as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $score += strlen($run) - 2;
            }
            $score += 40 * (preg_match_all('/(?=10111010000)/', $line) + preg_match_all('/(?=00001011101)/', $line));
        }
        for ($y = 0; $y < $this->size - 1; $y++) {
            for ($x = 0; $x < $this->size - 1; $x++) {
                $c = $rows[$y][$x];
                $score += $c === $rows[$y][$x + 1] && $c === $rows[$y + 1][$x] && $c === $rows[$y + 1][$x + 1] ? 3 : 0;
            }
        }
        $dark = substr_count(implode('', $rows), '1') * 100 / $this->size ** 2;

        return $score + 10 * (int) floor(abs($dark - 50) / 5);
    }
}
