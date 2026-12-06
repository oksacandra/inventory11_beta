<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    /**
     * Checkout all cart items as one database transaction.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $error = DB::transaction(function () use ($user): ?string {
            $carts = Cart::query()->where('user_id', $user->id)
                ->orderBy('id')->lockForUpdate()->get();

            if ($carts->isEmpty()) {
                return 'Keranjang masih kosong';
            }

            foreach ($carts as $cart) {
                if ($cart->quantity < 1 || floor((float) $cart->quantity) != $cart->quantity) {
                    return 'Terdapat jumlah produk yang tidak valid';
                }
            }

            $productIds = $carts->pluck('product_id')->unique()->sort()->values();
            // All stock-writing controllers lock the product before recording movements.
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');

            $stocks = Stock::query()->whereIn('product_id', $productIds)
                ->selectRaw("product_id, SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END) AS stock")
                ->groupBy('product_id')->toBase()->pluck('stock', 'product_id');

            $requested = $carts->groupBy('product_id')->map(fn ($items) => $items->sum('quantity'));

            foreach ($requested as $id => $quantity) {
                $product = $products->get($id);
                if ($product === null) {
                    return 'Terdapat produk yang sudah tidak tersedia';
                }
                if ($quantity > (float) $stocks->get($id, 0)) {
                    return 'Stok produk ' . $product->name . ' tidak mencukupi';
                }
            }

            // The database unique index is the final protection against invoice collisions.
            do {
                $invoice = 'INV-' . Str::upper(Str::random(8));
            } while (Transaction::where('invoice', $invoice)->exists());

            $transaction = Transaction::create([
                'invoice' => $invoice,
                'user_id' => $user->id,
            ]);

            foreach ($carts as $cart) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $cart->product_id,
                    'quantity' => $cart->quantity,
                ]);

                Stock::create([
                    'product_id' => $cart->product_id,
                    'type' => 'out',
                    'quantity' => $cart->quantity,
                ]);
            }

            Cart::query()->where('user_id', $user->id)
                ->whereIn('id', $carts->modelKeys())->delete();

            return null;
        }, 3);

        if ($error !== null) {
            return back()->with('toast_error', $error);
        }

        return to_route('home')->with('toast_success', 'Terima kasih, pesanan Anda akan diantar oleh pihak gudang');
    }
}
