@extends('dashboardLayouts.main')
@section('title', 'Admin Dashboard')

@section('breadcrumbTitle', 'Dashboard Overview')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Operational Hub</li>
@endsection

@section('content')
<style>
    /* Premium Colorful Design System */
    :root {
        --dash-purple: #8b5cf6;
        --dash-blue: #3b82f6;
        --dash-emerald: #10b981;
        --dash-rose: #f43f5e;
        --dash-amber: #f59e0b;
        --dash-cyan: #06b6d4;
    }

    /* Circular Progress Bar */
    .radial-progress {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: conic-gradient(var(--dash-emerald) calc(var(--progress-percent) * 1%), #e2e8f0 0);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .radial-progress-inner {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        font-weight: 750;
        color: #1e293b;
    }

    /* High-contrast readable badges */
    .badge.bg-success-subtle {
        background-color: rgba(16, 185, 129, 0.12) !important;
        color: #065f46 !important;
        border: 1px solid rgba(16, 185, 129, 0.3) !important;
    }

    .badge.bg-danger-subtle {
        background-color: rgba(244, 63, 94, 0.12) !important;
        color: #991b1b !important;
        border: 1px solid rgba(244, 63, 94, 0.3) !important;
    }

    .badge.bg-warning-subtle {
        background-color: rgba(245, 158, 11, 0.12) !important;
        color: #92400e !important;
        border: 1px solid rgba(245, 158, 11, 0.3) !important;
    }

    .p-wrapper {
        padding: 2px 0px;
    }

    /* Keep dashboard sections and widgets compact at every screen size. */
    .p-wrapper .row {
        --bs-gutter-x: 1rem;
        --bs-gutter-y: 0.75rem;
    }

    .p-wrapper .card,
    .p-wrapper .info-card {
        border-radius: 16px;
    }

    .p-wrapper .card-body {
        padding: 1rem !important;
    }

    .p-wrapper .card-header {
        padding: 0.75rem 1rem !important;
    }

    .p-wrapper .p-4 {
        padding: 1rem !important;
    }

    .p-wrapper .p-3 {
        padding: 0.75rem !important;
    }

    /* Vibrant Gradient Cards */
    .vibrant-card {
        border: none;
        border-radius: 18px;
        color: white;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
        position: relative;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        min-height: 150px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .vibrant-card:hover {
        transform: translateY(-10px) scale(1.02);
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.2);
    }

    .vibrant-card::before {
        content: '';
        position: absolute;
        width: 150px;
        height: 150px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        top: -50px;
        right: -50px;
        transition: all 0.4s;
    }

    .vibrant-card:hover::before {
        transform: scale(1.5);
        background: rgba(255, 255, 255, 0.15);
    }

    .card-company {
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
    }

    .card-site {
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
    }

    .card-nfc {
        background: linear-gradient(135deg, #0284c7 0%, #06b6d4 100%);
    }

    .card-employee {
        background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
    }

    .stat-icon {
        font-size: 3rem;
        position: absolute;
        bottom: 10px;
        right: 15px;
        opacity: 0.2;
        transition: all 0.4s;
        transform: rotate(-15deg);
    }

    .vibrant-card:hover .stat-icon {
        transform: rotate(0deg) scale(1.2);
        opacity: 0.4;
    }

    .stat-value {
        font-size: 3rem;
        font-weight: 800;
        margin: 0;
        line-height: 1;
    }

    .stat-label {
        font-size: 1.1rem;
        font-weight: 600;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Welcome Hero section */
    .hero-section {
        background: linear-gradient(135deg, #0b0f19 0%, #1e1b4b 50%, #0b0f19 100%);
        border-radius: 20px;
        padding: 16px 22px;
        color: white;
        margin-bottom: 12px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 20px 40px -15px rgba(11, 15, 25, 0.6);
        position: relative;
        overflow: hidden;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: -80px;
        right: -80px;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(139, 92, 246, 0.3) 0%, rgba(59, 130, 246, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .hero-section::after {
        content: '';
        position: absolute;
        bottom: -80px;
        left: 25%;
        width: 280px;
        height: 280px;
        background: radial-gradient(circle, rgba(59, 130, 246, 0.2) 0%, rgba(139, 92, 246, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    /* Floating Logo Animation & White Glass Circle Container */
    .hero-logo-container {
        width: 84px;
        height: 84px;
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3), inset 0 0 15px rgba(255, 255, 255, 0.2);
        padding: 7px;
        animation: floatLogo 5s ease-in-out infinite;
        flex-shrink: 0;
    }

    .hero-logo-img {
        max-height: 62px;
        max-width: 62px;
        object-fit: contain;
        filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.4));
    }

    @keyframes floatLogo {
        0% {
            transform: translateY(0px) rotate(0deg);
        }

        50% {
            transform: translateY(-6px) rotate(1.5deg);
        }

        100% {
            transform: translateY(0px) rotate(0deg);
        }
    }

    .hero-title {
        font-size: 1.75rem;
        font-weight: 850;
        letter-spacing: -1px;
        background: linear-gradient(to right, #fff, #cbd5e1);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.2rem;
    }

    .action-btn {
        padding: 6px 14px;
        border-radius: 9px;
        font-weight: 700;
        font-size: 0.8rem;
        transition: all 0.3s;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-create-company {
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
        color: white;
    }

    .btn-create-company:hover {
        background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
        color: white;
        transform: translateY(-1px);
    }

    .btn-create-nfc {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .btn-create-nfc:hover {
        background: white;
        color: #0f172a;
        transform: translateY(-1px);
    }

    /* Info Cards */
    .info-card {
        background: white;
        border-radius: 18px;
        border: 1px solid #f1f5f9;
        transition: all 0.3s;
    }

    .info-card:hover {
        border-color: var(--dash-purple);
        box-shadow: 0 10px 30px -10px rgba(139, 92, 246, 0.1);
    }

    .icon-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }

    /* Compact table rows + notifications (dashboard only) */
    .p-wrapper .table > :not(caption) > * > * {
        padding: 0.35rem 0.75rem !important;
        vertical-align: middle;
        line-height: 1.25;
    }
    .p-wrapper .table thead th { padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; }
    .p-wrapper .table .badge { padding-top: 0.2rem !important; padding-bottom: 0.2rem !important; }
    .radial-progress { width: 34px; height: 34px; }
    .radial-progress-inner { width: 26px; height: 26px; font-size: 0.6rem; }
    .p-wrapper #notificationList { max-height: 190px !important; overflow-y: auto !important; }
    .p-wrapper .notif-card, .p-wrapper .notif-card .card-body { overflow: hidden; height: auto !important; }
    #notificationList > li { margin: 0; }
    #notificationList #notif-empty { padding: 0.5rem 0 !important; }
    .p-wrapper .notif-card .card-header { padding-top: 0.6rem !important; padding-bottom: 0.4rem !important; }
    .p-wrapper .notif-card .card-body { padding: 0.25rem 0 0.4rem !important; }
</style>

<div class="p-wrapper container-fluid" style="max-width: 100%;">
    <!-- Hero Section -->
    <!-- <div class="hero-section animate__animated animate__fadeIn">
        <div class="row align-items-center">
            <div class="col-xl-7 col-lg-6">
                <span class="badge bg-soft-info text-info rounded-pill px-2 py-1 mb-2 fw-bold" style="font-size: 0.7rem;">ELITE GUARD OS</span>
                <h1 class="hero-title">Elite <span style="background: linear-gradient(to right, #a78bfa, #60a5fa); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Security</span> Dashboard</h1>
                <p class="text-white-50 small mb-3 mt-1">Manage your global security network, patrol sites, and NFC infrastructure with real-time precision.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('companies.create') }}" class="action-btn btn-create-company shadow">
                        <i data-feather="plus-circle" style="width: 16px; height: 16px;"></i> Add New Company
                    </a>
                    <a href="{{ route('nfc.create') }}" class="action-btn btn-create-nfc">
                        <i data-feather="rss" style="width: 16px; height: 16px;"></i> Generate NFC Tag
                    </a>
                </div>
            </div>
            <div class="col-xl-5 col-lg-6 text-end d-none d-lg-block">
                <div class="d-flex align-items-center justify-content-end gap-3 position-relative" style="z-index: 2;">
                    
                    <div class="d-flex flex-column gap-2 text-start">
                        <div class="p-2 px-3 rounded-4 d-flex align-items-center gap-3" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.12); backdrop-filter: blur(12px);">
                            <div class="p-2 rounded-circle bg-primary bg-opacity-20 text-info d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                <i data-feather="map-pin" style="width: 16px; height: 16px;"></i>
                            </div>
                            <div>
                                <div class="text-white-50 text-uppercase fw-bold" style="font-size: 0.62rem; letter-spacing: 0.5px;">Tactical Sites</div>
                                <div class="fw-bold text-white small mb-0">{{ $siteCount }} Managed</div>
                            </div>
                        </div>

                        <div class="p-2 px-3 rounded-4 d-flex align-items-center gap-3" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.12); backdrop-filter: blur(12px);">
                            <div class="p-2 rounded-circle bg-success bg-opacity-20 text-success d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                <i data-feather="rss" style="width: 16px; height: 16px;"></i>
                            </div>
                            <div>
                                <div class="text-white-50 text-uppercase fw-bold" style="font-size: 0.62rem; letter-spacing: 0.5px;">NFC Checkpoints</div>
                                <div class="fw-bold text-white small mb-0">{{ $nfcCount }} Deployed</div>
                            </div>
                        </div>
                    </div>

                    <div class="hero-logo-container">
                        <img src="{{ asset('logo.png') }}" alt="Elite Guard Logo" class="hero-logo-img img-fluid">
                    </div>
                </div>
            </div>
        </div>
    </div> -->

    <!-- Stats Grid -->
    <!-- <div class="row g-4 mt-2">
        <div class="col-xl-3 col-md-6">
            <a href="{{ route('companies.index') }}" class="text-decoration-none">
                <div class="vibrant-card card-company p-4">
                    <div class="stat-label">Total Organizations</div>
                    <div class="stat-value">{{ $companyCount }}</div>
                    <div class="stat-icon"><i data-feather="briefcase"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        Manage Companies <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('sites.index') }}" class="text-decoration-none">
                <div class="vibrant-card card-site p-4">
                    <div class="stat-label">Tactical Print Sites</div>
                    <div class="stat-value">{{ $siteCount }}</div>
                    <div class="stat-icon"><i data-feather="map-pin"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        View Patrol Sites <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('nfc.index') }}" class="text-decoration-none">
                <div class="vibrant-card card-nfc p-4">
                    <div class="stat-label">NFC Device Tags</div>
                    <div class="stat-value">{{ $nfcCount }}</div>
                    <div class="stat-icon"><i data-feather="rss"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        Manage Checkpoints <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('employees.index') }}" class="text-decoration-none">
                <div class="vibrant-card card-employee p-4">
                    <div class="stat-label">Team Employees</div>
                    <div class="stat-value">{{ $employeeCount }}</div>
                    <div class="stat-icon"><i data-feather="users"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        Directory <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>
    </div> -->

    <!-- Notifications (realtime) -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card notif-card shadow-sm border-0 rounded-4">
                <div class="card-header bg-transparent border-0 pt-2 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="bell" class="text-warning me-2"></i> Notifications
                        <span id="notif-header-count" class="badge bg-danger rounded-pill ms-2" style="font-size:0.7rem;display:none;">0</span>
                        <span id="notif-badge" class="d-none"></span>
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-soft-success text-success rounded-pill px-3 py-1 fw-bold align-items-center gap-1 d-flex" style="font-size: 0.75rem;">
                            <span class="spinner-grow spinner-grow-sm text-success" role="status" aria-hidden="true"></span> Realtime
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="notif-mark-all-read">Mark all read</button>
                        <a href="{{ route('notifications.all') }}" class="btn btn-sm btn-primary rounded-pill px-3">View all</a>
                    </div>
                </div>
                <div class="card-body px-0 pb-1">
                    <ul class="list-unstyled mb-0" id="notificationList">
                        <li class="text-center text-muted py-2" id="notif-empty" style="font-size:0.9rem;">
                            <i class="mdi mdi-check-circle me-1 text-success"></i> All caught up!
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-time Activity Logs Section -->
    <div class="row g-4 mt-2">
        <!-- Live Attendance Tracker Card -->
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="activity" class="text-primary me-2"></i> Live Shift Attendance
                    </h5>
                    <span class="badge bg-soft-success text-success rounded-pill px-3 py-1 fw-bold align-items-center gap-1 d-flex" style="font-size: 0.75rem;">
                        <span class="spinner-grow spinner-grow-sm text-success" role="status" aria-hidden="true"></span> Realtime
                    </span>
                </div>
                <div class="card-body px-4 pb-4">
                    <div id="attendance-toast" class="alert alert-success py-2 px-3 mb-3 small d-none align-items-center justify-content-between rounded-3 border-0 shadow-sm" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <span><i data-feather="check-circle" class="me-1" style="width: 14px; height: 14px;"></i> Attendance fetched successfully</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="live-attendance-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Guard</th>
                                    <th>Site</th>
                                    <th>Action</th>
                                    <th>Time</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-2">Loading active sessions...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Tours Tracker Card -->
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="navigation" class="text-info me-2"></i> Recent Site Tour Scans
                    </h5>
                    <span class="badge bg-soft-success text-success rounded-pill px-3 py-1 fw-bold align-items-center gap-1 d-flex" style="font-size: 0.75rem;">
                        <span class="spinner-grow spinner-grow-sm text-success" role="status" aria-hidden="true"></span> Realtime
                    </span>
                </div>
                <div class="card-body px-4 pb-4">
                    <div id="tours-toast" class="alert alert-success py-2 px-3 mb-3 small d-none align-items-center justify-content-between rounded-3 border-0 shadow-sm" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <span><i data-feather="check-circle" class="me-1" style="width: 14px; height: 14px;"></i> Tours fetched successfully</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="live-tours-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Tour Name</th>
                                    <th>Site</th>
                                    <th>Guard</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-2">Loading tour logs...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Daily Shift Tours + Runsheets Side by Side -->
    <!-- ============================================================ -->
    <div class="row g-4 mt-2">
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="map-pin" class="text-primary me-2"></i> Daily Shift Site Tours
                    </h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <!-- Date navigation for shift tours -->
                        <div class="d-flex align-items-center gap-1 rounded-pill border px-2 py-1" style="background:#f8f9fa;">
                            <button type="button" id="shift-tours-prev-btn" class="btn btn-sm btn-link p-0 text-dark" title="Previous Day">
                                <i data-feather="chevron-left" style="width:16px;height:16px;"></i>
                            </button>
                            <span id="shift-tours-date-display" class="small fw-semibold text-dark px-2" style="min-width:100px;text-align:center;">—</span>
                            <button type="button" id="shift-tours-next-btn" class="btn btn-sm btn-link p-0 text-dark" title="Next Day">
                                <i data-feather="chevron-right" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 fw-bold d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                            <span class="spinner-grow spinner-grow-sm text-primary" role="status" aria-hidden="true"></span>
                            Live
                        </span>
                    </div>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="daily-shift-tours-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Shift</th>
                                    <th>Site</th>
                                    <th>Guard</th>
                                    <th>Hours</th>
                                    <th class="text-center">Tour Progress</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-2">Loading shifts...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Shift Runsheets Column -->
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="list" class="text-cyan me-2" style="color:#0dcaf0;"></i> Daily Shift Runsheets
                    </h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-1 rounded-pill border px-2 py-1" style="background:#f8f9fa;">
                            <button type="button" id="runsheet-prev-btn" class="btn btn-sm btn-link p-0 text-dark" title="Previous Day">
                                <i data-feather="chevron-left" style="width:16px;height:16px;"></i>
                            </button>
                            <span id="runsheet-date-display" class="small fw-semibold text-dark px-2" style="min-width:100px;text-align:center;">—</span>
                            <button type="button" id="runsheet-next-btn" class="btn btn-sm btn-link p-0 text-dark" title="Next Day">
                                <i data-feather="chevron-right" style="width:16px;height:16px;"></i>
                            </button>
                        </div>
                        <span class="badge rounded-pill px-3 py-1 fw-bold d-flex align-items-center gap-1" style="font-size:0.75rem;background:rgba(13,202,240,0.12);color:#0dcaf0;">
                            <span class="spinner-grow spinner-grow-sm" role="status" style="color:#0dcaf0;"></span>
                            Live
                        </span>
                    </div>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="daily-shift-runsheets-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Shift</th>
                                    <th>Site</th>
                                    <th>Guard</th>
                                    <th>Hours</th>
                                    <th class="text-center">Progress</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-2">Loading shifts...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    {{-- HIDDEN: Shift Patrol & Tour Progress Overview Section
