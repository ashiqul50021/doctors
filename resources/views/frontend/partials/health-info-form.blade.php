{{-- Optional: $healthInfoAction (form URL, default = patient's own), $adminMode (true on the admin page).
     Health Information: date of birth, blood group and the medical details shown on the Health Card.
     Needs $patient. Saved by Patient\HealthCardController@updateHealthInfo. --}}
<div class="card" id="health-info">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-heartbeat text-danger me-2"></i>Health Information (স্বাস্থ্য তথ্য)</h5>
        <small class="text-muted">এই তথ্য আপনার Health Card এ থাকবে। যতটুকু জানেন ততটুকুই লিখুন, সব ঐচ্ছিক।</small>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger py-2"><ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @php $adminMode = $adminMode ?? false; @endphp
        <form action="{{ $healthInfoAction ?? route('patient.health.card.info') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-12 col-md-6">
                    <div class="mb-3">
                        <label>Mobile No.</label>
                        <input type="text" class="form-control" value="{{ $patient->phone }}" readonly disabled
                               placeholder="{{ $adminMode ? 'রোগী এখনো মোবাইল নম্বর দেয়নি' : 'মোবাইল নম্বর দেওয়া নেই' }}">
                        <small class="text-muted">
                            @if($adminMode)
                                মোবাইল নম্বর এখান থেকে বদলানো যায় না (রোগীর লগইন ও অর্ডারের সাথে যুক্ত)।
                            @else
                                Profile Settings থেকে আসে। বদলাতে <a href="{{ route('patient.profile.settings') }}">Profile Settings</a> এ যান।
                            @endif
                        </small>
                    </div>
                </div>
                <div class="d-none d-md-block col-md-6"></div>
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
            </div>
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
            <div class="mt-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> {{ $adminMode ? 'সংশোধন সেভ করুন' : 'Health Information সেভ করুন' }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Date of Birth: three selects <-> one hidden date field
        const dobInput = document.getElementById('date_of_birth');
        const dobDay = document.getElementById('dob_day');
        const dobMonth = document.getElementById('dob_month');
        const dobYear = document.getElementById('dob_year');
        if (!(dobInput && dobDay && dobMonth && dobYear)) { return; }

        function updateDOB() {
            dobInput.value = (dobDay.value && dobMonth.value && dobYear.value) ? dobYear.value + '-' + dobMonth.value + '-' + dobDay.value : '';
        }
        const parts = (dobInput.value || '').split('-');
        if (parts.length === 3) { dobYear.value = parts[0]; dobMonth.value = parts[1]; dobDay.value = parts[2]; }
        [dobDay, dobMonth, dobYear].forEach(function (el) { el.addEventListener('change', updateDOB); });
    });
</script>
@endpush
