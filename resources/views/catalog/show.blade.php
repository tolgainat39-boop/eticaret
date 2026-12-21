<x-layout :title="$product->name">
    <x-slot:head>
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="product">
        <meta property="og:title" content="{{ $product->name }}">
        <meta property="og:url" content="{{ $canonical }}">
        @if ($description)
            <meta name="description" content="{{ $description }}">
            <meta property="og:description" content="{{ $description }}">
        @endif
        <script type="application/ld+json">{!! $structured !!}</script>
    </x-slot:head>
    <nav aria-label="Ürün yolu" class="mb-6 flex flex-wrap gap-x-3 text-sm text-teal-900">
        <a class="underline" href="{{ route('catalog.index') }}">Ürünler</a>
        <span aria-hidden="true">/</span>
        <a class="underline" href="{{ route('catalog.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>
    </nav>
    <article class="grid gap-8 lg:grid-cols-[1fr_26rem]">
        <div>
            <h1 class="text-4xl font-semibold tracking-tight">{{ $product->name }}</h1>
            @if ($product->description)
                <p class="mt-5 whitespace-pre-line leading-relaxed text-stone-700">{{ $product->description }}</p>
            @endif
        </div>
        <section aria-label="Ürün seçenekleri" class="rounded-2xl border border-stone-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Seçenekler</h2>
            <ul class="mt-2 divide-y divide-stone-200">
                @forelse ($product->variants as $variant)
                    <li class="grid grid-cols-[1fr_auto] gap-3 py-4">
                        <div>
                            <p class="font-medium">{{ $variant->name }}</p>
                            <p class="mt-1 text-sm text-stone-700">SKU {{ $variant->sku }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">{{ $variant->formattedPrice() }}</p>
                            <p class="mt-1 text-sm {{ $variant->stock > 0 ? 'text-teal-800' : 'text-stone-700' }}">{{ $variant->stock > 0 ? 'Stokta' : 'Tükendi' }}</p>
                        </div>
                        @if ($variant->stock > 0)
                            <form method="post" action="{{ route('cart.add', $variant) }}" class="col-span-full flex flex-wrap items-end gap-3">
                                @csrf
                                <label class="grid gap-1 text-sm font-medium">Adet
                                    <input class="w-20 rounded-lg border border-stone-400 px-3 py-2" name="quantity" type="number" min="1" max="{{ min(99, $variant->stock) }}" value="1" required>
                                </label>
                                <x-submit>Sepete ekle</x-submit>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-stone-700">Şu anda ürün seçeneği bulunmuyor.</li>
                @endforelse
            </ul>
        </section>
    </article>
</x-layout>
