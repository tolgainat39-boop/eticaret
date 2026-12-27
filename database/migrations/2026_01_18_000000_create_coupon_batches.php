<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('template_id')->constrained('coupons')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
        });

        Schema::table('coupons', fn (Blueprint $table) => $table->foreignUuid('coupon_batch_id')->nullable()->constrained()->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropConstrainedForeignId('coupon_batch_id'));
        Schema::dropIfExists('coupon_batches');
    }
};
