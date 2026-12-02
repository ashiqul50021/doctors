@extends('layouts.app')

@section('title', 'Profile Settings - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')

@php
    $fullName = Auth::user()->name ?? '';
    $nameParts = explode(' ', $fullName, 2);
    $firstName = $nameParts[0] ?? '';
    $lastName = $nameParts[1] ?? '';
@endphp

<!-- Page Content -->
<div class="content">
    <div class="container">
        <div class="row">

            <!-- Profile Sidebar -->
            <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">
                @include('frontend.includes.patient-sidebar')
            </div>
            <!-- /Profile Sidebar -->

            <div class="col-md-7 col-lg-8 col-xl-9">
                <div class="card">
                    <div class="card-body">

                        <!-- Profile Settings Form -->
                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if(session('warning'))
                            <div class="alert alert-warning">{{ session('warning') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('patient.profile.settings.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row form-row">
                                <div class="col-12 col-md-12">
                                    <div class="mb-3">
                                        <div class="change-avatar">
                                            <div class="profile-img">
                                                <img src="{{ $patient->profile_image ? asset($patient->profile_image) : asset('assets/img/patients/patient.jpg') }}" alt="User Image">
                                            </div>
                                            <div class="upload-img">
                                                <div class="change-photo-btn">
                                                    <span><i class="fa fa-upload"></i> Upload Photo</span>
                                                    <input type="file" class="upload" name="profile_image">
                                                </div>
                                                <small class="form-text text-muted">Allowed JPG, PNG, GIF or WebP. Auto compressed.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>First Name <span class="text-danger">*</span></label>
                                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $firstName) }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Last Name</label>
                                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $lastName) }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Date of Birth</label>
                                        <div class="row gx-2">
                                            <div class="col-4">
                                                <select id="dob_day" class="form-control">
                                                    <option value="">Day</option>
                                                    @for ($d = 1; $d <= 31; $d++)
                                                        <option value="{{ sprintf('%02d', $d) }}">{{ $d }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div class="col-4">
                                                <select id="dob_month" class="form-control">
                                                    <option value="">Month</option>
                                                    @foreach(['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'] as $val => $mName)
                                                        <option value="{{ $val }}">{{ $mName }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-4">
                                                <select id="dob_year" class="form-control">
                                                    <option value="">Year</option>
                                                    @for ($y = date('Y'); $y >= date('Y') - 100; $y--)
                                                        <option value="{{ $y }}">{{ $y }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                        </div>
                                        <input type="hidden" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth', $patient->date_of_birth ? \Carbon\Carbon::parse($patient->date_of_birth)->format('Y-m-d') : '') }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Blood Group</label>
                                        <select name="blood_group" class="form-control select">
                                            <option value="">Select Blood Group</option>
                                            @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                                <option value="{{ $bg }}" {{ old('blood_group', $patient->blood_group) == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Email ID <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Mobile</label>
                                        <input type="text" name="phone" value="{{ old('phone', $patient->phone) }}" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mb-3">
                                    <label>Address</label>
                                        <input type="text" name="address" class="form-control" value="{{ old('address', $patient->address) }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>City</label>
                                        <input type="text" name="city" class="form-control" value="{{ old('city', $patient->city) }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>State</label>
                                        <input type="text" name="state" class="form-control" value="{{ old('state', $patient->state) }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Zip Code</label>
                                        <input type="text" name="zip_code" class="form-control" value="{{ old('zip_code', $patient->zip_code) }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label>Country</label>
                                        <input type="text" name="country" class="form-control" value="{{ old('country', $patient->country) }}">
                                    </div>
                                </div>
                            </div>
                            {{-- ================= Medical Information (used on the Health Card) ================= --}}
                            <div class="card mt-4 border-danger-subtle">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-heartbeat text-danger me-2"></i>Medical Information (স্বাস্থ্য তথ্য)</h5>
                                    <small class="text-muted">এই তথ্য আপনার Health Card এ থাকবে। যতটুকু জানেন ততটুকুই লিখুন, সব ঐচ্ছিক।</small>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <label class="fw-bold">1. Known Allergies (অ্যালার্জি) — Drug &amp; Food</label>
                                            <textarea name="allergies" rows="2" class="form-control" placeholder="প্রতি লাইনে একটি। যেমন: Penicillin&#10;Egg">{{ old('allergies', $patient->allergies) }}</textarea>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold d-block">2. Chronic Disease (দীর্ঘমেয়াদী রোগ)</label>
                                            @php $selChronic = old('chronic_diseases', $patient->chronic_diseases ?? []); @endphp
                                            <div class="d-flex flex-wrap gap-3 mb-2">
                                                @foreach(\App\Models\Patient::CHRONIC_DISEASES as $key => $label)
                                                    <label class="form-check mb-0">
                                                        <input type="checkbox" class="form-check-input" name="chronic_diseases[]" value="{{ $key }}" {{ in_array($key, (array) $selChronic) ? 'checked' : '' }}>
                                                        <span class="form-check-label">{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <textarea name="chronic_diseases_other" rows="2" class="form-control" placeholder="অন্য রোগ থাকলে (প্রতি লাইনে একটি)">{{ old('chronic_diseases_other', $patient->chronic_diseases_other) }}</textarea>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold">3. Current Long-term Medication &amp; Doses (নিয়মিত ওষুধ)</label>
                                            <textarea name="current_medications" rows="3" class="form-control" placeholder="প্রতি লাইনে একটি ওষুধ। যেমন: Osartil 50 mg once daily">{{ old('current_medications', $patient->current_medications) }}</textarea>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold d-block">4. Implanted Device (শরীরে স্থাপিত ডিভাইস)</label>
                                            @php $selDevices = old('implanted_devices', $patient->implanted_devices ?? []); @endphp
                                            <div class="d-flex flex-wrap gap-3 mb-2">
                                                @foreach(\App\Models\Patient::IMPLANTED_DEVICES as $key => $label)
                                                    <label class="form-check mb-0">
                                                        <input type="checkbox" class="form-check-input" name="implanted_devices[]" value="{{ $key }}" {{ in_array($key, (array) $selDevices) ? 'checked' : '' }}>
                                                        <span class="form-check-label">{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <textarea name="implanted_devices_other" rows="2" class="form-control" placeholder="অন্য ডিভাইস থাকলে (প্রতি লাইনে একটি)">{{ old('implanted_devices_other', $patient->implanted_devices_other) }}</textarea>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold">5. Past Major Surgery / Procedure (আগের বড় অপারেশন)</label>
                                            <textarea name="past_surgeries" rows="2" class="form-control" placeholder="প্রতি লাইনে একটি। যেমন: CABG (2021)&#10;PCI">{{ old('past_surgeries', $patient->past_surgeries) }}</textarea>
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold d-block">6. Anticoagulant Use (রক্ত পাতলা করার ওষুধ)</label>
                                            <label class="form-check mb-2">
                                                <input type="checkbox" class="form-check-input" id="anticoagulant_use" name="anticoagulant_use" value="1" {{ old('anticoagulant_use', $patient->anticoagulant_use) ? 'checked' : '' }}>
                                                <span class="form-check-label">আমি Anticoagulant (Warfarin / NOAC ইত্যাদি) ব্যবহার করি</span>
                                            </label>
                                            <input type="text" name="anticoagulant_details" id="anticoagulant_details" class="form-control" maxlength="500"
                                                   placeholder="ওষুধের নাম ও ডোজ, প্রয়োজনে target INR। যেমন: Warfarin 5 mg, INR 2–3"
                                                   value="{{ old('anticoagulant_details', $patient->anticoagulant_details) }}">
                                        </div>

                                        <div class="col-12 mb-3">
                                            <label class="fw-bold">7. Vaccination (টিকা)</label>
                                            <textarea name="vaccinations" rows="2" class="form-control" placeholder="প্রতি লাইনে একটি। যেমন: COVID-19 (3 dose)&#10;Hepatitis B">{{ old('vaccinations', $patient->vaccinations) }}</textarea>
                                        </div>

                                        <div class="col-12">
                                            <label class="fw-bold d-block">Emergency Contact (জরুরি যোগাযোগ)</label>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <input type="text" name="emergency_contact_name" class="form-control" placeholder="নাম" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <input type="text" name="emergency_contact_relation" class="form-control" placeholder="সম্পর্ক (যেমন: স্ত্রী)" value="{{ old('emergency_contact_relation', $patient->emergency_contact_relation) }}">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <input type="text" name="emergency_contact_phone" class="form-control" placeholder="ফোন নম্বর" value="{{ old('emergency_contact_phone', $patient->emergency_contact_phone) }}">
                                        </div>
                                    </div>
                                    <div class="small text-muted">
                                        <i class="fas fa-id-card me-1"></i>
                                        Emergency scan চালু/বন্ধ করা ও Health Card এর জন্য
                                        <a href="{{ route('patient.health.card') }}">Health Card পেজে</a> যান।
                                    </div>
                                </div>
                            </div>

                            <div class="submit-section">
                                <button type="submit" class="btn btn-primary submit-btn">Save Changes</button>
                            </div>
                        </form>
                        <!-- /Profile Settings Form -->

                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /Page Content -->
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/theia-sticky-sidebar/ResizeSensor.js') }}"></script>
<script src="{{ asset('assets/plugins/theia-sticky-sidebar/theia-sticky-sidebar.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Date of Birth Synchronization
        const dobInput = document.getElementById('date_of_birth');
        const dobDay = document.getElementById('dob_day');
        const dobMonth = document.getElementById('dob_month');
        const dobYear = document.getElementById('dob_year');

        if (dobInput && dobDay && dobMonth && dobYear) {
            function updateDOB() {
                const day = dobDay.value;
                const month = dobMonth.value;
                const year = dobYear.value;
                if (day && month && year) {
                    dobInput.value = `${year}-${month}-${day}`;
                } else {
                    dobInput.value = '';
                }
            }

            // Initialize selects from existing date value
            const initialDate = dobInput.value;
            if (initialDate) {
                const parts = initialDate.split('-');
                if (parts.length === 3) {
                    dobYear.value = parts[0];
                    dobMonth.value = parts[1];
                    dobDay.value = parts[2];
                }
            }

            // Listen for change events on selects
            dobDay.addEventListener('change', updateDOB);
            dobMonth.addEventListener('change', updateDOB);
            dobYear.addEventListener('change', updateDOB);
        }
    });
</script>
@endpush
