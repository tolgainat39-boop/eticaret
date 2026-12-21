<x-layout title="Mağaza ayarları">
    <x-admin-nav />
    <section class="max-w-lg">
        <h1 class="mb-6 text-3xl font-semibold">Mağaza ayarları</h1>
        @can('update-store-settings')
        <form class="grid gap-5" method="post" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <x-field name="name" label="Mağaza adı" :value="$store->name" maxlength="120" required />
            <x-field name="contact_email" label="Herkese açık iletişim e-postası" type="email" :value="$store->contact_email" maxlength="254" />
            <label class="flex items-center gap-2">
                <input type="hidden" name="registration_enabled" value="0">
                <input type="checkbox" name="registration_enabled" value="1" @checked(old("registration_enabled", $store->registration_enabled))>
                Yeni müşteri kaydına izin ver
            </label>
            <x-submit>Ayarları kaydet</x-submit>
        </form>
        @else
            <dl class="grid gap-3 rounded-xl border border-stone-200 bg-white p-5">
                <dt class="font-semibold">Mağaza adı</dt><dd>{{ $store->name }}</dd>
                <dt class="font-semibold">İletişim e-postası</dt><dd>{{ $store->contact_email ?? 'Belirtilmedi' }}</dd>
                <dt class="font-semibold">Yeni müşteri kaydı</dt><dd>{{ $store->registration_enabled ? 'Açık' : 'Kapalı' }}</dd>
            </dl>
        @endcan
    </section>
</x-layout>
