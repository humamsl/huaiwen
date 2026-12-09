<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Product::query()
            ->published()
            ->featured()
            ->with(['category', 'specifications'])
            ->sorted('featured')
            ->take(6)
            ->get();

        if ($featured->count() < 3) {
            $featured = Product::query()->published()->with(['category', 'specifications'])
                ->sorted('newest')->take(6)->get();
        }

        $categories = ProductCategory::query()->active()->ordered()
            ->withCount(['products as published_count' => fn ($q) => $q->published()])
            ->get();

        seo()->title(setting('seo_default_title'), raw: true)
            ->description(setting('seo_default_description'))
            ->canonical(route('home'));

        return view('pages.home', compact('featured', 'categories'));
    }
}
