<?php

namespace App\Support;

use App\Models\Setting;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Fuseau horaire du site (réglage « timezone », vide = UTC) : heures affichées, journées des rapports,
 * tickets, publications programmées et tâches planifiées. Appliqué au démarrage à PHP et, sous MySQL, à
 * la session de la base : les colonnes TIMESTAMP (gardées en UTC par MySQL) se relisent dans le fuseau
 * du site, donc les heures déjà enregistrées restent justes après un changement de fuseau.
 */
final class SiteTimezone
{
    public static function valid(?string $timezone): bool
    {
        return is_string($timezone) && $timezone !== '' && in_array($timezone, DateTimeZone::listIdentifiers(), true);
    }

    /** Fuseau choisi, sinon UTC. */
    public static function current(): string
    {
        $timezone = Setting::read('timezone');

        return self::valid($timezone) ? $timezone : 'UTC';
    }

    /** Fuseau proposé pour un pays (code ISO à deux lettres) : le premier de la liste du pays. */
    public static function forCountry(?string $country): ?string
    {
        if (! is_string($country) || ! preg_match('/^[A-Za-z]{2}$/', $country)) {
            return null;
        }

        return DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, strtoupper($country))[0] ?? null;
    }

    /** Fuseaux proposés dans les réglages, groupés par continent. */
    public static function options(): array
    {
        $groups = [];
        foreach (DateTimeZone::listIdentifiers() as $id) {
            [$region] = explode('/', $id, 2) + [1 => null];
            $groups[$id === 'UTC' ? 'UTC' : $region][] = $id;
        }

        return $groups;
    }

    /** Décalage actuel affiché à côté du fuseau (« UTC+01:00 »). */
    public static function offset(string $timezone): string
    {
        return 'UTC'.now($timezone)->format('P');
    }

    /** Applique le fuseau du site : PHP (Carbon, dates), configuration et session MySQL. */
    public static function apply(?string $timezone = null): void
    {
        $timezone ??= Setting::read('timezone');
        if (! self::valid($timezone) || $timezone === config('app.timezone')) {
            return;
        }
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        $name = config('database.default');
        if (! in_array(config("database.connections.{$name}.driver"), ['mysql', 'mariadb'], true)) {
            return;
        }
        // Décalage numérique : les tables de fuseaux de MySQL ne sont pas toujours chargées.
        $offset = now($timezone)->format('P');
        config(["database.connections.{$name}.timezone" => $offset]);
        if (array_key_exists($name, DB::getConnections())) {
            DB::connection($name)->statement('SET time_zone = ?', [$offset]);
        }
    }
}
