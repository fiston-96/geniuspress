<?php

namespace Tests\Feature;

use App\Commerce\Barcode;
use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Lot;
use App\Commerce\Models\Payment;
use App\Commerce\Models\PriceList;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\Register;
use App\Commerce\Models\Sale;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Supplier;
use App\Commerce\Models\Unit;
use App\Commerce\Pricing;
use App\Commerce\Stock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Boutique, phase 2b : options du marchand, étiquettes, import CSV, retours fournisseurs. */
class CommerceOptionsTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    private Location $store;

    private Product $rice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani']);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $this->rice = Product::create(['name' => 'Riz parfumé', 'sku' => 'RIZ-1', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 2.5, 'cost_price' => 2, 'track_stock' => true, 'is_active' => true]);
    }

    private function user(?string $shopRole = null, string $role = User::ROLE_ADMIN): User
    {
        $n = ++$this->users;

        return User::create(['name' => "Utilisateur {$n}", 'email' => "o{$n}@test.local", 'password' => 'secret-password-1', 'role' => $role, 'shop_role' => $shopRole]);
    }

    private function features(array $features, array $more = []): void
    {
        Setting::write(['shop_features' => $features] + $more);
    }

    public function test_options_are_chosen_by_the_merchant(): void
    {
        $admin = $this->user();
        $base = ['shop_name' => 'Chez Amani', 'shop_currency' => 'USD', 'shop_max_discount' => 10, 'shop_due_days' => 30];
        $this->assertFalse(Commerce::feature('lots'));

        $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_features' => ['lots', 'variants']])->assertRedirect();
        $this->assertTrue(Commerce::feature('lots'));
        $this->assertTrue(Commerce::feature('variants'));
        $this->assertFalse(Commerce::feature('serials'));

        // Double devise : une seconde devise différente et un taux sont exigés.
        $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_features' => ['dual_currency'], 'shop_second_currency' => 'USD', 'shop_exchange_rate' => 2800])
            ->assertSessionHasErrors('shop_exchange_rate');
        $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_features' => ['dual_currency'], 'shop_second_currency' => 'CDF', 'shop_exchange_rate' => 2850])->assertRedirect();
        $this->assertSame('CDF', Commerce::secondCurrency());
        $this->assertSame(2850.0, Commerce::exchangeRate());
        $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_features' => ['bitcoin']])->assertSessionHasErrors('shop_features.0');
        $this->actingAs($admin)->get(route('admin.shop.settings'))->assertOk()->assertSee('Lots et péremption');
    }

    public function test_barcodes_are_drawn_and_internal_codes_are_valid_ean13(): void
    {
        $this->assertTrue(Barcode::isEan13('4006381333931'));
        $this->assertFalse(Barcode::isEan13('4006381333932'));
        $code = Barcode::internal(42);
        $this->assertSame('2000000000428', $code);
        $this->assertTrue(Barcode::isEan13($code));
        $this->assertSame(95, strlen(Barcode::modules($code)));
        // Code 128 : départ (11) + 3 caractères (33) + contrôle (11) + arrêt (13).
        $this->assertSame(68, strlen(Barcode::modules('RIZ')));
        $this->assertStringStartsWith('<svg', Barcode::svg('RIZ-1'));
        foreach (Barcode::CODE128 as $value => $pattern) {
            $this->assertSame($value === 106 ? 13 : 11, array_sum(str_split($pattern)));
        }
    }

    public function test_labels_are_printed_and_missing_codes_created(): void
    {
        $admin = $this->user();
        $soap = Product::create(['name' => 'Savon', 'unit_id' => $this->rice->unit_id, 'sale_price' => 1, 'is_active' => true]);
        $box = $soap->packagings()->create(['name' => 'Carton de 24', 'quantity' => 24, 'barcode' => '6001234567892']);

        $this->actingAs($admin)->get(route('admin.shop.labels.index', ['produit' => $soap->id]))->assertOk()->assertSee('Savon');
        $page = $this->actingAs($admin)->get(route('admin.shop.labels.print', ['format' => 'a4-24', 'price' => 1, 'items' => [
            ['product' => $this->rice->id, 'count' => 3], ['product' => $soap->id, 'count' => 2], ['product' => $soap->id, 'packaging' => $box->id, 'count' => 1],
        ]]))->assertOk();
        $this->assertSame(4, substr_count($page->getContent(), 'class="label"'));
        $page->assertSee('RIZ-1')->assertSee('6001234567892')->assertSee('Sans code-barres ni référence');

        $this->actingAs($admin)->post(route('admin.shop.labels.generate'), ['products' => [$soap->id, $this->rice->id]])->assertRedirect();
        $this->assertSame(Barcode::internal($soap->id), $soap->fresh()->barcode);
        $this->assertSame(Barcode::internal($this->rice->id), $this->rice->fresh()->barcode);
        $soap->forceFill(['barcode' => '6001234567892'])->saveQuietly();
        $this->actingAs($admin)->post(route('admin.shop.labels.generate'), ['products' => [$soap->id]])->assertSessionHas('status', 'Tous les produits choisis ont déjà un code-barres.');
        $this->assertSame('6001234567892', $soap->fresh()->barcode);
    }

    public function test_products_are_exported_and_imported_as_csv(): void
    {
        $admin = $this->user();
        Stock::move($this->rice, $this->store->id, 12, StockMovement::INITIAL);
        $export = $this->actingAs($admin)->get(route('admin.shop.products.export'))->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFnom;reference;code_barres", $csv);
        $this->assertStringContainsString('"Riz parfumé";RIZ-1;', $csv);
        $this->assertStringContainsString(';2,5;0;0;oui;;oui;;12', $csv);

        $file = UploadedFile::fake()->createWithContent('produits.csv', "\xEF\xBB\xBF".implode("\n", [
            'Nom;Référence;Code-barres;Catégorie;Unité;Prix;Coût;Taxe;Stock',
            'Riz parfumé;RIZ-1;;Épicerie > Céréales;;2,75;;;40',
            'Huile 1 L;HUI-1;6001234500004;Épicerie;;3,10;2,2;16;24',
            ';;;;;;;;',
            'Sucre;SUC-1;;;tonneau;1;;;5',
            'Farine;FAR-1;;;;abc;;;',
        ]));
        $this->actingAs($admin)->post(route('admin.shop.products.import.store'), ['file' => $file, 'stock' => '1', 'location_id' => $this->store->id])->assertRedirect(route('admin.shop.products.import'));
        $report = session('import_report');
        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['updated']);
        $this->assertArrayHasKey(5, $report['errors']); // unité inconnue
        $this->assertArrayHasKey(6, $report['errors']); // prix invalide

        $rice = $this->rice->fresh();
        $this->assertSame(2.75, (float) $rice->sale_price);
        $this->assertSame('Épicerie › Céréales', $rice->category->path());
        $this->assertSame(40.0, $rice->stockAt($this->store->id));
        $oil = Product::query()->where('sku', 'HUI-1')->firstOrFail();
        $this->assertSame('6001234500004', $oil->barcode);
        $this->assertSame(16.0, (float) $oil->tax_rate);
        $this->assertSame(2.2, round((float) $oil->cost_price, 2));
        $this->assertSame(24.0, $oil->stockAt($this->store->id));
        $this->assertSame(1, Category::query()->where('name', 'Épicerie')->count());
        $this->assertSame(StockMovement::INITIAL, $oil->movements()->first()->type);
        $this->assertSame([], Stock::check());
        $this->actingAs($admin)->get(route('admin.shop.products.import'))->assertOk()->assertSee('Lignes non importées');
    }

    public function test_goods_are_returned_to_the_supplier_who_then_owes_a_refund(): void
    {
        $admin = $this->user();
        $supplier = Supplier::create(['name' => 'Grossiste', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.shop.purchases.store'), [
            'supplier_id' => $supplier->id, 'location_id' => $this->store->id,
            'lines' => [['product_id' => $this->rice->id, 'quantity' => '100', 'unit_cost' => '2', 'tax_rate' => '10']],
        ])->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();
        $line = $purchase->lines->first();
        $this->actingAs($admin)->post(route('admin.shop.purchases.return', $purchase), ['returned' => [$line->id => '5']])->assertSessionHasErrors('returned');
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1']);
        $this->actingAs($admin)->post(route('admin.shop.purchases.pay', $purchase), ['amount' => '220', 'method' => 'cash'])->assertSessionHasNoErrors();

        // 10 sacs abîmés rendus : sortie de stock, avoir de 22 (TTC), le fournisseur nous doit 22.
        $this->actingAs($admin)->post(route('admin.shop.purchases.return', $purchase), ['returned' => [$line->id => '10'], 'reason' => 'Sacs percés'])->assertSessionHasNoErrors();
        $purchase->refresh();
        $this->assertSame(22.0, (float) $purchase->returned_total);
        $this->assertSame(-22.0, $purchase->due());
        $this->assertSame(90.0, $this->rice->stockAt($this->store->id));
        $this->assertSame(10.0, (float) $line->fresh()->returned_quantity);
        $return = $purchase->returns->first();
        $this->assertMatchesRegularExpression('/^RF-\d{4}-00001$/', $return->number);
        $this->assertSame(StockMovement::SUPPLIER_RETURN, $this->rice->movements()->first()->type);
        $this->assertSame(-22.0, $supplier->balance());

        // Pas plus que reçu, ni plus que ce qu'il doit.
        $this->actingAs($admin)->post(route('admin.shop.purchases.return', $purchase), ['returned' => [$line->id => '95']])->assertSessionHasNoErrors();
        $this->assertSame(0.0, $this->rice->stockAt($this->store->id));
        $this->assertSame(220.0, (float) $purchase->fresh()->returned_total);
        $this->actingAs($admin)->post(route('admin.shop.purchases.refund', $purchase), ['amount' => '500', 'method' => 'cash'])->assertSessionHasErrors('refund');
        $this->actingAs($admin)->post(route('admin.shop.purchases.refund', $purchase), ['amount' => '220', 'method' => 'transfer'])->assertSessionHasNoErrors();
        $this->assertSame(0.0, $purchase->fresh()->due());
        $refund = Payment::query()->where('direction', Payment::IN)->where('purchase_id', $purchase->id)->firstOrFail();

        // Un remboursement annulé : le fournisseur nous doit de nouveau.
        $this->actingAs($admin)->post(route('admin.shop.payments.cancel', $refund))->assertRedirect();
        $this->assertSame(-220.0, $purchase->fresh()->due());
        $this->actingAs($admin)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee('Sacs percés')->assertSee('Le fournisseur vous doit');
        $this->assertSame([], Stock::check());
    }

    public function test_price_lists_set_prices_per_customer_and_quantity(): void
    {
        $admin = $this->user();
        $cashier = $this->user(Commerce::CASHIER, User::ROLE_AUTHOR);
        Stock::move($this->rice, $this->store->id, 500, StockMovement::INITIAL);
        $sack = $this->rice->packagings()->create(['name' => 'Sac de 25', 'quantity' => 25, 'sale_price' => 55]);
        $this->actingAs($admin)->get(route('admin.shop.price-lists.index'))->assertNotFound();
        $this->features(['price_lists']);

        $this->actingAs($admin)->post(route('admin.shop.price-lists.store'), ['name' => 'Grossistes', 'discount' => 10])->assertRedirect();
        $wholesale = PriceList::query()->firstOrFail();
        $this->actingAs($admin)->put(route('admin.shop.price-lists.update', $wholesale), [
            'name' => 'Grossistes', 'discount' => 10, 'is_active' => '1',
            'items' => [
                ['product' => $this->rice->id, 'min_quantity' => 1, 'price' => 2.3],
                ['product' => $this->rice->id, 'min_quantity' => 50, 'price' => 2.1],
                ['product' => $this->rice->id, 'packaging' => $sack->id, 'min_quantity' => 1, 'price' => 50],
            ],
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, $wholesale->items()->count());
        $this->actingAs($admin)->get(route('admin.shop.price-lists.edit', $wholesale))->assertOk()->assertSee('Sac de 25');
        $this->actingAs($admin)->get(route('admin.shop.price-lists.index'))->assertOk()->assertSee('Grossistes');

        // Seul un gérant attribue un tarif à un client.
        $client = Customer::create(['name' => 'Boutique Neema', 'is_active' => true]);
        $this->actingAs($cashier)->put(route('admin.shop.customers.update', $client), ['name' => 'Boutique Neema', 'is_active' => '1', 'price_list_id' => $wholesale->id]);
        $this->assertNull($client->fresh()->price_list_id);
        $this->actingAs($admin)->put(route('admin.shop.customers.update', $client), ['name' => 'Boutique Neema', 'is_active' => '1', 'price_list_id' => $wholesale->id])->assertSessionHasNoErrors();
        $this->assertSame($wholesale->id, $client->fresh()->price_list_id);
        $this->assertSame($wholesale->id, $this->actingAs($cashier)->getJson(route('admin.shop.customers.search', ['q' => 'Neema']))->json('0.price_list_id'));

        // Pricing : palier, conditionnement, remise du tarif, prix normal sans tarif.
        $list = Pricing::listFor($client->fresh());
        $this->assertSame(2.3, Pricing::price($this->rice, null, 10, $list));
        $this->assertSame(2.1, Pricing::price($this->rice, null, 50, $list));
        $this->assertSame(50.0, Pricing::price($this->rice, $sack, 1, $list));
        $oil = Product::create(['name' => 'Huile', 'unit_id' => $this->rice->unit_id, 'sale_price' => 4, 'is_active' => true]);
        $this->assertSame(3.6, Pricing::price($oil, null, 1, $list));
        $this->assertNull(Pricing::listFor(null));

        // En caisse : le caissier ne choisit pas le prix, le tarif du client s'applique.
        $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk();
        $this->actingAs($cashier)->post(route('admin.shop.pos.open'), ['register_id' => Register::query()->firstOrFail()->id])->assertRedirect(route('admin.shop.pos'));
        $html = $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk()->getContent();
        preg_match('#<script type="application/json" id="gp-boot">(.*?)</script>#s', $html, $m);
        $boot = json_decode($m[1], true);
        $this->assertSame('Grossistes', $boot['pricing']['lists'][$wholesale->id]['name']);
        $this->assertNull($boot['pricing']['default_id']);
        $sale = $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), [
            'uuid' => (string) Str::uuid(), 'customer_id' => $client->id,
            'lines' => [['product_id' => $this->rice->id, 'quantity' => 60, 'unit_price' => 1], ['product_id' => $this->rice->id, 'packaging_id' => $sack->id, 'quantity' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 226]],
        ])->assertCreated()->json();
        $saved = Sale::query()->findOrFail($sale['id']);
        $this->assertSame([2.1, 50.0], $saved->lines->map(fn ($l) => (float) $l->unit_price)->all());
        $this->assertSame(226.0, (float) $saved->total);

        // Tarif par défaut (clients sans tarif) ; tarif supprimé : prix normal.
        $this->actingAs($admin)->put(route('admin.shop.price-lists.update', $wholesale), ['name' => 'Grossistes', 'discount' => 10, 'is_active' => '1', 'is_default' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(2.25, Pricing::price($this->rice, null, 1, Pricing::listFor(null)));
        $this->actingAs($admin)->delete(route('admin.shop.price-lists.destroy', $wholesale))->assertRedirect(route('admin.shop.price-lists.index'));
        $this->assertNull($client->fresh()->price_list_id);
        $this->assertNull(Pricing::listFor($client->fresh()));
    }

    public function test_variants_are_generated_from_options_and_sold_individually(): void
    {
        $admin = $this->user();
        $this->features(['variants', 'price_lists']);
        $shirt = Product::create(['name' => 'T-shirt', 'unit_id' => $this->rice->unit_id, 'sale_price' => 10, 'tax_rate' => 16, 'track_stock' => true, 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.shop.products.edit', $shirt))->assertOk()->assertSee('Créer les variantes');

        $this->actingAs($admin)->put(route('admin.shop.products.variants', $shirt), ['options' => [
            ['name' => 'Taille', 'values' => 'S, M, L'], ['name' => 'Couleur', 'values' => 'Rouge, Bleu'], ['name' => '', 'values' => ''],
        ]])->assertSessionHasNoErrors()->assertSessionHas('status', '6 variantes créées.');
        $shirt->refresh();
        $this->assertTrue($shirt->isModel());
        $this->assertSame(6, $shirt->variants()->count());
        $red = $shirt->variants()->where('name', 'T-shirt — M / Rouge')->firstOrFail();
        $this->assertSame(['Taille' => 'M', 'Couleur' => 'Rouge'], $red->variant_values);
        $this->assertSame(16.0, (float) $red->tax_rate);

        // Prix et références par variante ; une combinaison retirée est désactivée, pas supprimée.
        $this->actingAs($admin)->put(route('admin.shop.products.variants', $shirt), [
            'options' => [['name' => 'Taille', 'values' => 'S, M'], ['name' => 'Couleur', 'values' => 'Rouge, Bleu']],
            'variants' => [$red->id => ['sku' => 'TS-M-R', 'barcode' => '', 'sale_price' => '12', 'is_active' => '1']],
        ])->assertSessionHasNoErrors()->assertSessionHas('status', 'Variantes enregistrées. 2 variantes désactivées (combinaisons retirées).');
        $this->assertSame(4, $shirt->variants()->where('is_active', true)->count());
        $this->assertSame('TS-M-R', $red->fresh()->sku);
        $this->assertSame(12.0, (float) $red->fresh()->sale_price);
        $this->actingAs($admin)->put(route('admin.shop.products.variants', $shirt), ['options' => [['name' => 'Taille', 'values' => 'S'], ['name' => 'taille', 'values' => 'M']]])
            ->assertSessionHasErrors('options');

        // Le modèle suit : nom et champs communs recopiés.
        $this->actingAs($admin)->put(route('admin.shop.products.update', $shirt), ['name' => 'Tee-shirt', 'unit_id' => $shirt->unit_id, 'sale_price' => 10, 'tax_rate' => 0, 'track_stock' => '1', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Tee-shirt — M / Rouge', $red->fresh()->name);
        $this->assertSame(0.0, (float) $red->fresh()->tax_rate);

        // Le modèle n'est ni vendu, ni stocké, ni proposé à la recherche ; la variante oui.
        Stock::move($red->fresh(), $this->store->id, 5, StockMovement::INITIAL);
        try {
            Stock::move($shirt->fresh(), $this->store->id, 5, StockMovement::INITIAL);
            $this->fail('Un modèle ne doit pas avoir de stock.');
        } catch (\App\Commerce\StockException) {
        }
        $found = collect($this->actingAs($admin)->getJson(route('admin.shop.products.search', ['q' => 'shirt']))->json())->pluck('id');
        $this->assertFalse($found->contains($shirt->id));
        $this->assertTrue($found->contains($red->id));
        $this->assertTrue(collect($this->actingAs($admin)->getJson(route('admin.shop.products.search', ['q' => 'shirt', 'models' => 1]))->json())->pluck('id')->contains($shirt->id));
        $this->actingAs($admin)->get(route('admin.shop.products.index'))->assertOk()->assertSee('6 variantes')->assertDontSee('Tee-shirt — M / Rouge');
        $this->actingAs($admin)->get(route('admin.shop.products.index', ['q' => 'TS-M-R']))->assertOk()->assertSee('Tee-shirt — M / Rouge');

        // Un prix de tarif posé sur le modèle vaut pour ses variantes.
        $list = PriceList::create(['name' => 'Revendeurs', 'is_active' => true]);
        $list->items()->create(['product_id' => $shirt->id, 'min_quantity' => 1, 'price' => 8]);
        $list->load('items');
        $this->assertSame(8.0, Pricing::price($red->fresh(), null, 1, $list));

        // Un produit qui a déjà du stock ne devient pas un modèle.
        Stock::move($this->rice, $this->store->id, 3, StockMovement::INITIAL);
        $this->actingAs($admin)->put(route('admin.shop.products.variants', $this->rice), ['options' => [['name' => 'Poids', 'values' => '1 kg, 5 kg']]])->assertSessionHasErrors('options');
        $this->assertFalse(Commerce::feature('lots'));
    }

    public function test_lots_leave_first_expired_first_and_follow_transfers_and_returns(): void
    {
        $admin = $this->user();
        $cashier = $this->user(Commerce::CASHIER, User::ROLE_AUTHOR);
        Stock::move($this->rice, $this->store->id, 10, StockMovement::INITIAL); // avant le suivi par lot
        $this->features(['lots'], ['shop_expiry_days' => 30]);
        $this->actingAs($admin)->put(route('admin.shop.products.update', $this->rice), ['name' => 'Riz parfumé', 'sku' => 'RIZ-1', 'unit_id' => $this->rice->unit_id, 'sale_price' => 2.5, 'track_stock' => '1', 'track_lots' => '1', 'is_active' => '1'])->assertSessionHasNoErrors();
        $rice = $this->rice->fresh();
        $this->assertTrue($rice->track_lots);
        $this->assertSame(10.0, (float) Lot::query()->whereNull('number')->value('quantity'));

        // Réception : lots numérotés avec date de péremption.
        $supplier = Supplier::create(['name' => 'Rizerie', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.shop.purchases.store'), ['supplier_id' => $supplier->id, 'location_id' => $this->store->id, 'lines' => [
            ['product_id' => $rice->id, 'quantity' => '20', 'unit_cost' => '2'], ['product_id' => $rice->id, 'quantity' => '30', 'unit_cost' => '2'],
        ]])->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();
        [$first, $second] = $purchase->lines->all();
        $this->actingAs($admin)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee('Péremption');
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1', 'lots' => [
            $first->id => ['number' => 'A-10', 'expires_at' => today()->addDays(10)->toDateString()],
            $second->id => ['number' => 'B-90', 'expires_at' => today()->addDays(90)->toDateString()],
        ]])->assertSessionHasNoErrors();
        Stock::move($rice, $this->store->id, 5, StockMovement::ADJUSTMENT, null, null, null, null, ['number' => 'C-OLD', 'expires_at' => today()->subDay()->toDateString()]);
        $lot = fn (string $number) => Lot::query()->where('number', $number)->firstOrFail();
        $this->assertSame(20.0, (float) $lot('A-10')->quantity);
        $this->assertSame(65.0, $rice->stockAt($this->store->id));

        // Vente de 25 : le lot A (péremption la plus proche) puis le lot B ; ni le périmé ni le stock sans lot.
        $this->actingAs($cashier)->get(route('admin.shop.pos'));
        $this->actingAs($cashier)->post(route('admin.shop.pos.open'), ['register_id' => Register::query()->firstOrFail()->id]);
        $sale = $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), ['uuid' => (string) Str::uuid(),
            'lines' => [['product_id' => $rice->id, 'quantity' => 25]], 'payments' => [['method' => 'cash', 'amount' => 62.5]]])->assertCreated()->json();
        $this->assertSame(0.0, (float) $lot('A-10')->quantity);
        $this->assertSame(25.0, (float) $lot('B-90')->quantity);
        $this->assertSame(5.0, (float) $lot('C-OLD')->quantity);
        $this->assertSame(2, StockMovement::query()->where(['type' => StockMovement::SALE, 'source_id' => $sale['id']])->count());

        // Avoir : la marchandise rendue retourne dans le lot d'où elle était sortie.
        $saved = Sale::query()->findOrFail($sale['id']);
        \App\Commerce\Sales::creditNote($saved, [$saved->lines->first()->id => 8], true, $admin);
        $this->assertSame(8.0, (float) $lot('A-10')->quantity);

        // Transfert : le lot garde son numéro et sa date dans le magasin d'arrivée.
        $depot = Location::create(['name' => 'Dépôt', 'type' => 'warehouse', 'is_active' => true]);
        $transfer = \App\Commerce\Models\Transfer::create(['number' => 'TR-1', 'from_location_id' => $this->store->id, 'to_location_id' => $depot->id, 'status' => \App\Commerce\Models\Transfer::DRAFT]);
        $transfer->lines()->create(['product_id' => $rice->id, 'quantity' => 10]);
        Stock::transfer($transfer);
        $arrived = Lot::query()->where('location_id', $depot->id)->get();
        $this->assertSame(['A-10' => 8.0, 'B-90' => 2.0], $arrived->mapWithKeys(fn ($l) => [$l->number => (float) $l->quantity])->sortKeys()->all());
        $this->assertSame(today()->addDays(10)->toDateString(), $arrived->firstWhere('number', 'A-10')->expires_at->toDateString());

        // Écran des lots, alerte du tableau de bord et sortie en perte du lot périmé.
        $this->actingAs($admin)->get(route('admin.shop.lots.index'))->assertOk()->assertSee('C-OLD')->assertDontSee('B-90');
        $this->actingAs($admin)->get(route('admin.shop.dashboard'))->assertOk()->assertSee('1 lot périmé encore en stock.');
        $this->actingAs($admin)->post(route('admin.shop.lots.loss', $lot('C-OLD')))->assertSessionHasNoErrors();
        $this->assertSame(0.0, (float) $lot('C-OLD')->quantity);
        $this->assertSame(StockMovement::LOSS, StockMovement::query()->where('lot_id', $lot('C-OLD')->id)->latest('id')->value('type'));

        // Retour fournisseur : les lots de cet achat sortent d'abord.
        $this->actingAs($admin)->post(route('admin.shop.purchases.return', $purchase), ['returned' => [$second->id => '3']])->assertSessionHasNoErrors();
        $this->assertSame(20.0, (float) $lot('B-90')->quantity);
        $this->assertSame([], Stock::check());
    }

    public function test_serial_numbers_are_received_sold_and_returned(): void
    {
        $admin = $this->user();
        $this->features(['serials']);
        $phone = Product::create(['name' => 'Téléphone X1', 'unit_id' => $this->rice->unit_id, 'sale_price' => 120, 'track_stock' => true, 'track_serials' => true, 'is_active' => true]);
        $supplier = Supplier::create(['name' => 'Grossiste mobile', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.shop.purchases.store'), ['supplier_id' => $supplier->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $phone->id, 'quantity' => '3', 'unit_cost' => '90']]])->assertRedirect();
        $purchase = Purchase::query()->firstOrFail();
        $line = $purchase->lines->first();
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1', 'serials' => [$line->id => "IMEI-1\nIMEI-2\nIMEI-3\nIMEI-4"]])->assertSessionHasErrors('receive');
        $this->assertSame(0.0, $phone->stockAt($this->store->id));
        $this->actingAs($admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1', 'serials' => [$line->id => "IMEI-1\nIMEI-2, IMEI-3"]])->assertSessionHasNoErrors();
        $this->assertSame(3, \App\Commerce\Models\Serial::query()->where('status', 'in_stock')->count());

        // Facture : un numéro par unité, exigé à la validation.
        $client = Customer::create(['name' => 'Kito', 'is_active' => true]);
        $draft = ['type' => 'invoice', 'customer_id' => $client->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $phone->id, 'quantity' => 2, 'serials' => 'IMEI-2']]];
        $this->actingAs($admin)->post(route('admin.shop.sales.store'), $draft)->assertRedirect();
        $sale = Sale::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.shop.sales.validate', $sale))->assertSessionHasErrors();
        $this->assertSame(Sale::DRAFT, $sale->fresh()->status);
        $this->actingAs($admin)->put(route('admin.shop.sales.update', $sale), array_replace_recursive($draft, ['lines' => [['serials' => "IMEI-2\nIMEI-9"]]]))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.shop.sales.validate', $sale))->assertSessionHasNoErrors();
        $sold = \App\Commerce\Models\Serial::query()->where('status', 'sold')->pluck('serial')->sort()->values()->all();
        $this->assertSame(['IMEI-2', 'IMEI-9'], $sold); // IMEI-9 inconnu : créé à la vente
        $this->actingAs($admin)->get(route('admin.shop.serials.index', ['q' => 'IMEI-2']))->assertOk()->assertSee($sale->fresh()->number)->assertSee('Kito');

        // Un numéro déjà vendu ne se revend pas ; un avoir le remet en stock.
        $saleLine = $sale->fresh()->lines->first();
        \App\Commerce\Sales::creditNote($sale->fresh(), [$saleLine->id => 1], true, $admin);
        $this->assertSame('in_stock', \App\Commerce\Models\Serial::query()->where('serial', 'IMEI-2')->value('status'));
        $this->assertSame([], Stock::check());
    }

    public function test_dual_currency_cash_is_counted_in_each_currency(): void
    {
        $cashier = $this->user(Commerce::CASHIER, User::ROLE_AUTHOR);
        $this->features(['dual_currency'], ['shop_second_currency' => 'CDF', 'shop_exchange_rate' => 2800]);
        Stock::move($this->rice, $this->store->id, 100, StockMovement::INITIAL);
        $this->rice->update(['sale_price' => 10]);
        $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk()->assertSee('Fond de caisse en CDF');
        $this->actingAs($cashier)->post(route('admin.shop.pos.open'), ['register_id' => Register::query()->firstOrFail()->id, 'opening_cash' => 50, 'opening_foreign' => 100000]);
        $html = $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk()->getContent();
        preg_match('#<script type="application/json" id="gp-boot">(.*?)</script>#s', $html, $m);
        $this->assertSame(['code' => 'CDF', 'rate' => 2800, 'decimals' => 0], json_decode($m[1], true)['second']);

        // 30 USD payés 100 000 CDF (35,71 USD) : monnaie rendue en USD.
        $first = $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), ['uuid' => (string) Str::uuid(),
            'lines' => [['product_id' => $this->rice->id, 'quantity' => 3]], 'payments' => [['method' => 'cash', 'amount' => 100000, 'currency' => 'CDF']]])
            ->assertCreated()->assertJsonPath('change', 5.71)->assertJsonPath('change_currency', 'USD')->json();
        $payment = Payment::query()->where('sale_id', $first['id'])->firstOrFail();
        $this->assertSame(30.0, (float) $payment->amount);
        $this->assertSame([100000.0, -5.71], [(float) $payment->cash_foreign, (float) $payment->cash_main]);
        $this->actingAs($cashier)->get($first['print'])->assertOk()->assertSee('Taux : 1 USD = 2 800 CDF');

        // 20 USD payés 25 USD : monnaie rendue en CDF (5 USD = 14 000 CDF).
        $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), ['uuid' => (string) Str::uuid(), 'change_currency' => 'CDF',
            'lines' => [['product_id' => $this->rice->id, 'quantity' => 2]], 'payments' => [['method' => 'cash', 'amount' => 25]]])
            ->assertCreated()->assertJsonPath('change_out', 14000)->assertJsonPath('change_currency', 'CDF');

        // Tiroir : USD = 50 − 5,71 + 25 ; CDF = 100 000 + 100 000 − 14 000.
        $session = \App\Commerce\Registers::current($cashier);
        $this->assertSame(69.29, \App\Commerce\Registers::expectedCash($session));
        $this->assertSame(186000.0, \App\Commerce\Registers::expectedForeign($session));
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', $session))->assertOk()->assertSee('Espèces comptées en CDF');
        $this->actingAs($cashier)->post(route('admin.shop.registers.close', $session), ['counted_cash' => 69.29])->assertSessionHasErrors('counted_foreign');
        $this->actingAs($cashier)->post(route('admin.shop.registers.close', $session), ['counted_cash' => 69.29, 'counted_foreign' => 185000])->assertRedirect();
        $closed = $session->fresh();
        $this->assertSame(0.0, (float) $closed->difference);
        $this->assertSame(-1000.0, (float) $closed->difference_foreign);
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', $closed))->assertOk()->assertSee('Écart en CDF');
    }
}
