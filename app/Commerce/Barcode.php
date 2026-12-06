<?php

namespace App\Commerce;

/**
 * Codes-barres en SVG, sans dépendance : EAN-13 quand le code est un EAN-13 valide, sinon
 * Code 128 (jeu B, tout texte ASCII imprimable). Codes internes : EAN-13 préfixe « 20 »
 * (réservé à l'usage en magasin), construit à partir de l'identifiant du produit.
 */
final class Barcode
{
    /** Code 128 : largeurs barre/espace des valeurs 0 à 106 (106 = arrêt). */
    public const CODE128 = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    private const EAN_L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];

    private const EAN_PARITY = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    /** Chiffre de contrôle d'un EAN-13 (sur les 12 premiers chiffres). */
    public static function eanCheck(string $twelve): int
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $d) {
            $sum += (int) $d * ($i % 2 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10;
    }

    public static function isEan13(string $code): bool
    {
        return (bool) preg_match('/^\d{13}$/', $code) && self::eanCheck(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Code interne pour un produit sans code-barres : EAN-13 « 20 » + identifiant sur 10 chiffres. */
    public static function internal(int $id): string
    {
        $twelve = '20'.str_pad((string) $id, 10, '0', STR_PAD_LEFT);

        return $twelve.self::eanCheck($twelve);
    }

    /** Suite de modules (1 = barre, 0 = espace). */
    public static function modules(string $code): string
    {
        return self::isEan13($code) ? self::ean13($code) : self::code128($code);
    }

    private static function ean13(string $code): string
    {
        $parity = self::EAN_PARITY[(int) $code[0]];
        $bits = '101';
        for ($i = 1; $i <= 6; $i++) {
            $l = self::EAN_L[(int) $code[$i]];
            $bits .= $parity[$i - 1] === 'L' ? $l : strrev(strtr($l, '01', '10'));
        }
        $bits .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $bits .= strtr(self::EAN_L[(int) $code[$i]], '01', '10');
        }

        return $bits.'101';
    }

    private static function code128(string $code): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', $code);
        $values = [104];
        foreach (str_split($text) as $char) {
            $values[] = ord($char) - 32;
        }
        $sum = 104;
        foreach (array_slice($values, 1) as $i => $v) {
            $sum += $v * ($i + 1);
        }
        $values[] = $sum % 103;
        $values[] = 106;
        $bits = '';
        foreach ($values as $v) {
            foreach (str_split(self::CODE128[$v]) as $i => $width) {
                $bits .= str_repeat($i % 2 ? '0' : '1', (int) $width);
            }
        }

        return $bits;
    }

    /** SVG du code-barres (barres seules, le texte est écrit par la page). */
    public static function svg(string $code, int $height = 48): string
    {
        $bits = self::modules($code);
        $quiet = 10;
        $width = strlen($bits) + 2 * $quiet;
        $rects = '';
        $run = 0;
        foreach (str_split($bits.'0') as $i => $bit) {
            if ($bit === '1') {
                $run++;

                continue;
            }
            if ($run) {
                $rects .= '<rect x="'.($quiet + $i - $run).'" y="0" width="'.$run.'" height="'.$height.'"/>';
                $run = 0;
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$width.' '.$height.'" preserveAspectRatio="none" role="img" aria-label="'.e($code).'" shape-rendering="crispEdges"><g fill="#000">'.$rects.'</g></svg>';
    }
}
