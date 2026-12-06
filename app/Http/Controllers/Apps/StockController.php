<?php

namespace App\Http\Controllers\Apps;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class StockController extends Controller implements HasMiddleware
{
    /**
     * Define controller middleware.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:stocks-access', only: ['index']),
            new Middleware('permission:stocks-create', only: ['store']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Get all products data with pagination
        $products = Product::with([
            'category',
            'stocks',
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
            ->paginate(10)
            ->withQueryString();

        // Render view
        return view('pages.apps.stocks.index', compact('products'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Product $product, Request $request): RedirectResponse
    {
        // Validate request
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        // Create new stock
        DB::transaction(function () use ($product, $validated) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $locked->stocks()->create([
                'type' => 'in',
                'quantity' => $validated['quantity'],
            ]);
        }, 3);

        // Redirect to previous page
        return back()->with('toast_success', 'Data berhasil disimpan');
    }
}
