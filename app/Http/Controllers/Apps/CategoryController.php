<?php

namespace App\Http\Controllers\Apps;

use App\Models\Category;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Traits\HasImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CategoryController extends Controller implements HasMiddleware
{
    /**
     * call trait HasImage
    */
    use HasImage;

    /**
     * path categories image
     */
    private string $path = 'categories/';

    /**
     * middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:categories-access', only : ['index']),
            new Middleware('permission:categories-create', only : ['create', 'store']),
            new Middleware('permission:categories-update', only : ['edit', 'update']),
            new Middleware('permission:categories-delete', only : ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // get all categories data with paginate
        $categories = Category::search('name')->latest()->paginate(10)->withQueryString();

        // render view
        return view('pages.apps.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // render view
        return view('pages.apps.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        // Upload the validated image to the public disk.
        $image = $this->uploadImage($request, $this->path);
        abort_if($image === null, 422, 'Gambar wajib diunggah.');

        try {
            Category::create([
                'name' => $request->name,
                'image' => $image->hashName(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($this->path . $image->hashName());
            throw $exception;
        }

        return to_route('apps.categories.index')->with('toast_success', 'Data berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category): View
    {
        // render view
        return view('pages.apps.categories.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        // call trait upload image
        $image = $this->uploadImage($request, $this->path);

        // check when user send request image
        if ($image !== null)
            // call trait update image
            $this->updateImage($this->path, $category, $image->hashName());

        // update category data
        $category->update(['name' => $request->name]);

        // render view
        return to_route('apps.categories.index')->with('toast_success', 'Data berhasil disimpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('toast_error', 'Kategori masih digunakan oleh produk');
        }

        // delete category data
        $success = $category->delete();

        // check when delete category data success
        if($success)
            // delete category data
            Storage::disk('public')->delete($this->path . basename((string) $category->getRawOriginal('image')));

        // render view
        return back()->with('toast_success', 'Data berhasil dihapus');
    }
}
