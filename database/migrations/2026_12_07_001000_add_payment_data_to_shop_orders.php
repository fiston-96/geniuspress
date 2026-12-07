<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tentative de paiement en cours : montant et devise demandés à la passerelle, numéro, opérateur, étape.
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->json('payment_data')->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', fn (Blueprint $table) => $table->dropColumn('payment_data'));
    }
};
