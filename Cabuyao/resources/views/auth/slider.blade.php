<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Cabuyao City Government - Training Management System') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        :root {
            --primary-red: #B91C1C;
            --primary-red-dark: #7F1D1D;
            --primary-red-light: #FEE2E2;
            --accent-gold: #F59E0B;
            --text-dark: #1F2937;
            --text-muted: #6B7280;
            --border-light: #E5E7EB;
            --bg-light: #F9FAFB;
            --white: #FFFFFF;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            width: 100%;
            max-width: 1400px;
            min-height: 600px;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .auth-header {
            background: var(--primary-red);
            color: var(--white);
            padding: 30px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="10" cy="60" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="90" cy="40" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(-50%, -50%) rotate(0deg); }
            50% { transform: translate(-50%, -50%) rotate(180deg); }
        }

        .auth-titles { text-align: center; position: relative; z-index: 1; }
        .auth-titles .city-name { font-family: 'Open Sans', sans-serif; font-size: 2rem; font-weight: 700; margin: 0; }
        .auth-titles .system-name { font-size: 1.1rem; font-weight: 600; margin: 6px 0 0 0; opacity: .95; }

        .auth-logo-left { position: absolute; left: 24px; top: 50%; transform: translateY(-50%); z-index: 1; }
        .auth-logo-left img { width: 64px; height: 64px; background: var(--white); border-radius: 50%; padding: 6px; box-shadow: 0 5px 15px rgba(0,0,0,.2); }

        .form-container {
            position: relative;
            flex: 1;
            overflow: hidden;
            display: flex;
        }

        .form-slider {
            display: flex;
            width: 200%;
            height: 100%;
            transition: transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .form-slider.slide-left {
            transform: translateX(-50%);
        }

        .slider-page {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: row;
            flex-shrink: 0;
        }

        /* Initially hide the registration form page */
        .register-page {
            display: none !important;
        }

        /* Show registration form when sliding */
        .form-slider.slide-left .register-page {
            display: flex !important;
            opacity: 1 !important;
        }

        /* DEBUG: Force show registration page for testing */
        .debug-show-register .register-page {
            display: flex !important;
            opacity: 1 !important;
        }

        /* SIMPLE DEBUG: Just show registration page */
        .show-register .register-page {
            display: flex !important;
            opacity: 1 !important;
        }

        .show-register .login-page {
            display: none !important;
        }

        /* Add smooth transitions for form switching */
        .login-page, .register-page {
            transition: opacity 0.5s ease-in-out;
        }

        .form-panel {
            width: 50%;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 100%;
        }

        /* Register Button Panel Styling */
        .register-button-panel {
            background: linear-gradient(135deg, var(--primary-red-light) 0%, #FEF2F2 100%);
            position: relative;
        }

        .register-button-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="water" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M0 10 Q5 0 10 10 T20 10" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/><path d="M0 15 Q5 5 10 15 T20 15" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/></pattern></defs><rect width="100" height="100" fill="url(%23water)"/></svg>');
            opacity: 0.3;
            z-index: 0;
        }

        .register-button-panel > * {
            position: relative;
            z-index: 1;
        }

        .register-button-panel .form-title,
        .register-button-panel .form-subtitle {
            color: var(--text-dark);
        }

        /* Better content distribution for expanded panels */
        .register-button-panel {
            text-align: center;
            padding: 50px;
            background: linear-gradient(135deg, var(--primary-red-light) 0%, #FEF2F2 100%);
        }

        .register-button-panel .form-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .register-button-panel .form-subtitle {
            text-align: center;
            margin-bottom: 40px;
            max-width: 100%;
        }

        /* Ensure forms use full width */
        form {
            width: 100%;
        }

        .form-check {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Switch Form Section Styling */
        .switch-form {
            background: linear-gradient(135deg, var(--primary-red-light) 0%, #FEF2F2 100%);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-top: 30px;
            position: relative;
            overflow: hidden;
        }

        .switch-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="water" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M0 10 Q5 0 10 10 T20 10" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/><path d="M0 15 Q5 5 10 15 T20 15" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/></pattern></defs><rect width="100" height="100" fill="url(%23water)"/></svg>');
            opacity: 0.3;
            z-index: 0;
        }

        .switch-form > * {
            position: relative;
            z-index: 1;
        }

        .switch-form p {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
        }

        .switch-btn {
            background: var(--white);
            color: var(--text-dark);
            border: 2px solid var(--primary-red-light);
            border-radius: 12px;
            padding: 15px 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .switch-btn:hover {
            background: var(--primary-red);
            color: var(--white);
            border-color: var(--primary-red);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(185, 28, 28, 0.3);
        }

        /* Full Registration Form Panel */
        .full-register-panel {
            width: 50%;
            background: var(--white);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 100%;
        }

        .full-register-panel form {
            width: 100%;
            max-width: none;
        }

        .full-register-panel .form-group {
            width: 100%;
            max-width: none;
        }

        .full-register-panel .form-control {
            width: 100%;
            max-width: none;
        }

        .full-register-panel .alert {
            width: 100%;
            max-width: none;
        }

        .full-register-panel .btn {
            width: 100%;
            max-width: none;
        }

        .full-register-panel .switch-form {
            width: 100%;
            max-width: none;
        }

        /* Registration Info Panel Styling */
        .registration-info-panel {
            background: linear-gradient(135deg, var(--primary-red-light) 0%, #FEF2F2 100%);
            position: relative;
        }

        .registration-info-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="water" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M0 10 Q5 0 10 10 T20 10" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/><path d="M0 15 Q5 5 10 15 T20 15" stroke="rgba(185,28,28,0.1)" stroke-width="1" fill="none"/></pattern></defs><rect width="100" height="100" fill="url(%23water)"/></svg>');
            opacity: 0.3;
            z-index: 0;
        }

        .registration-info-panel > * {
            position: relative;
            z-index: 1;
        }

        .registration-info-panel .form-title,
        .registration-info-panel .form-subtitle {
            color: var(--text-dark);
            text-align: center;
        }

        .registration-info-panel .switch-btn {
            margin-top: 30px;
        }

        /* Override any potential Bootstrap constraints */
        .full-register-panel * {
            max-width: none !important;
        }

        .full-register-panel .container,
        .full-register-panel .container-fluid,
        .full-register-panel .row,
        .full-register-panel .col,
        .full-register-panel .col-md-6,
        .full-register-panel .col-lg-6 {
            max-width: none !important;
            width: 100% !important;
        }

        .form-title {
            font-family: 'Open Sans', sans-serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
            text-align: center;
        }

        .form-subtitle {
            color: var(--text-muted);
            text-align: center;
            margin-bottom: 30px;
            font-size: 1rem;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
            width: 100%;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            border: 2px solid var(--border-light);
            border-radius: 12px;
            padding: 15px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--bg-light);
            width: 100%;
            /* Touch-friendly */
            min-height: 44px;
            -webkit-appearance: none;
            -webkit-tap-highlight-color: transparent;
        }

        .form-control:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 3px var(--primary-red-light);
            background: var(--white);
        }

        .form-control.is-invalid {
            border-color: #DC2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }

        .invalid-feedback {
            color: #DC2626;
            font-size: 0.875rem;
            margin-top: 5px;
        }

        .btn {
            border-radius: 12px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            /* Touch-friendly */
            min-height: 44px;
            min-width: 44px;
            -webkit-tap-highlight-color: transparent;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
            color: var(--white);
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(185, 28, 28, 0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--white);
            color: var(--text-dark);
            width: 100%;
        }

        .btn-outline:hover {
            background: var(--white);
            color: var(--primary-red);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 255, 255, 0.3);
        }

        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .form-check-input {
            margin-right: 10px;
            transform: scale(1.2);
        }

        .form-check-label {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .switch-form {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
        }

        .switch-form p {
            color: var(--text-muted);
            margin-bottom: 15px;
        }

        .switch-btn {
            background: none;
            border: none;
            color: var(--primary-red);
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            font-size: 1rem;
        }

        .switch-btn:hover {
            color: var(--primary-red-dark);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: #FEF2F2;
            color: #DC2626;
            border-left: 4px solid #DC2626;
        }

        .alert-info {
            background: #EFF6FF;
            color: #1D4ED8;
            border-left: 4px solid #1D4ED8;
        }

        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid var(--border-light);
            border-top: 4px solid var(--primary-red);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .form-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 999;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .auth-container {
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
                min-height: auto;
            }

            .auth-header {
                padding: 20px 15px;
            }

            .auth-header h1 {
                font-size: 1.8rem;
            }

            .auth-header p {
                font-size: 1rem;
            }

            .auth-logo {
                width: 60px;
                height: 60px;
                margin-bottom: 15px;
            }

            .auth-logo img {
                width: 40px;
                height: 40px;
            }

            /* Stack panels vertically on mobile */
            .slider-page {
                flex-direction: column !important;
            }

            .form-panel {
                width: 100% !important;
                padding: 25px 20px;
                min-height: auto;
            }

            .form-title {
                font-size: 1.6rem;
                margin-bottom: 15px;
            }

            .form-subtitle {
                font-size: 0.95rem;
                margin-bottom: 25px;
            }

            .form-group {
                margin-bottom: 18px;
            }

            .form-control {
                padding: 12px 16px;
                font-size: 16px; /* Prevents zoom on iOS */
            }

            .btn {
                padding: 12px 20px;
                font-size: 1rem;
            }

            .form-check {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .form-check-label {
                font-size: 0.9rem;
            }

            /* Social buttons */
            .d-flex.gap-3 {
                gap: 15px !important;
            }

            .btn-outline-secondary {
                width: 45px !important;
                height: 45px !important;
            }

            /* Switch form styling */
            .switch-form {
                padding: 20px 15px;
                margin-top: 20px;
            }

            .switch-form p {
                font-size: 1rem !important;
            }

            /* Alert styling */
            .alert {
                padding: 12px 16px;
                font-size: 0.9rem;
            }

            /* Registration form specific */
            .full-register-panel {
                padding: 25px 20px;
            }

            .registration-info-panel {
                padding: 25px 20px;
            }

            /* Hide decorative patterns on mobile for better performance */
            .register-button-panel::before,
            .registration-info-panel::before {
                display: none;
            }
        }

        /* Extra small devices (phones in portrait) */
        @media (max-width: 480px) {
            .auth-header {
                padding: 15px 10px;
            }

            .auth-header h1 {
                font-size: 1.5rem;
            }

            .form-panel {
                padding: 20px 15px;
            }

            .form-title {
                font-size: 1.4rem;
            }

            .form-control {
                padding: 10px 14px;
            }

            .btn {
                padding: 10px 16px;
                font-size: 0.95rem;
            }

            .auth-logo {
                width: 50px;
                height: 50px;
            }

            .auth-logo img {
                width: 35px;
                height: 35px;
            }
        }

        /* Landscape orientation on mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .auth-container {
                min-height: 100vh;
            }

            .form-panel {
                padding: 15px 20px;
            }

            .auth-header {
                padding: 15px;
            }

            .auth-header h1 {
                font-size: 1.6rem;
            }
        }

        /* Enhanced Animation for form switching */
        .form-slider {
            will-change: transform;
        }

        /* Ensure smooth animation with enhanced easing */
        .form-slider.slide-left {
            transform: translateX(-50%);
        }

        /* Add fade transition effects */
        .slider-page {
            opacity: 1;
            transition: opacity 0.4s ease-in-out;
        }

        .form-slider.slide-left .login-page {
            opacity: 0.3;
        }

        .form-slider:not(.slide-left) .register-page {
            display: none;
        }

        /* Enhanced form panel transitions */
        .form-panel {
            transition: all 0.3s ease-in-out;
        }

        .form-panel:hover {
            transform: translateY(-2px);
        }

        /* Enhanced button transitions */
        .btn {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:active::after {
            width: 300px;
            height: 300px;
        }

        /* Enhanced form control transitions */
        .form-control {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .form-control:focus {
            transform: translateY(-1px);
            box-shadow: 0 0 0 3px var(--primary-red-light), 0 4px 12px rgba(185, 28, 28, 0.15);
        }

        /* Slide-in animation for form elements */
        .form-group {
            animation: slideInUp 0.6s ease-out;
            animation-fill-mode: both;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }
        .form-group:nth-child(5) { animation-delay: 0.5s; }
        .form-group:nth-child(6) { animation-delay: 0.6s; }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Enhanced title animations */
        .form-title {
            animation: fadeInDown 0.8s ease-out;
        }

        .form-subtitle {
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Success animation */
        .success-animation {
            animation: successPulse 0.6s ease-in-out;
        }

        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .auth-container {
                max-width: 1000px;
            }
            
            .form-panel {
                padding: 40px;
            }
        }

        @media (max-width: 768px) {
            .auth-container {
                max-width: 100%;
                margin: 10px;
                border-radius: 15px;
            }
            
            .form-panel {
                padding: 30px;
            }
            
            .login-panel {
                padding: 30px;
            }
            
            .register-button-panel {
                padding: 20px 30px;
            }
            
            .switch-form {
                padding: 30px 20px;
                margin-top: 20px;
            }
            
            .switch-form h3 {
                font-size: 1.3rem !important;
            }
            
            .switch-form p {
                font-size: 0.9rem !important;
            }
            
            .registration-info-panel {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <div class="auth-logo-left">
                <img src="{{ asset('images/cabuyao.png') }}" alt="Cabuyao City Logo">
            </div>
            <div class="auth-titles">
                <p class="city-name">Cabuyao City Government</p>
                <p class="system-name">Training Management System</p>
            </div>
        </div>

        <div class="form-container">
            <div class="form-slider" id="formSlider">
                <!-- Slide 1: Login Form + Register Button -->
                <div class="slider-page login-page">
                    <!-- Login Form Panel (Left side) -->
                    <div class="form-panel login-panel">
                        <h2 class="form-title">Log in here</h2>
                        <p class="form-subtitle">Sign in to your account</p>

                        <div id="loginErrors"></div>

                        <form id="loginForm" method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="form-group">
                                <label for="loginEmail" class="form-label">Email</label>
                                <input type="email" 
                                       class="form-control @error('email') is-invalid @enderror" 
                                       id="loginEmail" 
                                       name="email" 
                                       value="{{ old('email') }}" 
                                       required 
                                       autofocus>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="loginPassword" class="form-label">Password</label>
                                <input type="password" 
                                       class="form-control @error('password') is-invalid @enderror" 
                                       id="loginPassword" 
                                       name="password" 
                                       required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <span class="btn-text">Login</span>
                            </button>
                        </form>

                        
                    </div>

                    <!-- Register Button Panel (Right side when on login) -->
                    <div class="form-panel register-button-panel">
                        <h2 class="form-title">Start your journey now</h2>
                        <p class="form-subtitle">If you don't have an account yet, join us and start your journey.</p>

                        <button type="button" class="btn btn-outline" onclick="switchToRegister()">
                            <span class="btn-text">Register →</span>
                        </button>
                    </div>
                </div>

                <!-- Slide 2: Registration Form -->
                <div class="slider-page register-page">
                    <!-- Login Button Panel (Left side when on registration) -->
                    <div class="form-panel registration-info-panel">
                        <h2 class="form-title">Already have an account?</h2>
                        <p class="form-subtitle">If you already have an account, log in here to access your dashboard.</p>
                        
                        <button type="button" class="btn btn-outline" onclick="switchToLogin()">
                            <span class="btn-text">Log In Here →</span>
                        </button>
                    </div>

                    <!-- Registration Form Panel (Right side) -->
                    <div class="form-panel full-register-panel">
                        <h2 class="form-title">Create Account</h2>
                        <p class="form-subtitle">Fill in your details to get started</p>

                        <div id="registerErrors"></div>

                        <form id="registerForm" method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="form-group">
                                <label for="registerName" class="form-label">Full Name</label>
                                <input type="text" 
                                       class="form-control @error('name') is-invalid @enderror" 
                                       id="registerName" 
                                       name="name" 
                                       value="{{ old('name') }}" 
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="registerEmail" class="form-label">Email Address</label>
                                <input type="email" 
                                       class="form-control @error('email') is-invalid @enderror" 
                                       id="registerEmail" 
                                       name="email" 
                                       value="{{ old('email') }}" 
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="registerPassword" class="form-label">Password</label>
                                <input type="password" 
                                       class="form-control @error('password') is-invalid @enderror" 
                                       id="registerPassword" 
                                       name="password" 
                                       required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="registerPasswordConfirmation" class="form-label">Confirm Password</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="registerPasswordConfirmation" 
                                       name="password_confirmation" 
                                       required>
                            </div>

                            

                            <div class="form-group">
                                <label for="registerDepartment" class="form-label">Department</label>
                                <select class="form-control @error('department_id') is-invalid @enderror" 
                                        id="registerDepartment" 
                                        name="department_id" 
                                        required>
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" 
                                            {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> 
                                Your account will need to be approved by an administrator before you can log in.
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <span class="btn-text">Create Account</span>
                            </button>
                        </form>

                    </div>
                </div>
            </div>

            <!-- Loading Overlay -->
            <div class="form-overlay" id="loadingOverlay">
                <div class="loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let currentForm = 'login';

        // DEBUG: Force show registration page
        function debugShowRegister() {
            console.log('DEBUG: Forcing registration page to show');
            const slider = document.getElementById('formSlider');
            const container = document.querySelector('.auth-container');
            const registerPage = document.querySelector('.register-page');
            
            console.log('Slider:', slider);
            console.log('Container:', container);
            console.log('Register page:', registerPage);
            console.log('Register page HTML:', registerPage ? registerPage.outerHTML.substring(0, 200) : 'NOT FOUND');
            
            // SIMPLE APPROACH: Just add show-register class to body
            document.body.classList.add('show-register');
            
            console.log('Added show-register class to body');
            console.log('Body classes:', document.body.className);
        }

        // SIMPLE TOGGLE: Just toggle the class
        function simpleToggle() {
            console.log('SIMPLE TOGGLE clicked');
            document.body.classList.toggle('show-register');
            console.log('Body classes after toggle:', document.body.className);
        }

        function switchToRegister() {
            console.log('switchToRegister called, currentForm:', currentForm);
            if (currentForm === 'login') {
                // Use the same approach as simple toggle
                document.body.classList.add('show-register');
                currentForm = 'register';
                console.log('Added show-register class, currentForm now:', currentForm);
                
                // Add success animation to the button
                const registerBtn = event.target.closest('.btn');
                if (registerBtn) {
                    registerBtn.classList.add('success-animation');
                    setTimeout(() => {
                        registerBtn.classList.remove('success-animation');
                    }, 600);
                }
            }
        }

        function switchToLogin() {
            if (currentForm === 'register') {
                // Use the same approach as simple toggle
                document.body.classList.remove('show-register');
                currentForm = 'login';
                console.log('Removed show-register class, currentForm now:', currentForm);
                
                // Add success animation to the button
                const loginBtn = event.target.closest('.btn');
                if (loginBtn) {
                    loginBtn.classList.add('success-animation');
                    setTimeout(() => {
                        loginBtn.classList.remove('success-animation');
                    }, 600);
                }
            }
        }

        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        function showError(containerId, message) {
            const container = document.getElementById(containerId);
            container.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            // Add shake animation to the error container
            const alertElement = container.querySelector('.alert');
            if (alertElement) {
                animateFormError(alertElement);
            }
        }

        function clearErrors() {
            document.getElementById('loginErrors').innerHTML = '';
            document.getElementById('registerErrors').innerHTML = '';
        }

        // Login Form Handler
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            clearErrors();
            showLoading();

            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
            .then(response => {
                hideLoading();
                
                if (response.redirected) {
                    // Successful login - redirect
                    window.location.href = response.url;
                } else if (response.ok) {
                    // Check if response contains redirect info
                    return response.json().then(data => {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    // Handle error response
                    return response.json().then(data => {
                        showError('loginErrors', data.error || 'Login failed. Please check your credentials.');
                    }).catch(() => {
                        showError('loginErrors', 'Login failed. Please check your credentials.');
                    });
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showError('loginErrors', 'An error occurred. Please try again.');
            });
        });

        // Register Form Handler
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            clearErrors();
            showLoading();

            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
            .then(response => {
                hideLoading();
                
                if (response.ok) {
                    return response.json().then(data => {
                        if (data.success) {
                            // Show success message and switch to login
                            showError('registerErrors', `
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> 
                                    Account created successfully! Please wait for administrator approval.
                                </div>
                            `);
                            
                            // Switch to login form after a delay
                            setTimeout(() => {
                                switchToLogin();
                                clearErrors();
                            }, 2000);
                        } else if (data.errors) {
                            // Handle validation errors
                            let errorHtml = '<div class="alert alert-danger"><ul class="mb-0">';
                            Object.values(data.errors).forEach(error => {
                                errorHtml += `<li>${error[0]}</li>`;
                            });
                            errorHtml += '</ul></div>';
                            showError('registerErrors', errorHtml);
                        } else {
                            showError('registerErrors', data.message || 'Registration failed. Please try again.');
                        }
                    });
                } else {
                    return response.json().then(data => {
                        if (data.errors) {
                            let errorHtml = '<div class="alert alert-danger"><ul class="mb-0">';
                            Object.values(data.errors).forEach(error => {
                                errorHtml += `<li>${error[0]}</li>`;
                            });
                            errorHtml += '</ul></div>';
                            showError('registerErrors', errorHtml);
                        } else {
                            showError('registerErrors', data.message || 'Registration failed. Please try again.');
                        }
                    }).catch(() => {
                        showError('registerErrors', 'Registration failed. Please try again.');
                    });
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showError('registerErrors', 'An error occurred. Please try again.');
            });
        });

        // DEBUG: Check page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded - DEBUG INFO:');
            const slider = document.getElementById('formSlider');
            const registerPage = document.querySelector('.register-page');
            const loginPage = document.querySelector('.login-page');
            
            console.log('Slider found:', !!slider);
            console.log('Register page found:', !!registerPage);
            console.log('Login page found:', !!loginPage);
            console.log('Slider classes:', slider ? slider.className : 'NOT FOUND');
            console.log('Register page classes:', registerPage ? registerPage.className : 'NOT FOUND');
        });

        // Auto-switch to register if there are register errors
        @if($errors->has('name') || $errors->has('email') || $errors->has('password') || $errors->has('role') || $errors->has('department_id'))
            document.addEventListener('DOMContentLoaded', function() {
                switchToRegister();
            });
        @endif

        // Add enhanced visual feedback and animations
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
                // Add subtle animation
                this.style.transform = 'translateY(-1px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
                this.style.transform = 'translateY(0)';
            });

            // Add typing animation
            input.addEventListener('input', function() {
                this.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);
            });
        });

        // Add hover effects to buttons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Add form validation animations
        function animateFormError(element) {
            element.style.animation = 'shake 0.5s ease-in-out';
            setTimeout(() => {
                element.style.animation = '';
            }, 500);
        }

        // Add shake animation for errors
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
