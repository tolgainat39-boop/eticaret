<x-layout title="Kategoriler">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-semibold">Kategoriler</h1>
    <form method="post" action="{{ route('admin.catalog.categories.store') }}" class="mb-8 flex flex-wrap items-end gap-3">
        @csrf
        <x-field name="name" label="Yeni kategori adı" maxlength="120" required />
        <x-category-parent :tree="$tree" id="new-category-parent" />
        <x-submit>Kategori ekle</x-submit>
    </form>
    <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
        @forelse ($categories as $item)
            <li class="p-4">
                <form method="post" action="{{ route('admin.catalog.categories.update', $item) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PUT')
                    <label class="grid gap-1 font-medium">{{ $tree->label($item->id) }}
                        <input name="name" value="{{ $item->name }}" maxlength="120" required class="rounded-lg border border-stone-400 px-3 py-2" />
                    </label>
                    <x-category-parent :tree="$tree" :category="$item" :id="'category-parent-'.$item->id" />
                    <x-submit>Kategoriyi kaydet</x-submit>
                </form>
            </li>
        @empty
            <li class="p-4">Henüz kategori oluşturulmadı.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $categories->links() }}</div>
</x-layout>
