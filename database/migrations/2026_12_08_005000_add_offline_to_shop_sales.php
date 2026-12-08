<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Boutique, option « caisse hors ligne » : numéro du ticket provisoire remis au client (null : vente en ligne). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_sales', function (Blueprint $table) {
            $table->string('offline_ref', 30)->nullable()->index()->after('number');
        });
    }

    public function down(): void
    {
        Schema::table('shop_sales', function (Blueprint $table) {
            $table->dropIndex(['offline_ref']);
            $table->dropColumn('offline_ref');
        });
    }
};
