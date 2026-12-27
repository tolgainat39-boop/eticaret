<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code_digest', 64)->unique();
            $table->string('code_suffix', 6);
            $table->unsignedBigInteger('balance_minor');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_card_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_card_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 12);
            $table->bigInteger('delta_minor');
            $table->unsignedBigInteger('balance_minor');
            $table->timestamp('created_at');
            $table->unique(['order_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_movements');
        Schema::dropIfExists('gift_cards');
    }
};
