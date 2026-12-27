@php
    $title = $product->exists ? 'Ürünü düzenle' : 'Ürün ekle';
    $persistedVariants = ($product->exists ? $product->variants->map(fn ($variant) => [
        'id' => $variant->id,
        'sku' => $variant->sku,
        'name' => $variant->name,
        'stock' => $variant->stock,
        'stock_before' => $variant->stock,
        'price' => intdiv($variant->price_minor, 100).','.str_pad((string) ($variant->price_minor % 100), 2, '0', STR_PAD_LEFT),
    ])->all() : [[]]);
    $oldVariants = old('variants');
    $variants = is_array($oldVariants) && array_is_list($oldVariants) && count($oldVariants) <= 100
        && count($oldVariants) > 0 && count(array_filter($oldVariants, 'is_array')) === count($oldVariants)
        ? array_map(fn ($variant) => array_filter($variant, 'is_scalar'), $oldVariants)
        : $persistedVariants;
@endphp
<x-layout :title="$title">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-semibold">{{ $title }}</h1>
    @if ($product->exists)
        <a class="store-pill mb-6 inline-block rounded-full px-4 py-2 font-semibold" href="{{ route('admin.catalog.images', $product) }}">Ürün görsellerini yönet</a>
    @endif
    @if ($categories->isEmpty())
        <p>Ürün eklemek için <a class="underline" href="{{ route('admin.catalog.categories') }}">kategori oluşturun</a>.</p>
    @else
        <form data-variant-form method="post" action="{{ $product->exists ? route('admin.catalog.update', $product) : route('admin.catalog.store') }}" class="grid max-w-3xl gap-5">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif
            <x-field name="name" label="Ürün adı" :value="$product->name" maxlength="160" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5"><label class="font-medium" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" class="rounded-lg border border-stone-400 bg-white px-3 py-2" required>
                        <option value="">Kategori seçin</option>
                        @foreach ($categories as $item)
                            <option value="{{ $item->id }}" @selected((string) old('category_id', $product->category_id) === (string) $item->id)>{{ $tree->label($item->id) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-1.5"><label class="font-medium" for="status">Yayın durumu</label>
                    <select id="status" name="status" class="rounded-lg border border-stone-400 bg-white px-3 py-2" required>
                        @foreach ($product::STATUSES as $status => $label)
                            <option value="{{ $status }}" @selected(old('status', $product->status ?? 'draft') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-1.5">
                <label for="brand_id" class="font-medium">Marka</label>
                <select id="brand_id" name="brand_id" class="rounded-lg border border-stone-400 bg-white px-3 py-2">
                    <option value="">Marka seçilmedi</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product->brand_id) === (string) $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="grid gap-1.5 font-medium">Açıklama
                <textarea name="description" rows="5" maxlength="15000" class="rounded-lg border border-stone-400 bg-white px-3 py-2">{{ old('description', $product->description) }}</textarea>
            </label>
            <div data-variant-rows class="grid gap-4">
                @foreach ($variants as $index => $variant)
                    <x-catalog-variant :index="$index" :variant="$variant" />
                @endforeach
            </div>
            <template data-variant-template>
                <x-catalog-variant index="__index__" />
            </template>
            <div class="flex flex-wrap gap-3">
                <button type="button" data-add-variant hidden class="rounded-lg border border-stone-400 px-4 py-2">Varyasyon ekle</button>
                <x-submit>Ürünü kaydet</x-submit>
            </div>
        </form>
    @endif
    @if ($movements)
        <section class="mt-10 max-w-3xl">
            <h2 class="mb-3 text-xl font-semibold">Stok hareketleri</h2>
            <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                @forelse ($movements as $movement)
                    <li class="flex flex-wrap justify-between gap-2 p-4">
                        <span>{{ $movement->variant->sku }} · {{ $movement->previous_stock }} → {{ $movement->new_stock }}</span>
                        <time class="text-sm text-stone-700">{{ $movement->created_at }}</time>
                    </li>
                @empty
                    <li class="p-4">Henüz stok hareketi yok.</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $movements->links() }}</div>
        </section>
    @endif
</x-layout>
