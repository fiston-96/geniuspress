<?php

namespace App\Platform\Console;

use App\Auth\GoogleOAuth;
use App\Hosting\Site;
use App\Platform\Messaging\Sms;
use App\Platform\Models\AiUsage;
use App\Platform\Models\Customer;
use App\Platform\Models\Domain;
use App\Platform\Models\Order;
use App\Platform\Models\Payout;
use App\Platform\Models\Refund;
use App\Platform\Models\Service;
use App\Platform\Models\Subscription;
use App\Platform\Payments\MonerailsGateway;
use App\Platform\Payments\PaymentManager;
use App\Platform\Suppliers\Lws\LwsClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Chiffres du poste de pilotage de la console : revenus (12 mois, mois en cours contre le
 * précédent), revenus récurrents, clients, sites hébergés, IA, travail à traiter et état des
 * services. Les regroupements se font en PHP (mêmes résultats sous MySQL et SQLite).
 */
final class Overview
{
    public function currency(): string
    {
        return (string) config('geniuspress.platform.currency', 'USD');
    }

    /**
     * Encaissements des 12 derniers mois dans la devise principale (en unités mineures),
     * du plus ancien au mois en cours.
     *
     * @return list<array{month: Carbon, total: int}>
     */
    public function revenueByMonth(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $paid = Order::query()->whereIn('status', ['paid', 'refunded'])->where('paid_at', '>=', $start)->where('currency', $this->currency())
            ->get(['paid_at', 'total']);
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $months[$month->format('Y-m')] = ['month' => $month, 'total' => 0];
        }
        foreach ($paid as $order) {
            $key = $order->paid_at->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['total'] += (int) $order->total;
            }
        }
        // Un remboursement est retiré du mois où il est fait.
        foreach (Refund::query()->where('extra', false)->where('created_at', '>=', $start)->where('currency', $this->currency())->get(['created_at', 'amount']) as $refund) {
            if (isset($months[$key = $refund->created_at->format('Y-m')])) {
                $months[$key]['total'] -= $refund->amount;
            }
        }

        return array_values($months);
    }

    /** Encaissé ce mois-ci, par devise : [devise => total]. */
    public function revenueThisMonth(): array
    {
        $totals = [];
        foreach (Order::query()->whereIn('status', ['paid', 'refunded'])->where('paid_at', '>=', now()->startOfMonth())->get(['currency', 'total']) as $order) {
            $totals[$order->currency] = ($totals[$order->currency] ?? 0) + $order->total;
        }
        foreach (Refund::query()->where('extra', false)->where('created_at', '>=', now()->startOfMonth())->get(['currency', 'amount']) as $refund) {
            $totals[$refund->currency] = ($totals[$refund->currency] ?? 0) - $refund->amount;
        }
        arsort($totals);

        return $totals;
    }

    /** Évolution en % entre deux montants (null si pas de point de comparaison). */
    public static function delta(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
    }

    /** Revenus récurrents mensuels des abonnements payés en cours, par devise. */
    public function recurring(): array
    {
        return Subscription::query()->with('plan')->whereIn('status', ['active', 'canceled'])->get()
            ->filter(fn (Subscription $s) => $s->isActive() && $s->plan && in_array($s->plan->period, ['month', 'year'], true))
            ->groupBy(fn (Subscription $s) => $s->plan->currency)
            ->map(fn ($subs) => (int) round($subs->sum(fn (Subscription $s) => $s->plan->period === 'year' ? $s->plan->price / 12 : $s->plan->price)))
            ->sortDesc()->all();
    }

    /** @return array{total: int, month: int, previous: int, subscribed: int, trials: int} */
    public function customers(): array
    {
        $month = now()->startOfMonth();
        $active = Subscription::query()->whereIn('status', ['trialing', 'active', 'canceled'])->get()->filter->isActive();

        return [
            'total' => Customer::query()->count(),
            'month' => Customer::query()->where('created_at', '>=', $month)->count(),
            'previous' => Customer::query()->whereBetween('created_at', [$month->copy()->subMonth(), $month])->count(),
            'subscribed' => $active->where('status', '!=', 'trialing')->pluck('customer_id')->unique()->count(),
            'trials' => $active->where('status', 'trialing')->count(),
        ];
    }

    /** Nouveaux clients par mois (12 derniers mois). */
    public function customersByMonth(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $counts = Customer::query()->where('created_at', '>=', $start)->get(['created_at'])
            ->countBy(fn ($c) => $c->created_at->format('Y-m'));
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $key = $start->copy()->addMonths($i)->format('Y-m');
            $out[] = (int) ($counts[$key] ?? 0);
        }

        return $out;
    }

    /** Sites hébergés : actifs, terminés, en préparation, essais qui finissent dans les 7 jours. */
    public function sites(): array
    {
        if (! Schema::hasTable('hosting_sites')) {
            return ['active' => 0, 'expired' => 0, 'provisioning' => 0, 'ending' => 0, 'paid' => 0];
        }
        $live = Site::query()->whereIn('status', [Site::STATUS_ACTIVE, Site::STATUS_EXPIRED, Site::STATUS_PROVISIONING])->get(['status', 'kind', 'expires_at']);

        return [
            'active' => $live->where('status', Site::STATUS_ACTIVE)->count(),
            'expired' => $live->where('status', Site::STATUS_EXPIRED)->count(),
            'provisioning' => $live->where('status', Site::STATUS_PROVISIONING)->count(),
            'paid' => $live->where('status', Site::STATUS_ACTIVE)->where('kind', 'paid')->count(),
            'ending' => $live->where('status', Site::STATUS_ACTIVE)->filter(fn ($s) => $s->expires_at && $s->expires_at->between(now(), now()->addDays(7)))->count(),
        ];
    }

    /** IA ce mois-ci : appels, coût réel, facturé, marge (en µ$). */
    public function ai(): array
    {
        $row = AiUsage::query()->where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('COUNT(*) as calls, COALESCE(SUM(cost), 0) as cost, COALESCE(SUM(billed), 0) as billed')->first();
        $cost = (int) ($row->cost ?? 0);
        $billed = (int) ($row->billed ?? 0);

        return ['calls' => (int) ($row->calls ?? 0), 'cost' => $cost, 'billed' => $billed, 'margin' => $billed - $cost];
    }

    /**
     * Travail en attente de l'équipe, du plus urgent au moins urgent.
     *
     * @return list<array{icon: string, label: string, count: int, url: string, tone: string}>
     */
    public function todo(): array
    {
        $items = [
            ['triangle-alert', __('Commandes à traiter'), Order::query()->needingAttention()->count(), route('console.orders.index', ['status' => 'review']), 'danger'],
            ['truck', __('Services à livrer ou à renouveler'), Service::query()->whereNotNull('pending_action')->count(), route('console.suppliers.index'), 'warning'],
            ['wallet', __('Retraits d’affiliation à envoyer'), Payout::query()->where('status', 'requested')->count(), route('console.referrals.index'), 'warning'],
            ['globe', __('Domaines qui expirent sous 30 jours'), Domain::query()->where('status', 'active')->whereBetween('expires_at', [now(), now()->addDays(30)])->count(), route('console.domains.index'), 'info'],
        ];

        return array_map(fn ($i) => ['icon' => $i[0], 'label' => $i[1], 'count' => $i[2], 'url' => $i[3], 'tone' => $i[4]], $items);
    }

    /**
     * État des services de la plateforme (bandeau du tableau de bord et barre du haut).
     *
     * @return list<array{label: string, ok: bool, detail: string, url: string}>
     */
    public function health(): array
    {
        $lws = app(LwsClient::class);
        $gateway = PaymentManager::active();
        $mailer = (string) config('mail.default');
        $integrations = route('console.integrations.index');

        return [
            ['label' => __('Paiements'), 'ok' => ($gateway === 'monerails' && MonerailsGateway::usable()) || \App\Platform\Payments\CinetPayGateway::enabled(),
                'detail' => $gateway === 'monerails' ? (MonerailsGateway::mode() === 'live' ? __('production') : __('test')) : __('prestataire de test'), 'url' => route('console.payments.index')],
            ['label' => __('IA'), 'ok' => $this->safe(fn () => app(\App\Ai\LlmGateway::class)->isConfigured()), 'detail' => 'Anthropic', 'url' => $integrations.'#ia'],
            ['label' => __('E-mails'), 'ok' => ! in_array($mailer, ['log', 'array'], true), 'detail' => $mailer, 'url' => $integrations.'#email'],
            ['label' => 'Google', 'ok' => GoogleOAuth::configured(), 'detail' => __('connexion'), 'url' => $integrations.'#google'],
            ['label' => 'SMS', 'ok' => Sms::enabled(), 'detail' => 'Africa’s Talking', 'url' => route('console.messaging.index')],
            ['label' => 'LWS', 'ok' => $lws->configured() && ! $lws->testMode(), 'detail' => $lws->configured() ? ($lws->testMode() ? __('test') : __('production')) : __('non relié'), 'url' => route('console.suppliers.index')],
        ];
    }

    private function safe(callable $check): bool
    {
        try {
            return (bool) $check();
        } catch (Throwable) {
            return false;
        }
    }
}
