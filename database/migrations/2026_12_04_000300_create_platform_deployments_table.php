<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Installations d'un site GeniusPress hébergé sur un hébergement cPanel du client
 * (App\Platform\Deploy\Deployer) : conduites étape par étape depuis l'espace client.
 * Les secrets (jeton cPanel, mot de passe de la base, clé de l'installateur, lien de
 * connexion) sont chiffrés et effacés une fois l'installation terminée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('platform_customers')->cascadeOnDelete();
            $table->string('site_slug', 63);
            $table->string('site_name', 120)->nullable();
            $table->string('target', 10); // service (hébergement acheté chez nous) ou cpanel (autre hébergeur)
            $table->foreignId('service_id')->nullable()->constrained('platform_services')->nullOnDelete();
            $table->string('cpanel_host', 190)->nullable();
            $table->string('cpanel_user', 32)->nullable();
            $table->text('cpanel_token')->nullable();
            $table->string('domain', 190);
            $table->string('docroot', 255)->nullable();
            $table->string('server_ip', 45)->nullable();
            $table->string('db_name', 64)->nullable();
            $table->string('db_user', 64)->nullable();
            $table->text('db_password')->nullable();
            $table->string('script', 64)->nullable();
            $table->text('script_key')->nullable();
            $table->string('download_hash', 64)->nullable();
            $table->timestamp('download_expires_at')->nullable();
            $table->foreignId('license_id')->nullable()->constrained('platform_licenses')->nullOnDelete();
            $table->string('status', 12)->default('running'); // running, failed, done
            $table->string('step', 20)->default('prepare');
            $table->json('progress')->nullable();
            $table->text('error')->nullable();
            $table->text('login_url')->nullable();
            $table->timestamp('login_expires_at')->nullable();
            $table->string('backup_dir', 120)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_deployments');
    }
};
