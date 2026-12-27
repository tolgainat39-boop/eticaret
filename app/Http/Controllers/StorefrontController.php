<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Store\StoreSettings;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'store' => StoreSettings::current(),
            'categories' => Category::query()->whereIn('id', Product::query()->published()->select('category_id'))
                ->orderBy('name')->limit(8)->get(),
            'products' => Product::query()->published()->with('category', 'brand', 'variants', 'coverImage')->latest('id')->limit(6)->get(),
        ]);
    }

    public function policy(string $slug): View
    {
        $store = StoreSettings::current();
        $policy = StoreSettings::POLICIES[$slug] ?? abort(404);
        $content = $store->getAttribute($policy['field']);
        abort_unless(is_string($content) && filled($content), 404);

        return view('store-policy', compact('store', 'content') + ['title' => $policy['title']]);
    }

    public function contact(): View
    {
        return view('contact', ['store' => StoreSettings::current()]);
    }
}
