{{-- Course cards for a student's enrollments. Expects $enrollments from Enrollment::listForStudent(). --}}
<div class="row">
    @forelse($enrollments as $enrollment)
        @php $course = $enrollment->course; @endphp
        <div class="{{ $colClass ?? 'col-md-6 col-lg-4' }} mb-4">
            <div class="course-card my-course-card">
                <div class="course-thumbnail">
                    <a href="{{ route('courses.show', $course->id) }}">
                        <img src="{{ $course->imageUrl() }}" class="img-fluid" alt="{{ $course->title }}">
                    </a>
                    @if($enrollment->status === 'completed')
                        <span class="course-badge free"><i class="fas fa-check me-1"></i> Completed</span>
                    @elseif($enrollment->status === 'cancelled')
                        <span class="course-badge premium">{{ $enrollment->payment_status === 'failed' ? 'Payment failed' : 'Payment cancelled' }}</span>
                    @elseif(!$enrollment->hasAccess())
                        <span class="course-badge premium">Payment pending</span>
                    @endif
                </div>
                <div class="course-content">
                    <small class="text-muted mb-1">{{ $course->category->name ?? 'General' }}</small>
                    <h4 class="course-title">
                        <a href="{{ route('courses.show', $course->id) }}">{{ $course->title }}</a>
                    </h4>

                    @if($enrollment->hasAccess())
                        @if($enrollment->lesson_total > 0)
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>{{ $enrollment->lesson_done }} of {{ $enrollment->lesson_total }} {{ Str::plural('lesson', $enrollment->lesson_total) }}</span>
                                <span>{{ $enrollment->percent }}%</span>
                            </div>
                            <div class="progress course-progress mb-3" role="progressbar" aria-valuenow="{{ $enrollment->percent }}"
                                aria-valuemin="0" aria-valuemax="100" aria-label="Course progress">
                                <div class="progress-bar" style="width: {{ $enrollment->percent }}%"></div>
                            </div>
                            <div class="course-footer">
                                <a class="btn btn-primary btn-sm w-100"
                                    href="{{ route('courses.lesson', [$course->id, $enrollment->resume_lesson->id]) }}">
                                    @if($enrollment->status === 'completed')
                                        Review course
                                    @elseif($enrollment->lesson_done > 0)
                                        Continue learning
                                    @else
                                        Start course
                                    @endif
                                </a>
                            </div>
                        @else
                            <p class="text-muted small mb-3">Lessons are being prepared. We'll show them here as soon as they're published.</p>
                            <div class="course-footer">
                                <a class="btn btn-outline-primary btn-sm w-100" href="{{ route('courses.show', $course->id) }}">View course</a>
                            </div>
                        @endif
                    @elseif(!$course->isPurchasable())
                        {{-- Taken down, or no lessons yet: buying is closed, so no payment button. --}}
                        <p class="text-muted small mb-0">This course is not open for enrollment right now.</p>
                    @else
                        <p class="text-muted small mb-3">
                            {{ $enrollment->status === 'cancelled' ? 'Your last payment did not go through. Try again to unlock all lessons.' : 'Complete the payment to unlock all lessons.' }}
                        </p>
                        <div class="course-footer">
                            <form action="{{ route('courses.enroll', $course->id) }}" method="POST" class="w-100">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                                    Complete payment · ৳{{ \Modules\Courses\Models\Course::formatPrice($course->effectivePrice()) }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="course-description-box text-center p-5">
                <i class="fas fa-book-open fa-2x text-muted mb-3"></i>
                <h4>You haven't enrolled in any course yet</h4>
                <p class="text-muted">Browse our health courses and start learning today.</p>
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            </div>
        </div>
    @endforelse
</div>
