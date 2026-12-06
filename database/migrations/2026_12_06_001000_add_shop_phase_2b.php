<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Boutique, phase 2b (docs/developpeurs/commerce.md) : options du marchand — variantes, lots et
 * péremption, numéros de série, tarifs, double devise — et retours aux fournisseurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_products', function (Blueprint $table) {
            // Variantes : le produit « modèle » porte les options, chaque variante est un produit à part entière.
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('shop_products')->nullOnDelete();
            $table->json('variant_options')->nullable()->after('online'); // modèle : [{name, values[]}]
            $table->json('variant_values')->nullable()->after('variant_options'); // variante : {option: valeur}
            $table->boolean('track_lots')->default(false)->after('track_stock');
            $table->boolean('track_serials')->default(false)->after('track_lots');
        });

        Schema::create('shop_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->cascadeOnDelete();
            $table->string('number', 60)->nullable(); // null : stock sans lot (avant activation, ajustements)
            $table->date('expires_at')->nullable();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();
            $table->index(['product_id', 'location_id', 'expires_at']);
        });

        Schema::table('shop_stock_movements', function (Blueprint $table) {
            $table->foreignId('lot_id')->nullable()->after('location_id')->constrained('shop_lots')->nullOnDelete();
        });

        Schema::create('shop_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('serial', 100);
            $table->string('status', 20)->default('in_stock'); // in_stock | sold | returned
            $table->foreignId('location_id')->nullable()->constrained('shop_locations')->nullOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('shop_purchases')->nullOnDelete();
            $table->foreignId('sale_line_id')->nullable()->constrained('shop_sale_lines')->nullOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'serial']);
            $table->index('serial');
        });

        Schema::create('shop_price_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->decimal('discount', 5, 2)->nullable(); // % sur le prix du catalogue, hors prix fixés
            $table->boolean('is_default')->default(false); // appliqué aux clients sans tarif (prix par quantité)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_price_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_list_id')->constrained('shop_price_lists')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('packaging_id')->nullable()->constrained('shop_packagings')->cascadeOnDelete();
            $table->decimal('min_quantity', 14, 3)->default(1);
            $table->decimal('price', 15, 2);
            $table->index(['price_list_id', 'product_id']);
        });

        Schema::table('shop_customers', function (Blueprint $table) {
            $table->foreignId('price_list_id')->nullable()->after('credit_limit')->constrained('shop_price_lists')->nullOnDelete();
        });

        // Double devise : montant reçu dans la seconde devise, taux, effet sur chaque tiroir.
        Schema::table('shop_payments', function (Blueprint $table) {
            $table->string('currency', 3)->nullable()->after('amount'); // null : devise de la boutique
            $table->decimal('foreign_amount', 15, 2)->nullable()->after('currency');
            $table->decimal('rate', 18, 6)->nullable()->after('foreign_amount'); // unités de la seconde devise pour 1
            $table->decimal('cash_main', 15, 2)->nullable()->after('rate'); // effet sur le tiroir principal (null : amount)
            $table->decimal('cash_foreign', 15, 2)->nullable()->after('cash_main'); // effet sur le tiroir de la seconde devise
        });

        Schema::table('shop_register_sessions', function (Blueprint $table) {
            $table->string('foreign_currency', 3)->nullable()->after('difference');
            $table->decimal('opening_foreign', 15, 2)->nullable()->after('foreign_currency');
            $table->decimal('expected_foreign', 15, 2)->nullable()->after('opening_foreign');
            $table->decimal('counted_foreign', 15, 2)->nullable()->after('expected_foreign');
            $table->decimal('difference_foreign', 15, 2)->nullable()->after('counted_foreign');
        });

        // Retours aux fournisseurs.
        Schema::table('shop_purchases', function (Blueprint $table) {
            $table->decimal('returned_total', 15, 2)->default(0)->after('paid_total');
        });
        Schema::table('shop_purchase_lines', function (Blueprint $table) {
            $table->decimal('returned_quantity', 14, 3)->default(0)->after('received_quantity');
        });
        Schema::table('shop_sale_lines', function (Blueprint $table) {
            $table->json('serials')->nullable()->after('unit_cost'); // numéros de série vendus (option « serials »)
        });
        Schema::create('shop_supplier_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('purchase_id')->constrained('shop_purchases')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('shop_suppliers')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('shop_supplier_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_return_id')->constrained('shop_supplier_returns')->cascadeOnDelete();
            $table->foreignId('purchase_line_id')->constrained('shop_purchase_lines')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->restrictOnDelete();
            $table->string('label', 190);
            $table->decimal('factor', 14, 3)->default(1);
            $table->decimal('quantity', 14, 3); // unité de la ligne d'achat
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0); // hors taxe
        });
    }

    public function down(): void
    {
        // Chaque étape vérifie ce qui existe : un retour arrière interrompu peut être relancé.
        $drop = function (string $table, array $columns, bool $foreign = false) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $foreign ? $t->dropConstrainedForeignId($column) : $t->dropColumn($column));
                }
            }
        };
        Schema::dropIfExists('shop_supplier_return_lines');
        Schema::dropIfExists('shop_supplier_returns');
        $drop('shop_purchase_lines', ['returned_quantity']);
        $drop('shop_sale_lines', ['serials']);
        $drop('shop_purchases', ['returned_total']);
        $drop('shop_register_sessions', ['foreign_currency', 'opening_foreign', 'expected_foreign', 'counted_foreign', 'difference_foreign']);
        $drop('shop_payments', ['currency', 'foreign_amount', 'rate', 'cash_main', 'cash_foreign']);
        $drop('shop_customers', ['price_list_id'], true);
        Schema::dropIfExists('shop_price_list_items');
        Schema::dropIfExists('shop_price_lists');
        Schema::dropIfExists('shop_serials');
        $drop('shop_stock_movements', ['lot_id'], true);
        Schema::dropIfExists('shop_lots');
        $drop('shop_products', ['parent_id'], true);
        $drop('shop_products', ['variant_options', 'variant_values', 'track_lots', 'track_serials']);
    }
};
