<x-layout title="Sipariş ayarları" :store="$store">
    <x-admin-nav />
    <h1 class="mb-5 text-3xl font-extrabold tracking-tight">Sipariş ayarları</h1>
    <form method="post" action="{{ route('admin.checkout.update') }}" class="store-card grid max-w-xl gap-5 rounded-2xl border bg-white p-5">
        @csrf
        @method('PUT')
        @unless ($store->hasCheckoutPolicies())
            <p class="text-sm text-stone-700">Sipariş açmadan önce <a class="store-ink underline" href="{{ route('admin.settings') }}">firma bilgilerini, teslimat, iade, satış ve gizlilik metinlerini</a> tamamlayın.</p>
        @endunless
        <label class="flex items-center gap-2 font-semibold">
            <input type="hidden" name="cash_on_delivery_enabled" value="0">
            <input type="checkbox" name="cash_on_delivery_enabled" value="1" @checked(old('cash_on_delivery_enabled', $store->cash_on_delivery_enabled))>
            Kapıda ödemeyle sipariş al
        </label>
        <x-field name="shipping_fee" label="Sabit kargo ücreti (₺)" :value="\App\Domain\Catalog\Money::decimal($store->shipping_fee_minor)" inputmode="decimal" required />
        <x-field name="free_shipping" label="Ücretsiz kargo alt sınırı (₺)" :value="$store->free_shipping_minor === null ? null : \App\Domain\Catalog\Money::decimal($store->free_shipping_minor)" inputmode="decimal" />
        <x-submit>Sipariş ayarlarını kaydet</x-submit>
    </form>
    @can('manage-team')
        <form method="post" action="{{ route('admin.checkout.bank') }}" class="store-card mt-6 grid max-w-xl gap-4 rounded-2xl border bg-white p-5">
            @csrf
            @method('PUT')
            <h2 class="text-xl font-extrabold">Havale / EFT</h2>
            @if ($account = $store->bank_account)
                <p class="text-sm">Kayıtlı hesap: {{ $account['bank'] }} · IBAN sonu {{ substr($account['iban'], -4) }}</p>
            @endif
            <label class="flex items-center gap-2 font-semibold">
                <input type="hidden" name="bank_transfer_enabled" value="0">
                <input type="checkbox" name="bank_transfer_enabled" value="1" @checked(old('bank_transfer_enabled', $store->bank_transfer_enabled))>
                Havale ile sipariş al
            </label>
            <p class="text-sm text-stone-600">Hesap eklemek veya değiştirmek için aşağıdaki alanları doldurun. Önceki siparişler, oluşturuldukları sırada kaydedilen hesaba bağlı kalır.</p>
            <x-field name="bank_name" label="Banka adı" maxlength="120" />
            <x-field name="beneficiary" label="Ticari hesap unvanı" maxlength="150" />
            <label class="grid gap-1.5 font-semibold" for="iban">Türkiye IBAN</label>
            <input id="iban" name="iban" type="text" maxlength="40" autocomplete="off" class="rounded-lg border border-stone-300 px-3 py-2">
            <label class="flex items-start gap-2 text-sm"><input class="mt-1" type="checkbox" name="confirmed_account" value="1"> Yeni hesabın unvanını ve IBAN’ını banka kaydından doğruladım.</label>
            <x-submit>Havale ayarlarını kaydet</x-submit>
        </form>
    @endcan
</x-layout>
