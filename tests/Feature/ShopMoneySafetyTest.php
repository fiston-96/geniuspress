<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Order;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\Sale;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\Orders;
use App\Commerce\Payments;
use App\Commerce\Registers;
use App\Commerce\Stock;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ShopPaymentIssue;
use App\Site\Permalinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Audit, lot 3 : aucun argent de la boutique n'est perdu, tout ce qui est reçu peut être rendu. */
class ShopMoneySafetyTest extends TestCase
{
    use RefreshDatabase;

    private Location $store;

    private Product $shirt;

    private User $admin;

    /** États successifs de la session Stripe, par identifiant. */
    private array $stripe = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        Http::preventStrayRequests();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani']);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $this->shirt = Product::create(['name' => 'Chemise en wax', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 25, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'online' => true]);
        Stock::move($this->shirt, $this->store->id, 1, StockMovement::INITIAL);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_ADMIN]);
        Setting::write(['shop_online' => [
            'enabled' => true, 'location_id' => $this->store->id, 'delivery' => false, 'pickup' => true,
            'pickup_locations' => [$this->store->id], 'cod' => true, 'manual' => false,
        ]]);
        Gateways::save('stripe', ['enabled' => '1', 'secret_key' => 'sk_test_cle_de_test_1234']);
        $count = 0;
        Http::fake(function ($request) use (&$count) {
            if ($request->url() === 'https://api.stripe.com/v1/checkout/sessions') {
                $id = 'cs_test_'.(++$count);
                $this->stripe[$id] ??= 'unpaid';

                return Http::response(['id' => $id, 'url' => 'https://checkout.stripe.com/c/pay/'.$id]);
            }
            $id = basename(parse_url($request->url(), PHP_URL_PATH));
            $paid = ($this->stripe[$id] ?? 'unpaid') === 'paid';

            return Http::response(['id' => $id, 'payment_status' => $paid ? 'paid' : 'unpaid', 'status' => $paid ? 'complete' : 'open', 'currency' => 'usd', 'amount_total' => 2500]);
        });
    }

    /** Commande payée par Stripe (page de paiement ouverte, pas encore payée). */
    private function stripeOrder(): Order
    {
        $this->postJson(route('shop.cart'), ['action' => 'add', 'product' => $this->shirt->id, 'quantity' => 1]);
        $this->post(route('shop.checkout'), [
            'name' => 'Grace Mukendi', 'email' => 'grace@example.com', 'phone' => '+243 810 000 000',
            'delivery_choice' => 'p'.$this->store->id, 'payment' => 'stripe',
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function back(Order $order)
    {
        return $this->get(Permalinks::order($order).'?paiement=retour');
    }

    public function test_paid_online_but_sold_at_the_till_meanwhile_keeps_the_money_and_warns(): void
    {
        $order = $this->stripeOrder();
        // Le dernier article part en caisse pendant que le client paie.
        Stock::move($this->shirt, $this->store->id, -1, StockMovement::ADJUSTMENT);
        $this->stripe['cs_test_1'] = 'paid';

        $this->back($order)->assertOk();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertNull($order->sale_id, 'Pas de facture sans stock.');
        $this->assertEquals(25, Payment::query()->where('customer_id', $order->customer_id)->sum('amount'));
        $this->assertEquals(-25, Customer::query()->findOrFail($order->customer_id)->balance());
        Notification::assertSentTo($this->admin, ShopPaymentIssue::class);

        // Le stock revient : la commande est confirmée et l'acompte imputé sur la facture.
        Stock::move($this->shirt, $this->store->id, 1, StockMovement::ADJUSTMENT);
        Orders::confirm($order, $this->admin);
        $this->assertEquals(0, Sale::query()->findOrFail($order->fresh()->sale_id)->due());
    }

    public function test_a_payment_after_cancellation_is_kept_then_refunded_from_the_customer(): void
    {
        $order = $this->stripeOrder();
        Orders::cancel($order, $this->admin);
        $this->stripe['cs_test_1'] = 'paid';

        $this->back($order)->assertOk();
        $customer = Customer::query()->findOrFail($order->customer_id);
        $this->assertEquals(-25, $customer->balance());
        Notification::assertSentTo($this->admin, ShopPaymentIssue::class);
        // Une seconde vérification n'enregistre rien de plus.
        $this->back($order);
        $this->assertSame(1, Payment::query()->where('direction', 'in')->count());

        // Remboursement depuis la fiche client : jamais plus que l'avance.
        $this->actingAs($this->admin)->post(route('admin.shop.customers.refund', $customer), ['amount' => 30, 'method' => 'mobile_money'])->assertSessionHasErrors('amount');
        $this->post(route('admin.shop.customers.refund', $customer), ['amount' => 25, 'method' => 'mobile_money'])->assertSessionHasNoErrors();
        $this->assertEquals(0, $customer->balance());

        // L'argent rendu ne paie pas un achat suivant.
        $sale = new Sale(['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id]);
        $sale->forceFill(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'status' => Sale::DRAFT, 'user_id' => $this->admin->id])->save();
        Stock::move($this->shirt, $this->store->id, 1, StockMovement::ADJUSTMENT);
        \App\Commerce\Sales::fill($sale, [['product_id' => $this->shirt->id, 'packaging_id' => null, 'label' => 'Chemise', 'factor' => 1.0, 'quantity' => 1.0, 'unit_price' => 25.0, 'discount' => 0.0, 'tax_rate' => 0.0, 'unit_cost' => 0.0, 'serials' => null] + \App\Commerce\Sales::amounts(1, 25, 0, 0, false)]);
        \App\Commerce\Sales::validate($sale, $this->admin, true);
        Payments::allocate($customer);
        $this->assertEquals(25, $sale->fresh()->due());
        $this->assertEquals(25, $customer->balance());
    }

    public function test_a_payment_made_on_an_older_page_is_found(): void
    {
        $order = $this->stripeOrder();
        // Le client rouvre une page de paiement, puis paie finalement sur la première.
        $this->post(route('shop.pay', $order->token))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_2');
        $this->assertSame('cs_test_2', $order->fresh()->payment_reference);
        $this->stripe['cs_test_1'] = 'paid';

        $this->back($order)->assertOk();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertEquals(0, Sale::query()->findOrFail($order->sale_id)->due());
        $this->assertSame('cs_test_2', $order->payment_reference, 'La tentative en cours ne change pas.');

        // Et si la seconde page est payée aussi : second paiement gardé au crédit du client, à rembourser.
        $this->stripe['cs_test_2'] = 'paid';
        $this->back($order);
        $this->assertSame(2, Payment::query()->where('direction', 'in')->count());
        $this->assertEquals(-25, Customer::query()->findOrFail($order->customer_id)->balance());
    }

    public function test_an_order_paid_from_its_invoice_is_paid_online_too(): void
    {
        $order = $this->stripeOrder();
        $order = Orders::confirm($order, $this->admin);
        $sale = Sale::query()->findOrFail($order->sale_id);
        $this->actingAs($this->admin)->post(route('admin.shop.sales.pay', $sale), ['amount' => 25, 'method' => 'cash'])->assertSessionHasNoErrors();

        $this->assertTrue($order->fresh()->isPaid(), 'Le client ne peut plus payer une seconde fois en ligne.');
        $this->post(route('shop.pay', $order->token))->assertRedirect(Permalinks::order($order));
    }

    public function test_cash_received_for_an_order_goes_into_the_open_till(): void
    {
        $this->postJson(route('shop.cart'), ['action' => 'add', 'product' => $this->shirt->id, 'quantity' => 1]);
        $this->post(route('shop.checkout'), ['name' => 'Grace', 'email' => 'grace@example.com', 'phone' => '+243 810 000 000', 'delivery_choice' => 'p'.$this->store->id, 'payment' => 'cod']);
        $order = Order::query()->firstOrFail();
        $session = Registers::open(Register::create(['location_id' => $this->store->id, 'name' => 'Caisse 1']), $this->admin, 50);

        $this->actingAs($this->admin)->post(route('admin.shop.orders.pay', $order), ['method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertEquals(75, Registers::expectedCash($session));
    }

    public function test_unpaid_online_orders_release_their_stock_after_the_delay(): void
    {
        $order = $this->stripeOrder();
        $this->assertEquals(0, \App\Commerce\Online\Catalog::available($this->shirt), 'Réservé par la commande.');
        $this->artisan('geniuspress:shop-orders')->assertSuccessful();
        $this->assertSame(Order::NEW, $order->fresh()->status, 'Pas avant le délai.');

        $this->travel(49)->hours();
        $this->artisan('geniuspress:shop-orders')->assertSuccessful();
        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertEquals(1, \App\Commerce\Online\Catalog::available($this->shirt));

        // Payée finalement : l'argent n'est pas perdu, il attend d'être rendu.
        $this->stripe['cs_test_1'] = 'paid';
        $this->back($order);
        $this->assertEquals(-25, Customer::query()->findOrFail($order->customer_id)->balance());
    }

    public function test_an_order_paid_just_before_the_delay_is_not_cancelled(): void
    {
        $order = $this->stripeOrder();
        $this->stripe['cs_test_1'] = 'paid'; // payée, mais le client n'est jamais revenu sur le site
        $this->travel(49)->hours();
        $this->artisan('geniuspress:shop-orders')->assertSuccessful();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertNotSame(Order::CANCELLED, $order->status);
    }

    /** Facture validée pour le client (dette), sans paiement. */
    private function invoice(Customer $customer, float $price): Sale
    {
        $sale = new Sale(['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id]);
        $sale->forceFill(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'status' => Sale::DRAFT, 'user_id' => $this->admin->id])->save();
        Stock::move($this->shirt, $this->store->id, 1, StockMovement::ADJUSTMENT);
        \App\Commerce\Sales::fill($sale, [['product_id' => $this->shirt->id, 'packaging_id' => null, 'label' => 'Chemise', 'factor' => 1.0, 'quantity' => 1.0, 'unit_price' => $price, 'discount' => 0.0, 'tax_rate' => 0.0, 'unit_cost' => 0.0, 'serials' => null] + \App\Commerce\Sales::amounts(1, $price, 0, 0, false)]);

        return \App\Commerce\Sales::validate($sale, $this->admin, true);
    }

    public function test_a_credit_note_on_a_paid_sale_pays_the_next_debts(): void
    {
        $customer = Customer::create(['name' => 'Boutique Mama Neema']);
        $paid = $this->invoice($customer, 40);
        Payments::forSale($paid, 40, 'cash', $this->admin);
        $later = $this->invoice($customer, 30);
        $this->assertEquals(30, $customer->balance());

        // Retour de la première vente (payée) : les 40 rendus en avoir paient la facture suivante.
        \App\Commerce\Sales::cancel($paid->fresh(), $this->admin);
        $this->assertEquals(0, $later->fresh()->due());
        $this->assertEquals(10, \App\Commerce\Sales::refundable($paid->fresh()), 'Le reste (10) peut toujours être rendu.');
        $this->assertEquals(-10, $customer->balance());
        $this->assertEquals(40, Payment::query()->where('customer_id', $customer->id)->whereNull('cancelled_at')->sum('amount'), 'Aucun argent créé ni perdu.');

        // Une nouvelle dette prend le reste.
        $third = $this->invoice($customer, 15);
        Payments::allocate($customer);
        $this->assertEquals(5, $third->fresh()->due());
        $this->assertEquals(0, \App\Commerce\Sales::refundable($paid->fresh()));
    }

    public function test_a_partly_delivered_purchase_can_be_closed(): void
    {
        $supplier = \App\Commerce\Models\Supplier::create(['name' => 'Bralima']);
        $this->actingAs($this->admin)->post(route('admin.shop.purchases.store'), [
            'supplier_id' => $supplier->id, 'location_id' => $this->store->id, 'then' => 'order',
            'lines' => [['product_id' => $this->shirt->id, 'quantity' => '10', 'unit_cost' => '10', 'tax_rate' => '10']],
        ]);
        $purchase = \App\Commerce\Models\Purchase::query()->firstOrFail();
        $line = $purchase->lines->first();
        $this->post(route('admin.shop.purchases.receive', $purchase), ['received' => [$line->id => '6']]);
        $this->post(route('admin.shop.purchases.pay', $purchase), ['amount' => 50, 'method' => 'cash']);
        $this->assertEquals(60, $purchase->fresh()->due());

        $this->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee(route('admin.shop.purchases.close', $purchase), false);
        $this->post(route('admin.shop.purchases.close', $purchase))->assertSessionHasNoErrors();
        $this->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertDontSee(route('admin.shop.purchases.close', $purchase), false);
        $purchase->refresh();
        $this->assertSame(\App\Commerce\Models\Purchase::RECEIVED, $purchase->status);
        $this->assertEquals(44, $purchase->unreceived_total, '4 × 10 + 10 % de taxe.');
        $this->assertEquals(16, $purchase->due(), '6 reçus = 66, 50 payés.');
        $this->assertEquals(16, $supplier->fresh()->balance());
        $this->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1'])->assertSessionHasErrors('receive');
        $this->post(route('admin.shop.purchases.close', $purchase))->assertSessionHasErrors('receive');
    }

    public function test_a_debt_in_dollars_is_paid_in_francs(): void
    {
        Setting::write(['shop_features' => ['dual_currency'], 'shop_second_currency' => 'CDF', 'shop_exchange_rate' => 2800]);
        $customer = Customer::create(['name' => 'Papa Mbuyi']);
        $first = $this->invoice($customer, 25);
        $second = $this->invoice($customer, 40);
        $session = Registers::open(Register::create(['location_id' => $this->store->id, 'name' => 'Caisse 1']), $this->admin, 0, 0);
        $this->actingAs($this->admin)->get(route('admin.shop.customers.show', $customer))->assertOk()->assertSee('name="currency"', false);

        // Dette d'une facture : 70 000 FC en espèces = 25 $, comptés dans le tiroir en francs.
        $this->post(route('admin.shop.sales.pay', $first), ['amount' => 70000, 'method' => 'cash', 'currency' => 'CDF'])->assertSessionHasNoErrors();
        $this->assertEquals(0, $first->fresh()->due());
        $this->assertEquals(70000, Registers::expectedForeign($session));
        $this->assertEquals(0, Registers::expectedCash($session));

        // Solde du client par Mobile Money en francs : 56 000 FC = 20 $.
        $this->post(route('admin.shop.customers.pay', $customer), ['amount' => 56000, 'method' => 'mobile_money', 'currency' => 'CDF'])->assertSessionHasNoErrors();
        $this->assertEquals(20, $second->fresh()->due());
        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame('CDF', $payment->currency);
        $this->assertEquals(56000, $payment->foreign_amount);

        // Une devise non réglée est refusée.
        $this->post(route('admin.shop.customers.pay', $customer), ['amount' => 10, 'method' => 'cash', 'currency' => 'EUR'])->assertSessionHasErrors('amount');
        $this->assertEquals(20, $second->fresh()->due());
    }

    public function test_an_invoice_is_sent_by_email_with_a_signed_link(): void
    {
        $customer = Customer::create(['name' => 'Papa Mbuyi']);
        $sale = $this->invoice($customer, 25);
        $this->actingAs($this->admin)->post(route('admin.shop.sales.send', $sale), ['email' => 'mbuyi@example.com', 'message' => 'Merci pour votre achat.'])->assertSessionHasNoErrors();
        $this->assertSame('mbuyi@example.com', $customer->fresh()->email, 'Adresse retenue pour la prochaine fois.');

        $url = null;
        Notification::assertSentOnDemand(\App\Notifications\ShopDocument::class, function ($notification, $channels, $notifiable) use (&$url) {
            $url = $notification->url;

            return $notifiable->routes['mail'] === 'mbuyi@example.com';
        });
        auth()->logout();
        $this->get($url)->assertOk()->assertSee($sale->number)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $other = $this->invoice($customer, 10);
        $this->get(str_replace('/document/'.$sale->id, '/document/'.$other->id, $url))->assertForbidden();
        $this->get(route('shop.document', $sale))->assertForbidden();

        // Journal : l'envoi y figure ; un caissier n'y a pas accès.
        $this->actingAs($this->admin)->get(route('admin.shop.logs.index', ['action' => 'sale.sent']))->assertOk()->assertSee('mbuyi@example.com')->assertSee(route('admin.shop.sales.show', $sale), false);
        $cashier = User::create(['name' => 'Caissier', 'email' => 'caisse@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_EDITOR, 'shop_role' => Commerce::CASHIER]);
        $this->actingAs($cashier)->get(route('admin.shop.logs.index'))->assertForbidden();
    }

    public function test_the_customer_is_told_when_the_order_is_confirmed(): void
    {
        $this->postJson(route('shop.cart'), ['action' => 'add', 'product' => $this->shirt->id, 'quantity' => 1]);
        $this->post(route('shop.checkout'), ['name' => 'Grace', 'email' => 'grace@example.com', 'phone' => '+243 810 000 000', 'delivery_choice' => 'p'.$this->store->id, 'payment' => 'cod']);
        $order = Order::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.shop.orders.confirm', $order))->assertRedirect();
        Notification::assertSentOnDemand(\App\Notifications\ShopOrderStatus::class, fn ($n) => $n->kind === Order::CONFIRMED);
    }

    public function test_a_cancelled_paid_sale_can_be_refunded_later(): void
    {
        $order = $this->stripeOrder();
        $this->stripe['cs_test_1'] = 'paid';
        $this->back($order);
        $order->refresh();
        $sale = Sale::query()->findOrFail($order->sale_id);
        Orders::cancel($order, $this->admin);

        $this->actingAs($this->admin)->get(route('admin.shop.sales.show', $sale))->assertOk()->assertSee(route('admin.shop.sales.refund', $sale), false);
        $this->post(route('admin.shop.sales.refund', $sale), ['amount' => 26, 'method' => 'card'])->assertSessionHasErrors('amount');
        $this->post(route('admin.shop.sales.refund', $sale), ['amount' => 25, 'method' => 'card'])->assertSessionHasNoErrors();
        $this->assertEquals(0, \App\Commerce\Sales::refundable($sale->fresh()));
        $this->assertEquals(0, Customer::query()->findOrFail($order->customer_id)->balance());
    }
}
