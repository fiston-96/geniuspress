<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Serveur d'envoi des e-mails du site, réglé dans l'administration (Réglages → E-mails) au lieu du
 * .env : indispensable pour un site installé depuis le zip, qui sinon n'envoie rien (MAIL_MAILER=log).
 * Mot de passe chiffré, jamais réaffiché. Sur la plateforme, c'est la console qui règle l'envoi
 * (App\Platform\MailSettings).
 */
final class SiteMail
{
    /** Sécurité de la connexion : SSL dès la connexion (port 465) ou STARTTLS (port 587). */
    public const SCHEMES = ['smtps' => 'SSL (465)', 'smtp' => 'STARTTLS (587)'];

    /** Réglages (tous privés). */
    public const KEYS = ['mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_password', 'mail_password_hint', 'mail_from_address', 'mail_from_name'];

    public static function configured(): bool
    {
        return self::read('mail_host') !== null && self::read('mail_from_address') !== null;
    }

    /** Les e-mails partent-ils vraiment ? (« log » les écrit dans un fichier, « array » les garde en mémoire.) */
    public static function canSend(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** Valeurs affichées dans les réglages (jamais le mot de passe). */
    public static function form(): array
    {
        return [
            'host' => self::read('mail_host'),
            'port' => self::read('mail_port') ?? '465',
            'scheme' => self::read('mail_scheme') ?? 'smtps',
            'username' => self::read('mail_username'),
            'password_hint' => self::read('mail_password') ? self::read('mail_password_hint') : null,
            'from_address' => self::read('mail_from_address'),
            'from_name' => self::read('mail_from_name'),
        ];
    }

    /** Met la configuration d'envoi de Laravel aux réglages du site (sans effet s'ils manquent). */
    public static function apply(): void
    {
        if (config('geniuspress.platform.enabled')) {
            return;
        }
        try {
            if (! self::configured()) {
                return;
            }
            $password = ($stored = Setting::read('mail_password')) ? Crypt::decryptString((string) $stored) : null;
        } catch (Throwable) {
            return; // Base pas encore installée, ou mot de passe illisible (APP_KEY changée).
        }
        $scheme = self::read('mail_scheme') === 'smtp' ? 'smtp' : 'smtps';
        config([
            // Les tests gardent leur boîte aux lettres en mémoire : jamais de vrai envoi.
            'mail.default' => app()->runningUnitTests() ? config('mail.default') : 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => self::read('mail_host'),
            'mail.mailers.smtp.port' => (int) (self::read('mail_port') ?? ($scheme === 'smtps' ? 465 : 587)),
            'mail.mailers.smtp.username' => self::read('mail_username'),
            'mail.mailers.smtp.password' => $password,
            'mail.from.address' => self::read('mail_from_address'),
            'mail.from.name' => self::read('mail_from_name') ?? (Setting::read('site_name') ?: config('mail.from.name')),
        ]);
    }

    private static function read(string $key): ?string
    {
        $value = trim((string) Setting::read($key, ''));

        return $value === '' ? null : $value;
    }
}
