<x-layout title="Kuponlar">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold tracking-tight">Kuponlar</h1>
    <a class="store-header-link mb-4 inline-block" href="{{ route('admin.coupons.batches') }}">Toplu üretilen kuponlar</a>
    <form method="get" action="{{ route('admin.coupons') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <x-field name="code" label="Koda göre ara" :value="$code" maxlength="32" />
        <x-submit>Ara</x-submit>
        @if ($code)<a class="store-header-link" href="{{ route('admin.coupons') }}">Temizle</a>@endif
    </form>
    <ul class="store-card mb-4 divide-y divide-stone-200 rounded-xl border bg-white">
        @forelse ($coupons as $row)
            <li class="flex flex-wrap justify-between gap-3 p-4">
                <a class="store-ink font-semibold underline" href="{{ route('admin.coupons.edit', $row) }}">{{ $row->code }}</a>
                <span>{{ $row::KINDS[$row->kind] }} · {{ $row->enabled ? 'Etkin' : 'Pasif' }}</span>
            </li>
        @empty
            <li class="p-4">Kupon bulunamadı.</li>
        @endforelse
    </ul>
    {{ $coupons->links() }}
    <h2 class="my-4 text-xl font-bold">Yeni kupon</h2>
    @include('admin.coupons.form')
</x-layout>
