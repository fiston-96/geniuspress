<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Redirection du domaine réglée par le client (l'API du registraire ne permet pas de la relire). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_domains', function (Blueprint $table) {
            $table->unsignedSmallInteger('redirect_type')->nullable()->after('site_slug');
            $table->string('redirect_url', 500)->nullable()->after('redirect_type');
        });
    }

    public function down(): void
    {
        Schema::table('platform_domains', function (Blueprint $table) {
            $table->dropColumn(['redirect_type', 'redirect_url']);
        });
    }
};
