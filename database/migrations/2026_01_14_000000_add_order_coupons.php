<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('kind', 12);
            $table->unsignedBigInteger('value');
            $table->unsignedBigInteger('minimum_minor')->default(0);
            $table->unsignedBigInteger('maximum_discount_minor')->nullable();
            $table->unsignedInteger('limit_total')->nullable();
            $table->unsignedInteger('limit_per_customer')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
        Schema::table('carts', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('coupon_code', 32)->nullable();
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->index(['coupon_id', 'status', 'user_id']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('discount_minor')->default(0);
        });
        Schema::table('order_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('merchandise_minor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_returns', fn (Blueprint $table) => $table->dropColumn('merchandise_minor'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('discount_minor'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['coupon_id']);
            $table->dropIndex(['coupon_id', 'status', 'user_id']);
            $table->dropColumn(['coupon_id', 'coupon_code', 'discount_minor']);
        });
        Schema::table('carts', fn (Blueprint $table) => $table->dropConstrainedForeignId('coupon_id'));
        Schema::dropIfExists('coupons');
    }
};
