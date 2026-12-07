<?php

namespace Modules\Courses\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\Enrollment;

/** Read-only admin view of who enrolled in which course, with payment details. */
class EnrollmentController extends Controller
{
    public const STATUSES = ['active', 'completed', 'pending', 'cancelled'];

    public function index(Request $request)
    {
        $courseId = $request->query('course');
        $status = $request->query('status');
        $search = $request->query('search');

        $enrollments = Enrollment::with(['user:id,name,email', 'course:id,title', 'agent:id,referral_code'])
            ->when(is_numeric($courseId), fn ($q) => $q->where('course_id', (int) $courseId))
            ->when(is_string($status) && in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(is_string($search) && trim($search) !== '', function ($q) use ($search) {
                $term = '%' . addcslashes(trim($search), '%_\\') . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('payment_tran_id', 'like', $term)
                        ->orWhere('transaction_id', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $courses = Course::orderBy('title')->get(['id', 'title']);

        // Headline numbers for the current filter-free picture.
        $totals = [
            'students' => Enrollment::withAccess()->count(),
            'paid' => Enrollment::sold()->count(),
            'revenue' => (float) Enrollment::sold()->sum('amount'),
            'pending' => Enrollment::where('status', 'pending')->count(),
        ];

        return view('courses::backend.enrollments.index', [
            'enrollments' => $enrollments,
            'courses' => $courses,
            'totals' => $totals,
            'statuses' => self::STATUSES,
            'filters' => [
                'course' => is_numeric($courseId) ? (int) $courseId : null,
                'status' => is_string($status) ? $status : '',
                'search' => is_string($search) ? $search : '',
            ],
        ]);
    }
}
