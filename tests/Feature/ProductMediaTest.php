<?php

namespace Tests\Feature;

use App\Domain\Catalog\Brand;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductImage;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_staff_upload_images_select_cover_and_keep_unpublished_images_private(): void
    {
        Storage::fake('local');
        $product = $this->product('Kum Kupa', 'kupa', 25500, 2, 'draft');
        $other = $this->product('Yeşil Kupa', 'yesil', 32500, 1);
        $this->staff('catalog');

        $this->post(route('admin.catalog.images.store', $product), ['alt' => 'Kapak olmadan önce', 'image' => $this->png()])
            ->assertRedirect(route('admin.catalog.images', $product))->assertSessionHasNoErrors();
        $this->post(route('admin.catalog.images.store', $product), ['alt' => 'Yandan görünüm', 'image' => $this->png()])
            ->assertRedirect()->assertSessionHasNoErrors();

        [$first, $second] = $product->images()->orderBy('id')->get();
        $this->assertInstanceOf(ProductImage::class, $first);
        Storage::disk('local')->assertExists('catalog-images/'.$first->file_key);
        $this->get($first->url($product->slug))->assertNotFound();
        $preview = $this->get(route('admin.catalog.images.preview', [$product, $first]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $this->get(route('admin.catalog.images.preview', [$other, $first]))->assertNotFound();

        $this->put(route('admin.catalog.images.update', [$product, $second]), ['alt' => 'Yeni kapak', 'cover' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $product->update(['status' => 'published']);
        $this->get(route('home'))->assertOk()->assertSee($second->url($product->slug))->assertSee('Yeni kapak');
        $this->get($first->url($product->slug))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('catalog.show', ['slug' => $product->slug, 'gorsel' => $first->file_key]))
            ->assertOk()->assertSee($first->url($product->slug));

        $this->delete(route('admin.catalog.images.destroy', [$product, $second]))->assertRedirect();
        $this->assertSame($first->id, $product->coverImage()->firstOrFail()->id);
        $otherVariant = $other->variants()->sole();
        $this->put(route('admin.catalog.images.update', [$product, $first]), ['alt' => 'Yeni açıklama', 'variant_id' => $otherVariant->id])
            ->assertSessionHasErrors('variant_id');
        $variant = $product->variants()->create([
            'name' => 'Özel', 'sku' => 'KUPA-OZEL', 'price_minor' => 30000, 'stock' => 1,
        ]);
        $this->put(route('admin.catalog.images.update', [$product, $first]), ['alt' => 'Özel renk', 'variant_id' => $variant->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($variant->id, $first->refresh()->variant_id);
        $this->get(route('catalog.show', ['slug' => $product->slug, 'varyasyon' => $variant->id]))
            ->assertOk()->assertSee('Özel renk');

        Storage::disk('local')->assertMissing('catalog-images/'.$second->file_key);
        $this->get($second->url($product->slug))->assertNotFound();
    }

    public function test_invalid_files_and_read_only_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $product = $this->product('Kum Kupa', 'kupa', 25500, 2);
        $this->staff('catalog');
        $this->post(route('admin.catalog.images.store', $product), [
            'alt' => 'Geçersiz', 'image' => UploadedFile::fake()->createWithContent('resim.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ])->assertSessionHasErrors('image');
        $this->staff('read_only');
        $this->post(route('admin.catalog.images.store', $product), ['alt' => 'Yetkisiz', 'image' => $this->png()])->assertForbidden();
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('catalog-images'));
    }

    public function test_stock_and_price_filters_and_variant_link_match_live_product_data(): void
    {
        $first = $this->product('Ucuz ürün', 'uygun', 10000, 3);
        $expensive = $this->product('Pahalı ürün', 'pahali', 60000, 3);
        $this->product('Tükendi testi', 'tukenen', 20000, 0);
        $variant = $expensive->variants()->create([
            'name' => 'Özel renk', 'sku' => 'OZEL-2', 'price_minor' => 85000, 'stock' => 2,
        ]);
        $this->get(route('catalog.index', ['sort' => 'price-desc', 'in_stock' => 1]))
            ->assertOk()->assertSeeInOrder(['Pahalı ürün', 'Ucuz ürün'])->assertDontSee('Tükendi testi');
        $this->get(route('catalog.index', ['sort' => 'price-asc']))
            ->assertOk()->assertSeeInOrder(['Ucuz ürün', 'Tükendi testi', 'Pahalı ürün']);
        $this->get(route('catalog.show', ['slug' => $expensive->slug, 'varyasyon' => $variant->id]))
            ->assertOk()->assertSee('850,00 ₺')->assertSee(route('cart.add', $variant));
        $this->post(route('cart.add', $first->variants()->sole()), ['quantity' => 2])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('aria-label="2 adet"', false);
    }

    public function test_catalog_brand_can_be_managed_and_filtered_without_showing_unpublished_products(): void
    {
        $this->staff('catalog');
        $this->get(route('admin.catalog.brands'))->assertOk();
        $this->post(route('admin.catalog.brands.store'), ['name' => 'Atölye Marka'])->assertRedirect();
        $brand = Brand::query()->sole();
        $this->put(route('admin.catalog.brands.update', $brand), ['name' => 'Seramik Atölyesi'])->assertRedirect();
        $available = $this->product('Seramik Kupa', 'seramik-kupa', 15000, 2);
        $available->update(['brand_id' => $brand->id]);
        $this->product('Markasız ürün', 'markasiz', 12000, 2);
        $this->product('Taslak ürün', 'taslak-urun', 12000, 2, 'draft')->update(['brand_id' => $brand->id]);
        $this->get(route('admin.catalog.edit', $available))->assertOk()->assertSee('Seramik Atölyesi');
        $this->get(route('catalog.index', ['brand' => $brand->slug]))->assertOk()
            ->assertSee('Seramik Kupa')->assertDontSee('Markasız ürün')->assertDontSee('Taslak ürün');
        $this->get(route('catalog.index', ['q' => 'Seramik Atölyesi']))->assertOk()->assertSee('Seramik Kupa');
        $this->get(route('catalog.show', $available->slug))->assertOk()->assertSee('Seramik Atölyesi');

        $this->staff('read_only');
        $this->post(route('admin.catalog.brands.store'), ['name' => 'Yetkisiz'])->assertForbidden();
    }

    private function staff(string $role): void
    {
        $user = User::factory()->create([
            'role' => $role, 'two_factor_secret' => encrypt('test-only'), 'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user)->withSession([
            'two_factor_proof' => RequireStaffTwoFactor::proof($user), 'auth.password_confirmed_at' => time(),
        ]);
    }

    private function product(string $name, string $slug, int $price, int $stock, string $status = 'published'): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => 'seramik'], ['name' => 'Seramik']);
        $product = Product::query()->create(['name' => $name, 'slug' => $slug, 'category_id' => $category->id, 'status' => $status]);
        $product->variants()->create(['name' => 'Standart', 'sku' => strtoupper($slug), 'price_minor' => $price, 'stock' => $stock]);

        return $product;
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('urun.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jT2kAAAAASUVORK5CYII=',
            true,
        ));
    }
}
