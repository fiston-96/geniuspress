<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Registers;
use App\Commerce\Stock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Boutique, option « caisse hors ligne » : ventes faites sans connexion, envoyées ensuite. */
class CommerceOfflineTest extends TestCase
{
    use RefreshDatabase;

    private Location $store;

    private Product $rice;

    private User $manager;

    private User $cashier;

    private RegisterSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani', 'shop_max_discount' => 10, 'shop_features' => ['offline']]);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $this->rice = Product::create(['name' => 'Riz parfumé', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 2.5, 'cost_price' => 1.8, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true]);
        Stock::move($this->rice, $this->store->id, 10, StockMovement::INITIAL);
        $this->manager = $this->user('manager', Commerce::MANAGER);
        $this->cashier = $this->user('cashier', Commerce::CASHIER);
        $this->travel(-5)->hours();
        $this->session = Registers::open(Register::create(['location_id' => $this->store->id, 'name' => 'Caisse 1']), $this->cashier, 50);
        $this->travelBack();
    }

    private function user(string $name, string $role, ?int $location = null): User
    {
        $user = User::create(['name' => $name, 'email' => "{$name}@test.local", 'password' => 'secret-password-1', 'role' => User::ROLE_AUTHOR, 'shop_role' => $role]);
        $user->forceFill(['shop_location_id' => $location])->save();

        return $user;
    }

    private function sale(array $offline = [], array $data = []): array
    {
        return $data + [
            'uuid' => (string) Str::uuid(),
            'lines' => [['product_id' => $this->rice->id, 'label' => 'Riz parfumé', 'quantity' => 2, 'unit_price' => 2.5]],
            'payments' => [['method' => 'cash', 'amount' => 5]],
            'offline' => $offline + ['ref' => 'H1-K7-001', 'session_id' => $this->session->id, 'age' => 7200, 'seller_id' => $this->cashier->id, 'total' => 5],
        ];
    }

    private function send(array $data, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->cashier)->postJson(route('admin.shop.pos.sale'), $data);
    }

    public function test_the_option_gives_the_till_what_it_keeps_on_the_device(): void
    {
        Customer::create(['name' => 'Amani', 'phone' => '+243 900', 'is_active' => true, 'credit_limit' => 20]);
        $this->actingAs($this->cashier)->get(route('admin.shop.pos'))->assertOk()->assertSee('pos-sw.js', false);
        $this->getJson(route('admin.shop.pos.ping'))->assertOk()->assertJson(['session' => $this->session->id, 'user' => $this->cashier->id])->assertJsonStructure(['csrf']);
        $this->getJson(route('admin.shop.pos.customers'))->assertOk()->assertJsonPath('0.name', 'Amani')->assertJsonPath('0.credit_limit', 20)->assertJsonMissingPath('0.email');
        $this->assertFileExists(public_path('pos-sw.js'));

        Setting::write(['shop_features' => []]);
        $this->get(route('admin.shop.pos'))->assertOk()->assertDontSee('pos-sw.js', false);
        $this->getJson(route('admin.shop.pos.customers'))->assertNotFound();
    }

    public function test_an_offline_sale_keeps_its_time_its_price_and_its_receipt(): void
    {
        $this->rice->update(['sale_price' => 3]); // prix changé pendant la coupure
        $data = $this->sale();
        $id = $this->send($data)->assertCreated()->assertJson(['total' => 5, 'due' => 0])->json('id');

        $sale = Sale::query()->findOrFail($id);
        $this->assertSame('H1-K7-001', $sale->offline_ref);
        $this->assertEqualsWithDelta(now()->subHours(2)->timestamp, $sale->issued_at->timestamp, 5);
        $this->assertEqualsWithDelta(now()->subHours(2)->timestamp, Payment::query()->where('sale_id', $id)->firstOrFail()->paid_at->timestamp, 5);
        $this->assertSame(8.0, $this->rice->stockAt($this->store->id));
        $this->assertSame(55.0, Registers::expectedCash($this->session));
        $this->assertEqualsCanonicalizing(['sale.price_changed', 'sale.offline'], ShopLog::query()->where('subject_id', $id)->pluck('action')->all());

        // Réponse perdue : la même vente renvoyée n'est pas comptée deux fois, même caisse clôturée ou option coupée.
        Registers::close($this->session, 55, $this->cashier);
        Setting::write(['shop_features' => []]);
        $this->send($data)->assertOk()->assertJson(['id' => $id]);
        $this->assertSame(1, Sale::query()->count());

        $this->actingAs($this->manager)->get(route('admin.shop.sales.index', ['q' => 'K7-001']))->assertOk()->assertSee($sale->number);
        $this->get(route('admin.shop.sales.show', $sale))->assertOk()->assertSee('H1-K7-001');
        $this->get(route('admin.shop.sales.print', [$sale, 'format' => 'ticket']))->assertOk()->assertSee('H1-K7-001');
    }

    public function test_goods_already_gone_are_recorded_even_without_enough_stock(): void
    {
        $line = ['product_id' => $this->rice->id, 'label' => 'Riz parfumé', 'quantity' => 12, 'unit_price' => 2.5];
        $id = $this->send($this->sale(['total' => 30], ['lines' => [$line], 'payments' => [['method' => 'cash', 'amount' => 30]]]))->assertCreated()->json('id');
        $this->assertSame(-2.0, $this->rice->stockAt($this->store->id));
        $this->assertDatabaseHas('shop_logs', ['subject_id' => $id, 'action' => 'sale.offline_stock']);
        // En ligne, la règle ne change pas.
        $online = ['uuid' => (string) Str::uuid(), 'lines' => [['product_id' => $this->rice->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 3]]];
        $this->send($online)->assertStatus(422);
    }

    public function test_a_cashier_cannot_use_the_offline_path_to_pass_the_limits(): void
    {
        // Remise au-delà du plafond et crédit au-delà du plafond : un gérant décide.
        $this->send($this->sale([], ['discount' => 2, 'payments' => [['method' => 'cash', 'amount' => 3]]]))->assertStatus(422);
        $customer = Customer::create(['name' => 'Amani', 'is_active' => true, 'credit_limit' => 3]);
        $credit = $this->sale([], ['customer_id' => $customer->id, 'payments' => [], 'force_credit' => true]);
        $this->send($credit)->assertStatus(422);
        $this->assertSame(0, Sale::query()->count(), 'Une vente refusée ne laisse rien.');

        $id = $this->send($credit, $this->manager)->assertCreated()->json('id');
        $sale = Sale::query()->findOrFail($id);
        $this->assertSame($this->cashier->id, $sale->user_id, 'La vente reste au nom du vendeur.');
        $this->assertSame($this->session->id, $sale->register_session_id);

        // Vente d'une autre caisse, ou attribuée à un autre vendeur.
        $other = $this->user('voisin', Commerce::CASHIER);
        $this->send($this->sale(['ref' => 'H1-K7-002']), $other)->assertStatus(422);
        $id = $this->send($this->sale(['ref' => 'H1-K7-003', 'seller_id' => $other->id]))->assertCreated()->json('id');
        $this->assertSame($this->cashier->id, Sale::query()->findOrFail($id)->user_id);
    }

    public function test_a_closed_register_needs_an_open_one_in_the_same_store(): void
    {
        Registers::close($this->session, 50, $this->cashier);
        $data = $this->sale();
        $this->send($data)->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, $this->store->name));

        $elsewhere = Location::create(['name' => 'Goma', 'type' => Location::STORE, 'is_active' => true]);
        $wrong = Registers::open(Register::create(['location_id' => $elsewhere->id, 'name' => 'Caisse G']), $this->cashier, 0);
        $this->send($data)->assertStatus(422);
        Registers::close($wrong, 0, $this->cashier);

        $next = Registers::open(Register::query()->where('location_id', $this->store->id)->firstOrFail(), $this->cashier, 20);
        $id = $this->send($data)->assertCreated()->json('id');
        $this->assertSame($next->id, Sale::query()->findOrFail($id)->register_session_id);
        $this->assertSame(25.0, Registers::expectedCash($next));
    }

    public function test_a_false_clock_or_a_false_rate_stays_within_bounds(): void
    {
        $id = $this->send($this->sale(['age' => 30000000]))->assertCreated()->json('id');
        $this->assertEquals($this->session->opened_at->timestamp, Sale::query()->findOrFail($id)->issued_at->timestamp, 'Jamais avant l’ouverture de la caisse.');
        $this->send($this->sale(['age' => -50]))->assertStatus(422);
        $this->send($this->sale(['ref' => '<script>']))->assertStatus(422);

        // Produit retiré du catalogue pendant la coupure : la ligne garde son libellé et son prix.
        $this->rice->packagings()->delete();
        $data = $this->sale(['ref' => 'H1-K7-009']);
        $data['lines'][0]['product_id'] = 999999;
        $id = $this->send($data)->assertCreated()->json('id');
        $this->assertSame('Riz parfumé', Sale::query()->findOrFail($id)->lines()->firstOrFail()->label);
    }
}
