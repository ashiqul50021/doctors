{{-- Tests + discount + doctor fee of a health package (the patient's invoice is built from this). --}}
@php
    $pkg = $healthPackage ?? null;
    $oldTests = old('test_name') !== null
        ? collect(old('test_name'))->map(fn ($n, $i) => ['name' => $n, 'price' => old('test_price')[$i] ?? 0])->all()
        : ($pkg ? $pkg->testList() : []);
    if (!$oldTests) { $oldTests = [['name' => '', 'price' => '']]; }
    $discount = old('discount_percent', $pkg->discount_percent ?? 25);
    $fee = old('doctor_fee', $pkg->doctor_fee ?? 1000);
    $coupon = old('coupon_discount', $pkg->coupon_discount ?? 0);
@endphp
<div class="col-12">
    <hr>
    <h5 class="mb-1">Invoice: টেস্ট, ডিসকাউন্ট ও ডাক্তার ফি</h5>
    <p class="text-muted small">রোগী Book Now করলে এই তথ্য দিয়ে ইনভয়েস তৈরি হবে। টেস্টের দামের যোগফলই প্যাকেজের Price হবে।</p>
    <div class="table-responsive">
        <table class="table table-sm align-middle" id="testsTable">
            <thead><tr><th>টেস্টের নাম</th><th style="width:160px">দাম (৳)</th><th style="width:50px"></th></tr></thead>
            <tbody>
            @foreach($oldTests as $t)
                <tr>
                    <td><input type="text" name="test_name[]" class="form-control" value="{{ $t['name'] }}" placeholder="যেমন: ECG"></td>
                    <td><input type="number" name="test_price[]" class="form-control t-price" value="{{ $t['price'] }}" min="0" step="0.01"></td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger t-del">&times;</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="addTest"><i class="fe fe-plus"></i> টেস্ট যোগ করুন</button>

    <div class="row">
        <div class="col-6 col-md-3 mb-3">
            <label>ডিসকাউন্ট % (টোটালের উপর)</label>
            <input type="number" name="discount_percent" id="pkgDisc" class="form-control" value="{{ $discount }}" min="0" max="100" step="0.01">
        </div>
        <div class="col-6 col-md-3 mb-3">
            <label>ডাক্তার ফি (৳)</label>
            <input type="number" name="doctor_fee" id="pkgFee" class="form-control" value="{{ $fee }}" min="0" step="0.01">
        </div>
        <div class="col-6 col-md-3 mb-3">
            <label>এজেন্ট কুপনে বাড়তি ছাড় (৳)</label>
            <input type="number" name="coupon_discount" id="pkgCoupon" class="form-control" value="{{ $coupon }}" min="0" step="0.01">
            <small class="text-muted">রোগী এজেন্টের কুপন কোড দিলে এই ফিক্সড টাকা কমবে। এটা আমাদের কমিশন থেকে কাটা যায়।</small>
        </div>
    </div>
    <div class="alert alert-light border small" id="pkgPreview"></div>
</div>
<script>
(function () {
    var tb = document.querySelector('#testsTable tbody');
    function fmt(n) { return n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
    function calc() {
        var sum = 0;
        document.querySelectorAll('.t-price').forEach(function (i) { sum += parseFloat(i.value) || 0; });
        var d = parseFloat(document.getElementById('pkgDisc').value) || 0;
        var f = parseFloat(document.getElementById('pkgFee').value) || 0;
        var disc = Math.round(sum * d) / 100;
        var cp = Math.min(parseFloat(document.getElementById('pkgCoupon').value) || 0, sum - disc);
        document.getElementById('pkgPreview').innerHTML =
            'Total price: <b>' + fmt(sum) + '</b> &nbsp;−&nbsp; Discount (' + d + '%): <b>' + fmt(disc) + '</b>' +
            ' &nbsp;=&nbsp; <b>' + fmt(sum - disc) + '</b> &nbsp;+&nbsp; Doctor fee: <b>' + fmt(f) + '</b>' +
            ' &nbsp;−&nbsp; Coupon: <b>' + fmt(cp) + '</b> &nbsp;⇒&nbsp; Total payable (কুপনসহ): <b class="text-success">' + fmt(sum - disc - cp + f) + '</b>';
    }
    document.getElementById('addTest').addEventListener('click', function () {
        var tr = tb.rows[0].cloneNode(true);
        tr.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        tb.appendChild(tr);
    });
    tb.addEventListener('click', function (e) {
        if (!e.target.classList.contains('t-del')) return;
        if (tb.rows.length > 1) e.target.closest('tr').remove(); else e.target.closest('tr').querySelectorAll('input').forEach(function (i) { i.value = ''; });
        calc();
    });
    document.addEventListener('input', function (e) { if (e.target.matches('.t-price, #pkgDisc, #pkgFee, #pkgCoupon')) calc(); });
    calc();
})();
</script>
