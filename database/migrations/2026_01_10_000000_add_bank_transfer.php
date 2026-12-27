<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->boolean('bank_transfer_enabled')->default(false);
            $table->text('bank_account')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->text('payment_details')->nullable();
            $table->timestamp('payment_expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 100)->nullable()->unique();
            $table->index(['payment_method', 'payment_status', 'payment_expires_at'], 'orders_payment_expiry_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_payment_expiry_index');
            $table->dropUnique(['payment_reference']);
            $table->dropColumn(['payment_details', 'payment_expires_at', 'paid_at', 'payment_reference']);
        });
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['bank_transfer_enabled', 'bank_account']);
        });
    }
};
