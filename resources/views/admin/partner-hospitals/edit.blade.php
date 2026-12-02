@extends('layouts.admin')

@section('title', 'Edit Partner Hospital - ' . ($siteSettings['site_name'] ?? 'abcsheba Admin'))

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-12">
            <h3 class="page-title">Edit Partner Hospital</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.partner-hospitals.index') }}">Partner Hospitals</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ul>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.partner-hospitals.update', $hospital->id) }}" method="POST">
            @csrf @method('PUT')
            @include('admin.partner-hospitals.form', ['hospital' => $hospital])
            <button class="btn btn-primary mt-2">Save</button>
            <a href="{{ route('admin.partner-hospitals.index') }}" class="btn btn-light mt-2">Cancel</a>
        </form>
    </div>
</div>
@endsection
