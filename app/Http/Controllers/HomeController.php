<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        $courses = Course::orderBy('code')->get();

        $products = Product::with(['category', 'course'])
            ->where('is_active', true)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = trim((string) $request->query('q'));
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('author', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', (int) $request->query('category')))
            ->when($request->filled('course'), fn ($query) => $query->where('course_id', (int) $request->query('course')))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('home', compact('categories', 'courses', 'products'));
    }
}
