<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Statistiques intégrées, sans cookie : compteurs par jour (pages vues, visiteurs, pages, sources, appareils). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_stats', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('kind', 20);
            $table->string('key', 190)->default('');
            $table->unsignedInteger('views')->default(0);
            $table->unique(['day', 'kind', 'key']);
            $table->index(['kind', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_stats');
    }
};
