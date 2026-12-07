@extends('layouts.admin')

@section('title', 'Courses - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Courses</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Courses</li>
                </ul>
            </div>
            <div class="col-auto float-right ml-auto">
                <a href="{{ route('courses.admin.courses.create') }}" class="btn btn-primary btn-sm"><i
                        class="fa fa-plus"></i> Add Course</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="card card-table">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-center mb-0">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Instructor</th>
                                    <th>Lessons</th>
                                    <th>Students</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($courses as $course)
                                    <tr>
                                        <td>
                                            <h2 class="table-avatar">
                                                <a href="{{ route('courses.admin.courses.show', $course) }}"
                                                    class="avatar avatar-sm me-2">
                                                    <img class="avatar-img rounded"
                                                        src="{{ $course->imageUrl() }}"
                                                        alt="Course Image">
                                                </a>
                                                <a href="{{ route('courses.admin.courses.show', $course) }}"
                                                    title="{{ $course->title }}">{{ Str::limit($course->title, 30) }}</a>
                                            </h2>
                                        </td>
                                        <td>{{ $course->category->name ?? 'Uncategorized' }}</td>
                                        <td>
                                            @php $effectivePrice = $course->effectivePrice(); @endphp
                                            @if($effectivePrice <= 0)
                                                <span class="badge badge-success">Free</span>
                                            @else
                                                ৳{{ \Modules\Courses\Models\Course::formatPrice($effectivePrice) }}
                                                @if($effectivePrice < (float) $course->price)
                                                    <del class="text-muted small d-block">৳{{ \Modules\Courses\Models\Course::formatPrice($course->price) }}</del>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            <h2 class="table-avatar">
                                                <a href="#" class="avatar avatar-sm me-2">
                                                    <img class="avatar-img rounded-circle"
                                                        src="{{ $course->instructor && $course->instructor->profile ? asset($course->instructor->profile) : asset('assets/img/default-avatar.svg') }}"
                                                        alt="Instructor">
                                                </a>
                                                <a href="#">{{ $course->instructor->name ?? 'Admin' }}</a>
                                            </h2>
                                        </td>
                                        <td>
                                            <a href="{{ route('courses.admin.courses.show', $course) }}">{{ $course->lessons_count }}</a>
                                        </td>
                                        <td><a href="{{ route('courses.admin.enrollments.index', ['course' => $course->id]) }}" title="Students with access (paid, free or completed)">{{ $course->students_count }}</a></td>
                                        <td>
                                            <div class="status-toggle">
                                                <input type="checkbox" id="status_{{ $course->id }}" class="check js-course-status"
                                                    data-url="{{ route('courses.admin.courses.toggle-status', $course) }}"
                                                    {{ $course->is_active ? 'checked' : '' }}>
                                                <label for="status_{{ $course->id }}" class="checktoggle">checkbox</label>
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <div class="actions">
                                                <a class="btn btn-sm bg-info-light"
                                                    href="{{ route('courses.admin.courses.show', $course) }}">
                                                    <i class="fe fe-list"></i> Lessons
                                                </a>
                                                <a class="btn btn-sm bg-success-light"
                                                    href="{{ route('courses.admin.courses.edit', $course->id) }}">
                                                    <i class="fe fe-pencil"></i> Edit
                                                </a>
                                                <form action="{{ route('courses.admin.courses.destroy', $course->id) }}"
                                                    method="POST" class="d-inline-block"
                                                    onsubmit="return confirm('Delete this course and all its lessons?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm bg-danger-light">
                                                        <i class="fe fe-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No courses found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">{{ $courses->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.js-course-status').forEach(function (box) {
            box.addEventListener('change', function () {
                var wanted = box.checked;
                box.disabled = true;
                fetch(box.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ _token: '{{ csrf_token() }}', _method: 'PATCH' })
                })
                    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                    .then(function (data) {
                        box.checked = !!data.is_active;
                        if (window.toastr) toastr.success(data.message);
                    })
                    .catch(function () {
                        box.checked = !wanted;
                        if (window.toastr) toastr.error('Could not update the status. Please try again.');
                    })
                    .finally(function () { box.disabled = false; });
            });
        });
    </script>
@endpush
