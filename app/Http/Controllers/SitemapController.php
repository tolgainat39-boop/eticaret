<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Product;
use App\Domain\Store\StoreSettings;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    private const PAGE_SIZE = 10000;

    public function index(): Response
    {
        $pages = max(1, (int) ceil(Product::query()->published()->count() / self::PAGE_SIZE));

        return response()->view('seo.sitemap-index', ['pages' => $pages], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function products(int $page): Response
    {
        abort_if($page < 1 || $page > max(1, (int) ceil(Product::query()->published()->count() / self::PAGE_SIZE)), 404);
        $products = Product::query()->published()->orderBy('id')->forPage($page, self::PAGE_SIZE)->get(['slug', 'updated_at']);

        return response()->view('seo.sitemap-products', [
            'products' => $products, 'store' => $page === 1 ? StoreSettings::current() : null,
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        return response()->view('seo.robots', [], 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
