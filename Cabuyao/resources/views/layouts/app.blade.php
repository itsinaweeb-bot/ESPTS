<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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

    <!-- Custom CSS -->
    <style>
        html, body { height: 100%; margin: 0; padding: 0; }

        :root {
            /* Dark Red brand palette */
            --primary-blue: #B91C1C;          /* Primary dark red */
            --primary-blue-strong: #7F1D1D;   /* Darker hover/active */
            --accent-indigo: #B91C1C;         /* Accent aligned to red */
            --supporting-blue: #B91C1C;       /* Keep legacy var name for components */
            --supporting-blue-strong: #7F1D1D;
            --light-blue: #EAF3FF;            /* Pale blue for subtle hovers */
            --surface-bg: #F1F6FF;            /* Light blue background tint */
            --surface-card: #FFFFFF;
            --border-soft: #D9E6FF;           /* Blue-tinted border */
            --text-strong: #1F2430;
            --text-muted: #6B7280;
            --success-green: #16A34A;
            --danger-red: #B91C1C;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--surface-bg);
            color: var(--text-strong);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            letter-spacing: 0.2px;
        }

        h1, h2, h3, h4, h5, h6 { font-family: 'Open Sans', sans-serif; font-weight: 700; }
        .lead { color: #5b5b5b; }
        .subtitle .chip { margin-right: .25rem; }

        .navbar {
            background-color: var(--primary-blue);
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            flex-shrink: 0; /* Prevent navbar from shrinking */
        }

        .navbar-brand { color: white !important; font-family: 'Open Sans', sans-serif; font-weight: 700; font-size: 1.25rem; }

        .nav-link {
            color: rgba(255,255,255,.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--primary-gold) !important;
        }

        .container-fluid.flex-grow-1 {
            flex-grow: 1;
        }

        /* Employee Dashboard Card Borders */
        .employee-dashboard-card .card {
            border: 1px solid #000000 !important;
            border-radius: 8px;
        }

        /* Employee Dashboard Section Cards */
        .employee-section .card {
            border: 1px solid #000000 !important;
            border-radius: 8px;
            height: 100%;
        }

        /* Make employee section columns equal height */
        .employee-section {
            display: flex;
            flex-direction: column;
        }

        /* Welcome Card Border */
        .welcome-card .card {
            border: 1px solid #000000 !important;
            border-radius: 8px;
        }

        /* Recent Activities Card Border */
        .recent-activities-card {
            border: 1px solid #000000 !important;
            border-radius: 8px;
        }

        /* Training Show Page Cards */
        .training-overview-card .card {
            border: 1px solid #000000 !important;
            border-radius: 8px;
            overflow: hidden;
            height: 100%;
        }

        /* Make training overview columns equal height */
        .training-overview-card {
            display: flex;
            flex-direction: column;
        }

        /* Scrollable training modules */
        .training-modules-scroll {
            max-height: 460px;
            overflow-y: auto;
        }

        /* Vertical scrolling modules */
        .training-modules-horizontal {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 400px;
            overflow-y: auto;
            padding-right: 8px;
        }

        /* Vertical separator line */
        .training-separator {
            border-left: 2px solid #dee2e6;
            padding-left: 20px;
            margin-left: 20px;
            align-items: flex-start;
            min-height: 300px;
        }

        .module-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 12px;
            background: #f8f9fa;
            width: 100%;
            flex-shrink: 0;
        }

        .module-content {
            margin-bottom: 8px;
        }

        .module-actions {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        /* Redesigned module list items */
        .module-item { padding: 14px 16px; }
        .module-item + .module-item { border-top: 1px solid var(--border-soft); }
        .module-item:hover { background: #F8FBFF; }
        .module-icon .icon-circle { width: 36px; height: 36px; border-radius: 50%; background: #ECF4FF; color: var(--primary-blue); display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 0 1px var(--border-soft); }
        .module-meta { font-size: .875rem; }

        /* Fix list group edges in training cards */
        .training-overview-card .list-group-flush .list-group-item:first-child {
            border-top: none;
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }

        .training-overview-card .list-group-flush .list-group-item:last-child {
            border-bottom: none;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }

        .training-overview-card .list-group-flush .list-group-item {
            border-left: none;
            border-right: none;
        }

        .container-fluid.flex-grow-1 {
            display: flex;
            overflow: hidden; /* Prevent this container from causing page scroll */
        }

        .row.flex-grow-1 {
            flex-grow: 1;
            display: flex;
            flex-wrap: nowrap; /* Prevent wrapping columns */
            overflow: hidden; /* Prevent this row from causing page scroll */
        }

        .sidebar { background-color: var(--surface-card); box-shadow: none; border-right: 1px solid var(--border-soft); padding: 1.25rem 0; flex-shrink: 0; overflow-y: auto; min-height: 100%; height: 100%; transition: flex-basis .2s ease, max-width .2s ease; flex-basis: 240px; max-width: 240px; }

        .sidebar .nav-link { color: var(--text-strong) !important; padding: 0.6rem 1.0rem; display: flex; align-items: center; gap: 0.6rem; border-left: 3px solid transparent; border-radius: 8px; margin: 0 0.5rem; white-space: nowrap; font-weight: 500; }

        /* Sidebar collapsed label handling */
        .sidebar.collapsed { flex-basis: 72px; max-width: 72px; }
        .sidebar.collapsed .nav-link { justify-content: center; padding-left: .5rem; padding-right: .5rem; }
        .sidebar.collapsed .nav-link span.label { display: none; }
        .sidebar.collapsed .nav-link i { margin: 0; }

        /* Topbar toggle button */
        .sidebar-toggle {
            background: transparent;
            border: 0;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
        }
        .sidebar-toggle:hover { background: rgba(255,255,255,.1); }

        .sidebar .nav-link:hover { background-color: #EEF0FF; color: var(--primary-blue) !important; }

        .sidebar .nav-link.active { background-color: var(--primary-blue); color: white !important; }

        .main-content { padding: 1.25rem 1.5rem; flex: 1 1 auto; overflow-y: auto; min-height: 100%; height: 100%; }

        .card { background: var(--surface-card); border: 1px solid var(--border-soft); border-radius: 12px; box-shadow: none; }

        /* Metric cards: equal height and consistent layout */
        .metric-card { display: flex; }
        .metric-card .card-body { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .metric-card h6 { white-space: nowrap; }
        .metric-card h2 { margin: 0; }

        .btn { border-radius: 10px; }
        .btn-sm { border-radius: 8px; }
        .btn-primary { background-color: var(--primary-blue); border-color: var(--primary-blue); }

        .btn-primary:hover {
            background-color: var(--primary-blue-strong);
            border-color: var(--primary-blue-strong);
        }

        .btn-outline-primary { color: var(--primary-blue); border-color: var(--primary-blue); }

        .btn-outline-primary:hover {
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
        }
        
        /* Training Views Dropdown Styles */
        .training-dropdown .dropdown-toggle {
            border-radius: 0.5rem;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        .training-dropdown .dropdown-toggle:hover {
            background-color: var(--primary-blue);
            color: white;
            border-color: var(--primary-blue);
        }
        
        .training-dropdown .dropdown-menu {
            border-radius: 0.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
            margin-top: 0.5rem;
        }
        
        .training-dropdown .dropdown-item {
            padding: 0.75rem 1rem;
            transition: background-color 0.2s ease;
            border-radius: 0.25rem;
            margin: 0.125rem;
        }
        
        .training-dropdown .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        
        .training-dropdown .dropdown-item.active {
            background-color: var(--primary-blue);
            color: white;
        }
        
        .training-dropdown .dropdown-item i {
            width: 20px;
            text-align: center;
        }
        
        /* Sidebar Dropdown Styles */
        .sidebar .dropdown {
            position: relative;
        }
        
        .sidebar .dropdown .nav-link {
            border-left: 3px solid transparent;
            border-radius: 6px;
            margin: 0 0.5rem;
        }
        
        .sidebar .dropdown .nav-link:hover {
            background-color: var(--light-blue);
            color: var(--primary-blue) !important;
        }
        
        .sidebar .dropdown .nav-link.active {
            background-color: var(--primary-blue);
            color: white !important;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.2);
        }
        
        .sidebar .dropdown-menu {
            background-color: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-top: 0.25rem;
            padding: 0.5rem 0;
            min-width: 200px;
            z-index: 9999;
            position: absolute;
            left: 100%;
            top: 0;
            margin-left: 0.5rem;
            transform: translateY(-10px);
        }
        
        .sidebar .dropdown-item {
            color: var(--dark-gray);
            padding: 0.6rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            border-left: 3px solid transparent;
            border-radius: 6px;
            margin: 0 0.5rem;
            transition: all 0.2s ease;
        }
        
        .sidebar .dropdown-item:hover {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            border-left-color: var(--primary-blue);
        }
        
        .sidebar .dropdown-item.active {
            background-color: var(--primary-blue);
            color: white;
            border-left-color: white;
        }
        
        .sidebar .dropdown-item i {
            width: 16px;
            text-align: center;
        }

        /* Consistent spacing between adjacent buttons */
        .btn + .btn { margin-left: 0.5rem; }
        .card-header .btn + .btn { margin-left: 0.5rem; }
        .list-group-item .btn + .btn { margin-left: 0.5rem; }
        .table td .btn + .btn { margin-left: 0.5rem; }

        /* Fix tight Bootstrap .btn-group compaction by using gap */
        .btn-group, .btn-toolbar { gap: 0.5rem; }
        .btn-group > .btn { margin-left: 0 !important; }
        .btn-group > .btn + .btn { margin-left: 0 !important; }

        /* Professional action toolbar styling in card headers */
        .card-header { border-bottom: 1px solid var(--border-soft); background: transparent; }
        .card-header .btn-group .btn {
            background: #ffffff;
            color: var(--text-strong);
            border: 1px solid var(--border-soft);
            box-shadow: none;
            padding: 0.45rem 0.9rem;
            font-weight: 600;
        }
        .card-header .btn-group .btn i { margin-right: .45rem; opacity: .9; }
        .card-header .btn-group .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(0,0,0,.06);
            background: #fafafa;
        }
        .card-header .btn-group .btn:active { transform: translateY(0); box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .card-header .btn-group .btn.btn-danger {
            background: var(--danger-red);
            border-color: var(--danger-red);
            color: #fff;
            box-shadow: 0 6px 18px rgba(220,53,69,.25);
        }
        .card-header .btn-group .btn.btn-danger:hover { filter: brightness(.95); }

        .progress { height: 8px; border-radius: 6px; }

        .progress-bar {
            background-color: var(--primary-blue);
        }

        .alert { border-radius: 12px; border: 1px solid var(--border-soft); box-shadow: none; }

        /* Button palette - professional, consistent hues */
        .btn-secondary { background-color: #64748B; border-color: #64748B; color: #fff; }
        .btn-secondary:hover { background-color: #556375; border-color: #556375; }
        .btn-warning { background-color: #F59E0B; border-color: #F59E0B; color: #1F2430; }
        .btn-warning:hover { background-color: #D97706; border-color: #D97706; color: #1F2430; }
        .btn-success { background-color: #16A34A; border-color: #16A34A; }
        .btn-success:hover { background-color: #15803D; border-color: #15803D; }
        .btn-info { background-color: #0EA5E9; border-color: #0EA5E9; }
        .btn-info:hover { background-color: #0284C7; border-color: #0284C7; }
        .btn-danger { background-color: #DC2626; border-color: #DC2626; }
        .btn-danger:hover { background-color: #B91C1C; border-color: #B91C1C; }

        .btn-outline-secondary { color: #64748B; border-color: #CBD5E1; }
        .btn-outline-secondary:hover { background-color: #EEF2F7; color: #1F2430; border-color: #CBD5E1; }
        .btn-outline-info { color: #0EA5E9; border-color: #0EA5E9; }
        .btn-outline-info:hover { background-color: #0EA5E9; color: #fff; }
        .btn-outline-warning { color: #F59E0B; border-color: #F59E0B; }
        .btn-outline-warning:hover { background-color: #F59E0B; color: #1F2430; }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .breadcrumb { background-color: transparent; padding: 0; margin-bottom: 1.25rem; }

        .breadcrumb-item a {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .breadcrumb-item.active {
            color: var(--dark-gray);
        }

        .user-dropdown .dropdown-toggle {
            color: white !important;
        }

        .user-dropdown .dropdown-menu { border: none; box-shadow: 0 10px 30px rgba(0,0,0,.08); border-radius: 12px; overflow: hidden; }

        .user-dropdown .dropdown-item {
            padding: 0.5rem 1.5rem;
        }

        .user-dropdown .dropdown-item:hover {
            background-color: var(--light-blue);
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            /* Sidebar mobile behavior */
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                height: 100vh;
                width: 280px;
                z-index: 1050;
                transition: left 0.3s ease;
                min-height: auto;
                box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            }
            
            .sidebar.show {
                left: 0;
            }
            
            /* Overlay for mobile sidebar */
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 1040;
                display: none;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            /* Main content adjustments */
            .main-content {
                padding: 0.75rem;
                width: 100%;
            }
            
            /* Container adjustments */
            .container-fluid.flex-grow-1 {
                padding: 0;
            }
            
            .row.flex-grow-1 {
                margin: 0;
                flex-wrap: wrap;
            }
            
            /* Navbar adjustments */
            .navbar-brand { font-size: .95rem; }
            .navbar-brand img { height: 24px; width: 24px; }
            .brand-title { max-width: 55vw; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: inline-block; vertical-align: middle; }
            .navbar { padding: .6rem 0; }
            .sidebar-toggle { width: 40px; height: 40px; line-height: 40px; }
            /* Hide second hamburger (Bootstrap navbar toggler) on mobile */
            .navbar-toggler { display: none; }
            .mobile-user-toggle { width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center; color: #fff !important; padding: 0; border-radius: 8px; vertical-align: middle; line-height: 40px; position: relative; top: 0; }
            .mobile-user-toggle::after { display: none; }
            .mobile-user-toggle i, .sidebar-toggle i { font-size: 1.25rem; line-height: 1; }
            .mobile-user-toggle:hover { background: rgba(255,255,255,.1); }
            
            /* Card adjustments */
            .card {
                margin-bottom: 1rem;
            }
            
            .card-body { padding: .75rem; }
            
            /* Metric cards mobile layout - compact row */
            .metric-card { margin-bottom: .75rem; border-width: 1px !important; }
            .metric-card .card-body .d-flex {
                flex-direction: row;
                align-items: center !important;
                gap: .5rem;
            }
            .metric-card .card-body .d-flex > div:last-child { margin-left: auto !important; align-self: center; }

            /* Metric card typography + icon sizing */
            .metric-card h2 { font-size: 1.2rem; }
            .metric-card h6 { font-size: .8rem; }
            .metric-card i.fa-2x { font-size: 1.2rem; }
            .metric-card .card-body .d-flex > div.rounded { padding: .35rem .45rem !important; }
            .welcome-card .card-title { font-size: 1.25rem; }
            
            /* Quick actions mobile layout */
            .quick-actions-card .row .col-md-4 {
                margin-bottom: 0.5rem;
            }
            .quick-actions-card .btn { padding: .45rem .6rem; font-size: .9rem; }
            
            /* Activity items mobile layout - keep row with fixed icon column */
            .activity-item { flex-direction: row; align-items: center !important; gap: .5rem; }
            .activity-icon { width: 16px; display: flex; align-items: center; justify-content: center; margin-right: .75rem !important; margin-bottom: 0; }
            .activity-icon i { font-size: .6rem; line-height: 1; }
            
            /* Training modules mobile */
            .training-modules-scroll {
                max-height: 300px;
            }
            
            /* Employee dashboard mobile */
            .employee-dashboard-card {
                margin-bottom: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            /* Extra small devices */
            .main-content {
                padding: 0.5rem;
            }
            
            .card-body {
                padding: 0.75rem;
            }
            
            .btn {
                font-size: 0.875rem;
                padding: 0.5rem 0.75rem;
            }
            
            .btn-sm {
                font-size: 0.75rem;
                padding: 0.375rem 0.5rem;
            }

            /* Extra small metric card tuning */
            .metric-card h2 { font-size: 1.1rem; }
            .metric-card i.fa-2x { font-size: 1.1rem; }
            .metric-card .card-body { padding: .6rem; }
            .welcome-card .card-title { font-size: 1.1rem; }
            
            /* Table responsive improvements */
            .table-responsive {
                font-size: 0.875rem;
            }
            
            /* Modal adjustments */
            .modal-dialog {
                margin: 0.5rem;
            }
            
            /* Form adjustments */
            .form-control {
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid px-4">
            <div class="d-flex align-items-center gap-2">
                @auth
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                @endauth
            <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
                <img src="{{ asset('images/cabuyao.png') }}" alt="Cabuyao City Logo" height="40" class="me-2">
                <span class="brand-title">Training Management System</span>
            </a>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            @auth
            <!-- Mobile user dropdown (top-right) -->
            <div class="ms-auto d-lg-none d-flex align-items-center">
                <div class="dropdown user-dropdown">
                    <a class="nav-link dropdown-toggle mobile-user-toggle" href="#" id="mobileUserDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="mobileUserDropdown">
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            @endauth

            <div class="collapse navbar-collapse d-none d-lg-block" id="navbarSupportedContent">
                <ul class="navbar-nav ms-auto">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('auth') }}">Login / Register</a>
                        </li>
                    @else
                        <li class="nav-item dropdown user-dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                               data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle me-1"></i>
                                {{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="{{ route('profile.show') }}">
                                    <i class="fas fa-user me-2"></i>Profile
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">
                                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="container-fluid flex-grow-1">
        <div class="row flex-grow-1">
            @auth
            <div class="col-md-3 col-lg-2 sidebar" id="appSidebar">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="fas fa-tachometer-alt"></i>
                            <span class="label">Dashboard</span>
                        </a>
                    </li>
                    
                    @if(auth()->user()->isEmployee())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('trainings.index') ? 'active' : '' }}" href="{{ route('trainings.index') }}">
                            <i class="fas fa-graduation-cap"></i>
                            <span class="label">Trainings</span>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->isHrHead())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('trainings.index') ? 'active' : '' }}" href="{{ route('trainings.index') }}">
                            <i class="fas fa-graduation-cap"></i>
                            <span class="label">Trainings</span>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->isHrCoordinator())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('trainings.assigned-trainings') ? 'active' : '' }}" href="{{ route('trainings.assigned-trainings') }}">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span class="label">Trainings to Facilitate</span>
                        </a>
                    </li>
                    @endif
                    
                    @if(auth()->user()->isHrAdmin())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('trainings.index') ? 'active' : '' }}" href="{{ route('trainings.index') }}">
                            <i class="fas fa-graduation-cap"></i>
                            <span class="label">Trainings</span>
                        </a>
                    </li>
                    @endif
                    
                    @if(auth()->user()->isHrAdmin())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}" href="{{ route('departments.index') }}">
                            <i class="fas fa-building"></i>
                            <span class="label">Departments</span>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('departments.my') ? 'active' : '' }}" href="{{ route('departments.my') }}">
                            <i class="fas fa-building"></i>
                            <span class="label">Departments</span>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            <i class="fas fa-users"></i>
                            <span class="label">Users</span>
                        </a>
                    </li>
                    @endif
                </ul>
                @if (View::hasSection('sidebar_bottom'))
                <hr class="my-3">
                <div class="px-3">
                    @yield('sidebar_bottom')
                </div>
                @endif
            </div>
            @endauth

            <div class="{{ auth()->check() ? 'col-md-9 col-lg-10' : 'col-12' }} main-content">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @auth
                    @if(auth()->user()->unreadNotifications->count() > 0)
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="fas fa-bell me-2"></i>
                            You have {{ auth()->user()->unreadNotifications->count() }} new notification(s).
                            <a href="{{ route('notifications.index') }}" class="alert-link">View all notifications</a>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                @endauth

                @yield('content')
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        (function() {
            const sidebar = document.getElementById('appSidebar');
            const toggle = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('sidebarOverlay');
            if (!sidebar || !toggle) return;

            const key = 'sidebarCollapsed';
            const collapsed = localStorage.getItem(key) === '1';
            
            // Check if mobile
            const isMobile = window.innerWidth <= 768;
            
            if (collapsed && !isMobile) {
                sidebar.classList.add('collapsed');
            }

            function toggleSidebar() {
                if (isMobile) {
                    // Mobile behavior: show/hide with overlay
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                } else {
                    // Desktop behavior: collapse/expand
                    sidebar.classList.toggle('collapsed');
                    const isCollapsed = sidebar.classList.contains('collapsed');
                    try { localStorage.setItem(key, isCollapsed ? '1' : '0'); } catch(e) {}
                }
            }

            function closeMobileSidebar() {
                if (isMobile) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                }
            }

            toggle.addEventListener('click', toggleSidebar);
            
            // Close mobile sidebar when clicking overlay
            if (overlay) {
                overlay.addEventListener('click', closeMobileSidebar);
            }
            
            // Close mobile sidebar when clicking outside
            document.addEventListener('click', function(e) {
                if (isMobile && sidebar.classList.contains('show')) {
                    if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                        closeMobileSidebar();
                    }
                }
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                const newIsMobile = window.innerWidth <= 768;
                if (newIsMobile !== isMobile) {
                    // Reset sidebar state when switching between mobile/desktop
                    sidebar.classList.remove('show', 'collapsed');
                    if (overlay) overlay.classList.remove('show');
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html> 