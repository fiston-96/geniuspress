<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Essais du sandbox CinetPay faits dans la console avant de demander la production. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_cinetpay_tests', function (Blueprint $table) {
            $table->id();
            $table->string('country', 2);
            $table->string('direction', 20); // deposit | withdrawal
            $table->string('means', 20);     // mobile_money | card
            $table->string('operator', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->bigInteger('amount');    // unités entières
            $table->string('currency', 3);
            $table->string('reference', 30)->unique();
            $table->string('transaction_id', 100)->nullable();
            $table->string('status', 20)->default('pending'); // pending | succeeded | failed
            $table->text('checkout_url')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('platform_operators')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_cinetpay_tests');
    }
};
