<?php

namespace App\Http\Controllers\Apps;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Traits\HasImage;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class ProductController extends Controller implements HasMiddleware
{
    /**
     * call trait HasImage
    */
    use HasImage;

    /**
     * path productss image
     */
    private string $path = 'products/';

    /**
     * middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:products-access', only : ['index']),
            new Middleware('permission:products-create', only : ['create', 'store']),
            new Middleware('permission:products-update', only : ['edit', 'update']),
            new Middleware('permission:products-delete', only : ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // get all products data with paginate
        $products = Product::with('category', 'supplier')->search('name')->latest()->paginate(10)->withQueryString();

        // render view
        return view('pages.apps.products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // get all categories data
        $categories = Category::select('id', 'name')->orderBy('name')->get();

        // get all suppliers data
        $suppliers = Supplier::select('id', 'name')->orderBy('name')->get();

        // render view
        return view('pages.apps.products.create', compact('categories', 'suppliers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductRequest $request): RedirectResponse
    {
        // call trait upload image
        $image = $this->uploadImage($request, $this->path);
        abort_if($image === null, 422, 'Gambar wajib diunggah.');

        // create product data
        try {
            Product::create([
                'name' => $request->name,
                'category_id' => $request->category_id,
                'supplier_id' => $request->supplier_id,
                'description' => $request->description,
                'unit' => $request->unit,
                'image' => $image->hashName(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($this->path . $image->hashName());
            throw $exception;
        }

        // render view
        return to_route('apps.products.index')->with('toast_success', 'Data berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): View
    {
        // get all categories data
        $categories = Category::select('id', 'name')->orderBy('name')->get();

        // get all suppliers data
        $suppliers = Supplier::select('id', 'name')->orderBy('name')->get();

        // render view
        return view('pages.apps.products.edit', compact('categories', 'suppliers', 'product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        // call trait upload image
        $image = $this->uploadImage($request, $this->path);

        // check when user send request image
        if ($image !== null)
            // call trait update image
            $this->updateImage($this->path, $product, $image->hashName());

        // update product data
        $product->update([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'supplier_id' => $request->supplier_id,
            'description' => $request->description,
            'unit' => $request->unit,
        ]);

        // render view
        return to_route('apps.products.index')->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->stocks()->exists() || \App\Models\Order::where('product_id', $product->id)->exists() || \App\Models\TransactionDetail::where('product_id', $product->id)->exists()) {
            return back()->with('toast_error', 'Produk memiliki riwayat stok, permintaan, atau transaksi');
        }

       // delete product data
       $success = $product->delete();

       // check when delete product data success
       if($success)
           // delete product data
           Storage::disk('public')->delete($this->path. basename((string) $product->getRawOriginal('image')));

       // render view
       return back()->with('toast_success', 'Data berhasil dihapus');
    }
}
