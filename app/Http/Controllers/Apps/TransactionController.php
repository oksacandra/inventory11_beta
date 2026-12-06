<?php

namespace App\Http\Controllers\Apps;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class TransactionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:transactions-access')];
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $query = Transaction::with(['user', 'details.product'])->withSum('details as total_quantity', 'quantity');

        if (!$user->can('transactions-admin')) {
            abort_unless($user->can('transactions-users'), 403);
            $query->where('user_id', $user->id);
        }

        $transactions = $query->search('invoice')->latest()->paginate(10)->withQueryString();

        return view('pages.apps.transaction', compact('transactions'));
    }
}
