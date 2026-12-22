<?php

namespace Tests\Feature;

use App\Domain\Store\StoreSettings;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_company_details_brand_and_policies_and_remove_assets(): void
    {
        Storage::fake('local');
        $this->actAsStaff('owner');
        $this->get(route('admin.settings'))->assertOk()->assertSee('Sekme simgesi');

        $this->post(route('admin.settings.update'), [
            '_method' => 'PUT',
            'name' => 'Deniz Mağazası',
            'site_title' => 'Deniz Online',
            'tagline' => 'Deniz koleksiyonu',
            'announcement' => 'Yeni koleksiyon yayında',
            'intro' => 'Ürünlerimizi inceleyin.',
            'company_name' => 'Deniz Ticaret',
            'company_address' => 'İzmir, Türkiye',
            'contact_phone' => '+90 232 123 45 67',
            'contact_email' => 'test@example.org',
            'tax_office' => 'Konak',
            'tax_number' => '1234567890',
            'color_palette' => 'orchid',
            'shipping_policy' => 'Teslimat <script>alert(1)</script>',
            'logo' => $this->png('logo.png'),
            'favicon' => $this->png('icon.png'),
        ])->assertRedirect(route('admin.settings'))->assertSessionHasNoErrors();

        $store = StoreSettings::current();
        Storage::disk('local')->assertExists(['store-brand/'.$store->logo_key, 'store-brand/'.$store->favicon_key]);
        $this->get(route('home'))->assertOk()
            ->assertSee('<title>Deniz Online</title>', false)->assertSee('Deniz koleksiyonu')
            ->assertSee('data-palette="orchid"', false)->assertSee('Yeni koleksiyon yayında')
            ->assertSee($store->logoUrl())->assertSee($store->faviconUrl());
        $this->get(route('store.contact'))->assertOk()->assertSee('Deniz Ticaret')->assertSee('İzmir, Türkiye')->assertSee('1234567890');
        $this->get(route('store.policy', 'teslimat'))->assertOk()->assertSee('Teslimat <script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('store.policy', 'iade'))->assertNotFound();
        $this->get($store->logoUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($store->faviconUrl())->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertDatabaseHas('audit_logs', ['event' => 'store.settings.updated']);

        $this->put(route('admin.settings.update'), ['name' => $store->name, 'remove_logo' => 1])->assertRedirect();
        Storage::disk('local')->assertMissing('store-brand/'.$store->logo_key);
        $this->get($store->logoUrl())->assertNotFound();
        $this->get($store->faviconUrl())->assertOk();
        $this->assertSame('Deniz Ticaret', StoreSettings::current()->company_name);
    }

    public function test_brand_settings_reject_invalid_content_and_read_only_changes(): void
    {
        Storage::fake('local');
        $this->actAsStaff('owner');
        $this->post(route('admin.settings.update'), [
            '_method' => 'PUT',
            'name' => 'Geçersiz',
            'favicon' => UploadedFile::fake()->createWithContent('favicon.png', 'invalid'),
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'tax_number' => '12345678901',
            'color_palette' => 'unknown',
        ])->assertSessionHasErrors(['favicon', 'logo', 'tax_number', 'color_palette']);
        $this->assertSame([], Storage::disk('local')->allFiles('store-brand'));

        $this->actAsStaff('read_only');
        $this->put(route('admin.settings.update'), ['name' => 'Yetkisiz'])->assertForbidden();
        $this->assertNotSame('Yetkisiz', StoreSettings::current()->name);
    }

    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jT2kAAAAASUVORK5CYII=',
            true,
        ));
    }

    private function actAsStaff(string $role): void
    {
        $user = User::factory()->create([
            'role' => $role, 'two_factor_secret' => encrypt('test-only'), 'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user)->withSession([
            'two_factor_proof' => RequireStaffTwoFactor::proof($user), 'auth.password_confirmed_at' => time(),
        ]);
    }
}
