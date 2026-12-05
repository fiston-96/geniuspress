<?php

namespace App\Platform;

use App\Models\Setting;

/**
 * Réglages généraux de la plateforme modifiables dans la console (Exploitants et réglages) au lieu
 * du .env : ils remplacent la valeur de la configuration quand ils sont enregistrés.
 */
class PlatformSettings
{
    /** Réglage enregistré → clé de configuration remplacée. */
    public const CONFIG = [
        'hosting_max_sites' => 'hosting.max_sites',
        'hosting_sites_per_account' => 'hosting.sites_per_account',
        'hosting_trial_grace_days' => 'hosting.trial.grace_days',
    ];

    /** Applique les réglages enregistrés à la configuration (au démarrage de la plateforme). */
    public static function apply(): void
    {
        foreach (self::CONFIG as $setting => $config) {
            $value = Setting::read($setting);
            if ($value !== null && $value !== '') {
                config([$config => (int) $value]);
            }
        }
    }

    /** @param  array<string, int>  $values */
    public static function save(array $values): void
    {
        Setting::write(array_intersect_key($values, self::CONFIG + ['platform_low_credit_threshold' => true]));
        self::apply();
    }
}
