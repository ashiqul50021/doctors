@extends('layouts.admin')

@section('title', 'Partner Hospitals - ' . ($siteSettings['site_name'] ?? 'abcsheba Admin'))

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-12">
            <h3 class="page-title">Partner Hospitals</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Partner Hospitals</li>
            </ul>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Add hospital</h5></div>
    <div class="card-body">
        <form action="{{ route('admin.partner-hospitals.store') }}" method="POST">
            @csrf
            @include('admin.partner-hospitals.form', ['hospital' => null])
            <button class="btn btn-primary mt-2">Add</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Hospital</th><th>Address / Phone</th><th>Discount</th><th>Commission</th><th>Login</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @forelse($hospitals as $h)
                    <tr>
                        <td><strong>{{ $h->name }}</strong></td>
                        <td>{{ $h->address }}@if($h->district || $h->area)<div class="small text-primary">{{ $h->area }}{{ $h->area && $h->district ? ', ' : '' }}{{ $h->district }}</div>@endif<div class="small text-muted">{{ $h->phone }}</div></td>
                        <td>{{ $h->discountLabel() ?: '-' }}</td>
                        <td>{{ $h->commission_percent !== null ? rtrim(rtrim(number_format($h->commission_percent, 2), '0'), '.') . '%' : '-' }}</td>
                        <td>{!! $h->user_id ? '<span class="badge bg-success">আছে</span>' : '<span class="badge bg-secondary">নেই</span>' !!}</td>
                        <td><span class="badge {{ $h->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $h->is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.partner-hospitals.edit', $h->id) }}" class="btn btn-sm bg-success-light"><i class="fe fe-pencil"></i> Edit</a>
                            <form action="{{ route('admin.partner-hospitals.destroy', $h->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm(@js('Delete ' . $h->name . '?'));">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm bg-danger-light"><i class="fe fe-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">এখনো কোনো hospital যোগ করা হয়নি।</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
