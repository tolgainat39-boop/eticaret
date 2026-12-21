<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProductImageController extends Controller
{
    public function index(Product $product): View
    {
        return view('admin.catalog.images', [
            'product' => $product,
            'variants' => $product->variants()->orderBy('id')->get(),
            'images' => $product->images()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['required', 'string', 'max:150'],
            'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:max_width=3200,max_height=3200'],
        ]);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile, 422);

        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw ValidationException::withMessages(['image' => 'Görsel biçimi desteklenmiyor.']),
        };
        $key = Str::lower((string) Str::ulid()).'.'.$extension;
        $disk = Storage::disk('local');
        if ($disk->putFileAs('catalog-images', $file, $key) === false) {
            throw ValidationException::withMessages(['image' => 'Görsel kaydedilemedi.']);
        }

        try {
            DB::transaction(function () use ($product, $data, $key) {
                $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
                if ($locked->images()->count() >= 8) {
                    throw ValidationException::withMessages(['image' => 'Bir ürüne en çok sekiz görsel eklenebilir.']);
                }

                $locked->images()->create(['file_key' => $key, 'alt' => $data['alt'], 'position' => 1]);
            });
        } catch (Throwable $exception) {
            $disk->delete('catalog-images/'.$key);

            throw $exception;
        }

        return to_route('admin.catalog.images', $product)->with('notice', 'Ürün görseli eklendi.');
    }

    public function update(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['required', 'string', 'max:150'],
            'cover' => ['sometimes', 'boolean'],
            'variant_id' => ['sometimes', 'nullable', 'integer', Rule::exists('variants', 'id')->where('product_id', $product->id)],
        ]);
        DB::transaction(function () use ($product, $image, $data, $request) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $target = $locked->images()->findOrFail($image->id);
            if ($request->boolean('cover')) {
                $locked->images()->where('position', 0)->update(['position' => 1]);
                $target->position = 0;
            }
            $target->alt = $data['alt'];
            if (array_key_exists('variant_id', $data)) {
                $target->variant_id = $data['variant_id'];
            }
            $target->saveOrFail();
        });

        return to_route('admin.catalog.images', $product)->with('notice', 'Görsel ayarları kaydedildi.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        $key = DB::transaction(function () use ($product, $image) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $target = $locked->images()->findOrFail($image->id);
            $target->delete();

            return $target->file_key;
        });
        Storage::disk('local')->delete('catalog-images/'.$key);

        return to_route('admin.catalog.images', $product)->with('notice', 'Görsel kaldırıldı.');
    }

    public function show(string $slug, string $key): StreamedResponse
    {
        $image = Product::query()->published()->where('slug', $slug)->firstOrFail()
            ->images()->where('file_key', $key)->firstOrFail();

        return $this->response($image, 'public, max-age=300');
    }

    public function preview(Product $product, ProductImage $image): StreamedResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        return $this->response($image, 'private, no-store');
    }

    private function response(ProductImage $image, string $cache): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = 'catalog-images/'.$image->file_key;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => match (pathinfo($image->file_key, PATHINFO_EXTENSION)) {
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'webp' => 'image/webp',
                default => abort(404),
            },
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cache,
        ]);
    }
}
