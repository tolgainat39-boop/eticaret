<x-layout title="Toplu üretilen kuponlar">
    <x-admin-nav />
    <a class="store-header-link" href="{{ route('admin.coupons') }}">Kuponlara dön</a>
    <h1 class="my-5 text-3xl font-extrabold">Toplu üretilen kuponlar</h1>
    <ul class="store-card mb-4 divide-y rounded-xl border bg-white">
        @forelse ($batches as $batch)
            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <a class="store-ink font-semibold underline" href="{{ route('admin.coupons.edit', $batch->template) }}">{{ $batch->template->code }}</a>
                    <p class="text-sm text-stone-600">{{ $batch->quantity }} kod · {{ $batch->created_at?->setTimezone('Europe/Istanbul')->format('d.m.Y H:i') }}</p>
                </div>
                <a class="store-header-link" href="{{ route('admin.coupons.batches.export', $batch) }}">Kodları CSV indir</a>
            </li>
        @empty
            <li class="p-4">Henüz toplu üretim yapılmadı. Etkin bir kuponun düzenleme sayfasından kod üretebilirsiniz.</li>
        @endforelse
    </ul>
    {{ $batches->links() }}
</x-layout>
