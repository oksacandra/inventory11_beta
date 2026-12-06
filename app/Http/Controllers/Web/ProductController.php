<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Get all products data with available stock
        $products = Product::with([
            'supplier',
            'category',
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
            ->get();

        // Render view
        return view('web.products.index', compact('products'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): View
    {
        // Load product relationships with available stock
        $product->load([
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
        ]);

        // Render view
        return view('web.products.show', compact('product'));
    }
}
