{{-- Package Hospital: which hospitals serve this package (district / area drive the website search). --}}
@php
    $pkg = $healthPackage ?? null;
    $all = \App\Models\PartnerHospital::orderBy('name')->get();
    $loginEmails = \App\Models\User::whereIn('id', $all->pluck('user_id')->filter())->pluck('email', 'id');
    $emailOf = fn ($h) => $h && $h->user_id ? ($loginEmails[$h->user_id] ?? '') : '';
    if (old('hs_name') !== null) {
        $rows = collect(old('hs_name'))->map(fn ($n, $i) => [
            'id' => old('hs_id')[$i] ?? '', 'name' => $n, 'address' => old('hs_address')[$i] ?? '', 'district' => old('hs_district')[$i] ?? '',
            'area' => old('hs_area')[$i] ?? '', 'doctors' => old('hs_doctors')[$i] ?? '', 'commission' => old('hs_commission')[$i] ?? '',
            'email' => old('hs_login_email')[$i] ?? '',
        ])->all();
    } else {
        $rows = $pkg ? $pkg->packageHospitals->map(fn ($ph) => [
            'id' => $ph->partner_hospital_id, 'name' => optional($ph->hospital)->name, 'address' => optional($ph->hospital)->address,
            'district' => optional($ph->hospital)->district, 'area' => optional($ph->hospital)->area,
            'doctors' => implode("\n", $ph->doctors ?? []), 'commission' => $ph->commission_percent, 'email' => $emailOf($ph->hospital),
        ])->all() : [];
    }
    $blank = ['id' => '', 'name' => '', 'address' => '', 'district' => '', 'area' => '', 'doctors' => '', 'commission' => '', 'email' => ''];
    $rows = array_merge($rows, [$blank]);   // always one empty row ready to fill
@endphp
<div class="col-12">
    <hr>
    <h5 class="mb-1">Package Hospital</h5>
    <p class="text-muted small">এই প্যাকেজ যে হাসপাতালগুলোতে হবে। ওয়েবসাইটে Book Now চাপলে District, Area ও হাসপাতাল শুধু এখান থেকেই আসবে। লগইন একই হাসপাতালের সব প্যাকেজে এক; কমিশন % প্রতি প্যাকেজে আলাদা হতে পারে। ✕ চাপলে হাসপাতাল শুধু এই প্যাকেজ থেকে বাদ যায়।</p>
    <div id="hsRows">
    @foreach($rows as $r)
        <div class="border rounded p-3 mb-3 hs-row">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="small text-muted">আগে যোগ করা হাসপাতাল থেকে বাছুন</label>
                    <select name="hs_id[]" class="form-select hs-pick">
                        <option value="">— নতুন হাসপাতাল —</option>
                        @foreach($all as $h)
                            <option value="{{ $h->id }}" data-name="{{ $h->name }}" data-address="{{ $h->address }}" data-district="{{ $h->district }}" data-area="{{ $h->area }}" data-email="{{ $emailOf($h) }}" @selected((string) $r['id'] === (string) $h->id)>{{ $h->name }}@if($h->area) — {{ $h->area }}@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="small text-muted">হাসপাতালের নাম</label><input type="text" name="hs_name[]" class="form-control hs-name" value="{{ $r['name'] }}" placeholder="Marks Medical College Hospital & Dental Unit"></div>
                <div class="col-md-4"><label class="small text-muted">ঠিকানা</label><input type="text" name="hs_address[]" class="form-control hs-address" value="{{ $r['address'] }}" placeholder="A/3, Main Road, Mirpur 14, Dhaka"></div>
                <div class="col-md-3"><label class="small text-muted">District</label><input type="text" name="hs_district[]" class="form-control hs-district" value="{{ $r['district'] }}" placeholder="Dhaka"></div>
                <div class="col-md-3"><label class="small text-muted">Area</label><input type="text" name="hs_area[]" class="form-control hs-area" value="{{ $r['area'] }}" placeholder="Mirpur"></div>
                <div class="col-md-3"><label class="small text-muted">আমাদের কমিশন % (এই প্যাকেজে)</label><input type="number" name="hs_commission[]" class="form-control" min="0" max="100" step="0.01" value="{{ $r['commission'] }}" placeholder="যেমন 10"></div>
                <div class="col-md-3 d-flex align-items-end justify-content-end"><button type="button" class="btn btn-outline-danger hs-del">✕ বাদ দিন</button></div>
                <div class="col-md-6"><label class="small text-muted">ডাক্তারের নাম (প্রতি লাইনে একজন)</label><textarea name="hs_doctors[]" class="form-control" rows="2" placeholder="Major Dr Mohammad Bayazid">{{ $r['doctors'] }}</textarea></div>
                <div class="col-md-3"><label class="small text-muted">Hospital login email</label><input type="email" name="hs_login_email[]" class="form-control hs-email" value="{{ $r['email'] }}" autocomplete="off"></div>
                <div class="col-md-3"><label class="small text-muted">Login password</label><input type="password" name="hs_login_password[]" class="form-control" minlength="8" autocomplete="new-password" placeholder="ফাঁকা = আগেরটাই"></div>
            </div>
        </div>
    @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" id="addHs"><i class="fe fe-plus"></i> Hospital add করুন</button>
</div>
<script>
(function () {
    var box = document.getElementById('hsRows');
    function bind(row) {
        row.querySelector('.hs-pick').addEventListener('change', function () {
            var o = this.options[this.selectedIndex];
            if (!this.value) return;
            row.querySelector('.hs-name').value = o.dataset.name || '';
            row.querySelector('.hs-address').value = o.dataset.address || '';
            row.querySelector('.hs-district').value = o.dataset.district || '';
            row.querySelector('.hs-area').value = o.dataset.area || '';
            row.querySelector('.hs-email').value = o.dataset.email || '';
        });
    }
    box.querySelectorAll('.hs-row').forEach(bind);
    document.getElementById('addHs').addEventListener('click', function () {
        var c = box.querySelector('.hs-row').cloneNode(true);
        c.querySelectorAll('input, textarea').forEach(function (i) { i.value = ''; });
        c.querySelector('.hs-pick').selectedIndex = 0;
        box.appendChild(c); bind(c);
        c.scrollIntoView({behavior: 'smooth', block: 'center'});
    });
    box.addEventListener('click', function (e) {
        if (!e.target.classList.contains('hs-del')) return;
        var rows = box.querySelectorAll('.hs-row'), row = e.target.closest('.hs-row');
        if (rows.length > 1) row.remove();
        else { row.querySelectorAll('input, textarea').forEach(function (i) { i.value = ''; }); row.querySelector('.hs-pick').selectedIndex = 0; }
    });
})();
</script>
