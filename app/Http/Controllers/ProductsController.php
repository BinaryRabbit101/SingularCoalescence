<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StoryToys;
use Inertia\Inertia;
use Inertia\Response;

class ProductsController extends Controller
{
    public function index(): Response
    {
        $products = Product::where('published', true)
            ->orderBy('sort_order')
            ->get();

        $props = [
            'products' => $products,
        ];

        if (StoryToys::enabled()) {
            $props['toys'] = StoryToys::products();
        }

        return Inertia::render('Products/Index', $props);
    }
}
