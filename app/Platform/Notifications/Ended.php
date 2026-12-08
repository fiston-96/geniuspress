<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Service;
use App\Platform\Models\Subscription;
use App\Platform\PlanLimits;

/** Service ou abonnement arrivé à échéance sans renouvellement : au client, cloche, e-mail et SMS. */
class Ended extends Notice
{
    public function __construct(private Service|Subscription $item) {}

    public function title(): array
    {
        return [':item est arrivé à échéance', ['item' => $this->item->label()]];
    }

    public function body(): ?array
    {
        return match (true) {
            $this->item instanceof Subscription && $this->item->plan?->kind === 'hosting' && ! PlanLimits::forCustomer($this->item->customer) => ['Votre site reste en ligne encore :days jours, puis il passe en lecture seule. Vos pages et vos fichiers sont gardés : renouvelez pour continuer.', ['days' => PlanLimits::GRACE_DAYS]],
            $this->item instanceof Service && $this->item->provider === 'whm' => ['Votre hébergement est suspendu : site et e-mails sont coupés, vos fichiers sont gardés. Renouvelez pour le réactiver tout de suite.', []],
            default => ['Renouvelez depuis votre espace pour continuer à l’utiliser.', []],
        };
    }

    public function url(): ?string
    {
        return route('platform.customer.plans').'#services';
    }

    public function actionText(): string
    {
        return 'Renouveler';
    }

    public function icon(): string
    {
        return 'clock';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }

    public function sms(object $notifiable): ?string
    {
        return $this->smsFromTitle();
    }
}
