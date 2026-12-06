<?php

namespace App\Http\Controllers\Apps;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:orders-access'),
            new Middleware('permission:orders-create', only: ['store']),
            new Middleware('permission:orders-update', only: ['update']),
            new Middleware('permission:orders-delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Initialize order query
        $query = Order::with(['product.category', 'user']);

        // Check user permissions
        if ($user->can('orders-admin')) {
            $query->with([
                'product.stock' => function ($query) {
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
        } elseif ($user->can('orders-users')) {
            $query->where('user_id', $user->id);
        } else {
            abort(403);
        }

        // Get products data
        $products = Product::select('id', 'name')
            ->orderBy('name')
            ->get();

        // Get orders data with pagination
        $orders = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Render view
        return view(
            'pages.apps.orders.index',
            compact('orders', 'products')
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Check user permission
        abort_unless($user->can('orders-users'), 403);

        // Validate request
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // Create order data
        Order::create([
            'user_id' => $user->id,
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'status' => OrderStatus::Pending,
        ]);

        // Redirect to previous page
        return back()->with(
            'toast_success',
            'Data berhasil disimpan'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        Order $order
    ): RedirectResponse {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Check user permissions
        abort_unless(
            $user->can('orders-admin') ||
            $user->can('orders-users'),
            403
        );

        // Execute database transaction
        DB::transaction(function () use ($request, $order, $user) {

            // Lock order data and get the latest status
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->getKey());

            // Check administrator permission
            if ($user->can('orders-admin')) {

                // Verify pending order
                if ($request->input('action') === 'verify' && $order->status === OrderStatus::Pending) {
                    $order->update([
                        'status' => OrderStatus::Verified,
                    ]);

                // Complete verified order
                } elseif ($request->input('action') === 'complete' && $order->status === OrderStatus::Verified) {
                    // Use the same product lock as checkout.
                    Product::query()->lockForUpdate()->findOrFail($order->product_id);
                    abort_unless($order->quantity >= 1 && floor((float) $order->quantity) == $order->quantity, 409);
                    // Create stock data
                    $stock = Stock::create([
                        'product_id' => $order->product_id,
                        'type' => 'in',
                        'quantity' => $order->quantity,
                    ]);

                    // Ensure stock creation is successful
                    abort_unless($stock->exists, 500);

                    // Update order status
                    abort_unless(
                        $order->update([
                            'status' => OrderStatus::Success,
                        ]),
                        500
                    );
                } else {
                    abort(409, 'Status permintaan tidak dapat diubah.');
                }

            // Check regular user permission
            } elseif ($user->can('orders-users')) {

                // Check order ownership
                abort_unless(
                    $order->user_id == $user->id,
                    403
                );

                // Check order status
                abort_unless(
                    $order->status === OrderStatus::Pending,
                    409,
                    'Permintaan yang sudah diproses tidak dapat diubah.'
                );

                // Validate request
                $validated = $request->validate([
                    'product_id' => 'required|integer|exists:products,id',
                    'quantity' => 'required|integer|min:1',
                ]);

                // Update order data
                $order->update([
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity'],
                ]);
            }
        });

        // Redirect to previous page
        return back()->with(
            'toast_success',
            'Data berhasil disimpan'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(
        Request $request,
        Order $order
    ): RedirectResponse {
        // Get authenticated user
        $user = $request->user();

        abort_if($user === null, 401);

        // Execute database transaction
        DB::transaction(function () use ($order, $user) {

            // Lock order data
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->getKey());

            // Check permission and ownership
            abort_unless(
                $user->can('orders-admin') ||
                (
                    $user->can('orders-users') &&
                    $order->user_id == $user->id
                ),
                403
            );

            // Check order status
            abort_unless(
                $order->status === OrderStatus::Pending,
                409,
                'Permintaan yang sudah diproses tidak dapat dihapus.'
            );

            // Delete order data
            $order->delete();
        });

        // Redirect to previous page
        return back()->with(
            'toast_success',
            'Data berhasil dihapus'
        );
    }
}
