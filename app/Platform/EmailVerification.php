<?php

namespace App\Platform;

use App\Models\Setting;
use App\Platform\Models\Customer;
use App\Platform\Notifications\ConfirmEmail;
use Illuminate\Support\Facades\URL;

/**
 * Confirmation de l'adresse e-mail d'un client : lien signé, valable trois jours, lié à l'adresse.
 * Un compte ouvert avec Google ou dont le mot de passe vient d'être changé par e-mail est déjà confirmé.
 */
final class EmailVerification
{
    public const DAYS = 3;

    public static function url(Customer $customer): string
    {
        return URL::temporarySignedRoute('platform.email.verify', now()->addDays(self::DAYS), ['customer' => $customer->id, 'hash' => self::hash($customer)]);
    }

    public static function hash(Customer $customer): string
    {
        return hash('sha256', mb_strtolower($customer->email));
    }

    public static function confirm(Customer $customer): void
    {
        if ($customer->email_verified_at === null) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }
    }

    /** Renvoie le lien ; faux si l'e-mail n'a pas pu partir. */
    public static function send(Customer $customer): bool
    {
        try {
            $customer->notify(new ConfirmEmail);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** L'exploitant demande une adresse confirmée avant de créer un site gratuit. */
    public static function required(): bool
    {
        return (bool) Setting::read('platform_require_verified_email', false);
    }
}
