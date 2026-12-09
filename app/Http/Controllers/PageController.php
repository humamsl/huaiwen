<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        seo()->title('About Us – Huaiwen PC Computer Company')
            ->description('Learn about Huaiwen PC, our vision and mission, and our commitment to reliable desktop and all-in-one computers backed by verifiable warranty coverage.')
            ->canonical(route('about'))
            ->breadcrumbs(['About Us' => route('about')]);

        $stats = [
            'categories' => ProductCategory::active()->count(),
            'products' => Product::published()->count(),
        ];

        return view('pages.about', compact('stats'));
    }

    public function contact(Request $request): View
    {
        // Optional product context from "Contact Support" buttons.
        $product = null;
        if ($slug = $request->query('product')) {
            $product = Product::query()->published()->where('slug', (string) $slug)->first();
        }

        seo()->title('Contact Us – Huaiwen PC Sales & Support')
            ->description('Contact Huaiwen PC for product information, technical support and warranty assistance. Find our email, phone and office address.')
            ->canonical(route('contact'))
            ->breadcrumbs(['Contact Us' => route('contact')]);

        if ($product) {
            seo()->robots('noindex, follow');
        }

        return view('pages.contact', compact('product'));
    }
}
