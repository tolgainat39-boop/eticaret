<?= '<?xml version="1.0" encoding="UTF-8"?>' ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @if ($store !== null)
        <url><loc>{{ \App\Domain\Seo\StoreUrl::route('home') }}</loc></url>
        <url><loc>{{ \App\Domain\Seo\StoreUrl::route('catalog.index') }}</loc></url>
        <url><loc>{{ \App\Domain\Seo\StoreUrl::route('store.contact') }}</loc></url>
        @foreach ($store::POLICIES as $slug => $policy)
            @if (filled($store->getAttribute($policy['field'])))
                <url><loc>{{ \App\Domain\Seo\StoreUrl::route('store.policy', ['slug' => $slug]) }}</loc></url>
            @endif
        @endforeach
    @endif
    @foreach ($products as $product)
        <url>
            <loc>{{ \App\Domain\Seo\StoreUrl::route('catalog.show', ['slug' => $product->slug]) }}</loc>
            <lastmod>{{ $product->updated_at?->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
