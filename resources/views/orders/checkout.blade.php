<x-layout title="Siparişi tamamla" :store="$store">
    <h1 class="mb-6 text-3xl font-extrabold tracking-tight">Siparişi tamamla</h1>
    <form method="post" action="{{ route('checkout.store') }}" class="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
        @csrf
        <input type="hidden" name="checkout_key" value="{{ $key }}">
        <fieldset class="store-card grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
            <legend class="px-2 text-lg font-bold">Teslimat ve fatura</legend>
            <x-field name="name" label="Ad soyad" :value="auth()->user()?->name" autocomplete="name" maxlength="120" required />
            <x-field name="email" label="E-posta" type="email" :value="auth()->user()?->email" autocomplete="email" maxlength="254" required />
            <x-field name="phone" label="Telefon" type="tel" autocomplete="tel" maxlength="32" required />
            <x-field name="city" label="İl" autocomplete="address-level1" maxlength="80" required />
            <x-field name="district" label="İlçe" autocomplete="address-level2" maxlength="100" required />
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="address" class="font-semibold">Teslimat adresi</label>
                <textarea class="rounded-lg border border-stone-400 px-3 py-2" id="address" name="address" autocomplete="shipping street-address" maxlength="800" rows="3" required>{{ old('address') }}</textarea>
            </div>
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="billing_address" class="font-semibold">Fatura adresi (teslimattan farklıysa)</label>
                <textarea class="rounded-lg border border-stone-400 px-3 py-2" id="billing_address" name="billing_address" autocomplete="billing street-address" maxlength="800" rows="3">{{ old('billing_address') }}</textarea>
            </div>
        </fieldset>
        <section class="store-card rounded-2xl border bg-white p-5">
            <h2 class="text-xl font-bold">Ödeme yöntemi</h2>
            <fieldset class="my-3 grid gap-2">
                <legend class="sr-only">Ödeme yöntemi seçin</legend>
                @foreach ($quote['methods'] as $method => $label)
                    <label class="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-2 text-sm font-semibold">
                        <input type="radio" name="payment_method" value="{{ $method }}" @checked(old('payment_method', array_key_first($quote['methods'])) === $method) required>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
            <ul class="my-4 grid gap-2 text-sm">
                @foreach ($quote['lines'] as $line)
                    <li class="flex justify-between gap-2"><span>{{ $line['quantity'] }} × {{ $line['name'] }} · {{ $line['option_name'] }}</span><strong>{{ \App\Domain\Catalog\Money::formatTry($line['quantity'] * $line['unit_price_minor']) }}</strong></li>
                @endforeach
            </ul>
            <dl class="my-4 grid grid-cols-2 gap-y-2 border-y border-stone-200 py-3">
                <dt>Ürünler</dt><dd class="text-right">{{ \App\Domain\Catalog\Money::formatTry($quote['subtotal']) }}</dd>
                @foreach ($quote['coupons'] as $appliedCoupon)
                    <dt>Kupon {{ $appliedCoupon['code'] }}</dt><dd class="text-right">−{{ \App\Domain\Catalog\Money::formatTry($appliedCoupon['product_discount'] + $appliedCoupon['shipping_discount']) }}</dd>
                @endforeach
                <dt>Kargo</dt><dd class="text-right">{{ \App\Domain\Catalog\Money::formatTry($quote['shipping'] + array_sum(array_column($quote['coupons'], 'shipping_discount'))) }}</dd>
                <dt class="font-bold">Toplam</dt><dd class="text-right font-bold">{{ \App\Domain\Catalog\Money::formatTry($quote['total']) }}</dd>
            </dl>
            <div class="mb-4 flex flex-wrap gap-2 text-sm">
                @foreach ($store::POLICIES as $slug => $policy)
                    <a class="store-ink underline" target="_blank" rel="noopener" href="{{ route('store.policy', $slug) }}">{{ $policy['title'] }}</a>
                @endforeach
            </div>
            <label class="mb-4 flex items-start gap-2 text-sm"><input class="mt-1" type="checkbox" name="accepted_terms" value="1" required> Mesafeli satış, teslimat ve iade koşullarını kabul ediyorum. Gizlilik bildirimini okudum.</label>
            <x-submit>Ödeme yükümlülüğüyle sipariş ver</x-submit>
        </section>
    </form>
</x-layout>
