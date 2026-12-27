<x-layout title="Sepet" :store="$store">
    <div class="store-section-title">
        <h1 class="text-4xl font-extrabold tracking-[-0.04em] sm:text-5xl">Sepet</h1>
        <a class="store-header-link" href="{{ route('catalog.index') }}"><span aria-hidden="true">←</span> Alışverişe dön</a>
    </div>
    @if ($lines)
        <div class="grid gap-5 lg:grid-cols-[1fr_22rem] lg:items-start">
            <ul class="store-card divide-y divide-stone-200 overflow-hidden rounded-[1.5rem] border bg-white">
                @foreach ($lines as $line)
                    @php($item = $line['item'])
                    @php($product = $item->variant->product)
                    <li class="grid grid-cols-[4.5rem_minmax(0,1fr)] gap-3 p-4 sm:grid-cols-[7rem_minmax(0,1fr)] sm:gap-5 sm:p-5">
                        <div class="store-media aspect-square overflow-hidden rounded-xl">
                            @if ($product->coverImage && $product->status === 'published')
                                <img class="h-full w-full object-cover" src="{{ $product->coverImage->url($product->slug) }}" alt="{{ $product->coverImage->alt }}" loading="lazy">
                            @else
                                <div class="store-media-empty h-full" aria-hidden="true"><span></span></div>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                <div>
                                    <h2 class="text-lg font-bold tracking-tight [overflow-wrap:anywhere]">
                                        @if ($product->status === 'published')
                                            <a class="hover:underline" href="{{ route('catalog.show', ['slug' => $product->slug, 'varyasyon' => $item->variant_id]) }}">{{ $product->name }}</a>
                                        @else
                                            {{ $product->name }}
                                        @endif
                                    </h2>
                                    <p class="text-sm text-stone-600 [overflow-wrap:anywhere]">{{ $item->variant->name }} · {{ $item->variant->sku }}</p>
                                </div>
                                @if ($line['available'])
                                    <p class="font-extrabold">{{ \App\Domain\Catalog\Money::formatTry($line['subtotal']) }}</p>
                                @endif
                            </div>
                            @unless ($line['available'])
                                <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-900">Bu miktar artık mevcut değil. Uygun adedi girin veya ürünü çıkarın.</p>
                            @endunless
                            <div class="mt-4 flex flex-wrap items-end gap-3">
                                @if ($item->variant->sellableQuantity() > 0)
                                    <form method="post" action="{{ route('cart.update', $item->variant) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="grid w-19 gap-1">
                                            <label class="text-xs font-semibold" for="item-{{ $item->id }}">Adet</label>
                                            <input id="item-{{ $item->id }}" class="store-quantity" name="quantity" type="number" min="1" max="{{ $item->variant->sellableQuantity() }}" value="{{ $item->quantity }}" required>
                                        </div>
                                        <button type="submit" class="store-header-link border border-stone-200">Güncelle</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route('cart.remove', $item->variant) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="store-header-link text-stone-700 underline-offset-4 hover:underline" type="submit">Çıkar</button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <aside class="store-card rounded-[1.5rem] border bg-white p-5 sm:p-6 lg:sticky lg:top-5" aria-labelledby="cart-summary">
                <h2 id="cart-summary" class="text-xl font-extrabold tracking-tight">Sipariş özeti</h2>
                @if ($invalidCoupon)
                    <p class="mt-4 text-sm text-red-700">Kuponlar bu sepette uygulanamıyor. Geçersiz kodu kaldırıp tekrar deneyin.</p>
                @endif
                @foreach ($couponCodes as $id => $code)
                    <form method="post" action="{{ route('cart.coupon.remove') }}" class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="coupon_id" value="{{ $id }}">
                        <span class="text-sm font-semibold">Kupon: {{ $code }}</span>
                        <button class="store-header-link" aria-label="{{ $code }} kuponunu kaldır" type="submit">Kaldır</button>
                    </form>
                @endforeach
                @if ($invalidCoupon)
                    <form method="post" action="{{ route('cart.coupon.remove') }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button class="store-header-link" type="submit">Tüm kuponları kaldır</button>
                    </form>
                @elseif (count($couponCodes) < \App\Domain\Promotions\ApplyCoupon::MAX_CODES)
                    <form method="post" action="{{ route('cart.coupon.apply') }}" class="mt-4 flex flex-wrap items-end gap-2">
                        @csrf
                        <x-field name="code" label="Kupon kodu" maxlength="32" required />
                        <button class="store-header-link" type="submit">Uygula</button>
                    </form>
                @endif
                <dl class="my-5 grid gap-3 border-y border-stone-200 py-4 text-sm">
                    <div class="flex justify-between gap-3"><dt>Ürün ara toplamı</dt><dd class="font-semibold">{{ \App\Domain\Catalog\Money::formatTry($total) }}</dd></div>
                    @if ($discount > 0)
                        <div class="flex justify-between gap-3"><dt>Kupon indirimi</dt><dd class="font-semibold">−{{ \App\Domain\Catalog\Money::formatTry($discount) }}</dd></div>
                    @endif
                    @if ($shipping !== null)
                        <div class="flex justify-between gap-3"><dt>Kargo</dt><dd class="font-semibold">{{ $shipping === 0 ? 'Ücretsiz' : \App\Domain\Catalog\Money::formatTry($shipping) }}</dd></div>
                    @endif
                </dl>
                @if ($shipping !== null)
                    <p class="mb-5 flex items-baseline justify-between gap-3"><span class="font-semibold">Toplam</span><strong class="text-2xl tracking-tight">{{ \App\Domain\Catalog\Money::formatTry($total - $discount + $shipping) }}</strong></p>
                    @if ($shipping > 0 && $store->free_shipping_minor !== null && $store->free_shipping_minor > $total)
                        <p class="store-pill mb-4 rounded-xl px-3 py-2 text-sm font-semibold">Ücretsiz kargoya {{ \App\Domain\Catalog\Money::formatTry($store->free_shipping_minor - $total) }} kaldı.</p>
                    @endif
                @endif
                @if ($canCheckout)
                    <a class="store-action w-full" href="{{ route('checkout.create') }}">Siparişi tamamla <span aria-hidden="true">→</span></a>
                @else
                    <p class="text-sm text-stone-600">
                        {{ $invalidCoupon ? 'Devam etmek için geçersiz kuponu kaldırın.' : (in_array(false, array_column($lines, 'available'), true) ? 'Devam etmek için sepetinizdeki stok uyarılarını giderin.' : 'Mağaza şu anda çevrimiçi sipariş almıyor.') }}
                    </p>
                @endif
            </aside>
        </div>
    @else
        <section class="store-card grid justify-items-center gap-4 rounded-[1.75rem] border bg-white px-6 py-14 text-center">
            <span class="store-mark size-12 rounded-2xl" aria-hidden="true"></span>
            <h2 class="text-2xl font-extrabold tracking-tight">Sepetiniz boş.</h2>
            <a class="store-action" href="{{ route('catalog.index') }}">Ürünleri incele <span aria-hidden="true">→</span></a>
        </section>
    @endif
</x-layout>
