<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Boutique, phase 1 (docs/developpeurs/commerce.md) : magasins et dépôts, unités, catégories,
 * produits et conditionnements, stock et journal des mouvements, fournisseurs, achats,
 * transferts, inventaires, numérotation des documents. Quantités en unités de base du produit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20)->default('store'); // store | warehouse
            $table->string('address', 255)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('shop_role', 20)->nullable()->after('role'); // manager | cashier | stock | accountant
            $table->foreignId('shop_location_id')->nullable()->after('shop_role')->constrained('shop_locations')->nullOnDelete();
        });

        Schema::create('shop_units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('symbol', 20);
            $table->unsignedTinyInteger('decimals')->default(0); // 0 : quantités entières
            $table->timestamps();
        });

        Schema::create('shop_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('shop_units')->restrictOnDelete();
            $table->string('name', 190);
            $table->string('slug', 200)->unique();
            $table->string('sku', 64)->nullable()->unique();
            $table->string('barcode', 64)->nullable()->index();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->decimal('sale_price', 15, 2)->default(0);
            $table->decimal('cost_price', 15, 4)->default(0); // coût moyen pondéré, par unité de base
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->boolean('track_stock')->default(true); // non pour un service
            $table->decimal('min_stock', 14, 3)->nullable(); // seuil d'alerte
            $table->boolean('is_active')->default(true);
            $table->boolean('online')->default(false); // visible dans la boutique en ligne (phase 4)
            $table->timestamps();
            $table->softDeletes(); // l'historique (mouvements, ventes) garde le produit
        });

        Schema::create('shop_packagings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('quantity', 14, 3); // en unités de base
            $table->string('barcode', 64)->nullable()->index();
            $table->decimal('sale_price', 15, 2)->nullable(); // null : quantité × prix unitaire
            $table->boolean('is_purchase_default')->default(false);
            $table->boolean('is_sale_default')->default(false);
            $table->timestamps();
        });

        Schema::create('shop_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->cascadeOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'location_id']);
        });

        Schema::create('shop_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->cascadeOnDelete();
            $table->string('type', 20); // initial | purchase | sale | return | adjustment | transfer_out | transfer_in | loss
            $table->decimal('quantity', 14, 3); // signée
            $table->decimal('balance', 14, 3); // stock du magasin après le mouvement
            $table->decimal('unit_cost', 15, 4)->nullable();
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['product_id', 'location_id']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('shop_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact_name', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('supplier_id')->constrained('shop_suppliers')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft | ordered | partial | received | cancelled
            $table->date('ordered_at')->nullable();
            $table->date('expected_at')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_total', 15, 2)->default(0);
            $table->string('supplier_reference', 60)->nullable(); // n° de facture du fournisseur
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('shop_purchase_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('shop_purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->restrictOnDelete();
            $table->foreignId('packaging_id')->nullable()->constrained('shop_packagings')->nullOnDelete();
            $table->string('label', 190); // « Riz parfumé — Sac de 25 kg », figé
            $table->decimal('factor', 14, 3)->default(1); // unités de base par unité de la ligne, figé
            $table->decimal('quantity', 14, 3);
            $table->decimal('received_quantity', 14, 3)->default(0);
            $table->decimal('unit_cost', 15, 2); // par unité de la ligne, hors taxe
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0); // hors taxe
            $table->timestamps();
        });

        Schema::create('shop_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('from_location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft | done | cancelled
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('shop_transfers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->restrictOnDelete();
            $table->decimal('quantity', 14, 3); // unités de base
        });

        Schema::create('shop_counts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft | done | cancelled
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_count_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('count_id')->constrained('shop_counts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->restrictOnDelete();
            $table->decimal('expected', 14, 3)->default(0); // stock théorique à la validation
            $table->decimal('counted', 14, 3)->nullable();
        });

        Schema::create('shop_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('value')->default(0);
            $table->unique(['key', 'year']);
        });
    }

    public function down(): void
    {
        foreach (['shop_sequences', 'shop_count_lines', 'shop_counts', 'shop_transfer_lines', 'shop_transfers', 'shop_purchase_lines', 'shop_purchases',
            'shop_suppliers', 'shop_stock_movements', 'shop_stocks', 'shop_packagings', 'shop_products', 'shop_categories', 'shop_units'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_location_id');
            $table->dropColumn('shop_role');
        });
        Schema::dropIfExists('shop_locations');
    }
};
