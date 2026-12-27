@props(['index', 'variant' => []])
<fieldset class="grid gap-4 rounded-xl border border-stone-200 p-4 sm:grid-cols-2">
    <legend class="px-2 font-semibold">Varyasyon</legend>
    @if (isset($variant['id']))
        <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant['id'] }}" />
        <input type="hidden" name="variants[{{ $index }}][stock_before]" value="{{ $variant['stock_before'] ?? '' }}" />
    @endif
    <x-field :name="'variants['.$index.'][name]'" label="Seçenek adı" :value="$variant['name'] ?? null" maxlength="120" required />
    <x-field :name="'variants['.$index.'][sku]'" label="SKU" :value="$variant['sku'] ?? null" maxlength="80" required />
    <x-field :name="'variants['.$index.'][price]'" label="Fiyat (TRY)" :value="$variant['price'] ?? null" inputmode="decimal" required />
    <x-field :name="'variants['.$index.'][stock]'" label="Stok" :value="$variant['stock'] ?? null" inputmode="numeric" type="number" min="0" max="2147483647" required />
    @if (!isset($variant['id']))
        <button type="button" data-remove-variant class="w-fit text-sm text-teal-900 underline">Varyasyonu kaldır</button>
    @endif
</fieldset>
