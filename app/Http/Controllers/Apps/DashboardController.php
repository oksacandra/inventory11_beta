<?php

namespace App\Http\Controllers\Apps;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:dashboard-access')];
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $admin = $user->can('dashboard-admin');
        abort_unless($admin || $user->can('dashboard-users'), 403);

        $categories = Category::count();
        $suppliers = Supplier::count();
        $products = Product::count();
        $customers = User::whereHas('roles', fn ($query) => $query->where('name', 'customer'))->count();

        $orders = Order::query()->when(!$admin, fn ($q) => $q->where('user_id', $user->id))->count();
        $transactions = Transaction::query()->when(!$admin, fn ($q) => $q->where('user_id', $user->id))->count();
        $pendingOrders = $admin ? Order::where('status', OrderStatus::Pending->value)->count() : 0;
        $outgoingQuantity = Stock::where('type', 'out')->sum('quantity');
        $transactionThisMonth = Stock::where('type', 'out')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('quantity');

        $balance = "SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END)";
        $productsOutStock = Product::with(['category', 'stock' => function ($query) use ($balance) {
            $query->selectRaw("product_id, {$balance} AS total_quantity")->groupBy('product_id');
        }])->where(function ($query) use ($balance) {
            $query->whereDoesntHave('stocks')->orWhereHas('stocks', function ($query) use ($balance) {
                $query->select('product_id')->groupBy('product_id')->havingRaw("{$balance} <= ?", [10]);
            });
        })->orderBy('name')->paginate(10)->withQueryString();

        $bestProduct = TransactionDetail::query()
            ->join('products', 'products.id', '=', 'transaction_details.product_id')
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->when(!$admin, fn ($q) => $q->where('transactions.user_id', $user->id))
            ->selectRaw('products.name, SUM(transaction_details.quantity) AS total')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total')->limit(5)->get();
        $label = $bestProduct->pluck('name')->all();
        $total = $bestProduct->pluck('total')->map(fn ($value) => (float) $value)->all();

        return view('apps.dashboard', compact('categories', 'suppliers', 'products', 'customers',
            'transactions', 'transactionThisMonth', 'productsOutStock', 'bestProduct', 'total', 'label',
            'orders', 'pendingOrders', 'outgoingQuantity'));
    }
}
