<?php

namespace App\Http\Controllers\Apps;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Permission;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;

class PermissionController extends Controller implements HasMiddleware
{
    /**
     * middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:permissions-access', only: ['index']),
            new Middleware('permission:permissions-create', only: ['store']),
            new Middleware('permission:permissions-update', only: ['update']),
            new Middleware('permission:permissions-delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     *
     */
    public function index(): View
    {
        // get all permissions data with paginate
        $permissions = Permission::when(is_string(request()->input('search')) && request()->input('search') !== '', function ($query) {
            $query->where('name', 'like', '%' . request()->input('search') . '%');
        })->latest()->paginate(10)->withQueryString();

        // render view
        return view('pages.apps.permissions.index', compact('permissions'));
    }

    /**
     * Store a newly created resource in storage.
     *
     */
    public function store(Request $request): RedirectResponse
    {
        // validate request
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
        ]);

        // create permissions data
        Permission::create(['name' => $request->name]);

        // render view
        return back()->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Update the specified resource in storage.
     *
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        // Find permission data
        $permission = Permission::findOrFail($id);

        // Validate request
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission),],
        ]);

        // Do not rename permissions still referenced by the application.
        abort_if($request->name !== $permission->name && $this->isCorePermission($permission), 409, 'Permission bawaan tidak boleh diubah.');
        // Update permission data
        $permission->update(['name' => $request->name,]);

        // render view
        return back()->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        abort_if($this->isCorePermission($permission), 409, 'Permission bawaan tidak boleh dihapus.');
        // delete permission
        $permission->delete();

        // render view
        return back()->with('toast_success', 'Data berhasil dihapus');
    }

    private function isCorePermission(Permission $permission): bool
    {
        return in_array($permission->name, [
            'dashboard-access',
            'dashboard-users',
            'dashboard-admin',
            'users-access',
            'users-update-role',
            'users-update',
            'users-delete',
            'permissions-access',
            'permissions-create',
            'permissions-update',
            'permissions-delete',
            'roles-access',
            'roles-create',
            'roles-update',
            'roles-delete',
            'categories-access',
            'categories-create',
            'categories-update',
            'categories-delete',
            'suppliers-access',
            'suppliers-create',
            'suppliers-update',
            'suppliers-delete',
            'products-access',
            'products-create',
            'products-update',
            'products-delete',
            'stocks-access',
            'stocks-create',
            'transactions-access',
            'transactions-admin',
            'transactions-users',
            'orders-access',
            'orders-create',
            'orders-update',
            'orders-delete',
            'orders-users',
            'orders-admin',
            'reports-access',
        ], true);
    }
}
