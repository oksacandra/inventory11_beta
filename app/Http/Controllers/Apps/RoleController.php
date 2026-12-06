<?php

namespace App\Http\Controllers\Apps;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Spatie\Permission\Models\Permission;
use Illuminate\Routing\Controllers\Middleware;

class RoleController extends Controller implements HasMiddleware
{

    /**
     * middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:roles-access', only: ['index']),
            new Middleware('permission:roles-create', only: ['create', 'store']),
            new Middleware('permission:roles-update', only: ['edit', 'update']),
            new Middleware('permission:roles-delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // get all role data with paginate
        $roles = Role::when(is_string(request()->input('search')) && request()->input('search') !== '', function ($query) {
            $query->where('name', 'like', '%' . request()->input('search') . '%');
        })->paginate(10)->withQueryString();

        // render view
        return view('pages.apps.roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // get all permissions data
        $permissions = Permission::select('id', 'name')->orderBy('name')->get();

        // render view
        return view('pages.apps.roles.create', compact('permissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        // validate request
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'required|string|distinct|exists:permissions,name'
        ]);

        // create role data
        DB::transaction(function () use ($validated) {
            $role = Role::create(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']);
        });

        // render view
        return to_route('apps.roles.index')->with('toast_success', 'Data berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): View
    {
        // get all permissions data
        $permissions = Permission::select('id', 'name')->orderBy('name')->get();

        // render view
        return view('pages.apps.roles.edit', compact('role', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        // validate request
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'required|string|distinct|exists:permissions,name',
        ]);

        // update role data
        abort_if(in_array($role->name, ['admin', 'customer'], true) && $validated['name'] !== $role->name, 409, 'Nama role bawaan tidak boleh diubah.');
        abort_if($role->name === 'admin' && array_diff(['roles-access', 'roles-update', 'users-access', 'users-update'], $validated['permissions']) !== [], 409, 'Permission inti pengelolaan admin tidak boleh dihapus.');
        DB::transaction(function () use ($role, $validated) {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']);
        });

        // render view
        return to_route('apps.roles.index')->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        // delete role data
        abort_if(in_array($role->name, ['admin', 'customer'], true) || $role->users()->exists(), 409, 'Role bawaan atau role yang masih digunakan tidak dapat dihapus.');
        $role->delete();

        // render view
        return back()->with('toast_success', 'Data berhasil dihapus');
    }
}
