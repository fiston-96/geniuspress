<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Loyalty;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\LoyaltyEntry;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\Sale;
use App\Commerce\Models\Unit;
use App\Commerce\QrCode;
use App\Commerce\Sales;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Boutique, option « fidélité » : points gagnés, utilisés, repris par avoir, carte client à QR code. */
class CommerceLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    private Location $store;

    private Product $rice;

    private Product $oil;

    private Customer $amani;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani']);
        Commerce::enable();
        // 1 point par dollar acheté, 1 point = 0,10 $.
        Setting::write(['shop_features' => ['loyalty'], 'shop_loyalty_amount' => 1, 'shop_loyalty_value' => 0.1, 'shop_loyalty_min' => 0]);
        $this->store = Location::query()->firstOrFail();
        $base = ['unit_id' => Unit::query()->value('id'), 'track_stock' => false, 'is_active' => true];
        $this->rice = Product::create($base + ['name' => 'Riz', 'sku' => 'RIZ', 'sale_price' => 10]);
        $this->oil = Product::create($base + ['name' => 'Huile', 'sku' => 'HUI', 'sale_price' => 5]);
        $this->amani = Customer::create(['name' => 'Amani K.', 'phone' => '+243 990 000 001', 'is_active' => true]);
    }

    private function user(?string $shopRole = null, string $role = User::ROLE_ADMIN): User
    {
        $n = ++$this->users;

        return User::create(['name' => "Utilisateur {$n}", 'email' => "f{$n}@test.local", 'password' => 'secret-password-1', 'role' => $role, 'shop_role' => $shopRole]);
    }

    private function cashier(): User
    {
        $cashier = $this->user(Commerce::CASHIER, User::ROLE_EDITOR);
        $register = Register::create(['location_id' => $this->store->id, 'name' => 'Caisse '.$this->users, 'is_active' => true]);
        $this->actingAs($cashier)->post(route('admin.shop.pos.open'), ['register_id' => $register->id, 'opening_cash' => 0])->assertRedirect();

        return $cashier;
    }

    private function sell(User $user, array $data = [], float $rice = 2, float $oil = 0)
    {
        $lines = [['product_id' => $this->rice->id, 'quantity' => $rice]];
        if ($oil > 0) {
            $lines[] = ['product_id' => $this->oil->id, 'quantity' => $oil];
        }

        return $this->actingAs($user)->postJson(route('admin.shop.pos.sale'), $data + [
            'uuid' => (string) Str::uuid(), 'customer_id' => $this->amani->id, 'lines' => $lines, 'payments' => [['method' => 'cash', 'amount' => 100]],
        ]);
    }

    private function points(): int
    {
        return Loyalty::balance($this->amani);
    }

    public function test_a_sale_to_a_known_customer_earns_points_once(): void
    {
        $cashier = $this->cashier();
        $uuid = (string) Str::uuid();
        $this->sell($cashier, ['uuid' => $uuid], 2)->assertCreated()->assertJsonPath('loyalty.earned', 20)->assertJsonPath('loyalty.balance', 20);
        $this->assertSame(20, $this->points());
        // Même vente renvoyée (coupure réseau) : rien de plus.
        $this->sell($cashier, ['uuid' => $uuid], 2)->assertOk()->assertJsonPath('loyalty.balance', 20);
        $this->assertSame(20, $this->points());
        // Client de passage : aucun point.
        $this->sell($cashier, ['customer_id' => null])->assertCreated()->assertJsonPath('loyalty', null);
        $this->assertSame(1, LoyaltyEntry::query()->count());
        // Option inactive : ni points, ni donnée de fidélité à la caisse.
        Setting::write(['shop_features' => []]);
        $this->sell($cashier)->assertCreated()->assertJsonPath('loyalty', null);
        $this->assertSame(20, $this->points());
        $this->actingAs($cashier)->getJson(route('admin.shop.customers.search', ['q' => 'Amani']))->assertOk()->assertJsonPath('0.points', null);
    }

    public function test_points_are_a_discount_outside_the_cashier_limit(): void
    {
        Setting::write(['shop_max_discount' => 10]);
        Loyalty::adjust($this->amani, 100, 'Reprise', $this->user());
        $cashier = $this->cashier();
        // 25 $ − 10 % de remise = 22,50 $ ; 100 points = 10 $ de moins → 12,50 $, 12 points gagnés.
        $response = $this->sell($cashier, ['discount' => 2.5, 'points' => 100], 2, 1)->assertCreated()->assertJsonPath('total', 12.5);
        $response->assertJsonPath('loyalty.used', 100)->assertJsonPath('loyalty.earned', 12)->assertJsonPath('loyalty.balance', 12);
        $sale = Sale::query()->findOrFail($response->json('id'));
        $this->assertEqualsWithDelta(10, $sale->lines->sum('points_discount'), 0.001);
        $this->assertEqualsWithDelta(12.5, $sale->discount_total, 0.001);
        $this->assertSame(87.5, (float) $response->json('change'));
        // Le plafond du caissier tient toujours pour ses propres remises.
        $this->sell($cashier, ['discount' => 5, 'points' => 1], 2, 1)->assertStatus(422);
        $this->assertSame(12, $this->points());
        // Ticket et facture A4 portent les points.
        $this->actingAs($cashier)->get(route('admin.shop.sales.print', [$sale, 'format' => 'ticket']))->assertOk()->assertSee('Solde de points')->assertSee('−100');
        $this->actingAs($cashier)->get(route('admin.shop.sales.print', $sale))->assertOk()->assertSee('100 points utilisés');
        $this->actingAs($cashier)->get(route('admin.shop.sales.show', $sale))->assertOk()->assertSee('12 points gagnés');
    }

    public function test_points_never_exceed_the_balance_the_basket_or_the_minimum(): void
    {
        $cashier = $this->cashier();
        Loyalty::adjust($this->amani, 150, 'Reprise', $this->user());
        $this->sell($cashier, ['points' => 151])->assertStatus(422);
        $this->sell($cashier, ['points' => 10, 'customer_id' => null])->assertStatus(422);
        Setting::write(['shop_loyalty_min' => 200]);
        $this->sell($cashier, ['points' => 10])->assertStatus(422);
        Setting::write(['shop_loyalty_min' => 100]);
        $this->assertSame(0, Sale::query()->count());
        // Panier de 10 $ : 100 points suffisent, les 50 autres restent au client ; rien à payer, rien de gagné.
        $this->sell($cashier, ['points' => 150, 'payments' => []], 1)->assertCreated()->assertJsonPath('total', 0)->assertJsonPath('loyalty.used', 100)->assertJsonPath('due', 0);
        $this->assertSame(50, $this->points());
        Setting::write(['shop_features' => []]);
        $this->sell($cashier, ['points' => 10])->assertStatus(422);
    }

    public function test_credit_notes_take_back_and_give_back_points(): void
    {
        $manager = $this->user();
        Loyalty::adjust($this->amani, 60, 'Reprise', $manager);
        $cashier = $this->cashier();
        // 3 × 10 $ − 6 $ de points = 24 $ : 24 points gagnés, solde 24.
        $sale = Sale::query()->findOrFail($this->sell($cashier, ['points' => 60], 3)->assertCreated()->json('id'));
        $this->assertSame(24, $this->points());
        $line = $sale->lines->first();
        // Un article repris sur trois : 8 points gagnés repris, 20 points utilisés rendus.
        Sales::creditNote($sale, [$line->id => 1], false, $manager);
        $this->assertSame(24 - 8 + 20, $this->points());
        // Même option désactivée, l'annulation remet le client exactement où il était.
        Setting::write(['shop_features' => []]);
        Sales::cancel($sale->refresh()->load('lines'), $manager);
        $this->assertSame(60, $this->points());
        $this->assertSame(0, (int) LoyaltyEntry::query()->whereIn('kind', ['earn', 'earn_back'])->sum('points'));

        // Vente payée entièrement en points : l'annulation les rend aussi.
        Setting::write(['shop_features' => ['loyalty']]);
        Loyalty::adjust($this->amani, 40, 'Geste', $manager);
        $free = Sale::query()->findOrFail($this->sell($cashier, ['points' => 100, 'payments' => []], 1)->assertCreated()->json('id'));
        $this->assertSame(0, $this->points());
        Sales::cancel($free, $manager);
        $this->assertSame(100, $this->points());
    }

    public function test_only_a_manager_corrects_points_and_never_below_zero(): void
    {
        $manager = $this->user(Commerce::MANAGER, User::ROLE_EDITOR);
        $cashier = $this->user(Commerce::CASHIER, User::ROLE_EDITOR);
        $url = route('admin.shop.customers.points', $this->amani);
        $this->actingAs($cashier)->post($url, ['points' => 50, 'reason' => 'x'])->assertForbidden();
        $this->actingAs($manager)->post($url, ['points' => 50])->assertSessionHasErrors('reason');
        $this->actingAs($manager)->post($url, ['points' => 50, 'reason' => 'Geste commercial'])->assertSessionHasNoErrors();
        $this->actingAs($manager)->post($url, ['points' => -51, 'reason' => 'Erreur'])->assertSessionHasErrors('points');
        $this->assertSame(50, $this->points());
        $this->assertDatabaseHas('shop_logs', ['action' => 'loyalty.adjusted', 'user_id' => $manager->id]);
        $this->actingAs($manager)->get(route('admin.shop.customers.show', $this->amani))->assertOk()->assertSee('Geste commercial')->assertSee('50 points');
        $this->actingAs($cashier)->get(route('admin.shop.customers.show', $this->amani))->assertOk()->assertDontSee('Corriger les points');
    }

    public function test_the_card_is_a_qr_code_found_by_scan_and_replaceable(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->get(route('admin.shop.customers.show', $this->amani))->assertOk()->assertSee('Créer la carte à QR code');
        $this->actingAs($cashier)->get(route('admin.shop.customers.card', $this->amani))->assertOk()->assertSee('Amani K.')->assertSee('<svg', false);
        $code = $this->amani->refresh()->card_code;
        $this->assertSame($code, Loyalty::parse(' '.strtolower($code).' '));
        $this->assertStringNotContainsString('990', $code);

        $find = fn (string $q) => $this->actingAs($cashier)->getJson(route('admin.shop.customers.search', ['q' => $q]))->assertOk();
        $find($code)->assertJsonCount(1)->assertJsonPath('0.id', $this->amani->id)->assertJsonPath('0.points', 0);
        $find(substr($code, 0, 10))->assertJsonCount(0); // jamais un code incomplet
        $this->actingAs($cashier)->post(route('admin.shop.customers.card.renew', $this->amani))->assertRedirect();
        $find($code)->assertJsonCount(0);
        $find($this->amani->refresh()->card_code)->assertJsonCount(1);
        $this->assertDatabaseHas('shop_logs', ['action' => 'loyalty.renewed']);

        // Planche : tous les clients actifs, chacun avec son propre code.
        Customer::create(['name' => 'Bahati', 'is_active' => true]);
        Customer::create(['name' => 'Parti', 'is_active' => false]);
        $this->actingAs($cashier)->get(route('admin.shop.customers.cards'))->assertOk()->assertSee('Bahati')->assertDontSee('Parti');
        $this->actingAs($cashier)->get(route('admin.shop.customers.index'))->assertOk()->assertSee('Imprimer les cartes de fidélité');

        Setting::write(['shop_features' => []]);
        $this->actingAs($cashier)->get(route('admin.shop.customers.cards'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.shop.customers.card', $this->amani))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.shop.customers.index'))->assertOk()->assertDontSee('Imprimer les cartes de fidélité');
    }

    public function test_qr_codes_follow_the_standard(): void
    {
        // Dessin de référence relu par un décodeur indépendant (OpenCV) lors du développement.
        $rows = array_map(fn ($row) => implode('', array_map('intval', $row)), QrCode::matrix('GPC23456789ABCDEF'));
        $this->assertCount(25, $rows);
        $this->assertSame('1111111', substr($rows[0], 0, 7));
        $this->assertSame('1111111', substr($rows[0], -7));
        $this->assertSame('1111111', substr($rows[24], 0, 7));
        $this->assertSame('bd830a29e4fd9bcd8b1ce9bda3d3937a', md5(implode("\n", $rows)));
        $this->assertCount(57, QrCode::matrix(str_repeat('é', 75)));
        $this->assertStringContainsString('aria-label="Carte &lt;1&gt;"', QrCode::svg('A', 'Carte <1>'));
        $this->expectException(\InvalidArgumentException::class);
        QrCode::matrix(str_repeat('a', 152));
    }

    public function test_settings_check_the_rules_of_the_programme(): void
    {
        $admin = $this->user();
        $base = ['shop_name' => 'Chez Amani', 'shop_currency' => 'USD', 'shop_prices_include_tax' => 1, 'commerce_enabled' => 1, 'shop_features' => ['loyalty']];
        $this->actingAs($admin)->get(route('admin.shop.settings'))->assertOk()->assertSee('Achat pour 1 point (USD)');
        foreach ([[0, 0.1], [1, 0], [1, 2]] as [$amount, $value]) {
            $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_loyalty_amount' => $amount, 'shop_loyalty_value' => $value])->assertSessionHasErrors('shop_loyalty_value');
        }
        $this->actingAs($admin)->put(route('admin.shop.settings.update'), $base + ['shop_loyalty_amount' => 10, 'shop_loyalty_value' => 0.25, 'shop_loyalty_min' => 20])->assertSessionHasNoErrors();
        $this->assertSame([10.0, 0.25, 20], [Loyalty::amount(), Loyalty::value(), Loyalty::minimum()]);
    }

    public function test_the_report_shows_points_and_what_they_are_worth(): void
    {
        $admin = $this->user();
        Loyalty::adjust($this->amani, 30, 'Reprise', $admin);
        $cashier = $this->cashier();
        $this->sell($cashier, ['points' => 30], 2)->assertCreated(); // 20 − 3 = 17 $, 17 points
        $this->actingAs($admin)->get(route('admin.shop.reports.show', 'fidelite'))->assertOk()->assertSee('Amani K.')->assertSee('Remises en points');
        $report = (new \App\Commerce\Reports(\App\Commerce\Period::fromRequest(request())))->table('fidelite');
        $this->assertEquals(['earned' => 17, 'used' => 30, 'adjusted' => 30, 'discount' => 3, 'balance' => 17, 'worth' => 1.7], $report['totals']);
        Setting::write(['shop_features' => []]);
        $this->actingAs($admin)->get(route('admin.shop.reports.show', 'fidelite'))->assertNotFound();
    }
}
