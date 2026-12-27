<x-layout title="Kuponlar">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold tracking-tight">Kuponlar</h1>
    <a class="store-header-link mb-4 inline-block" href="{{ route('admin.coupons.batches') }}">Toplu üretilen kuponlar</a>
    <form method="get" action="{{ route('admin.coupons') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <x-field name="code" label="Koda göre ara" :value="$filters['code'] ?? null" maxlength="32" />
        <label for="filter-kind" class="grid gap-1 font-medium">
            Kupon türü
            <select id="filter-kind" name="kind" class="rounded-lg border border-stone-400 px-3 py-2">
                <option value="">Tümü</option>
                @foreach ($coupon::KINDS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['kind'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label for="filter-status" class="grid gap-1 font-medium">
            Yönetim durumu
            <select id="filter-status" name="status" class="rounded-lg border border-stone-400 px-3 py-2">
                <option value="">Tümü</option>
                <option value="enabled" @selected(($filters['status'] ?? null) === 'enabled')>Etkin</option>
                <option value="disabled" @selected(($filters['status'] ?? null) === 'disabled')>Pasif</option>
            </select>
        </label>
        <x-submit>Filtrele</x-submit>
        @if (array_filter($filters))<a class="store-header-link" href="{{ route('admin.coupons') }}">Temizle</a>@endif
    </form>
    @error('coupons')<p class="mb-3 text-red-700">{{ $message }}</p>@enderror
    <form method="post" action="{{ route('admin.coupons.stop.review') }}">
        @csrf
        <ul class="store-card mb-4 divide-y divide-stone-200 rounded-xl border bg-white">
            @forelse ($coupons as $row)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="flex items-center gap-3">
                        @if ($row->enabled)
                            <input type="checkbox" name="coupons[]" value="{{ $row->id }}" aria-label="{{ $row->code }} kuponunu seç">
                        @endif
                        <a class="store-ink font-semibold underline" href="{{ route('admin.coupons.edit', $row) }}">{{ $row->code }}</a>
                    </div>
                    <span>{{ $row::KINDS[$row->kind] }} · {{ $row->enabled ? 'Etkin' : 'Pasif' }}</span>
                </li>
            @empty
                <li class="p-4">Kupon bulunamadı.</li>
            @endforelse
        </ul>
        @if ($coupons->getCollection()->contains('enabled', true))
            <div class="mb-4"><x-submit>Durdurulacak kuponları gözden geçir</x-submit></div>
        @endif
    </form>
    {{ $coupons->links() }}
    <h2 class="my-4 text-xl font-bold">Yeni kupon</h2>
    @include('admin.coupons.form')
</x-layout>
