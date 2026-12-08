<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Boutique, option « fidélité » (docs/developpeurs/commerce.md) : journal des points, code de la
 * carte client (QR code) et part de la remise d'une ligne payée en points.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Journal des points : immuable et signé ; le solde d'un client est la somme de ses écritures.
        Schema::create('shop_loyalty_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('shop_customers')->cascadeOnDelete();
            $table->string('kind', 20); // earn | use | earn_back | use_back | adjustment
            $table->integer('points'); // signé
            $table->decimal('amount', 15, 2)->default(0); // montant acheté (earn) ou remise accordée (use)
            $table->foreignId('sale_id')->nullable()->constrained('shop_sales')->nullOnDelete(); // vente, ou avoir pour un retour
            $table->string('label', 190)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['customer_id', 'created_at']);
            $table->index(['kind', 'created_at']);
            $table->unique(['sale_id', 'kind']); // une seule écriture de chaque sorte par document
        });

        Schema::table('shop_customers', function (Blueprint $table) {
            $table->string('card_code', 20)->nullable()->unique()->after('tax_id');
        });
        Schema::table('shop_sale_lines', function (Blueprint $table) {
            $table->decimal('points_discount', 15, 2)->default(0)->after('discount'); // comprise dans discount
        });
    }

    public function down(): void
    {
        Schema::table('shop_sale_lines', fn (Blueprint $table) => $table->dropColumn('points_discount'));
        Schema::table('shop_customers', function (Blueprint $table) {
            $table->dropUnique(['card_code']);
            $table->dropColumn('card_code');
        });
        Schema::dropIfExists('shop_loyalty_entries');
    }
};
