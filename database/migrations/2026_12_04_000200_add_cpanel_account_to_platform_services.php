<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Compte cPanel d'un service livré par WHM : identifiant, adresse IP du compte, suspension. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_services', function (Blueprint $table) {
            $table->string('account', 32)->nullable()->after('domain');
            $table->string('server_ip', 45)->nullable()->after('account');
            $table->timestamp('suspended_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('platform_services', fn (Blueprint $table) => $table->dropColumn(['account', 'server_ip', 'suspended_at']));
    }
};
