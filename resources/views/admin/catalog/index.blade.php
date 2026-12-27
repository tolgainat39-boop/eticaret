<x-layout title="Katalog">
    <x-admin-nav />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-semibold">Katalog</h1>
        @can('manage-catalog')
            <div class="flex flex-wrap gap-3">
                <a class="rounded-lg border border-stone-300 bg-white px-4 py-2" href="{{ route('admin.catalog.brands') }}">Markalar</a>
                <a class="rounded-lg border border-stone-300 bg-white px-4 py-2" href="{{ route('admin.catalog.categories') }}">Kategoriler</a>
                <a class="rounded-lg bg-teal-900 px-4 py-2 font-semibold text-white" href="{{ route('admin.catalog.new') }}">Ürün ekle</a>
            </div>
        @endcan
    </div>
    <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
        @forelse ($products as $product)
            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-semibold">{{ $product->name }}</p>
                    <p class="mt-1 text-sm text-stone-700">{{ $product->category->name }} · {{ $product->variants_count }} varyasyon · {{ $product::STATUSES[$product->status] }}</p>
                </div>
                @can('manage-catalog')
                    <a class="text-teal-900 underline" href="{{ route('admin.catalog.edit', $product) }}" aria-label="{{ $product->name }} ürününü düzenle">Düzenle</a>
                @endcan
            </li>
        @empty
            <li class="p-4">Katalogda henüz ürün yok.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $products->links() }}</div>
</x-layout>
