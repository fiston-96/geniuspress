<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Boutique, phase 2 (docs/developpeurs/commerce.md) : clients, caisses et sessions de caisse,
 * documents de vente (ticket, facture, devis, avoir) et leurs lignes, règlements (clients et
 * fournisseurs), journal des actions sensibles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 40)->nullable()->index();
            $table->string('email', 190)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->decimal('credit_limit', 15, 2)->nullable(); // null : sans plafond ; 0 : pas de crédit
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->string('name', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_register_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('register_id')->constrained('shop_registers')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->decimal('opening_cash', 15, 2)->default(0); // fond de caisse
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_cash', 15, 2)->nullable();
            $table->decimal('counted_cash', 15, 2)->nullable();
            $table->decimal('difference', 15, 2)->nullable(); // compté − attendu
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['register_id', 'closed_at']);
        });

        Schema::create('shop_sales', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique(); // créé sur l'appareil : enregistrement idempotent (caisse hors ligne plus tard)
            $table->string('type', 20); // ticket | invoice | quote | credit_note
            $table->string('status', 20)->default('draft'); // draft | validated | converted | cancelled
            $table->string('number', 30)->nullable()->unique(); // attribué à la validation, jamais réutilisé
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->restrictOnDelete();
            $table->string('customer_name', 150)->nullable(); // figé à la validation
            $table->foreignId('location_id')->constrained('shop_locations')->restrictOnDelete();
            $table->foreignId('register_session_id')->nullable()->constrained('shop_register_sessions')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('shop_sales')->nullOnDelete(); // avoir → facture, facture → devis
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->date('due_at')->nullable();
            $table->boolean('prices_include_tax')->default(true);
            $table->decimal('subtotal', 15, 2)->default(0); // hors taxe, après remises
            $table->decimal('discount_total', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0); // à payer, taxes comprises
            $table->decimal('paid_total', 15, 2)->default(0);
            $table->decimal('credited_total', 15, 2)->default(0); // avoirs sur ce document
            $table->decimal('cost_total', 15, 2)->default(0); // coût des marchandises (marge, phase 3)
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['type', 'status', 'issued_at']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('shop_sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('shop_sales')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('shop_products')->restrictOnDelete();
            $table->foreignId('packaging_id')->nullable()->constrained('shop_packagings')->nullOnDelete();
            $table->unsignedBigInteger('source_line_id')->nullable()->index(); // ligne d'origine d'un avoir
            $table->string('label', 190);
            $table->decimal('factor', 14, 3)->default(1); // unités de base par unité de la ligne
            $table->decimal('quantity', 14, 3);
            $table->decimal('returned_quantity', 14, 3)->default(0); // déjà repris par avoir
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount', 15, 2)->default(0); // montant retiré de la ligne
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0); // taxes comprises
            $table->decimal('unit_cost', 15, 4)->default(0); // coût d'une unité de base à la vente
        });

        Schema::create('shop_payments', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 3)->default('in'); // in : encaissé ; out : payé (fournisseur, remboursement)
            $table->string('method', 20); // cash | mobile_money | card | transfer | cheque | other
            $table->decimal('amount', 15, 2);
            $table->foreignId('sale_id')->nullable()->constrained('shop_sales')->nullOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('shop_purchases')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('shop_suppliers')->nullOnDelete();
            $table->foreignId('register_session_id')->nullable()->constrained('shop_register_sessions')->nullOnDelete();
            $table->unsignedBigInteger('account_id')->nullable(); // compte financier (phase 3)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 80)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'cancelled_at']);
            $table->index(['supplier_id', 'cancelled_at']);
        });

        Schema::create('shop_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['shop_logs', 'shop_payments', 'shop_sale_lines', 'shop_sales', 'shop_register_sessions', 'shop_registers', 'shop_customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
