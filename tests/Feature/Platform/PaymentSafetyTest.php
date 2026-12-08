<?php

namespace Tests\Feature\Platform;

use App\Models\Page;
use App\Models\Setting;
use App\Platform\Checkout;
use App\Platform\Models\Customer;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Models\Refund;
use App\Platform\Models\TldPrice;
use App\Platform\Notifications\OrderDelivered;
use App\Platform\Notifications\OrderNeedsAttention;
use App\Platform\Notifications\OrderPaid;
use App\Platform\Notifications\OrderRefunded;
use App\Platform\OrderFulfiller;
use App\Platform\Payments\PaymentManager;
use App\Platform\Referrals\Wallet;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/** Aucun argent perdu de vue : réponses perdues, doublons, reprises, annulations, remboursements. */
class PaymentSafetyTest extends PlatformTestCase
{
    private Operator $operator;

    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Notification::fake();
        $this->operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->buyer = $this->customer(['country' => 'CD']);
    }

    /** Commande d'un pack de crédits IA. */
    private function order(string $currency = 'USD', int $price = 1000): Order
    {
        $pack = \App\Platform\Models\Plan::query()->firstWhere('slug', 'pack-'.$currency)
            ?? $this->plan(['slug' => 'pack-'.$currency, 'kind' => 'ai_credits', 'period' => 'once', 'trial_days' => 0, 'price' => $price, 'currency' => $currency, 'ai_credits' => 5_000_000]);

        return app(Checkout::class)->forPlan($this->buyer, $pack);
    }

    private function payment(Order $order, array $attrs = []): Payment
    {
        return Payment::create($attrs + ['order_id' => $order->id, 'gateway' => 'sandbox', 'method' => 'card', 'reference' => 'GPP-'.uniqid(), 'status' => 'pending', 'amount' => $order->total, 'currency' => $order->currency]);
    }

    private function succeed(Payment $payment): Payment
    {
        app(PaymentManager::class)->gateway('sandbox')->simulate($payment, true);

        return app(Checkout::class)->confirm($payment);
    }

    private function monerails(): void
    {
        config([
            'geniuspress.platform.payment_gateway' => 'monerails',
            'geniuspress.platform.monerails.base_url' => 'https://monerails.test/v1',
            'geniuspress.platform.monerails.key' => 'mr_test_cle_factice',
        ]);
    }

    public function test_a_lost_answer_keeps_the_payment_pending_until_it_is_found_again(): void
    {
        $this->monerails();
        $order = $this->order('CDF', 2_500_000);
        $found = [];
        Http::fake(function ($request) use (&$found) {
            if ($request->method() === 'POST') {
                throw new \Illuminate\Http\Client\ConnectionException('coupure');
            }

            return str_contains($request->url(), '/operators') ? Http::response([], 500) : Http::response(['data' => $found]);
        });
        $details = ['method' => 'mobile_money', 'operator' => 'MPESA', 'phone' => '+243812345678'];
        $this->actingAs($this->buyer, 'customer')->post(route('platform.customer.orders.pay', $order), $details)->assertSessionHasNoErrors();
        $payment = Payment::sole();
        $this->assertSame('pending', $payment->status);

        // Second essai tout de suite au même numéro : refusé, la première demande est peut-être sur le téléphone.
        $this->post(route('platform.customer.orders.pay', $order), $details)->assertSessionHasErrors('payment');
        $this->assertSame(1, Payment::count());

        // Le client a validé : la tâche planifiée retrouve l'encaissement par notre référence.
        $found[] = ['id' => 'col_9', 'status' => 'succeeded', 'client_reference' => $payment->reference, 'amount' => $payment->amount, 'currency' => 'CDF'];
        $this->travel(5)->minutes();
        $this->artisan('geniuspress:payments')->assertSuccessful();
        $this->assertSame(['paid', 'succeeded', 'col_9'], [$order->fresh()->status, $payment->fresh()->status, $payment->fresh()->gateway_reference]);
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance);

        // Rien de plus au passage suivant.
        $this->artisan('geniuspress:payments');
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance);
    }

    public function test_a_second_payment_is_flagged_and_given_back_without_touching_the_order(): void
    {
        $order = $this->order();
        $first = $this->payment($order);
        $second = $this->payment($order, ['status' => 'failed']);
        $this->succeed($first);
        $this->succeed($second); // classé « échoué », puis validé tard sur le téléphone

        $this->assertNull($first->fresh()->review);
        $this->assertSame(['succeeded', 'duplicate'], [$second->fresh()->status, $second->fresh()->review]);
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance, 'Livrée une seule fois.');
        Notification::assertSentToTimes($this->operator, OrderNeedsAttention::class, 1);

        $this->actingAs($this->operator, 'operator')->get(route('console.orders.index', ['status' => 'review']))->assertOk()->assertSee($order->number);
        $this->get(route('console.orders.show', $order))->assertOk()->assertSee('Payée deux fois')->assertDontSee('Accepter et livrer');
        $this->post(route('console.orders.payments.accept', [$order, $second]))->assertSessionHasErrors('order');
        $this->post(route('console.orders.payments.refund', [$order, $second]), ['reference' => 'RENDU-1'])->assertSessionHasNoErrors();

        $this->assertSame('settled', $second->fresh()->review);
        $this->assertSame(['paid', 0], [$order->fresh()->status, $order->fresh()->refunded]);
        $this->assertTrue(Refund::sole()->extra);
        Notification::assertSentToTimes($this->buyer, OrderRefunded::class, 1);
        $this->post(route('console.orders.payments.refund', [$order, $second]), ['reference' => 'RENDU-2'])->assertSessionHasErrors('order');
        $this->get(route('console.orders.index', ['status' => 'review']))->assertDontSee($order->number);
    }

    public function test_money_received_after_cancellation_waits_for_the_operator(): void
    {
        $order = $this->order();
        $payment = $this->payment($order);
        $this->actingAs($this->operator, 'operator')->post(route('console.orders.cancel', $order), ['reason' => 'Demande du client'])->assertSessionHasNoErrors();
        $this->assertSame('canceled', $order->fresh()->status);

        $this->succeed($payment);
        $this->assertSame(['canceled', 'canceled'], [$order->fresh()->status, $payment->fresh()->review]);
        $this->assertSame(0, $this->buyer->fresh()->ai_balance);

        $this->get(route('console.orders.show', $order))->assertSee('Accepter et livrer');
        $this->post(route('console.orders.payments.accept', [$order, $payment]))->assertSessionHasNoErrors();
        $this->assertSame(['paid', null], [$order->fresh()->status, $payment->fresh()->review]);
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance);
    }

    public function test_canceling_checks_the_pending_payments_first(): void
    {
        $order = $this->order();
        app(PaymentManager::class)->gateway('sandbox')->simulate($this->payment($order), true);

        $this->actingAs($this->operator, 'operator')->post(route('console.orders.cancel', $order), ['reason' => 'Trop tard'])->assertSessionHasErrors('order');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_an_interrupted_order_is_resumed_but_a_supplier_purchase_is_never_repeated(): void
    {
        $order = $this->order();
        $this->payment($order, ['status' => 'succeeded']);
        $order->update(['status' => 'paid', 'paid_at' => now()->subHour()]); // arrêt du serveur avant la livraison

        TldPrice::create(['tld' => 'org', 'register_price' => 1500, 'renew_price' => 1500, 'currency' => 'USD', 'active' => true]);
        $this->buyer->update(['address' => '1 rue du Lac', 'city' => 'Goma', 'phone' => '+243812345678']);
        $domain = app(Checkout::class)->forDomain($this->buyer, 'mon-asso.org');
        $domain->update(['status' => 'paid', 'paid_at' => now()->subHour()]);
        $domain->items()->update(['started_at' => now()->subHour()]);

        $this->artisan('geniuspress:payments')->assertSuccessful();
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance);
        $this->assertNotNull($order->fresh()->processed_at);
        $this->assertSame(0, $this->buyer->domains()->count());
        $this->assertStringContainsString('Livraison interrompue', $domain->items()->sole()->error);
        Notification::assertSentToTimes($this->operator, OrderNeedsAttention::class, 1);
        Notification::assertSentTo($this->buyer, OrderPaid::class);

        // Relance par l'exploitant, après contrôle : le client apprend que tout est prêt.
        $this->actingAs($this->operator, 'operator')->post(route('console.orders.deliver', $domain))->assertSessionHas('status', 'Commande livrée.');
        $this->assertSame('mon-asso.org', $this->buyer->domains()->sole()->name);
        Notification::assertSentToTimes($this->buyer, OrderDelivered::class, 1);
    }

    public function test_orders_never_paid_are_canceled_after_two_weeks(): void
    {
        $old = $this->order();
        $this->travel(Checkout::ORDER_DAYS + 1)->days();
        $recent = $this->order();
        $this->artisan('geniuspress:payments');
        $this->assertSame(['canceled', 'pending'], [$old->fresh()->status, $recent->fresh()->status]);

        $this->actingAs($this->buyer, 'customer')->get(route('platform.customer.orders.show', $old))->assertOk()->assertSee('Cette commande est annulée');
    }

    public function test_operator_records_a_payment_received_outside_the_site(): void
    {
        $order = $this->order();
        $this->actingAs($this->operator, 'operator')->post(route('console.orders.paid', $order), ['reference' => 'VIREMENT 77'])->assertSessionHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame(['manual', 'VIREMENT 77', 'succeeded'], [$payment->gateway, $payment->gateway_reference, $payment->status]);
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance);
        $this->post(route('console.orders.paid', $order), ['reference' => 'ENCORE'])->assertSessionHasErrors('order');
        $this->get(route('console.orders.show', $order))->assertOk()->assertSee('VIREMENT 77');
    }

    public function test_partial_then_full_refund_with_credit_notes(): void
    {
        Setting::write(['platform_invoice' => ['name' => 'Vendeur Test', 'address' => '1 rue du Test', 'registration' => 'RC 1', 'tax_rate' => 0]]);
        $order = $this->order();
        $this->succeed($this->payment($order));
        $this->actingAs($this->operator, 'operator');
        $url = route('console.orders.refund', $order);

        $this->post($url, ['amount' => '4', 'reason' => 'Geste commercial'])->assertSessionHasErrors('order'); // sans référence
        $this->post($url, ['amount' => '11', 'reference' => 'R0', 'reason' => 'Trop'])->assertSessionHasErrors('order');
        $this->post($url, ['amount' => '4', 'reference' => 'R1', 'reason' => 'Geste commercial'])->assertSessionHasNoErrors();
        $this->assertSame(['paid', 400], [$order->fresh()->status, $order->fresh()->refunded]);
        $this->assertSame(5_000_000, $this->buyer->fresh()->ai_balance, 'Rien n’est repris sans la case.');

        $this->post($url, ['amount' => '6', 'reference' => 'R2', 'reason' => 'Rétractation', 'stop' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['refunded', 1000], [$order->fresh()->status, $order->fresh()->refunded]);
        $this->assertSame(0, $this->buyer->fresh()->ai_balance);
        $this->post($url, ['amount' => '1', 'reference' => 'R3', 'reason' => 'Encore'])->assertSessionHasErrors('order');

        $year = now()->format('Y');
        $this->assertSame(["A-$year-00001", "A-$year-00002"], Refund::query()->orderBy('id')->pluck('number')->all());
        $this->get(route('console.dashboard'))->assertOk();
        $this->assertSame(['USD' => 0], app(\App\Platform\Console\Overview::class)->revenueThisMonth());

        // Le client voit ses remboursements, ses avoirs et garde sa facture ; pas un autre client.
        $note = route('platform.customer.orders.credit-note', [$order, Refund::query()->first()]);
        $this->actingAs($this->buyer, 'customer')->get(route('platform.customer.orders.show', $order))->assertOk()->assertSee('Remboursée')->assertSee("A-$year-00001");
        $this->assertStringStartsWith('%PDF', $this->get($note)->assertOk()->getContent());
        $this->get(route('platform.customer.orders.invoice', $order))->assertOk();
        $this->actingAs($this->customer(), 'customer')->get($note)->assertNotFound();
    }

    public function test_an_order_paid_with_the_wallet_is_refunded_to_the_wallet(): void
    {
        $wallet = app(Wallet::class);
        $wallet->credit($this->buyer, 1500, 'USD', 'adjustment', 'Test');
        $order = $this->order();
        $this->actingAs($this->buyer, 'customer')->post(route('platform.customer.orders.pay', $order), ['method' => 'wallet'])->assertSessionHasNoErrors();
        $this->assertSame([500, 'paid'], [$wallet->balance($this->buyer, 'USD'), $order->fresh()->status]);

        $this->actingAs($this->operator, 'operator')->post(route('console.orders.refund', $order), ['amount' => '10', 'reason' => 'Rétractation'])->assertSessionHasNoErrors();
        $this->assertSame([1500, 'refunded'], [$wallet->balance($this->buyer, 'USD'), $order->fresh()->status]);
    }

    public function test_a_different_amount_alerts_the_operator(): void
    {
        $order = $this->order();
        $payment = $this->payment($order, ['amount' => 100]);
        app(OrderFulfiller::class)->paid($payment);
        $this->assertSame(['pending', 'mismatch'], [$order->fresh()->status, $payment->fresh()->review]);
        Notification::assertSentToTimes($this->operator, OrderNeedsAttention::class, 1);

        $this->actingAs($this->operator, 'operator')->post(route('console.orders.payments.refund', [$order, $payment]), ['reference' => 'R', 'amount' => '0.80'])->assertSessionHasNoErrors();
        $this->assertSame(80, Refund::sole()->amount);
    }

    public function test_terms_are_accepted_once_the_page_is_published(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer, 'customer')->get(route('platform.customer.orders.show', $order))->assertDontSee('name="terms"', false);

        Page::create(['title' => 'Conditions', 'slug' => 'conditions-generales', 'locale' => 'fr', 'status' => 'published', 'content' => ['version' => 2, 'elements' => []]]);
        $this->get(route('platform.customer.orders.show', $order))->assertSee('name="terms"', false);
        $pay = ['method' => 'card'];
        $this->post(route('platform.customer.orders.pay', $order), $pay)->assertSessionHasErrors('terms');
        $this->assertSame(0, Payment::count());
        $this->post(route('platform.customer.orders.pay', $order), $pay + ['terms' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull($order->fresh()->terms_accepted_at);

        auth('customer')->logout();
        $this->get(route('platform.register'))->assertOk()->assertSee('name="terms"', false);
        $form = ['name' => 'Neema', 'email' => 'neema@test.local', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1'];
        $this->post(route('platform.register'), $form)->assertSessionHasErrors('terms');
        $this->post(route('platform.register'), $form + ['terms' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull(Customer::query()->firstWhere('email', 'neema@test.local')->terms_accepted_at);
    }
}