<!-- Shift Patrol & Tour Progress Overview Section (col-12) -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
                        <div>
                            <span class="badge rounded-pill px-3 py-1 fw-bold mb-2" style="font-size: 0.75rem; background: rgba(59, 130, 246, 0.2); color: #60a5fa;">SHIFT METRICS OVERVIEW</span>
                            <h4 class="fw-bold text-white mb-0 d-flex align-items-center gap-2">
                                <i data-feather="shield" class="text-primary"></i> Active Shift Tour & Patrol Progress
                            </h4>
                        </div>

                        <!-- AJAX Date Navigation Controls -->
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-1 p-1 rounded-pill" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); backdrop-filter: blur(10px);">
                                <button type="button" class="btn btn-sm btn-icon btn-outline-light rounded-circle border-0 text-white p-1" id="prev-date-btn" title="Previous Week" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                    <i data-feather="chevron-left" style="width: 18px; height: 18px;"></i>
                                </button>

                                <div class="d-flex align-items-center px-2 position-relative">
                                    <i data-feather="calendar" class="text-info me-2" style="width: 16px; height: 16px;"></i>
                                    <span id="metrics-date-display" class="fw-bold text-white small" style="min-width: 180px; text-align: center; cursor: pointer;">This Week</span>
                                    <input type="date" id="metrics-date-picker" class="position-absolute top-0 start-0 w-100 h-100 opacity-0" style="cursor: pointer;">
                                </div>

                                <button type="button" class="btn btn-sm btn-icon btn-outline-light rounded-circle border-0 text-white p-1" id="next-date-btn" title="Next Week" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                                    <i data-feather="chevron-right" style="width: 18px; height: 18px;"></i>
                                </button>
                            </div>

                            <button type="button" class="btn btn-sm btn-info rounded-pill px-3 py-1 fw-bold small text-dark d-none shadow-sm" id="today-date-btn" style="font-size: 0.75rem;">
                                <i data-feather="rotate-ccw" style="width: 12px; height: 12px;" class="me-1"></i> Back to Today
                            </button>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Weekly Site Tours Summary -->
                        <div class="col-lg-6 col-12">
                            <div class="p-4 rounded-4" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px);">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="p-3 rounded-circle" style="background: rgba(139, 92, 246, 0.25); color: #c084fc;">
                                            <i data-feather="compass" style="width: 28px; height: 28px;"></i>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold text-white mb-1">Weekly Site Tours</h5>
                                            <p class="text-white-50 small mb-0">Tours scheduled and scanned this week</p>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="h3 fw-bold mb-0 text-white" id="site-tours-count-display">0 / 0</div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between text-white-50 small">
                                    <span>Total Scanned Tours: <strong class="text-white" id="site-tours-scanned-txt">0</strong></span>
                                    <span>Total Site Tours: <strong class="text-white" id="site-tours-total-txt">0</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Weekly Runsheet Tours Summary -->
                        <div class="col-lg-6 col-12">
                            <div class="p-4 rounded-4 h-100" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px);">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="p-3 rounded-circle" style="background: rgba(59, 130, 246, 0.25); color: #60a5fa;">
                                            <i data-feather="map" style="width: 28px; height: 28px;"></i>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold text-white mb-1">Weekly Runsheet Tours</h5>
                                            <p class="text-white-50 small mb-0">Runsheet tours scheduled and scanned this week</p>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="h3 fw-bold mb-0 text-white" id="runsheets-count-display">0 / 0</div>
                                        <span class="badge rounded-pill px-2 py-1 mt-1 small" style="background: rgba(96, 165, 250, 0.2); color: #bfdbfe;" id="runsheets-percent-badge">0% Scanned</span>
                                    </div>
                                </div>
                                <div class="progress rounded-pill mb-2" style="height: 10px; background: rgba(255, 255, 255, 0.1);">
                                    <div id="runsheets-progress-bar" class="progress-bar rounded-pill" style="width: 0%; background: linear-gradient(90deg, #3b82f6, #38bdf8);" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="d-flex justify-content-between text-white-50 small">
                                    <span>Total Scanned Tours: <strong class="text-white" id="runsheets-scanned-txt">0</strong></span>
                                    <span>Total Runsheet Tours: <strong class="text-white" id="runsheets-total-txt">0</strong></span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    --}}

    <!-- Recent Reports & Forms Section -->
    <div class="row g-4 mt-2">
        <!-- Recent Security Reports Card -->
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="file-text" class="text-primary me-2"></i> Recent Security Reports
                    </h5>
                    <a href="{{ route('reports.all') }}" class="btn btn-sm btn-light-primary rounded-pill px-3 py-1 fw-bold align-items-center gap-1 d-flex" style="font-size: 0.75rem;">
                        View All <i data-feather="arrow-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="live-reports-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Report Type</th>
                                    <th>Guard</th>
                                    <th>Site</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-2">Loading recent reports...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Forms Card -->
        <div class="col-xl-6 col-12">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold text-dark mb-0">
                        <i data-feather="clipboard" class="text-warning me-2"></i> Recent Forms Submitted
                    </h5>
                    <a href="{{ route('reports.all') }}" class="btn btn-sm btn-light-warning rounded-pill px-3 py-1 fw-bold align-items-center gap-1 d-flex" style="font-size: 0.75rem;">
                        View All <i data-feather="arrow-right" style="width: 14px; height: 14px;"></i>
                    </a>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="live-forms-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Form Type</th>
                                    <th>Guard</th>
                                    <th>Site</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-2">Loading recent forms...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Section -->
    <!-- <div class="row g-4 mt-2">
        <div class="col-12">
            <a href="{{ route('attendance.index') }}" class="text-decoration-none">
                <div class="vibrant-card p-4" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); min-height: 120px;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label text-white">Live Operations</div>
                            <h2 class="fw-bold text-white mb-1">Shift Attendance</h2>
                            <p class="text-white-50 mb-0">Monitor real-time clock-in/out activity across all sites.</p>
                        </div>
                        <div class="text-center">
                            <div class="stat-value text-white">{{ $todayAttendanceCount }}</div>
                            <div class="small fw-bold text-white opacity-75">TODAY</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div> -->

    <!-- Open Shift Management Section -->
    <!-- <div class="row g-4 mt-2">
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('open-shifts.claims') }}" class="text-decoration-none">
                <div class="vibrant-card p-4" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <div class="stat-label">Pending Claims</div>
                    <div class="stat-value">{{ $pendingOpenShiftClaimsCount }}</div>
                    <div class="stat-icon"><i data-feather="bell"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        Review Claim Requests <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-4 col-md-6">
            <a href="{{ route('open-shifts.index') }}" class="text-decoration-none">
                <div class="vibrant-card p-4" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                    <div class="stat-label">Active Open Shifts</div>
                    <div class="stat-value">{{ \App\Models\OpenShift::where('status', 'open')->count() }}</div>
                    <div class="stat-icon"><i data-feather="layers"></i></div>
                    <div class="mt-3 fs-6 d-flex align-items-center gap-1 opacity-75">
                        Manage Open Shifts <i data-feather="arrow-right" style="width: 16px;"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-4 col-md-12">
            <a href="{{ route('open-shifts.create') }}" class="text-decoration-none">
                <div class="vibrant-card p-4" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); min-height: 100px;">
                    <div class="d-flex align-items-center justify-content-between h-100">
                        <div>
                            <div class="stat-label mb-1">Quick Action</div>
                            <h3 class="fw-bold text-white mb-0">Post New Shift</h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-circle">
                            <i data-feather="plus-circle" style="width: 40px; height: 40px;"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div> -->

    <!-- Availability Section -->
    <!-- <div class="row g-4 mt-2">
        <div class="col-12">
            <a href="{{ route('availabilities.index') }}" class="text-decoration-none">
                <div class="vibrant-card p-4" style="background: linear-gradient(135deg, #0f172a 0%, #334155 100%); min-height: 120px;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-label text-info">Resource Planning</div>
                            <h2 class="fw-bold text-white mb-1">Employee Availability</h2>
                            <p class="text-white-50 mb-0">Review {{ $pendingAvailCount }} pending availability submissions from your team.</p>
                        </div>
                        <div class="text-center">
                            <div class="stat-value text-info">{{ $pendingAvailCount }}</div>
                            <div class="small fw-bold text-info opacity-75">PENDING</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div> -->

    <div class="row g-3 mt-3 mb-4">
        <div class="col-lg-12">
            <div class="info-card p-4 h-100 shadow-sm" style="background: linear-gradient(to bottom right, #ffffff, #f8fafc);">
                <h5 class="fw-bold text-dark d-flex align-items-center gap-2 mb-3">
                    <i data-feather="activity" class="text-success" style="width: 20px; height: 20px;"></i>
                    System Health
                </h5>
                <div class="row g-3 mt-1">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">COMPANIES</div>
                            <div class="h5 fw-bold text-primary mb-0">{{ $companyCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">SITES</div>
                            <div class="h5 fw-bold text-success mb-0">{{ $siteCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">CHECKPOINTS</div>
                            <div class="h5 fw-bold text-info mb-0">{{ $nfcCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">EMPLOYEES</div>
                            <div class="h5 fw-bold text-warning mb-0">{{ $employeeCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">DISPATCH</div>
                            <div class="h5 fw-bold text-danger mb-0">{{ $dispatchCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">OPEN SHIFTS</div>
                            <div class="h5 fw-bold text-dark mb-0">{{ $openShiftCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">AVAILABILITY</div>
                            <div class="h5 fw-bold text-primary mb-0">{{ $availabilityCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">RUNSHEETS</div>
                            <div class="h5 fw-bold text-success mb-0">{{ $runsheetCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">POLICIES</div>
                            <div class="h5 fw-bold text-info mb-0">{{ $policyCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">ORIENTATIONS</div>
                            <div class="h5 fw-bold text-warning mb-0">{{ $orientationCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">NOTICE BOARD</div>
                            <div class="h5 fw-bold text-danger mb-0">{{ $noticeBoardCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="p-2 bg-light rounded-3 text-center">
                            <div class="text-muted small fw-bold mb-1">POST & ESC</div>
                            <div class="h5 fw-bold text-dark mb-0">{{ $postEscCount }}</div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 p-3 rounded-4 bg-primary-subtle border border-primary-subtle text-primary small d-flex align-items-center gap-2">
                    <i data-feather="check-circle" style="width: 16px;"></i> All systems are operational
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let isFirstLoad = true;

            function formatYmd(d) {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            let currentSelectedDate = formatYmd(new Date());

            function fetchLiveDashboardData(targetDate = null) {
                if (targetDate) {
                    currentSelectedDate = targetDate;
                }

                const fetchUrl = "{{ route('dashboard.live-data') }}?date=" + encodeURIComponent(currentSelectedDate);

                // Disable date nav buttons and show loader while fetching
                // Runsheet table loader + disable its nav
                const _rsPrev = document.getElementById('runsheet-prev-btn');
                const _rsNext = document.getElementById('runsheet-next-btn');
                if (_rsPrev) { _rsPrev.disabled = true; _rsPrev.style.opacity = '0.35'; _rsPrev.style.pointerEvents = 'none'; }
                if (_rsNext) { _rsNext.disabled = true; _rsNext.style.opacity = '0.35'; _rsNext.style.pointerEvents = 'none'; }
                const rsBodyLoader = document.querySelector('#daily-shift-runsheets-table tbody');
                if (rsBodyLoader) {
                    rsBodyLoader.innerHTML = `<tr><td colspan="6" class="text-center py-4"><div class="d-flex align-items-center justify-content-center gap-2" style="color:#0dcaf0;"><div class="spinner-border spinner-border-sm" role="status" style="width:18px;height:18px;"></div><span class="small fw-semibold">Loading runsheets...</span></div></td></tr>`;
                }

                function _rsEnableNav() {
                    if (_rsPrev) { _rsPrev.disabled = false; _rsPrev.style.opacity = ''; _rsPrev.style.pointerEvents = ''; }
                    if (_rsNext) { _rsNext.disabled = false; _rsNext.style.opacity = ''; _rsNext.style.pointerEvents = ''; }
                }

                const _stPrev = document.getElementById('shift-tours-prev-btn');
                const _stNext = document.getElementById('shift-tours-next-btn');
                if (_stPrev) { _stPrev.disabled = true; _stPrev.style.opacity = '0.35'; _stPrev.style.pointerEvents = 'none'; }
                if (_stNext) { _stNext.disabled = true; _stNext.style.opacity = '0.35'; _stNext.style.pointerEvents = 'none'; }

                const stBodyLoader = document.querySelector('#daily-shift-tours-table tbody');
                if (stBodyLoader) {
                    stBodyLoader.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <div class="d-flex align-items-center justify-content-center gap-2 text-primary">
                                    <div class="spinner-border spinner-border-sm" role="status" style="width:18px;height:18px;"></div>
                                    <span class="small fw-semibold">Loading shifts...</span>
                                </div>
                            </td>
                        </tr>`;
                }

                function _stEnableNav() {
                    if (_stPrev) { _stPrev.disabled = false; _stPrev.style.opacity = ''; _stPrev.style.pointerEvents = ''; }
                    if (_stNext) { _stNext.disabled = false; _stNext.style.opacity = ''; _stNext.style.pointerEvents = ''; }
                }

                fetch(fetchUrl)
                    .then(response => response.json())
                    .then(data => {
                        // 1. Render Attendances
                        const attBody = document.querySelector('#live-attendance-table tbody');
                        if (data.attendances && data.attendances.length > 0) {
                            let attHtml = '';
                            data.attendances.forEach(att => {
                                const badgeClass = att.type === 'Checked Out' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle';
                                attHtml += `
                                <tr>
                                    <td class="fw-semibold text-dark">${att.user_name}</td>
                                    <td class="text-secondary">${att.site_name}</td>
                                    <td><span class="badge ${badgeClass} rounded-pill px-2 py-1 fw-semibold">${att.type}</span></td>
                                    <td class="fw-bold text-dark">${att.time}</td>
                                    <td class="text-muted small">${att.date}</td>
                                </tr>
                            `;
                            });
                            attBody.innerHTML = attHtml;
                        } else {
                            attBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-2">No attendance logs found today.</td></tr>`;
                        }

                        // 2. Render Tours
                        const tourBody = document.querySelector('#live-tours-table tbody');
                        if (data.tours && data.tours.length > 0) {
                            let tourHtml = '';
                            data.tours.forEach(tour => {
                                let statusBadge = 'bg-warning-subtle text-warning border border-warning-subtle';
                                if (tour.status === 'Completed') {
                                    statusBadge = 'bg-success-subtle text-success border border-success-subtle';
                                } else if (tour.status === 'Missed') {
                                    statusBadge = 'bg-danger-subtle text-danger border border-danger-subtle';
                                }

                                let typeBadge = 'bg-primary-subtle text-primary border border-primary-subtle';
                                if (tour.tour_type === 'Runsheet Tour') {
                                    typeBadge = 'bg-info-subtle text-info border border-info-subtle';
                                } else if (tour.tour_type === 'Site Checkpoint Tour') {
                                    typeBadge = 'bg-secondary-subtle text-dark border border-secondary-subtle';
                                }

                                const percent = tour.required_count > 0 ? ((tour.scanned_count / tour.required_count) * 100) : 0;
                                tourHtml += `
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">${tour.tour_name}</div>
                                        <span class="badge ${typeBadge} rounded-pill px-2 py-0 mt-1" style="font-size: 0.68rem;">${tour.tour_type || 'Site Tour'}</span>
                                    </td>
                                    <td class="text-secondary">${tour.site_name}</td>
                                    <td class="text-secondary">${tour.user_name}</td>
                                    <td>
                                        <div class="radial-progress" style="--progress-percent: ${percent};">
                                            <div class="radial-progress-inner">
                                                ${tour.progress}
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge ${statusBadge} rounded-pill px-2 py-1 fw-semibold">${tour.status}</span></td>
                                </tr>
                            `;
                            });
                            tourBody.innerHTML = tourHtml;
                        } else {
                            tourBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-2">No recent site tours found.</td></tr>`;
                        }

                        // 3. Render Reports
                        const reportBody = document.querySelector('#live-reports-table tbody');
                        if (reportBody) {
                            if (data.reports && data.reports.length > 0) {
                                let rHtml = '';
                                data.reports.forEach(r => {
                                    const viewUrl = `{{ url('/security-reports/show') }}/${r.type_key}/${r.id}`;
                                    rHtml += `
                                    <tr>
                                        <td>
                                            <span class="badge ${r.badge_class} rounded-pill px-2 py-1 fw-semibold">${r.type_name}</span>
                                        </td>
                                        <td class="fw-semibold text-dark">${r.user_name}</td>
                                        <td class="text-secondary">${r.site_name}</td>
                                        <td class="text-muted small">${r.date}</td>
                                        <td>
                                            <a href="${viewUrl}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                <i data-feather="eye" style="width: 12px; height: 12px;"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                `;
                                });
                                reportBody.innerHTML = rHtml;
                            } else {
                                reportBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-2">No recent security reports found.</td></tr>`;
                            }
                        }

                        // 4. Render Forms
                        const formBody = document.querySelector('#live-forms-table tbody');
                        if (formBody) {
                            if (data.forms && data.forms.length > 0) {
                                let fHtml = '';
                                data.forms.forEach(f => {
                                    const viewUrl = `{{ url('/security-reports/show') }}/${f.type_key}/${f.id}`;
                                    fHtml += `
                                    <tr>
                                        <td>
                                            <span class="badge ${f.badge_class} rounded-pill px-2 py-1 fw-semibold">${f.type_name}</span>
                                        </td>
                                        <td class="fw-semibold text-dark">${f.user_name}</td>
                                        <td class="text-secondary">${f.site_name}</td>
                                        <td class="text-muted small">${f.date}</td>
                                        <td>
                                            <a href="${viewUrl}" class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                <i data-feather="eye" style="width: 12px; height: 12px;"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                `;
                                });
                                formBody.innerHTML = fHtml;
                            } else {
                                formBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-2">No recent forms found.</td></tr>`;
                            }
                        }

                        // 5. Update Shift Stats & Date Controls
                        if (data.stats) {
                            const stScanned = data.stats.site_tours_scanned || 0;
                            const stTotal = data.stats.site_tours_total || 0;
                            const stPercent = stTotal > 0 ? Math.round((stScanned / stTotal) * 100) : 0;

                            // Site Tours Elements
                            const stDisplay = document.getElementById('site-tours-count-display');
                            const stScannedTxt = document.getElementById('site-tours-scanned-txt');
                            const stTotalTxt = document.getElementById('site-tours-total-txt');

                            if (stDisplay) stDisplay.textContent = `${stScanned} / ${stTotal}`;
                            if (stScannedTxt) stScannedTxt.textContent = stScanned;
                            if (stTotalTxt) stTotalTxt.textContent = stTotal;

                            const rsScanned = data.stats.runsheets_scanned || 0;
                            const rsTotal = data.stats.runsheets_total || 0;
                            const rsPercent = rsTotal > 0 ? Math.round((rsScanned / rsTotal) * 100) : 0;
                            const rsDisplay = document.getElementById('runsheets-count-display');
                            const rsBadge = document.getElementById('runsheets-percent-badge');
                            const rsBar = document.getElementById('runsheets-progress-bar');
                            const rsScannedTxt = document.getElementById('runsheets-scanned-txt');
                            const rsTotalTxt = document.getElementById('runsheets-total-txt');
                            if (rsDisplay) rsDisplay.textContent = `${rsScanned} / ${rsTotal}`;
                            if (rsBadge) rsBadge.textContent = `${rsPercent}% Scanned`;
                            if (rsBar) {
                                rsBar.style.width = `${rsPercent}%`;
                                rsBar.setAttribute('aria-valuenow', rsPercent);
                            }
                            if (rsScannedTxt) rsScannedTxt.textContent = rsScanned;
                            if (rsTotalTxt) rsTotalTxt.textContent = rsTotal;

                            // Date Navigation UI Updates
                            const dateDisplay = document.getElementById('metrics-date-display');
                            const datePicker = document.getElementById('metrics-date-picker');
                            const todayBtn = document.getElementById('today-date-btn');

                            if (dateDisplay) {
                                dateDisplay.textContent = data.stats.is_current_week
                                    ? `This Week (${data.stats.selected_week_label})`
                                    : data.stats.selected_week_label;
                            }
                            if (datePicker) {
                                datePicker.value = data.stats.selected_date;
                            }
                            if (todayBtn) {
                                if (data.stats.is_current_week) {
                                    todayBtn.classList.add('d-none');
                                } else {
                                    todayBtn.classList.remove('d-none');
                                }
                            }
                        }

                        // 5b. Render Daily Shift Site Tours
                        const shiftToursBody = document.querySelector('#daily-shift-tours-table tbody');
                        // Update both date displays
                        const _fmtDate = (str) => {
                            const d = new Date(str + 'T00:00:00');
                            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                        };
                        const shiftToursDateEl = document.getElementById('shift-tours-date-display');
                        if (shiftToursDateEl) shiftToursDateEl.textContent = _fmtDate(currentSelectedDate);
                        const runsheetDateEl = document.getElementById('runsheet-date-display');
                        if (runsheetDateEl) runsheetDateEl.textContent = _fmtDate(currentSelectedDate);

                        if (shiftToursBody) {
                            if (data.daily_shift_tours && data.daily_shift_tours.length > 0) {
                                let stHtml = '';
                                data.daily_shift_tours.forEach(shift => {
                                    const scanned = shift.scanned;
                                    const total   = shift.total;
                                    const percent = shift.percent;

                                    // Circle conic-gradient color
                                    let ringColor = '#0d6efd';
                                    if (percent >= 100)  ringColor = '#198754';
                                    else if (percent >= 50) ringColor = '#0dcaf0';
                                    else if (percent > 0)   ringColor = '#fd7e14';

                                    // Status badge
                                    let statusBadge = '';
                                    if (shift.status === 'Completed') {
                                        statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fw-semibold">Completed</span>';
                                    } else if (shift.status === 'In Progress') {
                                        statusBadge = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1 fw-semibold">In Progress</span>';
                                    } else if (shift.status === 'Not Started') {
                                        statusBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-semibold">Not Started</span>';
                                    } else {
                                        statusBadge = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1 fw-semibold">No Items</span>';
                                    }

                                    stHtml += `
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">${shift.shift_name}</div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0 mt-1" style="font-size: 0.68rem;">Site Tour</span>
                                        </td>
                                        <td class="text-secondary">
                                            <i data-feather="map-pin" style="width:13px;height:13px;" class="text-danger me-1"></i>${shift.site_name}
                                        </td>
                                        <td class="text-secondary">
                                            <i data-feather="user" style="width:13px;height:13px;" class="text-muted me-1"></i>${shift.guard_name}
                                        </td>
                                        <td class="text-muted small">
                                            <i data-feather="clock" style="width:13px;height:13px;" class="text-muted me-1"></i>${shift.time_range}
                                        </td>
                                        <td class="text-center">
                                            <div class="shift-tour-circle" style="
                                                width: 40px; height: 40px; border-radius: 50%;
                                                background: conic-gradient(${ringColor} ${percent * 3.6}deg, #e9ecef ${percent * 3.6}deg);
                                                display: inline-flex; align-items: center; justify-content: center;
                                                position: relative; margin: auto;
                                            ">
                                                <div style="
                                                    width: 30px; height: 30px; border-radius: 50%;
                                                    background: #fff; display: flex; flex-direction: column;
                                                    align-items: center; justify-content: center;
                                                ">
                                                    <span style="font-size: 0.5rem; font-weight: 700; color: #333; line-height: 1;">${scanned}/${total}</span>
                                                    <span style="font-size: 0.42rem; color: #888; line-height: 1;">${percent}%</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">${statusBadge}</td>
                                    </tr>
                                    `;
                                });
                                shiftToursBody.innerHTML = stHtml;
                            } else {
                                shiftToursBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-2">No site tour shifts found for this date.</td></tr>';
                            }
                        }

                        // 5c. Render Daily Shift Runsheets
                        const rsBody = document.querySelector('#daily-shift-runsheets-table tbody');
                        if (rsBody) {
                            if (data.daily_shift_runsheets && data.daily_shift_runsheets.length > 0) {
                                let rsHtml = '';
                                data.daily_shift_runsheets.forEach(shift => {
                                    const sc = shift.scanned, tot = shift.total, pct = shift.percent;
                                    let ringColor = '#0dcaf0';
                                    if (pct >= 100) ringColor = '#198754';
                                    else if (pct >= 50) ringColor = '#0dcaf0';
                                    else if (pct > 0)   ringColor = '#fd7e14';

                                    let statusBadge = '';
                                    if (shift.status === 'Completed')    statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fw-semibold">Completed</span>';
                                    else if (shift.status === 'In Progress') statusBadge = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1 fw-semibold">In Progress</span>';
                                    else if (shift.status === 'Not Started') statusBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-semibold">Not Started</span>';
                                    else statusBadge = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1 fw-semibold">No Items</span>';

                                    rsHtml += `
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">${shift.shift_name}</div>
                                            <span class="badge rounded-pill px-2 py-0 mt-1" style="font-size:0.68rem;background:rgba(13,202,240,0.12);color:#0dcaf0;border:1px solid rgba(13,202,240,0.3);">Runsheet</span>
                                        </td>
                                        <td class="text-secondary"><i data-feather="map-pin" style="width:13px;height:13px;" class="text-danger me-1"></i>${shift.site_name}</td>
                                        <td class="text-secondary"><i data-feather="user" style="width:13px;height:13px;" class="text-muted me-1"></i>${shift.guard_name}</td>
                                        <td class="text-muted small"><i data-feather="clock" style="width:13px;height:13px;" class="text-muted me-1"></i>${shift.time_range}</td>
                                        <td class="text-center">
                                            <div style="width:40px;height:40px;border-radius:50%;background:conic-gradient(${ringColor} ${pct*3.6}deg,#e9ecef ${pct*3.6}deg);display:inline-flex;align-items:center;justify-content:center;margin:auto;">
                                                <div style="width:30px;height:30px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                                                    <span style="font-size:0.6rem;font-weight:700;color:#333;line-height:1;">${sc}/${tot}</span>
                                                    <span style="font-size:0.5rem;color:#888;line-height:1;">${pct}%</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">${statusBadge}</td>
                                    </tr>`;
                                });
                                rsBody.innerHTML = rsHtml;
                            } else {
                                rsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-2">No runsheet shifts found for this date.</td></tr>';
                            }
                        }

                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }

                        // Show temporary toast alerts on data refresh (skip first load)
                        if (!isFirstLoad) {
                            const attToast = document.getElementById('attendance-toast');
                            const toursToast = document.getElementById('tours-toast');

                            if (attToast) {
                                attToast.classList.remove('d-none');
                                attToast.classList.add('d-flex');
                            }
                            if (toursToast) {
                                toursToast.classList.remove('d-none');
                                toursToast.classList.add('d-flex');
                            }

                            if (typeof feather !== 'undefined') {
                                feather.replace();
                            }

                            setTimeout(() => {
                                if (attToast) {
                                    attToast.classList.remove('d-flex');
                                    attToast.classList.add('d-none');
                                }
                                if (toursToast) {
                                    toursToast.classList.remove('d-flex');
                                    toursToast.classList.add('d-none');
                                }
                            }, 5000);
                        }

                        isFirstLoad = false;
                        _stEnableNav();
                        _rsEnableNav();
                    })
                    .catch(error => {
                        console.error("Error fetching live dashboard data:", error);
                        _stEnableNav();
                        _rsEnableNav();
                        const stBodyErr = document.querySelector('#daily-shift-tours-table tbody');
                        if (stBodyErr) {
                            stBodyErr.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4 small"><i data-feather="alert-circle" style="width:14px;height:14px;" class="me-1"></i>Failed to load shifts. Please try again.</td></tr>`;
                            if (typeof feather !== 'undefined') feather.replace();
                        }
                    });
            }

            // Event Listeners for AJAX Date Navigation
            const prevBtn = document.getElementById('prev-date-btn');
            const nextBtn = document.getElementById('next-date-btn');
            const datePicker = document.getElementById('metrics-date-picker');
            const todayBtn = document.getElementById('today-date-btn');

            if (prevBtn) {
                prevBtn.addEventListener('click', function() {
                    const dt = new Date(currentSelectedDate + 'T00:00:00');
                    dt.setDate(dt.getDate() - 7);
                    fetchLiveDashboardData(formatYmd(dt));
                });
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', function() {
                    const dt = new Date(currentSelectedDate + 'T00:00:00');
                    dt.setDate(dt.getDate() + 7);
                    fetchLiveDashboardData(formatYmd(dt));
                });
            }

            if (datePicker) {
                datePicker.addEventListener('change', function() {
                    if (this.value) {
                        fetchLiveDashboardData(this.value);
                    }
                });
            }

            if (todayBtn) {
                todayBtn.addEventListener('click', function() {
                    const today = new Date();
                    today.setDate(today.getDate() - ((today.getDay() + 6) % 7));
                    fetchLiveDashboardData(formatYmd(today));
                });
            }

            // Fetch immediately and poll every 30 seconds (30000ms)
            fetchLiveDashboardData();
            setInterval(() => fetchLiveDashboardData(), 30000);

            // Shift Tours date prev/next navigation
            function addDays(dateStr, days) {
                const d = new Date(dateStr + 'T00:00:00');
                d.setDate(d.getDate() + days);
                return formatYmd(d);
            }

            // Runsheet date nav
            const rsPrevBtn = document.getElementById('runsheet-prev-btn');
            const rsNextBtn = document.getElementById('runsheet-next-btn');
            if (rsPrevBtn) {
                rsPrevBtn.addEventListener('click', function () {
                    fetchLiveDashboardData(addDays(currentSelectedDate, -1));
                });
            }
            if (rsNextBtn) {
                rsNextBtn.addEventListener('click', function () {
                    fetchLiveDashboardData(addDays(currentSelectedDate, 1));
                });
            }

            const stPrevBtn = document.getElementById('shift-tours-prev-btn');
            const stNextBtn = document.getElementById('shift-tours-next-btn');

            if (stPrevBtn) {
                stPrevBtn.addEventListener('click', function () {
                    fetchLiveDashboardData(addDays(currentSelectedDate, -1));
                });
            }
            if (stNextBtn) {
                stNextBtn.addEventListener('click', function () {
                    fetchLiveDashboardData(addDays(currentSelectedDate, 1));
                });
            }
        });
    </script>
    @endsection
