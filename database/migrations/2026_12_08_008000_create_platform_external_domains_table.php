<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Domaines achetés ailleurs, reliés par leur propriétaire à son site hébergé (preuve : enregistrement TXT). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_external_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('platform_customers')->cascadeOnDelete();
            $table->string('name', 190);
            $table->string('token', 40);
            $table->string('site_slug', 60)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            // Pas unique à lui seul : seul le client qui prouve sa propriété peut brancher le domaine.
            $table->unique(['customer_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_external_domains');
    }
};
