<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Coupon;
use App\Commerce\Models\Location;
use App\Commerce\Models\Order;
use App\Commerce\Models\Product;
use App\Commerce\Models\Sale;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Online\Lists;
use App\Commerce\Online\Orders;
use App\Commerce\Online\Storefront;
use App\Commerce\Stock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Boutique en ligne : favoris, comparaison et codes promo. */
class StorefrontExtrasTest extends TestCase
{
    use RefreshDatabase;

    private Location $store;

    private Category $clothes;

    /** @var array<int, Product> */
    private array $products = [];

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
        $this->clothes = Category::create(['name' => 'Vêtements', 'slug' => 'vetements']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_ADMIN]);
        foreach ([['Chemise', 25, $this->clothes->id], ['Tasse', 8, null], ['Lampe', 40, null], ['Panier tressé', 15, null], ['Savon', 3, null]] as [$name, $price, $category]) {
            $this->products[] = $product = Product::create(['name' => $name, 'unit_id' => Unit::query()->value('id'), 'category_id' => $category, 'sale_price' => $price, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'online' => true]);
            Stock::move($product, $this->store->id, 50, StockMovement::INITIAL);
        }
    }

    private function open(array $config = []): void
    {
        Setting::write(['shop_online' => $config + [
            'enabled' => true, 'location_id' => $this->store->id, 'delivery' => true, 'cod' => true,
            'delivery_methods' => [['name' => 'En ville', 'fee' => 5, 'free_over' => 100, 'note' => '']],
            'pickup' => true, 'pickup_locations' => [$this->store->id],
        ]]);
    }

    private function add(int $index, float $quantity = 1): void
    {
        $this->postJson(route('shop.cart'), ['action' => 'add', 'product' => $this->products[$index]->id, 'quantity' => $quantity])->assertOk();
    }

    private function coupon(array $data): Coupon
    {
        return Coupon::create($data + ['code' => 'PROMO10', 'kind' => Coupon::PERCENT, 'value' => 10, 'is_active' => true]);
    }

    private function apply(string $code)
    {
        return $this->post(route('shop.coupon'), ['code' => $code]);
    }

    private function checkout(array $data = [])
    {
        return $this->post(route('shop.checkout'), $data + [
            'name' => 'Grace Mukendi', 'email' => 'grace@example.com', 'delivery_choice' => 'm0', 'address' => '12 avenue du Commerce', 'city' => 'Lyon', 'payment' => 'cod',
        ]);
    }

    /** Appel suivant du même navigateur : le cookie reçu est renvoyé. */
    private function toggle(string $list, int $id, string $action = 'toggle')
    {
        $response = $this->postJson(route('shop.lists'), ['list' => $list, 'action' => $action, 'product' => $id]);
        if ($cookie = $response->getCookie('gp_shop_lists')) {
            $this->withCredentials()->withCookie('gp_shop_lists', $cookie->getValue());
        }

        return $response;
    }

    public function test_lists_stay_off_for_a_shop_already_configured(): void
    {
        $this->open();
        $this->get('/boutique')->assertOk()->assertDontSee('data-gp-list-form', false);
        $this->toggle('favorites', $this->products[0]->id)->assertNotFound();
        $this->get('/boutique/favoris')->assertNotFound();
        Setting::write(['shop_online' => []]);
        $this->assertTrue(Storefront::config()['favorites']);
    }

    public function test_favorites_are_kept_in_the_browser(): void
    {
        $this->open(['favorites' => true]);
        $this->get('/boutique')->assertSee('data-gp-list-button="favorites:'.$this->products[0]->id.'"', false)->assertDontSee('data-gp-list-button="compare', false);
        $this->get('/boutique/favoris')->assertOk()->assertSee('Aucun favori')->assertHeader('X-Robots-Tag', 'noindex');
        $this->toggle('favorites', $this->products[0]->id)->assertOk()->assertJson(['active' => true, 'count' => 1]);
        $this->toggle('favorites', $this->products[1]->id)->assertJson(['active' => true, 'count' => 2]);
        $this->get('/boutique/favoris')->assertSeeInOrder(['Tasse', 'Chemise'])->assertDontSee('Lampe');
        $this->toggle('favorites', $this->products[1]->id)->assertJson(['active' => false, 'count' => 1]);
        // Produit retiré de la vente : plus affiché, et on peut toujours l'enlever.
        $this->products[0]->update(['online' => false]);
        $this->get('/boutique/favoris')->assertDontSee('Chemise');
        $this->toggle('favorites', $this->products[0]->id)->assertOk()->assertJson(['count' => 0]);
    }

    public function test_comparison_is_limited_to_four_products(): void
    {
        $this->open(['compare' => true]);
        foreach (range(0, 3) as $i) {
            $this->toggle('compare', $this->products[$i]->id)->assertOk();
        }
        $this->toggle('compare', $this->products[4]->id)->assertStatus(422)->assertJson(['error' => true, 'count' => Lists::MAX['compare']]);
        $this->get('/boutique/comparer')->assertOk()->assertSeeInOrder(['Chemise', 'Tasse', 'Lampe', 'Panier tressé', 'Disponibilité', 'Vêtements'])->assertDontSee('Savon');
        $this->toggle('compare', $this->products[0]->id, 'remove')->assertJson(['count' => 3]);
        $this->get('/boutique/comparer')->assertDontSee('Chemise');
    }

    public function test_percent_coupon_lowers_the_order_and_its_invoice(): void
    {
        $this->open();
        $this->add(0, 2); // 50
        $this->add(1);    // 8
        $this->get('/panier')->assertDontSee('Code promo');
        $coupon = $this->coupon([]);
        $this->get('/panier')->assertSee('Code promo');
        $this->apply('rien')->assertSessionHas('shop_error');
        $this->apply(' promo10 ')->assertSessionHas('shop_status');
        $this->get('/panier')->assertSee('PROMO10')->assertSee('Total hors livraison');
        $this->checkout()->assertRedirect();

        $order = Order::query()->with('lines')->sole();
        $this->assertSame(['58.00', '5.80', '5.00', '57.20'], [$order->subtotal, $order->discount_total, $order->shipping_fee, $order->total]);
        $this->assertSame([$coupon->id, 'PROMO10'], [$order->coupon_id, $order->coupon_code]);
        $this->assertSame(['5.00', '0.80'], $order->lines->pluck('discount')->all());
        Orders::confirm($order, $this->admin);
        $this->assertSame(57.2, (float) Sale::query()->sole()->total);
        $this->get('/commande/'.$order->token)->assertSee('PROMO10');
        $this->actingAs($this->admin)->get(route('admin.shop.orders.show', $order))->assertSee('PROMO10');
        // Le panier suivant repart sans code.
        $this->add(1);
        $this->get('/panier')->assertDontSee('PROMO10');
    }

    public function test_amount_coupon_is_spread_with_taxes_excluded_from_prices(): void
    {
        Setting::write(['shop_prices_include_tax' => false]);
        $this->products[0]->update(['tax_rate' => 16]);
        $this->products[2]->update(['tax_rate' => 16]);
        $this->open();
        $this->coupon(['code' => 'MOINS11', 'kind' => Coupon::AMOUNT, 'value' => 11.6]);
        $this->add(0);
        $this->add(2); // 65 HT, 75,40 TTC
        $this->apply('MOINS11');
        $this->checkout(['delivery_choice' => 'p'.$this->store->id])->assertRedirect();
        $order = Order::query()->sole();
        $this->assertEqualsWithDelta(63.8, (float) $order->total, 0.011);
        $this->assertEqualsWithDelta((float) $order->subtotal - (float) $order->discount_total, (float) $order->total, 0.001);
        Orders::confirm($order, $this->admin);
        $this->assertSame((float) $order->total, (float) Sale::query()->sole()->total);
    }

    public function test_category_minimum_and_free_shipping(): void
    {
        $this->open();
        $this->coupon(['code' => 'MODE', 'value' => 50, 'category_id' => $this->clothes->id]);
        $this->coupon(['code' => 'PORT', 'kind' => Coupon::SHIPPING, 'value' => 0, 'min_total' => 30]);
        $this->add(1);
        $this->apply('MODE')->assertSessionHas('shop_error');
        $this->apply('PORT')->assertSessionHas('shop_error');
        $this->add(0);
        $this->apply('MODE')->assertSessionHas('shop_status');
        $this->get('/commande')->assertSee('data-subtotal="20.5"', false);
        $this->apply('PORT')->assertSessionHas('shop_status');
        $this->get('/commande')->assertSee('data-subtotal="33"', false)->assertDontSee('data-fee="5"', false);
        // Panier redevenu trop petit : le code attend, sans effet.
        $this->postJson(route('shop.cart'), ['action' => 'remove', 'product' => $this->products[0]->id]);
        $this->get('/commande')->assertSee('data-fee="5"', false)->assertSee('PORT');
        $this->checkout()->assertRedirect();
        $this->assertSame(['13.00', null], [Order::query()->sole()->total, Order::query()->sole()->coupon_code]);
    }

    public function test_limits_are_checked_again_when_ordering(): void
    {
        $this->open();
        $coupon = $this->coupon(['max_per_customer' => 1, 'max_uses' => 2]);
        $this->add(0);
        $this->apply('PROMO10');
        $this->checkout();
        $this->add(0);
        $this->apply('PROMO10')->assertSessionHas('shop_status');
        $this->checkout()->assertSessionHas('shop_error');
        $this->assertSame(1, Order::query()->count());
        // Une commande annulée rend son utilisation.
        Orders::cancel(Order::query()->sole(), $this->admin);
        $this->checkout();
        $this->assertSame(2, Order::query()->count());
        // Code arrêté pendant que le client remplit le formulaire : il revoit son total avant de commander.
        $this->add(0);
        $this->apply('PROMO10');
        $coupon->update(['is_active' => false]);
        $this->checkout(['email' => 'autre@example.com'])->assertSessionHas('shop_error');
        $this->assertSame(2, Order::query()->count());
        $this->checkout(['email' => 'autre@example.com', 'seen' => '22.50'])->assertSessionHas('shop_error');
        $this->travel(2)->minutes(); // limite d'envois du formulaire
        $this->checkout(['email' => 'autre@example.com', 'seen' => '25.00']);
        $this->assertSame(3, Order::query()->count());
    }

    public function test_fully_offered_order_never_goes_to_a_gateway(): void
    {
        $this->open();
        $this->coupon(['code' => 'CADEAU', 'value' => 100]);
        $this->add(1);
        $this->apply('CADEAU');
        $this->checkout(['delivery_choice' => 'p'.$this->store->id])->assertRedirect();
        $order = Order::query()->sole();
        $this->assertTrue($order->isPaid());
        $this->get('/commande/'.$order->token)->assertOk()->assertSee('Rien à payer');
        Orders::confirm($order, $this->admin);
        $this->assertSame(0.0, (float) Sale::query()->sole()->total);
    }

    public function test_coupons_are_managed_in_the_administration(): void
    {
        $this->open();
        $seller = User::create(['name' => 'Caisse', 'email' => 'caisse@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_EDITOR, 'shop_role' => 'cashier']);
        $this->actingAs($seller)->get(route('admin.shop.coupons.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.shop.coupons.create'))->assertOk();
        $this->post(route('admin.shop.coupons.store'), ['code' => 'été 10', 'kind' => 'percent', 'value' => 10])->assertSessionHasErrors('code');
        $this->post(route('admin.shop.coupons.store'), ['code' => 'ETE10', 'kind' => 'percent', 'value' => 120])->assertSessionHasErrors('value');
        $this->post(route('admin.shop.coupons.store'), ['code' => 'ete10', 'kind' => 'percent', 'value' => 10, 'starts_at' => '2026-07-01', 'ends_at' => '2026-07-31', 'is_active' => 1])->assertRedirect();
        $coupon = Coupon::query()->sole();
        $this->assertSame('ETE10', $coupon->code);
        $this->post(route('admin.shop.coupons.store'), ['code' => 'Ete10', 'kind' => 'shipping'])->assertSessionHasErrors('code');
        $this->get(route('admin.shop.coupons.index'))->assertOk()->assertSee('ETE10');
        $this->get(route('admin.shop.coupons.edit', $coupon))->assertOk();
        $this->put(route('admin.shop.coupons.update', $coupon), ['code' => 'ETE10', 'kind' => 'shipping', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('shipping', $coupon->refresh()->kind);
        $this->delete(route('admin.shop.coupons.destroy', $coupon));
        $this->assertSame(0, Coupon::query()->count());
    }

    /** Dernier jour compris, premier jour compris. */
    public function test_dates_include_both_ends(): void
    {
        $this->coupon(['starts_at' => '2026-07-01', 'ends_at' => '2026-07-31']);
        foreach (['2026-06-30 23:59' => 0, '2026-07-01 00:01' => 1, '2026-07-31 23:00' => 1, '2026-08-01 00:01' => 0] as $date => $count) {
            $this->travelTo($date);
            $this->assertSame($count, Coupon::query()->running()->count(), $date);
        }
    }
}
