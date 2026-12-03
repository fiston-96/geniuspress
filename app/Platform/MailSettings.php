<?php

namespace App\Platform;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Serveur d'envoi des e-mails de la plateforme, réglé dans la console (Intégrations) au lieu du
 * .env : SMTP, identifiant, mot de passe chiffré (jamais réaffiché), adresse et nom d'expédition.
 * Appliqué à chaque requête (PlatformServiceProvider) ; sans réglage, le .env (MAIL_*) s'applique.
 * Option : les sites hébergés envoient aussi par ce serveur, au nom de chaque site.
 */
final class MailSettings
{
    /** Sécurité de la connexion : SSL dès la connexion (port 465) ou STARTTLS (port 587). */
    public const SCHEMES = ['smtps' => 'SSL (465)', 'smtp' => 'STARTTLS (587)'];

    public static function host(): ?string
    {
        return self::read('platform_mail_host');
    }

    public static function configured(): bool
    {
        return self::host() !== null && self::read('platform_mail_from_address') !== null;
    }

    /** Valeurs affichées dans la console (jamais le mot de passe). */
    public static function form(): array
    {
        return [
            'host' => self::host(),
            'port' => self::read('platform_mail_port') ?? '465',
            'scheme' => self::read('platform_mail_scheme') ?? 'smtps',
            'username' => self::read('platform_mail_username'),
            'password_hint' => self::read('platform_mail_password') ? self::read('platform_mail_password_hint') : null,
            'from_address' => self::read('platform_mail_from_address'),
            'from_name' => self::read('platform_mail_from_name') ?? 'GeniusPress',
            'hosted' => (bool) Setting::read('platform_mail_hosted', true),
        ];
    }

    /** Met la configuration d'envoi de Laravel aux réglages de la console (sans effet s'ils manquent). */
    public static function apply(): void
    {
        try {
            if (! self::configured()) {
                return;
            }
            $password = null;
            if ($stored = Setting::read('platform_mail_password')) {
                $password = Crypt::decryptString((string) $stored);
            }
        } catch (Throwable) {
            return; // Base pas encore installée, ou mot de passe illisible (APP_KEY changée).
        }
        $scheme = self::read('platform_mail_scheme') === 'smtp' ? 'smtp' : 'smtps';
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => self::host(),
            'mail.mailers.smtp.port' => (int) (self::read('platform_mail_port') ?? ($scheme === 'smtps' ? 465 : 587)),
            'mail.mailers.smtp.username' => self::read('platform_mail_username'),
            'mail.mailers.smtp.password' => $password,
            'mail.from.address' => self::read('platform_mail_from_address'),
            'mail.from.name' => self::read('platform_mail_from_name') ?? 'GeniusPress',
        ]);
        // Sites hébergés : même serveur d'envoi, au nom de chaque site (LocalSiteProvisioner::mailEnv).
        if ((bool) Setting::read('platform_mail_hosted', true)) {
            config(['hosting.mailer' => 'smtp']);
        }
    }

    private static function read(string $key): ?string
    {
        $value = trim((string) Setting::read($key, ''));

        return $value === '' ? null : $value;
    }
}
