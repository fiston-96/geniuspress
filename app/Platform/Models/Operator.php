<?php

namespace App\Platform\Models;

use App\Notifications\ResetPasswordLink;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Exploitant de GeniusPress : se connecte à la console (/console, garde « operator »).
 * Ce n'est ni un utilisateur du CMS (users) ni un client (platform_customers).
 */
#[Fillable(['name', 'email', 'password', 'locale', 'status'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class Operator extends Authenticatable implements HasLocalePreference
{
    use Notifiable;

    protected $table = 'platform_operators';

    protected $attributes = ['status' => 'active', 'locale' => 'fr'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'last_login_at' => 'datetime',
            'two_factor_secret' => 'encrypted', 'two_factor_recovery_codes' => 'encrypted:array', 'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Double authentification configurée (obligatoire pour entrer dans la console). */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && (string) $this->two_factor_secret !== '';
    }

    /** Active la double authentification ; rend les codes de secours, montrés une seule fois. */
    public function enableTwoFactor(string $secret, int $step): array
    {
        $codes = self::newRecoveryCodes();
        $this->forceFill([
            'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map(self::recoveryHash(...), $codes),
        ])->save();

        return $codes;
    }

    /** Nouveaux codes de secours (les anciens ne marchent plus). */
    public function renewRecoveryCodes(): array
    {
        $codes = self::newRecoveryCodes();
        $this->forceFill(['two_factor_recovery_codes' => array_map(self::recoveryHash(...), $codes)])->save();

        return $codes;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
    }

    /** Code de l'appli (une seule fois chacun) ou code de secours (effacé après usage). */
    public function verifyTwoFactor(string $code): bool
    {
        if (! $this->hasTwoFactor()) {
            return false;
        }
        if (($step = \App\Support\Totp::verify($this->two_factor_secret, $code, $this->two_factor_last_step)) !== null) {
            $this->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }
        $hash = self::recoveryHash($code);
        $codes = (array) $this->two_factor_recovery_codes;
        foreach ($codes as $i => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /** Empreinte de la configuration actuelle : un lien de récupération ne sert qu'une fois (elle change à la réinitialisation). */
    public function twoFactorStamp(): string
    {
        return substr(hash_hmac('sha256', $this->id.'|'.$this->getRawOriginal('two_factor_secret').'|'.$this->getRawOriginal('two_factor_confirmed_at'), (string) config('app.key')), 0, 32);
    }

    public function recoveryCodesLeft(): int
    {
        return count((array) $this->two_factor_recovery_codes);
    }

    private static function newRecoveryCodes(): array
    {
        return array_map(fn () => strtolower(\Illuminate\Support\Str::random(5).'-'.\Illuminate\Support\Str::random(5)), range(1, 8));
    }

    private static function recoveryHash(string $code): string
    {
        return hash('sha256', strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code)));
    }

    public function preferredLocale(): ?string
    {
        return $this->locale ?: null;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink(route('console.password.reset', ['token' => $token, 'email' => $this->email]), 30));
    }
}
