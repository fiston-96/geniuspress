<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Factures de la plateforme : numérotation continue par année, contenu figé à l'émission. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->foreignId('order_id')->unique()->constrained('platform_orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('platform_customers')->restrictOnDelete();
            $table->bigInteger('total');
            $table->string('currency', 3);
            $table->json('data'); // vendeur, client, lignes, taxe et règlement tels qu'à l'émission
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_invoices');
    }
};
