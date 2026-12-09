<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tentatives de paiement précédentes d'une commande en ligne : un client qui paie sur une ancienne page
 * (après en avoir ouvert une nouvelle) doit voir son paiement enregistré, pas perdu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->json('payment_history')->nullable()->after('payment_data');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropColumn('payment_history');
        });
    }
};
