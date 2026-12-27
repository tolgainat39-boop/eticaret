<x-layout title="Kuponu düzenle">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold tracking-tight">{{ $coupon->code }}</h1>
    @include('admin.coupons.form')
    <h2 class="my-4 text-xl font-bold">Kullanım geçmişi</h2>
    <ul class="store-card mb-4 divide-y divide-stone-200 rounded-xl border bg-white">
        @forelse ($usage as $order)
            <li class="flex flex-wrap justify-between gap-3 p-4">
                <span>{{ $order->id }}</span>
                <span>{{ $order::STATUSES[$order->status] }} · {{ \App\Domain\Catalog\Money::formatTry($order->discount_minor) }} ürün indirimi</span>
            </li>
        @empty
            <li class="p-4">Bu kupon henüz kullanılmadı.</li>
        @endforelse
    </ul>
    {{ $usage->links() }}
</x-layout>
