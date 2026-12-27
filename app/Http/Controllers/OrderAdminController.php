<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Money;
use App\Domain\GiftCards\GiftCardLedger;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderSearch;
use App\Domain\Orders\PaymentMethod;
use App\Domain\Orders\ReleaseOrderStock;
use App\Domain\Orders\TurkishIban;
use App\Domain\Store\StoreSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderAdminController extends Controller
{
    public function index(Request $request, OrderSearch $search): View
    {
        $filters = $search->filters($request);

        return view('admin.orders', [
            'orders' => $search->query($filters)->latest('id')->paginate(20)->appends($filters),
            'filters' => $filters,
        ]);
    }

    public function export(Request $request, OrderSearch $search): StreamedResponse
    {
        $filters = $search->filters($request);
        $query = $search->query($filters)->select([
            'id', 'status', 'shipping_status', 'payment_status', 'payment_method',
            'created_at', 'subtotal_minor', 'discount_minor', 'shipping_minor', 'total_minor', 'currency',
        ]);

        $this->audit($request, 'order.exported', []);

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Sipariş', 'Tarih (TSİ)', 'Sipariş durumu', 'Ödeme yöntemi', 'Ödeme durumu', 'Kargo durumu', 'Ürünler', 'İndirim', 'Kargo', 'Toplam', 'Para birimi'], ';', '"', '');
            foreach ($query->lazyByIdDesc(200) as $order) {
                fputcsv($stream, [
                    $order->id, $order->created_at?->setTimezone('Europe/Istanbul')->format('Y-m-d H:i:s'),
                    Order::STATUSES[$order->status], $order->paymentLabel(), Order::PAYMENTS[$order->payment_status],
                    Order::SHIPPING[$order->shipping_status], Money::decimal($order->subtotal_minor), Money::decimal($order->discount_minor),
                    Money::decimal($order->shipping_minor), Money::decimal($order->total_minor), $order->currency,
                ], ';', '"', '');
            }
            fclose($stream);
        }, 'siparisler.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function show(Order $order): View
    {
        return view('admin.order', ['order' => $order->load('items.returns')]);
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

    public function bankSettings(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'bank_transfer_enabled' => ['required', 'boolean'],
            'bank_name' => ['required_with:iban', 'nullable', 'string', 'max:120'],
            'beneficiary' => ['required_with:iban', 'nullable', 'string', 'max:150'],
            'iban' => ['required_with:bank_name,beneficiary', 'nullable', 'string', 'max:40'],
            'confirmed_account' => ['nullable', 'accepted'],
        ]);
        $replacement = null;
        if (isset($fields['iban'])) {
            $iban = TurkishIban::normalize($fields['iban']);
            if (! TurkishIban::valid($iban)) {
                throw ValidationException::withMessages(['iban' => 'Geçerli bir Türkiye IBAN’ı girin.']);
            }
            if (! isset($fields['confirmed_account'])) {
                throw ValidationException::withMessages(['confirmed_account' => 'Hesap unvanını ve IBAN’ı banka kaydıyla karşılaştırıp doğrulayın.']);
            }

            $replacement = ['bank' => $fields['bank_name'], 'beneficiary' => $fields['beneficiary'], 'iban' => $iban];
        }

        DB::transaction(function () use ($fields, $replacement, $request) {
            $store = StoreSettings::query()->lockForUpdate()->findOrFail(1);
            $existing = $store->bank_account;
            $enabled = (bool) $fields['bank_transfer_enabled'];
            if ($enabled && (($replacement === null && $existing === null) || ! $store->hasCheckoutPolicies())) {
                throw ValidationException::withMessages(['bank_transfer_enabled' => 'Önce doğrulanmış ticari hesabı ve mağaza koşullarını kaydedin.']);
            }
            if (($replacement !== null && $replacement !== $existing) || $enabled !== $store->bank_transfer_enabled) {
                $store->forceFill(['bank_account' => $replacement ?? $existing, 'bank_transfer_enabled' => $enabled])->saveOrFail();
                $this->audit($request, 'checkout.bank_transfer.updated', [
                    'enabled' => $enabled ? '1' : '0',
                    'last_four' => substr(($replacement ?? $existing)['iban'] ?? '', -4),
                ]);
            }
        });

        return to_route('admin.checkout')->with('notice', 'Havale ayarları kaydedildi. Önceki siparişlerin ödeme bilgileri korunur.');
    }

    public function transition(Request $request, Order $order, ReleaseOrderStock $stock, GiftCardLedger $giftCards): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['ship', 'deliver', 'collect', 'cancel'])],
            'tracking_number' => ['required_if:action,ship', 'nullable', 'string', 'max:80'],
            'received_amount' => ['nullable', 'string', 'regex:/^\d{1,14}(?:[,.]\d{1,2})?$/D'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);
        Gate::authorize($data['action'] === 'collect' ? 'collect-orders' : 'fulfil-orders');

        try {
            DB::transaction(function () use ($order, $data, $request, $stock, $giftCards) {
                $order = Order::query()->lockForUpdate()->findOrFail($order->id);
                $action = $data['action'];
                $changes = match ($action) {
                    'ship' => $order->canShip()
                        ? ['shipping_status' => 'shipped', 'tracking_number' => $data['tracking_number']] : [],
                    'deliver' => $order->shipping_status === 'shipped'
                        ? ['shipping_status' => 'delivered', 'status' => 'fulfilled'] : [],
                    'collect' => $order->canCollect() ? $this->collection($order, $data) : [],
                    'cancel' => $order->canCancel()
                        ? ['status' => 'cancelled', 'payment_status' => 'cancelled', 'shipping_status' => 'cancelled'] : [],
                    default => [],
                };

                if ($changes === []) {
                    throw ValidationException::withMessages(['action' => 'Siparişin güncel durumu bu işleme izin vermiyor.']);
                }

                if ($action === 'cancel') {
                    $stock->execute($order, $request->user()?->id);
                }

                $order->forceFill($changes)->saveOrFail();
                if ($action === 'cancel') {
                    $giftCards->releaseCancelled($order);
                }
                $this->audit($request, 'order.'.$action, ['order_id' => $order->id]);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (Order::query()->where('payment_reference', $data['payment_reference'] ?? null)->whereNotNull('payment_reference')->exists()) {
                throw ValidationException::withMessages(['payment_reference' => 'Banka işlem numarası başka bir siparişte kullanılmış.']);
            }
            throw $exception;
        }

        return to_route('admin.orders.show', $order)->with('notice', 'Sipariş durumu güncellendi.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function collection(Order $order, array $data): array
    {
        $changes = ['payment_status' => 'paid', 'paid_at' => now()];
        if ($order->payment_method !== PaymentMethod::BankTransfer->value) {
            return $changes;
        }

        if (! isset($data['received_amount']) || Money::fromDecimal($data['received_amount']) !== $order->total_minor) {
            throw ValidationException::withMessages(['received_amount' => 'Banka hareketindeki tutar, sipariş toplamıyla aynı olmalıdır.']);
        }
        if (! filled($data['payment_reference'] ?? null)) {
            throw ValidationException::withMessages(['payment_reference' => 'Banka hareketindeki işlem numarasını girin.']);
        }

        return $changes + ['payment_reference' => $data['payment_reference']];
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
