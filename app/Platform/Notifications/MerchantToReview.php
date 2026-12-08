<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Merchant;

/** Dossier de marchand à examiner, ou nouveau compte de reversement à vérifier (cloche de la console et e-mail). */
class MerchantToReview extends Notice
{
    public function __construct(private Merchant $merchant, private bool $payout = false) {}

    public function title(): array
    {
        return $this->payout
            ? ['Compte de reversement à vérifier : :name', ['name' => $this->merchant->displayName()]]
            : ['Demande d’encaissement à examiner : :name', ['name' => $this->merchant->displayName()]];
    }

    public function url(): ?string
    {
        return route('console.merchants.show', $this->merchant);
    }

    public function icon(): string
    {
        return 'shield';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
