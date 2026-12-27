@props(['order'])
<dl class="store-card mb-6 grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
    <div><dt class="font-semibold">Sipariş</dt><dd class="break-all">{{ $order->id }}</dd></div>
    <div><dt class="font-semibold">Durum</dt><dd>{{ $order::STATUSES[$order->status] }}</dd></div>
    <div><dt class="font-semibold">{{ $order->paymentLabel() }}</dt><dd>{{ $order::PAYMENTS[$order->payment_status] }}</dd></div>
    <div><dt class="font-semibold">Kargo</dt><dd>{{ $order::SHIPPING[$order->shipping_status] }} @if ($order->tracking_number) · {{ $order->tracking_number }} @endif</dd></div>
</dl>
<ul class="store-card divide-y divide-stone-200 rounded-2xl border bg-white">
    @foreach ($order->items as $item)
        <li class="flex justify-between gap-3 p-4"><span>{{ $item->quantity }} × {{ $item->name }} · {{ $item->option_name }}</span>{{ \App\Domain\Catalog\Money::formatTry($item->quantity * $item->unit_price_minor) }}</li>
    @endforeach
    @if ($order->coupon_code)
        <li class="flex justify-between gap-3 p-4"><span class="break-all">Kuponlar: {{ $order->couponCodes()->implode(', ') }}</span>
            @if ($order->discount_minor > 0)<span>−{{ \App\Domain\Catalog\Money::formatTry($order->discount_minor) }}</span>@endif</li>
    @endif
    <li class="flex justify-between gap-3 p-4">Kargo {{ \App\Domain\Catalog\Money::formatTry($order->shipping_minor) }}</li>
    <li class="flex justify-between gap-3 p-4 font-bold">Toplam {{ \App\Domain\Catalog\Money::formatTry($order->total_minor) }}</li>
</ul>
