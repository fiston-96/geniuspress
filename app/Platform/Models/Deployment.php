<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Installation d'un site GeniusPress hébergé sur un hébergement cPanel du client
 * (App\Platform\Deploy\Deployer). Secrets chiffrés (cast « encrypted »), effacés à la fin.
 */
#[Fillable(['customer_id', 'site_slug', 'site_name', 'target', 'service_id', 'cpanel_host', 'cpanel_user', 'cpanel_token', 'domain', 'docroot', 'server_ip',
    'db_name', 'db_user', 'db_password', 'script', 'script_key', 'download_hash', 'download_expires_at', 'license_id',
    'status', 'step', 'progress', 'error', 'login_url', 'login_expires_at', 'backup_dir', 'finished_at'])]
#[Hidden(['cpanel_token', 'db_password', 'script_key', 'download_hash', 'login_url'])]
class Deployment extends Model
{
    protected $table = 'platform_deployments';

    public const TARGET_SERVICE = 'service';

    public const TARGET_CPANEL = 'cpanel';

    protected function casts(): array
    {
        return [
            'cpanel_token' => 'encrypted',
            'db_password' => 'encrypted',
            'script_key' => 'encrypted',
            'login_url' => 'encrypted',
            'progress' => 'array',
            'download_expires_at' => 'datetime',
            'login_expires_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isDone(): bool
    {
        return $this->status === 'done';
    }

    public function siteUrl(string $path = ''): string
    {
        return 'https://'.$this->domain.($path !== '' ? '/'.ltrim($path, '/') : '');
    }

    /** Lien pour choisir le mot de passe de l'administration, tant qu'il est valable. */
    public function loginLink(): ?string
    {
        return $this->login_url && $this->login_expires_at?->isFuture() ? $this->login_url : null;
    }

    /** Petite mémoire des sous-étapes déjà faites (base créée, utilisateur créé…). */
    public function did(string $flag): bool
    {
        return ! empty(($this->progress ?? [])[$flag]);
    }

    public function mark(string $flag, mixed $value = true): void
    {
        $this->progress = [$flag => $value] + ($this->progress ?? []);
        $this->save();
    }
}
