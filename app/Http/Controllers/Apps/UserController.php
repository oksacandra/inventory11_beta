<?php

namespace App\Http\Controllers\Apps;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users-access', only: ['index']),
            new Middleware('permission:users-update', only: ['update']),
            new Middleware('permission:users-delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // get all user data with paginate
        $users = User::with('roles')->search('name')->latest()->paginate(10)->withQueryString();

        // get all role data
        $roles = Role::select('id', 'name')->orderBy('name')->get();

        // render view
        return view('pages.apps.users.index', compact('users', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        // sync role users
        abort_if($user->id === $request->user()->id, 403);
        abort_if($user->hasRole('admin') && User::role('admin')->count() <= 1, 409, 'Administrator terakhir tidak boleh diubah.');
        $validated = $request->validate([
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|string|distinct|exists:roles,name',
        ]);
        $user->syncRoles($validated['roles']);

        // render view
        return back()->with('toast_success', 'Data berhasil disimpan.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id() || ($user->hasRole('admin') && User::role('admin')->count() <= 1) || \App\Models\Order::where('user_id', $user->id)->exists() || \App\Models\Transaction::where('user_id', $user->id)->exists()) {
            return back()->with('toast_error', 'User sedang login atau memiliki riwayat transaksi/permintaan');
        }

        // delete user data
        $user->delete();

        // render view
        return back()->with('toast_success', 'Data berhasil dihapus.');
    }
}
