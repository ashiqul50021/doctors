@extends('layouts.app')

@section('title', 'Health Card - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .hc-wrap { display: flex; flex-wrap: wrap; gap: 24px; justify-content: center; }
    /* Credit-card proportions (85.6 x 54 mm) */
    .hc-card {
        width: 428px; height: 270px; border-radius: 16px; position: relative; overflow: hidden;
        color: #fff; box-shadow: 0 10px 30px rgba(15, 40, 100, .25); flex: 0 0 auto;
        -webkit-print-color-adjust: exact; print-color-adjust: exact;
    }
    .hc-front { background: linear-gradient(135deg, #1e3a8a 0%, #2958B7 55%, #0ea5e9 100%); padding: 18px 20px; }
    .hc-front::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); }
    .hc-brand { font-weight: 800; font-size: 20px; letter-spacing: .5px; }
    .hc-brand small { display: block; font-size: 9px; font-weight: 600; letter-spacing: 2px; opacity: .85; }
    .hc-qr { position: absolute; right: 18px; bottom: 18px; background: #fff; padding: 6px; border-radius: 8px; width: 112px; height: 112px; display: flex; align-items: center; justify-content: center; z-index: 2; }
    .hc-qr img, .hc-qr canvas { max-width: 100%; max-height: 100%; }
    .hc-name { font-size: 19px; font-weight: 700; margin-top: 30px; text-transform: uppercase; max-width: 270px; line-height: 1.15; }
    .hc-meta { font-size: 11px; opacity: .92; margin-top: 4px; }
    .hc-number { font-family: 'Courier New', monospace; font-size: 20px; letter-spacing: 2px; margin-top: 16px; font-weight: 700; }
    .hc-foot { position: absolute; left: 20px; bottom: 16px; font-size: 10px; display: flex; gap: 18px; }
    .hc-foot b { display: block; font-size: 13px; }
    .hc-photo { position: absolute; right: 20px; top: 14px; width: 70px; height: 86px; object-fit: cover; background: #fff; border: 3px solid #fff; border-radius: 4px; box-shadow: 0 2px 6px rgba(0,0,0,.3); z-index: 2; }
    .hc-blood { position: absolute; right: 100px; top: 18px; background: #dc2626; padding: 4px 10px; border-radius: 20px; font-weight: 800; font-size: 14px; z-index: 2; }
    .hc-back { background: #f8fafc; color: #0f172a; border: 1px solid #dbe3ef; }
    .hc-stripe { background: #1e293b; height: 34px; margin-top: 16px; }
    .hc-back-body { padding: 8px 18px; font-size: 10.5px; line-height: 1.45; }
    .hc-back-body h6 { font-size: 11px; font-weight: 800; color: #b91c1c; margin: 0 0 2px; text-transform: uppercase; letter-spacing: .5px; }
    .hc-back-body .row-line { display: flex; gap: 6px; }
    .hc-back-body .row-line b { min-width: 88px; }
    .hc-barcode { position: absolute; left: 18px; bottom: 46px; }
    .hc-barcode svg { display: block; max-width: 230px; }
    .hc-back-note { position: absolute; left: 18px; right: 18px; bottom: 8px; font-size: 8.5px; color: #475569; }
    .hc-status { border-radius: 12px; padding: 18px 20px; }
    @media (max-width: 480px) {
        .hc-wrap { gap: 16px; }
        .hc-card { zoom: .8; }
    }
    @media (max-width: 380px) { .hc-card { zoom: .68; } }

    /* Print: only the two cards, at real card size */
    @media print {
        @page { size: A4; margin: 12mm; }
        /* The hidden page content would still take up room and push the cards onto pages 2-3:
           collapse the page to nothing and pin the cards to the top of page 1. */
        html, body { height: auto !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; }
        body *:not(.hc-print):not(.hc-print *):not(:has(.hc-print)) { display: none !important; }
        body *:has(.hc-print) { margin: 0 !important; padding: 0 !important; border: 0 !important; box-shadow: none !important; background: none !important; min-height: 0 !important; height: auto !important; }
        .hc-print { position: static; }
        .hc-wrap { display: block; }
        .hc-card { zoom: 1 !important; width: 85.6mm; height: 54mm; border-radius: 3.5mm; box-shadow: none; margin: 0 0 8mm 0; page-break-inside: avoid; }
        .hc-front, .hc-back { border: .2mm solid #94a3b8; }
        .hc-name { font-size: 13pt; margin-top: 6mm; max-width: 52mm; }
        .hc-number { font-size: 12pt; margin-top: 3mm; }
        .hc-brand { font-size: 13pt; }
        .hc-meta { font-size: 6.5pt; }
        .hc-qr { width: 22mm; height: 22mm; right: 3.5mm; bottom: 3.5mm; padding: 1mm; }
        .hc-foot { left: 4mm; bottom: 3mm; font-size: 6pt; }
        .hc-foot b { font-size: 8pt; }
        .hc-photo { width: 15mm; height: 18.5mm; right: 4mm; top: 3mm; border-width: .7mm; border-radius: .8mm; box-shadow: none; }
        .hc-blood { font-size: 9pt; right: 21.5mm; top: 3.5mm; padding: .8mm 2.5mm; }
        .hc-stripe { height: 7mm; margin-top: 3.5mm; }
        .hc-back-body { padding: 1.5mm 4mm; font-size: 6.3pt; }
        .hc-back-body h6 { font-size: 6.5pt; }
        .hc-back-body .row-line b { min-width: 17mm; }
        .hc-barcode { left: 4mm; bottom: 9mm; }
        .hc-barcode svg { max-width: 48mm; }
        .hc-back-note { left: 4mm; right: 4mm; bottom: 1.8mm; font-size: 5pt; }
    }
</style>
@endpush

@section('content')
@php
    $user = $patient->user;
    $blood = $patient->blood_group;
    $allergies = \App\Models\Patient::lines($patient->allergies);
    $active = $card && $card->isActive();
@endphp
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">
                @include('frontend.includes.patient-sidebar')
            </div>

            <div class="col-md-7 col-lg-8 col-xl-9">
                @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
                @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="card-title mb-0"><i class="fas fa-id-card text-primary me-2"></i>My Health Card (স্বাস্থ্য কার্ড)</h4>
                    </div>
                    <div class="card-body">

                        {{-- ---------- No card yet / pending / rejected / expired ---------- --}}
                        @if(!$card)
                            <div class="hc-status bg-light mb-3">
                                <h5 class="mb-1">Virtual Health Card নিন</h5>
                                <p class="text-muted mb-3">আপনার স্বাস্থ্য তথ্য দিয়ে একটি কার্ড তৈরি হবে। QR স্ক্যান করলে ডাক্তার আপনার তথ্য দেখতে পারবেন এবং পার্টনার হাসপাতালে ডিসকাউন্ট পাবেন। Admin অনুমোদন দিলে কার্ড চালু হবে (বিনামূল্যে)।</p>
                                @if(!$patient->blood_group && !$patient->allergies && empty($patient->chronic_diseases) && !$patient->current_medications)
                                    <div class="alert alert-warning py-2 small">
                                        আপনার Medical Information এখনো ফাঁকা। আগে
                                        <a href="#health-info">নিচের Health Information</a> এ তথ্য দিন, তাহলে কার্ডটি বেশি কাজে আসবে।
                                    </div>
                                @endif
                                <form action="{{ route('patient.health.card.request') }}" method="POST">
                                    @csrf
                                    <div class="mb-3" style="max-width: 320px;">
                                        <label class="form-label small mb-1">Agent রেফারেল কোড (থাকলে)</label>
                                        <input type="text" name="referral_code" class="form-control" maxlength="40" value="{{ old('referral_code') }}" placeholder="ঐচ্ছিক">
                                    </div>
                                    <button class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> কার্ডের জন্য অনুরোধ করুন</button>
                                </form>
                            </div>
                        @elseif($card->status === 'pending')
                            <div class="hc-status bg-warning-subtle mb-3">
                                <h5 class="mb-1"><i class="fas fa-hourglass-half me-1"></i> অনুমোদনের অপেক্ষায়</h5>
                                <p class="mb-0 text-muted">আপনার কার্ডের অনুরোধ ({{ optional($card->requested_at)->format('d/m/Y') }}) Admin এর কাছে আছে। অনুমোদন হলে এখানে কার্ড দেখা যাবে।</p>
                            </div>
                        @elseif($card->status === 'rejected')
                            <div class="hc-status bg-danger-subtle mb-3">
                                <h5 class="mb-1"><i class="fas fa-times-circle me-1"></i> অনুরোধ গ্রহণ করা হয়নি</h5>
                                @if($card->rejected_reason)<p class="mb-2">কারণ: {{ $card->rejected_reason }}</p>@endif
                                <form action="{{ route('patient.health.card.request') }}" method="POST">
                                    @csrf
                                    <button class="btn btn-primary btn-sm">আবার অনুরোধ করুন</button>
                                </form>
                            </div>
                        @elseif($card->status === 'revoked')
                            <div class="hc-status bg-danger-subtle mb-3">
                                <h5 class="mb-1"><i class="fas fa-ban me-1"></i> কার্ডটি বাতিল করা হয়েছে</h5>
                                <p class="mb-0 text-muted">বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন।</p>
                            </div>
                        @elseif($card->isExpired())
                            <div class="hc-status bg-warning-subtle mb-3">
                                <h5 class="mb-1"><i class="fas fa-calendar-times me-1"></i> কার্ডের মেয়াদ শেষ ({{ $card->expires_at->format('d/m/Y') }})</h5>
                                <form action="{{ route('patient.health.card.request') }}" method="POST" class="mt-2">
                                    @csrf
                                    <button class="btn btn-primary btn-sm">নবায়নের অনুরোধ করুন</button>
                                </form>
                            </div>
                        @endif

                        {{-- ---------- The card ---------- --}}
                        @if($active)
                            <div class="hc-print">
                                <div class="hc-wrap">
                                    {{-- FRONT --}}
                                    <div class="hc-card hc-front">
                                        <div class="hc-brand">abcsheba<small>HEALTH CARD</small></div>
                                        <img class="hc-photo" src="{{ $patient->profile_image ? asset($patient->profile_image) : asset('assets/img/default-avatar.svg') }}" alt="">
                                        @if($blood)<div class="hc-blood">{{ $blood }}</div>@endif
                                        <div class="hc-name">{{ $user->name }}</div>
                                        <div class="hc-meta">Patient ID: PT{{ sprintf('%04d', $patient->id) }}@if($patient->phone) &nbsp;|&nbsp; {{ $patient->phone }}@endif</div>
                                        <div class="hc-number">{{ $card->card_number }}</div>
                                        <div class="hc-foot">
                                            <div>ISSUED<b>{{ optional($card->approved_at)->format('m/y') }}</b></div>
                                            <div>VALID THRU<b>{{ optional($card->expires_at)->format('m/y') }}</b></div>
                                        </div>
                                        <div class="hc-qr" id="hcQr" data-url="{{ $card->scanUrl() }}"></div>
                                    </div>

                                    {{-- BACK --}}
                                    <div class="hc-card hc-back">
                                        <div class="hc-stripe"></div>
                                        <div class="hc-back-body">
                                            <h6>Emergency</h6>
                                            <div class="row-line"><b>Blood Group:</b><span>{{ $blood ?: '—' }}</span></div>
                                            <div class="row-line"><b>Allergy:</b><span>{{ $allergies ? \Illuminate\Support\Str::limit(implode(', ', $allergies), 70) : '—' }}</span></div>
                                            <div class="row-line"><b>Anticoagulant:</b><span>{{ $patient->anticoagulant_use ? 'YES' . ($patient->anticoagulant_details ? ' — ' . \Illuminate\Support\Str::limit($patient->anticoagulant_details, 40) : '') : 'No' }}</span></div>
                                            <div class="row-line"><b>Emergency:</b><span>{{ $patient->emergency_contact_name ? $patient->emergency_contact_name . ($patient->emergency_contact_relation ? ' (' . $patient->emergency_contact_relation . ')' : '') . ' — ' . $patient->emergency_contact_phone : '—' }}</span></div>
                                        </div>
                                        <div class="hc-barcode"><svg id="hcBarcode" data-code="{{ $card->card_number }}"></svg></div>
                                        <div class="hc-back-note">QR স্ক্যান করলে ডাক্তার পূর্ণ স্বাস্থ্য তথ্য দেখতে পারবেন। পার্টনার হাসপাতালে ডিসকাউন্টের জন্য এই কার্ড দেখান। {{ $siteSettings['site_name'] ?? 'abcsheba' }}@if(!empty($siteSettings['phone'])) · {{ $siteSettings['phone'] }}@endif</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-1"></i> Print / PDF</button>
                                <a href="{{ $card->scanUrl() }}" target="_blank" class="btn btn-outline-primary"><i class="fas fa-eye me-1"></i> স্ক্যান করলে যা দেখা যায়</a>
                                <form action="{{ route('patient.health.card.regenerate') }}" method="POST"
                                      onsubmit="return confirm('নতুন QR তৈরি করলে পুরনো QR ও প্রিন্ট করা কার্ড আর কাজ করবে না। চালিয়ে যাবেন?');">
                                    @csrf
                                    <button class="btn btn-outline-danger"><i class="fas fa-sync me-1"></i> নতুন QR তৈরি করুন</button>
                                </form>
                            </div>
                            <p class="text-center text-muted small mt-2">কার্ড হারিয়ে গেলে "নতুন QR তৈরি করুন" চাপুন, পুরনো কার্ড অকেজো হয়ে যাবে।</p>
                        @endif
                    </div>
                </div>

                @include('frontend.partials.health-info-form')

                {{-- ---------- Who can see ---------- --}}
                <div class="alert alert-info">
                    <i class="fas fa-ambulance me-1"></i>
                    কার্ডের QR স্ক্যান করলে <b>লগইন ছাড়াই</b> যে কেউ (যেকোনো ডাক্তার, যেকোনো দেশে) আপনার মেডিকেল তথ্য দেখতে পারবে, জরুরি অবস্থায় চিকিৎসার জন্য। আপনার ফোন নম্বর ও ঠিকানা শুধু লগইন করা ডাক্তার দেখতে পারেন। কার্ড হারালে "QR বদলান" চাপুন, পুরনো QR সাথে সাথে বন্ধ হয়ে যাবে।
                </div>

                {{-- ---------- Discount bills to confirm ---------- --}}
                @php
                    $redemptions = $redemptions ?? collect();
                    $pendingR = $redemptions->where('status', 'pending');
                    $rBadge = ['pending' => 'bg-warning text-dark', 'verified' => 'bg-success', 'disputed' => 'bg-danger'];
                    $rLabel = ['pending' => 'আপনার নিশ্চিতকরণ দরকার', 'verified' => 'নিশ্চিত', 'disputed' => 'আপত্তি জানানো হয়েছে'];
                @endphp
                @if($pendingR->count())
                    <div class="card border-warning" id="redemptions">
                        <div class="card-header bg-warning-subtle"><h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>হাসপাতালের বিল নিশ্চিত করুন</h5></div>
                        <div class="card-body">
                            <p class="small text-muted">হাসপাতাল নিচের বিল আপনার কার্ডে এন্ট্রি করেছে। হাসপাতাল আপনার কাছে <b>"আপনি দেবেন"</b> পরিমাণের বেশি চাইলে বা বিল ভুল হলে <b>আপত্তি</b> জানান।</p>
                            @foreach($pendingR as $r)
                                <div class="border rounded p-3 mb-2">
                                    <div class="fw-bold">{{ optional($r->hospital)->name }} <span class="text-muted small">· {{ $r->visit_date->format('d/m/Y') }}@if($r->service) · {{ $r->service }}@endif</span></div>
                                    <div class="my-2">মোট বিল <b>৳{{ number_format($r->bill_amount, 2) }}</b> − ডিসকাউন্ট ({{ rtrim(rtrim(number_format($r->discount_percent, 2), '0'), '.') }}%) <b class="text-success">৳{{ number_format($r->discount_amount, 2) }}</b> = <span class="fs-5">আপনি দেবেন: <b class="text-primary">৳{{ number_format($r->patient_pays, 2) }}</b></span></div>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <form action="{{ route('patient.health.card.redemption.confirm', $r->id) }}" method="POST">@csrf<button class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i> সঠিক, নিশ্চিত করছি</button></form>
                                        <form action="{{ route('patient.health.card.redemption.dispute', $r->id) }}" method="POST" onsubmit="var t = prompt('কী ভুল? সংক্ষেপে লিখুন:'); if (!t) return false; this.reason.value = t; return true;">
                                            @csrf<input type="hidden" name="reason" value=""><button class="btn btn-outline-danger btn-sm"><i class="fas fa-flag me-1"></i> ভুল / আপত্তি</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($redemptions->count())
                    <div class="card">
                        <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-percent text-success me-2"></i>আমার ডিসকাউন্টের ইতিহাস</h5></div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>তারিখ</th><th>হাসপাতাল</th><th class="text-end">বিল</th><th class="text-end">ডিসকাউন্ট</th><th class="text-end">আমি দিয়েছি</th><th>অবস্থা</th></tr></thead>
                                <tbody>
                                @foreach($redemptions as $r)
                                    <tr>
                                        <td class="text-nowrap">{{ $r->visit_date->format('d/m/Y') }}</td>
                                        <td>{{ optional($r->hospital)->name }}<div class="small text-muted">{{ $r->service }}</div></td>
                                        <td class="text-end">৳{{ number_format($r->bill_amount, 2) }}</td>
                                        <td class="text-end text-success">৳{{ number_format($r->discount_amount, 2) }}</td>
                                        <td class="text-end">৳{{ number_format($r->patient_pays, 2) }}</td>
                                        <td><span class="badge {{ $rBadge[$r->status] ?? 'bg-secondary' }}">{{ $rLabel[$r->status] ?? $r->status }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- ---------- Partner hospitals ---------- --}}
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-hospital text-success me-2"></i>Partner Hospitals — Discount</h5></div>
                    <div class="card-body p-0">
                        @forelse($hospitals as $h)
                            <div class="p-3 border-bottom">
                                <div class="fw-bold">{{ $h->name }}</div>
                                <div class="small text-muted">{{ $h->address }}@if($h->phone) · {{ $h->phone }}@endif</div>
                                @if($h->discountLabel())<span class="badge bg-success mt-1">{{ $h->discountLabel() }}</span>@endif
                            </div>
                        @empty
                            <div class="p-3 text-muted">এখনো কোনো পার্টনার হাসপাতাল যোগ করা হয়নি।</div>
                        @endforelse
                    </div>
                </div>

                {{-- ---------- Who viewed ---------- --}}
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-history text-secondary me-2"></i>কে আপনার তথ্য দেখেছে</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>তারিখ</th><th>কে</th><th>কীভাবে</th></tr></thead>
                                <tbody>
                                @forelse($logs as $log)
                                    @php
                                        $how = [
                                            'doctor_scan' => 'ডাক্তার — QR স্ক্যান করে পূর্ণ তথ্য',
                                            'doctor_profile' => 'ডাক্তার — আপনার প্রোফাইল থেকে পূর্ণ তথ্য',
                                            'public_scan' => 'QR স্ক্যান — লগইন ছাড়া, মেডিকেল তথ্য',
                                            'admin_edit' => 'Admin — আপনার Health Information সংশোধন করেছেন',
                                            'emergency' => 'QR স্ক্যান (জরুরি তথ্য)',
                                            'public' => 'QR স্ক্যান',
                                        ][$log->type] ?? $log->type;
                                        $who = $log->viewer ? $log->viewer->name : 'লগইন ছাড়া';
                                        if ($log->viewer && $log->viewer->role === 'doctor') {
                                            $who = (preg_match('/\bdr\.?\s/i', $log->viewer->name) ? '' : 'Dr. ') . $log->viewer->name;
                                        }
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">{{ $log->created_at->format('d/m/Y h:i A') }}</td>
                                        <td>{{ $who }}</td>
                                        <td>{{ $how }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">এখনো কেউ দেখেনি।</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($active)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var qr = document.getElementById('hcQr');
        if (qr && window.QRCode) {
            new QRCode(qr, { text: qr.dataset.url, width: 96, height: 96, correctLevel: QRCode.CorrectLevel.M });
        }
        var bc = document.getElementById('hcBarcode');
        if (bc && window.JsBarcode) {
            JsBarcode(bc, bc.dataset.code, { format: 'CODE128', displayValue: true, fontSize: 11, height: 30, margin: 0, width: 1.5 });
        }
    });
</script>
@endif
@endpush
