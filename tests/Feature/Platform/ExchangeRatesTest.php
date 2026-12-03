<?php

namespace Tests\Feature\Platform;

use App\Models\Setting;
use App\Platform\Models\Operator;
use App\Platform\Suppliers\ExchangeRates;
use App\Platform\Suppliers\SupplierPricing;
use Illuminate\Support\Facades\Http;

/** Taux de change automatiques : cours officiels du jour (Frankfurter, jamais appelé pour de vrai) + marge. */
class ExchangeRatesTest extends PlatformTestCase
{
    private const ROWS = [
        ['date' => '2026-12-03', 'base' => 'EUR', 'quote' => 'USD', 'rate' => 1.0863],
        ['date' => '2026-12-03', 'base' => 'EUR', 'quote' => 'CDF', 'rate' => 2485.05],
        ['date' => '2026-12-03', 'base' => 'EUR', 'quote' => 'XOF', 'rate' => 655.96],
    ];

    private function fakeRates(): void
    {
        Http::fake(['api.frankfurter.dev/*' => Http::response(self::ROWS)]);
    }

    public function test_official_rates_plus_margin_except_the_platform_currency(): void
    {
        // Première lecture réussie, puis service en panne.
        Http::fake(['api.frankfurter.dev/*' => Http::sequence()->push(self::ROWS)->push('erreur', 500)]);
        Setting::write(['platform_fx_margin' => '2', 'platform_supplier_rates' => ['KES' => '140']]);

        $this->assertSame(3, app(ExchangeRates::class)->refresh());
        $rates = app(SupplierPricing::class)->rates();
        $this->assertSame('1.0863', $rates['USD'], 'Le dollar reste au cours officiel : marges des offres justes.');
        $this->assertSame('2534.751', $rates['CDF'], '2 485,05 + 2 %.');
        $this->assertSame('669.0792', $rates['XOF']);
        $this->assertSame('140', $rates['KES'], 'Une devise absente de la réponse garde son taux.');
        $this->assertSame('2485.05', ExchangeRates::official()['CDF']);
        $this->assertSame('2026-12-03', ExchangeRates::lastUpdate()['date']);

        // 10 $ payés en francs congolais : cours officiel + 2 %.
        $this->assertSame(2_333_380, app(SupplierPricing::class)->convert(1000, 'USD', 'CDF'));

        $this->expectExceptionMessage('Le service des taux de change ne répond pas');
        app(ExchangeRates::class)->refresh();
    }

    public function test_console_turns_automatic_rates_on_and_the_daily_command_uses_them(): void
    {
        $this->fakeRates();
        $operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->artisan('geniuspress:suppliers', ['action' => 'rates'])->expectsOutput('Taux de change automatiques désactivés (console → Fournisseurs).')->assertSuccessful();

        $this->actingAs($operator, 'operator')->put(route('console.suppliers.settings'), [
            'low_balance' => '20', 'markup' => '30', 'fx_auto' => '1', 'fx_margin' => '3', 'rates' => ['USD' => '1.3'],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(ExchangeRates::auto());
        $this->assertSame('1.0863', app(SupplierPricing::class)->rates()['USD'], 'Le taux saisi est remplacé par le cours officiel.');
        $this->get(route('console.suppliers.index'))->assertOk()->assertSee('Taux officiels automatiques')->assertSee('officiel : 2485.05');

        $this->artisan('geniuspress:suppliers', ['action' => 'rates'])->expectsOutput('Taux de change mis à jour : 3 devise(s).')->assertSuccessful();
        $this->post(route('console.suppliers.rates'))->assertSessionHas('status');
    }
}
