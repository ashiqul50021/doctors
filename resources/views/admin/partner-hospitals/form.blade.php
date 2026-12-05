{{-- $hospital: PartnerHospital|null --}}
<div class="row">
    <div class="col-md-6 mb-3">
        <label>Hospital name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" required maxlength="255" value="{{ old('name', optional($hospital)->name) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label>Address</label>
        <input type="text" name="address" class="form-control" maxlength="255" value="{{ old('address', optional($hospital)->address) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>District (জেলা)</label>
        <input type="text" name="district" class="form-control" maxlength="100" value="{{ old('district', optional($hospital)->district) }}" list="dlDistricts" placeholder="যেমন: Dhaka">
        <datalist id="dlDistricts">@foreach(\App\Models\PartnerHospital::whereNotNull('district')->distinct()->pluck('district') as $d)<option value="{{ $d }}">@endforeach</datalist>
    </div>
    <div class="col-md-3 mb-3">
        <label>Area (এলাকা)</label>
        <input type="text" name="area" class="form-control" maxlength="100" value="{{ old('area', optional($hospital)->area) }}" placeholder="যেমন: Dhanmondi">
    </div>
    <div class="col-md-4 mb-3">
        <label>Phone</label>
        <input type="text" name="phone" class="form-control" maxlength="50" value="{{ old('phone', optional($hospital)->phone) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>Discount % (optional)</label>
        <input type="number" step="0.01" min="0" max="100" name="discount_percent" class="form-control" value="{{ old('discount_percent', optional($hospital)->discount_percent) }}">
    </div>
    <div class="col-md-5 mb-3">
        <label>Discount details</label>
        <input type="text" name="discount_details" class="form-control" maxlength="1000" placeholder="যেমন: Consultation 20% off, Lab test 10% off"
               value="{{ old('discount_details', optional($hospital)->discount_details) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label>আমাদের কমিশন % (বিলের উপর)</label>
        <input type="number" step="0.01" min="0" max="100" name="commission_percent" class="form-control" value="{{ old('commission_percent', optional($hospital)->commission_percent) }}">
        <small class="text-muted">হাসপাতাল আমাদের দেবে। যেমন: 10</small>
    </div>
    <div class="col-md-5 mb-3">
        <label>Reception login email (Hospital Portal)</label>
        <input type="email" name="login_email" class="form-control" maxlength="255" autocomplete="off" value="{{ old('login_email', optional($loginUser ?? null)->email) }}" placeholder="hospital@example.com">
    </div>
    <div class="col-md-4 mb-3">
        <label>Login password {{ !empty($loginUser) ? '(বদলাতে চাইলে লিখুন)' : '' }}</label>
        <input type="password" name="login_password" class="form-control" minlength="8" maxlength="100" autocomplete="new-password" placeholder="{{ !empty($loginUser) ? 'ফাঁকা = আগের পাসওয়ার্ড' : 'কমপক্ষে ৮ অক্ষর' }}">
    </div>
    <div class="col-12">
        <label class="form-check">
            <input type="checkbox" class="form-check-input" name="is_active" value="1" {{ old('is_active', $hospital ? $hospital->is_active : true) ? 'checked' : '' }}>
            <span class="form-check-label">Active (card holder দের তালিকায় দেখাবে)</span>
        </label>
    </div>
</div>
