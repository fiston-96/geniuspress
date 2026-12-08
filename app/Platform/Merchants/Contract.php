<?php

namespace App\Platform\Merchants;

use App\Models\Setting;
use App\Platform\Models\Merchant;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Contrat d'encaissement : texte Markdown par langue, modifiable dans la console (Marchands → Contrat),
 * sinon projet de resources/platform/. Les conditions (commission, délai, société, droit applicable)
 * y sont remplies ; toute modification du texte ou des conditions crée une nouvelle version (empreinte)
 * que les marchands déjà acceptés sont invités à accepter. L'ancienne reste en vigueur d'ici là.
 */
final class Contract
{
    public const LOCALES = ['fr', 'en'];

    /** Texte à trous, tel que modifiable dans la console. */
    public static function template(string $locale): string
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'fr';
        $saved = ((array) Setting::read('platform_merchant_contract', []))[$locale] ?? null;

        return is_string($saved) && trim($saved) !== '' ? $saved : self::draft($locale);
    }

    /** Projet fourni avec GeniusPress : à faire valider avant l'ouverture. */
    public static function draft(string $locale): string
    {
        return (string) file_get_contents(resource_path('platform/merchant-contract.'.$locale.'.md'));
    }

    /** Texte présenté au marchand, conditions remplies. */
    public static function text(string $locale): string
    {
        $english = $locale === 'en';

        return strtr(self::template($locale), [
            '{{societe}}' => (string) Setting::read('platform_merchant_company'),
            '{{droit}}' => (string) Setting::read('platform_merchant_law'),
            '{{commission}}' => self::percent(Merchants::rate() ?? 0, $english).($english ? '%' : ' %'),
            '{{delai}}' => (string) Merchants::holdDays(),
        ]);
    }

    /** Version en vigueur : change avec le texte (dans n'importe quelle langue) et les conditions. */
    public static function hash(): string
    {
        return hash('sha256', implode("\n---\n", array_map(self::text(...), self::LOCALES)).'|'.Merchants::rate().'|'.Merchants::holdDays());
    }

    public static function isCurrent(Merchant $merchant): bool
    {
        return $merchant->contract_hash !== null && hash_equals(self::hash(), $merchant->contract_hash);
    }

    /** Rendu sûr : Markdown seul, aucun HTML du texte n'est gardé. */
    public static function html(string $text): HtmlString
    {
        return new HtmlString(Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    /** 550 → « 5,5 » */
    public static function percent(int $bps, bool $english = false): string
    {
        return rtrim(rtrim(number_format($bps / 100, 2, $english ? '.' : ',', ''), '0'), '.,');
    }
}
