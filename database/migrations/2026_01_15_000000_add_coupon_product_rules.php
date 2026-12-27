<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->json('product_rules')->nullable();
            $table->unsignedBigInteger('maximum_minor')->nullable();
            $table->unsignedInteger('minimum_quantity')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn(['product_rules', 'maximum_minor', 'minimum_quantity']));
    }
};
