{{-- Health package card CSS (raw CSS, include inside a <style> block). Used by home + /health-packages. --}}
        /* Health Package Card */
        .health-package-card {
            background: #fff;
            border-radius: 0;
            padding: 15px 12px;
            text-align: center;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            border: 1px solid #f0f0f0;
        }

        .health-package-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(29, 78, 216, 0.12);
            border-color: #1D4ED8;
        }

        .health-package-card.featured {
            border: 1.5px solid #1D4ED8;
            transform: none;
        }

        .health-package-card.featured:hover {
            transform: translateY(-5px);
        }

        .featured-ribbon {
            position: absolute;
            top: 10px;
            right: -30px;
            background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
            color: #fff;
            padding: 3px 30px;
            font-size: 9px;
            font-weight: 600;
            transform: rotate(45deg);
            box-shadow: 0 2px 8px rgba(29, 78, 216, 0.3);
        }

        .package-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #EEF2FF 0%, #E0E7FF 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }

        .package-icon i {
            font-size: 20px;
            color: #1D4ED8;
        }

        .package-badge {
            display: inline-block;
            background: #EEF2FF;
            color: #1D4ED8;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            margin-left: auto;
            margin-right: auto;
            width: fit-content;
        }

        .package-title {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .package-tests {
            color: #6b7280;
            font-size: 11px;
            margin-bottom: 10px;
        }

        .package-tests i {
            color: #1D4ED8;
            margin-right: 4px;
        }

        .package-features {
            list-style: none;
            padding: 0;
            margin: 0 0 10px 0;
            text-align: left;
        }

        .package-features li {
            padding: 4px 0;
            font-size: 11px;
            color: #4b5563;
            border-bottom: 1px solid #f3f4f6;
        }

        .package-features li:last-child {
            border-bottom: none;
        }

        .package-features li i {
            color: #10b981;
            margin-right: 6px;
            font-size: 11px;
        }

        .package-price {
            margin: auto 0 10px 0;
            padding-top: 8px;
        }

        .package-price .price {
            font-size: 20px;
            font-weight: 700;
            color: #1D4ED8;
        }

        .package-price .period {
            display: block;
            font-size: 11px;
            color: #9ca3af;
            margin-top: 1px;
        }

        .btn-package {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 12px;
            background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-package {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px 20px;
            background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-package:hover {
            color: #fff;
            box-shadow: 0 5px 20px rgba(29, 78, 216, 0.4);
            transform: translateY(-2px);
        }

        .btn-package i {
            transition: transform 0.3s ease;
        }

        .btn-package:hover i {
            transform: translateX(5px);
        }
