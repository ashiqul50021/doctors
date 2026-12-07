<?php

namespace Modules\Courses\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Courses\Models\CourseCategory;

/** Admin management of course categories (the filter options on the public course list). */
class CategoryController extends Controller
{
    public function index()
    {
        $categories = CourseCategory::withCount('courses')->orderBy('name')->get();

        return view('courses::backend.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        CourseCategory::create($data);

        return redirect()->route('courses.admin.categories.index')->with('success', 'Category added.');
    }

    public function edit(CourseCategory $category)
    {
        return view('courses::backend.categories.edit', compact('category'));
    }

    public function update(Request $request, CourseCategory $category)
    {
        $data = $this->validated($request, $category);
        if ($data['name'] !== $category->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $category->id);
        }
        $category->update($data);

        return redirect()->route('courses.admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(CourseCategory $category)
    {
        if ($category->courses()->exists()) {
            return redirect()->route('courses.admin.categories.index')
                ->with('error', 'This category still has courses. Move them to another category first, or hide the category.');
        }

        $category->delete();

        return redirect()->route('courses.admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?CourseCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('course_categories', 'name')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (CourseCategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
