<?php

namespace Tests\Feature;

use App\Domain\Cart\Cart;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\Variant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_uses_live_prices_and_stock_and_can_remove_archived_lines(): void
    {
        $variant = $this->variant();
        $this->get(route('cart.show'))->assertOk()->assertSee('Sepetiniz boş.');
        $this->post(route('cart.add', $variant), ['quantity' => 2, 'price_minor' => 1])->assertRedirect(route('cart.show'));
        $this->get(route('cart.show'))->assertOk()->assertSee('25,00 ₺');
        $this->post(route('cart.add', $variant), ['quantity' => 3])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['variant_id' => $variant->id, 'quantity' => 2]);

        $variant->update(['price_minor' => 1900]);
        $this->get(route('cart.show'))->assertOk()->assertSee('38,00 ₺');
        $variant->update(['stock' => 1]);
        $this->get(route('cart.show'))->assertOk()->assertSee('Bu miktar artık mevcut değil.')->assertDontSee('38,00 ₺');
        $this->put(route('cart.update', $variant), ['quantity' => 1])->assertRedirect();
        $this->get(route('cart.show'))->assertOk()->assertSee('19,00 ₺');

        $variant->product->update(['status' => 'archived']);
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertNotFound();
        $this->delete(route('cart.remove', $variant))->assertRedirect();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_merges_once_for_members_without_sharing_a_cart_with_other_accounts(): void
    {
        $variant = $this->variant();
        $member = User::factory()->create();
        $existing = Cart::query()->create(['user_id' => $member->id]);
        $existing->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        $this->post(route('cart.add', $variant), ['quantity' => 2])->assertRedirect();
        $this->actingAs($member)->get(route('cart.show'))->assertOk()->assertSee('37,50 ₺');
        $this->get(route('cart.show'))->assertOk()->assertSee('37,50 ₺');
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $existing->id, 'quantity' => 3]);

        $this->actingAs(User::factory()->create())->get(route('cart.show', ['cart' => $existing->id]))->assertOk()->assertSee('Sepetiniz boş.');
        $this->put(route('cart.update', $variant), ['quantity' => 1])->assertNotFound();
    }

    private function variant(): Variant
    {
        $category = Category::query()->create(['name' => 'Test', 'slug' => 'test']);
        $product = Product::query()->create([
            'name' => 'Test ürünü', 'slug' => 'test-urunu', 'category_id' => $category->id, 'status' => 'published',
        ]);

        return $product->variants()->create(['sku' => 'TEST-123', 'name' => 'Standart', 'price_minor' => 1250, 'stock' => 4]);
    }
}
