<x-layout title="Ekip erişimi">
    <x-admin-nav />
    <h1 class="text-3xl font-semibold tracking-tight">Ekip erişimi</h1>
    <p class="mt-3 max-w-2xl text-stone-700">Mevcut hesabı e-posta adresiyle bulun. Yönetim erişimi için e-posta ve iki adımlı doğrulama gerekir.</p>
    <form method="get" action="{{ route('admin.team') }}" class="my-6 flex flex-wrap items-end gap-3">
        <x-field name="email" label="Hesap e-postası" type="email" :value="$email" maxlength="255" required />
        <x-submit>Hesabı bul</x-submit>
        @if ($email)
            <a class="p-2 underline" href="{{ route('admin.team') }}">Ekibi göster</a>
        @endif
    </form>
    <ul class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
        @forelse ($users as $user)
            <li class="grid gap-4 p-4 md:grid-cols-2 md:items-center">
                <div class="min-w-0 break-words">
                    <p class="font-semibold">{{ $user->name }}</p>
                    <p class="text-sm text-stone-700">{{ $user->email }}</p>
                    @unless ($user->hasVerifiedEmail())
                        <p class="mt-1 text-sm">E-posta doğrulaması bekleniyor.</p>
                    @endunless
                </div>
                <form method="post" action="{{ route('admin.team.update', $user) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-1"><label for="role-{{ $user->id }}" class="text-sm font-medium">{{ $user->name }} hesabının rolü</label>
                        <select id="role-{{ $user->id }}" name="role" class="rounded-lg border border-stone-400 bg-white px-3 py-2">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected($user->role === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-submit>Rolü kaydet</x-submit>
                </form>
            </li>
        @empty
            <li class="p-4">{{ $email ? 'Bu e-posta adresiyle düzenlenebilir bir hesap bulunamadı.' : 'Henüz ekibe atanmış hesap yok.' }}</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $users->links() }}</div>
</x-layout>
