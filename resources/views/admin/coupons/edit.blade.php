<x-layout title="Kuponu düzenle">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold tracking-tight">{{ $coupon->code }}</h1>
    @include('admin.coupons.form')
    @if ($coupon->coupon_batch_id === null && $coupon->enabled && ($coupon->ends_at === null || $coupon->ends_at->isFuture()))
        <h2 class="my-4 text-xl font-bold">Toplu kupon üret</h2>
        <form method="post" action="{{ route('admin.coupons.batches.store', $coupon) }}" class="store-card grid gap-3 rounded-xl border bg-white p-4">
            @csrf
            <input type="hidden" name="operation_id" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <p class="text-sm text-stone-600">Bu kuponun güncel koşulları kopyalanır. Her yeni kod bir siparişte kullanılabilir.</p>
            <div class="flex flex-wrap items-end gap-3">
                <x-field name="quantity" label="Kupon adedi (1–100)" type="number" min="1" max="100" required />
                <x-submit>Kodları üret</x-submit>
            </div>
            @error('operation_id')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
        </form>
    @elseif ($coupon->coupon_batch_id !== null)
        <p class="mt-4 text-sm text-stone-600">Bu kod toplu üretildi ve bir siparişte kullanılabilir.</p>
    @endif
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
