<?php

namespace Tests\Feature;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\Variant;
use App\Domain\Orders\Order;
use App\Domain\Store\StoreSettings;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_uses_fresh_quote_decrements_stock_once_and_limits_receipt_access(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $this->post(route('cart.add', $variant), ['quantity' => 2])->assertRedirect();
        $key = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($key) + ['total_minor' => 1])->assertRedirect();
        $order = Order::query()->sole();

        $this->assertSame(30000, $order->subtotal_minor);
        $this->assertSame(5000, $order->shipping_minor);
        $this->assertSame(35000, $order->total_minor);
        $this->assertSame(1, $variant->refresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertStringNotContainsString('teslimat@example.org', DB::table('orders')->value('delivery'));
        $this->get(route('checkout.receipt', $order))->assertOk()->assertSee('350,00 ₺')->assertDontSee('teslimat@example.org');

        $this->post(route('checkout.store'), $this->delivery($key))->assertRedirect(route('checkout.receipt', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $variant->refresh()->stock);

        $this->withSession(['order_receipts' => []])->get(route('checkout.receipt', $order))->assertNotFound();
    }

    public function test_checkout_rejects_stale_price_unaccepted_terms_and_disabled_method(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $key = $this->quoteKey();
        $this->post(route('checkout.store'), array_replace($this->delivery($key), ['accepted_terms' => 0]))
            ->assertSessionHasErrors('accepted_terms');

        $variant->update(['price_minor' => 20000]);
        $this->post(route('checkout.store'), $this->delivery($key))->assertRedirect(route('checkout.create'))->assertSessionHasErrors('checkout');
        $fresh = $this->quoteKey();
        StoreSettings::current()->forceFill(['cash_on_delivery_enabled' => false])->saveOrFail();
        $this->post(route('checkout.store'), $this->delivery($fresh))->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $variant->refresh()->stock);
    }

    public function test_order_roles_and_cancellation_restore_stock_once(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('cart.add', $variant), ['quantity' => 3])->assertRedirect();
        $key = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($key))->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame(0, $order->shipping_minor);
        $this->get(route('checkout.history'))->assertOk()->assertSee($order->id);
        $this->actingAs(User::factory()->create())->get(route('checkout.receipt', $order))->assertNotFound();

        $this->staff('catalog');
        $this->get(route('admin.orders.show', $order))->assertForbidden();

        $this->staff('orders');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('teslimat@example.org');
        $this->put(route('admin.orders.transition', $order), ['action' => 'collect'])->assertForbidden();
        $this->put(route('admin.orders.transition', $order), ['action' => 'cancel'])->assertRedirect();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(3, $variant->refresh()->stock);
        $this->put(route('admin.orders.transition', $order), ['action' => 'cancel'])->assertSessionHasErrors('action');
        $this->assertSame(3, $variant->refresh()->stock);
    }

    public function test_admin_must_publish_policies_before_enabling_checkout_and_payment_stays_pending_until_collection(): void
    {
        $this->staff('owner');
        $settings = ['cash_on_delivery_enabled' => '1', 'shipping_fee' => '49,90', 'free_shipping' => '300'];
        $this->put(route('admin.checkout.update'), $settings)->assertSessionHasErrors('cash_on_delivery_enabled');
        $this->configureStore();
        $this->put(route('admin.checkout.update'), $settings)->assertRedirect(route('admin.checkout'));
        $this->assertSame(4990, StoreSettings::current()->shipping_fee_minor);

        $variant = $this->variant();
        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $key = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($key))->assertRedirect();
        $order = Order::query()->sole();

        $this->staff('owner');
        $this->put(route('admin.orders.transition', $order), ['action' => 'collect'])->assertSessionHasErrors('action');
        $this->put(route('admin.orders.transition', $order), ['action' => 'ship', 'tracking_number' => 'TEST-01'])->assertRedirect();
        $this->put(route('admin.orders.transition', $order), ['action' => 'deliver'])->assertRedirect();
        $this->assertSame('pending', $order->refresh()->payment_status);
        $this->put(route('admin.orders.transition', $order), ['action' => 'collect'])->assertRedirect();
        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertSame('delivered', $order->shipping_status);
    }

    private function configureStore(): void
    {
        StoreSettings::current()->forceFill([
            'company_name' => 'Test firma',
            'company_address' => 'İzmir',
            'contact_email' => 'store@example.org',
            'shipping_policy' => 'Teslimat koşulları',
            'returns_policy' => 'İade koşulları',
            'sales_policy' => 'Satış koşulları',
            'privacy_policy' => 'Gizlilik koşulları',
            'cash_on_delivery_enabled' => true,
            'shipping_fee_minor' => 5000,
            'free_shipping_minor' => 40000,
        ])->saveOrFail();
    }

    private function variant(): Variant
    {
        $category = Category::query()->create(['name' => 'Test', 'slug' => 'test']);
        $product = Product::query()->create(['name' => 'Test ürünü', 'slug' => 'test', 'category_id' => $category->id, 'status' => 'published']);

        return $product->variants()->create(['sku' => 'TEST-01', 'name' => 'Standart', 'price_minor' => 15000, 'stock' => 3]);
    }

    private function quoteKey(): string
    {
        $this->get(route('checkout.create'))->assertOk()->assertSee('Kapıda ödeme');

        return array_key_last(session('checkout_quotes'));
    }

    /** @return array<string, mixed> */
    private function delivery(string $key): array
    {
        return [
            'checkout_key' => $key, 'name' => 'Deniz Test', 'email' => 'teslimat@example.org',
            'phone' => '+90 232 123 45 67', 'city' => 'İzmir', 'district' => 'Konak',
            'address' => 'Teslimat adresi', 'accepted_terms' => 1,
        ];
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
}
