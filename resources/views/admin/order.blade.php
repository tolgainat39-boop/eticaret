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
        @if ($order->canShip() || $order->shipping_status === 'shipped')
            <form method="post" action="{{ route('admin.orders.transition', $order) }}" class="mt-5 flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                @if ($order->canShip())
                    <x-field name="tracking_number" label="Kargo takip numarası" maxlength="80" required />
                    <button class="store-pill rounded-lg px-4 py-2 font-semibold" name="action" value="ship">Kargoya verildi olarak kaydet</button>
                @else
                    <button class="store-pill rounded-lg px-4 py-2 font-semibold" name="action" value="deliver">Teslim edildi olarak kaydet</button>
                @endif
            </form>
        @endif
        @if ($order->canCancel())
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
        @if ($order->canCollect())
            <form method="post" action="{{ route('admin.orders.transition', $order) }}" class="mt-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="action" value="collect">
                @if ($order->payment_method === 'bank_transfer')
                    @if ($account = $order->payment_details)
                        <p class="mb-2 text-sm font-semibold">{{ $account['bank'] }} · IBAN sonu {{ substr($account['iban'], -4) }}</p>
                    @endif
                    <p class="mb-3 text-sm">Banka hareketini kontrol edin. Açıklama olarak sipariş numarası kullanılmalıdır.</p>
                    <div class="mb-3 grid gap-3 sm:grid-cols-2">
                        <x-field name="received_amount" label="Bankada görülen tutar (₺)" inputmode="decimal" required />
                        <x-field name="payment_reference" label="Banka işlem numarası" maxlength="100" required />
                    </div>
                @endif
                <x-submit>Tahsilatı kaydet</x-submit>
            </form>
        @endif
    @endcan
    @if ($order->items->contains(fn ($item) => $item->returns->isNotEmpty()))
        <section class="mt-7 space-y-4">
            <h2 class="text-2xl font-extrabold tracking-tight">İade işlemleri</h2>
            @foreach ($order->items as $item)
                @foreach ($item->returns as $return)
                    <article class="store-card space-y-3 rounded-2xl border bg-white p-5">
                        <h3 class="font-semibold">{{ $return->quantity }} × {{ $item->name }} · {{ $return::STATUSES[$return->status] }}</h3>
                        @can('fulfil-orders')
                            <p class="text-sm">{{ $return->reason }}</p>
                            @if ($return->status === 'requested')
                                <div class="flex flex-wrap items-end gap-3">
                                    <form method="post" action="{{ route('admin.returns.receive', [$order, $return]) }}" class="flex flex-wrap items-end gap-3">
                                        @csrf
                                        <label class="grid gap-1 text-sm font-semibold" for="restock-{{ $return->id }}">Stoka eklenecek sağlam ürün adedi
                                            <input id="restock-{{ $return->id }}" name="restock" type="number" min="0" max="{{ $return->quantity }}" value="0" class="store-quantity" required>
                                        </label>
                                        <x-submit>Ürünleri teslim al</x-submit>
                                    </form>
                                    <details>
                                        <summary class="cursor-pointer text-sm text-red-900">Talebi reddet</summary>
                                        <form method="post" action="{{ route('admin.returns.reject', [$order, $return]) }}" class="pt-2">
                                            @csrf
                                            <x-submit>Reddi onayla</x-submit>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        @endcan
                        @can('collect-orders')
                            @if ($return->status === 'received')
                                <form method="post" action="{{ route('admin.returns.refund', [$order, $return]) }}" class="grid gap-3">
                                    @csrf
                                    <p class="text-sm">İade tutarını müşteriye ödedikten sonra banka veya kasa işlem numarasıyla kaydedin.</p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <x-field name="refund_amount" label="Ödenen iade tutarı (₺)" :value="\App\Domain\Catalog\Money::decimal($return->quantity * $item->unit_price_minor)" inputmode="decimal" required />
                                        <x-field name="refund_reference" label="İade işlem numarası" maxlength="100" required />
                                    </div>
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="refund_confirmed" value="1" required> Bu iade ödemesini yaptım.</label>
                                    <x-submit>İade ödemesini kaydet</x-submit>
                                </form>
                            @elseif ($return->status === 'refunded')
                                <p class="text-sm">İade edilen {{ \App\Domain\Catalog\Money::formatTry($return->refund_minor) }}</p>
                            @endif
                        @endcan
                    </article>
                @endforeach
            @endforeach
        </section>
    @endif
</x-layout>
