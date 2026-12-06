<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boutique, phase 4 : vente en ligne. Fiche produit en ligne (mis en avant, prix barré, galerie),
 * commandes du site et leurs lignes (prix figés à la commande).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_products', function (Blueprint $table) {
            $table->boolean('featured')->default(false)->after('online');
            $table->decimal('compare_price', 15, 2)->nullable()->after('sale_price'); // prix barré
            $table->json('gallery')->nullable()->after('media_id'); // identifiants de la médiathèque
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('token', 64)->unique(); // adresse de suivi du client
            $table->string('status', 20)->default('new'); // new | confirmed | ready | completed | cancelled
            $table->string('payment_status', 20)->default('unpaid'); // unpaid | paid | refunded
            $table->string('payment_method', 20); // cod | manual | stripe | flutterwave | cinetpay
            $table->string('payment_reference', 120)->nullable(); // identifiant chez la passerelle
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('shop_sales')->nullOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete(); // stock d'où sort la commande
            $table->string('delivery', 20); // delivery | pickup
            $table->string('delivery_method', 80)->nullable();
            $table->string('name', 150);
            $table->string('email', 190)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 2)->nullable();
            $table->text('note')->nullable();
            $table->string('locale', 10)->default('fr');
            $table->string('currency', 3);
            $table->boolean('prices_include_tax')->default(true);
            $table->decimal('subtotal', 15, 2)->default(0); // lignes, taxes comprises si prix TTC
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('shipping_fee', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('payment_reference');
        });

        Schema::create('shop_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('shop_products')->nullOnDelete();
            $table->string('label', 190);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_lines');
        Schema::dropIfExists('shop_orders');
        $columns = array_values(array_filter(['featured', 'compare_price', 'gallery'], fn ($c) => Schema::hasColumn('shop_products', $c)));
        if ($columns) {
            Schema::table('shop_products', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
