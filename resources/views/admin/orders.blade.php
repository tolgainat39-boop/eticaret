<x-layout title="Siparişler">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Siparişler</h1>
    <ul class="store-card divide-y divide-stone-200 rounded-2xl border bg-white">
        @forelse ($orders as $order)
            <li class="flex flex-wrap justify-between gap-3 p-4">
                <a class="store-ink break-all font-semibold underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->id }}</a>
                <span>{{ $order::STATUSES[$order->status] }} · {{ \App\Domain\Catalog\Money::formatTry($order->total_minor) }}</span>
            </li>
        @empty
            <li class="p-4">Henüz sipariş yok.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $orders->links() }}</div>
</x-layout>
