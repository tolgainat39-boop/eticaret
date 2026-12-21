<?= '<?xml version="1.0" encoding="UTF-8"?>' ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @if ($firstPage)
        <url><loc>{{ \App\Domain\Seo\StoreUrl::route('home') }}</loc></url>
        <url><loc>{{ \App\Domain\Seo\StoreUrl::route('catalog.index') }}</loc></url>
    @endif
    @foreach ($products as $product)
        <url>
            <loc>{{ \App\Domain\Seo\StoreUrl::route('catalog.show', ['slug' => $product->slug]) }}</loc>
            <lastmod>{{ $product->updated_at?->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
