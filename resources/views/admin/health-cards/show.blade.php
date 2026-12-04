@extends('layouts.admin')

@section('title', 'Health Card ' . $card->card_number . ' - ' . ($siteSettings['site_name'] ?? 'abcsheba Admin'))

@section('content')
@php
    $user = $patient->user;
    $photo = $patient->profile_image ? asset($patient->profile_image) : asset('assets/img/patients/patient.jpg');
    $badge = ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger', 'revoked' => 'bg-secondary'][$card->status] ?? 'bg-secondary';
    $age = $patient->date_of_birth ? \Carbon\Carbon::parse($patient->date_of_birth)->age : null;
    $realEmail = \App\Support\HealthCardNotifier::realEmail($user->email);
@endphp
<div class="page-header">
    <div class="row">
        <div class="col-sm-12">
            <h3 class="page-title">Health Card Details</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.health-cards.index') }}">Health Cards</a></li>
                <li class="breadcrumb-item active">{{ $card->card_number }}</li>
            </ul>
        </div>
    </div>
</div>

@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

{{-- ===== Who + status + approve / reject ===== --}}
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <img src="{{ $photo }}" alt="" style="width:78px;height:78px;border-radius:50%;object-fit:cover;">
            <div class="flex-grow-1">
                <h4 class="mb-1">{{ $user->name }}</h4>
                <div class="text-muted small">
                    PT{{ sprintf('%04d', $patient->id) }}
                    @if($age !== null) · {{ $age }} years @endif
                    @if($patient->gender) · {{ ucfirst($patient->gender) }} @endif
                    @if($patient->blood_group) · <b class="text-danger">{{ $patient->blood_group }}</b> @endif
                </div>
                <div class="small mt-1">
                    <i class="fe fe-phone me-1"></i>{{ $patient->phone ?: 'মোবাইল নেই' }}
                    <span class="mx-2">|</span>
                    <i class="fe fe-mail me-1"></i>{{ $realEmail ?: 'আসল ইমেইল নেই (ইমেইল পাঠানো হবে না)' }}
                </div>
                @if($patient->address)<div class="small text-muted"><i class="fe fe-map-pin me-1"></i>{{ $patient->address }}@if($patient->city), {{ $patient->city }}@endif</div>@endif
            </div>
            <div class="text-end">
                <div><code>{{ $card->card_number }}</code></div>
                <span class="badge {{ $badge }}">{{ ucfirst($card->status) }}</span>
                @if($card->isExpired())<span class="badge bg-danger">Expired</span>@endif
                <div class="small text-muted mt-1">
                    Requested: {{ optional($card->requested_at)->format('d/m/Y') ?? '-' }}
                    @if($card->expires_at) · Expires: {{ $card->expires_at->format('d/m/Y') }}@endif
                </div>
                @if($card->agent)<div class="small text-muted">Agent: {{ optional($card->agent->user)->name }} ({{ $card->agent->referral_code }})</div>@endif
                @if($card->status === 'rejected' && $card->rejected_reason)<div class="small text-danger">কারণ: {{ $card->rejected_reason }}</div>@endif
            </div>
        </div>

        <hr>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if($card->status !== 'approved')
                <form action="{{ route('admin.health-cards.approve', $card->id) }}" method="POST"
                      onsubmit="return confirm('তথ্য দেখে নিয়েছেন? Approve করলে রোগীকে ইমেইলে জানানো হবে।');">
                    @csrf
                    <button class="btn btn-success"><i class="fe fe-check me-1"></i> Approve</button>
                </form>
            @endif
            @if($card->status === 'pending')
                <form action="{{ route('admin.health-cards.reject', $card->id) }}" method="POST"
                      onsubmit="var r = prompt('Reject করার কারণ লিখুন:'); if (!r) return false; this.reason.value = r; return true;">
                    @csrf <input type="hidden" name="reason" value="">
                    <button class="btn btn-outline-danger"><i class="fe fe-x me-1"></i> Reject</button>
                </form>
            @endif
            @if($card->status === 'approved')
                <form action="{{ route('admin.health-cards.revoke', $card->id) }}" method="POST"
                      onsubmit="return confirm('এই কার্ডটি বাতিল করবেন? QR সাথে সাথে অচল হবে।');">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="fe fe-slash me-1"></i> Revoke</button>
                </form>
            @endif
            <a href="{{ route('admin.health-cards.index') }}" class="btn btn-outline-secondary ms-auto"><i class="fe fe-arrow-left me-1"></i> Back</a>
        </div>
        <div class="small text-muted mt-2">নিচের তথ্য ঠিক করে "সংশোধন সেভ করুন" চাপুন, তারপর Approve করুন।</div>
    </div>
</div>

{{-- ===== Full record, editable (mobile is read-only) ===== --}}
@include('frontend.partials.health-info-form', ['patient' => $patient, 'adminMode' => true, 'healthInfoAction' => route('admin.health-cards.update', $card->id)])

{{-- ===== Recent activity on this card ===== --}}
<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">সাম্প্রতিক কার্যক্রম</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>তারিখ</th><th>কে</th><th>কী</th></tr></thead>
                <tbody>
                @php
                    $how = ['doctor_scan' => 'ডাক্তার QR স্ক্যান', 'doctor_profile' => 'ডাক্তার প্রোফাইল থেকে', 'public_scan' => 'QR স্ক্যান (লগইন ছাড়া)', 'emergency' => 'QR স্ক্যান', 'public' => 'QR স্ক্যান', 'admin_edit' => 'Admin সংশোধন'];
                @endphp
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d/m/Y h:i A') }}</td>
                        <td>{{ optional($log->viewer)->name ?? 'লগইন ছাড়া' }}</td>
                        <td>{{ $how[$log->type] ?? $log->type }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">কোনো কার্যক্রম নেই।</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
