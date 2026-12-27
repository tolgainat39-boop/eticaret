<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Brand;
use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\Money;
use App\Domain\Catalog\Product;
use App\Domain\Seo\StoreUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
            'min_price' => ['nullable', 'string', 'regex:/^\d{1,9}(?:[.,]\d{1,2})?$/D'],
            'max_price' => ['nullable', 'string', 'regex:/^\d{1,9}(?:[.,]\d{1,2})?$/D'],
        ]);
        $search = $filters['q'] ?? null;
        $category = $filters['category'] ?? null;
        $brand = $filters['brand'] ?? null;
        $sort = $filters['sort'] ?? 'newest';
        $inStock = (bool) ($filters['in_stock'] ?? false);
        $tree = CategoryTree::load();
        $minPrice = isset($filters['min_price']) ? Money::fromDecimal($filters['min_price']) : null;
        $maxPrice = isset($filters['max_price']) ? Money::fromDecimal($filters['max_price']) : null;
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw ValidationException::withMessages(['max_price' => 'Üst fiyat sınırı alt sınırdan düşük olamaz.']);
        }

        $matchingVariants = fn ($variants) => $variants
            ->when($inStock, fn (Builder $variant) => $variant->where('stock', '>', 0))
            ->when($minPrice !== null, fn (Builder $variant) => $variant->where('price_minor', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $variant) => $variant->where('price_minor', '<=', $maxPrice));

        $query = Product::query()->published()->with(['category', 'brand', 'coverImage', 'variants' => $matchingVariants])
            ->when($inStock || $minPrice !== null || $maxPrice !== null, fn (Builder $query) => $query->whereHas('variants', $matchingVariants))
            ->when($category !== null, fn (Builder $query) => $query->whereIntegerInRaw('category_id', $tree->matchingSlug($category ?? '')))
            ->when($brand !== null, fn (Builder $query) => $query->whereRelation('brand', 'slug', $brand))
            ->when($search !== null, function (Builder $query) use ($search) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search ?? '').'%';
                $query->where(fn (Builder $query) => $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern]))
                    ->orWhereHas('variants', fn (Builder $variants) => $variants->whereRaw("LOWER(sku) LIKE LOWER(?) ESCAPE '!'", [$pattern])));
            });

        if ($sort !== 'newest') {
            $query->withMin(['variants' => $matchingVariants], 'price_minor')
                ->orderBy('variants_min_price_minor', $sort === 'price-asc' ? 'asc' : 'desc');
        }

        $products = $query->latest('id')->paginate(12)->withQueryString();

        return view('catalog.index', [
            'products' => $products, 'search' => $search, 'category' => $category, 'sort' => $sort, 'inStock' => $inStock,
            'brand' => $brand,
            'brands' => Brand::query()->whereIn('id', Product::query()->published()->select('brand_id'))->orderBy('name')->get(),
            'categories' => $tree->options(), 'tree' => $tree,
            'minPrice' => $filters['min_price'] ?? null, 'maxPrice' => $filters['max_price'] ?? null,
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

        $categoryTrail = CategoryTree::load()->trail($product->category_id);

        return view('catalog.show', compact('product', 'canonical', 'description', 'structured', 'selected', 'image', 'related', 'categoryTrail'));
    }
}
