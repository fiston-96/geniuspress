<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Achat livré en partie puis clôturé : la valeur de ce qui ne viendra jamais est retirée de la
 * dette envers le fournisseur (les lignes gardent la quantité commandée, pour l'historique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_purchases', function (Blueprint $table) {
            $table->decimal('unreceived_total', 15, 2)->default(0)->after('returned_total');
            $table->timestamp('closed_at')->nullable()->after('received_at');
        });
    }

    public function down(): void
    {
        Schema::table('shop_purchases', function (Blueprint $table) {
            $table->dropColumn(['unreceived_total', 'closed_at']);
        });
    }
};
