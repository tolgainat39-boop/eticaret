@props(['product', 'selectOffer' => false])
@php
    $variant = $product->variants->sortBy('price_minor')->first();
    $available = $product->variants->contains(fn ($option) => $option->stock > 0);
    $cover = $product->coverImage;
    $link = route('catalog.show', ['slug' => $product->slug, 'varyasyon' => $selectOffer ? $variant?->id : null]);
@endphp
<article class="store-product-card overflow-hidden rounded-[1.5rem] border bg-white">
    <a href="{{ $link }}" aria-label="{{ $product->name }}" tabindex="-1" class="store-media relative block overflow-hidden">
        @if ($cover)
            <img src="{{ $cover->url($product->slug) }}" alt="{{ $cover->alt }}" loading="lazy" decoding="async" class="aspect-[5/4] w-full object-cover">
        @else
            <div class="store-media-empty aspect-[5/4]" aria-hidden="true"><span></span></div>
        @endif
        @unless ($available)
            <span class="absolute left-3 top-3 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-stone-700">Tükendi</span>
        @endunless
    </a>
    <div class="p-5">
        <p class="store-ink text-xs font-bold tracking-wide">{{ $product->category->name }}</p>
        <h3 class="mt-1 text-lg font-bold leading-snug tracking-tight">
            <a class="hover:underline" href="{{ $link }}">{{ $product->name }}</a>
        </h3>
        @if ($variant)
            <p class="mt-4 font-bold tracking-tight">{{ $variant->formattedPrice() }}
                @if ($product->variants->count() > 1)<span class="text-xs font-normal text-stone-600">ve üzeri</span>@endif
            </p>
        @endif
    </div>
</article>
