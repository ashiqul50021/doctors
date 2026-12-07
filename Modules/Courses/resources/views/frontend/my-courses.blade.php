@extends('layouts.app')

@section('title', 'My Courses - abcsheba')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}?v={{ @filemtime(base_path('assets/css/courses.css')) }}">
@endpush

@section('content')
    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
        <div class="container">
            <nav aria-label="breadcrumb" class="page-breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My Courses</li>
                </ol>
            </nav>
            <h1 class="breadcrumb-title">My Courses</h1>
        </div>
    </div>

    <div class="content">
        <div class="container">
            @if($sidebar)
                {{-- Same layout as the user's other dashboard pages: sidebar on the left. --}}
                <div class="row">
                    <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">
                        @include($sidebar)
                    </div>
                    <div class="col-md-7 col-lg-8 col-xl-9">
                        @include('courses::frontend.partials.my-course-cards', ['colClass' => 'col-md-12 col-lg-6 col-xl-4'])
                    </div>
                </div>
            @else
                @include('courses::frontend.partials.my-course-cards')
            @endif
        </div>
    </div>
@endsection
