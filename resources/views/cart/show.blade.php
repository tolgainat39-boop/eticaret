<x-layout title="Sepet">
    <h1 class="mb-6 text-3xl font-semibold">Sepet</h1>
    @if ($lines)
        <div class="grid gap-6 lg:grid-cols-[1fr_19rem] lg:items-start">
            <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                @foreach ($lines as $line)
                    @php($item = $line['item'])
                    <li class="p-5">
                        <div class="flex flex-wrap justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold">
                                    @if ($item->variant->product->status === 'published')
                                        <a class="hover:underline" href="{{ route('catalog.show', $item->variant->product->slug) }}">{{ $item->variant->product->name }}</a>
                                    @else
                                        {{ $item->variant->product->name }}
                                    @endif
                                </h2>
                                <p class="text-sm text-stone-700">{{ $item->variant->name }} · {{ $item->variant->sku }}</p>
                            </div>
                            @if ($line['available'])
                                <p class="font-semibold">{{ \App\Domain\Catalog\Money::formatTry($line['subtotal']) }}</p>
                            @endif
                        </div>
                        @unless ($line['available'])
                            <p class="mt-2 text-sm text-red-900">Bu miktar artık mevcut değil. Uygun adedi girin veya ürünü çıkarın.</p>
                        @endunless
                        <div class="mt-4 flex flex-wrap items-end gap-4">
                            @if ($item->variant->sellableQuantity() > 0)
                                <form method="post" action="{{ route('cart.update', $item->variant) }}" class="flex items-end gap-2">
                                    @csrf
                                    @method('PUT')
                                    <label class="grid gap-1 text-sm font-medium">Adet
                                        <input class="w-20 rounded-lg border border-stone-400 px-3 py-2" name="quantity" type="number" min="1" max="{{ $item->variant->sellableQuantity() }}" value="{{ $item->quantity }}" required>
                                    </label>
                                    <x-submit>Güncelle</x-submit>
                                </form>
                            @endif
                            <form method="post" action="{{ route('cart.remove', $item->variant) }}">
                                @csrf
                                @method('DELETE')
                                <button class="p-2 text-sm underline" type="submit">Çıkar</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
            <section class="rounded-xl bg-teal-950 p-5 text-white" aria-label="Sepet özeti">
                <p class="text-sm">Ürün ara toplamı</p>
                <p class="mt-2 text-2xl font-semibold">{{ \App\Domain\Catalog\Money::formatTry($total) }}</p>
                @if ($checkoutEnabled && !in_array(false, array_column($lines, 'available'), true))
                    <a class="store-hero-action mt-5 inline-block rounded-full px-4 py-2 font-bold" href="{{ route('checkout.create') }}">Siparişi tamamla</a>
                @endif
                <a class="mt-5 inline-block underline underline-offset-4" href="{{ route('catalog.index') }}">Ürünlere dön</a>
            </section>
        </div>
    @else
        <p class="mb-4 text-stone-700">Sepetiniz boş.</p>
        <a class="underline" href="{{ route('catalog.index') }}">Ürünleri incele</a>
    @endif
</x-layout>
