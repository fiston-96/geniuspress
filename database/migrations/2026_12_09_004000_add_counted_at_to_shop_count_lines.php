<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Heure du comptage de chaque ligne d'inventaire : ce qui est vendu ou reçu après le comptage
 * (boutique ouverte pendant l'inventaire) est ajouté au chiffre compté, jamais effacé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_count_lines', function (Blueprint $table) {
            $table->timestamp('counted_at')->nullable()->after('counted');
        });
    }

    public function down(): void
    {
        Schema::table('shop_count_lines', function (Blueprint $table) {
            $table->dropColumn('counted_at');
        });
    }
};
