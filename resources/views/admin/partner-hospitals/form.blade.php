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
    @php
        $pkgs = \App\Models\HealthPackage::ordered()->get(['id', 'title']);
        $docRows = old('doc_name') !== null
            ? collect(old('doc_name'))->map(fn ($n, $i) => ['name' => $n, 'degree' => old('doc_degree')[$i] ?? '', 'speciality' => old('doc_speciality')[$i] ?? '', 'pk' => old('doc_packages')[$i] ?? []])->all()
            : ($hospital ? $hospital->doctors->map(fn ($d) => ['name' => $d->name, 'degree' => $d->degree, 'speciality' => $d->speciality, 'pk' => $d->package_ids ?? []])->all() : []);
        if (!$docRows) { $docRows = [['name' => '', 'degree' => '', 'speciality' => '', 'pk' => []]]; }
    @endphp
    <div class="col-12 mb-3">
        <hr>
        <h6>এই হাসপাতালের ডাক্তার (প্যাকেজ ইনভয়েসে দেখাবে)</h6>
        <p class="text-muted small mb-2">কোন প্যাকেজে এই ডাক্তার অন্তর্ভুক্ত তা বেছে দিন। কিছু না বাছলে সব প্যাকেজে দেখাবে।</p>
        <div id="docRows">
        @foreach($docRows as $i => $r)
            <div class="row g-2 mb-2 doc-row border rounded p-2">
                <div class="col-md-3"><input type="text" name="doc_name[]" class="form-control" placeholder="ডাক্তারের নাম" value="{{ $r['name'] }}"></div>
                <div class="col-md-3"><input type="text" name="doc_degree[]" class="form-control" placeholder="ডিগ্রি (MBBS, MD)" value="{{ $r['degree'] }}"></div>
                <div class="col-md-2"><input type="text" name="doc_speciality[]" class="form-control" placeholder="Speciality" value="{{ $r['speciality'] }}"></div>
                <div class="col-md-3">
                    <select name="doc_packages[{{ $i }}][]" class="form-select doc-pk" multiple size="3">
                        @foreach($pkgs as $pk)<option value="{{ $pk->id }}" @selected(in_array($pk->id, array_map('intval', $r['pk'])))>{{ $pk->title }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger doc-del">&times;</button></div>
            </div>
        @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addDoc"><i class="fe fe-plus"></i> ডাক্তার যোগ করুন</button>
    </div>
    <script>
    (function () {
        var box = document.getElementById('docRows');
        function reindex() { box.querySelectorAll('.doc-row').forEach(function (r, i) { r.querySelector('.doc-pk').name = 'doc_packages[' + i + '][]'; }); }
        document.getElementById('addDoc').addEventListener('click', function () {
            var c = box.querySelector('.doc-row').cloneNode(true);
            c.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            c.querySelectorAll('option').forEach(function (o) { o.selected = false; });
            box.appendChild(c); reindex();
        });
        box.addEventListener('click', function (e) {
            if (!e.target.classList.contains('doc-del')) return;
            var rows = box.querySelectorAll('.doc-row');
            if (rows.length > 1) e.target.closest('.doc-row').remove(); else rows[0].querySelectorAll('input').forEach(function (i) { i.value = ''; });
            reindex();
        });
    })();
    </script>
    <div class="col-12">
        <label class="form-check">
            <input type="checkbox" class="form-check-input" name="is_active" value="1" {{ old('is_active', $hospital ? $hospital->is_active : true) ? 'checked' : '' }}>
            <span class="form-check-label">Active (card holder দের তালিকায় দেখাবে)</span>
        </label>
    </div>
</div>
