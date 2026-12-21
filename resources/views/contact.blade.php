<x-layout title="İletişim" :store="$store">
    <section class="store-hero rounded-[2rem] px-7 py-10 sm:px-12">
        <h1 class="text-4xl font-extrabold tracking-tight">İletişim</h1>
        <p class="store-hero-text mt-3 text-lg">{{ $store->company_name ?: $store->name }}</p>
    </section>
    <dl class="store-card mt-7 grid max-w-3xl gap-5 rounded-2xl border bg-white p-6 sm:grid-cols-2">
        @if ($store->contact_email)
            <div><dt class="font-semibold">E-posta</dt><dd class="mt-1 break-all"><a class="store-ink underline" href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a></dd></div>
        @endif
        @if ($store->contact_phone)
            <div><dt class="font-semibold">Telefon</dt><dd class="mt-1"><a class="store-ink underline" href="tel:{{ preg_replace('/[^+0-9]/', '', $store->contact_phone) }}">{{ $store->contact_phone }}</a></dd></div>
        @endif
        @if ($store->company_address)
            <div class="sm:col-span-2"><dt class="font-semibold">Firma adresi</dt><dd class="mt-1 whitespace-pre-line break-words">{{ $store->company_address }}</dd></div>
        @endif
        @if ($store->tax_office)
            <div><dt class="font-semibold">Vergi dairesi</dt><dd class="mt-1">{{ $store->tax_office }}</dd></div>
        @endif
        @if ($store->tax_number)
            <div><dt class="font-semibold">Vergi kimlik numarası</dt><dd class="mt-1">{{ $store->tax_number }}</dd></div>
        @endif
        @unless ($store->contact_email || $store->contact_phone || $store->company_address || $store->tax_office || $store->tax_number)
            <div><dt class="font-semibold">Firma bilgileri</dt><dd class="mt-1 text-stone-600">Henüz iletişim bilgisi yayınlanmadı.</dd></div>
        @endunless
    </dl>
</x-layout>
