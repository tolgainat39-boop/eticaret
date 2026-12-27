<x-layout title="Siparişler">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Siparişler</h1>
    <form method="get" action="{{ route('admin.orders') }}" class="store-card mb-6 grid gap-4 rounded-2xl border bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-field name="number" label="Sipariş numarası" :value="$filters['number'] ?? null" maxlength="26" />
        @foreach ([
            'status' => ['Sipariş durumu', \App\Domain\Orders\Order::STATUSES],
            'shipping_status' => ['Kargo durumu', \App\Domain\Orders\Order::SHIPPING],
            'payment_status' => ['Ödeme durumu', \App\Domain\Orders\Order::PAYMENTS],
            'method' => ['Ödeme yöntemi', collect(\App\Domain\Orders\PaymentMethod::cases())->mapWithKeys(fn ($method) => [$method->value => $method->label()])],
        ] as $key => [$label, $options])
            <div class="grid gap-1.5">
                <label for="{{ $key }}" class="font-semibold">{{ $label }}</label>
                <select class="rounded-lg border border-stone-300 px-3 py-2" id="{{ $key }}" name="{{ $key }}">
                    <option value="">Tümü</option>
                    @foreach ($options as $value => $name)
                        <option value="{{ $value }}" @selected(($filters[$key] ?? null) === $value)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <x-field name="from" label="Başlangıç tarihi (TSİ)" type="date" :value="$filters['from'] ?? null" />
        <x-field name="to" label="Bitiş tarihi (TSİ)" type="date" :value="$filters['to'] ?? null" />
        <div class="flex flex-wrap items-end gap-3 sm:col-span-2">
            <x-submit>Filtrele</x-submit>
            @if (array_filter($filters))
                <a class="store-header-link" href="{{ route('admin.orders') }}">Temizle</a>
            @endif
            @can('collect-orders')
                <a class="store-header-link" href="{{ route('admin.orders.export', array_filter($filters)) }}">CSV indir</a>
            @endcan
        </div>
    </form>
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
