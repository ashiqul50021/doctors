@extends('layouts.admin')

@section('title', 'Course Categories - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Course Categories</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.courses.index') }}">Courses</a></li>
                    <li class="breadcrumb-item active">Categories</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card card-table">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-center mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Courses</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                    <tr>
                                        <td>
                                            <strong>{{ $category->name }}</strong>
                                            @if($category->description)
                                                <div class="small text-muted">{{ Str::limit($category->description, 80) }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $category->courses_count }}</td>
                                        <td>
                                            @if($category->is_active)
                                                <span class="badge badge-pill bg-success-light">Active</span>
                                            @else
                                                <span class="badge badge-pill bg-danger-light">Hidden</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <div class="actions">
                                                <a href="{{ route('courses.admin.categories.edit', $category) }}" class="btn btn-sm bg-success-light">
                                                    <i class="fe fe-pencil"></i> Edit
                                                </a>
                                                <form action="{{ route('courses.admin.categories.destroy', $category) }}" method="POST"
                                                    class="d-inline-block" onsubmit="return confirm('Delete this category?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm bg-danger-light"
                                                        @if($category->courses_count > 0) disabled title="Move its courses to another category first" @endif>
                                                        <i class="fe fe-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted p-4">No categories yet. Add the first one using the form.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Add Category</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('courses.admin.categories.store') }}" method="POST">
                        @csrf
                        @include('courses::backend.categories._form', ['category' => new \Modules\Courses\Models\CourseCategory()])
                        <button type="submit" class="btn btn-primary btn-block w-100">Add Category</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
