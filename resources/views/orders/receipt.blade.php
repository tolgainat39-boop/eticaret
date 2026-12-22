<x-layout title="Sipariş durumu">
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Sipariş durumu</h1>
    <x-order-summary :order="$order" />
    @if ($order->payment_method === 'bank_transfer' && $order->canCollect() && ($account = $order->payment_details))
        <section class="store-card mt-6 rounded-2xl border bg-white p-5">
            <h2 class="mb-3 text-xl font-bold">Havale talimatları</h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold">Banka</dt><dd>{{ $account['bank'] }}</dd></div>
                <div><dt class="font-semibold">Alıcı</dt><dd>{{ $account['beneficiary'] }}</dd></div>
                <div><dt class="font-semibold">IBAN</dt><dd class="break-all select-all">{{ $account['iban'] }}</dd></div>
                <div><dt class="font-semibold">Gönderilecek tutar</dt><dd>{{ \App\Domain\Catalog\Money::formatTry($order->total_minor) }}</dd></div>
                <div><dt class="font-semibold">Havale açıklaması</dt><dd class="break-all select-all">{{ $order->id }}</dd></div>
                <div><dt class="font-semibold">Son ödeme zamanı</dt><dd>{{ $order->payment_expires_at->setTimezone('Europe/Istanbul')->format('d.m.Y H:i') }} TSİ</dd></div>
            </dl>
            <p class="mt-4 text-sm">Ödeme banka hareketinden teyit edildikten sonra sipariş kargoya hazırlanır.</p>
        </section>
    @elseif ($order->payment_method === 'bank_transfer' && $order->payment_status === 'pending')
        <p class="mt-4">Son ödeme zamanı geçti. Bu siparişe havale yapmayın.</p>
    @endif
    @if ($order->canRequestReturn() || $order->items->contains(fn ($item) => $item->returns->isNotEmpty()))
        <section class="mt-7 space-y-4" aria-labelledby="customer-returns">
            <h2 id="customer-returns" class="text-2xl font-extrabold tracking-tight">İade talepleri</h2>
            @foreach ($order->items as $item)
                @if ($item->returns->isNotEmpty() || ($order->canRequestReturn() && $item->returnableQuantity() > 0))
                    <article class="store-card rounded-2xl border bg-white p-5">
                        <h3 class="font-semibold">{{ $item->name }} · {{ $item->option_name }}</h3>
                        @foreach ($item->returns as $return)
                            <p class="mt-2 text-sm">{{ $return->quantity }} adet · {{ $return::STATUSES[$return->status] }}
                                @if ($return->refund_minor !== null) · {{ \App\Domain\Catalog\Money::formatTry($return->refund_minor) }} @endif
                            </p>
                        @endforeach
                        @if ($order->canRequestReturn() && $item->returnableQuantity() > 0)
                            <details class="mt-3">
                                <summary class="store-ink w-fit cursor-pointer font-semibold">İade talebi aç</summary>
                                <form method="post" action="{{ route('checkout.return', $order) }}" class="mt-3 grid gap-3 sm:grid-cols-[7rem_1fr]">
                                    @csrf
                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                    <label class="grid gap-1 text-sm font-semibold" for="return-quantity-{{ $item->id }}">Adet
                                        <input type="number" id="return-quantity-{{ $item->id }}" name="quantity" min="1" max="{{ $item->returnableQuantity() }}" value="1" class="store-quantity" required>
                                    </label>
                                    <label class="grid gap-1 text-sm font-semibold" for="return-reason-{{ $item->id }}">İade nedeni
                                        <input id="return-reason-{{ $item->id }}" name="reason" maxlength="500" class="rounded-lg border border-stone-300 px-3 py-2" required>
                                    </label>
                                    <x-submit>Talebi gönder</x-submit>
                                </form>
                            </details>
                        @endif
                    </article>
                @endif
            @endforeach
        </section>
    @endif
</x-layout>
