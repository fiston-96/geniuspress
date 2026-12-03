<?php

namespace Tests\Feature\Platform;

use App\Platform\Ai\CreditAccount;
use App\Platform\Console\AiFinance;
use App\Platform\LicenseKeys;
use App\Platform\Models\AiUsage;
use App\Platform\Models\Operator;

/** Console → Crédits IA : ventes, consommation, coût réel, marge, par client et par site, soldes bas. */
class AiFinanceTest extends PlatformTestCase
{
    public function test_ai_finances_per_customer_and_per_site(): void
    {
        $amani = $this->customer(['name' => 'Amani Kahindo']);
        $grace = $this->customer(['name' => 'Grace Mbuyi']);
        $credits = app(CreditAccount::class);
        $credits->credit($amani, 10_000_000, 'purchase', 'Pack 10 $');
        $credits->credit($grace, 500_000, 'grant', 'Bienvenue');
        $ecole = app(LicenseKeys::class)->issue($amani, 'École Amani', 'https://ecole.geniuspress.site')['license'];
        $boutique = app(LicenseKeys::class)->issue($amani, 'Boutique Amani', 'https://boutique.test')['license'];
        $graceSite = app(LicenseKeys::class)->issue($grace, 'Grace', 'https://grace.test')['license'];

        $use = fn ($customer, $license, int $cost, int $billed, $at) => AiUsage::query()->forceCreate([
            'customer_id' => $customer->id, 'license_id' => $license->id, 'model' => 'claude', 'input_tokens' => 1000, 'output_tokens' => 500,
            'cost' => $cost, 'billed' => $billed, 'status' => 'ok', 'created_at' => $at,
        ]);
        $use($amani, $ecole, 100_000, 200_000, now()->startOfMonth()->addHour());
        $use($amani, $ecole, 100_000, 200_000, now()->startOfMonth()->addHours(2));
        $use($amani, $boutique, 50_000, 100_000, now()->startOfMonth()->addHours(3));
        $use($grace, $graceSite, 150_000, 300_000, now()->startOfMonth()->addHours(4));
        $use($grace, $graceSite, 900_000, 1_800_000, now()->subMonthNoOverflow()->startOfMonth()->addDay());
        $grace->forceFill(['ai_balance' => 20_000])->save(); // presque à sec

        $finance = new AiFinance('month');
        $totals = $finance->totals();
        $this->assertSame([800_000, 400_000, 400_000, 50, 4, 2], [$totals['billed'], $totals['cost'], $totals['margin'], $totals['rate'], $totals['calls'], $totals['customers']]);
        $this->assertSame(10_000_000, $totals['sold']);
        $this->assertSame(500_000, $totals['granted']);

        $rows = $finance->customers();
        $this->assertSame(['Amani Kahindo', 'Grace Mbuyi'], $rows->map(fn ($r) => $r['customer']->name)->all(), 'Du plus gros consommateur au plus petit.');
        $this->assertSame([500_000, 2, 10_000_000], [$rows[0]['billed'], $rows[0]['sites'], $rows[0]['bought']]);

        $sites = $finance->sitesOf($amani);
        $this->assertSame(['École Amani', 'Boutique Amani'], $sites->map(fn ($r) => $r['license']->name)->all());
        $this->assertSame([2, 400_000], [$sites[0]['calls'], $sites[0]['billed']]);

        $this->assertSame(1_800_000, (new AiFinance('last_month'))->totals()['billed']);
        $this->assertSame(['Grace Mbuyi'], $finance->lowBalances()->map(fn ($r) => $r['customer']->name)->all(), 'Solde sous une semaine d’usage.');

        $operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->actingAs($operator, 'operator')->get(route('console.credits.index'))->assertOk()
            ->assertSee('Crédits IA')->assertSee('Consommation facturée')->assertSee('Amani Kahindo')->assertSee('À relancer');
        $this->get(route('console.credits.index', ['periode' => '12m']))->assertOk();
        $this->get(route('console.customers.show', ['customer' => $amani, 'periode' => 'month']))->assertOk()
            ->assertSee('IA par site connecté')->assertSee('École Amani')->assertSee('https://boutique.test');
    }
}
