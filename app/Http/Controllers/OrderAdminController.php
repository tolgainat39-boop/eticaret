<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Money;
use App\Domain\Catalog\Variant;
use App\Domain\Orders\Order;
use App\Domain\Store\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.orders', ['orders' => Order::query()->latest('id')->paginate(20)]);
    }

    public function show(Order $order): View
    {
        return view('admin.order', ['order' => $order->load('items')]);
    }

    public function settings(): View
    {
        return view('admin.checkout-settings', ['store' => StoreSettings::current()]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'cash_on_delivery_enabled' => ['required', 'boolean'],
            'shipping_fee' => ['required', 'string', 'regex:/^\d{1,8}(?:[,.]\d{1,2})?$/D'],
            'free_shipping' => ['nullable', 'string', 'regex:/^\d{1,8}(?:[,.]\d{1,2})?$/D'],
        ]);

        DB::transaction(function () use ($fields, $request) {
            $store = StoreSettings::query()->lockForUpdate()->findOrFail(1);
            if ((bool) $fields['cash_on_delivery_enabled'] && ! $store->hasCheckoutPolicies()) {
                throw ValidationException::withMessages(['cash_on_delivery_enabled' => 'Önce firma unvanı, adres, e-posta ve dört mağaza koşulunu yayınlayın.']);
            }

            $store->forceFill([
                'cash_on_delivery_enabled' => (bool) $fields['cash_on_delivery_enabled'],
                'shipping_fee_minor' => Money::fromDecimal($fields['shipping_fee']),
                'free_shipping_minor' => isset($fields['free_shipping']) ? Money::fromDecimal($fields['free_shipping']) : null,
            ]);

            if ($store->isDirty()) {
                $store->saveOrFail();
                $this->audit($request, 'checkout.settings.updated', []);
            }
        });

        return to_route('admin.checkout')->with('notice', 'Sipariş ayarları kaydedildi.');
    }

    public function transition(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['ship', 'deliver', 'collect', 'cancel'])],
            'tracking_number' => ['required_if:action,ship', 'nullable', 'string', 'max:80'],
        ]);
        Gate::authorize($data['action'] === 'collect' ? 'collect-orders' : 'fulfil-orders');

        DB::transaction(function () use ($order, $data, $request) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $action = $data['action'];
            $changes = match ($action) {
                'ship' => $order->status === 'received' && $order->shipping_status === 'pending'
                    ? ['shipping_status' => 'shipped', 'tracking_number' => $data['tracking_number']] : [],
                'deliver' => $order->shipping_status === 'shipped'
                    ? ['shipping_status' => 'delivered', 'status' => 'fulfilled'] : [],
                'collect' => $order->shipping_status === 'delivered' && $order->payment_status === 'pending'
                    ? ['payment_status' => 'paid'] : [],
                'cancel' => $order->status === 'received' && $order->shipping_status === 'pending' && $order->payment_status === 'pending'
                    ? ['status' => 'cancelled', 'payment_status' => 'cancelled', 'shipping_status' => 'cancelled'] : [],
                default => [],
            };

            if ($changes === []) {
                throw ValidationException::withMessages(['action' => 'Siparişin güncel durumu bu işleme izin vermiyor.']);
            }

            if ($action === 'cancel') {
                foreach ($order->items()->orderBy('variant_id')->get() as $item) {
                    $variant = Variant::query()->lockForUpdate()->findOrFail($item->variant_id);
                    $previous = $variant->stock;
                    $variant->stock += $item->quantity;
                    $variant->saveOrFail();
                    DB::table('stock_movements')->insert([
                        'variant_id' => $variant->id, 'user_id' => $request->user()?->getAuthIdentifier(),
                        'previous_stock' => $previous, 'new_stock' => $variant->stock, 'created_at' => now(),
                    ]);
                }
            }

            $order->forceFill($changes)->saveOrFail();
            $this->audit($request, 'order.'.$action, ['order_id' => $order->id]);
        }, 3);

        return to_route('admin.orders.show', $order)->with('notice', 'Sipariş durumu güncellendi.');
    }

    /** @param array<string, string> $context */
    private function audit(Request $request, string $event, array $context): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
