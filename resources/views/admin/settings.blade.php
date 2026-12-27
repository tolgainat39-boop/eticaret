<x-layout title="Mağaza ayarları" :store="$store">
    <x-admin-nav />
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Mağaza ayarları</h1>
    @if ($errors->any())
        <p class="mb-5 text-sm text-stone-700">Doğrulama sonrası yüklenecek görselleri yeniden seçin.</p>
    @endif
    @can('update-store-settings')
        <form class="grid gap-5" method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <fieldset class="store-card grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
                <legend class="px-2 text-lg font-bold">Site bilgileri</legend>
                <x-field name="name" label="Mağaza adı" :value="$store->name" maxlength="120" required />
                <x-field name="site_title" label="Tarayıcı sekmesi başlığı" :value="$store->site_title" maxlength="120" />
                <x-field name="tagline" label="Ana sayfa başlığı" :value="$store->tagline" maxlength="180" />
                <x-field name="announcement" label="Duyuru çubuğu metni" :value="$store->announcement" maxlength="160" />
                <div class="grid gap-1.5 sm:col-span-2">
                    <label class="font-medium" for="intro">Ana sayfa tanıtımı</label>
                    <textarea class="rounded-lg border border-stone-400 px-3 py-2" id="intro" name="intro" rows="3" maxlength="2500">{{ old('intro', $store->intro) }}</textarea>
                </div>
                <label class="flex items-center gap-2 sm:col-span-2">
                    <input type="hidden" name="registration_enabled" value="0">
                    <input type="checkbox" name="registration_enabled" value="1" @checked(old('registration_enabled', $store->registration_enabled))>
                    Yeni müşteri kaydına izin ver
                </label>
            </fieldset>
            <fieldset class="store-card grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
                <legend class="px-2 text-lg font-bold">Herkese açık firma bilgileri</legend>
                <x-field name="company_name" label="Ticari unvan" :value="$store->company_name" maxlength="180" />
                <x-field name="contact_email" label="Herkese açık iletişim e-postası" type="email" :value="$store->contact_email" maxlength="254" />
                <x-field name="contact_phone" label="Telefon" type="tel" :value="$store->contact_phone" maxlength="32" />
                <x-field name="tax_office" label="Vergi dairesi" :value="$store->tax_office" maxlength="100" />
                <x-field name="tax_number" label="Firma vergi kimlik numarası (10 hane)" :value="$store->tax_number" maxlength="10" inputmode="numeric" />
                <div class="grid gap-1.5 sm:col-span-2">
                    <label class="font-medium" for="company_address">Firma adresi</label>
                    <textarea class="rounded-lg border border-stone-400 px-3 py-2" id="company_address" name="company_address" rows="3" maxlength="1500">{{ old('company_address', $store->company_address) }}</textarea>
                </div>
            </fieldset>
            <fieldset class="store-card grid gap-5 rounded-2xl border bg-white p-5 sm:grid-cols-2">
                <legend class="px-2 text-lg font-bold">Marka ve görünüm</legend>
                <div class="sm:col-span-2">
                    <p id="palette-label" class="mb-2 font-semibold">Renk paleti</p>
                    <div role="group" aria-labelledby="palette-label" class="flex flex-wrap gap-3">
                        @foreach ($store::PALETTES as $value => $label)
                            <label data-palette="{{ $value }}" class="store-pill flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2">
                                <input type="radio" name="color_palette" value="{{ $value }}" @checked(old('color_palette', $store->color_palette) === $value)>
                                <span aria-hidden="true" class="store-mark h-4 w-4 rounded-sm"></span>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="min-w-0 rounded-xl border border-stone-200 p-4">
                    @if ($logo = $store->logoUrl())
                        <img src="{{ $logo }}" alt="Mevcut logo" class="mb-3 max-h-16 max-w-full object-contain">
                    @endif
                    <label class="grid gap-2 font-semibold" for="logo">Logo</label>
                    <input class="mt-2 w-full text-sm" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" aria-describedby="logo-help">
                    <p id="logo-help" class="mt-2 text-sm text-stone-600">PNG, JPG veya WebP. En çok 2 MB.</p>
                    @if ($logo)
                        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))> Logoyu kaldır</label>
                    @endif
                </div>
                <div class="min-w-0 rounded-xl border border-stone-200 p-4">
                    @if ($favicon = $store->faviconUrl())
                        <img src="{{ $favicon }}" alt="Mevcut sekme simgesi" class="mb-3 size-8 object-contain">
                    @endif
                    <label class="grid gap-2 font-semibold" for="favicon">Sekme simgesi (favicon)</label>
                    <input class="mt-2 w-full text-sm" type="file" id="favicon" name="favicon" accept="image/png" aria-describedby="favicon-help">
                    <p id="favicon-help" class="mt-2 text-sm text-stone-600">Kare PNG. En çok 512 × 512 piksel ve 256 KB.</p>
                    @if ($favicon)
                        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_favicon" value="1" @checked(old('remove_favicon'))> Sekme simgesini kaldır</label>
                    @endif
                </div>
            </fieldset>
            <fieldset class="store-card grid gap-4 rounded-2xl border bg-white p-5">
                <legend class="px-2 text-lg font-bold">Mağaza koşulları</legend>
                <p class="text-sm text-stone-600">Dolu alanlar mağaza alt bilgisinde yayınlanır.</p>
                @foreach ($store::POLICIES as $policy)
                    <div class="grid gap-1.5">
                        <label class="font-medium" for="{{ $policy['field'] }}">{{ $policy['title'] }}</label>
                        <textarea class="rounded-lg border border-stone-400 px-3 py-2" id="{{ $policy['field'] }}" name="{{ $policy['field'] }}" rows="4" maxlength="16000">{{ old($policy['field'], $store->getAttribute($policy['field'])) }}</textarea>
                    </div>
                @endforeach
            </fieldset>
            <x-submit>Ayarları kaydet</x-submit>
        </form>
    @else
        <dl class="store-card grid max-w-3xl gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
            @foreach ([
                'Mağaza adı' => $store->name, 'Sekme başlığı' => $store->site_title, 'Ana sayfa başlığı' => $store->tagline,
                'Duyuru' => $store->announcement, 'Tanıtım' => $store->intro, 'Ticari unvan' => $store->company_name,
                'E-posta' => $store->contact_email, 'Telefon' => $store->contact_phone, 'Adres' => $store->company_address,
                'Vergi dairesi' => $store->tax_office, 'Vergi kimlik numarası' => $store->tax_number,
                'Renk paleti' => $store::PALETTES[$store->color_palette] ?? 'Okyanus',
                'Yeni müşteri kaydı' => $store->registration_enabled ? 'Açık' : 'Kapalı',
            ] as $label => $value)
                <div><dt class="font-semibold">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line break-words">{{ $value ?: 'Belirtilmedi' }}</dd></div>
            @endforeach
        </dl>
    @endcan
</x-layout>
