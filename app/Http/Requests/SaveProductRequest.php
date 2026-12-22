<?php

namespace App\Http\Requests;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\Variant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $product = $this->route('product');
        $this->merge(['slug' => $product instanceof Product ? $product->slug : Str::slug($this->string('name'))]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $product = $this->route('product');
        $slug = Rule::unique('products');
        if ($product instanceof Product) {
            $slug->ignore($product);
        }

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', $slug],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'description' => ['nullable', 'string', 'max:15000'],
            'status' => ['required', Rule::in(array_keys(Product::STATUSES))],
            'variants' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'variants.*' => ['required', 'array:id,sku,name,price,stock,stock_before'],
            'variants.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'variants.*.sku' => ['required', 'string', 'max:80', 'regex:/^[a-zA-Z0-9_-]+$/', 'distinct:ignore_case'],
            'variants.*.name' => ['required', 'string', 'max:120'],
            'variants.*.price' => ['required', 'string', 'regex:/^\d{1,9}(?:[,.]\d{1,2})?$/D'],
            'variants.*.stock_before' => ['nullable', 'integer', 'between:0,4294967295'],
            'variants.*.stock' => ['required', 'integer', 'between:0,2147483647'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rows = $validator->validated()['variants'];
            $product = $this->route('product');
            $stored = $product instanceof Product ? $product->variants()->pluck('id')->all() : [];
            $supplied = array_map('intval', array_filter(array_column($rows, 'id')));

            if (array_diff($stored, $supplied) || array_diff($supplied, $stored)) {
                $validator->errors()->add('variants', 'Mevcut varyasyonları koruyun ve yeni varyasyonları ayrı ekleyin.');
            }

            $matches = Variant::query()->whereIn('sku', array_map('strtoupper', array_column($rows, 'sku')))->get()->keyBy('sku');
            foreach ($rows as $index => $row) {
                $match = $matches->get(strtoupper($row['sku']));
                if ($match && $match->id !== (int) ($row['id'] ?? 0)) {
                    $validator->errors()->add("variants.$index.sku", 'Bu SKU başka bir varyasyonda kullanılıyor.');
                }
            }
        }];
    }
}
