<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <title>@yield('title', 'Admin - ' . ($siteSettings['site_name'] ?? 'abcsheba.com'))</title>

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}">

    <!-- Google Fonts - Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">

    <!-- Fontawesome CSS -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables/datatables.min.css') }}">



    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">

    @stack('styles')

    <!-- Main CSS -->
    <link rel="stylesheet" href="{{ asset('backend/css/style.css') }}?v={{ @filemtime(base_path('backend/css/style.css')) }}">

    <!-- Custom Admin CSS -->
    <link rel="stylesheet" href="{{ asset('backend/css/admin-custom.css') }}?v={{ @filemtime(base_path('backend/css/admin-custom.css')) }}">

    <style>
        .livewire-progress-bar {
            background-color: #3b82f6 !important;
            height: 3px !important;
        }
    </style>

    @livewireStyles
</head>

<body>
    <!-- Main Wrapper -->
    <div class="main-wrapper">

        @include('admin.partials.header')

        @include('admin.partials.sidebar')

        <!-- Page Wrapper -->
        <div class="page-wrapper">
            <div class="content container-fluid">
                @yield('content')
            </div>
        </div>
        <!-- /Page Wrapper -->

    </div>
    <!-- /Main Wrapper -->

    <!-- jQuery -->
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>

    <!-- Bootstrap Core JS -->
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>

    <!-- Slimscroll JS -->
    <script src="{{ asset('backend/plugins/slimscroll/jquery.slimscroll.min.js') }}"></script>

    <!-- DataTables JS -->
    <script src="{{ asset('backend/plugins/datatables/datatables.min.js') }}"></script>

    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "timeOut": "3000"
        };
        @if(session('success'))
            toastr.success("{{ session('success') }}");
        @endif
        @if(session('error'))
            toastr.error("{{ session('error') }}");
        @endif
    </script>

    @include('layouts.partials.date-format')
    <script>
        // Photo pickers: show the chosen picture at once. With data-upload-url the photo is also
        // uploaded and saved right away; otherwise it is saved with the form.
        document.addEventListener('change', function (e) {
            var input = e.target;
            if (!(input && input.type === 'file' && input.name === 'profile_image') || !input.files || !input.files[0]) { return; }
            var file = input.files[0];
            if (file.type.indexOf('image/') !== 0) { return; }
            var box = input.closest('.change-avatar') || input.closest('form');
            var img = box && box.querySelector('.profile-img img, .avatar-preview, img');
            if (!img) { return; }
            var oldSrc = img.getAttribute('src');
            var uploadUrl = input.getAttribute('data-upload-url');

            var note = box.querySelector('.photo-save-note');
            if (!note) {
                note = document.createElement('div');
                note.className = 'photo-save-note small mt-1';
                (input.closest('.upload-img') || input.parentNode).appendChild(note);
            }
            function say(text, cls) { note.className = 'photo-save-note small mt-1 ' + cls; note.textContent = text; }

            var reader = new FileReader();
            reader.onload = function (ev) { img.src = ev.target.result; };
            reader.readAsDataURL(file);

            if (!uploadUrl) { say('ছবি বাছাই হয়েছে। সেভ করতে নিচে "Save Changes" চাপুন।', 'text-success'); return; }

            var form = input.closest('form');
            var tokenEl = form && form.querySelector('input[name="_token"]');
            var fd = new FormData();
            fd.append('profile_image', file);
            if (tokenEl) { fd.append('_token', tokenEl.value); }
            say('ছবি আপলোড হচ্ছে...', 'text-muted');

            fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                .then(function (res) {
                    if (!res.ok) {
                        var msg = (res.body && res.body.errors && res.body.errors.profile_image && res.body.errors.profile_image[0]) || (res.body && res.body.message) || 'ছবি আপলোড করা যায়নি।';
                        img.src = oldSrc;
                        input.value = '';
                        say(msg, 'text-danger');
                        return;
                    }
                    var url = res.body.url;
                    img.src = url;
                    // the same picture in the sidebar / header
                    document.querySelectorAll('img').forEach(function (el) { if (el.getAttribute('src') === oldSrc) { el.src = url; } });
                    input.value = '';   // already saved: do not upload it a second time with the form
                    say('ছবি সেভ হয়েছে ✓', 'text-success');
                })
                .catch(function () {
                    img.src = oldSrc;
                    input.value = '';
                    say('ইন্টারনেট সমস্যা, ছবি আপলোড হয়নি। আবার চেষ্টা করুন।', 'text-danger');
                });
        });
    </script>
    @stack('scripts')

    <!-- Custom JS -->
    <script src="{{ asset('backend/js/script.js') }}?v={{ @filemtime(base_path('backend/js/script.js')) }}"></script>
    @livewireScripts
</body>

</html>
