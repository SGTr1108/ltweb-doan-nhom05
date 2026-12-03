<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $courseId = $request->query('course_id');
        $stockFilter = $request->query('stock_status');

        $products = Product::with(['category', 'course'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")
                        ->orWhere('author', 'like', "%{$q}%");
                });
            })
            ->when(! empty($categoryId), fn ($query) => $query->where('category_id', (int) $categoryId))
            ->when(! empty($courseId), fn ($query) => $query->where('course_id', (int) $courseId))
            ->when($stockFilter === 'low', fn ($query) => $query->lowStock())
            ->when($stockFilter === 'out', fn ($query) => $query->where('stock', 0))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $courses = Course::orderBy('code')->get();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'courses',
            'q',
            'categoryId',
            'courseId',
            'stockFilter'
        ));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $courses = Course::orderBy('code')->get();

        return view('admin.products.create', compact('categories', 'courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $data['slug'] = $this->uniqueSlug(Product::class, $data['name']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = $this->saveImage($request->file('image'));
        }

        Product::create($data);

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã thêm sản phẩm mới.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();
        $courses = Course::orderBy('code')->get();

        return view('admin.products.edit', compact('product', 'categories', 'courses'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product->id);
        $data['slug'] = $this->uniqueSlug(Product::class, $data['name'], $product->id);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $this->deleteImageFile($product->image);
            $data['image'] = $this->saveImage($request->file('image'));
        }

        $product->update($data);

        return redirect()->route('admin.products.index')
            ->with('success', "Đã cập nhật sản phẩm #{$product->id}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->with('error', 'Không thể xóa sản phẩm đã có trong đơn hàng. Bạn có thể tắt trạng thái hiển thị.');
        }

        $this->deleteImageFile($product->image);
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã xóa sản phẩm.');
    }

    /** @return array<string, mixed> */
    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        $skuUniqueRule = $ignoreId ? "unique:products,sku,{$ignoreId}" : 'unique:products,sku';

        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'name' => ['required', 'string', 'max:200'],
            'sku' => ['nullable', 'string', 'max:60', $skuUniqueRule],
            'author' => ['nullable', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1000'],
            'stock' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'category_id.exists' => 'Danh mục không tồn tại.',
            'course_id.exists' => 'Học phần không tồn tại.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sku.unique' => 'Mã SKU đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.min' => 'Giá bán tối thiểu 1.000đ.',
            'stock.required' => 'Vui lòng nhập số lượng tồn kho.',
            'stock.min' => 'Tồn kho không được âm.',
            'image.image' => 'Tệp tải lên phải là hình ảnh.',
            'image.mimes' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.',
            'image.max' => 'Dung lượng ảnh tối đa 2MB.',
        ]);
    }

    private function saveImage(UploadedFile $file): string
    {
        $dir = public_path('uploads/products');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'sp_'.Str::random(16).'.'.$file->extension();
        $file->move($dir, $filename);

        return 'uploads/products/'.$filename;
    }

    private function deleteImageFile(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, 'uploads/products/')) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
