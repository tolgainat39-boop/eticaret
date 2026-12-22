<x-layout title="Markalar">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-semibold">Markalar</h1>
    <form method="post" action="{{ route('admin.catalog.brands.store') }}" class="mb-8 flex flex-wrap items-end gap-3">
        @csrf
        <x-field name="name" label="Yeni marka adı" maxlength="120" required />
        <x-submit>Marka ekle</x-submit>
    </form>
    <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
        @forelse ($brands as $item)
            <li class="p-4">
                <form method="post" action="{{ route('admin.catalog.brands.update', $item) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PUT')
                    <label class="grid gap-1 font-medium">{{ $item->name }}
                        <input name="name" value="{{ $item->name }}" maxlength="120" required class="rounded-lg border border-stone-400 px-3 py-2" />
                    </label>
                    <x-submit>Adı kaydet</x-submit>
                </form>
            </li>
        @empty
            <li class="p-4">Henüz marka oluşturulmadı.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $brands->links() }}</div>
</x-layout>
