<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Brand;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\Money;
use App\Domain\Catalog\Product;
use App\Domain\Seo\StoreUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:newest,price-asc,price-desc'],
            'in_stock' => ['nullable', 'boolean'],
        ]);
        $search = $filters['q'] ?? null;
        $category = $filters['category'] ?? null;
        $brand = $filters['brand'] ?? null;
        $sort = $filters['sort'] ?? 'newest';
        $inStock = (bool) ($filters['in_stock'] ?? false);
        $query = Product::query()->published()->with('category', 'brand', 'variants', 'coverImage')
            ->when($inStock, fn (Builder $query) => $query->whereHas('variants', fn (Builder $variants) => $variants->where('stock', '>', 0)))
            ->when($category !== null, fn (Builder $query) => $query->whereRelation('category', 'slug', $category))
            ->when($brand !== null, fn (Builder $query) => $query->whereRelation('brand', 'slug', $brand))
            ->when($search !== null, function (Builder $query) use ($search) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search ?? '').'%';
                $query->where(fn (Builder $query) => $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern]))
                    ->orWhereHas('variants', fn (Builder $variants) => $variants->whereRaw("LOWER(sku) LIKE LOWER(?) ESCAPE '!'", [$pattern])));
            });

        if ($sort !== 'newest') {
            $query->withMin('variants', 'price_minor')
                ->orderBy('variants_min_price_minor', $sort === 'price-asc' ? 'asc' : 'desc');
        }

        $products = $query->latest('id')->paginate(12)->withQueryString();

        return view('catalog.index', [
            'products' => $products, 'search' => $search, 'category' => $category, 'sort' => $sort, 'inStock' => $inStock,
            'brand' => $brand,
            'brands' => Brand::query()->whereIn('id', Product::query()->published()->select('brand_id'))->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $product = Product::query()->published()->with(['category', 'brand', 'variants', 'images' => fn ($query) => $query->orderBy('position')->orderBy('id')])->where('slug', $slug)->firstOrFail();

        $variantId = $request->integer('varyasyon');
        $selected = $product->variants->firstWhere('id', $variantId)
            ?? $product->variants->first(fn ($variant) => $variant->stock > 0)
            ?? $product->variants->first();
        $image = $product->images->firstWhere('file_key', $request->string('gorsel')->toString())
            ?? $product->images->firstWhere('variant_id', $selected?->id)
            ?? $product->images->first();
        $related = Product::query()->published()->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)->with('category', 'brand', 'variants', 'coverImage')->latest('id')->limit(3)->get();

        $canonical = StoreUrl::route('catalog.show', ['slug' => $product->slug]);
        $description = $product->description ? Str::limit(Str::squish(strip_tags($product->description)), 160) : null;
        $offers = $product->variants->map(fn ($variant) => [
            '@type' => 'Offer',
            'url' => $canonical,
            'sku' => $variant->sku,
            'price' => Money::decimal($variant->price_minor),
            'priceCurrency' => 'TRY',
            'availability' => $variant->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ])->all();

        $structured = json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'description' => $description,
            'offers' => $offers,
            'image' => $product->images->map(fn ($item) => StoreUrl::route('catalog.image', [
                'slug' => $product->slug, 'key' => $item->file_key,
            ]))->all(),
        ]), JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP);

        return view('catalog.show', compact('product', 'canonical', 'description', 'structured', 'selected', 'image', 'related'));
    }
}
