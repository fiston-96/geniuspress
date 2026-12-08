<?php

namespace Tests\Feature\Platform;

use App\Models\Setting;
use App\Platform\Models\CinetPayTest;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Payments\CinetPayClient;
use App\Platform\Payments\CinetPayTests;
use Tests\Fakes\FakesCinetPay;

/** CinetPay pour les offres de la plateforme, comptes de la console et banc d'essai du sandbox. */
class CinetPayPlatformTest extends PlatformTestCase
{
    use FakesCinetPay;

    private function operator(): Operator
    {
        return Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
    }

    public function test_a_customer_pays_an_order_on_the_cinetpay_page(): void
    {
        $this->cinetpay();
        Setting::write(['platform_cinetpay_enabled' => true]);
        $customer = $this->customer(['name' => 'Awa Koné', 'country' => 'CI']);
        $pack = $this->plan(['slug' => 'credits', 'kind' => 'ai_credits', 'period' => 'once', 'trial_days' => 0, 'price' => 6000, 'currency' => 'XOF', 'ai_credits' => 5_000_000]);
        $this->actingAs($customer, 'customer')->post(route('platform.customer.plans.buy', $pack));
        $order = Order::sole();

        $this->get(route('platform.customer.orders.show', $order))->assertOk()->assertSee('Payer avec CinetPay');
        $pay = fn () => $this->post(route('platform.customer.orders.pay', $order), ['gateway' => 'cinetpay', 'country' => 'CI']);
        $pay()->assertRedirect();
        $payment = Payment::sole();
        $this->assertMatchesRegularExpression('/^GPP-[A-Z0-9]{16}$/', $payment->reference);
        $sent = $this->cinetpayCalls('/v1/payment')->sole();
        $this->assertSame([6000, 'XOF', 'Awa', 'Koné'], [$sent['amount'], $sent['currency'], $sent['client_first_name'], $sent['client_last_name']]);

        // « Payer » de nouveau : même guichet.
        $pay()->assertRedirect('https://secure.cinetpay.net/checkout/'.$payment->reference);
        $this->assertCount(1, $this->cinetpayCalls('/v1/payment'));

        // Une notification ne suffit pas : CinetPay doit confirmer.
        $this->cinetpayNotifies($payment->reference);
        $this->assertSame('pending', $order->fresh()->status);
        $this->cinetpayStates[$payment->reference] = 'SUCCESS';
        $this->get(route('platform.customer.orders.show', $order).'?paiement=retour')->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_the_console_stores_encrypted_accounts_and_tests_them(): void
    {
        $this->cinetpay('CI');
        $this->actingAs($this->operator(), 'operator')
            ->post(route('console.payments.cinetpay.store'), ['cinetpay_country' => 'SN', 'cinetpay_key' => 'sk_live_tres_secrete_1234', 'cinetpay_password' => 'motdepasse-secret'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('tres_secrete', json_encode(Setting::read('platform_cinetpay_accounts')));
        $this->get(route('console.payments.index'))->assertOk()->assertSee('Sénégal')->assertDontSee('tres_secrete')->assertDontSee('motdepasse-secret');
        $this->assertArrayNotHasKey('platform_cinetpay_accounts', Setting::publicValues());
        $this->post(route('console.payments.cinetpay.test', 'CI'))->assertSessionHas('status');
        $this->delete(route('console.payments.cinetpay.destroy', 'SN'));
        $this->assertNull(CinetPayClient::load('SN'));
    }

    public function test_the_five_sandbox_operations_are_followed_in_the_console(): void
    {
        $this->cinetpay();
        $this->actingAs($this->operator(), 'operator');
        $this->get(route('console.payments.tests'))->assertOk()->assertSee('Opérations réussies : 0 sur 5');

        foreach (['mobile_money', 'mobile_money', 'card'] as $means) {
            $this->post(route('console.payments.tests.deposit'), ['country' => 'CI', 'means' => $means, 'amount' => 1000])->assertRedirectContains('secure.cinetpay.net');
            $test = CinetPayTest::query()->latest('id')->first();
            $this->cinetpayStates[$test->reference] = 'SUCCESS';
            $this->cinetpayNotifies($test->reference)->assertOk()->assertJson(['status' => 'succeeded']);
            $this->assertNotNull($test->fresh()->notified_at);
        }
        $withdraw = fn () => $this->post(route('console.payments.tests.withdraw'), ['country' => 'CI', 'method' => 'OM_CI', 'phone' => '+225 07 07 07 07 00', 'withdraw_amount' => 500]);
        $withdraw()->assertSessionHasNoErrors();
        // Réponse perdue : l'essai reste en attente, puis se vérifie.
        $this->cinetpayTransfer = 'lost';
        $withdraw()->assertSessionHasNoErrors();
        $last = CinetPayTest::query()->latest('id')->first();
        $this->assertSame('pending', $last->status);
        $this->cinetpayStates[$last->reference] = 'SUCCESS';
        $this->post(route('console.payments.tests.check', $last))->assertSessionHasNoErrors();

        $progress = app(CinetPayTests::class)->progress('CI');
        $this->assertSame(5, $progress['total']);
        $this->assertNotContains(false, array_column($progress['steps'], 'done'));
        $this->get(route('console.payments.tests'))->assertSee('Opérations réussies : 5 sur 5');
    }

    public function test_the_bench_works_in_production_with_a_test_key_that_sells_nothing(): void
    {
        $this->cinetpay();
        Setting::write(['platform_cinetpay_enabled' => true]);
        $this->app['env'] = 'production';
        config(['geniuspress.platform.sandbox' => false]);
        $this->assertSame([], CinetPayClient::countries());

        $test = app(CinetPayTests::class)->deposit('CI', 'mobile_money', 1000, $this->operator());
        $this->cinetpayStates[$test->reference] = 'SUCCESS';
        $this->cinetpayNotifies($test->reference)->assertOk();
        $this->assertSame('succeeded', $test->fresh()->status);
    }

    public function test_the_bench_refuses_a_production_key_and_unknown_notifications(): void
    {
        $this->cinetpay('CI', 'sk_live_cle_factice');
        $this->actingAs($this->operator(), 'operator')->post(route('console.payments.tests.deposit'), ['country' => 'CI', 'means' => 'card', 'amount' => 1000])->assertSessionHasErrors('country');
        $this->cinetpayNotifies('GPT-ABCDEFGHIJKLMNOP')->assertNotFound();
        $this->cinetpayNotifies('GPM-ABCDEFGHIJKLMNOP')->assertNotFound();
        $this->cinetpayNotifies('GPR-ABCDEFGHIJKLMNOP')->assertNotFound();
        $this->assertCount(0, $this->cinetpayCalls('/v1/payment'));
    }
}
