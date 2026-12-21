<x-layout title="Mağaza ayarları">
    <section class="max-w-lg">
        <h1 class="mb-6 text-3xl font-semibold">Mağaza ayarları</h1>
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
    </section>
</x-layout>
