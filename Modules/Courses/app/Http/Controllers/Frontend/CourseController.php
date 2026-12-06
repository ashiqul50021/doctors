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

        if ($request->has('category') && $request->category) {
            $query->where('course_category_id', $request->category);
        }

        if ($request->has('search') && $request->search) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $courses = $query->latest()->paginate(12);
        $categories = CourseCategory::orderBy('name')->get();

        return view('courses::frontend.courses.index', compact('courses', 'categories'));
    }

    public function show($id)
    {
        $course = Course::with(['category', 'instructor', 'lessons'])->findOrFail($id);
        $relatedCourses = Course::where('course_category_id', $course->course_category_id)
            ->where('id', '!=', $id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        $enrollment = auth()->check()
            ? Enrollment::where('course_id', $course->id)->where('user_id', auth()->id())->first()
            : null;

        return view('courses::frontend.courses.show', compact('course', 'relatedCourses', 'enrollment'));
    }

    public function enroll(Request $request, $id, CoursePaymentService $payments)
    {
        $course = Course::where('is_active', true)->findOrFail($id);
        $user = auth()->user();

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
        $enrollments = Enrollment::with('course.lessons')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('courses::frontend.my-courses', compact('enrollments'));
    }

    public function lesson($courseId, $lessonId)
    {
        $course = Course::with('lessons')->where('is_active', true)->findOrFail($courseId);
        $lesson = $course->lessons->firstWhere('id', (int) $lessonId);
        abort_unless($lesson, 404);

        if (!$lesson->is_free) {
            $user = auth()->user();

            if (!$user) {
                return redirect()->guest(route('login'))
                    ->with('info', 'Please log in to access this lesson.');
            }

            if (!$this->canAccessCourse($user, $course)) {
                return redirect()->route('courses.show', $course->id)
                    ->with('error', 'Please enroll in this course to access this lesson.');
            }
        }

        return view('courses::frontend.lesson', compact('course', 'lesson'));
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
