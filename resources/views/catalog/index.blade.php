<x-layout title="Ürünler">
    <x-slot:head>
        @if ($search || $category)
            <meta name="robots" content="noindex,follow">
        @endif
        <link rel="canonical" href="{{ \App\Domain\Seo\StoreUrl::route('catalog.index', $products->currentPage() > 1 && !$search && !$category ? ['page' => $products->currentPage()] : []) }}">
    </x-slot:head>
    <section class="store-hero rounded-[2rem] px-6 py-8 text-white sm:px-10 sm:py-12">
        <h1 class="text-4xl font-semibold tracking-tight">Ürünler</h1>
        <form method="get" action="{{ route('catalog.index') }}" class="mt-8 grid gap-4 text-stone-900 sm:grid-cols-[2fr_1fr_auto] sm:items-end">
            <label class="grid gap-1.5 text-sm font-medium text-white">
                Ürün adı veya SKU
                <input type="search" name="q" value="{{ $search }}" maxlength="100" class="rounded-lg bg-white px-3 py-2.5 text-stone-900">
            </label>
            <label class="grid gap-1.5 text-sm font-medium text-white">
                Kategori
                <select name="category" class="rounded-lg bg-white px-3 py-2.5 text-stone-900">
                    <option value="">Tüm kategoriler</option>
                    @foreach ($categories as $item)
                        <option value="{{ $item->slug }}" @selected($category === $item->slug)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-lg store-hero-action px-5 py-2.5 font-semibold">Ara</button>
        </form>
    </section>
    <section aria-label="Ürün listesi" class="mt-8">
        <p class="mb-4 text-sm text-stone-700">{{ $products->total() }} ürün</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <p class="col-span-full rounded-xl border border-stone-200 bg-white p-5">Aramanıza uygun ürün bulunamadı. <a class="underline" href="{{ route('catalog.index') }}">Tüm ürünleri göster</a></p>
            @endforelse
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </section>
</x-layout>
