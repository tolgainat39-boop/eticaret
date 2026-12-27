<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Brand;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryTree;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\SaveProduct;
use App\Domain\Catalog\StockMovement;
use App\Domain\Store\StoreSettings;
use App\Http\Requests\SaveProductRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        return view('admin.catalog.categories', ['categories' => Category::query()->orderBy('name')->paginate(20), 'tree' => CategoryTree::load()]);
    }

    public function saveCategory(Request $request, ?Category $category = null): RedirectResponse
    {
        $category ??= new Category;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ]);

        try {
            DB::transaction(function () use ($category, $data) {
                StoreSettings::query()->lockForUpdate()->findOrFail(1);
                $tree = CategoryTree::load();
                if ($category->exists && isset($data['parent_id'])
                    && in_array((int) $data['parent_id'], $tree->subtree($category->id), true)) {
                    throw ValidationException::withMessages(['parent_id' => 'Kategori kendi altına veya alt kategorilerinden birine taşınamaz.']);
                }
                $slug = $category->exists ? $category->slug : Str::slug($data['name']);
                validator(['slug' => $slug], ['slug' => ['required', 'max:120', Rule::unique('categories')->ignore($category->getKey())]])->validate();
                $category->fill($data + ['slug' => $slug])->saveOrFail();
            }, 3);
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
        $tree = CategoryTree::load();

        return view('admin.catalog.edit', [
            'product' => $product?->load('variants') ?? new Product,
            'categories' => $tree->options(), 'tree' => $tree,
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
