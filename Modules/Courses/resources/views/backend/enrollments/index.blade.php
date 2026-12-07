@extends('layouts.admin')

@section('title', 'Course Enrollments - Admin')

@section('content')
    @php
        $statusClass = ['active' => 'bg-success-light', 'completed' => 'bg-info-light', 'pending' => 'bg-warning-light', 'cancelled' => 'bg-danger-light'];
        $paymentClass = ['paid' => 'bg-success-light', 'free' => 'bg-info-light', 'pending' => 'bg-warning-light'];
    @endphp

    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Enrollments &amp; Payments</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.admin.courses.index') }}">Courses</a></li>
                    <li class="breadcrumb-item active">Enrollments</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        @foreach([
            ['Students with access', number_format($totals['students'])],
            ['Paid enrollments', number_format($totals['paid'])],
            ['Course revenue', '৳' . number_format($totals['revenue'], 2)],
            ['Awaiting payment', number_format($totals['pending'])],
        ] as [$label, $value])
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-1">{{ $value }}</h4>
                        <small class="text-muted">{{ $label }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('courses.admin.enrollments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="small text-muted mb-1" for="f_search">Student, email or transaction ID</label>
                    <input type="text" name="search" id="f_search" class="form-control" value="{{ $filters['search'] }}">
                </div>
                <div class="col-md-3">
                    <label class="small text-muted mb-1" for="f_course">Course</label>
                    <select name="course" id="f_course" class="form-control">
                        <option value="">All courses</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" {{ $filters['course'] === $course->id ? 'selected' : '' }}>{{ Str::limit($course->title, 50) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="small text-muted mb-1" for="f_status">Status</label>
                    <select name="status" id="f_status" class="form-control">
                        <option value="">All statuses</option>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex">
                    <button type="submit" class="btn btn-primary w-100 mr-2 me-2">Filter</button>
                    <a href="{{ route('courses.admin.enrollments.index') }}" class="btn btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-table">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-center mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Agent</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($enrollments as $enrollment)
                            <tr>
                                <td>
                                    <strong>{{ $enrollment->user->name ?? 'Deleted user' }}</strong>
                                    <div class="small text-muted">{{ $enrollment->user->email ?? '' }}</div>
                                </td>
                                <td>
                                    @if($enrollment->course)
                                        <a href="{{ route('courses.admin.courses.show', $enrollment->course_id) }}">{{ Str::limit($enrollment->course->title, 40) }}</a>
                                    @else
                                        <span class="text-muted">Deleted course</span>
                                    @endif
                                </td>
                                <td>৳{{ number_format((float) $enrollment->amount, 2) }}</td>
                                <td>
                                    <span class="badge badge-pill {{ $paymentClass[$enrollment->payment_status] ?? 'bg-danger-light' }}">{{ ucfirst($enrollment->payment_status ?? 'n/a') }}</span>
                                    @if($enrollment->payment_tran_id)
                                        <div class="small text-muted">{{ $enrollment->payment_tran_id }}</div>
                                    @endif
                                </td>
                                <td><span class="badge badge-pill {{ $statusClass[$enrollment->status] ?? 'bg-info-light' }}">{{ ucfirst($enrollment->status) }}</span></td>
                                <td>{{ (int) $enrollment->progress }}%</td>
                                <td>{{ $enrollment->agent->referral_code ?? '—' }}</td>
                                <td class="text-nowrap">
                                    {{ $enrollment->created_at->format('d/m/Y') }}
                                    @if($enrollment->paid_at)
                                        <div class="small text-muted">Paid {{ $enrollment->paid_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted p-4">No enrollments match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $enrollments->links() }}</div>
        </div>
    </div>
@endsection
