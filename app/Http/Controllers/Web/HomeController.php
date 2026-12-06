<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): View
    {
        // Get all products data with pagination
        $products = Product::with([
            'category',
            'supplier',
            'stock' => function ($query) {
                $query->selectRaw("
                    product_id,
                    SUM(
                        CASE
                            WHEN type = 'in' THEN quantity
                            WHEN type = 'out' THEN -quantity
                            ELSE 0
                        END
                    ) AS stock
                ")->groupBy('product_id');
            },
        ])
            ->search('name')
            ->latest()
            ->paginate(9, ['*'], 'products_page')
            ->withQueryString();

        // Get all categories data with pagination
        $categories = Category::withCount('products')
            ->latest()
            ->paginate(9, ['*'], 'categories_page')
            ->withQueryString();

        // Render view
        return view('web.home', compact('products', 'categories'));
    }
}
