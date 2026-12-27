<x-layout :title="$group->name">
    <x-admin-nav />
    <a class="store-header-link" href="{{ route('admin.customer-groups') }}">Müşteri gruplarına dön</a>
    <h1 class="my-5 text-3xl font-extrabold">{{ $group->name }}</h1>
    <form method="post" action="{{ route('admin.customer-groups.update', $group) }}" class="store-card flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
        @csrf
        @method('PUT')
        <x-field name="name" label="Grup adı" :value="$group->name" maxlength="100" required />
        <x-submit>Adı kaydet</x-submit>
    </form>
    <h2 class="my-4 text-xl font-bold">Grup üyeleri</h2>
    <form method="post" action="{{ route('admin.customer-groups.members.store', $group) }}" class="mb-4 flex flex-wrap items-end gap-3">
        @csrf
        <x-field name="email" label="Müşterinin kayıtlı e-postası" type="email" maxlength="254" required />
        <x-submit>Üye ekle</x-submit>
    </form>
    <ul class="store-card mb-4 divide-y rounded-xl border bg-white">
        @forelse ($members as $member)
            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                <span class="break-all">{{ $member->email }} @if($member->isStaff()) · Personel @endif</span>
                <form method="post" action="{{ route('admin.customer-groups.members.destroy', [$group, $member]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="store-header-link" aria-label="{{ $member->email }} üyeliğini kaldır">Üyeliği kaldır</button>
                </form>
            </li>
        @empty
            <li class="p-4">Bu gruba henüz üye eklenmedi.</li>
        @endforelse
    </ul>
    {{ $members->links() }}
</x-layout>
