<?php

namespace Tests\Feature;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\Variant;
use App\Domain\Customers\CustomerGroup;
use App\Domain\GiftCards\GiftCardLedger;
use App\Domain\Orders\Order;
use App\Domain\Promotions\Coupon;
use App\Domain\Promotions\CouponBatch;
use App\Domain\Store\StoreSettings;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

    public function test_bank_transfer_is_owner_configured_snapshot_based_and_finance_verified(): void
    {
        $this->configureStore();
        $firstIban = 'TR200000000000000000000001';
        $secondIban = 'TR900000000000000000000002';
        $bank = [
            'bank_transfer_enabled' => 1, 'bank_name' => 'Test bankası', 'beneficiary' => 'Test firma',
            'iban' => $firstIban, 'confirmed_account' => 1,
        ];
        $this->staff('administrator');
        $this->put(route('admin.checkout.bank'), $bank)->assertForbidden();
        $this->staff('owner');
        $this->put(route('admin.checkout.bank'), array_replace($bank, ['iban' => 'TR000000000000000000000001']))
            ->assertSessionHasErrors('iban')->assertSessionMissing('_old_input.iban');
        $this->put(route('admin.checkout.bank'), $bank)->assertRedirect(route('admin.checkout'));
        $this->assertStringNotContainsString($firstIban, DB::table('store_settings')->value('bank_account'));
        $this->assertStringNotContainsString($firstIban, DB::table('audit_logs')->where('event', 'checkout.bank_transfer.updated')->value('context'));
        $this->get(route('admin.checkout'))->assertOk()->assertDontSee($firstIban)->assertSee('IBAN sonu 0001');

        $variant = $this->variant();
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->get(route('checkout.create'))->assertOk()->assertSee('Havale / EFT')->assertDontSee($firstIban);
        $this->post(route('checkout.store'), $this->delivery(array_key_last(session('checkout_quotes'))) + ['payment_method' => 'bank_transfer'])
            ->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(2, $variant->refresh()->stock);
        $this->get(route('checkout.receipt', $order))->assertOk()->assertSee($firstIban);

        $this->staff('owner');
        $this->put(route('admin.checkout.bank'), array_replace($bank, ['iban' => $secondIban]))->assertRedirect();
        $this->put(route('admin.orders.transition', $order), ['action' => 'ship', 'tracking_number' => 'TEST-01'])->assertSessionHasErrors('action');
        $this->put(route('admin.orders.transition', $order), [
            'action' => 'collect', 'received_amount' => '1,00', 'payment_reference' => 'BANK-001',
        ])->assertSessionHasErrors('received_amount');
        $this->actingAs($buyer)->get(route('checkout.receipt', $order))->assertOk()->assertSee($firstIban)->assertDontSee($secondIban);

        $this->staff('finance');
        $this->put(route('admin.orders.transition', $order), [
            'action' => 'collect', 'received_amount' => '200,00', 'payment_reference' => 'BANK-001',
        ])->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->staff('orders');
        $this->put(route('admin.orders.transition', $order), ['action' => 'ship', 'tracking_number' => 'TEST-01'])->assertRedirect();
        $this->assertSame('shipped', $order->refresh()->shipping_status);
    }

    public function test_expired_unpaid_bank_transfers_restore_stock_once(): void
    {
        $this->configureStore();
        StoreSettings::current()->forceFill([
            'bank_transfer_enabled' => true,
            'bank_account' => ['bank' => 'Test', 'beneficiary' => 'Test', 'iban' => 'TR200000000000000000000001'],
        ])->saveOrFail();
        $variant = $this->variant();
        $this->post(route('cart.add', $variant), ['quantity' => 2])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()) + ['payment_method' => 'bank_transfer'])->assertRedirect();
        $order = Order::query()->sole();
        $ledger = app(GiftCardLedger::class);
        $card = $ledger->issue(User::factory()->create(['role' => 'finance']), 10000)['card'];
        $ledger->spend($card, $order, 2500);
        $this->artisan('orders:expire-bank-transfers')->expectsOutput('Expired bank transfers: 0')->assertSuccessful();
        $this->assertSame(1, $variant->refresh()->stock);
        $this->assertSame(7500, $card->refresh()->balance_minor);

        $this->travel(49)->hours();
        $this->get(route('checkout.receipt', $order))->assertOk()->assertSee('Bu siparişe havale yapmayın')->assertDontSee('TR200000000000000000000001');
        $this->artisan('orders:expire-bank-transfers')->expectsOutput('Expired bank transfers: 1')->assertSuccessful();
        $this->artisan('orders:expire-bank-transfers')->expectsOutput('Expired bank transfers: 0')->assertSuccessful();
        $this->assertSame(3, $variant->refresh()->stock);
        $this->assertSame('expired', $order->refresh()->payment_status);
        $this->assertSame(10000, $card->refresh()->balance_minor);
        $this->assertSame(1, DB::table('gift_card_movements')->where('order_id', $order->id)->where('kind', 'released')->count());
    }

    public function test_partial_returns_separate_customer_request_restock_and_finance_recording(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 2])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertRedirect();
        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->post(route('checkout.return', $order), ['item_id' => $item->id, 'quantity' => 1, 'reason' => 'Uygun değil'])
            ->assertSessionHasErrors('quantity');

        $this->staff('owner');
        $this->put(route('admin.orders.transition', $order), ['action' => 'ship', 'tracking_number' => 'TEST-01'])->assertRedirect();
        $this->put(route('admin.orders.transition', $order), ['action' => 'deliver'])->assertRedirect();
        $this->put(route('admin.orders.transition', $order), ['action' => 'collect'])->assertRedirect();

        $this->actingAs(User::factory()->create())->post(route('checkout.return', $order), [
            'item_id' => $item->id, 'quantity' => 1, 'reason' => 'Yetkisiz',
        ])->assertNotFound();
        $this->actingAs($buyer)->post(route('checkout.return', $order), [
            'item_id' => $item->id, 'quantity' => 1, 'reason' => 'Uygun değil',
        ])->assertRedirect(route('checkout.receipt', $order));
        $first = $item->returns()->sole();
        $this->assertStringNotContainsString('Uygun değil', DB::table('order_returns')->value('reason'));
        $this->post(route('checkout.return', $order), ['item_id' => $item->id, 'quantity' => 2, 'reason' => 'Fazla adet'])
            ->assertSessionHasErrors('quantity');
        $this->get(route('checkout.receipt', $order))->assertOk()->assertSee('Talep alındı');

        $this->staff('orders');
        $this->post(route('admin.returns.receive', [$order, $first]), ['restock' => 2])->assertSessionHasErrors('restock');
        $this->post(route('admin.returns.receive', [$order, $first]), ['restock' => 1])->assertRedirect();
        $this->post(route('admin.returns.receive', [$order, $first]), ['restock' => 1])->assertSessionHasErrors('return');
        $this->assertSame(2, $variant->refresh()->stock);
        $this->post(route('admin.returns.refund', [$order, $first]), [
            'refund_amount' => '150,00', 'refund_reference' => 'R-1', 'refund_confirmed' => 1,
        ])->assertForbidden();

        $this->staff('finance');
        $this->post(route('admin.returns.refund', [$order, $first]), [
            'refund_amount' => '201,00', 'refund_reference' => 'R-1', 'refund_confirmed' => 1,
        ])->assertSessionHasErrors('refund_amount');
        $this->post(route('admin.returns.refund', [$order, $first]), [
            'refund_amount' => '200,00', 'refund_reference' => 'R-1', 'refund_confirmed' => 1,
        ])->assertRedirect();
        $this->assertSame('part_refunded', $order->refresh()->payment_status);

        $this->actingAs($buyer)->post(route('checkout.return', $order), [
            'item_id' => $item->id, 'quantity' => 1, 'reason' => 'İkinci ürün',
        ])->assertRedirect();
        $last = $item->returns()->where('id', '!=', $first->id)->sole();
        $this->staff('owner');
        $this->post(route('admin.returns.receive', [$order, $last]), ['restock' => 0])->assertRedirect();
        $this->post(route('admin.returns.refund', [$order, $last]), [
            'refund_amount' => '151,00', 'refund_reference' => 'R-2', 'refund_confirmed' => 1,
        ])->assertSessionHasErrors('refund_amount');
        $this->post(route('admin.returns.refund', [$order, $last]), [
            'refund_amount' => '150,00', 'refund_reference' => 'R-1', 'refund_confirmed' => 1,
        ])->assertSessionHasErrors('refund_reference');
        $this->post(route('admin.returns.refund', [$order, $last]), [
            'refund_amount' => '150,00', 'refund_reference' => 'R-2', 'refund_confirmed' => 1,
        ])->assertRedirect();
        $this->assertSame('refunded', $order->refresh()->payment_status);
        $this->assertSame(2, $variant->refresh()->stock);
    }

    public function test_order_filters_and_csv_exclude_private_customer_fields(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertRedirect();
        $order = Order::query()->sole();

        $this->staff('orders');
        $this->get(route('admin.orders', ['number' => strtoupper($order->id), 'payment_status' => 'pending']))
            ->assertOk()->assertSee($order->id);
        $this->get(route('admin.orders', ['payment_status' => 'paid']))->assertOk()->assertDontSee($order->id);
        $this->get(route('admin.orders.export'))->assertForbidden();

        $this->staff('finance');
        $this->get(route('admin.orders', ['to' => now()->timezone('Europe/Istanbul')->toDateString()]))
            ->assertOk()->assertSee($order->id);
        $csv = $this->get(route('admin.orders.export', ['method' => 'cash_on_delivery']))
            ->assertOk()->assertDownload('siparisler.csv')->streamedContent();
        $this->assertStringContainsString($order->id, $csv);
        $this->assertStringContainsString('200.00', $csv);
        $this->assertStringNotContainsString('teslimat@example.org', $csv);
        $this->assertDatabaseHas('audit_logs', ['event' => 'order.exported']);
    }

    public function test_coupon_reserves_use_until_cancellation_and_remains_in_order_snapshot(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $this->staff('marketing');
        $this->get(route('admin.coupons'))->assertOk();
        $this->post(route('admin.coupons.store'), [
            'code' => 'TEST10', 'kind' => 'percent', 'percent' => 10, 'enabled' => 1,
            'limit_total' => 1, 'minimum' => '100,00',
        ])->assertRedirect();
        $coupon = Coupon::query()->sole();
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('TEST10');
        $this->staff('read_only');
        $this->post(route('admin.coupons.store'), ['code' => 'YETKISIZ'])->assertForbidden();

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'test10'])->assertRedirect(route('cart.show'));
        $this->get(route('cart.show'))->assertOk()->assertSee('185,00 ₺');
        $quote = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($quote))->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame('TEST10', $order->coupon_code);
        $this->assertSame(1500, $order->discount_minor);
        $this->assertSame(18500, $order->total_minor);
        $this->assertSame(13500, $order->items()->sole()->refundMerchandise(1));
        $this->post(route('checkout.store'), $this->delivery($quote))->assertRedirect(route('checkout.receipt', $order));
        $this->assertDatabaseCount('orders', 1);

        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'TEST10'])->assertSessionHasErrors('coupon');
        $this->staff('orders');
        $this->put(route('admin.orders.transition', $order), ['action' => 'cancel'])->assertRedirect();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'TEST10'])->assertSessionHasNoErrors();

        $coupon->update(['enabled' => false]);
        $this->get(route('checkout.create'))->assertRedirect(route('cart.show'))->assertSessionHasErrors('coupon');
        $this->delete(route('cart.coupon.remove'))->assertRedirect(route('cart.show'));
        $this->assertSame(18500, $order->refresh()->total_minor);
    }

    public function test_coupon_scope_expiry_minimum_and_shipping_are_revalidated(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $buyer = User::factory()->create();
        $coupon = Coupon::query()->create([
            'code' => 'KARGO', 'kind' => 'shipping', 'value' => 0, 'minimum_minor' => 20000,
            'customer_id' => $buyer->id, 'enabled' => true, 'ends_at' => now()->addHour(),
        ]);
        $this->post(route('cart.add', $variant), ['quantity' => 2])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'KARGO'])->assertSessionHasErrors('coupon');
        $this->actingAs($buyer)->put(route('cart.update', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'KARGO'])->assertSessionHasErrors('coupon');
        $this->put(route('cart.update', $variant), ['quantity' => 2])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'KARGO'])->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('Ücretsiz');
        $key = $this->quoteKey();
        $coupon->update(['ends_at' => now()->subMinute()]);
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $variant->refresh()->stock);
    }

    public function test_admin_coupon_inclusions_exclusions_and_quantity_only_discount_eligible_lines(): void
    {
        $this->configureStore();
        $named = $this->variant();
        $parent = Category::query()->create(['name' => 'Giyim', 'slug' => 'giyim']);
        $child = Category::query()->create(['name' => 'Gömlek', 'slug' => 'gomlek', 'parent_id' => $parent->id]);
        $product = Product::query()->create(['name' => 'Gömlek', 'slug' => 'gomlek', 'category_id' => $child->id, 'status' => 'published']);
        $allowed = $product->variants()->create(['sku' => 'SHIRT-1', 'name' => 'Beyaz', 'price_minor' => 10001, 'stock' => 3]);
        $excluded = $product->variants()->create(['sku' => 'SHIRT-2', 'name' => 'Siyah', 'price_minor' => 12000, 'stock' => 3]);
        $neutral = $named->product->variants()->create(['sku' => 'NEUTRAL', 'name' => 'Mavi', 'price_minor' => 9000, 'stock' => 3]);

        $this->staff('marketing');
        $fields = [
            'code' => 'KAPSAM', 'kind' => 'percent', 'percent' => 10, 'enabled' => 1,
            'include_skus' => 'test-01', 'exclude_skus' => 'SHIRT-2',
            'include_categories' => [$parent->id], 'minimum_quantity' => 2, 'maximum' => '460,01',
        ];
        $this->post(route('admin.coupons.store'), ['include_skus' => 'UNKNOWN'] + $fields)->assertSessionHasErrors('include_skus');
        $this->post(route('admin.coupons.store'), ['exclude_categories' => [999999]] + $fields)->assertSessionHasErrors('exclude_categories.0');
        $this->post(route('admin.coupons.store'), ['minimum' => '470'] + $fields)->assertSessionHasErrors('maximum');
        $this->post(route('admin.coupons.store'), $fields)->assertSessionHasNoErrors();
        $coupon = Coupon::query()->sole();
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('Giyim / Gömlek')->assertSee('TEST-01');
        $named->update(['sku' => 'RENAMED']);

        $this->actingAs(User::factory()->create());
        foreach ([$excluded, $allowed, $neutral] as $variant) {
            $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        }
        $this->post(route('cart.coupon.apply'), ['code' => 'KAPSAM'])->assertSessionHasErrors('coupon');
        $this->post(route('cart.add', $named), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => 'KAPSAM'])->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('435,01 ₺');
        $key = $this->quoteKey();

        $this->put(route('cart.update', $neutral), ['quantity' => 2])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('coupon');
        $this->put(route('cart.update', $neutral), ['quantity' => 1])->assertRedirect();

        $rules = $coupon->product_rules;
        $coupon->update(['product_rules' => $rules + ['exclude_categories' => [$child->id]]]);
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 0);
        $coupon->update(['product_rules' => $rules, 'kind' => 'fixed', 'value' => 30000]);
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('orders', 0);

        $key = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $items = $order->items()->get()->keyBy('sku');
        $this->assertSame(25001, $order->discount_minor);
        $this->assertSame(21000, $order->total_minor);
        $this->assertSame(0, $items['SHIRT-2']->discount_minor);
        $this->assertSame(0, $items['NEUTRAL']->discount_minor);
        $this->assertSame(10001, $items['SHIRT-1']->discount_minor);
        $this->assertSame(15000, $items['RENAMED']->discount_minor);
        $this->assertSame(9000, $items['NEUTRAL']->refundMerchandise(1));
    }

    public function test_first_purchase_coupon_requires_an_account_and_becomes_available_after_cancellation(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $buyer = User::factory()->create();
        $fields = ['code' => 'ILKSIPARIS', 'kind' => 'percent', 'percent' => 10, 'enabled' => 1];

        $this->staff('marketing');
        $this->post(route('admin.coupons.store'), $fields + ['first_purchase_only' => 2])
            ->assertSessionHasErrors('first_purchase_only');
        $this->post(route('admin.coupons.store'), $fields + ['first_purchase_only' => 1])->assertSessionHasNoErrors();
        $coupon = Coupon::query()->sole();
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('Yalnızca ilk sipariş');
        $this->assertTrue($coupon->first_purchase_only);

        $this->app['auth']->forgetGuards();
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasErrors('coupon');

        $this->actingAs($buyer);
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $first = Order::query()->sole();
        $this->assertNull($first->coupon_id);
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasErrors('coupon');

        $this->staff('marketing');
        $this->put(route('admin.coupons.update', $coupon), $fields + ['first_purchase_only' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($coupon->refresh()->first_purchase_only);
        $this->actingAs($buyer)->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasNoErrors();
        $key = $this->quoteKey();

        $this->staff('marketing');
        $this->put(route('admin.coupons.update', $coupon), $fields + ['first_purchase_only' => 1])->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 1);

        $this->staff('orders');
        $this->put(route('admin.orders.transition', $first), ['action' => 'cancel'])->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame(1500, $order->discount_minor);

        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasErrors('coupon');
    }

    public function test_customer_group_membership_is_authorized_and_rechecked_during_checkout(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $buyer = User::factory()->create();
        $outsider = User::factory()->create();
        $staff = $this->staff('marketing');

        $this->get(route('admin.customer-groups'))->assertOk()->assertSee('Henüz müşteri grubu yok.');
        $this->post(route('admin.customer-groups.store'), ['name' => 'Atölye üyeleri'])->assertSessionHasNoErrors();
        $group = CustomerGroup::query()->sole();
        $this->put(route('admin.customer-groups.update', $group), ['name' => 'Atölye kulübü'])->assertSessionHasNoErrors();
        $addMember = route('admin.customer-groups.members.store', $group);
        $removeMember = route('admin.customer-groups.members.destroy', [$group, $buyer]);
        $this->post($addMember, ['email' => $staff->email])->assertSessionHasErrors('email');
        $this->post($addMember, ['email' => $buyer->email])->assertSessionHasNoErrors();
        $this->post($addMember, ['email' => $buyer->email])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('customer_group_members', 1);
        $this->get(route('admin.customer-groups.edit', $group))->assertOk()->assertSee($buyer->email)->assertDontSee($outsider->email);
        $this->assertDatabaseHas('audit_logs', ['event' => 'customer_group.member_added', 'user_id' => $staff->id]);

        $fields = ['code' => 'ATOLYE', 'kind' => 'percent', 'percent' => 10, 'enabled' => 1];
        $this->post(route('admin.coupons.store'), $fields + ['customer_group_id' => 99999])->assertSessionHasErrors('customer_group_id');
        $this->post(route('admin.coupons.store'), $fields + ['customer_group_id' => $group->id])->assertSessionHasNoErrors();
        $coupon = Coupon::query()->sole();
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('Atölye kulübü');

        $this->staff('catalog');
        $this->get(route('admin.customer-groups.edit', $group))->assertForbidden();
        $this->delete($removeMember)->assertForbidden();
        $this->actingAs($outsider);
        $this->post($addMember, ['email' => $outsider->email])->assertForbidden();
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasErrors('coupon');

        $this->actingAs($buyer);
        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasNoErrors();
        $quote = $this->quoteKey();
        $this->actingAs($staff)->withSession(['two_factor_proof' => RequireStaffTwoFactor::proof($staff)])->delete($removeMember)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['event' => 'customer_group.member_removed', 'user_id' => $staff->id]);
        $this->actingAs($buyer)->post(route('checkout.store'), $this->delivery($quote))->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($staff)->post($addMember, ['email' => $buyer->email])->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $this->assertSame(1500, Order::query()->sole()->discount_minor);
    }

    public function test_coupon_batch_exports_distinct_single_use_codes_and_replays_safely(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $template = Coupon::query()->create([
            'code' => 'TEMPLATE', 'kind' => 'percent', 'value' => 15, 'enabled' => true,
            'limit_total' => 6, 'minimum_minor' => 10000,
            'product_rules' => ['include_skus' => [$variant->id]],
        ]);
        $batchId = (string) Str::uuid();
        $makeBatch = route('admin.coupons.batches.store', $template);
        $export = route('admin.coupons.batches.export', $batchId);

        $this->staff('catalog');
        $this->post($makeBatch, ['operation_id' => $batchId, 'quantity' => 3])->assertForbidden();
        $this->staff('marketing');
        $this->get(route('admin.coupons.edit', $template))->assertOk()->assertSee('Toplu kupon üret');
        $this->post($makeBatch, ['operation_id' => $batchId, 'quantity' => 101])->assertSessionHasErrors('quantity');
        $payload = ['operation_id' => $batchId, 'quantity' => 3];
        $this->post($makeBatch, $payload)->assertRedirect(route('admin.coupons.batches'))->assertSessionHasNoErrors();
        $this->post($makeBatch, $payload)->assertSessionHasNoErrors();
        $this->post($makeBatch, ['quantity' => 4] + $payload)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('coupon_batches', 1);
        $this->assertDatabaseCount('coupons', 4);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'coupon_batch.created')->count());
        $this->assertSame(6, $template->refresh()->limit_total);

        $batch = CouponBatch::query()->sole();
        $codes = $batch->coupons()->orderBy('id')->get();
        foreach ($codes as $generated) {
            $this->assertMatchesRegularExpression('/^K[A-F0-9]{24}$/D', $generated->code);
            $this->assertSame(1, $generated->limit_total);
            $this->assertSame($template->product_rules, $generated->product_rules);
        }
        $this->assertCount(3, $codes->pluck('code')->unique());
        $first = $codes->firstOrFail();
        $this->put(route('admin.coupons.update', $first), [
            'code' => $first->code, 'kind' => 'percent', 'percent' => 15, 'enabled' => 1, 'limit_total' => 2,
        ])->assertSessionHasErrors('code');
        $this->assertSame(1, $first->refresh()->limit_total);

        $this->get(route('admin.coupons.batches'))->assertOk()->assertSee('3 kod');
        $this->withSession(['auth.password_confirmed_at' => 0])->get($export)->assertRedirect(route('password.confirm'));
        $csv = $this->withSession(['auth.password_confirmed_at' => time()])->get($export)
            ->assertOk()->assertDownload('kuponlar-'.$batchId.'.csv')->streamedContent();
        $this->assertSame(['"Kupon kodu"', ...$codes->pluck('code')->all()], explode("\n", trim($csv)));
        $this->assertDatabaseHas('audit_logs', ['event' => 'coupon_batch.exported']);
        $this->staff('catalog');
        $this->get($export)->assertForbidden();

        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $first->code])->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $this->assertSame(2250, Order::query()->sole()->discount_minor);
        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $first->code])->assertSessionHasErrors('coupon');
        $this->post(route('cart.coupon.apply'), ['code' => $codes[1]->code])->assertSessionHasNoErrors();
    }

    public function test_admin_filters_and_stops_selected_coupons_without_changing_orders(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $used = Coupon::query()->create(['code' => 'USED10', 'kind' => 'percent', 'value' => 10, 'enabled' => true]);
        $pending = Coupon::query()->create(['code' => 'PENDING5', 'kind' => 'fixed', 'value' => 500, 'enabled' => true]);
        $untouched = Coupon::query()->create(['code' => 'SHIPPING', 'kind' => 'shipping', 'value' => 0, 'enabled' => true]);
        Coupon::query()->create(['code' => 'DISABLED10', 'kind' => 'percent', 'value' => 10, 'enabled' => false]);

        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $used->code])->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $order = Order::query()->sole();

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $pending->code])->assertSessionHasNoErrors();
        $quote = $this->quoteKey();

        $review = route('admin.coupons.stop.review');
        $stop = route('admin.coupons.stop.selected');
        $selected = ['coupons' => [$used->id, $pending->id]];
        $this->staff('catalog');
        $this->post($review, $selected)->assertForbidden();
        $this->put($stop, ['confirmed' => 1, 'token' => (string) Str::uuid()])->assertForbidden();

        $this->staff('marketing');
        $this->get(route('admin.coupons', ['kind' => 'percent', 'status' => 'enabled']))
            ->assertOk()->assertSee($used->code)->assertDontSee('DISABLED10')->assertDontSee($pending->code);
        $this->get(route('admin.coupons', ['code' => 'disabled10', 'status' => 'disabled']))
            ->assertOk()->assertSee('DISABLED10')->assertDontSee($untouched->code);
        $this->post($review, ['coupons' => [$used->id, 999999]])->assertSessionHasErrors('coupons');
        $this->post($review, $selected)->assertOk()->assertSee($used->code)->assertSee($pending->code)->assertDontSee($untouched->code);
        $this->assertTrue($used->refresh()->enabled);
        $this->assertTrue($pending->refresh()->enabled);
        $payload = ['token' => session('coupon_stop_preview.token'), 'confirmed' => 1];
        $this->put($stop, ['token' => $payload['token']])->assertSessionHasErrors('confirmed');
        $this->put($stop, ['token' => (string) Str::uuid()] + $payload)->assertSessionHasErrors('coupons');
        $this->put($stop, $payload)->assertRedirect(route('admin.coupons'))->assertSessionHas('notice', '2 kupon durduruldu.');
        $this->put($stop, $payload)->assertSessionHasErrors('coupons');

        $this->assertFalse($used->refresh()->enabled);
        $this->assertFalse($pending->refresh()->enabled);
        $this->assertTrue($untouched->refresh()->enabled);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'coupons.stopped')->count());
        $this->assertSame(1500, $order->refresh()->discount_minor);
        $this->assertSame('USED10', $order->coupon_code);
        $this->actingAs($buyer)->post(route('checkout.store'), $this->delivery($quote))->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_combined_coupons_apply_in_order_and_record_each_use(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $this->staff('marketing');
        $this->post(route('admin.coupons.store'), [
            'code' => 'STACK10', 'kind' => 'percent', 'percent' => 10, 'enabled' => 1, 'combinable' => 1,
        ])->assertSessionHasNoErrors();
        $percent = Coupon::query()->sole();
        $this->assertTrue($percent->combinable);
        $fixed = Coupon::query()->create(['code' => 'STACK5', 'kind' => 'fixed', 'value' => 500, 'enabled' => true, 'combinable' => true, 'limit_total' => 1]);
        $shipping = Coupon::query()->create(['code' => 'STACKSHIP', 'kind' => 'shipping', 'value' => 0, 'enabled' => true, 'combinable' => true, 'limit_total' => 1]);
        $secondShipping = Coupon::query()->create(['code' => 'SHIP2', 'kind' => 'shipping', 'value' => 0, 'enabled' => true, 'combinable' => true]);
        $exclusive = Coupon::query()->create(['code' => 'EXCLUSIVE', 'kind' => 'percent', 'value' => 25, 'enabled' => true]);

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        foreach ([$percent, $fixed, $shipping] as $coupon) {
            $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasNoErrors();
        }
        foreach ([$secondShipping, $exclusive] as $coupon) {
            $this->post(route('cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHasErrors('coupon');
        }
        $this->post(route('cart.coupon.apply'), ['code' => $fixed->code])->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('130,00 ₺')->assertSee('STACKSHIP');
        $key = $this->quoteKey();

        $this->delete(route('cart.coupon.remove'), ['coupon_id' => $percent->id])->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('145,00 ₺')->assertDontSee('STACK10');
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasErrors('checkout');
        $this->post(route('cart.coupon.apply'), ['code' => $percent->code])->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('130,50 ₺');

        $key = $this->quoteKey();
        $this->post(route('checkout.store'), $this->delivery($key))->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame(13050, $order->total_minor);
        $this->assertSame(1950, $order->discount_minor);
        $this->assertSame(13050, $order->items()->sole()->refundMerchandise(1));
        $this->assertDatabaseCount('order_coupons', 3);
        $this->assertDatabaseHas('order_coupons', ['order_id' => $order->id, 'coupon_id' => $shipping->id, 'shipping_discount' => 5000]);
        $this->assertDatabaseHas('order_coupons', ['order_id' => $order->id, 'coupon_id' => $percent->id, 'product_discount' => 1450]);
        $this->get(route('checkout.receipt', $order))->assertOk()->assertSee('STACK10')->assertSee('STACKSHIP');
        $this->post(route('checkout.store'), $this->delivery($key))->assertRedirect(route('checkout.receipt', $order));
        $this->assertDatabaseCount('order_coupons', 3);
        $this->staff('marketing');
        $this->get(route('admin.coupons.edit', $shipping))->assertOk()->assertSee($order->id)->assertSee('50,00 ₺');

        $other = User::factory()->create();
        $this->actingAs($other)->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('cart.coupon.apply'), ['code' => $fixed->code])->assertSessionHasErrors('coupon');
        $this->post(route('cart.coupon.apply'), ['code' => $shipping->code])->assertSessionHasErrors('coupon');
        $this->staff('orders');
        $this->put(route('admin.orders.transition', $order), ['action' => 'cancel'])->assertSessionHasNoErrors();
        $this->actingAs($other)->post(route('cart.coupon.apply'), ['code' => $fixed->code])->assertSessionHasNoErrors();
        $this->post(route('cart.coupon.apply'), ['code' => $shipping->code])->assertSessionHasNoErrors();
    }

    public function test_gift_card_ledger_tracks_partial_spending_and_idempotent_cancellation(): void
    {
        $this->configureStore();
        $variant = $this->variant();
        $staff = $this->staff('finance');
        $ledger = app(GiftCardLedger::class);
        ['card' => $card, 'code' => $code] = $ledger->issue($staff, 10000, now()->addHour());
        $this->assertMatchesRegularExpression('/^HC-[A-F0-9]{48}$/D', $code);
        $this->assertSame($card->id, $ledger->findByCode(strtolower($code))?->id);
        $this->assertNull($ledger->findByCode('INVALID'));
        $this->assertStringNotContainsString($code, $card->toJson());
        $this->assertDatabaseHas('gift_card_movements', ['kind' => 'issued', 'delta_minor' => 10000, 'actor_id' => $staff->id]);

        $this->actingAs(User::factory()->create())->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $first = Order::query()->sole();
        $ledger->spend($card, $first, 6000);
        $ledger->spend($card, $first, 6000);
        $this->assertSame(4000, $card->refresh()->balance_minor);
        $ledger->releaseCancelled($first);
        $this->assertSame(4000, $card->refresh()->balance_minor);

        $this->post(route('cart.add', $variant), ['quantity' => 1])->assertRedirect();
        $this->post(route('checkout.store'), $this->delivery($this->quoteKey()))->assertSessionHasNoErrors();
        $second = Order::query()->whereKeyNot($first->id)->sole();
        try {
            $ledger->spend($card, $second, 4001);
            $this->fail('Gift card overspending should be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('gift_card', $error->errors());
        }
        $this->assertDatabaseCount('gift_card_movements', 2);

        $this->staff('orders');
        $this->put(route('admin.orders.transition', $first), ['action' => 'cancel'])->assertSessionHasNoErrors();
        $this->assertSame(10000, $card->refresh()->balance_minor);
        $ledger->releaseCancelled($first);
        $this->assertSame(10000, $card->refresh()->balance_minor);
        $this->assertDatabaseHas('gift_card_movements', ['kind' => 'released', 'delta_minor' => 6000, 'order_id' => $first->id]);
        $this->assertDatabaseCount('gift_card_movements', 3);

        $this->travel(2)->hours();
        $this->assertSame(0, $ledger->available($card->refresh()));
        $this->expectException(ValidationException::class);
        $ledger->spend($card, $second, 1);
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

    private function staff(string $role): User
    {
        $user = User::factory()->create([
            'role' => $role, 'two_factor_secret' => encrypt('test-only'), 'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user)->withSession([
            'two_factor_proof' => RequireStaffTwoFactor::proof($user), 'auth.password_confirmed_at' => time(),
        ]);

        return $user;
    }
}
