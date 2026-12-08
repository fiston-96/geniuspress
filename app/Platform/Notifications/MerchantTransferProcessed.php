<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Money;

/** Reversement ou remboursement envoyé, ou refusé (montant rendu au solde). */
class MerchantTransferProcessed extends Notice
{
    public function __construct(private MerchantTransfer $transfer) {}

    public function title(): array
    {
        $amount = ['amount' => Money::format($this->transfer->amount, $this->transfer->currency)];
        $refund = $this->transfer->type === MerchantTransfer::REFUND;

        return match (true) {
            $this->transfer->status === 'paid' => [$refund ? 'Remboursement envoyé à votre client : :amount' : 'Reversement envoyé : :amount', $amount],
            default => [$refund ? 'Remboursement refusé : :amount' : 'Reversement refusé : :amount', $amount],
        };
    }

    public function body(): ?array
    {
        return $this->transfer->status === 'paid'
            ? ['Référence du transfert : :reference', ['reference' => (string) $this->transfer->transfer_reference]]
            : ['Le montant est revenu sur votre solde. Motif : :note', ['note' => (string) $this->transfer->note]];
    }

    public function url(): ?string
    {
        return route('platform.customer.merchant');
    }

    public function icon(): string
    {
        return 'payment';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }

    public function sms(object $notifiable): ?string
    {
        return $this->transfer->type === MerchantTransfer::PAYOUT ? $this->smsFromTitle() : null;
    }
}
