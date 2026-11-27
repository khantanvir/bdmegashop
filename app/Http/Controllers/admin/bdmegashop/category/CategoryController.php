<?php

namespace App\Http\Controllers\admin\bdmegashop\category;

use App\Http\Controllers\Controller;
use App\Models\BdMegaShop\Category\Category;
use App\Models\BdMegaShop\Category\Product;
use App\Models\BdMegaShop\Category\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Product categories & sub categories.
 *
 * Status convention (same as the rest of the shop): 0 = Active, 1 = Inactive.
 */
class CategoryController extends Controller
{
    private const CATEGORY_IMAGE_DIR     = 'images/category';
    private const SUB_CATEGORY_IMAGE_DIR = 'images/sub-category';

    /* =============================================================
     |  Categories
     * ============================================================= */

    public function categories(Request $request, $id = null)
    {
        $data['page_title']    = 'BD Mega Shop | Categories';
        $data['category_parent_menu'] = true;
        $data['category_menu'] = true;

        if ($id) {
            $data['category_data'] = Category::findOrFail($id);
        }

        $query = Category::withCount(['subCategories', 'products'])->orderBy('id', 'desc');
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . trim($request->search) . '%');
        }
        if ($request->filled('status') && in_array($request->status, ['0', '1'], true)) {
            $query->where('status', $request->status);
        }
        $data['categories'] = $query->paginate(10)->withQueryString();

        $data['total_categories']    = Category::count();
        $data['active_categories']   = Category::where('status', 0)->count();
        $data['inactive_categories'] = $data['total_categories'] - $data['active_categories'];

        return view('admin.bdmegashop.category.categories', $data);
    }

    public function store_category(Request $request)
    {
        $request->validate([
            'category_id' => 'nullable|integer|exists:categories,id',
            'title'       => 'required|string|max:191',
            'description' => 'nullable|string|max:2000',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'status'      => 'nullable|in:0,1',
        ]);

        $category = $request->category_id ? Category::findOrFail($request->category_id) : new Category();

        $category->title       = trim($request->title);
        $category->description = $request->description;
        $category->status      = (int) $request->input('status', 0);
        $category->slug        = $this->uniqueSlug(Category::class, $category->title, $category->id);

        if ($request->hasFile('image')) {
            $this->deleteImage(self::CATEGORY_IMAGE_DIR, $category->image);
            $category->image = $this->storeImage($request->file('image'), self::CATEGORY_IMAGE_DIR, $category->slug);
        }

        $category->save();

        Session::flash('success', $request->category_id ? 'Category updated successfully' : 'Category created successfully');
        return redirect('product-categories');
    }

    public function category_status_change(Request $request)
    {
        $category = Category::find($request->id);
        if (!$category) {
            return response()->json(['result' => ['key' => 101, 'val' => 'Category not found']], 200);
        }
        $category->status = $category->status == 0 ? 1 : 0;
        $category->save();

        return response()->json(['result' => [
            'key'    => 200,
            'status' => $category->status,
            'val'    => $category->status == 0 ? 'Category activated' : 'Category deactivated',
        ]], 200);
    }

    public function delete_category(Request $request)
    {
        $category = Category::withCount(['subCategories', 'products'])->find($request->id);
        if (!$category) {
            Session::flash('error', 'Category not found');
            return redirect('product-categories');
        }
        if ($category->products_count > 0 || $category->sub_categories_count > 0) {
            Session::flash('error', 'Cannot delete "' . $category->title . '": it still has '
                . $category->sub_categories_count . ' sub categories and ' . $category->products_count
                . ' products. Deactivate it instead, or move them first.');
            return redirect('product-categories');
        }

        $this->deleteImage(self::CATEGORY_IMAGE_DIR, $category->image);
        $category->delete();

        Session::flash('success', 'Category deleted');
        return redirect('product-categories');
    }

    /* =============================================================
     |  Sub categories
     * ============================================================= */

    public function sub_categories(Request $request, $id = null)
    {
        $data['page_title']        = 'BD Mega Shop | Sub Categories';
        $data['category_parent_menu'] = true;
        $data['sub_category_menu'] = true;

        if ($id) {
            $data['sub_category_data'] = SubCategory::findOrFail($id);
        }

        $data['categories'] = Category::orderBy('title')->get(['id', 'title', 'status']);

        $query = SubCategory::with('category:id,title')->withCount('products')->orderBy('id', 'desc');
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . trim($request->search) . '%');
        }
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('status') && in_array($request->status, ['0', '1'], true)) {
            $query->where('status', $request->status);
        }
        $data['sub_categories'] = $query->paginate(10)->withQueryString();

        $data['total_sub_categories']  = SubCategory::count();
        $data['active_sub_categories'] = SubCategory::where('status', 0)->count();

        return view('admin.bdmegashop.category.sub_categories', $data);
    }

    public function store_sub_category(Request $request)
    {
        $request->validate([
            'sub_category_id' => 'nullable|integer|exists:sub_categories,id',
            'category_id'     => 'required|integer|exists:categories,id',
            'title'           => 'required|string|max:191',
            'description'     => 'nullable|string|max:2000',
            'image'           => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'status'          => 'nullable|in:0,1',
        ], [
            'category_id.required' => 'Please select a parent category.',
        ]);

        $sub = $request->sub_category_id ? SubCategory::findOrFail($request->sub_category_id) : new SubCategory();

        $sub->category_id = (int) $request->category_id;
        $sub->title       = trim($request->title);
        $sub->description = $request->description;
        $sub->status      = (int) $request->input('status', 0);
        $sub->slug        = $this->uniqueSlug(SubCategory::class, $sub->title, $sub->id);

        if ($request->hasFile('image')) {
            $this->deleteImage(self::SUB_CATEGORY_IMAGE_DIR, $sub->image);
            $sub->image = $this->storeImage($request->file('image'), self::SUB_CATEGORY_IMAGE_DIR, $sub->slug);
        }

        $sub->save();

        Session::flash('success', $request->sub_category_id ? 'Sub category updated successfully' : 'Sub category created successfully');
        return redirect('product-sub-categories');
    }

    public function sub_category_status_change(Request $request)
    {
        $sub = SubCategory::find($request->id);
        if (!$sub) {
            return response()->json(['result' => ['key' => 101, 'val' => 'Sub category not found']], 200);
        }
        $sub->status = $sub->status == 0 ? 1 : 0;
        $sub->save();

        return response()->json(['result' => [
            'key'    => 200,
            'status' => $sub->status,
            'val'    => $sub->status == 0 ? 'Sub category activated' : 'Sub category deactivated',
        ]], 200);
    }

    public function delete_sub_category(Request $request)
    {
        $sub = SubCategory::find($request->id);
        if (!$sub) {
            Session::flash('error', 'Sub category not found');
            return redirect('product-sub-categories');
        }
        $productCount = Product::where('sub_category_id', $sub->id)->count();
        if ($productCount > 0) {
            Session::flash('error', 'Cannot delete "' . $sub->title . '": ' . $productCount
                . ' products still use it. Deactivate it instead, or move the products first.');
            return redirect('product-sub-categories');
        }

        $this->deleteImage(self::SUB_CATEGORY_IMAGE_DIR, $sub->image);
        $sub->delete();

        Session::flash('success', 'Sub category deleted');
        return redirect('product-sub-categories');
    }

    /* =============================================================
     |  Helpers
     * ============================================================= */

    private function uniqueSlug(string $model, string $title, $ignoreId = null): string
    {
        $base = Str::slug($title) ?: Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;
        while ($model::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /** Stores the file in public/{dir} and returns only the file name (the storefront builds the path). */
    private function storeImage($file, string $dir, string $slug): string
    {
        $path = public_path($dir);
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }
        $name = $slug . '-' . time() . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($path, $name);
        return $name;
    }

    private function deleteImage(string $dir, ?string $name): void
    {
        if (!empty($name) && File::exists(public_path($dir . '/' . $name))) {
            File::delete(public_path($dir . '/' . $name));
        }
    }
}
