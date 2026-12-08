<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteSettings['site_name'] ?? 'abcsheba.com')</title>

    <!-- Favicons -->
    <link type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" rel="icon">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">

    <!-- Fontawesome CSS -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">

    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

    <!-- Main CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(base_path('assets/css/style.css')) }}">

    <!-- Custom Header & Banner CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/header-banner-custom.css') }}?v={{ @filemtime(base_path('assets/css/header-banner-custom.css')) }}">

    <!-- Mobile Bottom Nav CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-nav.css') }}?v={{ @filemtime(base_path('assets/css/mobile-nav.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}?v={{ @filemtime(base_path('assets/css/footer.css')) }}">

    @stack('styles')

    @livewireStyles
    <style>
        /* Livewire SPA Top Loading Bar */
        .livewire-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            background-color: #2563eb;
            z-index: 9999;
            transition: width 200ms ease-in-out;
        }

        /* Universal Plain/Crisp Button Radius (4px) */
        button,
        .btn,
        .btn-primary,
        .btn-secondary,
        .btn-success,
        .btn-danger,
        .btn-warning,
        .btn-info,
        .btn-light,
        .btn-dark,
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-signup,
        .header-login,
        .btn-for-doctors,
        .btn-buy-modern,
        .btn-cart-modern,
        .btn-view-details,
        .btn-book-appointment,
        .btn-view-all-arrow,
        .btn-hero-cta,
        .ref-btn-buy-now,
        .ref-btn-cart,
        .detail-buy-btn,
        .detail-cart-btn,
        .btn-package,
        .btn-enroll,
        .btn-filter,
        .btn-clear,
        .badge,
        .chip,
        .section-tag,
        input[type="submit"],
        input[type="button"],
        input[type="reset"],
        a.btn,
        a[class*="btn-"] {
            border-radius: 4px !important;
        }
    </style>
</head>

