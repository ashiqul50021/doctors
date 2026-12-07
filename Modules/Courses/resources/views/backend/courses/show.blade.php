@extends('layouts.admin')

@section('title', $course->title . ' - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ $course->title }}</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.courses.index') }}">Courses</a></li>
                    <li class="breadcrumb-item active">{{ Str::limit($course->title, 40) }}</li>
                </ul>
            </div>
            <div class="col-auto">
                <a href="{{ route('courses.show', $course) }}" target="_blank" class="btn btn-light btn-sm mr-1">
                    <i class="fa fa-external-link-alt"></i> View on site
                </a>
                <a href="{{ route('courses.admin.courses.edit', $course) }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-edit"></i> Edit Course
                </a>
            </div>
        </div>
    </div>

    @php $effectivePrice = $course->effectivePrice(); @endphp
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 col-6 mb-2"><small class="text-muted d-block">Category</small>{{ $course->category->name ?? 'Uncategorized' }}</div>
                <div class="col-md-3 col-6 mb-2"><small class="text-muted d-block">Price</small>
                    @if($effectivePrice <= 0)
                        Free
                    @else
                        ৳{{ \Modules\Courses\Models\Course::formatPrice($effectivePrice) }}
                        @if($effectivePrice < (float) $course->price)
                            <del class="text-muted small">৳{{ \Modules\Courses\Models\Course::formatPrice($course->price) }}</del>
                        @endif
                    @endif
                </div>
                <div class="col-md-2 col-6 mb-2"><small class="text-muted d-block">Level</small>{{ ucfirst($course->level) }}</div>
                <div class="col-md-2 col-6 mb-2"><small class="text-muted d-block">Students</small><a href="{{ route('courses.admin.enrollments.index', ['course' => $course->id]) }}" title="Students with access (paid, free or completed)">{{ $course->students_count }}</a></div>
                <div class="col-md-2 col-6 mb-2"><small class="text-muted d-block">Status</small>
                    <span class="badge {{ $course->is_active ? 'badge-success' : '' }}" @unless($course->is_active) style="background:#e2e8f0;color:#475569;" @endunless>{{ $course->is_active ? 'Active' : 'Hidden' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Lessons ({{ $course->lessons->count() }})</h5>
                    <small class="text-muted">Total {{ $course->lessons->sum('duration_minutes') }} min</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width:60px">#</th>
                                    <th>Title</th>
                                    <th>Duration</th>
                                    <th>Access</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($course->lessons as $lesson)
                                    <tr>
                                        <td>{{ $lesson->order }}</td>
                                        <td>
                                            {{ $lesson->title }}
                                            @if($lesson->video_url)
                                                <i class="fa fa-video text-muted ms-2 ml-2" title="Has video" aria-label="Has video"></i>
                                            @endif
                                        </td>
                                        <td>{{ $lesson->duration_minutes ? $lesson->duration_minutes . ' min' : '-' }}</td>
                                        <td>
                                            <span class="badge {{ $lesson->is_free ? 'badge-success' : '' }}" @unless($lesson->is_free) style="background:#e2e8f0;color:#475569;" @endunless>
                                                {{ $lesson->is_free ? 'Free preview' : 'Enrolled only' }}
                                            </span>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <a href="{{ route('courses.admin.courses.lessons.edit', [$course, $lesson]) }}"
                                                class="btn btn-sm bg-success-light">Edit</a>
                                            <form action="{{ route('courses.admin.courses.lessons.destroy', [$course, $lesson]) }}"
                                                method="POST" class="d-inline-block" onsubmit="return confirm('Delete this lesson?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm bg-danger-light">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted p-4">No lessons yet. Add the first one using the form.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card" id="add-lesson">
                <div class="card-header">
                    <h5 class="card-title mb-0">Add Lesson</h5>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('courses.admin.courses.lessons.store', $course) }}" method="POST">
                        @csrf
                        @include('courses::backend.lessons._form', ['lesson' => new \Modules\Courses\Models\Lesson()])
                        <div class="text-right"><button type="submit" class="btn btn-primary">Add Lesson</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
