<form method="post" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="store-card grid gap-4 rounded-2xl border bg-white p-5 sm:grid-cols-2">
    @csrf
    @if ($coupon->exists)
        @method('PUT')
    @endif
    <x-field name="code" label="Kupon kodu" :value="$coupon->code" :readonly="$coupon->coupon_batch_id !== null" maxlength="32" />
    <div class="grid gap-1">
        <label for="kind" class="font-semibold">İndirim türü</label>
        <select id="kind" name="kind" class="rounded-lg border border-stone-300 px-3 py-2">
            @foreach ($coupon::KINDS as $value => $label)
                <option value="{{ $value }}" @selected(old('kind', $coupon->kind) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <p class="text-sm text-stone-600 sm:col-span-2">Kod boş bırakılırsa güvenli bir kod üretilir. Seçtiğiniz tür için ilgili tutar veya yüzde alanını kullanın.</p>
    <x-field name="fixed_value" label="Sabit indirim (₺)" inputmode="decimal" :value="$coupon->kind === 'fixed' ? \App\Domain\Catalog\Money::decimal($coupon->value) : null" />
    <x-field name="percent" label="Yüzde (1–100)" type="number" min="1" max="100" :value="$coupon->kind === 'percent' ? $coupon->value : null" />
    <x-field name="minimum" label="En düşük sepet tutarı (₺)" inputmode="decimal" :value="$coupon->minimum_minor === null ? null : \App\Domain\Catalog\Money::decimal($coupon->minimum_minor)" />
    <x-field name="maximum" label="En yüksek sepet tutarı (₺)" inputmode="decimal" :value="$coupon->maximum_minor === null ? null : \App\Domain\Catalog\Money::decimal($coupon->maximum_minor)" />
    <x-field name="minimum_quantity" label="En az uygun ürün adedi" type="number" min="1" max="9999" :value="$coupon->minimum_quantity" />
    <x-field name="maximum_discount" label="Ürün indirimi üst sınırı (₺)" inputmode="decimal" :value="$coupon->maximum_discount_minor === null ? null : \App\Domain\Catalog\Money::decimal($coupon->maximum_discount_minor)" />
    <x-field name="limit_total" label="Toplam kullanım sınırı" type="number" min="1" max="100000" :value="$coupon->limit_total" :readonly="$coupon->coupon_batch_id !== null" />
    <x-field name="limit_per_customer" label="Hesap başına kullanım sınırı" type="number" min="1" max="100000" :value="$coupon->limit_per_customer" />
    <x-field name="customer_email" label="Belirli müşterinin kayıtlı e-postası" type="email" :value="$customerEmail ?? null" />
    <div class="grid gap-1">
        <label for="customer_group_id" class="font-semibold">Müşteri grubu</label>
        <select id="customer_group_id" name="customer_group_id" class="rounded-lg border border-stone-300 px-3 py-2">
            <option value="">Grup sınırı yok</option>
            @foreach ($customerGroups as $id => $name)
                <option value="{{ $id }}" @selected((string) old('customer_group_id', $coupon->customer_group_id) === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        @error('customer_group_id')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <p class="self-end text-sm text-stone-600">Hesaba veya gruba atanmış ya da hesap kullanım sınırı olan kuponlar giriş gerektirir.</p>
    <x-field name="starts_at" label="Başlangıç (TSİ)" type="datetime-local" :value="$coupon->starts_at?->setTimezone('Europe/Istanbul')->format('Y-m-d\TH:i')" />
    <x-field name="ends_at" label="Bitiş (TSİ)" type="datetime-local" :value="$coupon->ends_at?->setTimezone('Europe/Istanbul')->format('Y-m-d\TH:i')" />
    <label class="flex items-center gap-2 sm:col-span-2">
        <input type="hidden" name="first_purchase_only" value="0">
        <input type="checkbox" name="first_purchase_only" value="1" @checked(old('first_purchase_only', $coupon->first_purchase_only ?? false)) aria-describedby="first-purchase-help"> Yalnızca ilk sipariş
    </label>
    <p id="first-purchase-help" class="text-sm text-stone-600 sm:col-span-2">Giriş gerekir. İptal edilmemiş bir siparişi olan hesap bu kuponu kullanamaz.</p>
    <label class="flex items-center gap-2 sm:col-span-2">
        <input type="hidden" name="combinable" value="0">
        <input type="checkbox" name="combinable" value="1" @checked(old('combinable', $coupon->combinable ?? false)) aria-describedby="combine-help"> Başka kuponlarla birlikte kullanılabilir
    </label>
    <p id="combine-help" class="text-sm text-stone-600 sm:col-span-2">Birlikte kullanılacak her kupon için bu ayar açık olmalıdır. Sepette en fazla beş kod ve bir kargo kuponu kullanılabilir. Ürün indirimleri girilme sırasıyla kalan tutara uygulanır.</p>
    <fieldset class="grid gap-3 rounded-lg border p-3 sm:col-span-2 sm:grid-cols-2" aria-describedby="coupon-scope-help">
        <legend class="px-1 font-semibold">Ürün kapsamı</legend>
        <p id="coupon-scope-help" class="text-sm text-stone-600 sm:col-span-2">SKU kodlarını virgül veya yeni satırla ayırın. Dahil listeleri boşsa tüm ürünler uygundur. Doluysa SKU veya kategori eşleşmesi yeterlidir. Hariç kuralları önceliklidir. Kategoriler alt kategorilerini de kapsar.</p>
        @foreach (['include_skus' => ['Dahil SKU kodları', $includedSkus], 'exclude_skus' => ['Hariç SKU kodları', $excludedSkus]] as $field => [$label, $codes])
            <div class="grid gap-1">
                <label for="{{ $field }}" class="font-semibold">{{ $label }}</label>
                <textarea id="{{ $field }}" name="{{ $field }}" maxlength="8192" rows="3" class="rounded-lg border border-stone-300 px-3 py-2">{{ old($field, $codes) }}</textarea>
                @error($field)<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        @endforeach
        @foreach (['include_categories' => 'Dahil kategoriler', 'exclude_categories' => 'Hariç kategoriler'] as $field => $label)
            <div class="grid gap-1">
                <label for="{{ $field }}" class="font-semibold">{{ $label }}</label>
                <select id="{{ $field }}" name="{{ $field }}[]" multiple size="5" class="rounded-lg border border-stone-300 px-3 py-2">
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected(in_array($id, (array) old($field, $errors->any() ? [] : ($coupon->product_rules[$field] ?? []))))>{{ $name }}</option>
                    @endforeach
                </select>
                @error($field)<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                @error($field.'.*')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </fieldset>
    <label class="flex items-center gap-2 sm:col-span-2">
        <input type="hidden" name="enabled" value="0">
        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $coupon->enabled ?? true))> Kupon etkin
    </label>
    <x-submit>Kuponu kaydet</x-submit>
</form>
