<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->text('reason');
            $table->string('status', 20)->default('requested');
            $table->unsignedInteger('restocked_quantity')->default(0);
            $table->unsignedBigInteger('refund_minor')->nullable();
            $table->string('refund_reference', 100)->nullable()->unique();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->index(['order_item_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_returns');
    }
};
