<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** XML sitemap: public pages only (no admin, login or serial number results). */
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $latestProduct = Product::published()->max('updated_at');

            $urls = collect([
                ['loc' => route('home'), 'lastmod' => $latestProduct, 'changefreq' => 'weekly', 'priority' => '1.0'],
                ['loc' => route('products.index'), 'lastmod' => $latestProduct, 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('warranty.show'), 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.7'],
                ['loc' => route('about'), 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.6'],
                ['loc' => route('contact'), 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.6'],
            ]);

            ProductCategory::active()->ordered()->get()->each(fn ($c) => $urls->push([
                'loc' => $c->url(), 'lastmod' => $c->updated_at, 'changefreq' => 'weekly', 'priority' => '0.8',
            ]));

            Product::published()->select(['id', 'slug', 'updated_at', 'image_path'])->orderBy('id')
                ->each(fn ($p) => $urls->push([
                    'loc' => $p->url(), 'lastmod' => $p->updated_at, 'changefreq' => 'monthly', 'priority' => '0.8',
                ]));

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->isProduction() || config('app.env') === 'staging'
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /admin/',
                'Disallow: /warranty-check?',
                'Allow: /',
                '',
                'Sitemap: '.route('sitemap'),
            ]
            : [
                // Non-production environments must never be indexed.
                'User-agent: *',
                'Disallow: /',
            ];

        return response(implode("\n", $lines)."\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
