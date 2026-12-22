<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Brand;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\SaveProduct;
use App\Domain\Catalog\StockMovement;
use App\Http\Requests\SaveProductRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.index', [
            'products' => Product::query()->with('category')->withCount('variants')->latest('id')->paginate(20),
        ]);
    }

    public function categories(): View
    {
        return view('admin.catalog.categories', ['categories' => Category::query()->orderBy('name')->paginate(20)]);
    }

    public function saveCategory(Request $request, ?Category $category = null): RedirectResponse
    {
        $category ??= new Category;
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $slug = $category->exists ? $category->slug : Str::slug($data['name']);
        validator(['slug' => $slug], ['slug' => ['required', 'max:120', Rule::unique('categories')->ignore($category->getKey())]])->validate();

        try {
            $category->fill($data + ['slug' => $slug])->saveOrFail();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu kategori adresi zaten kullanılıyor.']);
        }

        return to_route('admin.catalog.categories')->with('notice', 'Kategori kaydedildi.');
    }

    public function brands(): View
    {
        return view('admin.catalog.brands', ['brands' => Brand::query()->orderBy('name')->paginate(20)]);
    }

    public function saveBrand(Request $request, ?Brand $brand = null): RedirectResponse
    {
        $brand ??= new Brand;
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $slug = $brand->exists ? $brand->slug : Str::slug($data['name']);
        validator(['slug' => $slug], ['slug' => ['required', 'max:120', Rule::unique('brands')->ignore($brand->getKey())]])->validate();
        try {
            $brand->fill($data + ['slug' => $slug])->saveOrFail();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Bu marka adresi zaten kullanılıyor.']);
        }

        return to_route('admin.catalog.brands')->with('notice', 'Marka kaydedildi.');
    }

    public function edit(?Product $product = null): View
    {
        return view('admin.catalog.edit', [
            'product' => $product?->load('variants') ?? new Product,
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'movements' => $product === null ? null : StockMovement::query()->with('variant')
                ->whereRelation('variant', 'product_id', $product->id)->latest('id')->paginate(15),
        ]);
    }

    public function save(SaveProductRequest $request, SaveProduct $service, ?Product $product = null): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        try {
            $saved = $service->execute($actor, $product ?? new Product, $request->safe()->except('variants'), $request->validated('variants'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['variants' => 'Ürün adresi veya varyasyon SKU değeri zaten kullanılıyor.']);
        }

        return to_route('admin.catalog.edit', $saved)->with('notice', 'Ürün kaydedildi.');
    }
}
