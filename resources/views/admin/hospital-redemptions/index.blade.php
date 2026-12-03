@extends('layouts.admin')

@section('title', 'Hospital Redemptions - ' . ($siteSettings['site_name'] ?? 'abcsheba Admin'))

@section('content')
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $badge = ['pending' => 'bg-warning text-dark', 'verified' => 'bg-success', 'disputed' => 'bg-danger', 'cancelled' => 'bg-secondary'];
@endphp
<div class="page-header">
    <div class="row">
        <div class="col-sm-12">
            <h3 class="page-title">Hospital Redemptions &amp; Commission</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Hospital Redemptions</li>
            </ul>
        </div>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

{{-- ===== Per hospital summary (only patient-confirmed bills count) ===== --}}
<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Hospital অনুযায়ী হিসাব (শুধু রোগী-নিশ্চিত বিল)</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>Hospital</th><th class="text-end">Visits</th><th class="text-end">মোট বিল</th><th class="text-end">রোগীকে ডিসকাউন্ট</th>
                    <th class="text-end">আমাদের কমিশন</th><th class="text-end">Agent অংশ</th><th class="text-end">আমার নিট</th>
                    <th class="text-end">পেয়েছি</th><th class="text-end">হাসপাতালের কাছে বাকি</th>
                </tr></thead>
                <tbody>
                @php $t = ['visits' => 0, 'bill' => 0, 'discount' => 0, 'commission' => 0, 'agent' => 0, 'received' => 0]; @endphp
                @forelse($hospitals as $h)
                    @php
                        $s = $summary[$h->id] ?? null;
                        if (!$s) { continue; }
                        $t['visits'] += $s->visits; $t['bill'] += $s->bill; $t['discount'] += $s->discount;
                        $t['commission'] += $s->commission; $t['agent'] += $s->agent_share; $t['received'] += $s->received;
                    @endphp
                    <tr>
                        <td><a href="{{ route('admin.hospital-redemptions.index', ['hospital' => $h->id]) }}"><strong>{{ $h->name }}</strong></a></td>
                        <td class="text-end">{{ $s->visits }}</td>
                        <td class="text-end">{{ $fmt($s->bill) }}</td>
                        <td class="text-end">{{ $fmt($s->discount) }}</td>
                        <td class="text-end">{{ $fmt($s->commission) }}</td>
                        <td class="text-end">{{ $fmt($s->agent_share) }}</td>
                        <td class="text-end">{{ $fmt($s->commission - $s->agent_share) }}</td>
                        <td class="text-end text-success">{{ $fmt($s->received) }}</td>
                        <td class="text-end fw-bold {{ $s->commission - $s->received > 0 ? 'text-danger' : '' }}">{{ $fmt($s->commission - $s->received) }}</td>
                    </tr>
                @empty
                @endforelse
                @if($t['visits'] > 0)
                    <tr class="table-light fw-bold">
                        <td>মোট</td><td class="text-end">{{ $t['visits'] }}</td><td class="text-end">{{ $fmt($t['bill']) }}</td><td class="text-end">{{ $fmt($t['discount']) }}</td>
                        <td class="text-end">{{ $fmt($t['commission']) }}</td><td class="text-end">{{ $fmt($t['agent']) }}</td><td class="text-end">{{ $fmt($t['commission'] - $t['agent']) }}</td>
                        <td class="text-end">{{ $fmt($t['received']) }}</td><td class="text-end">{{ $fmt($t['commission'] - $t['received']) }}</td>
                    </tr>
                @else
                    <tr><td colspan="9" class="text-center text-muted py-3">এখনো কোনো নিশ্চিত বিল নেই।</td></tr>
                @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== Filters ===== --}}
