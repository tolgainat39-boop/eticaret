<x-layout title="Siparişlerim">
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Siparişlerim</h1>
    <ul class="store-card divide-y divide-stone-200 rounded-2xl border bg-white">
        @forelse ($orders as $order)
            <li class="flex flex-wrap items-center justify-between gap-3 p-5">
                <a class="store-ink break-all font-semibold underline" href="{{ route('checkout.receipt', $order) }}">{{ $order->id }}</a>
                <span>{{ $order::STATUSES[$order->status] }} · {{ \App\Domain\Catalog\Money::formatTry($order->total_minor) }}</span>
            </li>
        @empty
            <li class="p-5">Henüz siparişiniz yok.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $orders->links() }}</div>
</x-layout>
