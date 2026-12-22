<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->string('site_title', 120)->nullable();
            $table->string('tagline', 180)->nullable();
            $table->string('announcement', 160)->nullable();
            $table->text('intro')->nullable();
            $table->string('company_name', 180)->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->text('company_address')->nullable();
            $table->string('tax_office', 100)->nullable();
            $table->string('tax_number', 11)->nullable();
            $table->string('color_palette', 16)->default('ocean');
            $table->text('shipping_policy')->nullable();
            $table->text('returns_policy')->nullable();
            $table->text('privacy_policy')->nullable();
            $table->string('logo_key', 80)->nullable();
            $table->string('favicon_key', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn([
                'site_title', 'tagline', 'announcement', 'intro', 'company_name', 'contact_phone',
                'company_address', 'tax_office', 'tax_number', 'color_palette', 'logo_key', 'favicon_key',
                'shipping_policy', 'returns_policy', 'privacy_policy',
            ]);
        });
    }
};
