<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encaissement des boutiques des marchands sur le compte CinetPay de GeniusPress : demande avec
 * documents et contrat, paiements, grand livre par marchand, reversements et remboursements.
 * Montants en plus petite unité de la devise (voir App\Platform\Money).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_merchants', function (Blueprint $table) {
            $table->id();
            // Écritures d'argent : un client marchand ne s'efface pas.
            $table->foreignId('customer_id')->unique()->constrained('platform_customers')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft | submitted | changes | approved | refused | suspended
            $table->string('kind', 20)->nullable();         // individual | company
            $table->string('legal_name', 160)->nullable();
            $table->string('trade_name', 120)->nullable();
            $table->string('registration_number', 80)->nullable();
            $table->string('tax_number', 80)->nullable();
            $table->string('representative', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('activity', 30)->nullable();
            $table->text('activity_description')->nullable();
            $table->string('monthly_volume', 20)->nullable();
            $table->string('collect_country', 2)->nullable(); // compte CinetPay utilisé
            $table->text('payout')->nullable();               // chiffré : opérateur ou banque, numéro, titulaire
            $table->text('payout_pending')->nullable();       // chiffré : nouveau compte à valider
            // Conditions en vigueur : celles du dernier contrat accepté.
            $table->string('contract_hash', 64)->nullable();
            $table->unsignedSmallInteger('rate_bps')->nullable(); // 500 = 5 %
            $table->unsignedSmallInteger('hold_days')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('platform_merchant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('name', 160);
            $table->string('path', 160); // fichier chiffré, disque privé
            $table->string('mime', 60);
            $table->unsignedInteger('size');
            $table->string('sha256', 64);
            $table->timestamps();
        });

        // Contrats acceptés : texte exact, conditions, qui, quand, d'où. Jamais modifiés.
        Schema::create('platform_merchant_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->restrictOnDelete();
            $table->string('hash', 64);
            $table->string('locale', 5);
            $table->longText('text');
            $table->unsignedSmallInteger('rate_bps');
            $table->unsignedSmallInteger('hold_days');
            $table->string('name', 120);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('platform_merchant_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->string('kind', 30);
            $table->text('note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('platform_merchant_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->restrictOnDelete();
            $table->foreignId('license_id')->nullable()->constrained('platform_licenses')->nullOnDelete();
            $table->string('reference', 30)->unique();
            $table->string('order_key', 64);
            $table->string('order_number', 40);
            $table->string('country', 2);
            $table->bigInteger('amount');
            $table->bigInteger('fee')->default(0);
            $table->string('currency', 3);
            $table->string('status', 20)->default('pending'); // pending | succeeded | failed
            $table->bigInteger('refunded')->default(0);
            $table->string('buyer_name', 120);
            $table->string('buyer_email', 190)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('notify_url', 500)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['merchant_id', 'order_key']);
            $table->index(['status', 'created_at']);
        });

        // Sorties d'argent : reversement au marchand, remboursement d'un acheteur.
        Schema::create('platform_merchant_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->restrictOnDelete();
            $table->foreignId('merchant_payment_id')->nullable()->constrained('platform_merchant_payments')->restrictOnDelete();
            $table->string('type', 20); // payout | refund
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->text('destination'); // chiffré
            $table->string('reason', 255)->nullable();
            $table->string('status', 20)->default('requested'); // requested | sending | paid | rejected
            $table->string('gateway_reference', 30)->nullable()->unique();
            $table->string('gateway_transaction', 100)->nullable();
            $table->string('transfer_reference', 120)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'type']);
        });

        // Grand livre immuable : solde = somme, disponible = somme des écritures échues.
        Schema::create('platform_merchant_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('platform_merchants')->restrictOnDelete();
            $table->string('currency', 3);
            $table->bigInteger('amount'); // signé
            $table->string('kind', 20);   // payment | fee | refund | payout | reversal | adjustment
            $table->string('unique_key', 80)->unique();
            $table->foreignId('merchant_payment_id')->nullable()->constrained('platform_merchant_payments')->restrictOnDelete();
            $table->foreignId('merchant_transfer_id')->nullable()->constrained('platform_merchant_transfers')->restrictOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestamp('available_at');
            $table->timestamp('created_at')->nullable();
            $table->index(['merchant_id', 'currency', 'available_at'], 'merchant_entries_balance');
        });
    }

    public function down(): void
    {
        foreach (['entries', 'transfers', 'payments', 'events', 'contracts', 'documents'] as $table) {
            Schema::dropIfExists('platform_merchant_'.$table);
        }
        Schema::dropIfExists('platform_merchants');
    }
};
