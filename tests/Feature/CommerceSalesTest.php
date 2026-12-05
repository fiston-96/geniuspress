<?php

namespace Tests\Feature;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Location;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Register;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Unit;
use App\Commerce\Payments;
use App\Commerce\Registers;
use App\Commerce\SaleException;
use App\Commerce\Sales;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ShopDebtReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Boutique, phase 2 : ventes, caisse, avoirs, règlements, dettes des clients. */
class CommerceSalesTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    private Location $store;

    private Product $rice;

    private Product $soap;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani', 'shop_max_discount' => 10]);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $unit = Unit::query()->value('id');
        $this->rice = Product::create(['name' => 'Riz parfumé', 'unit_id' => $unit, 'sale_price' => 2.5, 'cost_price' => 1.8, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true]);
        $this->rice->packagings()->create(['name' => 'Sac de 25', 'quantity' => 25, 'sale_price' => 55]);
        $this->soap = Product::create(['name' => 'Savon', 'unit_id' => $unit, 'sale_price' => 11.6, 'tax_rate' => 16, 'track_stock' => true, 'is_active' => true]);
        Stock::move($this->rice, $this->store->id, 100, StockMovement::INITIAL);
        Stock::move($this->soap, $this->store->id, 20, StockMovement::INITIAL);
    }

    private function user(?string $shopRole = null, string $role = User::ROLE_AUTHOR): User
    {
        $n = ++$this->users;

        return User::create(['name' => "Utilisateur {$n}", 'email' => "u{$n}@test.local", 'password' => 'secret-password-1', 'role' => $role, 'shop_role' => $shopRole]);
    }

    private function admin(): User
    {
        return $this->user(null, User::ROLE_ADMIN);
    }

    private function openRegister(?User $user = null)
    {
        $register = Register::create(['location_id' => $this->store->id, 'name' => 'Caisse 1']);

        return Registers::open($register, $user ?? $this->admin(), 50);
    }

    private function pos(array $data, ?User $user = null, $session = null): array
    {
        $user ??= $this->admin();

        return Sales::pos($data + ['uuid' => (string) Str::uuid()], $user, $session ?? $this->openRegister($user));
    }

    public function test_amounts_extract_or_add_the_tax(): void
    {
        $this->assertSame(['ht' => 10.0, 'tax' => 1.6, 'total' => 11.6], Sales::amounts(1, 11.6, 0, 16, true));
        $this->assertSame(['ht' => 11.6, 'tax' => 1.86, 'total' => 13.46], Sales::amounts(1, 11.6, 0, 16, false));
        $this->assertSame(['ht' => 9.0, 'tax' => 0.0, 'total' => 9.0], Sales::amounts(4, 2.5, 1, 0, true));
    }

    public function test_a_till_sale_gives_change_takes_stock_and_is_idempotent(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $uuid = (string) Str::uuid();
        $data = ['uuid' => $uuid, 'lines' => [
            ['product_id' => $this->rice->id, 'packaging_id' => $this->rice->packagings->first()->id, 'quantity' => 1],
            ['product_id' => $this->soap->id, 'quantity' => 2],
        ], 'payments' => [['method' => 'cash', 'amount' => 100]]];

        $result = Sales::pos($data, $user, $session);
        $sale = $result['sale'];
        $this->assertTrue($result['created']);
        $this->assertSame(Sale::TICKET, $sale->type);
        $this->assertMatchesRegularExpression('/^TK-\d{4}-00001$/', $sale->number);
        $this->assertSame(78.2, (float) $sale->total); // 55 + 2 × 11,60
        $this->assertSame(3.2, (float) $sale->tax_total);
        $this->assertSame(21.8, $result['change']);
        $this->assertSame(78.2, (float) $sale->paid_total);
        $this->assertSame(75.0, $this->rice->stockAt($this->store->id), 'Le sac de 25 sort 25 unités.');
        $this->assertSame(18.0, $this->soap->stockAt($this->store->id));
        $this->assertSame(128.2, Registers::expectedCash($session), 'Fond 50 + 78,20 encaissés (la monnaie rendue ne compte pas).');

        $again = Sales::pos($data, $user, $session);
        $this->assertFalse($again['created']);
        $this->assertSame($sale->id, $again['sale']->id);
        $this->assertSame(1, Sale::query()->count());
    }

    public function test_an_unpaid_sale_needs_a_customer_within_their_credit_limit(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $line = [['product_id' => $this->rice->id, 'quantity' => 10]]; // 25 $

        try {
            Sales::pos(['uuid' => (string) Str::uuid(), 'lines' => $line, 'payments' => [['method' => 'cash', 'amount' => 10]]], $user, $session);
            $this->fail('Une vente à crédit sans client doit être refusée.');
        } catch (SaleException $e) {
            $this->assertStringContainsString('demande un client', $e->getMessage());
        }
        $this->assertSame(0, Sale::query()->count(), 'Rien n’est enregistré quand la vente est refusée.');
        $this->assertSame(100.0, $this->rice->stockAt($this->store->id));

        $amani = Customer::create(['name' => 'Amani', 'credit_limit' => 20]);
        $sale = Sales::pos(['uuid' => (string) Str::uuid(), 'customer_id' => $amani->id, 'lines' => $line, 'payments' => [['method' => 'cash', 'amount' => 10]]], $user, $session)['sale'];
        $this->assertSame(15.0, $sale->due());
        $this->assertSame(15.0, $amani->balance());
        $this->assertSame('partial', $sale->paymentState());

        // 15 dus + 25 de plus > plafond de 20 : refusé, sauf accord du gérant (journalisé).
        $this->expectException(SaleException::class);
        try {
            Sales::pos(['uuid' => (string) Str::uuid(), 'customer_id' => $amani->id, 'lines' => $line], $this->user(Commerce::CASHIER), $session);
        } finally {
            $forced = Sales::pos(['uuid' => (string) Str::uuid(), 'customer_id' => $amani->id, 'lines' => $line, 'force_credit' => true], $user, $session)['sale'];
            $this->assertSame(Sale::VALIDATED, $forced->status);
            $this->assertSame(40.0, $amani->balance());
            $this->assertTrue(ShopLog::query()->where('action', 'sale.credit_forced')->exists());
        }
    }

    public function test_stock_is_checked_unless_negative_stock_is_allowed(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $line = [['product_id' => $this->soap->id, 'quantity' => 25]];
        try {
            $this->pos(['lines' => $line, 'payments' => [['method' => 'cash', 'amount' => 290]]], $user, $session);
            $this->fail('Stock insuffisant.');
        } catch (StockException $e) {
            $this->assertStringContainsString('Savon', $e->getMessage());
        }
        Setting::write(['shop_negative_stock' => true]);
        $this->pos(['lines' => $line, 'payments' => [['method' => 'cash', 'amount' => 290]]], $user, $session);
        $this->assertSame(-5.0, $this->soap->stockAt($this->store->id));
    }

    public function test_cashiers_discounts_and_prices_are_capped(): void
    {
        $cashier = $this->user(Commerce::CASHIER);
        $session = $this->openRegister($cashier);
        $sale = $this->pos(['lines' => [['product_id' => $this->rice->id, 'quantity' => 4, 'discount' => 1, 'unit_price' => 0.5]], 'payments' => [['method' => 'cash', 'amount' => 9]]], $cashier, $session)['sale'];
        $this->assertSame(2.5, (float) $sale->lines->first()->unit_price, 'Un caissier ne change pas le prix du catalogue.');
        $this->assertSame(9.0, (float) $sale->total);

        $this->expectException(SaleException::class);
        $this->pos(['lines' => [['product_id' => $this->rice->id, 'quantity' => 4]], 'discount' => 5, 'payments' => [['method' => 'cash', 'amount' => 5]]], $cashier, $session);
    }

    public function test_a_global_discount_is_spread_over_the_lines(): void
    {
        $sale = $this->pos(['lines' => [['product_id' => $this->rice->id, 'quantity' => 4], ['product_id' => $this->soap->id, 'quantity' => 1]], 'discount' => 4.31, 'payments' => [['method' => 'card', 'amount' => 17.29]]])['sale'];
        $this->assertSame(17.29, (float) $sale->total);
        $this->assertSame(4.31, (float) $sale->discount_total);
        $this->assertSame(4.31, round($sale->lines->sum(fn ($l) => (float) $l->discount), 2));
        $this->assertSame(0.0, $sale->due());
    }

    public function test_invoices_are_drafted_validated_and_paid_in_several_times(): void
    {
        $user = $this->admin();
        $customer = Customer::create(['name' => 'Kivu Hôtel', 'email' => 'achats@kivu.test']);
        $invoice = Sales::saveDraft(new Sale, ['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id, 'lines' => [
            ['product_id' => $this->soap->id, 'quantity' => 10],
            ['label' => 'Livraison', 'quantity' => 1, 'unit_price' => 5, 'tax_rate' => 0],
        ]], $user);
        $this->assertNull($invoice->number);
        $this->assertSame(121.0, (float) $invoice->total);
        $this->assertSame(20.0, $this->soap->stockAt($this->store->id), 'Un brouillon ne touche pas au stock.');

        Sales::validate($invoice, $user);
        $invoice->refresh();
        $this->assertMatchesRegularExpression('/^FAC-\d{4}-00001$/', $invoice->number);
        $this->assertSame(now()->addDays(30)->toDateString(), $invoice->due_at->toDateString());
        $this->assertSame(10.0, $this->soap->stockAt($this->store->id));
        $this->assertSame(121.0, $customer->balance());

        Payments::forSale($invoice, 50, 'mobile_money', $user, null, 'MP-889');
        $this->assertSame(71.0, $invoice->fresh()->due());
        $this->expectException(SaleException::class);
        Payments::forSale($invoice->fresh(), 80, 'cash', $user);
    }

    public function test_a_customer_payment_settles_the_oldest_debts_first_and_keeps_an_advance(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $customer = Customer::create(['name' => 'Mama Neema']);
        $first = $this->pos(['customer_id' => $customer->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 10]]], $user, $session)['sale']; // 25
        $second = $this->pos(['customer_id' => $customer->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 4]]], $user, $session)['sale']; // 10
        $this->assertSame(35.0, $customer->balance());

        Payments::fromCustomer($customer, 30, 'cash', $user);
        $this->assertSame(0.0, $first->fresh()->due());
        $this->assertSame(5.0, $second->fresh()->due());
        $this->assertSame(5.0, $customer->balance());
        $this->assertSame(2, Payment::query()->where('customer_id', $customer->id)->count(), 'Le règlement est scindé entre les deux tickets.');

        Payments::fromCustomer($customer, 15, 'cash', $user);
        $this->assertSame(-10.0, $customer->balance(), 'Le surplus devient une avance.');
        $third = $this->pos(['customer_id' => $customer->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 2]]], $user, $session)['sale']; // 5
        $this->assertSame(0.0, $third->fresh()->due(), 'L’avance règle la vente suivante.');
        $this->assertSame(-5.0, $customer->balance());
        $this->assertSame(45.0, (float) Payment::query()->where('customer_id', $customer->id)->whereNull('cancelled_at')->sum('amount'), 'Le total réglé ne change pas en scindant.');
    }

    public function test_credit_notes_restock_reduce_the_debt_and_refund_only_what_was_overpaid(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $customer = Customer::create(['name' => 'Amani']);
        $sale = $this->pos(['customer_id' => $customer->id, 'lines' => [['product_id' => $this->soap->id, 'quantity' => 5]], 'payments' => [['method' => 'cash', 'amount' => 58]]], $user, $session)['sale'];
        $line = $sale->lines->first();

        $credit = Sales::creditNote($sale, [$line->id => 2], true, $user, 'Savons abîmés', ['method' => 'cash', 'amount' => 100], $session);
        $this->assertMatchesRegularExpression('/^AV-\d{4}-00001$/', $credit->number);
        $this->assertSame(23.2, (float) $credit->total);
        $this->assertSame(17.0, $this->soap->stockAt($this->store->id), '20 − 5 + 2 remis en stock.');
        $this->assertSame(2.0, $line->fresh()->returned_quantity);
        $this->assertSame(23.2, (float) Payment::query()->where('direction', 'out')->sum('amount'), 'Remboursé : seulement le trop-payé.');
        $this->assertSame(0.0, $customer->balance());
        $this->assertSame(84.8, Registers::expectedCash($session), 'Fond 50 + 58 encaissés − 23,20 remboursés.');
    }

    public function test_cancelling_a_validated_invoice_issues_a_full_credit_note(): void
    {
        $user = $this->admin();
        $customer = Customer::create(['name' => 'Amani']);
        $invoice = Sales::validate(Sales::saveDraft(new Sale, ['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->soap->id, 'quantity' => 3]]], $user), $user);
        $this->assertSame(34.8, $customer->balance());

        $credit = Sales::cancel($invoice->fresh(), $user);
        $this->assertSame(34.8, (float) $credit->total);
        $this->assertSame('credited', $invoice->fresh()->paymentState());
        $this->assertSame(0.0, $customer->balance());
        $this->assertSame(20.0, $this->soap->stockAt($this->store->id));
        $this->assertTrue(ShopLog::query()->where('action', 'sale.cancelled')->exists());
        $this->expectException(SaleException::class);
        Sales::creditNote($invoice->fresh(), [$invoice->lines->first()->id => 1], true, $user);
    }

    public function test_a_quote_becomes_an_invoice_without_touching_stock(): void
    {
        $user = $this->admin();
        $quote = Sales::saveDraft(new Sale, ['type' => Sale::QUOTE, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 40]]], $user);
        Sales::validate($quote, $user);
        $this->assertMatchesRegularExpression('/^DEV-/', $quote->fresh()->number);
        $this->assertSame(100.0, $this->rice->stockAt($this->store->id));

        $invoice = Sales::convert($quote->fresh(), $user);
        $this->assertSame(Sale::CONVERTED, $quote->fresh()->status);
        $this->assertSame(Sale::DRAFT, $invoice->status);
        $this->assertSame(100.0, (float) $invoice->total);
        $this->assertSame($quote->id, $invoice->parent_id);
    }

    public function test_a_wrong_payment_is_cancelled_and_the_register_closes_with_its_gap(): void
    {
        $user = $this->admin();
        $session = $this->openRegister($user);
        $customer = Customer::create(['name' => 'Amani']);
        $invoice = Sales::validate(Sales::saveDraft(new Sale, ['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 8]]], $user), $user);
        $payment = Payments::forSale($invoice, 20, 'cash', $user, $session);
        Payments::cancel($payment, $user);
        $this->assertSame(20.0, $invoice->fresh()->due());
        $this->assertSame(50.0, Registers::expectedCash($session));

        Payments::forSale($invoice->fresh(), 20, 'cash', $user, $session);
        $closed = Registers::close($session, 68, $user);
        $this->assertSame(70.0, (float) $closed->expected_cash);
        $this->assertSame(-2.0, (float) $closed->difference);
        $summary = Registers::summary($closed);
        $this->assertSame(20.0, $summary['methods']['cash']['received']);
        $this->expectException(SaleException::class);
        Payments::cancel($invoice->payments()->whereNull('cancelled_at')->first(), $user);
    }

    public function test_the_till_screen_sells_through_its_json_endpoint(): void
    {
        $cashier = $this->user(Commerce::CASHIER);
        $cashier->update(['locale' => 'en']);
        $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk()->assertSee('Open the register');
        $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), ['uuid' => (string) Str::uuid(), 'lines' => [['product_id' => $this->rice->id, 'quantity' => 1]]])->assertStatus(409);

        $register = Register::query()->firstOrFail(); // créée pour le magasin à l'affichage
        $this->actingAs($cashier)->post(route('admin.shop.pos.open'), ['register_id' => $register->id, 'opening_cash' => 20])->assertRedirect(route('admin.shop.pos'));
        $html = $this->actingAs($cashier)->get(route('admin.shop.pos'))->assertOk()->getContent();
        preg_match('#<script type="application/json" id="gp-boot">(.*?)</script>#s', $html, $m);
        $boot = json_decode($m[1], true);
        $this->assertSame($register->name, $boot['session']['register']);
        $this->assertFalse($boot['user']['manager']);
        $this->assertSame('Collect payment', $boot['i18n']['Encaisser']);
        $this->assertStringNotContainsString('mail_password', $html);

        $products = $this->actingAs($cashier)->getJson(route('admin.shop.pos.products'))->assertOk()->json();
        $this->assertSame(100.0, (float) collect($products)->firstWhere('id', $this->rice->id)['stock']);

        $payload = ['uuid' => (string) Str::uuid(), 'lines' => [['product_id' => $this->soap->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 20]]];
        $sale = $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), $payload)->assertCreated()->assertJsonPath('change', 8.4)->json();
        $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), $payload)->assertOk()->assertJsonPath('id', $sale['id']);
        $this->actingAs($cashier)->get($sale['print'])->assertOk()->assertSee($sale['number'])->assertSee('8.40');
        $this->actingAs($cashier)->postJson(route('admin.shop.pos.sale'), ['uuid' => (string) Str::uuid(), 'lines' => [['product_id' => $this->rice->id, 'quantity' => 2]]])
            ->assertStatus(422)->assertJsonPath('message', 'A sale that is not fully paid needs a customer (credit sale).');

        // Clôture par le caissier : rapport Z.
        $session = Registers::current($cashier);
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', $session))->assertOk()->assertSee('Close the register');
        $this->actingAs($cashier)->post(route('admin.shop.registers.close', $session), ['counted_cash' => 31.6])->assertRedirect();
        $this->assertSame(0.0, (float) $session->fresh()->difference);
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', [$session, 'imprimer' => 1]))->assertOk()->assertSee('Z report (closing)');
    }

    public function test_an_invoice_goes_from_draft_to_payment_and_credit_note(): void
    {
        $admin = $this->admin();
        $customer = $this->actingAs($admin)->postJson(route('admin.shop.customers.quick'), ['name' => 'Kivu Hôtel', 'phone' => '+243 990 000 000'])->assertCreated()->json();
        $this->actingAs($admin)->getJson(route('admin.shop.customers.search', ['q' => 'kivu']))->assertOk()->assertJsonPath('0.id', $customer['id']);

        $this->actingAs($admin)->post(route('admin.shop.sales.store'), [
            'type' => 'invoice', 'customer_id' => $customer['id'], 'location_id' => $this->store->id, 'then' => 'validate',
            'lines' => [['product_id' => $this->soap->id, 'quantity' => 5], ['label' => 'Livraison', 'quantity' => 1, 'unit_price' => 4, 'tax_rate' => 0]],
        ])->assertRedirect();
        $invoice = Sale::query()->where('type', Sale::INVOICE)->firstOrFail();
        $this->assertSame(Sale::VALIDATED, $invoice->status);
        $this->assertSame(62.0, (float) $invoice->total);
        $this->assertSame(15.0, $this->soap->stockAt($this->store->id));

        $this->actingAs($admin)->post(route('admin.shop.sales.pay', $invoice), ['amount' => 30, 'method' => 'mobile_money', 'reference' => 'MP-1'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.shop.sales.pay', $invoice), ['amount' => 50, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->assertSame(32.0, $invoice->fresh()->due());

        $line = $invoice->lines()->whereNotNull('product_id')->first();
        $this->actingAs($admin)->post(route('admin.shop.sales.credit.store', $invoice), ['quantities' => [$line->id => 1], 'restock' => 1, 'note' => 'Abîmé'])->assertRedirect();
        $this->assertSame(16.0, $this->soap->stockAt($this->store->id));
        $this->assertSame(20.4, $invoice->fresh()->due());

        $model = Customer::query()->findOrFail($customer['id']);
        $this->actingAs($admin)->post(route('admin.shop.customers.pay', $model), ['amount' => 25, 'method' => 'transfer'])->assertSessionHas('status');
        $this->assertSame(-4.6, $model->balance());

        foreach ([
            route('admin.shop.sales.index'), route('admin.shop.sales.index', ['type' => 'invoice', 'filtre' => 'impayes', 'q' => 'Kivu']),
            route('admin.shop.sales.show', $invoice), route('admin.shop.sales.credit', $invoice), route('admin.shop.sales.create'), route('admin.shop.sales.create', ['type' => 'quote']),
            route('admin.shop.sales.print', $invoice), route('admin.shop.sales.print', [$invoice, 'format' => 'livraison']), route('admin.shop.sales.print', [$invoice, 'format' => 'ticket']),
            route('admin.shop.customers.index'), route('admin.shop.customers.index', ['filtre' => 'dettes']), route('admin.shop.customers.show', $model),
            route('admin.shop.customers.edit', $model), route('admin.shop.customers.create'), route('admin.shop.customers.statement', $model),
            route('admin.shop.registers.sessions'), route('admin.shop.dashboard'), route('admin.shop.settings'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.shop.customers.statement', $model))->assertSee('Kivu Hôtel')->assertSee(__('Avance du client'));

        // Devis → facture brouillon, modifiable puis validable.
        $this->actingAs($admin)->post(route('admin.shop.sales.store'), ['type' => 'quote', 'customer_id' => $model->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 4]]])->assertRedirect();
        $quote = Sale::query()->where('type', Sale::QUOTE)->firstOrFail();
        $this->actingAs($admin)->get(route('admin.shop.sales.edit', $quote))->assertOk();
        $this->actingAs($admin)->post(route('admin.shop.sales.convert', $quote))->assertRedirect();
        $draft = Sale::query()->where('parent_id', $quote->id)->firstOrFail();
        $this->actingAs($admin)->put(route('admin.shop.sales.update', $draft), ['customer_id' => $model->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 6]]])->assertRedirect();
        $this->assertSame(15.0, (float) $draft->fresh()->total);
        $this->actingAs($admin)->post(route('admin.shop.sales.validate', $draft))->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^FAC-/', $draft->fresh()->number);
        $this->assertSame(10.4, $model->balance());
        $this->assertSame(10.4, $draft->fresh()->due(), 'L’avance de 4,60 règle une partie de la nouvelle facture de 15.');
    }

    public function test_reminders_and_roles(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $customer = Customer::create(['name' => 'Amani', 'email' => 'amani@client.test']);
        Sales::validate(Sales::saveDraft(new Sale, ['type' => Sale::INVOICE, 'customer_id' => $customer->id, 'location_id' => $this->store->id, 'lines' => [['product_id' => $this->rice->id, 'quantity' => 2]]], $admin), $admin);
        $this->actingAs($admin)->post(route('admin.shop.customers.remind', $customer))->assertSessionHas('status');
        Notification::assertSentOnDemand(ShopDebtReminder::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'amani@client.test'
            && str_contains(implode(' ', $n->toMail($notifiable)->introLines), Sale::query()->value('number')));

        $sale = Sale::query()->firstOrFail();
        $cashier = $this->user(Commerce::CASHIER);
        $this->actingAs($cashier)->get(route('admin.shop.sales.show', $sale))->assertOk()->assertDontSee(route('admin.shop.sales.credit', $sale));
        $this->actingAs($cashier)->get(route('admin.shop.sales.credit', $sale))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.shop.sales.cancel', $sale))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.shop.settings'))->assertForbidden();

        $accountant = $this->user(Commerce::ACCOUNTANT);
        $this->actingAs($accountant)->get(route('admin.shop.sales.credit', $sale))->assertOk();
        $this->actingAs($accountant)->get(route('admin.shop.pos'))->assertForbidden();

        $storekeeper = $this->user(Commerce::STOCK);
        $this->actingAs($storekeeper)->get(route('admin.shop.customers.index'))->assertForbidden();
        $this->actingAs($storekeeper)->getJson(route('admin.shop.customers.search'))->assertForbidden();

        // Un utilisateur rattaché à un autre magasin ne voit pas ce document.
        $other = Location::create(['name' => 'Dépôt Goma', 'type' => Location::STORE]);
        $remote = $this->user(Commerce::CASHIER);
        $remote->update(['shop_location_id' => $other->id]);
        $this->actingAs($remote)->get(route('admin.shop.sales.show', $sale))->assertForbidden();

        // Réglages : options de vente et caisses.
        $this->actingAs($admin)->put(route('admin.shop.settings.update'), ['shop_name' => 'Chez Amani', 'shop_currency' => 'USD', 'shop_prices_include_tax' => 0, 'shop_negative_stock' => 1, 'shop_max_discount' => 5, 'shop_due_days' => 15])->assertSessionHasNoErrors();
        $this->assertFalse(Commerce::pricesIncludeTax());
        $this->assertTrue(Commerce::allowNegativeStock());
        $this->assertSame(5.0, Commerce::maxDiscount());
        $this->assertSame(15, Commerce::dueDays());
        $this->actingAs($admin)->post(route('admin.shop.registers.store'), ['location_id' => $other->id, 'name' => 'Caisse Goma'])->assertSessionHasNoErrors();
        $this->assertTrue(Register::query()->where('name', 'Caisse Goma')->exists());
    }

    public function test_a_supplier_is_paid_from_the_purchase(): void
    {
        $admin = $this->admin();
        $supplier = \App\Commerce\Models\Supplier::create(['name' => 'Grossiste Kin', 'is_active' => true]);
        $purchase = \App\Commerce\Models\Purchase::create(['number' => 'ACH-TEST-1', 'supplier_id' => $supplier->id, 'location_id' => $this->store->id, 'status' => 'ordered', 'subtotal' => 100, 'tax_total' => 0, 'total' => 100, 'user_id' => $admin->id]);
        $this->actingAs($admin)->post(route('admin.shop.purchases.pay', $purchase), ['amount' => 40, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.shop.purchases.pay', $purchase), ['amount' => 70, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->assertSame(40.0, (float) $purchase->fresh()->paid_total);
        $this->actingAs($admin)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee(__('Payer le fournisseur'));
        $payment = Payment::query()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.shop.payments.cancel', $payment))->assertSessionHas('status');
        $this->assertSame(0.0, (float) $purchase->fresh()->paid_total);
    }
}
