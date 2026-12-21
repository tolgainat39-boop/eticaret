<x-layout title="Sipariş ayrıntısı">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Sipariş ayrıntısı</h1>
    <x-order-summary :order="$order" />
    @can('fulfil-orders')
        <section class="store-card mt-5 space-y-3 rounded-2xl border bg-white p-5">
            <h2 class="text-xl font-bold">Teslimat ve fatura</h2>
            <p>{{ $order->delivery['name'] }} · {{ $order->delivery['email'] }} · {{ $order->delivery['phone'] }}</p>
            <p class="whitespace-pre-line">{{ $order->delivery['address'] }}<br>{{ $order->delivery['district'] }} / {{ $order->delivery['city'] }}</p>
            @if (!empty($order->delivery['billing_address']))
                <p class="whitespace-pre-line">Fatura adresi {{ $order->delivery['billing_address'] }}</p>
            @endif
        </section>
        @if (in_array($order->shipping_status, ['pending', 'shipped'], true))
            <form method="post" action="{{ route('admin.orders.transition', $order) }}" class="mt-5 flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                @if ($order->shipping_status === 'pending')
                    <x-field name="tracking_number" label="Kargo takip numarası" maxlength="80" required />
                    <button class="store-pill rounded-lg px-4 py-2 font-semibold" name="action" value="ship">Kargoya verildi olarak kaydet</button>
                @else
                    <button class="store-pill rounded-lg px-4 py-2 font-semibold" name="action" value="deliver">Teslim edildi olarak kaydet</button>
                @endif
            </form>
        @endif
        @if ($order->shipping_status === 'pending')
            <details class="mt-5">
                <summary class="w-fit cursor-pointer text-sm font-semibold text-red-900">Siparişi iptal et</summary>
                <form method="post" action="{{ route('admin.orders.transition', $order) }}" class="mt-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="cancel">
                    <x-submit>İptali onayla ve stokları geri ekle</x-submit>
                </form>
            </details>
        @endif
    @endcan
    @can('collect-orders')
        @if ($order->shipping_status === 'delivered' && $order->payment_status === 'pending')
            <form method="post" action="{{ route('admin.orders.transition', $order) }}" class="mt-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="action" value="collect">
                <x-submit>Tahsilatı kaydet</x-submit>
            </form>
        @endif
    @endcan
</x-layout>
