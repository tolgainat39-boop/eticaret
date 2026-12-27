<x-layout title="Ürün görselleri">
    <x-admin-nav />
    <a class="store-ink font-semibold hover:underline" href="{{ route('admin.catalog.edit', $product) }}">← Ürünü düzenle</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $product->name }} görselleri</h1>
    @if ($images->count() < 8)
        <form class="store-card my-6 grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2" method="post" enctype="multipart/form-data" action="{{ route('admin.catalog.images.store', $product) }}">
            @csrf
            <div class="grid gap-2">
                <label for="image" class="font-semibold">Ürün fotoğrafı</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="text-sm text-stone-600">JPG, PNG veya WebP. En çok 3 MB.</p>
            </div>
            <x-field label="Görsel açıklaması" name="alt" maxlength="150" required />
            <x-submit>Görsel ekle</x-submit>
        </form>
    @else
        <p class="mt-4">En çok sekiz ürün görseli eklenebilir.</p>
    @endif
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($images as $image)
            <article class="store-card overflow-hidden rounded-2xl border bg-white">
                <img src="{{ route('admin.catalog.images.preview', [$product, $image]) }}" alt="{{ $image->alt }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                <form class="grid gap-3 p-4" method="post" action="{{ route('admin.catalog.images.update', [$product, $image]) }}">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-1">
                        <label class="font-semibold" for="alt-{{ $image->id }}">Görsel açıklaması</label>
                        <input class="rounded-lg border border-stone-300 px-3 py-2" id="alt-{{ $image->id }}" name="alt" value="{{ $image->alt }}" maxlength="150" required>
                    </div>
                    @if ($variants->count() > 1)
                        <div class="grid gap-1">
                            <label class="font-semibold" for="variant-{{ $image->id }}">Bağlı varyasyon</label>
                            <select class="rounded-lg border border-stone-300 px-3 py-2" id="variant-{{ $image->id }}" name="variant_id">
                                <option value="">Tüm seçenekler</option>
                                @foreach ($variants as $variant)
                                    <option value="{{ $variant->id }}" @selected($image->variant_id === $variant->id)>{{ $variant->name }} · {{ $variant->sku }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($loop->first)
                        <p class="text-sm font-semibold store-ink">Kapak görseli</p>
                    @else
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="cover" value="1"> Kapak görseli yap</label>
                    @endif
                    <x-submit>Görseli kaydet</x-submit>
                </form>
                <details class="border-t border-stone-200 p-4">
                    <summary class="w-fit cursor-pointer text-sm font-semibold text-red-800">Görseli kaldır</summary>
                    <form class="mt-3" method="post" action="{{ route('admin.catalog.images.destroy', [$product, $image]) }}">
                        @csrf
                        @method('DELETE')
                        <x-submit>Kaldırmayı onayla</x-submit>
                    </form>
                </details>
            </article>
        @empty
            <p class="text-stone-600">Bu ürüne henüz görsel eklenmedi.</p>
        @endforelse
    </div>
</x-layout>
