<?php

namespace App\Http\Controllers\Apps;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class SupplierController extends Controller implements HasMiddleware
{
    /**
     * middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:suppliers-access', only: ['index']),
            new Middleware('permission:suppliers-create', only: ['create', 'store']),
            new Middleware('permission:suppliers-update', only: ['edit', 'update']),
            new Middleware('permission:suppliers-delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // get all suppliers data with paginate
        $suppliers = Supplier::search('name')->latest()->paginate(10)->withQueryString();

        // render view
        return view('pages.apps.suppliers.index', compact('suppliers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // render view
        return view('pages.apps.suppliers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SupplierRequest $request): RedirectResponse
    {
        // create supplier data
        Supplier::create([
            'name' => $request->name,
            'telp' => $request->telp,
            'address' => $request->address,
        ]);

        // render view
        return to_route('apps.suppliers.index')->with('toast_success', 'Data berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier): View
    {
        // render view
        return view('pages.apps.suppliers.edit', compact('supplier'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        // update supplier data
        $supplier->update([
            'name' => $request->name,
            'telp' => $request->telp,
            'address' => $request->address,
        ]);

        // render view
        return to_route('apps.suppliers.index')->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        if (\App\Models\Product::where('supplier_id', $supplier->id)->exists()) {
            return back()->with('toast_error', 'Supplier masih digunakan oleh produk');
        }

        // delete supplier data
        $supplier->delete();

        // render view
        return back()->with('toast_success', 'Data berhasil dihapus');
    }
}
