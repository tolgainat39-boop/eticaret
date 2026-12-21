@props(['product'])
@php($variant = $product->variants->sortBy('price_minor')->first())
<article class="store-card flex min-h-44 flex-col rounded-2xl border bg-white p-5 transition-shadow hover:shadow-md">
    <p class="store-ink text-sm font-semibold">{{ $product->category->name }}</p>
    <h2 class="mt-2 text-xl font-bold tracking-tight">
        <a class="hover:underline" href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a>
    </h2>
    @if ($variant)
        <p class="mt-auto pt-5 font-semibold">{{ $variant->formattedPrice() }} @if ($product->variants->count() > 1)<span class="text-sm font-normal text-stone-600">ve üzeri</span>@endif</p>
    @endif
</article>
