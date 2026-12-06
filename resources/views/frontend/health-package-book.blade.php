@extends('layouts.app')

@section('title', $package->title . ' - Book - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
<div class="content" style="padding-top: 110px;">
    <div class="container" style="max-width: 860px;">
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="card mb-3">
            <div class="card-body">
                <h4 class="mb-1"><i class="{{ $package->icon }} text-primary me-2"></i>{{ $package->title }}</h4>
                <div class="text-muted small mb-2">{{ count($package->testList()) }} টি টেস্ট · ডিসকাউন্ট {{ rtrim(rtrim(number_format($amounts['discount_percent'], 2), '0'), '.') }}% · ডাক্তার ফি ৳{{ $fmt($amounts['doctor_fee']) }}</div>
                <table class="table table-sm mb-0">
                    @foreach($package->testList() as $t)<tr><td>{{ $t['name'] }}</td><td class="text-end">{{ $fmt($t['price']) }}</td></tr>@endforeach
                    <tr class="fw-bold"><td>Total price</td><td class="text-end">{{ $fmt($amounts['subtotal']) }}</td></tr>
                    <tr><td>Discount</td><td class="text-end text-success">− {{ $fmt($amounts['discount_amount']) }}</td></tr>
                    <tr><td>Doctor fee</td><td class="text-end">+ {{ $fmt($amounts['doctor_fee']) }}</td></tr>
                    <tr class="fw-bold table-success"><td>Total payable (হাসপাতালে দিতে হবে)</td><td class="text-end">৳{{ $fmt($amounts['total_payable']) }}</td></tr>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-map-marker-alt text-danger me-2"></i>কোথায় করাবেন?</h5>
                @if($areas->isEmpty())
                    <div class="alert alert-warning mb-0">এখনো কোনো পার্টনার হাসপাতালের জেলা/এলাকা যোগ করা হয়নি।</div>
                @else
                    <form method="GET" action="{{ route('health-packages.book', $package->id) }}" class="row g-2">
                        <input type="hidden" name="search" value="1">
                        <div class="col-12">
                            <input type="text" name="ref" value="{{ $refCode }}" class="form-control form-control-sm" placeholder="রেফারেল কোড (এজেন্টের কাছ থেকে পেয়ে থাকলে)">
                            @if($refAgent)<div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i>রেফারেল: {{ optional($refAgent->user)->name ?? $refAgent->referral_code }}</div>@endif
                        </div>
                        <div class="col-md-4">
                            <select name="district" id="selDistrict" class="form-select" required>
                                <option value="">District</option>
                                @foreach($areas as $d => $list)<option value="{{ $d }}" @selected($district === $d)>{{ $d }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="area" id="selArea" class="form-select"><option value="">Area (সব এলাকা)</option></select>
                        </div>
                        <div class="col-md-4 d-grid"><button class="btn btn-primary"><i class="fas fa-search me-1"></i> Search</button></div>
                    </form>
                @endif
            </div>
        </div>

        @if($hospitals !== null)
            <h5 class="mb-2">আমাদের সাথে চুক্তিবদ্ধ হাসপাতাল</h5>
            @forelse($hospitals as $h)
                <div class="card mb-2">
                    <div class="card-body d-flex flex-wrap align-items-center gap-2 justify-content-between">
                        <div>
                            <div class="fw-bold"><i class="fas fa-hospital text-success me-1"></i>{{ $h->name }}</div>
                            <div class="small text-muted">{{ $h->address }}@if($h->area) · {{ $h->area }}@endif @if($h->phone) · {{ $h->phone }}@endif</div>
                        </div>
                        @auth
                            @if(auth()->user()->role === 'patient')
                                <form action="{{ route('patient.package.booking.store', [$package->id, $h->id]) }}" method="POST">@csrf
                                    <input type="hidden" name="referral_code" value="{{ $refCode }}">
                                    <button class="btn btn-success">এই হাসপাতাল বেছে নিন <i class="fas fa-arrow-right ms-1"></i></button>
                                </form>
                            @else
                                <span class="small text-muted">শুধু রোগী অ্যাকাউন্ট থেকে বুক করা যায়</span>
                            @endif
                        @else
                            <a href="{{ route('login', ['role' => 'patient']) }}" class="btn btn-success">লগইন করে বুক করুন</a>
                        @endauth
                    </div>
                </div>
            @empty
                <div class="alert alert-info">এই এলাকায় আমাদের পার্টনার হাসপাতাল শীঘ্রই আসছে। অন্য এলাকা বা জেলা দেখুন।</div>
            @endforelse
        @endif
    </div>
</div>
<script>
(function () {
    var map = @json($areas);
    var d = document.getElementById('selDistrict'), a = document.getElementById('selArea');
    if (!d) return;
    function fill(sel) {
        a.innerHTML = '<option value="">Area (সব এলাকা)</option>';
        (map[d.value] || []).forEach(function (n) { var o = document.createElement('option'); o.value = n; o.textContent = n; if (n === sel) o.selected = true; a.appendChild(o); });
    }
    d.addEventListener('change', function () { fill(''); });
    fill(@json($area));
})();
</script>
@endsection
