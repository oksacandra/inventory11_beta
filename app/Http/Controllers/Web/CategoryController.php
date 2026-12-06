<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Get all categories data
        $categories = Category::withCount('products')
            ->latest()
            ->search('name')
            ->get();

        // Render view
        return view('web.categories.index', compact('categories'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category): View
    {
        // Get products by category with available stock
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
            ->where('category_id', $category->id)
            ->latest()
            ->search('name')
            ->get();

        // Render view
        return view(
            'web.categories.show',
            compact('products', 'category')
        );
    }
}
