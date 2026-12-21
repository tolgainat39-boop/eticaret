<x-layout :title="$store->name" :store="$store">
    <section class="store-hero relative isolate grid overflow-hidden rounded-[2rem] px-7 py-12 sm:px-12 sm:py-18 lg:grid-cols-[3fr_2fr] lg:px-15">
        <div class="relative z-10 max-w-2xl">
            <h1 class="text-4xl font-extrabold tracking-tight [overflow-wrap:anywhere] sm:text-6xl">{{ $store->tagline ?: $store->name }}</h1>
            @if ($store->intro)
                <p class="store-hero-text mt-5 max-w-xl whitespace-pre-line text-base leading-relaxed sm:text-lg">{{ $store->intro }}</p>
            @endif
            <a href="{{ route('catalog.index') }}" class="store-hero-action mt-8 inline-flex rounded-full px-6 py-3 font-bold">Ürünleri keşfet <span class="ml-2" aria-hidden="true">→</span></a>
        </div>
        <div class="store-art" aria-hidden="true"><span></span><span></span><span></span></div>
    </section>
    @if ($categories->isNotEmpty())
        <nav aria-label="Kategoriler" class="mt-8 flex flex-wrap gap-3">
            @foreach ($categories as $category)
                <a class="store-pill rounded-full px-4 py-2 text-sm font-semibold" href="{{ route('catalog.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
            @endforeach
        </nav>
    @endif
    @if ($products->isNotEmpty())
        <section aria-labelledby="new-products" class="mt-10">
            <div class="mb-5 flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="new-products" class="text-2xl font-extrabold tracking-tight sm:text-3xl">Yeni ürünler</h2>
                <a class="store-ink font-semibold underline underline-offset-4" href="{{ route('catalog.index') }}">Tümünü incele</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
