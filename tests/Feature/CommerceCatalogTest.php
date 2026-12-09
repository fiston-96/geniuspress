<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\StockCount;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Supplier;
use App\Commerce\Models\Transfer;
use App\Commerce\Models\Unit;
use App\Commerce\Sequence;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Hosting\CurrentSite;
use App\Hosting\Manifest;
use App\Models\Setting;
use App\Models\User;
use App\Platform\Models\Plan;
use App\Platform\PlanLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Boutique, phase 1 : activation, rôles, catalogue, stock, achats, transferts, inventaires. */
class CommerceCatalogTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role = User::ROLE_ADMIN, ?string $shopRole = null, ?int $location = null): User
    {
        $n = ++$this->users;

        return User::create(['name' => "Utilisateur {$n}", 'email' => "u{$n}@test.local", 'password' => 'secret-password-1', 'role' => $role, 'shop_role' => $shopRole, 'shop_location_id' => $location]);
    }

    private function shop(): Location
    {
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani']);
        Commerce::enable();

        return Location::query()->firstOrFail();
    }

    private function product(array $values = []): Product
    {
        return Product::create($values + ['name' => 'Riz parfumé', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 2, 'track_stock' => true, 'is_active' => true]);
    }

    public function test_the_shop_is_closed_until_an_admin_enables_it(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->get(route('admin.shop.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.shop.activation'))->assertOk()->assertSee('Activer la boutique');

        $this->actingAs($admin)->post(route('admin.shop.activate'), ['shop_currency' => 'CDF'])->assertRedirect();
        $this->assertTrue(Commerce::enabled());
        $this->assertSame('CDF', Commerce::currency());
        $this->assertSame(1, Location::query()->count(), 'Un magasin est créé à l’activation.');
        $this->assertTrue(Unit::query()->where('symbol', 'kg')->exists());
        $this->actingAs($admin)->get(route('admin.shop.dashboard'))->assertOk();

        $editor = $this->user(User::ROLE_EDITOR);
        $this->actingAs($editor)->post(route('admin.shop.activate'), ['shop_currency' => 'USD'])->assertForbidden();
    }

    public function test_hosted_sites_get_the_shop_only_when_their_plan_includes_it(): void
    {
        $manifest = fn (array $limits) => new Manifest(['slug' => 'boutique', 'kind' => 'paid', 'status' => Manifest::STATUS_ACTIVE, 'limits' => $limits, 'login_secret' => str_repeat('s', 64)]);
        $this->app->instance(CurrentSite::class, new CurrentSite($manifest(['pages' => 10, 'commerce' => 0])));
        Setting::write(['commerce_enabled' => true]);
        $this->assertFalse(Commerce::available());
        $this->assertFalse(Commerce::enabled());
        $this->actingAs($this->user())->get(route('admin.shop.activation'))->assertOk()->assertSee('n’est pas comprise dans l’offre', false);

        $this->app->instance(CurrentSite::class, new CurrentSite($manifest(['pages' => 10])));
        $this->assertTrue(Commerce::enabled());

        // Console : la case « boutique » de l'offre.
        $this->assertTrue(PlanLimits::fromInput(['commerce' => '1'])['commerce']);
        $this->assertFalse(PlanLimits::fromInput([])['commerce']);
        $this->assertFalse(PlanLimits::of(new Plan(['features' => []]))['commerce']);
        $this->assertTrue(PlanLimits::of(new Plan(['features' => ['commerce' => true]]))['commerce']);
    }

    public function test_shop_roles_open_only_their_screens(): void
    {
        $main = $this->shop();
        $cashier = $this->user(User::ROLE_AUTHOR, Commerce::CASHIER, $main->id);
        $keeper = $this->user(User::ROLE_AUTHOR, Commerce::STOCK, $main->id);
        $accountant = $this->user(User::ROLE_AUTHOR, Commerce::ACCOUNTANT);
        $nobody = $this->user(User::ROLE_EDITOR);

        $this->actingAs($nobody)->get(route('admin.shop.dashboard'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.shop.dashboard'))->assertOk();
        $this->actingAs($cashier)->get(route('admin.shop.products.index'))->assertForbidden();
        $this->actingAs($keeper)->get(route('admin.shop.products.index'))->assertOk();
        $this->actingAs($keeper)->get(route('admin.shop.stock.index'))->assertOk();
        $this->actingAs($keeper)->get(route('admin.shop.settings'))->assertForbidden();
        $this->actingAs($accountant)->get(route('admin.shop.purchases.index'))->assertOk();
        $this->actingAs($accountant)->get(route('admin.shop.stock.index'))->assertForbidden();
        $this->actingAs($this->user(User::ROLE_AUTHOR, Commerce::MANAGER))->get(route('admin.shop.settings'))->assertOk();

        // Un rôle boutique ne donne pas accès au reste de l'administration réservé aux admins.
        $this->actingAs($keeper)->get(route('admin.users.index'))->assertForbidden();
        // Le menu de l'administration n'affiche que ce qui est permis.
        $this->actingAs($cashier)->get(route('admin.shop.dashboard'))->assertDontSee(route('admin.shop.products.index'));
    }

    public function test_a_user_attached_to_a_store_only_moves_its_stock(): void
    {
        $main = $this->shop();
        $depot = Location::create(['name' => 'Dépôt Limete', 'type' => Location::WAREHOUSE]);
        $keeper = $this->user(User::ROLE_AUTHOR, Commerce::STOCK, $main->id);
        $product = $this->product();

        $this->actingAs($keeper)->post(route('admin.shop.stock.adjust', $product), ['location_id' => $depot->id, 'mode' => 'set', 'quantity' => 5, 'reason' => 'adjustment'])->assertForbidden();
        $this->actingAs($keeper)->post(route('admin.shop.stock.adjust', $product), ['location_id' => $main->id, 'mode' => 'set', 'quantity' => 5, 'reason' => 'adjustment'])->assertRedirect();
        $this->assertSame(5.0, $product->stockAt($main->id));
        $this->actingAs($keeper)->post(route('admin.shop.transfers.store'), ['from_location_id' => $depot->id, 'to_location_id' => $main->id, 'lines' => [['product_id' => $product->id, 'quantity' => 1]]])->assertForbidden();
    }

    public function test_products_are_saved_with_packagings_and_opening_stock(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $unit = Unit::query()->where('symbol', 'kg')->value('id');

        $this->actingAs($admin)->post(route('admin.shop.products.store'), [
            'name' => 'Riz parfumé', 'sku' => 'RIZ-01', 'barcode' => '6001234', 'unit_id' => $unit, 'sale_price' => '2.50', 'tax_rate' => '16',
            'min_stock' => '50', 'track_stock' => '1', 'is_active' => '1',
            'packagings' => [
                ['name' => 'Sac de 25 kg', 'quantity' => '25', 'barcode' => '6009999', 'sale_price' => '55', 'is_purchase_default' => '1'],
                ['name' => '', 'quantity' => ''],
            ],
            'initial' => [$main->id => '100'], 'initial_cost' => '1.80',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'RIZ-01')->firstOrFail();
        $this->assertSame(1, $product->packagings()->count());
        $this->assertSame(55.0, $product->packagings->first()->price());
        $this->assertSame(100.0, $product->stockAt($main->id));
        $this->assertSame(1.8, (float) $product->cost_price);
        $this->assertSame(StockMovement::INITIAL, $product->movements()->value('type'));

        // Recherche par code-barres du conditionnement (lecteur à la caisse ou aux achats).
        $this->actingAs($admin)->getJson(route('admin.shop.products.search', ['q' => '6009999']))
            ->assertOk()->assertJsonPath('0.id', $product->id)->assertJsonPath('0.packagings.0.quantity', 25);
        $this->actingAs($admin)->get(route('admin.shop.products.edit', $product))->assertOk()->assertSee('Sac de 25 kg');
        $this->actingAs($admin)->get(route('admin.shop.products.index', ['etat' => 'alerte']))->assertOk()->assertDontSee('RIZ-01');

        // Mise à jour : un conditionnement retiré est supprimé.
        $this->actingAs($admin)->put(route('admin.shop.products.update', $product), [
            'name' => 'Riz parfumé', 'sku' => 'RIZ-01', 'unit_id' => $unit, 'sale_price' => '2.50', 'track_stock' => '1', 'is_active' => '1', 'packagings' => [],
        ])->assertRedirect();
        $this->assertSame(0, $product->packagings()->count());

        // Retiré du catalogue : l'historique reste.
        $this->actingAs($admin)->delete(route('admin.shop.products.destroy', $product))->assertRedirect();
        $this->assertSoftDeleted($product);
        $this->assertSame(1, StockMovement::query()->where('product_id', $product->id)->count());
    }

    public function test_stock_moves_are_journaled_and_match_the_stock_table(): void
    {
        $main = $this->shop();
        $product = $this->product();
        $service = $this->product(['name' => 'Livraison', 'track_stock' => false]);

        Stock::move($product, $main->id, 10, StockMovement::INITIAL);
        Stock::move($product, $main->id, -3, StockMovement::LOSS, null, null, 'Sac déchiré');
        $this->assertNull(Stock::set($product, $main->id, 7), 'Aucun mouvement quand la quantité ne change pas.');
        $movement = Stock::set($product, $main->id, 9);
        $this->assertSame(2.0, (float) $movement->quantity);
        $this->assertSame(9.0, (float) $movement->balance);
        $this->assertNull(Stock::move($service, $main->id, 5, StockMovement::INITIAL), 'Un service n’a pas de stock.');

        $this->assertSame(9.0, $product->stockAt($main->id));
        $this->assertSame(3, StockMovement::query()->count());
        $this->assertSame([], Stock::check());
        $this->artisan('geniuspress:shop-stock', ['--check' => true])->assertSuccessful();
    }

    public function test_purchases_are_received_partly_then_fully_with_a_weighted_average_cost(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $supplier = Supplier::create(['name' => 'Grossiste du Marché', 'is_active' => true]);
        $product = $this->product();
        $sack = $product->packagings()->create(['name' => 'Sac de 25 kg', 'quantity' => 25]);
        Stock::move($product, $main->id, 50, StockMovement::INITIAL, null, 2.0);
        $product->forceFill(['cost_price' => 2.0])->saveQuietly();

        $this->actingAs($admin)->post(route('admin.shop.purchases.store'), [
            'supplier_id' => $supplier->id, 'location_id' => $main->id, 'then' => 'order',
            'lines' => [['product_id' => $product->id, 'packaging_id' => $sack->id, 'quantity' => '4', 'unit_cost' => '75', 'tax_rate' => '10']],
        ])->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();
        $this->assertSame(Purchase::ORDERED, $purchase->status);
        $this->assertMatchesRegularExpression('/^ACH-\d{4}-00001$/', $purchase->number);
        $this->assertSame(300.0, (float) $purchase->subtotal);
        $this->assertSame(30.0, (float) $purchase->tax_total);
        $this->assertSame(330.0, (float) $purchase->total);
        $line = $purchase->lines->first();
        $this->assertSame('Riz parfumé — Sac de 25 kg', $line->label);

        // Réception partielle : 2 sacs = 50 kg à 3 $/kg → coût moyen (50×2 + 50×3) / 100 = 2,5.
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['received' => [$line->id => '2']])->assertRedirect();
        $this->assertSame(Purchase::PARTIAL, $purchase->fresh()->status);
        $this->assertSame(100.0, $product->stockAt($main->id));
        $this->assertSame(2.5, round((float) $product->fresh()->cost_price, 4));
        $this->actingAs($admin)->post(route('admin.shop.purchases.cancel', $purchase))->assertStatus(422);

        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1'])->assertRedirect();
        $this->assertSame(Purchase::RECEIVED, $purchase->fresh()->status);
        $this->assertSame(150.0, $product->stockAt($main->id));
        $this->assertSame(330.0, $supplier->balance());
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1'])->assertSessionHasErrors('receive');
        $this->actingAs($admin)->get(route('admin.shop.purchases.edit', $purchase))->assertStatus(422);
        $this->actingAs($admin)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee($purchase->number);
        $this->actingAs($admin)->get(route('admin.shop.suppliers.index'))->assertOk()->assertSee('Grossiste du Marché');
    }

    public function test_transfers_check_the_stock_before_moving_it(): void
    {
        $main = $this->shop();
        $depot = Location::create(['name' => 'Dépôt Limete', 'type' => Location::WAREHOUSE]);
        $admin = $this->user();
        $product = $this->product();
        Stock::move($product, $depot->id, 30, StockMovement::INITIAL);

        $this->actingAs($admin)->post(route('admin.shop.transfers.store'), [
            'from_location_id' => $depot->id, 'to_location_id' => $main->id, 'confirm' => '1',
            'lines' => [['product_id' => $product->id, 'quantity' => '40']],
        ])->assertSessionHasErrors(['transfer' => 'Stock insuffisant pour « Riz parfumé » : 30 disponible(s).']);
        $transfer = Transfer::query()->firstOrFail();
        $this->assertSame(Transfer::DRAFT, $transfer->status);
        $this->assertSame(30.0, $product->stockAt($depot->id));

        $transfer->lines()->update(['quantity' => 12]);
        $this->actingAs($admin)->post(route('admin.shop.transfers.confirm', $transfer))->assertRedirect();
        $this->assertSame(Transfer::DONE, $transfer->fresh()->status);
        $this->assertSame(18.0, $product->stockAt($depot->id));
        $this->assertSame(12.0, $product->stockAt($main->id));
        $this->assertSame([], Stock::check());

        // Validé dès l'enregistrement quand le stock suffit.
        $this->actingAs($admin)->post(route('admin.shop.transfers.store'), [
            'from_location_id' => $depot->id, 'to_location_id' => $main->id, 'confirm' => '1',
            'lines' => [['product_id' => $product->id, 'quantity' => '5'], ['product_id' => $product->id, 'quantity' => '3']],
        ])->assertSessionHasNoErrors();
        $this->assertSame(Transfer::DONE, Transfer::query()->latest('id')->value('status'));
        $this->assertSame(10.0, $product->stockAt($depot->id));
        $this->assertSame(1, Transfer::query()->latest('id')->first()->lines()->count(), 'Une ligne par produit.');

        $this->expectException(StockException::class);
        Stock::transfer($transfer->fresh());
    }

    public function test_a_stock_count_adjusts_only_the_counted_products(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $rice = $this->product();
        $oil = $this->product(['name' => 'Huile de palme']);
        Stock::move($rice, $main->id, 20, StockMovement::INITIAL);
        Stock::move($oil, $main->id, 8, StockMovement::INITIAL);

        $this->actingAs($admin)->post(route('admin.shop.counts.store'), ['location_id' => $main->id])->assertRedirect();
        $count = StockCount::query()->firstOrFail();
        $this->assertSame(2, $count->lines()->count());
        $riceLine = $count->lines()->where('product_id', $rice->id)->first();

        $this->actingAs($admin)->put(route('admin.shop.counts.update', $count), ['counted' => [$riceLine->id => '17'], 'apply' => '1'])->assertRedirect();
        $this->assertSame(StockCount::DONE, $count->fresh()->status);
        $this->assertSame(17.0, $rice->stockAt($main->id));
        $this->assertSame(8.0, $oil->stockAt($main->id), 'Un produit non compté garde son stock.');
        $this->actingAs($admin)->put(route('admin.shop.counts.update', $count), ['counted' => []])->assertStatus(422);
        $this->assertDatabaseHas('shop_logs', ['action' => 'stock.counted', 'subject_type' => 'StockCount', 'subject_id' => $count->id]);
    }

    public function test_manual_stock_corrections_are_written_to_the_shop_log(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $honey = $this->product(['name' => 'Miel de fleurs']);
        Stock::move($honey, $main->id, 40, StockMovement::INITIAL);

        $this->actingAs($admin)->post(route('admin.shop.stock.adjust', $honey), ['location_id' => $main->id, 'mode' => 'remove', 'quantity' => 1, 'reason' => 'loss', 'note' => 'Pot tombé'])->assertRedirect();
        $log = \App\Commerce\Models\ShopLog::query()->where('action', 'stock.adjusted')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['product' => 'Miel de fleurs', 'location' => $main->name, 'reason' => 'Perte ou casse', 'quantity' => -1, 'balance' => 39, 'note' => 'Pot tombé'], $log->data);
        $this->actingAs($admin)->get(route('admin.shop.logs.index'))->assertOk()->assertSee('Stock ajusté à la main')->assertSee(route('admin.shop.products.edit', $honey), false);

        // Rien ne change : pas de mouvement, rien au journal.
        $this->actingAs($admin)->post(route('admin.shop.stock.adjust', $honey), ['location_id' => $main->id, 'mode' => 'set', 'quantity' => 39, 'reason' => 'adjustment'])->assertRedirect();
        $this->assertSame(1, \App\Commerce\Models\ShopLog::query()->where('action', 'stock.adjusted')->count());
    }

    public function test_the_purchases_report_counts_received_goods_by_supplier_and_product(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $rucher = Supplier::create(['name' => 'Rucher des Collines', 'is_active' => true]);
        $grossiste = Supplier::create(['name' => 'Grossiste du Marché', 'is_active' => true]);
        $honey = $this->product(['name' => 'Miel de fleurs']);
        $rice = $this->product(['name' => 'Riz parfumé']);
        $order = function (Supplier $supplier, array $lines, bool $receive) use ($admin, $main) {
            $this->actingAs($admin)->post(route('admin.shop.purchases.store'), ['supplier_id' => $supplier->id, 'location_id' => $main->id, 'then' => 'order', 'lines' => $lines])->assertRedirect();
            $purchase = Purchase::query()->latest('id')->firstOrFail();
            if ($receive) {
                $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1'])->assertRedirect();
            }

            return $purchase;
        };
        $order($rucher, [['product_id' => $honey->id, 'quantity' => '24', 'unit_cost' => '7.20', 'tax_rate' => '0']], true);
        $order($grossiste, [['product_id' => $rice->id, 'quantity' => '10', 'unit_cost' => '3', 'tax_rate' => '10'], ['product_id' => $honey->id, 'quantity' => '6', 'unit_cost' => '7', 'tax_rate' => '0']], true);
        $order($grossiste, [['product_id' => $rice->id, 'quantity' => '99', 'unit_cost' => '3', 'tax_rate' => '0']], false); // commandé, pas reçu

        $reports = new \App\Commerce\Reports(\App\Commerce\Period::fromRequest(request()));
        $bySupplier = collect($reports->purchases('fournisseur')['rows'])->keyBy('label');
        $this->assertSame(172.8, $bySupplier['Rucher des Collines']['ht']);
        $this->assertSame(72.0, $bySupplier['Grossiste du Marché']['ht']);
        $this->assertSame(3.0, $bySupplier['Grossiste du Marché']['tax']);
        $this->assertSame(1, $bySupplier['Grossiste du Marché']['documents'], 'L’achat pas encore reçu n’est pas compté.');
        $byProduct = collect($reports->purchases('produit')['rows'])->keyBy('label');
        $this->assertSame(30.0, $byProduct['Miel de fleurs']['quantity']);
        $this->assertSame(214.8, $byProduct['Miel de fleurs']['ht']);
        $this->assertSame(247.8, $reports->purchases('jour')['totals']['ttc']);

        $this->actingAs($admin)->get(route('admin.shop.reports.index'))->assertOk()->assertSee(route('admin.shop.reports.show', 'achats'), false);
        $this->actingAs($admin)->get(route('admin.shop.reports.show', ['report' => 'achats', 'par' => 'fournisseur']))->assertOk()->assertSee('Rucher des Collines')->assertSee('Fournisseur');
        $csv = $this->actingAs($admin)->get(route('admin.shop.reports.show', ['report' => 'achats', 'par' => 'produit', 'format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('rapport-achats-produit-', (string) $csv->headers->get('content-disposition'));
        $this->assertStringContainsString('Miel de fleurs', $csv->streamedContent());
    }

    public function test_document_numbers_follow_each_other_per_kind_and_year(): void
    {
        $year = now()->year;
        $this->assertSame("ACH-{$year}-00001", Sequence::next('purchase'));
        $this->assertSame("ACH-{$year}-00002", Sequence::next('purchase'));
        $this->assertSame("TRF-{$year}-00001", Sequence::next('transfer'));
    }

    public function test_users_receive_a_shop_role_and_store(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $editor = $this->user(User::ROLE_EDITOR);

        $this->actingAs($admin)->get(route('admin.users.edit', $editor))->assertOk()->assertSee('Magasinier');
        $this->actingAs($admin)->put(route('admin.users.update', $editor), [
            'name' => $editor->name, 'email' => $editor->email, 'role' => User::ROLE_EDITOR, 'shop_role' => Commerce::STOCK, 'shop_location_id' => $main->id,
        ])->assertRedirect();
        $editor->refresh();
        $this->assertSame(Commerce::STOCK, $editor->shop_role);
        $this->assertSame($main->id, $editor->shop_location_id);
        $this->assertSame($main->id, Commerce::locationOf($editor));
        $this->assertTrue($editor->can('shop.stock'));
        $this->assertFalse($editor->can('shop.finance'));

        // Sans rôle boutique, le magasin est oublié.
        $this->actingAs($admin)->put(route('admin.users.update', $editor), ['name' => $editor->name, 'email' => $editor->email, 'role' => User::ROLE_EDITOR, 'shop_role' => ''])->assertRedirect();
        $this->assertNull($editor->fresh()->shop_location_id);
        $this->assertFalse($editor->fresh()->can('shop'));
    }

    public function test_every_shop_screen_renders(): void
    {
        $main = $this->shop();
        $admin = $this->user();
        $product = $this->product(['min_stock' => 5]);
        Stock::move($product, $main->id, 3, StockMovement::INITIAL);
        $supplier = Supplier::create(['name' => 'Grossiste', 'is_active' => true]);

        foreach (['dashboard', 'settings', 'products.index', 'products.create', 'categories.index', 'stock.index', 'stock.movements', 'transfers.index', 'transfers.create', 'counts.index', 'suppliers.index', 'suppliers.create', 'purchases.index', 'purchases.create'] as $name) {
            $this->actingAs($admin)->get(route('admin.shop.'.$name))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.shop.suppliers.edit', $supplier))->assertOk();
        $this->actingAs($admin)->get(route('admin.shop.dashboard'))->assertSee('Riz parfumé');
    }
}
