<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Domaine acheté ailleurs par un client et relié à son site hébergé. À part des domaines vendus
 * ici (Domain) : ni registraire, ni échéance, ni renouvellement.
 */
#[Fillable(['customer_id', 'name', 'token', 'site_slug', 'verified_at'])]
class ExternalDomain extends Model
{
    protected $table = 'platform_external_domains';

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Nom de l'enregistrement TXT qui prouve la propriété. */
    public function proofName(): string
    {
        return '_geniuspress.'.$this->name;
    }

    public function proof(): string
    {
        return 'geniuspress='.$this->token;
    }

    /**
     * Enregistrements à créer chez le gestionnaire du domaine.
     *
     * @return list<array{type: string, name: string, value: string}>
     */
    public function records(): array
    {
        $ip = (string) config('geniuspress.platform.server_ip');

        return [
            ['type' => 'A', 'name' => $this->name, 'value' => $ip],
            ['type' => 'A', 'name' => 'www.'.$this->name, 'value' => $ip],
            ['type' => 'TXT', 'name' => $this->proofName(), 'value' => $this->proof()],
        ];
    }
}
