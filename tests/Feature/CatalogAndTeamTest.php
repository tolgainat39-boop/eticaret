<?php

namespace Tests\Feature;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Identity\Role;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_assign_existing_verified_staff_and_audit_the_change(): void
    {
        $owner = $this->staff(Role::Owner);
        $unverified = User::factory()->unverified()->create();
        $candidate = User::factory()->create();

        $this->get(route('admin.team', ['email' => $candidate->email]))->assertOk()->assertSee($candidate->email);
        $this->put(route('admin.team.update', $unverified), ['role' => 'catalog'])->assertSessionHasErrors('role');
        $this->put(route('admin.team.update', $candidate), ['role' => 'owner'])->assertSessionHasErrors('role');
        $this->put(route('admin.team.update', $owner), ['role' => 'customer'])->assertForbidden();
        $this->put(route('admin.team.update', $candidate), ['role' => 'catalog'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $candidate->id, 'role' => 'catalog']);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id, 'subject_user_id' => $candidate->id, 'event' => 'team.role.updated',
        ]);

        $this->actingAs($candidate->refresh())->get(route('admin.catalog'))->assertRedirect(route('account'));
        $this->staff(Role::Administrator);
        $this->put(route('admin.team.update', $candidate), ['role' => 'finance'])->assertForbidden();
    }

    public function test_read_only_staff_can_view_catalog_and_settings_without_writing(): void
    {
        $this->staff(Role::ReadOnly);
        $this->get(route('admin.catalog'))->assertOk()->assertDontSee('Ürün ekle');
        $this->get(route('admin.settings'))->assertOk()->assertDontSee('Ayarları kaydet');
        $this->put(route('admin.settings.update'), ['name' => 'Yetkisiz'])->assertForbidden();
        $this->post(route('admin.catalog.categories.store'), ['name' => 'Yetkisiz'])->assertForbidden();
    }

    public function test_catalog_staff_create_and_publish_a_product_with_validated_variants(): void
    {
        $this->staff(Role::Catalog);
        $this->get(route('admin.settings'))->assertForbidden();
        $this->post(route('admin.catalog.categories.store'), ['name' => 'Seramik'])->assertRedirect();
        $category = Category::query()->sole();
        $this->get(route('admin.catalog.new'))->assertOk()->assertSee('Seramik');

        $data = [
            'name' => 'Kum Kupa', 'category_id' => $category->id, 'status' => 'draft',
            'description' => '<script>alert(1)</script>',
            'variants' => [
                ['sku' => 'kupa-01', 'name' => 'Kum', 'price' => '249,50', 'stock' => 3],
                ['sku' => 'kupa-02', 'name' => 'Adaçayı', 'price' => '290.7', 'stock' => 0],
            ],
        ];
        $this->post(route('admin.catalog.store'), $data)->assertRedirect();
        $product = Product::query()->sole();
        $this->get(route('catalog.show', $product->slug))->assertNotFound();
        $this->get(route('admin.catalog.edit', $product))->assertOk()->assertSee('KUPA-01');

        $data['status'] = 'published';
        foreach ($product->variants()->orderBy('id')->get() as $index => $variant) {
            $data['variants'][$index]['id'] = $variant->id;
        }
        $this->put(route('admin.catalog.update', $product), $data)->assertRedirect();
        $this->assertDatabaseHas('variants', ['sku' => 'KUPA-01', 'price_minor' => 24950, 'stock' => 3]);
        $this->assertDatabaseHas('stock_movements', ['variant_id' => $data['variants'][0]['id'], 'previous_stock' => 0, 'new_stock' => 3]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('variants', ['sku' => 'KUPA-02', 'price_minor' => 29070, 'stock' => 0]);
        $this->get(route('catalog.index', ['category' => $category->slug, 'q' => 'kupa-02']))
            ->assertOk()->assertSee('Kum Kupa');
        $this->get(route('catalog.show', $product->slug))->assertOk()
            ->assertSee('249,50 ₺')->assertSee('Tükendi')->assertDontSee('<script>alert(1)</script>', false);

        $this->post(route('admin.catalog.store'), array_replace($data, [
            'name' => 'Başka ürün', 'variants' => [['sku' => 'KUPA-01', 'name' => 'Kum', 'price' => '2', 'stock' => 1]],
        ]))->assertSessionHasErrors('variants.0.sku');
        $this->assertDatabaseCount('products', 1);

        $stale = $data;
        $stale['variants'][0]['stock_before'] = 2;
        $this->put(route('admin.catalog.update', $product), $stale)->assertSessionHasErrors('variants.0.stock');
        $this->assertDatabaseHas('variants', ['sku' => 'KUPA-01', 'stock' => 3]);

        $data['status'] = 'archived';
        $this->put(route('admin.catalog.update', $product), $data)->assertRedirect();
        $this->get(route('catalog.show', $product->slug))->assertNotFound();
    }

    public function test_search_metadata_and_sitemap_use_the_configured_domain_and_only_public_products(): void
    {
        config(['app.url' => 'https://magaza.example']);
        $category = Category::query()->create(['name' => 'Test', 'slug' => 'test']);
        $product = Product::query()->create([
            'name' => 'Yayındaki ürün', 'slug' => 'yayinda', 'category_id' => $category->id, 'status' => 'published',
            'description' => 'Katalog bilgisi',
        ]);
        $product->variants()->create(['sku' => 'SEO-1', 'name' => 'Standart', 'stock' => 1, 'price_minor' => 9025]);
        Product::query()->create([
            'name' => 'Taslak ürün', 'slug' => 'taslak', 'category_id' => $category->id, 'status' => 'draft',
        ]);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('https://magaza.example/sitemap/urunler/1.xml');
        $sitemap = $this->get('/sitemap/urunler/1.xml')->assertOk()->assertSee('https://magaza.example/urunler/yayinda')
            ->assertDontSee('/urunler/taslak');
        $this->assertNotFalse(simplexml_load_string($sitemap->getContent()));
        $this->get('/sitemap/urunler/2.xml')->assertNotFound();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://magaza.example/sitemap.xml');

        $this->get('/urunler/yayinda?utm_source=test')->assertOk()
            ->assertSee('<link rel="canonical" href="https://magaza.example/urunler/yayinda">', false)
            ->assertSee('"price":"90.25"', false)
            ->assertSee('"priceCurrency":"TRY"', false);
    }

    private function staff(Role $role): User
    {
        $user = User::factory()->create([
            'role' => $role->value,
            'two_factor_secret' => encrypt('test-only'),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user)->withSession([
            'two_factor_proof' => RequireStaffTwoFactor::proof($user),
            'auth.password_confirmed_at' => time(),
        ]);

        return $user;
    }
}
