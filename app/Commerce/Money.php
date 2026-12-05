<?php

namespace App\Commerce;

use NumberFormatter;

/** Montants de la boutique : une devise par boutique (Commerce::currency()). */
final class Money
{
    public static function decimals(?string $currency = null): int
    {
        return Commerce::CURRENCIES[$currency ?? Commerce::currency()] ?? 2;
    }

    public static function round(float $amount, ?string $currency = null): float
    {
        return round($amount, self::decimals($currency));
    }

    /** « 1 250,00 $ », « 12 500 FC »… selon la langue de l'interface. */
    public static function format(float|string|null $amount, ?string $currency = null): string
    {
        $currency ??= Commerce::currency();
        $amount = (float) $amount;
        if (class_exists(NumberFormatter::class)) {
            $f = new NumberFormatter(app()->getLocale(), NumberFormatter::CURRENCY);
            $f->setAttribute(NumberFormatter::FRACTION_DIGITS, self::decimals($currency));
            $out = $f->formatCurrency($amount, $currency);
            if ($out !== false) {
                return $out;
            }
        }

        return number_format($amount, self::decimals($currency), ',', "\u{202F}").' '.$currency;
    }

    /** Quantité sans zéros inutiles (« 2 », « 1,5 », « 0,250 » → « 0,25 »). */
    public static function quantity(float|string|null $quantity): string
    {
        $q = round((float) $quantity, 3);
        $text = number_format($q, 3, ',', "\u{202F}");

        return rtrim(rtrim($text, '0'), ',');
    }
}
