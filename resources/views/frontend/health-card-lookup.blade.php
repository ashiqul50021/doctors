@extends('layouts.app')

@section('title', 'Scan Health Card - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">
                @include('frontend.includes.doctor-sidebar')
            </div>

            <div class="col-md-7 col-lg-8 col-xl-9">
                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="card-title mb-0"><i class="fas fa-qrcode text-primary me-2"></i>Scan Health Card</h4>
                    </div>
                    <div class="card-body">
                        @if($error)<div class="alert alert-danger">{{ $error }}</div>@endif

                        <form method="GET" action="{{ route('doctors.card.lookup') }}" class="row g-2 mb-4">
                            <div class="col-sm-8">
                                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Card No. (ABC-1234-5678) অথবা QR লিংক" autocomplete="off">
                            </div>
                            <div class="col-sm-4 d-grid">
                                <button class="btn btn-primary"><i class="fas fa-search me-1"></i> খুঁজুন</button>
                            </div>
                        </form>

                        <div class="text-center">
                            <button type="button" id="startScan" class="btn btn-outline-primary"><i class="fas fa-camera me-1"></i> ক্যামেরা দিয়ে QR স্ক্যান করুন</button>
                            <div id="qrReader" class="mx-auto mt-3" style="max-width: 360px;"></div>
                            <div id="scanMsg" class="small text-muted mt-2"></div>
                        </div>
                    </div>
                </div>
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
        var scanner = null;

        btn.addEventListener('click', function () {
            if (!window.Html5Qrcode) { msg.textContent = 'স্ক্যানার লোড হয়নি, Card No. লিখে খুঁজুন।'; return; }
            btn.disabled = true;
            scanner = new Html5Qrcode('qrReader');
            scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: 240 },
                function (text) {
                    // only accept links to this site's /card/<token>
                    var m = text.match(/\/card\/[A-Za-z0-9]{40}$/);
                    if (m && text.indexOf(window.location.origin) === 0) {
                        scanner.stop().catch(function () {});
                        window.location.href = window.location.origin + m[0];
                    } else {
                        msg.textContent = 'এটি abcsheba এর Health Card QR নয়।';
                    }
                },
                function () {}
            ).catch(function () {
                btn.disabled = false;
                msg.textContent = 'ক্যামেরা চালু করা যায়নি। ক্যামেরার অনুমতি দিন অথবা Card No. লিখে খুঁজুন।';
            });
        });
    })();
</script>
@endpush
