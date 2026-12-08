<?php

namespace Tests\Feature;

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use App\Commerce\FinanceException;
use App\Commerce\Models\Account;
use App\Commerce\Models\Category;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Expense;
use App\Commerce\Models\ExpenseCategory;
use App\Commerce\Models\Location;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\Register;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Supplier;
use App\Commerce\Models\Transaction;
use App\Commerce\Models\Unit;
use App\Commerce\Payments;
use App\Commerce\Period;
use App\Commerce\Registers;
use App\Commerce\Reports;
use App\Commerce\Sales;
use App\Commerce\Stock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Boutique, phase 3 : comptes, dépenses, mouvements de caisse, rapports et commissions. */
class CommerceFinanceTest extends TestCase
{
    use RefreshDatabase;

    private int $users = 0;

    private Location $store;

    private Product $rice;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->travelTo('2026-12-15 10:00:00');
        Setting::write(['shop_currency' => 'USD', 'shop_name' => 'Chez Amani', 'shop_max_discount' => 10]);
        Commerce::enable();
        $this->store = Location::query()->firstOrFail();
        $this->rice = Product::create(['name' => 'Riz parfumé', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 10, 'tax_rate' => 0, 'track_stock' => true, 'is_active' => true]);
        $this->rice->forceFill(['cost_price' => 6])->save();
        Stock::move($this->rice, $this->store->id, 100, StockMovement::INITIAL);
        $this->admin = $this->user(null, User::ROLE_ADMIN);
        Accounts::ensure();
    }

    private function user(?string $shopRole = null, string $role = User::ROLE_AUTHOR, ?int $location = null): User
    {
        $n = ++$this->users;

        return User::create(['name' => "Utilisateur {$n}", 'email' => "f{$n}@test.local", 'password' => 'secret-password-1', 'role' => $role, 'shop_role' => $shopRole, 'shop_location_id' => $location]);
    }

    private function account(string $code): Account
    {
        return Account::query()->where('code', $code)->firstOrFail();
    }

    private function open(?User $user = null, ?Location $store = null, float $cash = 50): RegisterSession
    {
        return Registers::open(Register::create(['location_id' => ($store ?? $this->store)->id, 'name' => 'Caisse '.Str::random(4)]), $user ?? $this->admin, $cash);
    }

    private function sell(float $quantity, array $payments, ?RegisterSession $session = null, ?User $user = null, array $more = []): Sale
    {
        $user ??= $this->admin;

        return Sales::pos($more + ['uuid' => (string) Str::uuid(), 'lines' => [['product_id' => $this->rice->id, 'quantity' => $quantity]], 'payments' => $payments], $user, $session ?? Registers::current($user) ?? $this->open($user))['sale'];
    }

    private function spend(float $amount, array $more = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->admin)->post(route('admin.shop.expenses.store'), $more + [
            'label' => 'Loyer de décembre', 'amount' => $amount, 'account_id' => $this->account('cash')->id, 'spent_at' => today()->toDateString(), 'expense_category_id' => ExpenseCategory::query()->value('id'),
        ]);
    }

    private function purchase(float $total, string $due): Purchase
    {
        $supplier = Supplier::create(['name' => 'Grossiste', 'is_active' => true]);
        $this->actingAs($this->admin)->post(route('admin.shop.purchases.store'), ['supplier_id' => $supplier->id, 'location_id' => $this->store->id, 'due_at' => $due,
            'lines' => [['product_id' => $this->rice->id, 'quantity' => '10', 'unit_cost' => (string) ($total / 10)]]])->assertSessionHasNoErrors();
        $purchase = Purchase::query()->latest('id')->firstOrFail();
        $this->assertSame($due, $purchase->due_at->toDateString());
        $this->actingAs($this->admin)->post(route('admin.shop.purchases.receive', $purchase), ['all' => '1'])->assertSessionHasNoErrors();

        return $purchase->fresh();
    }

    private function csv(string $url): string
    {
        $response = $this->actingAs($this->admin)->get($url)->assertOk();
        $this->assertStringContainsStringIgnoringCase('text/csv', $response->headers->get('content-type'));

        return $response->streamedContent();
    }

    public function test_payments_made_before_the_ledger_are_taken_over_once(): void
    {
        $this->sell(3, [['method' => 'cash', 'amount' => 30]]);
        $this->sell(2, [['method' => 'mobile_money', 'amount' => 20]]);
        // Boutique ouverte avant la phase 3 : des règlements, aucun compte.
        DB::table('shop_transactions')->delete();
        DB::table('shop_payments')->update(['account_id' => null]);
        DB::table('shop_accounts')->delete();

        Accounts::ensure();
        Accounts::ensure();

        $this->assertSame([30.0, 0.0, 20.0], [$this->account('cash')->balance(), $this->account('bank')->balance(), $this->account('mobile_money')->balance()]);
        $this->assertSame(2, Transaction::query()->count());
        $this->assertSame(0, Payment::query()->whereNull('account_id')->count());
        $this->assertSame(3, Account::query()->count());
    }

    public function test_a_payment_goes_to_the_account_of_its_method_then_of_its_store(): void
    {
        $this->sell(5, [['method' => 'cash', 'amount' => 60]]);
        $this->assertSame(50.0, $this->account('cash')->balance(), 'La monnaie rendue n’entre pas dans le compte.');

        $other = Location::create(['name' => 'Dépôt', 'type' => 'store', 'is_active' => true]);
        Stock::move($this->rice, $other->id, 10, StockMovement::INITIAL);
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.store'), ['name' => 'Caisse du dépôt', 'type' => 'cash', 'location_id' => $other->id, 'methods' => ['cash'], 'opening' => 15])->assertSessionHasNoErrors();
        $till = Account::query()->where('name', 'Caisse du dépôt')->firstOrFail();
        $this->assertSame(Transaction::OPENING, $till->transactions()->sole()->kind);
        $seller = $this->user(Commerce::CASHIER, User::ROLE_AUTHOR, $other->id);
        $this->sell(2, [['method' => 'cash', 'amount' => 20]], $this->open($seller, $other), $seller);
        $this->assertSame([35.0, 50.0], [$till->balance(), $this->account('cash')->balance()]);
    }

    public function test_a_split_payment_is_cancelled_part_by_part(): void
    {
        $customer = Customer::create(['name' => 'Mado', 'is_active' => true]);
        $first = $this->sell(3, [], null, null, ['customer_id' => $customer->id]);
        $second = $this->sell(2, [], null, null, ['customer_id' => $customer->id]);
        $this->actingAs($this->admin)->post(route('admin.shop.customers.pay', $customer), ['amount' => 40, 'method' => 'transfer', 'account_id' => $this->account('mobile_money')->id])->assertSessionHasNoErrors();
        $this->assertSame(40.0, $this->account('mobile_money')->balance(), 'Le compte choisi l’emporte sur celui du mode.');
        $this->assertSame([30.0, 10.0], [(float) $first->fresh()->paid_total, (float) $second->fresh()->paid_total]);

        Payments::cancel(Payment::query()->where('sale_id', $second->id)->firstOrFail(), $this->admin);
        $this->assertSame(30.0, $this->account('mobile_money')->balance());
        Payments::cancel(Payment::query()->where('sale_id', $first->id)->firstOrFail(), $this->admin);
        $this->assertSame(0.0, $this->account('mobile_money')->balance());
    }

    public function test_supplier_payments_leave_the_chosen_account(): void
    {
        $purchase = $this->purchase(100, '2026-12-20');
        $this->actingAs($this->admin)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertSee('À payer avant le')->assertSee('Compte selon le mode de règlement');
        $this->actingAs($this->admin)->post(route('admin.shop.purchases.pay', $purchase), ['amount' => 60, 'method' => 'cash', 'account_id' => $this->account('bank')->id])->assertSessionHasNoErrors();
        $this->assertSame([-60.0, 0.0], [$this->account('bank')->balance(), $this->account('cash')->balance()]);

        // Sans le droit « finances », le compte ne se choisit pas.
        $keeper = $this->user(Commerce::STOCK);
        $this->actingAs($keeper)->get(route('admin.shop.purchases.show', $purchase))->assertOk()->assertDontSee('Compte selon le mode de règlement');
        $this->actingAs($keeper)->post(route('admin.shop.purchases.pay', $purchase), ['amount' => 10, 'method' => 'cash', 'account_id' => $this->account('bank')->id])->assertSessionHasErrors('account_id');
    }

    public function test_transfers_corrections_and_their_cancellation(): void
    {
        $cash = $this->account('cash');
        $bank = $this->account('bank');
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.operate', $cash), ['kind' => 'adjustment', 'amount' => 200])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.transfer'), ['from' => $cash->id, 'to' => $bank->id, 'amount' => 150, 'label' => 'Remise en banque'])->assertSessionHasNoErrors();
        $this->assertSame([50.0, 150.0], [$cash->balance(), $bank->balance()]);
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.transfer'), ['from' => $cash->id, 'to' => $cash->id, 'amount' => 5])->assertSessionHasErrors('to');

        // Annuler un côté annule les deux, une seule fois.
        $entry = $bank->transactions()->where('kind', 'transfer')->sole();
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.cancel', $entry))->assertSessionHasNoErrors();
        $this->assertSame([200.0, 0.0], [$cash->balance(), $bank->balance()]);
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.cancel', $entry))->assertSessionHasErrors('transaction');

        foreach ([['deposit', 40, 240.0], ['withdrawal', 15, 225.0], ['income', 5, 230.0], ['adjustment', 228, 228.0]] as [$kind, $amount, $expected]) {
            $this->actingAs($this->admin)->post(route('admin.shop.accounts.operate', $cash), compact('kind', 'amount'))->assertSessionHasNoErrors();
            $this->assertSame($expected, $cash->balance(), $kind);
        }
        $this->actingAs($this->admin)->post(route('admin.shop.accounts.operate', $cash), ['kind' => 'adjustment', 'amount' => 228])->assertSessionHasErrors('amount');
        $running = $this->actingAs($this->admin)->get(route('admin.shop.accounts.show', $cash))->assertOk()->assertSee('Remise en banque')->assertSee('annulée')->viewData('running');
        $this->assertSame(228.0, reset($running), 'La première ligne du journal porte le solde actuel.');
        $this->assertSame(200.0, end($running));
        $this->assertStringContainsString('Remise en banque', $this->csv(route('admin.shop.accounts.show', [$cash, 'format' => 'csv'])));
        $this->actingAs($this->admin)->get(route('admin.shop.accounts.index'))->assertOk()->assertSee('Virement entre deux comptes');
    }

    public function test_every_payment_method_keeps_a_common_account(): void
    {
        $bank = $this->account('bank');
        $url = route('admin.shop.accounts.update', $bank);
        $this->actingAs($this->admin)->put($url, ['name' => 'Banque', 'type' => 'bank', 'methods' => ['card'], 'is_active' => 1])->assertSessionHasErrors('methods');
        $this->actingAs($this->admin)->put($url, ['name' => 'Banque', 'type' => 'bank', 'methods' => $bank->methods])->assertSessionHasErrors('methods');
        $this->actingAs($this->admin)->put($url, ['name' => 'Ma banque', 'type' => 'bank', 'methods' => $bank->methods, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Ma banque', $bank->fresh()->name);
    }

    public function test_an_expense_leaves_the_account_and_keeps_a_private_receipt(): void
    {
        $this->spend(80, ['attachment' => UploadedFile::fake()->image('Reçu loyer.jpg'), 'payee' => 'Bailleur'])->assertSessionHasNoErrors()->assertRedirect(route('admin.shop.expenses.index'));
        $expense = Expense::query()->sole();
        $this->assertMatchesRegularExpression('/-2026-00001$/', $expense->number);
        $this->assertSame(-80.0, $this->account('cash')->balance());
        Storage::disk('local')->assertExists($expense->attachment);
        $this->actingAs($this->admin)->get(route('admin.shop.expenses.attachment', $expense))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->user(Commerce::CASHIER))->get(route('admin.shop.expenses.attachment', $expense))->assertForbidden();
        $this->spend(5, ['attachment' => UploadedFile::fake()->create('page.html', 2, 'text/html')])->assertSessionHasErrors('attachment');
        $this->spend(5, ['spent_at' => '2026-12-16'])->assertSessionHasErrors('spent_at');

        // Le montant ne se modifie pas ; les informations, si.
        $this->actingAs($this->admin)->get(route('admin.shop.expenses.edit', $expense))->assertOk()->assertSee('Annuler la dépense');
        $this->actingAs($this->admin)->put(route('admin.shop.expenses.update', $expense), ['label' => 'Loyer', 'payee' => 'Bailleur', 'amount' => 1, 'expense_category_id' => $expense->expense_category_id])->assertSessionHasNoErrors();
        $this->assertSame(['Loyer', 80.0], [$expense->fresh()->label, (float) $expense->fresh()->amount]);
        $this->actingAs($this->admin)->get(route('admin.shop.expenses.index'))->assertOk()->assertSee('Bailleur');
        $this->assertStringContainsString('Loyer', $this->csv(route('admin.shop.expenses.index', ['format' => 'csv'])));

        $this->actingAs($this->admin)->post(route('admin.shop.expenses.cancel', $expense))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.shop.expenses.cancel', $expense));
        $this->assertSame(0.0, $this->account('cash')->balance());
        $this->assertSame(2, Transaction::query()->where('expense_id', $expense->id)->count());
        $this->actingAs($this->admin)->get(route('admin.shop.expenses.create'))->assertOk()->assertSee('Payée avec');
        $this->actingAs($this->admin)->post(route('admin.shop.expenses.categories.store'), ['name' => 'Publicité'])->assertSessionHasNoErrors();
        $this->assertTrue(ExpenseCategory::query()->where('name', 'Publicité')->exists());
    }

    public function test_drawer_movements_change_the_expected_cash_and_the_closing_posts_the_difference(): void
    {
        $cashier = $this->user(Commerce::CASHIER);
        $session = $this->open($cashier);
        $this->sell(10, [['method' => 'cash', 'amount' => 100]], $session, $cashier);
        $category = ExpenseCategory::query()->value('id');
        $bank = $this->account('bank')->id;
        $move = fn (array $data, ?User $user = null) => $this->actingAs($user ?? $cashier)->post(route('admin.shop.registers.move', $session), $data);

        $move(['kind' => 'expense', 'amount' => 500, 'label' => 'Taxi', 'expense_category_id' => $category])->assertSessionHasErrors('amount');
        $move(['kind' => 'expense', 'amount' => 12, 'label' => 'Taxi', 'expense_category_id' => $category])->assertSessionHasNoErrors();
        $move(['kind' => 'out', 'amount' => 80, 'account_id' => $bank])->assertSessionHasNoErrors();
        $move(['kind' => 'in', 'amount' => 20, 'account_id' => $bank, 'label' => 'Petite monnaie'])->assertSessionHasNoErrors();
        $move(['kind' => 'out', 'amount' => 5, 'account_id' => $this->account('cash')->id])->assertSessionHasErrors('account_id');
        $move(['kind' => 'out', 'amount' => 5, 'account_id' => $bank], $this->user(Commerce::CASHIER))->assertForbidden();

        $this->assertSame(78.0, Registers::expectedCash($session), '50 + 100 − 12 − 80 + 20.');
        $this->assertSame([28.0, 60.0], [$this->account('cash')->balance(), $this->account('bank')->balance()]);
        $this->assertSame($this->store->id, Expense::query()->sole()->location_id);
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', $session))->assertOk()->assertSee('Taxi')->assertSee('Petite monnaie')->assertSee('Vers Banque');
        $this->actingAs($cashier)->get(route('admin.shop.registers.session', [$session, 'imprimer' => 1]))->assertOk()->assertSee('Taxi');

        $this->actingAs($cashier)->post(route('admin.shop.registers.close', $session), ['counted_cash' => 75])->assertSessionHasNoErrors();
        $this->assertSame(-3.0, (float) $session->fresh()->difference);
        $this->assertSame(25.0, $this->account('cash')->balance());
        $session->refresh();
        $move(['kind' => 'in', 'amount' => 1, 'account_id' => $bank])->assertSessionHasErrors('amount');
        // Une caisse clôturée ne change plus.
        $this->actingAs($this->admin)->post(route('admin.shop.expenses.cancel', Expense::query()->sole()))->assertSessionHasErrors('expense');
        $this->expectException(FinanceException::class);
        Accounts::cancel(Transaction::query()->where('kind', 'transfer')->firstOrFail(), $this->admin);
    }

    public function test_second_currency_cash_has_its_own_account(): void
    {
        Setting::write(['shop_features' => ['dual_currency'], 'shop_second_currency' => 'CDF', 'shop_exchange_rate' => 2800]);
        $session = $this->open();
        // 30 USD payés 100 000 CDF, monnaie de 5,71 USD.
        $this->sell(3, [['method' => 'cash', 'amount' => 100000, 'currency' => 'CDF']], $session);
        $francs = $this->account('cash_CDF');
        $this->assertSame([100000.0, -5.71], [$francs->balance(), $this->account('cash')->balance()]);
        $this->assertSame(30.0, round((float) Transaction::query()->sum('value'), 2));

        $this->actingAs($this->admin)->post(route('admin.shop.registers.move', $session), ['kind' => 'expense', 'amount' => 28000, 'currency' => 'CDF', 'label' => 'Carburant', 'expense_category_id' => ExpenseCategory::query()->value('id')])->assertSessionHasNoErrors();
        $expense = Expense::query()->sole();
        $this->assertSame([10.0, 28000.0, 'CDF'], [(float) $expense->amount, (float) $expense->foreign_amount, $expense->currency]);
        $this->assertSame(72000.0, Registers::expectedForeign($session));

        $this->actingAs($this->admin)->post(route('admin.shop.accounts.transfer'), ['from' => $francs->id, 'to' => $this->account('bank')->id, 'amount' => 28000])->assertSessionHasNoErrors();
        $this->assertSame([44000.0, 10.0], [$francs->balance(), $this->account('bank')->balance()]);
        $this->actingAs($this->admin)->get(route('admin.shop.accounts.index'))->assertOk()->assertSee('Caisse CDF');
        $this->actingAs($this->admin)->get(route('admin.shop.accounts.show', $francs))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.shop.reports.show', 'tresorerie'))->assertOk()->assertSee('Total des comptes en USD seulement');
    }

    public function test_finance_and_reports_are_limited_by_role_and_store(): void
    {
        $other = Location::create(['name' => 'Dépôt', 'type' => 'store', 'is_active' => true]);
        $mine = Account::create(['name' => 'Caisse dépôt', 'type' => 'cash', 'location_id' => $other->id, 'methods' => ['cash'], 'is_active' => true]);
        foreach ([Commerce::CASHIER, Commerce::STOCK] as $role) {
            $user = $this->user($role);
            foreach (['accounts.index', 'expenses.index', 'reports.index'] as $route) {
                $this->actingAs($user)->get(route('admin.shop.'.$route))->assertForbidden();
            }
        }
        $accountant = $this->user(Commerce::ACCOUNTANT, User::ROLE_AUTHOR, $other->id);
        $this->actingAs($accountant)->get(route('admin.shop.accounts.index'))->assertOk()->assertSee('Caisse dépôt')->assertDontSee('Nouveau compte');
        $this->actingAs($accountant)->get(route('admin.shop.accounts.show', $mine))->assertOk();
        $this->actingAs($accountant)->get(route('admin.shop.accounts.show', $this->account('cash')))->assertForbidden();
        $this->actingAs($accountant)->post(route('admin.shop.accounts.store'), ['name' => 'X', 'type' => 'cash'])->assertForbidden();
        $this->actingAs($accountant)->post(route('admin.shop.accounts.operate', $this->account('cash')), ['kind' => 'deposit', 'amount' => 5])->assertForbidden();

        // Sa dépense est rattachée à son magasin, et il ne voit pas celles des autres.
        $this->spend(7, ['account_id' => $mine->id, 'location_id' => $this->store->id], $accountant)->assertSessionHasNoErrors();
        $this->assertSame($other->id, Expense::query()->sole()->location_id);
        $this->spend(9, ['label' => 'Dépense du siège', 'location_id' => $this->store->id])->assertSessionHasNoErrors();
        $this->actingAs($accountant)->get(route('admin.shop.expenses.index'))->assertOk()->assertDontSee('Dépense du siège');
        $this->actingAs($accountant)->get(route('admin.shop.expenses.edit', Expense::query()->where('amount', 9)->sole()))->assertForbidden();
        $this->sell(4, [['method' => 'cash', 'amount' => 40]]);
        $result = $this->actingAs($accountant)->get(route('admin.shop.reports.index', ['magasin' => $this->store->id]))->assertOk()->viewData('result');
        $this->assertSame([0.0, 7.0], [$result['sales']['ttc'], $result['expenses_total']], 'Le magasin demandé dans l’adresse est ignoré.');
    }

    public function test_the_result_deducts_credit_notes_losses_and_expenses(): void
    {
        $session = $this->open();
        $sale = $this->sell(10, [['method' => 'cash', 'amount' => 100]], $session);
        $line = $sale->lines->first();
        Sales::creditNote($sale, [$line->id => 2], true, $this->admin); // remis en stock : marge annulée
        Sales::creditNote($sale->fresh(), [$line->id => 1], false, $this->admin); // perdu : le coût reste
        Stock::move($this->rice, $this->store->id, -2, StockMovement::LOSS);
        $this->spend(5);
        Accounts::operate($this->account('cash'), Transaction::INCOME, 3, $this->admin);
        Accounts::operate($this->account('cash'), Transaction::DEPOSIT, 1000, $this->admin);

        $result = (new Reports(Period::preset('mois')))->result();
        $this->assertSame([70.0, 48.0, 22.0], [$result['sales']['ht'], $result['sales']['cost'], $result['sales']['margin']]);
        $this->assertSame([-12.0, 5.0, 3.0], [$result['losses'], $result['expenses_total'], $result['income']]);
        $this->assertSame(8.0, $result['result'], '22 − 12 − 5 + 3 ; un apport n’est pas un gain.');
        $this->assertSame(0.0, (new Reports(Period::preset('mois-dernier')))->result()['result']);
    }

    public function test_every_report_is_shown_and_exported(): void
    {
        Setting::write(['shop_features' => ['commissions']]);
        $customer = Customer::create(['name' => '=Mado', 'is_active' => true]);
        $this->sell(3, [['method' => 'cash', 'amount' => 10]], null, null, ['customer_id' => $customer->id]);
        Sale::query()->update(['due_at' => '2026-11-01']);
        $this->purchase(100, '2026-12-01');
        $this->spend(5);
        Registers::close(Registers::current($this->admin), 50, $this->admin);

        $this->actingAs($this->admin)->get(route('admin.shop.reports.index'))->assertOk()->assertSee('Résultat de la période')->assertSee('Commissions des vendeurs');
        foreach (array_keys(Reports::catalog()) as $report) {
            $this->actingAs($this->admin)->get(route('admin.shop.reports.show', $report))->assertOk();
            $this->assertStringContainsString('Total', $this->csv(route('admin.shop.reports.show', ['report' => $report, 'format' => 'csv'])), $report);
        }
        foreach (Reports::GROUPS as $by) {
            $rows = $this->actingAs($this->admin)->get(route('admin.shop.reports.show', ['report' => 'ventes', 'par' => $by]))->assertOk()->viewData('table')['rows'];
            $this->assertSame([30.0], array_column($rows, 'ttc'), $by);
        }
        $this->assertStringContainsString("'=Mado", $this->csv(route('admin.shop.reports.show', ['report' => 'creances', 'format' => 'csv'])), 'Jamais une formule dans le tableur.');
        $reports = new Reports(Period::preset('mois'));
        $debts = $reports->table('creances')['rows'][0];
        $this->assertSame([0.0, 20.0, 20.0], [$debts['d30'], $debts['d60'], $debts['due']], '44 jours de retard.');
        $this->assertSame(100.0, $reports->table('dettes')['rows'][0]['d30']);
        $this->actingAs($this->admin)->get(route('admin.shop.reports.show', 'inconnu'))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.shop.reports.index', ['periode' => 'dates', 'du' => '2026-12-31', 'au' => '2026-01-01']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.shop.reports.index', ['periode' => 'annee', 'du' => ['x']]))->assertOk();
    }

    public function test_commissions_use_the_category_rate_then_the_seller_rate(): void
    {
        Setting::write(['shop_features' => ['commissions']]);
        $seller = $this->user(Commerce::CASHIER);
        $this->actingAs($this->admin)->get(route('admin.users.edit', $seller))->assertOk()->assertSee('Commission sur ses ventes');
        $seller->forceFill(['shop_commission' => 5])->save();
        $sale = $this->sell(10, [['method' => 'cash', 'amount' => 100]], null, $seller);
        $row = fn () => (new Reports(Period::preset('mois')))->table('commissions')['rows'][0];
        $this->assertSame(5.0, $row()['commission']);

        $category = Category::create(['name' => 'Céréales', 'slug' => 'cereales']);
        $this->rice->update(['category_id' => $category->id]);
        $this->actingAs($this->admin)->put(route('admin.shop.categories.update', $category), ['name' => 'Céréales', 'commission_rate' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2.0, $row()['commission']);
        // Avoir fait par un autre : il réduit la commission du vendeur d'origine.
        Sales::creditNote($sale, [$sale->lines->first()->id => 5], true, $this->admin);
        $this->assertSame([$seller->name, 1.0], [$row()['label'], $row()['commission']]);

        $this->actingAs($this->admin)->get(route('admin.shop.categories.index'))->assertOk()->assertSee('commission_rate');
        Setting::write(['shop_features' => []]);
        $this->actingAs($this->admin)->get(route('admin.shop.reports.show', 'commissions'))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.shop.categories.index'))->assertOk()->assertDontSee('commission_rate');
    }

    public function test_the_chart_scale_is_round_and_keeps_zero(): void
    {
        $scale = Reports::scale([0, 87, 12]);
        $this->assertEquals([0, 20, 40, 60, 80, 100], $scale['ticks']);
        $scale = Reports::scale([-30, 60]);
        $this->assertLessThanOrEqual(-30, $scale['min']);
        $this->assertContains(0.0, array_map('floatval', $scale['ticks']));
        $this->assertGreaterThan(0, Reports::scale([])['max']);
        $this->assertGreaterThan(0, Reports::scale([0, 0])['max']);
    }
}
