<?php

namespace App\Platform\Console;

use App\Platform\Models\AiUsage;
use App\Platform\Models\CreditTransaction;
use App\Platform\Models\Customer;
use App\Platform\Models\License;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Finances de l'IA sur une période (console → Crédits IA) : crédits vendus et offerts, consommation
 * facturée, coût réel chez Anthropic, marge, crédits prépayés restants (dus aux clients), détail par
 * client et par site connecté. Montants en µ$ (crédits IA).
 */
final class AiFinance
{
    public const PERIODS = ['month', 'last_month', '30d', '12m', 'all'];

    public readonly Carbon $from;

    public readonly Carbon $to;

    public function __construct(public readonly string $period = 'month')
    {
        [$this->from, $this->to] = match ($period) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()],
            '30d' => [now()->subDays(30)->startOfDay(), now()],
            '12m' => [now()->subMonths(11)->startOfMonth(), now()],
            'all' => [Carbon::create(2000), now()],
            default => [now()->startOfMonth(), now()],
        };
    }

    public static function labels(): array
    {
        return ['month' => __('Ce mois-ci'), 'last_month' => __('Mois dernier'), '30d' => __('30 derniers jours'), '12m' => __('12 derniers mois'), 'all' => __('Depuis le début')];
    }

    private function usages()
    {
        return AiUsage::query()->where('created_at', '>=', $this->from)->where('created_at', '<', $this->to->copy()->addSecond());
    }

    /** @return array{sold: int, granted: int, billed: int, cost: int, margin: int, rate: ?int, calls: int, customers: int, outstanding: int} */
    public function totals(): array
    {
        $usage = $this->usages()->selectRaw('COUNT(*) as calls, COALESCE(SUM(cost), 0) as cost, COALESCE(SUM(billed), 0) as billed, COUNT(DISTINCT customer_id) as customers')->first();
        $credits = CreditTransaction::query()->where('created_at', '>=', $this->from)->where('created_at', '<', $this->to->copy()->addSecond())
            ->whereIn('kind', ['purchase', 'grant'])->selectRaw('kind, COALESCE(SUM(amount), 0) as total')->groupBy('kind')->pluck('total', 'kind');
        $billed = (int) $usage->billed;
        $cost = (int) $usage->cost;

        return [
            'sold' => (int) ($credits['purchase'] ?? 0),
            'granted' => (int) ($credits['grant'] ?? 0),
            'billed' => $billed,
            'cost' => $cost,
            'margin' => $billed - $cost,
            'rate' => $billed > 0 ? (int) round(($billed - $cost) / $billed * 100) : null,
            'calls' => (int) $usage->calls,
            'customers' => (int) $usage->customers,
            // Crédits prépayés encore sur les comptes : de l'IA déjà payée, pas encore consommée.
            'outstanding' => (int) Customer::query()->where('ai_balance', '>', 0)->sum('ai_balance'),
        ];
    }

    /**
     * Consommation facturée et coût par jour (périodes courtes) ou par mois.
     *
     * @return list<array{label: string, billed: int, cost: int}>
     */
    public function series(): array
    {
        $daily = $this->from->diffInDays($this->to) <= 31;
        $format = $daily ? 'Y-m-d' : 'Y-m';
        $buckets = [];
        $cursor = $this->period === 'all'
            ? Carbon::instance(AiUsage::query()->min('created_at') ? Carbon::parse(AiUsage::query()->min('created_at')) : now())->startOfMonth()
            : $this->from->copy();
        while ($cursor->lte($this->to)) {
            $buckets[$cursor->format($format)] = ['label' => $daily ? $cursor->translatedFormat('j M') : $cursor->translatedFormat('M Y'), 'billed' => 0, 'cost' => 0];
            $daily ? $cursor->addDay() : $cursor->addMonthNoOverflow();
        }
        foreach ($this->usages()->get(['created_at', 'billed', 'cost']) as $usage) {
            $key = $usage->created_at->format($format);
            if (isset($buckets[$key])) {
                $buckets[$key]['billed'] += (int) $usage->billed;
                $buckets[$key]['cost'] += (int) $usage->cost;
            }
        }

        return array_values($buckets);
    }

    /** Clients de la période, du plus gros consommateur au plus petit, avec leurs sites connectés. */
    public function customers(): Collection
    {
        $rows = $this->usages()->selectRaw('customer_id, COUNT(*) as calls, COALESCE(SUM(input_tokens), 0) + COALESCE(SUM(output_tokens), 0) as tokens, COALESCE(SUM(cost), 0) as cost, COALESCE(SUM(billed), 0) as billed, MAX(created_at) as last_at')
            ->groupBy('customer_id')->get()->keyBy('customer_id');
        $bought = CreditTransaction::query()->where('created_at', '>=', $this->from)->where('kind', 'purchase')
            ->selectRaw('customer_id, SUM(amount) as total')->groupBy('customer_id')->pluck('total', 'customer_id');
        $sites = License::query()->where('status', 'active')->selectRaw('customer_id, COUNT(*) as n')->groupBy('customer_id')->pluck('n', 'customer_id');

        return Customer::query()->whereIn('id', $rows->keys())->get()->map(fn (Customer $c) => [
            'customer' => $c,
            'calls' => (int) $rows[$c->id]->calls,
            'tokens' => (int) $rows[$c->id]->tokens,
            'billed' => (int) $rows[$c->id]->billed,
            'cost' => (int) $rows[$c->id]->cost,
            'margin' => (int) $rows[$c->id]->billed - (int) $rows[$c->id]->cost,
            'bought' => (int) ($bought[$c->id] ?? 0),
            'sites' => (int) ($sites[$c->id] ?? 0),
            'last_at' => $rows[$c->id]->last_at ? Carbon::parse($rows[$c->id]->last_at) : null,
        ])->sortByDesc('billed')->values();
    }

    /**
     * Clients actifs ces 30 derniers jours dont le solde couvre moins d'une semaine d'usage : à relancer
     * avant que leur assistant IA ne s'arrête.
     */
    public function lowBalances(): Collection
    {
        $usage = AiUsage::query()->where('created_at', '>=', now()->subDays(30))->where('status', 'ok')
            ->selectRaw('customer_id, COALESCE(SUM(billed), 0) as billed')->groupBy('customer_id')->pluck('billed', 'customer_id');

        return Customer::query()->whereIn('id', $usage->keys())->get()
            ->map(fn (Customer $c) => ['customer' => $c, 'weekly' => (int) round($usage[$c->id] / 30 * 7)])
            ->filter(fn ($row) => $row['weekly'] > 0 && $row['customer']->ai_balance < $row['weekly'])
            ->sortBy(fn ($row) => $row['customer']->ai_balance)->values();
    }

    /** Consommation par site connecté d'un client (période en cours de la page). */
    public function sitesOf(Customer $customer): Collection
    {
        $rows = $this->usages()->where('customer_id', $customer->id)
            ->selectRaw('license_id, COUNT(*) as calls, COALESCE(SUM(cost), 0) as cost, COALESCE(SUM(billed), 0) as billed, MAX(created_at) as last_at')
            ->groupBy('license_id')->get()->keyBy('license_id');

        return $customer->licenses()->get()->map(fn (License $l) => [
            'license' => $l,
            'calls' => (int) ($rows[$l->id]->calls ?? 0),
            'billed' => (int) ($rows[$l->id]->billed ?? 0),
            'cost' => (int) ($rows[$l->id]->cost ?? 0),
            'last_at' => isset($rows[$l->id]) && $rows[$l->id]->last_at ? Carbon::parse($rows[$l->id]->last_at) : $l->last_used_at,
        ])->filter(fn ($row) => $row['license']->isActive() || $row['calls'] > 0)->sortByDesc('billed')->values();
    }
}
