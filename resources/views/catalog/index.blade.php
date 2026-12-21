<x-layout title="Ürünler">
    <x-slot:head>
        @if ($search || $category)
            <meta name="robots" content="noindex,follow">
        @endif
        <link rel="canonical" href="{{ \App\Domain\Seo\StoreUrl::route('catalog.index', $products->currentPage() > 1 && !$search && !$category ? ['page' => $products->currentPage()] : []) }}">
    </x-slot:head>
    <section class="rounded-2xl bg-teal-950 px-6 py-8 text-white sm:px-10 sm:py-12">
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
            <button class="rounded-lg bg-amber-100 px-5 py-2.5 font-semibold text-teal-950 hover:bg-amber-200">Ara</button>
        </form>
    </section>
    <section aria-label="Ürün listesi" class="mt-8">
        <p class="mb-4 text-sm text-stone-700">{{ $products->total() }} ürün</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($products as $product)
                @php($variant = $product->variants->sortBy('price_minor')->first())
                <article class="flex min-h-40 flex-col rounded-xl border border-stone-200 bg-white p-5">
                    <p class="text-sm text-teal-800">{{ $product->category->name }}</p>
                    <h2 class="mt-2 text-xl font-semibold">
                        <a class="hover:underline" href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a>
                    </h2>
                    @if ($variant)
                        <p class="mt-auto pt-5 font-semibold">{{ $variant->formattedPrice() }} @if ($product->variants->count() > 1)<span class="text-sm font-normal text-stone-600">ve üzeri</span>@endif</p>
                    @endif
                </article>
            @empty
                <p class="col-span-full rounded-xl border border-stone-200 bg-white p-5">Aramanıza uygun ürün bulunamadı. <a class="underline" href="{{ route('catalog.index') }}">Tüm ürünleri göster</a></p>
            @endforelse
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </section>
</x-layout>
