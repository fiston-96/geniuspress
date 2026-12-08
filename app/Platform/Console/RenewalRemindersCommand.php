<?php

namespace App\Platform\Console;

use App\Platform\Models\Domain;
use App\Platform\Models\Service;
use App\Platform\Models\Subscription;
use App\Platform\Notifications\Ended;
use App\Platform\Notifications\ExpiringSoon;
use App\Platform\PlanLimits;
use App\Platform\PlatformNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;

/**
 * Rappels d'échéance (chaque jour) : domaines à 30, 7 et 1 jour(s), services et abonnements à 15 et
 * 3 jours (7 et 1 pour une offre au mois), puis un message quand l'échéance est passée.
 * Un seul rappel par palier (reminded_days) ; un renouvellement remet le compteur à zéro.
 * Ce qui a dépassé son échéance passe à l'état « expiré ».
 */
class RenewalRemindersCommand extends Command
{
    protected $signature = 'geniuspress:renewal-reminders';

    protected $description = 'Rappels d’échéance des domaines et services des clients';

    public const DOMAIN_STEPS = [30, 7, 1];

    public const SERVICE_STEPS = [15, 3];

    public const MONTHLY_STEPS = [7, 1];

    public function handle(): int
    {
        $sent = 0;
        $domains = Domain::query()->with('customer')->where('status', 'active')->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(max(self::DOMAIN_STEPS)))->get();
        foreach ($domains as $domain) {
            $sent += $this->remind($domain, self::DOMAIN_STEPS);
        }
        $services = Service::query()->with(['customer', 'plan'])->where('status', 'active')->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(max(self::SERVICE_STEPS)))->get();
        foreach ($services as $service) {
            $sent += $this->remind($service, $service->plan?->period === 'month' ? self::MONTHLY_STEPS : self::SERVICE_STEPS);
        }
        // Abonnements GeniusPress (un abonnement résilié par le client n'est pas relancé).
        $subscriptions = Subscription::query()->with(['customer', 'plan'])->where('status', 'active')
            ->whereBetween('current_period_end', [now(), now()->addDays(max(self::SERVICE_STEPS))])->get();
        foreach ($subscriptions as $subscription) {
            $sent += $this->remind($subscription, $subscription->plan?->period === 'month' ? self::MONTHLY_STEPS : self::SERVICE_STEPS);
        }

        // Comptes cPanel échus : suspendus sur le serveur avant d'être marqués expirés.
        app(\App\Platform\Suppliers\ServiceDesk::class)->suspendExpired();
        $expired = Domain::query()->where('status', 'active')->where('expires_at', '<', now())->update(['status' => 'expired'])
            + $this->end(Service::query()->where('status', 'active')->where('expires_at', '<', now()))
            + $this->end(Subscription::query()->whereIn('status', ['active', 'canceled'])->where('current_period_end', '<', now()));

        $this->info(__(':sent rappel(s) envoyé(s), :expired échéance(s) dépassée(s).', ['sent' => $sent, 'expired' => $expired]));

        return self::SUCCESS;
    }

    /** Échéances passées : état « expiré », client prévenu, sites ramenés aux offres qui lui restent. */
    private function end(\Illuminate\Database\Eloquent\Builder $query): int
    {
        $items = $query->with(['customer', 'plan'])->get();
        foreach ($items as $item) {
            $item->update(['status' => 'expired']);
            // Compte cPanel : le message part avec sa suspension (ServiceDesk::suspendExpired).
            if (! $item instanceof Service || ! $item->account) {
                PlatformNotifier::send($item->customer, new Ended($item));
            }
            if ($item instanceof Subscription && $item->plan?->kind === 'hosting' && $item->customer) {
                rescue(fn () => PlanLimits::sync($item->customer));
            }
        }

        return $items->count();
    }

    /** @param  list<int>  $steps */
    private function remind(Domain|Service|Subscription $item, array $steps): int
    {
        /** @var Carbon $end */
        $end = $item instanceof Subscription ? $item->current_period_end : $item->expires_at;
        if ($end->isPast()) {
            return 0;
        }
        $days = (int) ceil(now()->diffInMinutes($end) / 1440);
        // Plus petit palier atteint (ex. 7 jours restants → palier 7).
        $step = collect($steps)->sort()->first(fn ($s) => $days <= $s);
        if ($step === null || ($item->reminded_days !== null && $item->reminded_days <= $step)) {
            return 0;
        }
        $item->update(['reminded_days' => $step]);
        PlatformNotifier::send($item->customer, new ExpiringSoon($item, max(1, $days)));

        return 1;
    }
}