<div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
    @foreach(['all' => 'All', 'pending' => 'Pending', 'verified' => 'Verified', 'unpaid' => 'Commission বাকি', 'disputed' => 'Disputed', 'cancelled' => 'Cancelled'] as $key => $label)
        <a href="{{ route('admin.hospital-redemptions.index', array_filter(['status' => $key, 'hospital' => $hospitalId ?: null])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-primary' }}">
            {{ $label }}@if($key === 'unpaid') ({{ $unpaidCount }})@elseif($key !== 'all') ({{ $counts[$key] ?? 0 }})@endif
        </a>
    @endforeach
    @if($hospitalId)<a href="{{ route('admin.hospital-redemptions.index', ['status' => $status]) }}" class="btn btn-sm btn-outline-secondary">সব hospital</a>@endif
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr>
                    <th>#</th><th>তারিখ</th><th>Hospital</th><th>রোগী</th><th class="text-end">বিল</th><th class="text-end">ডিসকাউন্ট</th>
                    <th class="text-end">কমিশন</th><th>Agent</th><th>অবস্থা</th><th class="text-end">Action</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        <td class="text-nowrap">{{ $r->visit_date->format('d/m/Y') }}</td>
                        <td>{{ optional($r->hospital)->name }}<div class="small text-muted">{{ $r->service }}</div></td>
                        <td>{{ optional(optional($r->patient)->user)->name ?? '-' }}</td>
                        <td class="text-end">{{ $fmt($r->bill_amount) }}</td>
                        <td class="text-end">{{ $fmt($r->discount_amount) }}<div class="small text-muted">{{ rtrim(rtrim(number_format($r->discount_percent, 2), '0'), '.') }}%</div></td>
                        <td class="text-end">{{ $fmt($r->commission_amount) }}<div class="small text-muted">{{ rtrim(rtrim(number_format($r->commission_percent, 2), '0'), '.') }}%</div></td>
                        <td>
                            @if($r->agent)
                                {{ optional($r->agent->user)->name }}
                                <div class="small text-muted">৳{{ $fmt($r->agent_amount) }} ({{ rtrim(rtrim(number_format($r->agent_rate, 2), '0'), '.') }}%)
                                    @if($r->agent_credited_at)<span class="text-success">· জমা হয়েছে</span>@endif</div>
                            @else - @endif
                        </td>
                        <td>
                            <span class="badge {{ $badge[$r->status] ?? 'bg-secondary' }}">{{ ucfirst($r->status) }}</span>
                            @if($r->status === 'verified')<div class="small {{ $r->received_at ? 'text-success' : 'text-danger' }}">{{ $r->received_at ? 'কমিশন পেয়েছি ' . $r->received_at->format('d/m/Y') : 'কমিশন বাকি' }}</div>@endif
                            @if($r->status === 'disputed')<div class="small text-danger">{{ $r->dispute_reason }}</div>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($r->status === 'verified' && !$r->received_at)
                                <form action="{{ route('admin.hospital-redemptions.received', $r->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('হাসপাতাল ৳{{ $fmt($r->commission_amount) }} কমিশন দিয়েছে বলে নিশ্চিত?{{ $r->agent_id ? ' Agent এর অংশ এখনই ওয়ালেটে জমা হবে।' : '' }}');">
                                    @csrf
                                    <button class="btn btn-sm bg-success-light"><i class="fe fe-check"></i> কমিশন পেয়েছি</button>
                                </form>
                            @endif
                            @if($r->status === 'disputed')
                                <form action="{{ route('admin.hospital-redemptions.resolve', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('এন্ট্রিটি বাতিল করবেন?');">
                                    @csrf <input type="hidden" name="action" value="cancel">
                                    <button class="btn btn-sm bg-danger-light">বাতিল</button>
                                </form>
                                <form action="{{ route('admin.hospital-redemptions.resolve', $r->id) }}" method="POST" class="d-inline">
                                    @csrf <input type="hidden" name="action" value="verify">
                                    <button class="btn btn-sm bg-success-light">সঠিক ধরুন</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">কোনো এন্ট্রি নেই।</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
