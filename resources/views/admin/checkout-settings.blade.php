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
</x-layout>
