@extends('layouts.app')

@section('title', 'Health Card - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .hcs { max-width: 820px; margin: 0 auto; }
    .hcs-head { display: flex; gap: 16px; align-items: center; }
    .hcs-head img { width: 84px; height: 84px; object-fit: cover; border-radius: 50%; border: 3px solid #e2e8f0; }
    .hcs-blood { background: #dc2626; color: #fff; font-weight: 800; border-radius: 20px; padding: 4px 14px; font-size: 18px; }
    .hcs-alert { border-left: 5px solid #dc2626; background: #fef2f2; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; }
    .hcs-alert h6 { color: #b91c1c; font-weight: 800; margin: 0 0 4px; }
    .hcs-sec h6 { font-weight: 800; margin-bottom: 6px; }
    .hcs-sec ul { margin: 0; padding-left: 18px; }
    .hcs-sec { padding: 12px 0; border-bottom: 1px solid #eef2f7; }
    .hcs-sec:last-child { border-bottom: 0; }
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
    $full = $mode === 'full';
    $emergency = $mode === 'emergency';
@endphp
<div class="content" style="padding-top: 110px;">
    <div class="container">
        <div class="hcs">

            @if(!empty($fromProfile))
                <a href="{{ route('doctors.my.patients') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1"></i> My Patients</a>
            @endif

            {{-- Header: who + validity --}}
            <div class="card">
                <div class="card-body">
                    <div class="hcs-head">
                        <img src="{{ $photo }}" alt="">
                        <div class="flex-grow-1">
                            <h4 class="mb-1">{{ $user->name }}</h4>
                            <div class="text-muted small">
                                Patient ID: PT{{ sprintf('%04d', $patient->id) }}
                                @if($full && $age !== null) · {{ $age }} years @endif
                                @if($full && $patient->gender) · {{ ucfirst($patient->gender) }} @endif
                            </div>
                            @if($card)
                                <div class="mt-1">
                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Valid abcsheba Health Card</span>
                                    <span class="small text-muted ms-1">{{ $card->card_number }} · Valid thru {{ optional($card->expires_at)->format('m/Y') }}</span>
                                </div>
                            @else
                                <div class="mt-1"><span class="badge bg-secondary">Health Card নেই</span></div>
                            @endif
                        </div>
                        @if(($full || $emergency) && $patient->blood_group)
                            <div class="hcs-blood">{{ $patient->blood_group }}</div>
                        @endif
                    </div>
                    @if($full)
                        <div class="row small mt-3">
                            @if($patient->phone)<div class="col-sm-4"><i class="fas fa-phone-alt text-primary me-1"></i>{{ $patient->phone }}</div>@endif
                            @if($patient->address)<div class="col-sm-8"><i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $patient->address }}@if($patient->city), {{ $patient->city }}@endif</div>@endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- ===== Critical alerts (doctor + emergency) ===== --}}
            @if($full || $emergency)
                <div class="card">
                    <div class="card-body">
                        @if($patient->anticoagulant_use)
                            <div class="hcs-alert">
                                <h6><i class="fas fa-exclamation-triangle me-1"></i> ANTICOAGULANT USE</h6>
                                {{ $patient->anticoagulant_details ?: 'রক্ত পাতলা করার ওষুধ ব্যবহার করেন' }}
                            </div>
                        @endif
                        @if($allergies)
                            <div class="hcs-alert">
                                <h6><i class="fas fa-exclamation-triangle me-1"></i> ALLERGY</h6>
                                {{ implode(', ', $allergies) }}
                            </div>
                        @endif
                        @if($devices)
                            <div class="hcs-alert" style="border-color:#f59e0b;background:#fffbeb;">
                                <h6 style="color:#b45309;"><i class="fas fa-microchip me-1"></i> IMPLANTED DEVICE</h6>
                                {{ implode(', ', $devices) }}
                            </div>
                        @endif
                        @if(!$patient->anticoagulant_use && !$allergies && !$devices)
                            <div class="text-muted small">কোনো জরুরি সতর্কতা নথিভুক্ত নেই।</div>
                        @endif

                        @if($patient->emergency_contact_name || $patient->emergency_contact_phone)
                            <div class="mt-2">
                                <b><i class="fas fa-phone-volume text-danger me-1"></i> Emergency Contact:</b>
                                {{ $patient->emergency_contact_name }}@if($patient->emergency_contact_relation) ({{ $patient->emergency_contact_relation }})@endif
                                @if($patient->emergency_contact_phone)
                                    — <a href="tel:{{ preg_replace('/[^0-9+]/', '', $patient->emergency_contact_phone) }}" class="fw-bold">{{ $patient->emergency_contact_phone }}</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ===== Full record (doctor) ===== --}}
            @if($full)
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-notes-medical text-primary me-2"></i>Medical Information</h5></div>
                    <div class="card-body">
                        @foreach([
                            ['Chronic Disease (দীর্ঘমেয়াদী রোগ)', $chronic],
                            ['Current Long-term Medication & Doses', $meds],
                            ['Past Major Surgery / Procedure', $surgeries],
                            ['Vaccination (টিকা)', $vaccines],
                        ] as [$title, $items])
                            <div class="hcs-sec">
                                <h6>{{ $title }}</h6>
                                @if($items)
                                    <ul>@foreach($items as $item)<li>{{ $item }}</li>@endforeach</ul>
                                @else
                                    <span class="text-muted small">তথ্য দেওয়া নেই</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <p class="text-muted small text-center"><i class="fas fa-lock me-1"></i> এটি রোগীর গোপনীয় তথ্য। আপনার এই দেখা রোগীর রেকর্ডে নথিভুক্ত হয়েছে।</p>
            @endif

            {{-- ===== Verify / emergency page for everybody else ===== --}}
            @if(!$full)
                @if(!$emergency)
                    <div class="alert alert-secondary">
                        <i class="fas fa-lock me-1"></i> এই কার্ডধারক Emergency তথ্য লুকিয়ে রেখেছেন। পূর্ণ তথ্য শুধু লগইন করা ডাক্তার দেখতে পারেন।
                    </div>
                @endif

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

                @guest
                    <div class="text-center mt-3">
                        <a href="{{ route('login', ['role' => 'doctor']) }}" class="btn btn-primary"><i class="fas fa-user-md me-1"></i> ডাক্তার? লগইন করে পূর্ণ তথ্য দেখুন</a>
                    </div>
                @endguest
            @endif
        </div>
    </div>
</div>
@endsection
