@extends('layouts.app')

@section('title', 'Hospital Portal - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
@php
    $badge = ['pending' => 'bg-warning text-dark', 'verified' => 'bg-success', 'disputed' => 'bg-danger', 'cancelled' => 'bg-secondary'];
    $label = ['pending' => 'রোগীর নিশ্চিতকরণের অপেক্ষায়', 'verified' => 'রোগী নিশ্চিত করেছেন', 'disputed' => 'রোগী আপত্তি করেছেন', 'cancelled' => 'বাতিল'];
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
<div class="content" style="padding-top: 110px;">
    <div class="container" style="max-width: 980px;">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h3 class="mb-0"><i class="fas fa-hospital text-primary me-2"></i>{{ $hospital->name }}</h3>
                <div class="text-muted small">
                    Health Card ডিসকাউন্ট: <b>{{ $hospital->discount_percent !== null ? rtrim(rtrim(number_format($hospital->discount_percent, 2), '0'), '.') . '%' : 'এখনো ঠিক হয়নি' }}</b>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="fas fa-sign-out-alt me-1"></i> Logout</button></form>
        </div>

        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        {{-- ===== Health package invoice ===== --}}
        <div class="card mb-3 border-success">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-file-invoice text-success me-2"></i>Health Package ইনভয়েস</h5>
                <form action="{{ route('hospital.dashboard') }}" method="GET" class="row g-2">
                    <div class="col-sm-9"><input type="text" name="inv" value="{{ $inv }}" class="form-control" placeholder="ইনভয়েস নম্বর (PKG-241206-1234)" autocomplete="off"></div>
                    <div class="col-sm-3 d-grid"><button class="btn btn-success"><i class="fas fa-search me-1"></i> খুঁজুন</button></div>
                </form>
                @if($invError)<div class="alert alert-warning mt-3 mb-0">{{ $invError }}</div>@endif
                @if($invBooking)
                    @php $st = $invBooking->stage(); @endphp
                    <div class="border rounded p-3 mt-3">
                        <div class="d-flex justify-content-between flex-wrap">
                            <div><b>{{ $invBooking->package_title }}</b> <span class="text-muted">· {{ $invBooking->invoice_no }}</span><br>
                                রোগী: {{ optional($invBooking->patient->user)->name }}@if($invBooking->patient->phone) · {{ $invBooking->patient->phone }}@endif</div>
                            <div class="text-end"><span class="badge bg-{{ ['booked'=>'warning text-dark','billed'=>'info','confirmed'=>'success','disputed'=>'danger'][$st] ?? 'secondary' }}">{{ ['booked'=>'বিলের অপেক্ষায়','billed'=>'রোগীর নিশ্চিতকরণের অপেক্ষায়','confirmed'=>'রোগী নিশ্চিত করেছেন','disputed'=>'রোগী আপত্তি করেছেন'][$st] ?? $st }}</span></div>
                        </div>
                        <table class="table table-sm mt-2 mb-2">
                            @foreach($invBooking->tests as $t)<tr><td>{{ $t['name'] }}</td><td class="text-end">{{ $fmt($t['price']) }}</td></tr>@endforeach
                            <tr class="fw-bold"><td>Total price</td><td class="text-end">{{ $fmt($invBooking->subtotal) }}</td></tr>
                            <tr><td>Discount ({{ rtrim(rtrim(number_format($invBooking->discount_percent, 2), '0'), '.') }}%)</td><td class="text-end">− {{ $fmt($invBooking->discount_amount) }}</td></tr>
                            @if((float) $invBooking->coupon_discount > 0)<tr><td>Coupon discount ({{ $invBooking->coupon_code }})</td><td class="text-end">− {{ $fmt($invBooking->coupon_discount) }}</td></tr>@endif
                            <tr><td>Doctor fee</td><td class="text-end">+ {{ $fmt($invBooking->doctor_fee) }}</td></tr>
                            <tr class="fw-bold table-success"><td>Total payable (রোগীর কাছ থেকে নিন)</td><td class="text-end">৳{{ $fmt($invBooking->total_payable) }}</td></tr>
                        </table>
                        @if($st === 'booked')
                            <form action="{{ route('hospital.package.bill', $invBooking->id) }}" method="POST" onsubmit="return confirm('রোগীকে সেবা দিচ্ছেন? রোগীকে বিলের মেসেজ চলে যাবে।');">
                                @csrf
                                <button class="btn btn-success"><i class="fas fa-paper-plane me-1"></i> বিল নিশ্চিত করে রোগীকে জানান</button>
                            </form>
                        @endif
                    </div>
                @endif
                @if($pkgBookings->isNotEmpty())
                    <div class="small text-muted mt-3 mb-1">সাম্প্রতিক প্যাকেজ ইনভয়েস</div>
                    <div class="table-responsive"><table class="table table-sm mb-0">
                        @foreach($pkgBookings as $b)
                            <tr><td><a href="{{ route('hospital.dashboard', ['inv' => $b->invoice_no]) }}">{{ $b->invoice_no }}</a></td><td>{{ optional($b->patient->user)->name }}</td><td>{{ $b->package_title }}</td><td class="text-end">৳{{ $fmt($b->total_payable) }}</td><td>{{ ['booked'=>'বিলের অপেক্ষায়','billed'=>'রোগীর নিশ্চিতকরণের অপেক্ষায়','confirmed'=>'নিশ্চিত','disputed'=>'আপত্তি'][$b->stage()] ?? '' }}</td></tr>
                        @endforeach
                    </table></div>
                @endif
            </div>
        </div>

        {{-- ===== Step 1: find the card ===== --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="mb-3"><span class="badge bg-primary me-1">১</span> রোগীর Health Card খুঁজুন</h5>
                <form action="{{ route('hospital.dashboard') }}" method="GET" class="row g-2">
                    <div class="col-sm-9">
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="কার্ড নম্বর (ABC-1234-5678) বা স্ক্যান করা লিংক" autocomplete="off" autofocus>
                    </div>
                    <div class="col-sm-3 d-grid"><button class="btn btn-primary"><i class="fas fa-search me-1"></i> খুঁজুন</button></div>
                </form>
                <div class="text-muted small mt-2">কার্ডের পেছনে বারকোডের নিচে নম্বর লেখা আছে। USB বারকোড স্ক্যানার থাকলে ঘরটিতে ক্লিক করে কার্ডের বারকোড স্ক্যান করলেই নম্বর বসে যাবে।</div>

                <div class="text-center mt-3">
                    <button type="button" id="startScan" class="btn btn-outline-primary"><i class="fas fa-camera me-1"></i> ক্যামেরা দিয়ে কার্ড স্ক্যান করুন (QR / বারকোড)</button>
                    <div class="mt-2">
                        <label class="btn btn-outline-secondary btn-sm mb-0"><i class="fas fa-image me-1"></i> অথবা কার্ডের ছবি তুলে স্ক্যান করুন
                            <input type="file" id="scanPhoto" accept="image/*" capture="environment" class="d-none">
                        </label>
                    </div>
                    <div id="qrReader" class="mx-auto mt-3" style="max-width: 360px;"></div>
                    <div id="scanMsg" class="small text-muted mt-2"></div>
                </div>
                @if($error)<div class="alert alert-warning mt-3 mb-0">{{ $error }}</div>@endif
            </div>
        </div>

        {{-- ===== Step 2: enter the bill ===== --}}
        @if($card)
            @php
                $p = $card->patient;
                $photo = $p->profile_image ? asset($p->profile_image) : asset('assets/img/default-avatar.svg');
                $dp = (float) ($hospital->discount_percent ?? 0);
            @endphp
            <div class="card mb-3 border-success">
                <div class="card-body">
                    <h5 class="mb-3"><span class="badge bg-primary me-1">২</span> বিল এন্ট্রি</h5>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ $photo }}" alt="" style="width:64px;height:64px;border-radius:50%;object-fit:cover;">
                        <div>
                            <div class="fw-bold fs-5">{{ $p->user->name }}</div>
                            <div class="small text-muted">PT{{ sprintf('%04d', $p->id) }} · <span class="badge bg-success">Valid</span> {{ $card->card_number }} · {{ optional($card->expires_at)->format('m/Y') }} পর্যন্ত</div>
                        </div>
                    </div>

                    @if($hospital->discount_percent === null)
                        <div class="alert alert-warning mb-0">Admin এখনো এই হাসপাতালের ডিসকাউন্ট % ঠিক করেননি, তাই এন্ট্রি করা যাচ্ছে না।</div>
                    @else
                        <form action="{{ route('hospital.redeem') }}" method="POST" class="row g-3" id="redeemForm">
                            @csrf
                            <input type="hidden" name="card_id" value="{{ $card->id }}">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">মোট বিল (৳) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="1" name="bill_amount" id="bill" class="form-control" required value="{{ old('bill_amount') }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">সেবার ধরন</label>
                                <input type="text" name="service" class="form-control" maxlength="255" placeholder="যেমন: Consultation, Lab test, Admission" value="{{ old('service') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">তারিখ</label>
                                <input type="date" name="visit_date" class="form-control" required max="{{ now()->toDateString() }}" min="{{ now()->subDays(7)->toDateString() }}" value="{{ old('visit_date', now()->toDateString()) }}">
                            </div>
                            <div class="col-12">
                                <div class="p-3 rounded bg-light" id="calc" style="display:none;">
                                    মোট বিল <b id="cBill">0</b> ৳ → ডিসকাউন্ট ({{ rtrim(rtrim(number_format($dp, 2), '0'), '.') }}%) <b id="cDisc" class="text-success">0</b> ৳ →
                                    <span class="fs-5">রোগীর কাছ থেকে নিন: <b id="cPay" class="text-primary">0</b> ৳</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info small mb-2">
                                    <i class="fas fa-shield-alt me-1"></i> সঠিক বিল লিখুন। রোগী নিজের Health Card পেজে এই পরিমাণ দেখে নিশ্চিত করবেন, কম লিখে বেশি নিলে রোগী আপত্তি জানাবেন।
                                </div>
                                <button class="btn btn-success"><i class="fas fa-check me-1"></i> ডিসকাউন্ট রেকর্ড করুন</button>
                            </div>
                        </form>
                        <script>
                            (function () {
                                var pct = {{ $dp }};
                                var bill = document.getElementById('bill'), box = document.getElementById('calc');
                                function f(n) { return n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
                                function calc() {
                                    var b = parseFloat(bill.value);
                                    if (!(b > 0)) { box.style.display = 'none'; return; }
                                    var d = Math.round(b * pct) / 100;
                                    document.getElementById('cBill').textContent = f(b);
                                    document.getElementById('cDisc').textContent = f(d);
                                    document.getElementById('cPay').textContent = f(b - d);
                                    box.style.display = 'block';
                                }
                                bill.addEventListener('input', calc); calc();
                            })();
                        </script>
                    @endif
                </div>
            </div>
        @endif

        {{-- ===== Summary ===== --}}
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><div class="small text-muted">অপেক্ষমান</div><div class="fs-4 fw-bold">{{ $totals['pending']->c ?? 0 }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><div class="small text-muted">নিশ্চিত হয়েছে</div><div class="fs-4 fw-bold">{{ $totals['verified']->c ?? 0 }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><div class="small text-muted">মোট ডিসকাউন্ট দেওয়া</div><div class="fs-4 fw-bold">৳{{ $fmt(($totals['verified']->disc ?? 0)) }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="card border-warning"><div class="card-body py-3"><div class="small text-muted">কমিশন বাকি</div><div class="fs-4 fw-bold text-warning">৳{{ $fmt($unpaid) }}</div></div></div></div>
        </div>

        {{-- ===== History ===== --}}
        <div class="card mb-5">
            <div class="card-header bg-white"><h5 class="mb-0">সাম্প্রতিক এন্ট্রি</h5></div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>তারিখ</th><th>রোগী</th><th class="text-end">বিল</th><th class="text-end">ডিসকাউন্ট</th><th class="text-end">রোগী দেবেন</th><th class="text-end">কমিশন</th><th>অবস্থা</th><th></th></tr></thead>
                    <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r->visit_date->format('d/m/Y') }}</td>
                            <td>{{ optional(optional($r->patient)->user)->name ?? '-' }}<div class="small text-muted">{{ $r->service }}</div></td>
                            <td class="text-end">{{ $fmt($r->bill_amount) }}</td>
                            <td class="text-end">{{ $fmt($r->discount_amount) }}</td>
                            <td class="text-end">{{ $fmt($r->patient_pays) }}</td>
                            <td class="text-end">{{ $fmt($r->commission_amount) }}@if($r->status === 'verified')<div class="small {{ $r->received_at ? 'text-success' : 'text-warning' }}">{{ $r->received_at ? 'পরিশোধিত' : 'বাকি' }}</div>@endif</td>
                            <td><span class="badge {{ $badge[$r->status] ?? 'bg-secondary' }}">{{ $label[$r->status] ?? $r->status }}</span>
                                @if($r->status === 'disputed' && $r->dispute_reason)<div class="small text-danger">{{ $r->dispute_reason }}</div>@endif</td>
                            <td class="text-end">
                                @if($r->status === 'pending')
                                    <form action="{{ route('hospital.cancel', $r->id) }}" method="POST" onsubmit="return confirm('এই এন্ট্রি বাতিল করবেন?');">@csrf<button class="btn btn-sm btn-outline-danger">বাতিল</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">এখনো কোনো এন্ট্রি নেই।</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    (function () {
        var btn = document.getElementById('startScan');
        var msg = document.getElementById('scanMsg');
        var photo = document.getElementById('scanPhoto');
        var scanner = null, done = false;
        var go = @json(route('hospital.dashboard'));

        function makeScanner() {
            return new Html5Qrcode('qrReader', {
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE, Html5QrcodeSupportedFormats.CODE_128],
                experimentalFeatures: { useBarCodeDetectorIfSupported: true },
                verbose: false
            });
        }

        // our QR link, or the card number printed as the barcode
        function accept(text) {
            text = (text || '').trim();
            var isLink = /\/card\/[A-Za-z0-9]{40}$/.test(text) && text.indexOf(window.location.origin) === 0;
            var isNumber = /^ABC-\d{4}-\d{4}$/i.test(text);
            if (!(isLink || isNumber)) { return false; }
            done = true;
            window.location.href = go + '?q=' + encodeURIComponent(text);
            return true;
        }

        btn.addEventListener('click', function () {
            if (!window.Html5Qrcode) { msg.textContent = 'স্ক্যানার লোড হয়নি, কার্ড নম্বর লিখে খুঁজুন।'; return; }
            btn.disabled = true;
            msg.textContent = 'কার্ডটি ক্যামেরার কাছে ধরুন (QR পুরো ফ্রেমে আসুক), হাত স্থির রাখুন...';
            scanner = makeScanner();
            // No small scan box: the whole camera picture is searched, so a small QR is still found.
            scanner.start(
                { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } },
                { fps: 15 },
                function (text) {
                    if (done) { return; }
                    if (accept(text)) { scanner.stop().catch(function () {}); }
                    else { msg.textContent = 'এটি abcsheba এর Health Card নয়।'; }
                },
                function () {}
            ).catch(function () {
                btn.disabled = false;
                msg.textContent = 'ক্যামেরা চালু করা যায়নি। ক্যামেরার অনুমতি দিন অথবা কার্ড নম্বর লিখে খুঁজুন।';
            });
        });

        // Fallback: take a sharp photo of the card with the phone camera app and read it.
        photo.addEventListener('change', function () {
            var file = photo.files && photo.files[0];
            if (!file || !window.Html5Qrcode) { return; }
            msg.textContent = 'ছবি পড়া হচ্ছে...';
            var run = function () {
                var s = makeScanner();
                s.scanFile(file, false).then(function (text) {
                    if (!accept(text)) { msg.textContent = 'এটি abcsheba এর Health Card নয়।'; }
                }).catch(function () {
                    msg.textContent = 'ছবিতে QR/বারকোড পাওয়া যায়নি। কার্ডটি কাছ থেকে, আলোতে, পরিষ্কার ছবি তুলুন অথবা নম্বর লিখুন।';
                });
            };
            if (scanner && scanner.isScanning) { scanner.stop().then(run).catch(run); } else { run(); }
            photo.value = '';
        });
    })();
</script>
@endpush
