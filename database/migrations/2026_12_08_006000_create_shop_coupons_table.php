<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Boutique en ligne : codes promo (App\Commerce\Online\Coupons) et remise figée sur chaque commande. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // toujours en majuscules
            $table->string('kind', 10); // percent | amount | shipping
            $table->decimal('value', 15, 2)->default(0);
            $table->decimal('min_total', 15, 2)->default(0);
            $table->foreignId('category_id')->nullable()->constrained('shop_categories')->cascadeOnDelete(); // null : tout le catalogue
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable(); // dernier jour compris
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('max_per_customer')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('subtotal')->constrained('shop_coupons')->nullOnDelete();
            $table->string('coupon_code', 30)->nullable()->after('coupon_id');
            $table->decimal('discount_total', 15, 2)->default(0)->after('coupon_code'); // taxes comprises ; total = sous-total − remise + livraison
        });
        Schema::table('shop_order_lines', function (Blueprint $table) {
            $table->decimal('discount', 15, 2)->default(0)->after('unit_price'); // même base que le prix (HT ou TTC)
        });
    }

    public function down(): void
    {
        Schema::table('shop_order_lines', fn (Blueprint $table) => $table->dropColumn('discount'));
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['coupon_code', 'discount_total']);
        });
        Schema::dropIfExists('shop_coupons');
    }
};
