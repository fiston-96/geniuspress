<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Money;

/** Reversement ou remboursement à envoyer (cloche de la console). */
class MerchantTransferRequested extends Notice
{
    public function __construct(private MerchantTransfer $transfer) {}

    public function title(): array
    {
        $amount = ['amount' => Money::format($this->transfer->amount, $this->transfer->currency)];

        return $this->transfer->type === MerchantTransfer::REFUND ? ['Remboursement à envoyer : :amount', $amount] : ['Reversement à envoyer : :amount', $amount];
    }

    public function body(): ?array
    {
        return ['Marchand : :name', ['name' => $this->transfer->merchant->displayName()]];
    }

    public function url(): ?string
    {
        return route('console.merchants.index').'#envois';
    }

    public function icon(): string
    {
        return 'payment';
    }
}
