@extends('layouts.app')

@section('title', 'Health Card - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .hcs { max-width: 820px; margin: 0 auto; }
    .hcs .card { border: 0; border-radius: 14px; box-shadow: 0 2px 14px rgba(15, 23, 42, .07); margin-bottom: 16px; overflow: hidden; }
    .hcs-top { background: linear-gradient(135deg, #0e3a8a, #1d4ed8 60%, #0891b2); color: #fff; padding: 18px 20px; }
    .hcs-top .tag { font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; opacity: .85; }
    .hcs-head { display: flex; gap: 16px; align-items: center; }
    .hcs-head img { width: 84px; height: 84px; object-fit: cover; border-radius: 50%; border: 3px solid rgba(255,255,255,.7); background: #fff; flex: none; }
    .hcs-head h4 { color: #fff; margin: 2px 0 4px; font-weight: 800; }
    .hcs-head .meta { font-size: 13px; opacity: .92; }
    .hcs-blood { flex: none; text-align: center; background: #dc2626; color: #fff; border-radius: 14px; padding: 8px 14px; line-height: 1.1; box-shadow: 0 4px 12px rgba(220, 38, 38, .45); }
    .hcs-blood small { display: block; font-size: 10px; letter-spacing: 1px; opacity: .9; }
    .hcs-blood b { font-size: 26px; font-weight: 800; }
    .hcs-valid { display: inline-block; margin-top: 6px; background: rgba(255,255,255,.18); border-radius: 20px; padding: 3px 12px; font-size: 12px; }
    .hcs-info { padding: 12px 20px; background: #f8fafc; font-size: 14px; }
    .hcs-alert { border-left: 5px solid #dc2626; background: #fef2f2; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; }
    .hcs-alert h6 { color: #b91c1c; font-weight: 800; margin: 0 0 4px; font-size: 13px; letter-spacing: .5px; }
    .hcs-alert.amber { border-color: #f59e0b; background: #fffbeb; }
    .hcs-alert.amber h6 { color: #b45309; }
    .hcs-alert.ok { border-color: #16a34a; background: #f0fdf4; }
    .hcs-alert.ok h6 { color: #15803d; }
    .hcs-sec { padding: 14px 0; border-bottom: 1px solid #eef2f7; }
    .hcs-sec:last-child { border-bottom: 0; }
    .hcs-sec h6 { font-weight: 800; margin-bottom: 6px; color: #0f172a; }
    .hcs-sec h6 i { color: #2563eb; width: 22px; }
    .hcs-sec ul { margin: 0; padding-left: 18px; }
    .hcs-contact { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 14px 18px; background: #fff7ed; border-radius: 12px; }
    .hcs-contact .call { margin-left: auto; background: #16a34a; color: #fff; border-radius: 22px; padding: 7px 18px; font-weight: 700; text-decoration: none; }
    @media (max-width: 576px) {
        .hcs-head { flex-wrap: wrap; }
        .hcs-blood { margin-left: auto; }
    }
</style>
@endpush

@section('content')
@php
    $user = $patient->user;
    $photo = $patient->profile_image ? asset($patient->profile_image) : asset('assets/img/patients/patient.jpg');
    $allergies = \App\Models\Patient::lines($patient->allergies);
    $chronic = $patient->chronicDiseaseLabels();
    $devices = $patient->implantedDeviceLabels();
    $meds = \App\Models\Patient::lines($patient->current_medications);
    $surgeries = \App\Models\Patient::lines($patient->past_surgeries);
    $vaccines = \App\Models\Patient::lines($patient->vaccinations);
    $isDoctor = $isDoctor ?? false;
    $noAlert = !$patient->anticoagulant_use && !$allergies && !$devices;
@endphp
<div class="content" style="padding-top: 110px;">
    <div class="container">
        <div class="hcs">

            @if(!empty($fromProfile))
                <a href="{{ route('doctors.my.patients') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1"></i> My Patients</a>
            @endif

            {{-- ===== Header: who + validity + blood group ===== --}}
            <div class="card">
                <div class="hcs-top">
                    <div class="tag"><i class="fas fa-heartbeat me-1"></i> abcsheba Health Card · Medical Summary</div>
                    <div class="hcs-head mt-2">
                        <img src="{{ $photo }}" alt="">
                        <div class="flex-grow-1">
                            <h4>{{ $user->name }}</h4>
                            <div class="meta">
                                Patient ID: PT{{ sprintf('%04d', $patient->id) }}
                                @if($age !== null) · {{ $age }} years @endif
                                @if($patient->gender) · {{ ucfirst($patient->gender) }} @endif
                            </div>
                            @if($card)
                                <span class="hcs-valid"><i class="fas fa-check-circle me-1"></i> Valid · {{ $card->card_number }} · thru {{ optional($card->expires_at)->format('m/Y') }}</span>
                            @endif
                        </div>
                        @if($patient->blood_group)
                            <div class="hcs-blood"><small>BLOOD</small><b>{{ $patient->blood_group }}</b></div>
                        @endif
                    </div>
                </div>
                @if($isDoctor && ($patient->phone || $patient->address))
                    <div class="hcs-info row g-2 mx-0">
                        @if($patient->phone)<div class="col-sm-4"><i class="fas fa-phone-alt text-primary me-1"></i>{{ $patient->phone }}</div>@endif
                        @if($patient->address)<div class="col-sm-8"><i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $patient->address }}@if($patient->city), {{ $patient->city }}@endif</div>@endif
                    </div>
                @endif
            </div>

            {{-- ===== Critical alerts ===== --}}
            <div class="card">
                <div class="card-body">
                    @if($patient->anticoagulant_use)
                        <div class="hcs-alert">
                            <h6><i class="fas fa-exclamation-triangle me-1"></i> ANTICOAGULANT USE (রক্ত পাতলা করার ওষুধ)</h6>
                            {{ $patient->anticoagulant_details ?: 'রক্ত পাতলা করার ওষুধ ব্যবহার করেন' }}
                        </div>
                    @endif
                    @if($allergies)
                        <div class="hcs-alert">
                            <h6><i class="fas fa-exclamation-triangle me-1"></i> KNOWN ALLERGY</h6>
                            {{ implode(', ', $allergies) }}
                        </div>
                    @endif
                    @if($devices)
                        <div class="hcs-alert amber">
                            <h6><i class="fas fa-microchip me-1"></i> IMPLANTED DEVICE</h6>
                            {{ implode(', ', $devices) }}
                        </div>
                    @endif
                    @if($noAlert)
                        <div class="hcs-alert ok">
                            <h6><i class="fas fa-check-circle me-1"></i> কোনো জরুরি সতর্কতা নথিভুক্ত নেই</h6>
                            <span class="small text-muted">Allergy, anticoagulant ও implanted device — কিছুই নথিভুক্ত নেই।</span>
                        </div>
                    @endif

                    @if($patient->emergency_contact_name || $patient->emergency_contact_phone)
                        <div class="hcs-contact">
                            <i class="fas fa-phone-volume text-danger fs-4"></i>
                            <div>
                                <div class="small text-muted">Emergency Contact</div>
                                <b>{{ $patient->emergency_contact_name }}</b>@if($patient->emergency_contact_relation) ({{ $patient->emergency_contact_relation }})@endif
                            </div>
                            @if($patient->emergency_contact_phone)
                                <a class="call" href="tel:{{ preg_replace('/[^0-9+]/', '', $patient->emergency_contact_phone) }}"><i class="fas fa-phone-alt me-1"></i> {{ $patient->emergency_contact_phone }}</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- ===== Full record ===== --}}
            <div class="card">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-notes-medical text-primary me-2"></i>Medical Information</h5></div>
                <div class="card-body py-1">
                    @foreach([
                        ['fa-heartbeat', 'Chronic Disease (দীর্ঘমেয়াদী রোগ)', $chronic],
                        ['fa-pills', 'Current Long-term Medication & Doses', $meds],
                        ['fa-procedures', 'Past Major Surgery / Procedure', $surgeries],
                        ['fa-syringe', 'Vaccination (টিকা)', $vaccines],
                    ] as [$icon, $title, $items])
                        <div class="hcs-sec">
                            <h6><i class="fas {{ $icon }}"></i>{{ $title }}</h6>
                            @if($items)
                                <ul>@foreach($items as $item)<li>{{ $item }}</li>@endforeach</ul>
                            @else
                                <span class="text-muted small">তথ্য দেওয়া নেই</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ===== Partner hospital discount (for hospital staff / anyone scanning) ===== --}}
            @if(!$isDoctor)
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-hospital text-success me-2"></i>Partner Hospital Discount</h5></div>
                    <div class="card-body p-0">
                        @forelse($hospitals as $h)
                            <div class="p-3 border-bottom">
                                <div class="fw-bold">{{ $h->name }}</div>
                                <div class="small text-muted">{{ $h->address }}@if($h->phone) · {{ $h->phone }}@endif</div>
                                @if($h->discountLabel())<span class="badge bg-success mt-1">{{ $h->discountLabel() }}</span>@endif
                            </div>
                        @empty
                            <div class="p-3 text-muted">কোনো পার্টনার হাসপাতালের তালিকা নেই।</div>
                        @endforelse
                    </div>
                </div>
            @endif

            <p class="text-muted small text-center"><i class="fas fa-lock me-1"></i> এটি রোগীর গোপনীয় চিকিৎসা তথ্য, শুধু চিকিৎসার প্রয়োজনে ব্যবহার করুন। এই দেখা রোগীর রেকর্ডে নথিভুক্ত হয়েছে।</p>
        </div>
    </div>
</div>
@endsection
