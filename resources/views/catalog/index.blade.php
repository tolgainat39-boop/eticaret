<x-layout title="Ürünler">
    @php($hasFilters = $search || $category || $brand || $inStock || $sort !== 'newest' || $minPrice !== null || $maxPrice !== null)
    <x-slot:head>
        @if ($hasFilters)
            <meta name="robots" content="noindex,follow">
        @endif
        <link rel="canonical" href="{{ \App\Domain\Seo\StoreUrl::route('catalog.index', $products->currentPage() > 1 && !$hasFilters ? ['page' => $products->currentPage()] : []) }}">
    </x-slot:head>
    <section class="store-hero rounded-[1.75rem] px-6 py-8 sm:px-10 sm:py-12">
        <h1 class="text-4xl font-extrabold tracking-[-0.04em] sm:text-5xl">Ürünler</h1>
        <form role="search" aria-label="Katalogda ara" method="get" action="{{ route('catalog.index') }}" class="mt-6 grid gap-3 md:grid-cols-[2fr_1fr_1fr_1fr_auto] sm:items-end">
            <label class="grid gap-1.5 text-sm font-semibold">
                Ürün adı veya SKU
                <input type="search" name="q" value="{{ $search }}" maxlength="100" class="rounded-xl bg-white px-4 py-3 text-stone-900">
            </label>
            <div class="grid gap-1.5 text-sm font-semibold">
                <label for="category-filter">Kategori</label>
                <select id="category-filter" name="category" class="w-full rounded-xl bg-white px-4 py-3 text-stone-900">
                    <option value="">Tüm kategoriler</option>
                    @foreach ($categories as $item)
                        <option value="{{ $item->slug }}" @selected($category === $item->slug)>{{ $tree->label($item->id) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1.5 text-sm font-semibold">
                <label for="brand-filter">Marka</label>
                <select id="brand-filter" name="brand" class="w-full rounded-xl bg-white px-4 py-3 text-stone-900">
                    <option value="">Tüm markalar</option>
                    @foreach ($brands as $item)
                        <option value="{{ $item->slug }}" @selected($brand === $item->slug)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-1.5 text-sm font-semibold">
                <label for="sort-filter">Sıralama</label>
                <select id="sort-filter" name="sort" class="w-full rounded-xl bg-white px-4 py-3 text-stone-900">
                    <option value="newest" @selected($sort === 'newest')>En yeni</option>
                    <option value="price-asc" @selected($sort === 'price-asc')>Fiyat, düşükten yükseğe</option>
                    <option value="price-desc" @selected($sort === 'price-desc')>Fiyat, yüksekten düşüğe</option>
                </select>
            </div>
            <button class="store-hero-action rounded-xl px-6 py-3 font-bold">Ara</button>
            <div class="grid grid-cols-2 gap-3 md:col-span-3">
                <label class="grid gap-1.5 text-sm font-semibold">En düşük fiyat (₺)
                    <input name="min_price" value="{{ $minPrice }}" inputmode="decimal" maxlength="12" class="w-full rounded-xl bg-white px-4 py-2.5 text-stone-900">
                </label>
                <label class="grid gap-1.5 text-sm font-semibold">En yüksek fiyat (₺)
                    <input name="max_price" value="{{ $maxPrice }}" inputmode="decimal" maxlength="12" class="w-full rounded-xl bg-white px-4 py-2.5 text-stone-900">
                </label>
            </div>
            <label class="flex w-fit items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="in_stock" value="1" @checked($inStock)> Sadece stoktakiler
            </label>
        </form>
    </section>
    <section aria-labelledby="catalog-results" class="mt-7">
        <div class="store-section-title">
            <h2 id="catalog-results" class="font-semibold text-stone-700">{{ $products->total() }} ürün</h2>
            @if ($hasFilters)
                <a class="store-header-link" href="{{ route('catalog.index') }}">Filtreleri temizle</a>
            @endif
        </div>
        <div class="grid gap-4 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @forelse ($products as $product)
                <x-product-card :product="$product" :select-offer="$inStock || $minPrice !== null || $maxPrice !== null" />
            @empty
                <div class="store-card col-span-full rounded-2xl border bg-white p-6">
                    <p class="font-semibold">{{ $hasFilters ? 'Aramanıza uygun ürün bulunamadı.' : 'Henüz yayında ürün yok.' }}</p>
                    @if ($hasFilters)
                        <a class="store-ink mt-3 inline-block underline" href="{{ route('catalog.index') }}">Tüm ürünleri göster</a>
                    @endif
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </section>
</x-layout>
