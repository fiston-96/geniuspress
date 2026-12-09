<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    public const DEFAULTS = [
        'site_name' => 'GeniusPress',
        'site_tagline' => '',
        'logo_url' => null,
        'primary_color' => '#2563eb',
        'secondary_color' => '#0f172a',
        'accent_color' => '#f59e0b',
        'font_family' => 'Inter',
        'heading_font' => null,
        'custom_colors' => [],
        // Transition entre les pages du site (fondu, glissement, zoom) et sa durée en ms.
        'page_transition' => null,
        'page_transition_duration' => 400,
        // Référencement : moteurs de recherche autorisés, image de partage par défaut, codes de vérification.
        'search_engines' => true,
        'og_image' => null,
        'google_site_verification' => null,
        'bing_site_verification' => null,
        'locales' => ['fr'],
        'organization_description' => '',
        // Blog : adresse et titre par langue ({fr: {base: 'actualites', title: 'Actualités'}}), articles par page.
        'blog' => ['locales' => [], 'per_page' => 9],
        'forms_email' => null,
        'anthropic_api_key' => null,
        'anthropic_api_key_hint' => null,
    ];

    /** Valeurs remplacées le temps d'une requête (démonstration d'un modèle du catalogue). */
    private static array $overrides = [];

    public static function override(array $values): void
    {
        self::$overrides = $values;
    }

    /** Réglages qui ne doivent jamais être envoyés au navigateur. */
    public const PRIVATE_KEYS = [
        'anthropic_api_key', 'anthropic_api_key_hint', 'forms_email', 'site_profile',
        // Serveur d'envoi des e-mails du site (Réglages → E-mails, App\Support\SiteMail) : mot de passe chiffré.
        'mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_password', 'mail_password_hint', 'mail_from_address', 'mail_from_name',
        // Codes de suivi externes (chargés seulement après consentement, App\Site\Consent).
        'tracking_ga', 'tracking_code',
        // Clé de licence GeniusPress du site, et réglages de la plateforme commerciale.
        'gp_license_key', 'gp_license_key_hint', 'gp_account_email', 'gp_account_name', 'platform_google_client_id', 'platform_google_client_secret', 'platform_google_client_secret_hint',
        // Serveur d'envoi des e-mails (console → Intégrations) : mot de passe chiffré.
        'platform_mail_host', 'platform_mail_port', 'platform_mail_scheme', 'platform_mail_username', 'platform_mail_password', 'platform_mail_password_hint',
        'platform_mail_from_address', 'platform_mail_from_name', 'platform_mail_hosted',
        // Taux de change automatiques (cours officiels + marge).
        'platform_fx_auto', 'platform_fx_margin', 'platform_fx_official', 'platform_fx_date', 'platform_fx_updated_at', 'platform_ai_multiplier', 'platform_trial_plan', 'platform_trial_credits', 'platform_welcome_credits',
        // Fournisseurs (LWS) : identifiant, clé chiffrée, mode test, seuil d'alerte, marge et taux de change.
        'platform_lws_login', 'platform_lws_key', 'platform_lws_key_hint', 'platform_lws_test', 'platform_lws_low_balance',
        // Serveur revendeur cPanel (WHM) : adresse, identifiant revendeur, jeton d'API chiffré.
        'platform_whm_host', 'platform_whm_port', 'platform_whm_user', 'platform_whm_token', 'platform_whm_token_hint',
        'platform_supplier_markup', 'platform_supplier_rates', 'platform_domain_registrar',
        // Dernier état connu des fournisseurs : solde, formules, places restantes (App\Platform\Availability).
        'platform_supply',
        // Paiements : prestataire actif, clés Monerails chiffrées et leurs indices.
        'platform_payment_gateway', 'platform_monerails_key', 'platform_monerails_key_hint',
        'platform_monerails_webhook_secret', 'platform_monerails_webhook_secret_hint', 'platform_monerails_usd',
        // CinetPay (comptes par pays, chiffrés) et encaissement des boutiques des marchands.
        'platform_cinetpay_enabled', 'platform_cinetpay_accounts', 'platform_merchant_open', 'platform_merchant_rate', 'platform_merchant_hold_days',
        // Factures de la plateforme (identité du vendeur) et confirmation des adresses.
        'platform_invoice', 'platform_require_verified_email',
        'platform_merchant_company', 'platform_merchant_law', 'platform_merchant_contract',
        // Messagerie (Africa's Talking) : activation, utilisateur, clé chiffrée, expéditeur.
        'platform_sms_enabled', 'platform_at_username', 'platform_at_key', 'platform_at_key_hint', 'platform_at_sender',
        // Tâches planifiées sans cron : jeton de l'adresse secrète, réglages, dernier passage.
        // Boutique en ligne : clés des passerelles de paiement du marchand (chiffrées).
        'shop_gateways',
        'cron_token', 'cron_visits', 'cron_last_run', 'cron_last_source', 'backup_frequency', 'backup_keep',
        // Mises à jour : dernière version connue (fiche signée), vérification, dernière mise à jour faite.
        'update_latest', 'update_checked_at', 'update_notified', 'update_last',
    ];

    public static function publicValues(): array
    {
        return array_diff_key(static::allValues(), array_flip(self::PRIVATE_KEYS));
    }

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** Tous les réglages, fusionnés avec les valeurs par défaut (et les remplacements de la requête). */
    public static function allValues(): array
    {
        $values = Cache::rememberForever('settings', function () {
            $stored = static::query()->pluck('value', 'key')->all();

            return array_merge(self::DEFAULTS, $stored);
        });

        return self::$overrides ? array_merge($values, self::$overrides) : $values;
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function write(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }
}
