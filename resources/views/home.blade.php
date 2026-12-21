<x-layout :title="$store->name" :store="$store">
    @php($feature = $products->first(fn ($item) => $item->coverImage !== null))
    <section class="store-hero store-home-hero relative isolate grid overflow-hidden rounded-[2rem] {{ $feature ? 'lg:grid-cols-[1fr_1fr]' : '' }}">
        <div class="relative z-10 flex max-w-3xl flex-col items-start justify-center px-7 py-12 sm:px-12 sm:py-17 lg:px-14">
            <h1 class="text-4xl font-extrabold leading-[1.04] tracking-[-0.045em] [overflow-wrap:anywhere] sm:text-6xl lg:text-6xl">{{ $store->tagline ?: $store->name }}</h1>
            @if ($store->intro)
                <p class="store-hero-text mt-5 max-w-xl whitespace-pre-line text-base leading-relaxed sm:text-lg">{{ $store->intro }}</p>
            @endif
            <a href="{{ route('catalog.index') }}" class="store-hero-action mt-8 inline-flex items-center gap-4 rounded-full px-6 py-3 font-bold">Ürünleri keşfet <span aria-hidden="true">→</span></a>
        </div>
        @if ($feature && $feature->coverImage)
            <a href="{{ route('catalog.show', $feature->slug) }}" class="store-hero-photo relative block min-h-56 overflow-hidden lg:min-h-full">
                <img src="{{ $feature->coverImage->url($feature->slug) }}" alt="{{ $feature->coverImage->alt }}" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover">
                <span class="absolute bottom-4 left-4 rounded-full bg-white px-4 py-2 text-sm font-bold text-stone-900 shadow-sm">{{ $feature->name }} <span aria-hidden="true">→</span></span>
            </a>
        @else
            <div class="store-art" aria-hidden="true"><span></span><span></span><span></span></div>
        @endif
    </section>
    @if ($categories->isNotEmpty())
        <nav aria-label="Kategoriler" class="mt-8 flex flex-wrap gap-2.5">
            @foreach ($categories as $category)
                <a class="store-category-link" href="{{ route('catalog.index', ['category' => $category->slug]) }}">{{ $category->name }} <span aria-hidden="true">→</span></a>
            @endforeach
        </nav>
    @endif
    @if ($products->isNotEmpty())
        <section aria-labelledby="new-products" class="mt-11">
            <div class="store-section-title">
                <h2 id="new-products" class="text-3xl font-extrabold tracking-tight sm:text-4xl">Yeni ürünler</h2>
                <a class="store-header-link" href="{{ route('catalog.index') }}">Tüm ürünler <span aria-hidden="true">→</span></a>
            </div>
            <div class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
