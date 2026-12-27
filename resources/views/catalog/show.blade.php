<x-layout :title="$product->name">
    <x-slot:head>
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="product">
        <meta property="og:title" content="{{ $product->name }}">
        <meta property="og:url" content="{{ $canonical }}">
        @if ($image)
            <meta property="og:image" content="{{ \App\Domain\Seo\StoreUrl::route('catalog.image', ['slug' => $product->slug, 'key' => $image->file_key]) }}">
            <meta property="og:image:alt" content="{{ $image->alt }}">
        @endif
        @if ($description)
            <meta name="description" content="{{ $description }}">
            <meta property="og:description" content="{{ $description }}">
        @endif
        <script type="application/ld+json">{!! $structured !!}</script>
    </x-slot:head>
    <nav aria-label="Ürün yolu" class="mb-5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold text-stone-600">
        <a class="hover:underline" href="{{ route('home') }}">Ana sayfa</a><span aria-hidden="true">›</span>
        <a class="hover:underline" href="{{ route('catalog.index') }}">Ürünler</a><span aria-hidden="true">›</span>
        @foreach ($categoryTrail as $categoryItem)
            <a class="store-ink hover:underline" href="{{ route('catalog.index', ['category' => $categoryItem->slug]) }}">{{ $categoryItem->name }}</a>
            @unless ($loop->last)<span aria-hidden="true">›</span>@endunless
        @endforeach
    </nav>
    <article class="grid items-start gap-7 lg:grid-cols-[1.2fr_1fr] lg:gap-10">
        <section id="galeri" aria-label="Ürün galerisi">
            <div class="store-media overflow-hidden rounded-[1.75rem]">
                @if ($image)
                    <img src="{{ $image->url($product->slug) }}" alt="{{ $image->alt }}" fetchpriority="high" class="aspect-[5/4] w-full object-cover">
                @else
                    <div class="store-media-empty aspect-[5/4]" role="img" aria-label="Ürün görseli bulunmuyor"><span></span></div>
                @endif
            </div>
            @if ($image)
                <p class="mt-3"><a class="store-ink inline-block text-sm font-semibold underline underline-offset-4" href="{{ $image->url($product->slug) }}" target="_blank" rel="noopener">Görseli büyüt</a></p>
            @endif
            @if ($product->images->count() > 1)
                <div class="mt-3 flex flex-wrap gap-2.5">
                    @foreach ($product->images as $photo)
                        <a href="{{ route('catalog.show', ['slug' => $product->slug, 'gorsel' => $photo->file_key, 'varyasyon' => $selected?->id]) }}#galeri"
                            class="store-thumb" @if ($image?->is($photo)) aria-current="true" @endif>
                            <img src="{{ $photo->url($product->slug) }}" alt="{{ $photo->alt }}" loading="lazy" class="size-16 object-cover sm:size-20">
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
        <section class="store-card rounded-[1.75rem] border bg-white p-5 sm:p-8">
            <p class="store-ink text-sm font-bold">{{ $product->category->name }}</p>
            <h1 class="mt-2 text-4xl font-extrabold leading-tight tracking-[-0.04em] [overflow-wrap:anywhere] sm:text-5xl">{{ $product->name }}</h1>
            @if ($selected)
                <div class="my-6 flex flex-wrap items-center gap-3">
                    <p class="text-3xl font-extrabold tracking-tight">{{ $selected->formattedPrice() }}</p>
                    <span class="store-stock {{ $selected->stock > 0 ? 'store-stock-live' : '' }}">{{ $selected->stock > 0 ? 'Stokta' : 'Tükendi' }}</span>
                </div>
                @if ($product->variants->count() > 1)
                    <nav aria-label="Ürün seçenekleri" class="mb-5">
                        <p class="mb-2 text-sm font-semibold">Seçenek</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($product->variants as $option)
                                <a href="{{ route('catalog.show', ['slug' => $product->slug, 'varyasyon' => $option->id]) }}#secim" class="store-option"
                                    @if ($option->is($selected)) aria-current="true" @endif>
                                    {{ $option->name }}
                                    @if ($option->stock < 1)<span class="text-xs text-stone-600"><span aria-hidden="true">· </span>Tükendi</span>@endif
                                </a>
                            @endforeach
                        </div>
                    </nav>
                @endif
                <div id="secim" class="scroll-mt-5">
                    <p class="text-sm text-stone-600">SKU <span class="font-semibold">{{ $selected->sku }}</span></p>
                    @if ($selected->stock > 0)
                        <form method="post" action="{{ route('cart.add', $selected) }}" class="mt-5 grid grid-cols-[5.5rem_1fr] items-end gap-3">
                            @csrf
                            <label class="grid gap-1 text-sm font-semibold" for="product-quantity">Adet</label>
                            <span></span>
                            <input id="product-quantity" class="store-quantity" name="quantity" type="number" min="1" max="{{ min(99, $selected->stock) }}" value="1" required>
                            <button type="submit" class="store-action">Sepete ekle <span aria-hidden="true">→</span></button>
                        </form>
                    @endif
                </div>
            @else
                <p class="mt-6 text-stone-600">Şu anda ürün seçeneği bulunmuyor.</p>
            @endif
            @if ($product->description)
                <div class="mt-7 border-t border-stone-200 pt-5">
                    <h2 class="font-bold">Ürün açıklaması</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone-700 [overflow-wrap:anywhere]">{{ $product->description }}</p>
                </div>
            @endif
            @if ($product->brand)
                <a class="store-ink mt-4 inline-block text-sm font-semibold underline" href="{{ route('catalog.index', ['brand' => $product->brand->slug]) }}">{{ $product->brand->name }}</a>
            @endif
        </section>
    </article>
    @if ($related->isNotEmpty())
        <section aria-labelledby="related-items" class="mt-11">
            <div class="store-section-title">
                <h2 id="related-items" class="text-2xl font-extrabold tracking-tight sm:text-3xl">Aynı kategoriden</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)<x-product-card :product="$item" />@endforeach
            </div>
        </section>
    @endif
</x-layout>
