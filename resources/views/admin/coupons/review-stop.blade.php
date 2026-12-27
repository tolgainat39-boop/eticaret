<x-layout title="Kuponları durdur">
    <x-admin-nav />
    <h1 class="mb-4 text-3xl font-extrabold">Kuponları durdur</h1>
    <p class="mb-4">Seçilen {{ $coupons->count() }} kupon durdurulduğunda yeni siparişlerde kullanılamaz. Önceki siparişlerdeki indirimler korunur.</p>
    <ul class="store-card mb-4 divide-y rounded-xl border bg-white">
        @foreach ($coupons as $coupon)
            <li class="flex flex-wrap justify-between gap-3 p-4">
                <span class="font-semibold">{{ $coupon->code }}</span>
                <span>{{ $coupon->enabled ? 'Etkin' : 'Zaten pasif' }}</span>
            </li>
        @endforeach
    </ul>
    <form method="post" action="{{ route('admin.coupons.stop.selected') }}" class="flex flex-wrap items-center gap-3">
        @csrf
        @method('PUT')
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="confirmed" value="1">
        <x-submit>Seçilen kuponları durdur</x-submit>
        <a class="store-header-link" href="{{ route('admin.coupons') }}">Vazgeç</a>
    </form>
</x-layout>
