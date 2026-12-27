<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->boolean('combinable')->default(false));
        Schema::table('carts', fn (Blueprint $table) => $table->json('additional_coupon_ids')->nullable());
        Schema::create('order_coupons', function (Blueprint $table) {
            $table->foreignUlid('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->unsignedTinyInteger('position');
            $table->unsignedBigInteger('product_discount');
            $table->unsignedBigInteger('shipping_discount');
            $table->primary(['order_id', 'coupon_id']);
            $table->unique(['order_id', 'position']);
            $table->index(['coupon_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_coupons');
        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn('additional_coupon_ids'));
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn('combinable'));
    }
};
