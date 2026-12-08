<?php

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Boutique, phase 3 (docs/developpeurs/commerce.md) : comptes financiers et leur journal,
 * dépenses et catégories de dépenses, échéance des achats, commissions des vendeurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique(); // comptes créés d'office : cash | bank | mobile_money | cash_CDF…
            $table->string('name', 100);
            $table->string('type', 20); // cash | bank | mobile_money | other
            $table->string('currency', 3)->nullable(); // null : devise de la boutique
            $table->foreignId('location_id')->nullable()->constrained('shop_locations')->nullOnDelete(); // null : compte commun
            $table->json('methods')->nullable(); // modes de règlement rangés d'office dans ce compte
            $table->string('number', 80)->nullable(); // n° de compte ou de téléphone
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('expense_category_id')->constrained('shop_expense_categories')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('shop_accounts')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('shop_locations')->nullOnDelete(); // null : toute la boutique
            $table->foreignId('register_session_id')->nullable()->constrained('shop_register_sessions')->nullOnDelete(); // payée avec le tiroir
            $table->string('label', 190);
            $table->string('payee', 150)->nullable();
            $table->decimal('amount', 15, 2); // devise de la boutique
            $table->string('currency', 3)->nullable(); // compte débité tenu dans la seconde devise
            $table->decimal('foreign_amount', 15, 2)->nullable();
            $table->decimal('rate', 18, 6)->nullable();
            $table->date('spent_at')->index();
            $table->string('reference', 80)->nullable();
            $table->text('note')->nullable();
            $table->string('attachment', 255)->nullable(); // fichier privé, jamais servi par une adresse publique
            $table->string('attachment_name', 190)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Journal des comptes : immuable ; une erreur se corrige par une écriture inverse.
        Schema::create('shop_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('shop_accounts')->restrictOnDelete();
            $table->string('kind', 20); // payment | expense | transfer | deposit | withdrawal | income | difference | adjustment | opening
            $table->decimal('amount', 15, 2); // signé, devise du compte
            $table->decimal('value', 15, 2); // signé, devise de la boutique
            $table->foreignId('payment_id')->nullable()->constrained('shop_payments')->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('shop_expenses')->nullOnDelete();
            $table->foreignId('register_session_id')->nullable()->constrained('shop_register_sessions')->nullOnDelete();
            $table->uuid('group_id')->nullable()->index(); // les deux écritures d'un virement
            $table->foreignId('reverses_id')->nullable()->constrained('shop_transactions')->nullOnDelete();
            $table->string('label', 190)->nullable();
            $table->string('reference', 80)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('happened_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['account_id', 'happened_at']);
            $table->index(['kind', 'happened_at']);
        });

        Schema::table('shop_payments', function (Blueprint $table) {
            $table->index('account_id');
        });
        Schema::table('shop_purchases', function (Blueprint $table) {
            $table->date('due_at')->nullable()->after('expected_at');
        });
        Schema::table('shop_categories', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable(); // option « commissions »
        });
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('shop_commission', 5, 2)->nullable()->after('shop_location_id'); // option « commissions »
        });
        // Avoir sans remise en stock : la marchandise est perdue, son coût reste dans la marge.
        Schema::table('shop_sales', function (Blueprint $table) {
            $table->boolean('restocked')->default(true)->after('cost_total');
        });
        DB::table('shop_sales')->where('type', 'credit_note')->whereNotIn('id', DB::table('shop_stock_movements')
            ->where('type', 'return')->where('source_type', 'sale')->whereNotNull('source_id')->select('source_id'))->update(['restocked' => false]);

        // Boutique déjà ouverte : comptes de départ, avec les règlements passés dans leur journal.
        if (Commerce::enabled()) {
            Accounts::ensure();
        }
    }

    public function down(): void
    {
        Schema::table('shop_sales', fn (Blueprint $table) => $table->dropColumn('restocked'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('shop_commission'));
        Schema::table('shop_categories', fn (Blueprint $table) => $table->dropColumn('commission_rate'));
        Schema::table('shop_purchases', fn (Blueprint $table) => $table->dropColumn('due_at'));
        Schema::table('shop_payments', fn (Blueprint $table) => $table->dropIndex(['account_id']));
        DB::table('shop_payments')->update(['account_id' => null]);
        foreach (['shop_transactions', 'shop_expenses', 'shop_expense_categories', 'shop_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
