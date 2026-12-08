<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Merchant;

/** Suite donnée au dossier d'un marchand, ou à son compte de reversement. */
class MerchantReviewed extends Notice
{
    public function __construct(private Merchant $merchant, private string $event) {}

    public function title(): array
    {
        return [match ($this->event) {
            'approved' => 'Votre demande d’encaissement CinetPay est acceptée',
            'changes' => 'Complément demandé pour votre demande d’encaissement',
            'refused' => 'Votre demande d’encaissement CinetPay est refusée',
            'suspended' => 'Votre encaissement CinetPay est suspendu',
            'resumed' => 'Votre encaissement CinetPay est rétabli',
            'payout_asked' => 'Changement de compte de reversement demandé',
            'payout_accepted' => 'Votre nouveau compte de reversement est validé',
            default => 'Votre nouveau compte de reversement est refusé',
        }, []];
    }

    public function body(): ?array
    {
        return match ($this->event) {
            'approved' => ['Activez CinetPay dans les réglages de vente en ligne de votre boutique : vos clients peuvent payer.', []],
            'changes', 'refused', 'suspended' => ['Motif : :note', ['note' => (string) $this->merchant->review_note]],
            'payout_asked' => ['Nous vérifions ce changement avant de l’utiliser. Si vous n’en êtes pas à l’origine, changez votre mot de passe et contactez-nous.', []],
            default => null,
        };
    }

    public function url(): ?string
    {
        return route('platform.customer.merchant');
    }

    public function icon(): string
    {
        return 'shield';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }

    public function sms(object $notifiable): ?string
    {
        return in_array($this->event, ['approved', 'changes', 'refused', 'suspended'], true) ? $this->smsFromTitle() : null;
    }
}
