<?php

namespace Modules\Courses\Http\Controllers\Frontend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseCategory;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Services\CoursePaymentService;
use Modules\Agents\Models\Agent;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::with('category', 'instructor', 'lessons')->where('is_active', true);

        // Query values can arrive as arrays (?search[]=x); only plain values are used.
        $category = $request->query('category');
        if (is_numeric($category)) {
            $query->where('course_category_id', (int) $category);
        }

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            // Escape LIKE wildcards so "%" or "_" are searched literally.
            $query->where('title', 'like', '%' . addcslashes(trim($search), '%_\\') . '%');
        }

        $courses = $query->latest()->paginate(12)->withQueryString();
        $categories = CourseCategory::where('is_active', true)->orderBy('name')->get();

        // Only plain values go back to the filter form (arrays would crash Blade's e()).
        $search = is_string($search) ? $search : '';
        $selectedCategory = is_numeric($category) ? (int) $category : null;

        return view('courses::frontend.courses.index', compact('courses', 'categories', 'search', 'selectedCategory'));
    }

    public function show($id)
    {
        $course = Course::with(['category', 'instructor', 'lessons'])->findOrFail($id);
        // A hidden course disappears for new visitors, but enrolled students (and admins) keep it.
        abort_unless($course->is_active || (auth()->check() && $this->canAccessCourse(auth()->user(), $course)), 404);
        $relatedCourses = Course::where('course_category_id', $course->course_category_id)
            ->where('id', '!=', $id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        $enrollment = auth()->check()
            ? Enrollment::where('course_id', $course->id)->where('user_id', auth()->id())->first()
            : null;

        // Enrolled students, admins and the course's instructor can open every lesson.
        $hasAccess = auth()->check() && $this->canAccessCourse(auth()->user(), $course);

        // Where "Go to course" lands: the first lesson the student has not finished yet.
        $resumeLesson = $course->lessons->first();
        if ($enrollment && $enrollment->hasAccess()) {
            $doneIds = $enrollment->completedLessons()->pluck('lessons.id');
            $resumeLesson = $course->lessons->first(fn ($l) => !$doneIds->contains($l->id)) ?? $resumeLesson;
        }

        return view('courses::frontend.courses.show', compact('course', 'relatedCourses', 'enrollment', 'hasAccess', 'resumeLesson'));
    }

    public function enroll(Request $request, $id, CoursePaymentService $payments)
    {
        $course = Course::where('is_active', true)->findOrFail($id);
        $user = auth()->user();

        if (!$course->isPurchasable()) {
            return redirect()->route('courses.show', $course->id)
                ->with('info', 'This course is coming soon. Enrollment opens once its lessons are published.');
        }

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();

        if ($enrollment && $enrollment->hasAccess()) {
            return redirect()->route('courses.my-courses')->with('info', 'You are already enrolled in this course.');
        }

        $price = $course->effectivePrice();

        // Referral is captured now, but commission is only credited once payment is verified.
        $refCode = session('ref_code') ?? $request->cookie('ref_code');
        $agent = $refCode
            ? Agent::where('referral_code', $refCode)->where('status', 'active')->first()
            : null;
        if ($agent && (int) $agent->user_id === (int) $user->id) {
            $agent = null; // self-referral earns nothing
        }

        $data = [
            'agent_id' => $agent?->id ?? $enrollment?->agent_id,
            'amount' => $price,
        ];

        if ($price <= 0) {
            $data += ['status' => 'active', 'payment_status' => 'free'];
        } else {
            $data += ['status' => 'pending', 'payment_status' => 'pending'];
        }

        // Re-use a previous pending/cancelled row: (course_id, user_id) is unique.
        $enrollment = Enrollment::updateOrCreate(
            ['course_id' => $course->id, 'user_id' => $user->id],
            $data
        );

        if ($price <= 0) {
            return redirect()->route('courses.my-courses')->with('success', 'Successfully enrolled!');
        }

        $gatewayUrl = $payments->initiate($enrollment);

        if (!$gatewayUrl) {
            return redirect()->route('courses.show', $course->id)
                ->with('error', 'Could not start the payment. Please try again in a moment.');
        }

        return redirect()->away($gatewayUrl);
    }

    public function myCourses()
    {
        $enrollments = Enrollment::listForStudent(auth()->id());

        // Show the same dashboard sidebar as the user's other account pages.
        $user = auth()->user();
        $sidebar = match ($user->role) {
            'patient' => 'frontend.includes.patient-sidebar',
            'doctor' => $user->doctor ? 'frontend.includes.doctor-sidebar' : null,
            'agent' => $user->agent ? 'agents::frontend.includes.agent-sidebar' : null,
            default => null,
        };
        $doctor = $user->role === 'doctor' ? $user->doctor?->loadMissing('user', 'speciality') : null;

        return view('courses::frontend.my-courses', compact('enrollments', 'sidebar', 'doctor'));
    }

    public function lesson($courseId, $lessonId)
    {
        $course = Course::with('lessons')->findOrFail($courseId);
        $lesson = $course->lessons->firstWhere('id', (int) $lessonId);
        abort_unless($lesson, 404);

        $user = auth()->user();
        $hasAccess = $user && $this->canAccessCourse($user, $course);
        abort_unless($course->is_active || $hasAccess, 404);

        if (!$lesson->is_free && !$hasAccess) {
            if (!$user) {
                return redirect()->guest(route('login'))
                    ->with('info', 'Please log in to access this lesson.');
            }

            return redirect()->route('courses.show', $course->id)
                ->with('error', 'Please enroll in this course to access this lesson.');
        }

        $enrollment = $user
            ? Enrollment::where('course_id', $course->id)->where('user_id', $user->id)
                ->whereIn('status', Enrollment::ACCESS_STATUSES)->first()
            : null;
        $completedIds = $enrollment ? $enrollment->completedLessons()->pluck('lessons.id')->all() : [];

        return view('courses::frontend.lesson', compact('course', 'lesson', 'hasAccess', 'enrollment', 'completedIds'));
    }

    /** Mark a lesson done (or undo it) for the signed-in student's enrollment. */
    public function toggleComplete(Request $request, $courseId, $lessonId)
    {
        $course = Course::with('lessons')->findOrFail($courseId);
        $lesson = $course->lessons->firstWhere('id', (int) $lessonId);
        abort_unless($lesson, 404);

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('user_id', auth()->id())
            ->whereIn('status', Enrollment::ACCESS_STATUSES)
            ->first();

        if (!$enrollment) {
            return redirect()->route('courses.show', $course->id)->with('error', 'Enroll in this course to track your progress.');
        }

        $isDone = $enrollment->completedLessons()->whereKey($lesson->id)->exists();

        if ($isDone) {
            $enrollment->completedLessons()->detach($lesson->id);
        } else {
            $enrollment->completedLessons()->attach($lesson->id, ['completed_at' => now()]);
        }
        $enrollment->syncProgress();

        if ($isDone) {
            return back()->with('info', 'Lesson marked as not completed.');
        }

        if ($enrollment->status === 'completed') {
            return redirect()->route('courses.my-courses')->with('success', 'Congratulations! You completed "' . $course->title . '".');
        }

        $index = $course->lessons->search(fn ($l) => $l->id === $lesson->id);
        $next = $course->lessons->get($index + 1);

        return $next
            ? redirect()->route('courses.lesson', [$course->id, $next->id])->with('success', 'Lesson completed. On to the next one!')
            : back()->with('success', 'Lesson completed.');
    }

    private function canAccessCourse($user, Course $course): bool
    {
        if ($user->role === 'admin' || (int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        return Enrollment::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->whereIn('status', Enrollment::ACCESS_STATUSES)
            ->exists();
    }
}
