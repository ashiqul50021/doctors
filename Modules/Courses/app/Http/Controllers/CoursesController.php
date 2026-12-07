<?php

namespace Modules\Courses\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\Enrollment;

/**
 * Read-only JSON API for the course catalogue (mobile apps). Courses are managed from the
 * admin panel, so there are no write endpoints here.
 */
class CoursesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
        $category = $request->query('category');

        $courses = Course::with('category')
            ->withCount('lessons')
            ->where('is_active', true)
            ->when(is_string($search) && trim($search) !== '', fn ($q) => $q->where('title', 'like', '%' . addcslashes(trim($search), '%_\\') . '%'))
            ->when(is_numeric($category), fn ($q) => $q->where('course_category_id', (int) $category))
            ->orderByDesc('is_featured')
            ->latest('id')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 12))))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $courses->getCollection()->map(fn (Course $c) => $this->summary($c))->values(),
            'meta' => [
                'current_page' => $courses->currentPage(),
                'last_page' => $courses->lastPage(),
                'per_page' => $courses->perPage(),
                'total' => $courses->total(),
            ],
        ]);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $course = Course::with(['category', 'lessons'])->withCount('lessons')->find($id);
        $user = $request->user();

        $enrollment = $course && $user
            ? Enrollment::where('course_id', $course->id)->where('user_id', $user->id)->first()
            : null;
        $hasAccess = $enrollment?->hasAccess() || ($user && $user->role === 'admin');

        if (!$course || (!$course->is_active && !$hasAccess)) {
            return response()->json(['success' => false, 'message' => 'Course not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->summary($course) + [
                'description_html' => $course->descriptionHtml(),
                'video_url' => $course->video_url,
                'enrollment' => $enrollment ? [
                    'status' => $enrollment->status,
                    'payment_status' => $enrollment->payment_status,
                    'progress' => (int) $enrollment->progress,
                ] : null,
                'lessons' => $course->lessons->map(fn ($l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'order' => $l->order,
                    'duration_minutes' => $l->duration_minutes,
                    'is_free' => $l->is_free,
                    'locked' => !$l->is_free && !$hasAccess,
                    // Never hand out paid content to people without access.
                    'video_url' => ($l->is_free || $hasAccess) ? $l->video_url : null,
                ])->values(),
            ],
        ]);
    }

    private function summary(Course $course): array
    {
        $price = $course->effectivePrice();

        return [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'short_description' => $course->short_description,
            'category' => $course->category?->name,
            'level' => $course->level,
            'duration_hours' => (int) $course->duration_hours,
            'lessons_count' => (int) ($course->lessons_count ?? $course->lessons->count()),
            'price' => round($price, 2),
            'regular_price' => round((float) $course->price, 2),
            'is_free' => $price <= 0,
            'is_featured' => (bool) $course->is_featured,
            'image_url' => $course->imageUrl(),
            'web_url' => route('courses.show', $course->id),
        ];
    }
}
