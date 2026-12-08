{{-- Shared look of the Sign In and Register pages (design V4). --}}
    <style>
        .main-wrapper {
            padding: 0;
            margin: 0;
            background-color: #f4f7fc;
        }

        .auth-band {
            margin-top: 75px; /* fixed site header */
            min-height: 300px;
            background: linear-gradient(135deg, #1E40AF 0%, #1D4ED8 50%, #3B82F6 100%);
            border-radius: 0 0 48px 48px;
            color: #fff;
            text-align: center;
            /* bottom padding leaves room for the card that overlaps the band by 150px */
            padding: 46px 20px 180px;
            position: relative;
            overflow: hidden;
        }

        .auth-band::after {
            content: "";
            position: absolute;
            width: 360px;
            height: 360px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .06);
            right: 8%;
            top: -170px;
        }

        .auth-band h1 {
            font-size: 30px;
            font-weight: 700;
            color: #fff;
            margin: 0;
        }

        .auth-band p {
            opacity: .85;
            font-size: 15px;
            margin: 6px 0 0;
        }

        .auth-card {
            width: 100%;
            max-width: 460px;
            margin: -150px auto 48px;
            background: #fff;
            border-radius: 24px;
            padding: 30px 30px 26px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, .12);
            position: relative;
            z-index: 2;
        }

        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #f1f5f9;
            border-radius: 14px;
            padding: 5px;
            margin-bottom: 20px;
        }

        .auth-tabs a {
            text-align: center;
            padding: 8px;
            border-radius: 9px;
            font-weight: 600;
            font-size: 14px;
            color: #64748b;
            text-decoration: none;
        }

        .auth-tabs a.active {
            background: #fff;
            color: #1D4ED8;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .08);
        }

        .auth-tabs a:not(.active):hover {
            color: #1D4ED8;
        }

        .auth-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 7px;
        }

        .role-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 22px;
        }

        .role-pill {
            margin: 0;
            cursor: pointer;
        }

        .role-pill input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .role-pill span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 1.5px solid #e2e8f0;
            border-radius: 999px;
            padding: 7px 13px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            background: #fff;
            transition: all .15s;
            user-select: none;
        }

        .role-pill span i {
            color: #94a3b8;
            font-size: 12px;
        }

        .role-pill input:checked + span {
            background: #1D4ED8;
            border-color: #1D4ED8;
            color: #fff;
        }

        .role-pill input:checked + span i {
            color: #fff;
        }

        .role-pill input:focus-visible + span {
            outline: 2px solid #93c5fd;
            outline-offset: 2px;
        }

        .auth-field {
            position: relative;
        }

        .auth-field .lead-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
        }

        .auth-field .eye-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            cursor: pointer;
        }

        .auth-input {
            width: 100%;
            height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 11px;
            background: #f8fafc;
            padding: 0 42px 0 40px;
            font-size: 14px;
            color: #0f172a;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .auth-input::placeholder {
            color: #94a3b8;
        }

        .auth-input:focus {
            outline: none;
            background: #fff;
            border-color: #1D4ED8;
            box-shadow: 0 0 0 4px rgba(29, 78, 216, .10);
        }

        .auth-error {
            display: block;
            color: #dc2626;
            font-size: 13px;
            margin-top: 6px;
        }

        .auth-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            margin: 14px 0 18px;
        }

        .auth-remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            margin: 0;
            cursor: pointer;
        }

        .auth-remember input {
            width: 17px;
            height: 17px;
            accent-color: #1D4ED8;
        }

        .auth-link {
            color: #1D4ED8;
            font-weight: 600;
            text-decoration: none;
        }

        .auth-link:hover {
            text-decoration: underline;
        }

        .auth-submit {
            width: 100%;
            height: 44px;
            border: 0;
            border-radius: 11px !important;
            background: #1D4ED8;
            color: #fff;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 6px 14px rgba(29, 78, 216, .2);
            transition: background .15s;
        }

        .auth-submit:hover {
            background: #1E40AF;
        }

        .auth-tip {
            text-align: center;
            font-size: 13px;
            color: #64748b;
            line-height: 1.6;
            margin: 18px 0 0;
        }

        .auth-tip i {
            color: #1D4ED8;
        }

        .auth-trust {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px 22px;
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px dashed #e2e8f0;
            font-size: 12px;
            color: #64748b;
        }

        .auth-trust i {
            color: #16a34a;
            margin-right: 5px;
        }

        .auth-row-2 {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .auth-optional {
            color: #94a3b8;
            font-weight: 400;
        }

        .auth-switch {
            text-align: center;
            font-size: 14px;
            color: #64748b;
            margin: 16px 0 0;
        }

        textarea.auth-input {
            height: auto;
            min-height: 76px;
            padding: 12px 14px 12px 40px;
            resize: vertical;
        }

        .auth-field .lead-icon.top {
            top: 16px;
            transform: none;
        }

        .auth-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            margin-bottom: 14px;
        }

        .auth-card.wide {
            max-width: 720px;
        }

        /* Long sign-up forms: grouped sections, two columns on desktop */
        .auth-section {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #1d4ed8;
            margin: 22px 0 12px;
        }

        .auth-section::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .auth-section.first {
            margin-top: 4px;
        }

        .auth-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }

        .auth-grid .auth-label {
            margin-top: 0 !important;
        }

        @media (min-width: 768px) {
            .auth-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px 18px;
            }

            .auth-grid .span-2 {
                grid-column: 1 / -1;
            }
        }

        .role-tiles {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .role-tile {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border: 1.5px solid #eef2f7;
            border-radius: 16px;
            background: #f8fafc;
            text-decoration: none;
            transition: all .15s;
        }

        .role-tile:hover {
            border-color: #1D4ED8;
            background: #fff;
            box-shadow: 0 8px 20px rgba(29, 78, 216, .12);
            transform: translateY(-2px);
        }

        .role-tile .tile-icon {
            flex: 0 0 46px;
            height: 46px;
            border-radius: 12px;
            background: #EFF6FF;
            color: #1D4ED8;
            display: grid;
            place-items: center;
            font-size: 19px;
        }

        .role-tile:hover .tile-icon {
            background: #1D4ED8;
            color: #fff;
        }

        .role-tile .tile-title {
            display: block;
            font-weight: 700;
            font-size: 15px;
            color: #0f172a;
        }

        .role-tile .tile-desc {
            display: block;
            font-size: 12.5px;
            line-height: 1.45;
            color: #64748b;
            margin-top: 2px;
        }

        .role-tile .tile-arrow {
            margin-left: auto;
            color: #cbd5e1;
        }

        /* Fixed country code inside an input (doctor mobile number) */
        .auth-field .auth-prefix {
            position: absolute;
            left: 38px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            pointer-events: none;
        }

        .auth-input.has-prefix {
            padding-left: 80px;
        }

        .auth-hint {
            display: block;
            font-size: 12px;
            color: #94a3b8;
            margin-top: 6px;
        }

        .auth-check {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
            color: #475569;
            margin: 18px 0 0;
            cursor: pointer;
        }

        .auth-check input {
            width: 17px;
            height: 17px;
            margin-top: 2px;
            accent-color: #1D4ED8;
            flex-shrink: 0;
        }

        .auth-card .alert {
            border-radius: 12px;
            font-size: 14px;
        }

        @media (max-width: 991.98px) {
            .auth-band {
                margin-top: 65px;
            }
        }

        @media (max-width: 575.98px) {
            .auth-band {
                min-height: 220px;
                padding: 30px 16px 140px;
                border-radius: 0 0 32px 32px;
            }

            .auth-band h1 {
                font-size: 24px;
            }

            .auth-band p {
                font-size: 13px;
            }

            .auth-card {
                width: auto;
                margin: -120px 14px 30px;
                padding: 22px 18px 20px;
                border-radius: 22px;
            }

            .role-pill span {
                padding: 6px 11px;
                font-size: 12px;
            }

            .auth-trust {
                gap: 6px 12px;
                font-size: 11px;
            }

            .role-tiles {
                grid-template-columns: 1fr;
            }
        }
    </style>

<script>
    function authTogglePassword(icon) {
        const input = icon.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
        icon.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    }
</script>
