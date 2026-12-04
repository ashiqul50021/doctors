@extends('layouts.admin')

@section('title', 'Health Cards - ' . ($siteSettings['site_name'] ?? 'abcsheba Admin'))

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-12">
            <h3 class="page-title">Health Cards</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Health Cards</li>
            </ul>
        </div>
    </div>
</div>

<div class="mb-3 d-flex flex-wrap gap-2">
    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'revoked' => 'Revoked', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.health-cards.index', ['status' => $key]) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-primary' }}">
            {{ $label }}@if($key !== 'all') ({{ $counts[$key] ?? 0 }})@else ({{ $counts->sum() }})@endif
        </a>
    @endforeach
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-center mb-0">
                        <thead>
                            <tr>
                                <th>Card No.</th>
                                <th>Patient</th>
                                <th>Phone</th>
                                <th>Blood</th>
                                <th>Agent</th>
                                <th>Requested</th>
                                <th>Status</th>
                                <th>Expires</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($cards as $card)
                            @php
                                $p = $card->patient;
                                $badge = ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger', 'revoked' => 'bg-secondary'][$card->status] ?? 'bg-secondary';
                            @endphp
                            <tr>
                                <td class="text-nowrap"><code>{{ $card->card_number }}</code></td>
                                <td>{{ optional(optional($p)->user)->name ?? 'N/A' }}<div class="small text-muted">PT{{ sprintf('%04d', optional($p)->id) }}</div></td>
                                <td>{{ optional($p)->phone ?? '-' }}</td>
                                <td>{{ optional($p)->blood_group ?? '-' }}</td>
                                <td style="min-width:170px;">
                                    <form action="{{ route('admin.health-cards.agent', $card->id) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        <input type="text" name="referral_code" class="form-control form-control-sm" placeholder="Agent code" value="{{ optional($card->agent)->referral_code }}">
                                        <button class="btn btn-sm btn-outline-primary" title="Save"><i class="fe fe-check"></i></button>
                                    </form>
                                    @if($card->agent)<div class="small text-muted">{{ optional($card->agent->user)->name }}</div>@endif
                                </td>
                                <td class="text-nowrap">{{ optional($card->requested_at)->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $badge }}">{{ ucfirst($card->status) }}</span>
                                    @if($card->isExpired())<span class="badge bg-danger">Expired</span>@endif
                                    @if($card->status === 'rejected' && $card->rejected_reason)<div class="small text-muted">{{ $card->rejected_reason }}</div>@endif
                                </td>
                                <td class="text-nowrap">{{ optional($card->expires_at)->format('d/m/Y') ?? '-' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.health-cards.show', $card->id) }}" class="btn btn-sm bg-primary-light"><i class="fe fe-eye"></i> Details / Edit</a>
                                    @if($card->status !== 'approved')
                                        <form action="{{ route('admin.health-cards.approve', $card->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm bg-success-light"><i class="fe fe-check"></i> Approve</button>
                                        </form>
                                    @endif
                                    @if($card->status === 'pending')
                                        <form action="{{ route('admin.health-cards.reject', $card->id) }}" method="POST" class="d-inline-flex gap-1 align-items-center"
                                              onsubmit="var r = prompt('Reject করার কারণ লিখুন:'); if (!r) return false; this.reason.value = r; return true;">
                                            @csrf
                                            <input type="hidden" name="reason" value="">
                                            <button class="btn btn-sm bg-danger-light"><i class="fe fe-x"></i> Reject</button>
                                        </form>
                                    @endif
                                    @if($card->status === 'approved')
                                        <form action="{{ route('admin.health-cards.revoke', $card->id) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('এই কার্ডটি বাতিল করবেন? QR সাথে সাথে অচল হবে।');">
                                            @csrf
                                            <button class="btn btn-sm bg-danger-light"><i class="fe fe-slash"></i> Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">কোনো কার্ড নেই।</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
