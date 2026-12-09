<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Double authentification obligatoire des exploitants (appli à code, codes de secours). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_operators', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');          // chiffré
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret'); // empreintes, chiffrées
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->unsignedBigInteger('two_factor_last_step')->nullable()->after('two_factor_confirmed_at'); // code déjà utilisé
        });
    }

    public function down(): void
    {
        Schema::table('platform_operators', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step']);
        });
    }
};
