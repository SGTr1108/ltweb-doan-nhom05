<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $courses = Course::withCount('products')
            ->when($q !== '', function ($query) use ($q) {
                $query->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('department', 'like', "%{$q}%");
            })
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return view('admin.courses.index', compact('courses', 'q'));
    }

    public function create(): View
    {
        return view('admin.courses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:courses,code'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'unique:courses,slug'],
            'department' => ['nullable', 'string', 'max:120'],
        ], [
            'code.required' => 'Vui lòng nhập mã học phần.',
            'code.unique' => 'Mã học phần đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên học phần.',
            'slug.unique' => 'Slug học phần đã tồn tại.',
        ]);

        $data['slug'] = ! empty($data['slug'])
            ? $this->uniqueSlug(Course::class, $data['slug'])
            : $this->uniqueSlug(Course::class, $data['name']);

        Course::create($data);

        return redirect()->route('admin.courses.index')
            ->with('success', 'Đã thêm học phần mới.');
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', "unique:courses,code,{$course->id}"],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', "unique:courses,slug,{$course->id}"],
            'department' => ['nullable', 'string', 'max:120'],
        ], [
            'code.required' => 'Vui lòng nhập mã học phần.',
            'code.unique' => 'Mã học phần đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên học phần.',
            'slug.unique' => 'Slug học phần đã tồn tại.',
        ]);

        $data['slug'] = ! empty($data['slug'])
            ? $this->uniqueSlug(Course::class, $data['slug'], $course->id)
            : $this->uniqueSlug(Course::class, $data['name'], $course->id);

        $course->update($data);

        return redirect()->route('admin.courses.index')
            ->with('success', 'Đã cập nhật học phần.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->products()->exists()) {
            return back()->with('error', 'Không thể xóa học phần đang có giáo trình/sản phẩm liên kết.');
        }

        $course->delete();

        return redirect()->route('admin.courses.index')
            ->with('success', 'Đã xóa học phần.');
    }
}
