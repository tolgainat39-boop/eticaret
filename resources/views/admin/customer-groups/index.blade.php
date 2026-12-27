<x-layout title="Müşteri grupları">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold">Müşteri grupları</h1>
    <ul class="store-card mb-4 divide-y rounded-xl border bg-white">
        @forelse ($groups as $group)
            <li class="flex flex-wrap justify-between gap-3 p-4">
                <a class="store-ink font-semibold underline" href="{{ route('admin.customer-groups.edit', $group) }}">{{ $group->name }}</a>
                <span>{{ $group->members_count }} üyelik</span>
            </li>
        @empty
            <li class="p-4">Henüz müşteri grubu yok.</li>
        @endforelse
    </ul>
    {{ $groups->links() }}
    <h2 class="my-4 text-xl font-bold">Yeni grup</h2>
    <form method="post" action="{{ route('admin.customer-groups.store') }}" class="store-card flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
        @csrf
        <x-field name="name" label="Grup adı" maxlength="100" required />
        <x-submit>Grup oluştur</x-submit>
    </form>
</x-layout>
