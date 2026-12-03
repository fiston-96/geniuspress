<?php

namespace Tests\Feature\Platform;

use App\Platform\Console\Overview;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payout;
use App\Platform\Models\Subscription;

/** Poste de pilotage de la console : revenus, revenus récurrents, travail à traiter, état des services. */
class ConsoleOverviewTest extends PlatformTestCase
{
    public function test_dashboard_shows_revenue_recurring_and_work_to_do(): void
    {
        $customer = $this->customer(['name' => 'Amani Kahindo']);
        $order = fn (int $total, $paidAt, string $currency = 'USD') => Order::query()->forceCreate([
            'number' => 'GP-'.uniqid(), 'customer_id' => $customer->id, 'status' => 'paid', 'total' => $total, 'currency' => $currency, 'paid_at' => $paidAt,
        ]);
        $order(2000, now()->startOfMonth()->subMonth()->addDays(3));
        $order(3000, now()->startOfMonth()->addHour());
        $order(500000, now()->startOfMonth()->addHours(2), 'CDF');

        // Abonnements payés : un mensuel à 10 $, un annuel à 120 $ (10 $ par mois).
        $monthly = $this->plan(['slug' => 'pro', 'price' => 1000]);
        $yearly = $this->plan(['slug' => 'pro-an', 'price' => 12000, 'period' => 'year']);
        foreach ([$monthly, $yearly] as $plan) {
            Subscription::create(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'status' => 'active', 'current_period_end' => now()->addDays(20)]);
        }
        Payout::query()->forceCreate(['customer_id' => $customer->id, 'amount' => 500, 'currency' => 'USD', 'method' => 'mobile_money', 'mobile_operator' => 'mpesa', 'phone' => '+243000000000', 'status' => 'requested']);

        $overview = app(Overview::class);
        $months = $overview->revenueByMonth();
        $this->assertCount(12, $months);
        $this->assertSame([2000, 3000], [$months[10]['total'], $months[11]['total']]);
        $this->assertSame(50, Overview::delta(3000, 2000));
        $this->assertNull(Overview::delta(3000, 0));
        $this->assertSame(['USD' => 2000], $overview->recurring());
        $this->assertSame(1, collect($overview->todo())->firstWhere('icon', 'wallet')['count']);
        $this->assertSame(1, $overview->customers()['subscribed']);

        $operator = Operator::create(['name' => 'Fiston Ishara', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $html = $this->actingAs($operator, 'operator')->get(route('console.dashboard'))->assertOk()->getContent();
        foreach (['Fiston', 'Encaissé ce mois-ci', '+50 %', 'Revenus récurrents', 'Retraits d’affiliation à envoyer', 'Amani Kahindo', 'Encaissements sur 12 mois', 'État des services', 'plus-jakarta-sans'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }
}
