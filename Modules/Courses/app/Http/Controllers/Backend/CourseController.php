<?php

namespace Modules\Courses\Http\Controllers\Backend;

use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseCategory;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::with('category', 'instructor')->withCount(['lessons', 'enrollments as students_count' => fn ($q) => $q->withAccess()])->latest()->paginate(20);

        return view('courses::backend.courses.index', compact('courses'));
    }

    public function create()
    {
        $categories = CourseCategory::orderBy('name')->get();
        $course = new Course(['level' => 'beginner', 'is_active' => true, 'price' => 0]);

        return view('courses::backend.courses.create', compact('categories', 'course'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['instructor_id'] = auth()->id();
        $data['image'] = $request->hasFile('image')
            ? ImageService::upload($request->file('image'), 'courses')
            : null;

        $course = Course::create($data);

        return redirect()->route('courses.admin.courses.show', $course)
            ->with('success', 'Course created. Now add its lessons.');
    }

    public function show(Course $course)
    {
        $course->load(['lessons', 'category'])->loadCount(['enrollments as students_count' => fn ($q) => $q->withAccess()]);

        return view('courses::backend.courses.show', compact('course'));
    }

    public function edit(Course $course)
    {
        $categories = CourseCategory::orderBy('name')->get();

        return view('courses::backend.courses.edit', compact('course', 'categories'));
    }

    public function update(Request $request, Course $course)
    {
        $data = $this->validated($request, $course);

        if ($data['title'] !== $course->title) {
            $data['slug'] = $this->uniqueSlug($data['title'], $course->id);
        }

        if ($request->hasFile('image')) {
            $oldImage = $course->image;
            $data['image'] = ImageService::upload($request->file('image'), 'courses');
        }

        $course->update($data);

        if (isset($oldImage)) {
            $this->deleteImageIfUnused($oldImage);
        }

        return redirect()->route('courses.admin.courses.index')->with('success', 'Course updated successfully.');
    }

    public function toggleStatus(Course $course)
    {
        $course->update(['is_active' => !$course->is_active]);

        return response()->json([
            'is_active' => $course->is_active,
            'message' => $course->is_active ? 'Course is now active.' : 'Course is now hidden.',
        ]);
    }

    public function destroy(Course $course)
    {
        if ($course->enrollments()->withAccess()->exists()) {
            return redirect()->route('courses.admin.courses.index')
                ->with('error', 'This course has enrolled students. Deactivate it instead of deleting.');
        }

        $image = $course->image;
        $course->delete();
        $this->deleteImageIfUnused($image);

        return redirect()->route('courses.admin.courses.index')->with('success', 'Course deleted successfully.');
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'course_category_id' => 'nullable|exists:course_categories,id',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lt:price',
            'level' => 'required|in:beginner,intermediate,advanced',
            'duration_hours' => 'nullable|integer|min:0|max:1000',
            'video_url' => 'nullable|url|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'sale_price.lt' => 'Sale price must be lower than the regular price.',
        ]);

        unset($data['image']);
        $data['duration_hours'] = (int) ($data['duration_hours'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    /**
     * Only remove files this module uploaded (uploads/courses/...) and no other course still uses.
     * Seeded courses point at shared theme assets (assets/img/...), which must never be deleted.
     */
    private function deleteImageIfUnused(?string $path): void
    {
        if (!$path || !str_starts_with(ltrim($path, '/'), 'uploads/courses/') || str_contains($path, '..')) {
            return;
        }

        if (Course::where('image', $path)->exists()) {
            return;
        }

        ImageService::delete($path);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'course';
        $slug = $base;
        $i = 2;

        while (Course::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
