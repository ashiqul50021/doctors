@extends('layouts.app')

@section('title', $course->title . ' - abcsheba')

@section('content')

    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}">
    @endpush

    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-12 col-12">
                    <nav aria-label="breadcrumb" class="page-breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('courses.index') }}">Courses</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($course->title, 50) }}</li>
                        </ol>
                    </nav>
                    <h1 class="breadcrumb-title">{{ $course->title }}</h1>
                </div>
            </div>
        </div>
    </div>
    <!-- /Breadcrumb -->

    <!-- Page Content -->
    <div class="content">
        <div class="container">
            <div class="row">

                <!-- Main Content -->
                <div class="col-lg-8 col-md-12 order-2 order-lg-1">

                    @php
                        $lessonCount = $course->lessons->count();
                        $totalMinutes = (int) $course->lessons->sum('duration_minutes');
                        $previewCount = $course->lessons->where('is_free', true)->count();
                    @endphp

                    <div class="course-details-header">
                        <div class="course-meta">
                            <span class="course-category-badge">{{ $course->category->name ?? 'General' }}</span>
                            <span><i class="fas fa-signal"></i> {{ ucfirst($course->level ?? 'beginner') }}</span>
                            @if($course->duration_hours > 0)
                                <span><i class="fas fa-clock"></i> {{ $course->duration_hours }} {{ Str::plural('hour', $course->duration_hours) }}</span>
                            @endif
                            <span><i class="fas fa-book"></i> {{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}</span>
                            <span><i class="fas fa-calendar-alt"></i> Updated {{ $course->updated_at->format('M Y') }}</span>
                        </div>
                    </div>

                    <!-- Course Description -->
                    <div class="course-description-box">
                        <h3>About this course</h3>
                        <div class="mb-0 text-muted" style="line-height: 1.8;">
                            {!! $course->description ?: e($course->short_description) !!}
                        </div>
                    </div>

                    <!-- Curriculum -->
                    <div class="course-description-box">
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline mb-3">
                            <h3 class="mb-0">Course Content</h3>
                            <span class="text-muted small">
                                {{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}@if($totalMinutes > 0) · {{ intdiv($totalMinutes, 60) ? intdiv($totalMinutes, 60) . 'h ' : '' }}{{ $totalMinutes % 60 }}m @endif
                            </span>
                        </div>
                        <ul class="lesson-list lesson-list-boxed">
                            @forelse($course->lessons as $lesson)
                                <li class="{{ !$lesson->is_free ? 'locked' : '' }}">
                                    <div class="d-flex align-items-center">
                                        @if($lesson->is_free)
                                            <i class="fas fa-play-circle text-primary"></i>
                                        @else
                                            <i class="fas fa-lock"></i>
                                        @endif
                                        <span class="ml-2 ms-2">{{ $lesson->title }}</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        @if($lesson->is_free)
                                            <a href="{{ route('courses.lesson', [$course->id, $lesson->id]) }}"
                                                class="btn btn-sm btn-outline-primary py-0 px-2"
                                                style="font-size: 12px;">Preview</a>
                                        @endif
                                        @if($lesson->duration_minutes > 0)
                                            <span class="text-muted ml-3 ms-3" style="font-size: 12px;">{{ $lesson->duration_minutes }} min</span>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="p-3 justify-content-center text-muted">No lessons available yet.</li>
                            @endforelse
                        </ul>
                    </div>

                    <!-- Instructor (only when a real, non-admin instructor is set) -->
                    @if($course->instructor && $course->instructor->role !== 'admin')
                        <div class="course-description-box">
                            <h3>Instructor</h3>
                            <div class="d-flex align-items-start">
                                <img src="{{ asset('assets/img/default-avatar.svg') }}"
                                    class="rounded-circle mr-4" width="80" height="80" alt="Instructor">
                                <div>
                                    <h5 class="mb-1">{{ $course->instructor->name }}</h5>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                <!-- Sidebar (shown first on mobile so price & enroll are visible without scrolling) -->
                <div class="col-lg-4 col-md-12 order-1 order-lg-2">
                    <div class="course-sidebar">

                        <!-- Cover / preview video -->
                        @if($course->video_url)
                            <a href="{{ $course->video_url }}" target="_blank" rel="noopener" class="video-card d-block"
                                aria-label="Watch course preview">
                                <img src="{{ asset($course->image) }}" alt="{{ $course->title }}">
                                <div class="video-play-btn">
                                    <i class="fas fa-play"></i>
                                </div>
                            </a>
                        @else
                            <div class="video-card">
                                <img src="{{ asset($course->image) }}" alt="{{ $course->title }}">
                            </div>
                        @endif

                        <!-- Price Widget -->
                        <div class="price-card">
                            @php $effectivePrice = $course->effectivePrice(); @endphp
                            @if($effectivePrice <= 0)
                                <div class="price text-success">Free</div>
                            @else
                                <div class="price">
                                    ৳{{ number_format($effectivePrice) }}
                                    @if($effectivePrice < (float) $course->price)
                                        <span class="old-price">৳{{ number_format($course->price) }}</span>
                                    @endif
                                </div>
                            @endif

                            @auth
                                @if($enrollment && $enrollment->hasAccess())
                                    @if($course->lessons->isNotEmpty())
                                        <a href="{{ route('courses.lesson', [$course->id, $course->lessons->first()->id]) }}"
                                            class="btn btn-success w-100 btn-lg mb-3 shadow-sm">Go to Course</a>
                                    @else
                                        <a href="{{ route('courses.my-courses') }}"
                                            class="btn btn-success w-100 btn-lg mb-3 shadow-sm">Enrolled</a>
                                    @endif
                                @else
                                    <form action="{{ route('courses.enroll', $course->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary w-100 btn-lg mb-3 shadow-sm">
                                            @if($effectivePrice <= 0)
                                                Enroll Now
                                            @elseif($enrollment && $enrollment->status === 'pending')
                                                Complete Payment
                                            @else
                                                Buy Now
                                            @endif
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary w-100 btn-lg mb-3 shadow-sm">Login to Enroll</a>
                            @endauth

                            <ul class="course-includes">
                                <li><i class="fas fa-signal mr-2 me-2"></i> {{ ucfirst($course->level ?? 'beginner') }} level</li>
                                @if($course->duration_hours > 0)
                                    <li><i class="fas fa-clock mr-2 me-2"></i> {{ $course->duration_hours }} {{ Str::plural('hour', $course->duration_hours) }} of content</li>
                                @endif
                                <li><i class="fas fa-book mr-2 me-2"></i> {{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}</li>
                                @if($previewCount > 0)
                                    <li><i class="fas fa-eye mr-2 me-2"></i> {{ $previewCount }} free {{ Str::plural('preview', $previewCount) }}</li>
                                @endif
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection