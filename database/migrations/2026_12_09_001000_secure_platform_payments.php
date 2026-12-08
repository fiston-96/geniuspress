<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Paiements de la plateforme : suites d'un paiement reprises après une coupure, argent reçu à
 * examiner (doublon, commande annulée, montant différent), annulations, remboursements et avoirs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_orders', function (Blueprint $table) {
            $table->timestamp('processed_at')->nullable(); // livraison, facture et commission faites
            $table->timestamp('canceled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->unsignedBigInteger('refunded')->default(0); // dans la devise de la commande
            $table->timestamp('terms_accepted_at')->nullable();
        });
        DB::table('platform_orders')->where('status', 'paid')->update(['processed_at' => DB::raw('paid_at')]);

        Schema::table('platform_customers', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable(); // conditions générales acceptées à l'inscription
        });

        Schema::table('platform_order_items', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable(); // livraison commencée (chez un fournisseur : jamais relancée sans contrôle)
        });

        Schema::table('platform_payments', function (Blueprint $table) {
            $table->string('review', 20)->nullable()->index(); // duplicate | canceled | mismatch | settled
            $table->timestamp('checked_at')->nullable();
        });

        Schema::table('platform_services', function (Blueprint $table) {
            $table->unsignedSmallInteger('quantity')->default(1); // boîtes mail payées
        });

        Schema::table('platform_subscriptions', function (Blueprint $table) {
            $table->unsignedSmallInteger('reminded_days')->nullable();
        });

        Schema::create('platform_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('platform_orders')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('platform_payments')->restrictOnDelete();
            $table->boolean('extra')->default(false); // argent reçu en trop : la commande reste payée
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->string('reference', 120);
            $table->string('reason', 255);
            $table->foreignId('operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            // Avoir, quand la commande avait une facture : numérotation continue par année, contenu figé.
            $table->string('number', 30)->nullable()->unique();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_refunds');
        Schema::table('platform_subscriptions', fn (Blueprint $table) => $table->dropColumn('reminded_days'));
        Schema::table('platform_services', fn (Blueprint $table) => $table->dropColumn('quantity'));
        Schema::table('platform_payments', function (Blueprint $table) {
            $table->dropIndex(['review']);
            $table->dropColumn(['review', 'checked_at']);
        });
        Schema::table('platform_order_items', fn (Blueprint $table) => $table->dropColumn('started_at'));
        Schema::table('platform_orders', fn (Blueprint $table) => $table->dropColumn(['processed_at', 'canceled_at', 'cancel_reason', 'refunded', 'terms_accepted_at']));
        Schema::table('platform_customers', fn (Blueprint $table) => $table->dropColumn('terms_accepted_at'));
    }
};
