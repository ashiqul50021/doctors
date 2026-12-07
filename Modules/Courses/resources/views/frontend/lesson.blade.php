@extends('layouts.app')

@section('title', $lesson->title . ' - ' . $course->title . ' - abcsheba')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}?v={{ @filemtime(base_path('assets/css/courses.css')) }}">
@endpush

@section('content')
    @php
        $lessons = $course->lessons->values();
        $index = $lessons->search(fn ($l) => $l->id === $lesson->id);
        // Only link to neighbours the visitor can actually open.
        $canOpen = fn ($l) => $l && ($l->is_free || $hasAccess);
        $prev = $index > 0 ? $lessons[$index - 1] : null;
        $next = $index !== false && $index < $lessons->count() - 1 ? $lessons[$index + 1] : null;
        $embed = $lesson->embedUrl();
        $isDone = in_array($lesson->id, $completedIds, true);
    @endphp

    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
        <div class="container">
            <nav aria-label="breadcrumb" class="page-breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.index') }}">Courses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.show', $course->id) }}">{{ Str::limit($course->title, 40) }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lesson {{ $index + 1 }}</li>
                </ol>
            </nav>
            <h1 class="breadcrumb-title">{{ $lesson->title }}</h1>
        </div>
    </div>

    <div class="content">
        <div class="container">
            @if(!$hasAccess && $lesson->is_free)
                <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center">
                    <span>You are watching a free preview of <strong>{{ $course->title }}</strong>.</span>
                    <a href="{{ route('courses.show', $course->id) }}" class="btn btn-sm btn-outline-primary mt-2 mt-md-0">View course</a>
                </div>
            @endif

            <div class="row">
                <div class="col-lg-8 col-md-12">
                    @if($embed)
                        <div class="ratio ratio-16x9 lesson-video mb-4">
                            <iframe src="{{ $embed }}" title="{{ $lesson->title }}" allowfullscreen
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                        </div>
                    @elseif($lesson->video_url)
                        <div class="lesson-video-link mb-4">
                            <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener" class="btn btn-primary">
                                <i class="fas fa-play-circle me-1"></i> Open lesson video
                            </a>
                        </div>
                    @endif

                    <div class="course-description-box">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <span class="text-muted small">Lesson {{ $index + 1 }} of {{ $lessons->count() }}</span>
                            @if($lesson->duration_minutes > 0)
                                <span class="text-muted small"><i class="fas fa-clock me-1"></i>{{ $lesson->duration_minutes }} min</span>
                            @endif
                        </div>
                        <div class="lesson-body text-muted" style="line-height: 1.8;">
                            @if(!$lesson->description)
                                <p class="mb-0">No notes for this lesson.</p>
                            @else
                                {!! $lesson->notesHtml() !!}
                            @endif
                        </div>
                    </div>

                    @if($enrollment)
                        <form action="{{ route('courses.lesson.complete', [$course->id, $lesson->id]) }}" method="POST"
                            class="lesson-complete-bar d-flex flex-wrap justify-content-between align-items-center mb-4">
                            @csrf
                            <span class="text-muted small mb-2 mb-md-0">
                                Your progress: <strong>{{ $enrollment->progress }}%</strong>
                                ({{ count($completedIds) }} of {{ $lessons->count() }} lessons)
                            </span>
                            @if($isDone)
                                <button type="submit" class="btn btn-light lesson-done-btn">
                                    <i class="fas fa-check-circle text-success me-1"></i> Completed · Undo
                                </button>
                            @else
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check me-1"></i> Mark as complete
                                </button>
                            @endif
                        </form>
                    @endif

                    <div class="d-flex justify-content-between mb-4">
                        @if($canOpen($prev))
                            <a href="{{ route('courses.lesson', [$course->id, $prev->id]) }}" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-1"></i> Previous
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if($canOpen($next))
                            <a href="{{ route('courses.lesson', [$course->id, $next->id]) }}" class="btn btn-primary">
                                Next lesson <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        @elseif($next)
                            <a href="{{ route('courses.show', $course->id) }}" class="btn btn-primary">
                                Enroll to continue <i class="fas fa-lock ms-1"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="col-lg-4 col-md-12">
                    <div class="course-description-box lesson-sidebar">
                        <h5 class="mb-3">Course Content</h5>
                        <ul class="lesson-list lesson-list-boxed">
                            @foreach($lessons as $i => $item)
                                @php $open = $item->is_free || $hasAccess; @endphp
                                <li class="{{ $item->id === $lesson->id ? 'current' : '' }} {{ $open ? '' : 'locked' }}">
                                    @if($open)
                                        <a href="{{ route('courses.lesson', [$course->id, $item->id]) }}" class="d-flex align-items-center text-reset text-decoration-none w-100">
                                            @if(in_array($item->id, $completedIds, true))
                                                <i class="fas fa-check-circle text-success" title="Completed"></i>
                                            @else
                                                <i class="fas fa-play-circle {{ $item->id === $lesson->id ? 'text-primary' : 'text-muted' }}"></i>
                                            @endif
                                            <span class="ms-2 ml-2">{{ $i + 1 }}. {{ $item->title }}</span>
                                        </a>
                                    @else
                                        <span class="d-flex align-items-center w-100 text-muted">
                                            <i class="fas fa-lock"></i>
                                            <span class="ms-2 ml-2">{{ $i + 1 }}. {{ $item->title }}</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
