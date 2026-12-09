<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockCount;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Registers;
use App\Commerce\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Audit, lot 3 : droits par rôle et par magasin, inventaire boutique ouverte, lecteur de codes-barres. */
class ShopControlsTest extends TestCase
{
    use RefreshDatabase;

    private Location $main;

    private Location $other;

    private Product $rice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Commerce::enable();
        $this->main = Location::query()->firstOrFail();
        $this->other = Location::create(['name' => 'Dépôt Limete', 'is_active' => true]);
        $this->rice = Product::create(['name' => 'Riz 25 kg', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 30, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true, 'barcode' => '6001234567890']);
        Stock::move($this->rice, $this->main->id, 20, StockMovement::INITIAL);
    }

    private function user(string $role, ?int $location = null): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => "Personne {$n}", 'email' => "p{$n}@test.local", 'password' => 'secret-password-1', 'role' => User::ROLE_EDITOR, 'shop_role' => $role, 'shop_location_id' => $location]);
    }

    public function test_a_cashier_cannot_change_a_credit_limit(): void
    {
        $customer = Customer::create(['name' => 'Kabila Distribution', 'credit_limit' => 100]);
        $cashier = $this->user(Commerce::CASHIER, $this->main->id);
        $this->actingAs($cashier)->put(route('admin.shop.customers.update', $customer), ['name' => 'Kabila Distribution SARL', 'credit_limit' => 999999])->assertSessionHasNoErrors();
        $customer->refresh();
        $this->assertSame('Kabila Distribution SARL', $customer->name);
        $this->assertEquals(100, $customer->credit_limit);

        $accountant = $this->user(Commerce::ACCOUNTANT);
        $this->actingAs($accountant)->put(route('admin.shop.customers.update', $customer), ['name' => 'Kabila Distribution SARL', 'credit_limit' => 500]);
        $this->assertEquals(500, $customer->fresh()->credit_limit);
    }

    public function test_a_store_keeper_only_sees_and_validates_counts_of_his_store(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.shop.counts.store'), ['location_id' => $this->main->id]);
        $count = StockCount::query()->firstOrFail();
        $keeper = $this->user(Commerce::STOCK, $this->other->id);

        $this->actingAs($keeper)->get(route('admin.shop.counts.edit', $count))->assertForbidden();
        $this->actingAs($keeper)->put(route('admin.shop.counts.update', $count), ['counted' => [], 'apply' => '1'])->assertForbidden();
        $this->assertSame(StockCount::DRAFT, $count->fresh()->status);
    }

    public function test_sales_made_while_counting_are_not_erased(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.shop.counts.store'), ['location_id' => $this->main->id]);
        $count = StockCount::query()->firstOrFail();
        $line = $count->lines()->where('product_id', $this->rice->id)->firstOrFail();

        // Comptage : 18 sacs en rayon (2 manquent). Puis, boutique ouverte, 3 sacs sont vendus.
        $this->travel(1)->minutes();
        $this->put(route('admin.shop.counts.update', $count), ['counted' => [$line->id => '18']]);
        $this->travel(1)->minutes();
        Stock::move($this->rice, $this->main->id, -3, StockMovement::SALE);
        $this->travel(1)->minutes();
        // Un nouvel enregistrement du même chiffre ne décale pas l'heure du comptage.
        $this->put(route('admin.shop.counts.update', $count), ['counted' => [$line->id => '18'], 'apply' => '1']);

        $this->assertEquals(15, StockRow::query()->where(['product_id' => $this->rice->id, 'location_id' => $this->main->id])->value('quantity'), '18 comptés − 3 vendus après le comptage.');
        $this->assertEquals([], Stock::check());
    }

    public function test_the_till_finds_an_exact_barcode_first_on_the_server(): void
    {
        $cashier = $this->user(Commerce::CASHIER, $this->main->id);
        Registers::open(Register::create(['location_id' => $this->main->id, 'name' => 'Caisse 1']), $cashier, 0);
        // Beaucoup de produits dont le nom contient le code : le bon doit sortir en premier.
        foreach (range(1, 60) as $i) {
            Product::create(['name' => "Lot 6001234567890 n°{$i}", 'unit_id' => Unit::query()->value('id'), 'sale_price' => 1, 'tax_rate' => 0, 'track_stock' => false, 'is_active' => true]);
        }
        $first = $this->actingAs($cashier)->getJson(route('admin.shop.pos.products', ['q' => '6001234567890']))->assertOk()->json(0);
        $this->assertSame($this->rice->id, $first['id']);
    }
}
