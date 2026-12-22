<?php

namespace App\Domain\Catalog;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveProduct
{
    /**
     * @param  array<string, mixed>  $productData
     * @param  list<array{id?: int|null, sku: string, name: string, price: string, stock: int, stock_before?: int|null}>  $variants
     */
    public function execute(User $actor, Product $product, array $productData, array $variants): Product
    {
        return DB::transaction(function () use ($actor, $product, $productData, $variants) {
            if ($product->exists) {
                $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            }
            $storedIds = $product->exists ? $product->variants()->pluck('id')->all() : [];
            $submittedIds = array_map('intval', array_filter(array_column($variants, 'id')));
            if (array_diff($storedIds, $submittedIds) || array_diff($submittedIds, $storedIds)) {
                throw ValidationException::withMessages(['variants' => 'Varyasyon listesi değişti. Sayfayı yenileyip tekrar deneyin.']);
            }
            $product->fill($productData)->saveOrFail();

            foreach ($variants as $index => $row) {
                $variant = isset($row['id']) ? $product->variants()->lockForUpdate()->find($row['id']) : $product->variants()->make();
                if ($variant === null) {
                    throw ValidationException::withMessages(["variants.$index.id" => 'Varyasyon bu ürüne ait olmalıdır.']);
                }

                $previousStock = (int) $variant->stock;
                if ($variant->exists && isset($row['stock_before']) && (int) $row['stock_before'] !== $previousStock) {
                    throw ValidationException::withMessages(["variants.$index.stock" => 'Stok başka bir işlemle değişti. Sayfayı yenileyip tekrar deneyin.']);
                }
                $variant->fill([
                    'sku' => strtoupper($row['sku']),
                    'name' => $row['name'],
                    'price_minor' => Money::fromDecimal($row['price']),
                    'stock' => $row['stock'],
                ])->saveOrFail();

                if ($previousStock !== (int) $variant->stock) {
                    DB::table('stock_movements')->insert([
                        'variant_id' => $variant->id,
                        'user_id' => $actor->id,
                        'previous_stock' => $previousStock,
                        'new_stock' => $variant->stock,
                        'created_at' => now(),
                    ]);
                }
            }

            return $product;
        });
    }
}
