<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->boolean('cash_on_delivery_enabled')->default(false);
            $table->unsignedBigInteger('shipping_fee_minor')->default(0);
            $table->unsignedBigInteger('free_shipping_minor')->nullable();
            $table->text('sales_policy')->nullable();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('checkout_key')->unique();
            $table->string('status', 20)->default('received');
            $table->string('payment_method', 24)->default('cash_on_delivery');
            $table->string('payment_status', 16)->default('pending');
            $table->string('shipping_status', 16)->default('pending');
            $table->string('tracking_number', 80)->nullable();
            $table->text('delivery');
            $table->longText('policies');
            $table->string('currency', 3)->default('TRY');
            $table->unsignedBigInteger('subtotal_minor');
            $table->unsignedBigInteger('shipping_minor');
            $table->unsignedBigInteger('total_minor');
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('option_name', 120);
            $table->string('sku', 80);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_minor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['cash_on_delivery_enabled', 'shipping_fee_minor', 'free_shipping_minor', 'sales_policy']);
        });
    }
};
