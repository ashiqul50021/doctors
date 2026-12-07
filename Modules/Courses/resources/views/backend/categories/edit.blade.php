@extends('layouts.admin')

@section('title', 'Edit Category - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Edit Category</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.categories.index') }}">Course Categories</a></li>
                    <li class="breadcrumb-item active">{{ Str::limit($category->name, 40) }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('courses.admin.categories.update', $category) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('courses::backend.categories._form')
                        <div class="text-right">
                            <a href="{{ route('courses.admin.categories.index') }}" class="btn btn-light mr-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Category</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
