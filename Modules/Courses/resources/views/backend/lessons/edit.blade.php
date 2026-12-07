@extends('layouts.admin')

@section('title', 'Edit Lesson - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Edit Lesson</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.courses.index') }}">Courses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.courses.show', $course) }}">{{ Str::limit($course->title, 40) }}</a></li>
                    <li class="breadcrumb-item active">Edit Lesson</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card">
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

            <form action="{{ route('courses.admin.courses.lessons.update', [$course, $lesson]) }}" method="POST">
                @csrf
                @method('PUT')
                @include('courses::backend.lessons._form')
                <div class="text-right">
                    <a href="{{ route('courses.admin.courses.show', $course) }}" class="btn btn-light mr-2">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Lesson</button>
                </div>
            </form>
        </div>
    </div>
@endsection
