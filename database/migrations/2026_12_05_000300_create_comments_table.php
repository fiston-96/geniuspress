<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Commentaires des articles : publiés seulement après relecture (statut « approved »). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('email', 190); // jamais affichée sur le site
            $table->text('body');
            $table->string('status', 20)->default('pending'); // pending | approved | spam
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
            $table->index(['post_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