<body class="@yield('body_class') {{ !empty($inApp) ? 'in-app' : '' }}">
    <!-- Main Wrapper -->
    <div class="main-wrapper">

        @include('layouts.partials.header')

        @yield('content')

        @include('layouts.partials.footer')

        @include('layouts.partials.bottom-nav')

    </div>
    <!-- /Main Wrapper -->

    <!-- Modals Stack -->
    @stack('modals')

    <!-- jQuery -->
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>

    <!-- Popper JS (required for Bootstrap 5 dropdowns) -->
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>

    <!-- Bootstrap Core JS -->
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>

    <!-- Slick JS -->
    <script src="{{ asset('assets/js/slick.js') }}"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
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
        @if(session('info'))
            toastr.info("{{ session('info') }}");
        @endif
    </script>

    <script>
        $(document).ready(function () {
            // Intercept only Add to Cart forms so cart update/remove screens can use their own handlers.
            $('form[action*="cart/add"]').on('submit', function (e) {
                // Check if it's a Buy Now submit
                if ($(document.activeElement).hasClass('btn-buy-modern') || $(document.activeElement).val() == '1') {
                    return; // Allow default submission
                }

                e.preventDefault();
                var $form = $(this);
                var $btn = $form.find('button[title="Add to Cart"], button[type="submit"]:not(.btn-buy-modern)');

                // Animation Logic
                var cartIcon = $('#cart-icon-btn');
                var imgToClone = $form.closest('.product-card-modern').find('img').eq(0);

                // Fallback for details page
                if (imgToClone.length === 0) {
                    imgToClone = $('.product-image-main img').eq(0);
                }

                if (imgToClone.length && cartIcon.length) {
                    var imgClone = imgToClone.clone()
                        .offset({
                            top: imgToClone.offset().top,
                            left: imgToClone.offset().left
                        })
                        .css({
                            'opacity': '0.8',
                            'position': 'absolute',
                            'height': '150px',
                            'width': '150px',
                            'z-index': '9999',
                            'border-radius': '50%'
                        })
                        .appendTo($('body'))
                        .animate({
                            'top': cartIcon.offset().top + 10,
                            'left': cartIcon.offset().left + 10,
                            'width': '20px',
                            'height': '20px'
                        }, 800, 'swing'); // Reduced speed for better visibility

                    imgClone.animate({
                        'width': 0,
                        'height': 0
                    }, function () {
                        $(this).detach();
                    });
                }

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: $form.serialize(),
                    success: function (response) {
                        if (response.success) {
                            toastr.success(response.message);
                            // Update cart count
                            var badge = $('#cart-icon-btn .cart-badge');
                            if (badge.length) {
                                badge.text(response.cartCount);
                            } else {
                                $('#cart-icon-btn').append('<span class="cart-badge">' + response.cartCount + '</span>');
                            }
                            // Trigger wiggle animation
                            var $cartWrapper = $('#cart-icon-btn');
                            $cartWrapper.addClass('wiggle');
                            setTimeout(function() { $cartWrapper.removeClass('wiggle'); }, 600);
                        } else {
                            toastr.error('Something went wrong!'); // Fallback
                        }
                    },
                    error: function (xhr) {
                        toastr.error('Failed to add to cart.');
                    }
                });
            });

            // Global Bookmark / Favourite Toggle handler
            $(document).on('click', '.fav-btn', function (e) {
                e.preventDefault();
                var $btn = $(this);
                var doctorId = $btn.data('id');
                if (!doctorId) return;

                @auth
                    @if(auth()->user()->role === 'patient')
                        $.ajax({
                            url: '/patient/favourite/toggle/' + doctorId,
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function (response) {
                                if (response.status === 'success') {
                                    toastr.success(response.message);
                                    if (response.action === 'added') {
                                        $btn.addClass('active');
                                        $btn.find('i').removeClass('far').addClass('fas');
                                    } else {
                                        $btn.removeClass('active');
                                        $btn.find('i').removeClass('fas').addClass('far');
                                        // If we are on the favourites page, remove the card from the UI
                                        if (window.location.pathname.indexOf('/favourites') !== -1) {
                                            $btn.closest('.doctor-grid-item').fadeOut(400, function () {
                                                $(this).remove();
                                                if ($('.doctor-grid-item').length === 0) {
                                                    $('.row-grid').html('<div class="col-12 text-center py-5"><div class="text-muted">No favourite doctors found.</div></div>');
                                                }
                                            });
                                        }
                                    }
                                } else {
                                    toastr.error(response.message || 'Something went wrong!');
                                }
                            },
                            error: function (xhr) {
                                if (xhr.status === 401) {
                                    toastr.error('Please login to bookmark a doctor.');
                                } else {
                                    toastr.error('Failed to update bookmark.');
                                }
                            }
                        });
                    @else
                        toastr.warning('Only patients can bookmark doctors.');
                    @endif
                @else
                    toastr.warning('Please login as a patient to bookmark doctors.');
                @endauth
            });
        });
    </script>

    @auth
        <script>
            (function () {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (!token) return;

                const pingHeartbeat = function () {
                    fetch('{{ route('heartbeat') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: '{}',
                        keepalive: true
                    }).catch(function () {});
                };

                pingHeartbeat();
                setInterval(pingHeartbeat, 60000);
            })();
        </script>
    @endauth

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
    <script src="{{ asset('assets/js/script.js') }}?v={{ @filemtime(base_path('assets/js/script.js')) }}"></script>
    @livewireScripts

    <script>
        function runGlobalSliderInit() {
            if (typeof $ !== 'undefined' && typeof $.fn.slick !== 'undefined') {
                var $slider = $('.hero-slider');
                if ($slider.length > 0) {
                    if ($slider.hasClass('slick-initialized')) {
                        try {
                            $slider.slick('unslick');
                        } catch (e) {}
                    }
                    $slider.slick({
                        dots: false,
                        autoplay: true,
                        autoplaySpeed: 4000,
                        infinite: true,
                        speed: 500,
                        fade: true,
                        adaptiveHeight: true,
                        cssEase: 'linear',
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        arrows: true,
                        prevArrow: '<button type="button" class="slick-prev"><i class="fas fa-chevron-left"></i></button>',
                        nextArrow: '<button type="button" class="slick-next"><i class="fas fa-chevron-right"></i></button>',
                        responsive: [{
                            breakpoint: 768,
                            settings: {
                                arrows: false
                            }
                        }]
                    });
                    $slider.off('beforeChange.videoReset').on('beforeChange.videoReset', function (event, slick, currentSlide, nextSlide) {
                        if (currentSlide !== nextSlide && typeof resetTelemedicineVideo === 'function') {
                            resetTelemedicineVideo();
                        }
                    });
                    setTimeout(function () {
                        if ($slider.hasClass('slick-initialized')) {
                            $slider.slick('setPosition');
                        }
                    }, 50);
                    setTimeout(function () {
                        if ($slider.hasClass('slick-initialized')) {
                            $slider.slick('setPosition');
                        }
                    }, 250);
                }
            }
        }

        document.addEventListener('livewire:navigated', () => {
            // Re-initialize select2 if needed
            if (typeof $ !== 'undefined' && typeof $.fn.select2 !== 'undefined' && $('.select').length > 0) {
                $('.select').select2({ minimumResultsForSearch: -1, width: '100%' });
            }

            // Re-initialize hero slider
            requestAnimationFrame(() => {
                runGlobalSliderInit();
            });
        });
    </script>
</body>

</html>
