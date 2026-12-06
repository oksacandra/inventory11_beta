<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Get available product stock.
     */
    private function getAvailableStock(Product $product): int
    {
        $stock = Stock::query()
            ->where('product_id', $product->id)
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN type = 'in' THEN quantity
                            WHEN type = 'out' THEN -quantity
                            ELSE 0
                        END
                    ), 0
                ) AS stock
            ")
            ->toBase()
            ->first();

        return (int) ($stock->stock ?? 0);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Get all carts belonging to authenticated user
        $carts = Cart::with('product')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        // Calculate total quantity
        $grandQuantity = $carts->sum('quantity');

        // Render view
        return view(
            'web.carts.index',
            compact('carts', 'grandQuantity')
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Check available product stock
        if ($this->getAvailableStock($product) < 1) {
            return back()->with(
                'toast_error',
                'Stok produk tidak tersedia'
            );
        }

        // Create cart if product does not already exist
        $cart = $user->carts()->firstOrCreate(
            [
                'product_id' => $product->id,
            ],
            [
                'quantity' => 1,
            ]
        );

        // Check if product already exists in cart
        if (!$cart->wasRecentlyCreated) {
            return back()->with(
                'toast_error',
                'Produk sudah ada di dalam keranjang'
            );
        }

        // Redirect to cart page
        return to_route('cart.index')->with(
            'toast_success',
            'Produk berhasil ditambahkan ke keranjang'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cart $cart): RedirectResponse
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Check cart ownership
        abort_unless($cart->user_id == $user->id, 403);

        // Validate request
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        // Get product data
        $product = Product::findOrFail($cart->product_id);

        // Get available product stock
        $availableStock = $this->getAvailableStock($product);

        // Check available stock
        if ($validated['quantity'] > $availableStock) {
            return back()->with(
                'toast_error',
                'Stok produk tidak mencukupi'
            );
        }

        // Update cart quantity
        $cart->update([
            'quantity' => $validated['quantity'],
        ]);

        // Redirect to previous page
        return back()->with(
            'toast_success',
            'Jumlah produk berhasil diubah'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Cart $cart): RedirectResponse
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Check cart ownership
        abort_unless($cart->user_id == $user->id, 403);

        // Delete cart data
        $cart->delete();

        // Redirect to previous page
        return back()->with(
            'toast_success',
            'Produk berhasil dikeluarkan dari keranjang'
        );
    }
}
