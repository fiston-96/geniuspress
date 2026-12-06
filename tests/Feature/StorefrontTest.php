<?php

namespace Tests\Feature;

use App\Builder\ContentSanitizer;
use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Order;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Sale;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Online\Catalog;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\Orders;
use App\Commerce\Stock;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewShopOrder;
use App\Notifications\ShopOrderStatus;
use App\Site\Permalinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Boutique, phase 4 : vente en ligne (catalogue, panier, commande, paiement, facture). */
class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private Location $store;

    private Product $shirt;

    private Product $mug;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        Http::preventStrayRequests();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani']);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $unit = Unit::query()->value('id');
        $this->shirt = Product::create(['name' => 'Chemise en wax', 'unit_id' => $unit, 'sale_price' => 25, 'compare_price' => 30, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'online' => true, 'featured' => true]);
        $this->mug = Product::create(['name' => 'Tasse émaillée', 'unit_id' => $unit, 'sale_price' => 8, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'online' => true]);
        Product::create(['name' => 'Article de réserve', 'unit_id' => $unit, 'sale_price' => 3, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'online' => false]);
        Stock::move($this->shirt, $this->store->id, 5, StockMovement::INITIAL);
        Stock::move($this->mug, $this->store->id, 10, StockMovement::INITIAL);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_ADMIN]);
    }

    private function open(array $config = []): void
    {
        Setting::write(['shop_online' => $config + [
            'enabled' => true,
            'location_id' => $this->store->id,
            'delivery' => true,
            'delivery_methods' => [['name' => 'Livraison en ville', 'fee' => 5, 'free_over' => 100, 'note' => '24 h']],
            'pickup' => true,
            'pickup_locations' => [$this->store->id],
            'cod' => true,
            'manual' => true,
            'manual_instructions' => 'M-Pesa : +243 000 000 000',
        ]]);
    }

    private function stock(Product $product): float
    {
        return (float) StockRow::query()->where(['product_id' => $product->id, 'location_id' => $this->store->id])->value('quantity');
    }

    private function addToCart(Product $product, float $quantity = 1)
    {
        return $this->postJson(route('shop.cart'), ['action' => 'add', 'product' => $product->id, 'quantity' => $quantity]);
    }

    private function checkout(array $data = [])
    {
        return $this->post(route('shop.checkout'), $data + [
            'name' => 'Grace Mukendi', 'email' => 'grace@example.com', 'phone' => '+243 810 000 000',
            'delivery_choice' => 'm0', 'address' => '12 avenue du Commerce', 'city' => 'Kinshasa', 'payment' => 'cod',
        ]);
    }

    private function enableGateway(string $key, array $fields): void
    {
        Gateways::save($key, ['enabled' => '1'] + $fields);
    }

    public function test_the_shop_stays_closed_until_enabled(): void
    {
        $this->get('/boutique')->assertNotFound();
        $this->addToCart($this->shirt)->assertNotFound();

        Setting::write(['shop_online' => ['enabled' => true]]);
        Setting::write(['commerce_enabled' => false]);
        $this->get('/boutique')->assertNotFound();
    }

    public function test_the_catalogue_lists_only_online_products_with_their_availability(): void
    {
        $this->open();
        $this->get('/boutique')->assertOk()
            ->assertSee('Chemise en wax')->assertSee('Tasse émaillée')->assertDontSee('Article de réserve');
        $this->get(Permalinks::product($this->shirt))->assertOk()->assertSee('Chemise en wax')->assertSee('30');
        $this->get('/boutique/article-qui-n-existe-pas')->assertNotFound();

        $this->assertSame(5.0, Catalog::available($this->shirt->fresh()));
        $this->assertSame(['Chemise en wax'], Catalog::query()->where('featured', true)->pluck('name')->all());
    }

    public function test_a_published_page_named_boutique_wins_over_the_default_catalogue(): void
    {
        $this->open();
        $page = Page::create(['title' => 'Notre boutique', 'slug' => 'boutique', 'locale' => 'fr', 'status' => 'published', 'published_at' => now(),
            'content' => app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['type' => 'container', 'children' => [
                ['type' => 'heading', 'settings' => ['text' => 'Page boutique sur mesure']],
                ['type' => 'product-grid', 'settings' => ['source' => 'latest', 'count' => 4]],
            ]]]])]);
        $this->assertNotNull($page->id);
        $this->get('/boutique')->assertOk()->assertSee('Page boutique sur mesure')->assertSee('Chemise en wax');
    }

    public function test_the_cart_adds_caps_to_the_stock_updates_and_removes(): void
    {
        $this->open();
        $this->addToCart($this->shirt, 2)->assertOk()->assertJson(['count' => 2, 'error' => false]);
        $this->addToCart($this->shirt, 10)->assertOk()->assertJson(['count' => 5]); // limité au stock
        $this->postJson(route('shop.cart'), ['action' => 'set', 'product' => $this->shirt->id, 'quantity' => 1])->assertJson(['count' => 1]);
        $this->addToCart($this->mug, 3)->assertJson(['count' => 4]);
        $this->postJson(route('shop.cart'), ['action' => 'remove', 'product' => $this->mug->id])->assertJson(['count' => 1]);

        $offline = Product::query()->where('online', false)->firstOrFail();
        $this->addToCart($offline)->assertStatus(422)->assertJson(['error' => true]);

        // Sans JavaScript : redirection vers le panier.
        $this->post(route('shop.cart'), ['action' => 'add', 'product' => $this->mug->id, 'quantity' => 1])->assertRedirect(Permalinks::cart());
        $this->get(Permalinks::cart())->assertOk()->assertSee('Chemise en wax')->assertSee('Tasse émaillée');
    }

    public function test_cash_on_delivery_order_reserves_stock_then_becomes_an_invoice(): void
    {
        $this->open();
        $this->addToCart($this->shirt, 2);
        $this->addToCart($this->mug, 1);
        $response = $this->checkout();
        $order = Order::query()->with('lines')->firstOrFail();
        $response->assertRedirect(Permalinks::order($order));

        $this->assertSame(Order::NEW, $order->status);
        $this->assertSame('cod', $order->payment_method);
        $this->assertEquals(58, (float) $order->subtotal);
        $this->assertEquals(5, (float) $order->shipping_fee);
        $this->assertEquals(63, (float) $order->total);
        $this->assertCount(2, $order->lines);
        $this->assertSame('Grace Mukendi', $order->customer->name);
        $this->assertSame(0, \App\Commerce\Online\Cart::count());
        Notification::assertSentTo($this->admin, NewShopOrder::class);
        Notification::assertSentOnDemand(ShopOrderStatus::class);

        // Le stock n'a pas bougé mais la quantité commandée est réservée.
        $this->assertEquals(5, $this->stock($this->shirt));
        $this->assertSame(3.0, Catalog::available($this->shirt->fresh()));
        $this->get(Permalinks::order($order))->assertOk()->assertSee($order->number)->assertHeader('X-Robots-Tag');

        // Le marchand confirme : facture validée, sortie du stock, frais de livraison en ligne.
        $this->actingAs($this->admin)->post(route('admin.shop.orders.confirm', $order))->assertRedirect();
        $order->refresh();
        $sale = Sale::query()->findOrFail($order->sale_id);
        $this->assertSame(Order::CONFIRMED, $order->status);
        $this->assertSame(Sale::INVOICE, $sale->type);
        $this->assertEquals(63, (float) $sale->total);
        $this->assertTrue($sale->lines->contains(fn ($l) => str_contains($l->label, 'Livraison en ville')));
        $this->assertEquals(3, $this->stock($this->shirt));
        $this->assertSame(3.0, Catalog::available($this->shirt->fresh()));

        // Payé à la livraison, puis terminée.
        $this->post(route('admin.shop.orders.pay', $order), ['method' => 'cash', 'reference' => ''])->assertRedirect();
        $this->post(route('admin.shop.orders.status', $order), ['status' => 'completed'])->assertRedirect();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame(Order::COMPLETED, $order->status);
        $this->assertEquals(0, $sale->fresh()->due());
        $this->assertSame(1, Payment::query()->count());

        $this->get(route('admin.shop.orders.index', ['statut' => 'completed']))->assertOk()->assertSee($order->number);
        $this->get(route('admin.shop.orders.show', $order))->assertOk()->assertSee($sale->number);
    }

    public function test_cancelling_an_invoiced_order_issues_a_credit_note_and_restocks(): void
    {
        $this->open();
        $this->addToCart($this->shirt, 2);
        $this->checkout(['delivery_choice' => 'p'.$this->store->id, 'address' => '']);
        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::PICKUP, $order->delivery);
        $this->assertEquals(0, (float) $order->shipping_fee);

        $this->actingAs($this->admin)->post(route('admin.shop.orders.confirm', $order));
        $this->assertEquals(3, $this->stock($this->shirt));
        $this->post(route('admin.shop.orders.cancel', $order), ['note' => 'Client injoignable'])->assertRedirect();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertEquals(5, $this->stock($this->shirt));
        $this->assertTrue(Sale::query()->where('type', Sale::CREDIT_NOTE)->exists());
        $this->assertSame(5.0, Catalog::available($this->shirt->fresh()));
    }

    public function test_checkout_rejects_an_empty_cart_a_missing_address_and_robots(): void
    {
        $this->open();
        $this->checkout()->assertSessionHas('shop_error');
        $this->addToCart($this->mug);
        $this->checkout(['address' => ''])->assertSessionHas('shop_error');
        $this->checkout(['website' => 'http://spam.example'])->assertSessionHasErrors('website');
        $this->checkout(['payment' => 'stripe'])->assertSessionHas('shop_error'); // passerelle non configurée
        $this->assertSame(0, Order::query()->count());
    }

    public function test_stripe_payment_is_verified_with_the_gateway_before_the_order_is_paid(): void
    {
        $this->open();
        $this->enableGateway('stripe', ['secret_key' => 'sk_test_cle_de_test_1234']);
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_abc', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_abc']),
            'api.stripe.com/v1/checkout/sessions/cs_test_abc' => Http::sequence()
                ->push(['id' => 'cs_test_abc', 'payment_status' => 'unpaid', 'status' => 'open', 'currency' => 'usd', 'amount_total' => 3000])
                ->push(['id' => 'cs_test_abc', 'payment_status' => 'paid', 'status' => 'complete', 'currency' => 'usd', 'amount_total' => 3000]),
        ]);
        $this->addToCart($this->shirt);
        $this->checkout(['payment' => 'stripe'])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_abc');
        $order = Order::query()->firstOrFail();
        $this->assertSame('cs_test_abc', $order->payment_reference);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.stripe.com/v1/checkout/sessions' && $r['line_items'][0]['price_data']['unit_amount'] === 3000);

        // Une notification forgée ne paie rien : l'état est redemandé à Stripe (encore impayé).
        $this->postJson(route('shop.webhook', 'stripe'), ['data' => ['object' => ['id' => 'cs_test_abc']]])->assertJson(['paid' => false]);
        $this->assertFalse($order->fresh()->isPaid());

        // Retour du client : Stripe confirme, la commande est payée, facturée et réglée par carte.
        $this->get(Permalinks::order($order).'?paiement=retour')->assertOk();
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertNotNull($order->sale_id);
        $this->assertEquals(0, Sale::query()->findOrFail($order->sale_id)->due());
        $this->assertSame('card', Payment::query()->value('method'));
        $this->assertEquals(4, $this->stock($this->shirt));
    }

    public function test_flutterwave_and_cinetpay_start_and_verify_their_payments(): void
    {
        $this->open();
        $this->enableGateway('flutterwave', ['secret_key' => 'FLWSECK_TEST-cle-1234']);
        $this->enableGateway('cinetpay', ['site_id' => '123456', 'api_key' => 'cle-api-test-9876']);
        Http::fake([
            'api.flutterwave.com/v3/payments' => Http::response(['status' => 'success', 'data' => ['link' => 'https://checkout.flutterwave.com/v3/hosted/pay/abc']]),
            'api.flutterwave.com/v3/transactions/verify_by_reference*' => Http::response(['status' => 'success', 'data' => ['status' => 'successful', 'currency' => 'USD', 'amount' => 8]]),
            'api-checkout.cinetpay.com/v2/payment' => Http::response(['code' => '201', 'data' => ['payment_url' => 'https://checkout.cinetpay.com/payment/xyz']]),
            'api-checkout.cinetpay.com/v2/payment/check' => Http::response(['code' => '00', 'data' => ['status' => 'ACCEPTED', 'currency' => 'USD', 'amount' => '8']]),
        ]);

        $this->addToCart($this->mug);
        $this->checkout(['payment' => 'flutterwave', 'delivery_choice' => 'p'.$this->store->id])->assertRedirect('https://checkout.flutterwave.com/v3/hosted/pay/abc');
        $flutter = Order::query()->latest('id')->firstOrFail();
        $this->assertStringStartsWith($flutter->number.'-', $flutter->payment_reference);
        $this->postJson(route('shop.webhook', 'flutterwave'), ['data' => ['tx_ref' => $flutter->payment_reference]])->assertJson(['paid' => true]);
        $this->assertTrue($flutter->fresh()->isPaid());

        $this->addToCart($this->mug);
        $this->checkout(['payment' => 'cinetpay', 'delivery_choice' => 'p'.$this->store->id])->assertRedirect('https://checkout.cinetpay.com/payment/xyz');
        $cinet = Order::query()->latest('id')->firstOrFail();
        $this->assertNotSame($flutter->id, $cinet->id);
        $this->post(route('shop.webhook', 'cinetpay'), ['cpm_trans_id' => $cinet->payment_reference])->assertOk();
        $this->assertTrue($cinet->fresh()->isPaid());
        $this->assertEquals(8, $this->stock($this->mug));
    }

    public function test_a_failed_gateway_keeps_the_order_and_offers_to_retry(): void
    {
        $this->open();
        $this->enableGateway('stripe', ['secret_key' => 'sk_test_cle_de_test_1234']);
        Http::fake(['api.stripe.com/*' => Http::response(['error' => ['code' => 'api_key_invalid']], 401)]);
        $this->addToCart($this->mug);
        $this->checkout(['payment' => 'stripe']);
        $order = Order::query()->firstOrFail();
        $this->get(Permalinks::order($order))->assertOk()->assertSee(route('shop.pay', $order->token), false);
        $this->assertFalse($order->isPaid());
    }

    public function test_settings_encrypt_gateway_keys_and_never_show_them_again(): void
    {
        $this->actingAs($this->admin)->put(route('admin.shop.online.update'), [
            'enabled' => '1', 'location_id' => $this->store->id, 'delivery' => '1',
            'delivery_methods' => [['name' => 'Coursier', 'fee' => '3', 'free_over' => '', 'note' => '']],
            'cod' => '1', 'manual' => '0', 'per_page' => 12,
            'gateways' => ['stripe' => ['enabled' => '1', 'secret_key' => 'sk_test_secret_tres_long_5678']],
        ])->assertRedirect(route('admin.shop.online'));

        $stored = json_encode(Setting::read('shop_gateways'));
        $this->assertStringNotContainsString('sk_test_secret_tres_long_5678', $stored);
        $this->assertSame('sk_test_secret_tres_long_5678', Gateways::config('stripe')['secret_key']);
        $this->assertTrue(Gateways::ready('stripe'));
        $this->assertArrayNotHasKey('shop_gateways', Setting::publicValues());

        $page = $this->get(route('admin.shop.online'))->assertOk();
        $page->assertDontSee('sk_test_secret_tres_long_5678')->assertSee('…5678');

        // Laisser le champ vide garde la clé.
        $this->put(route('admin.shop.online.update'), [
            'enabled' => '1', 'location_id' => $this->store->id, 'delivery' => '1',
            'delivery_methods' => [['name' => 'Coursier', 'fee' => '3']], 'cod' => '1',
            'gateways' => ['stripe' => ['enabled' => '1', 'secret_key' => '']],
        ]);
        $this->assertSame('sk_test_secret_tres_long_5678', Gateways::config('stripe')['secret_key']);

        // Ouvrir sans livraison ni retrait est refusé.
        $this->put(route('admin.shop.online.update'), ['enabled' => '1', 'delivery' => '0', 'pickup' => '0'])->assertSessionHas('error');
    }

    public function test_shop_widgets_render_only_when_the_shop_is_open(): void
    {
        $content = app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [['type' => 'container', 'children' => [
            ['type' => 'product-grid', 'settings' => ['source' => 'featured', 'count' => 4]],
            ['type' => 'cart', 'settings' => []],
            ['type' => 'buy-button', 'settings' => ['product' => (string) $this->mug->id]],
        ]]]]);
        Page::create(['title' => 'Accueil boutique', 'slug' => 'vitrine', 'locale' => 'fr', 'status' => 'published', 'published_at' => now(), 'content' => $content]);

        $this->get('/vitrine')->assertOk()->assertDontSee('Chemise en wax');
        $this->open();
        $this->get('/vitrine')->assertOk()->assertSee('Chemise en wax')->assertDontSee('Tasse émaillée')
            ->assertSee('data-gp-cart-count', false)->assertSee(route('shop.cart'), false);
    }

    public function test_an_order_with_serial_numbers_waits_for_them_at_confirmation(): void
    {
        Setting::write(['shop_features' => ['serials']]);
        $this->open();
        $phone = Product::create(['name' => 'Téléphone', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 100, 'tax_rate' => 0, 'track_stock' => true, 'track_serials' => true, 'is_active' => true, 'online' => true]);
        Stock::move($phone, $this->store->id, 2, StockMovement::INITIAL);
        $this->addToCart($phone, 1);
        $this->checkout(['payment' => 'manual']);
        $order = Order::query()->firstOrFail();

        // Paiement reçu avant la confirmation : gardé en acompte, pas de facture.
        Orders::markPaid($order, 'transfer', $this->admin, 'M-PESA 42');
        $this->assertNull($order->fresh()->sale_id);
        $this->actingAs($this->admin)->get(route('admin.shop.orders.show', $order))->assertOk()->assertSee('serials['.$order->lines->first()->id.']', false);

        $this->post(route('admin.shop.orders.confirm', $order), ['serials' => [$order->lines->first()->id => 'SN-002']])->assertRedirect();
        $sale = Sale::query()->findOrFail($order->fresh()->sale_id);
        $this->assertEquals(0, $sale->due());
        $this->assertSame('sold', \App\Commerce\Models\Serial::query()->where('serial', 'SN-002')->value('status'));
    }
}
