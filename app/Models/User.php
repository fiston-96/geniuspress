<?php

namespace App\Models;

use App\Notifications\ResetPasswordLink;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'locale', 'bio', 'shop_role', 'shop_location_id', 'shop_commission'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_EDITOR = 'editor';
    /** Écrit et gère seulement ses propres articles (pas les pages, ni le thème, ni les réglages). */
    public const ROLE_AUTHOR = 'author';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_EDITOR, self::ROLE_AUTHOR];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAuthor(): bool
    {
        return $this->role === self::ROLE_AUTHOR;
    }

    /** Pages, catégories et contenus de tout le site : administrateurs et éditeurs. */
    public function canEditSite(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_EDITOR], true);
    }

    /** Libellés des rôles, dans la langue de l'interface. */
    public static function roleLabels(): array
    {
        return [self::ROLE_ADMIN => __('Administrateur'), self::ROLE_EDITOR => __('Éditeur'), self::ROLE_AUTHOR => __('Auteur')];
    }

    /** Ce que permet chaque rôle (aide de l'écran des utilisateurs). */
    public static function roleHelp(): array
    {
        return [
            self::ROLE_ADMIN => __('Tout le site : contenus, thème, réglages, utilisateurs, sauvegardes.'),
            self::ROLE_EDITOR => __('Toutes les pages, tous les articles, les catégories et les médias.'),
            self::ROLE_AUTHOR => __('Ses propres articles et les médias, rien d’autre.'),
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    /** Langue des e-mails et notifications : celle de l'interface choisie par la personne. */
    public function preferredLocale(): ?string
    {
        return $this->locale ?: null;
    }

    /** Mot de passe oublié : lien vers la page de l'administration (config/auth.php, courtier users). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink(route('password.reset', ['token' => $token, 'email' => $this->email])));
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class, 'author_id');
    }
}
