<style>
    /* ───────── Left sidebar (logo + main tabs) ─────────
       Tabs live in this file; the remaining tabs (Dispatch, Invoices, Inventory, Trash, Profile)
       live in dashboardLayouts/header.blade.php and are shown in the top header
       (on small screens they are moved into this sidebar automatically). */
    :root {
        --eg-sidebar-w: 248px;
        --eg-topbar-h: 70px;
        --eg-side-bg-top: #14133b;
        --eg-side-bg-bottom: #1f1d5c;
        --eg-side-text: #c4c7ea;
    }

    #app-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1004;
        display: flex;
        flex-direction: column;
        width: var(--eg-sidebar-w);
        height: 100vh;
        height: 100dvh;
        background: linear-gradient(180deg, var(--eg-side-bg-top) 0%, var(--eg-side-bg-bottom) 100%);
        box-shadow: 4px 0 18px rgba(15, 23, 42, 0.12);
    }

    #app-sidebar .sidebar-brand {
        flex: 0 0 var(--eg-topbar-h);
        display: flex;
        align-items: center;
        justify-content: center;
        height: var(--eg-topbar-h);
        padding: 0 16px;
        background: var(--eg-side-bg-top);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    #app-sidebar .sidebar-brand img {
        height: 46px;
        width: auto;
        padding: 5px 12px;
        background: #fff;
        border-radius: 10px;
        object-fit: contain;
    }

    #app-sidebar .sidebar-scroll {
        flex: 1 1 auto;
        min-height: 0;
        padding: 8px 12px 14px;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.25) transparent;
    }

    #app-sidebar .sidebar-scroll::-webkit-scrollbar { width: 6px; }
    #app-sidebar .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.22); border-radius: 6px; }

    #app-sidebar ul {
        display: flex;
        flex-direction: column;
        gap: 3px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    #app-sidebar .nav-item {
        position: static;
        width: 100%;
    }

    #app-sidebar .nav-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 0.55rem 0.75rem !important;
        font-size: 0.86rem !important;
        font-weight: 500;
        line-height: 1.25;
        color: var(--eg-side-text) !important;
        white-space: nowrap;
        background: transparent;
        border-radius: 10px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #app-sidebar .nav-link .nav-icon {
        flex: 0 0 30px;
        width: 30px !important;
        height: 30px !important;
        padding: 6px;
        margin: 0 !important;
        color: #aab0f0;
        background: rgba(255, 255, 255, 0.07);
        border-radius: 8px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #app-sidebar .nav-link:hover,
    #app-sidebar .nav-link:focus,
    #app-sidebar .nav-link[aria-expanded="true"] {
        color: #fff !important;
        background: rgba(255, 255, 255, 0.09);
    }

    #app-sidebar .nav-link:hover .nav-icon,
    #app-sidebar .nav-link[aria-expanded="true"] .nav-icon {
        color: #fff;
        background: rgba(255, 255, 255, 0.14);
    }

    #app-sidebar .nav-link.active {
        color: #fff !important;
        font-weight: 600;
        background: linear-gradient(90deg, #6366f1 0%, #4f46e5 100%);
        box-shadow: 0 6px 14px rgba(79, 70, 229, 0.35);
    }

    #app-sidebar .nav-link.active .nav-icon {
        color: #fff;
        background: rgba(255, 255, 255, 0.2);
    }

    #app-sidebar .nav-link .arrow-down {
        display: inline-block;
        flex: 0 0 auto;
        width: 7px;
        height: 7px;
        margin-left: auto;
        border-right: 2px solid currentColor;
        border-bottom: 2px solid currentColor;
        transform: rotate(45deg);
        transition: transform 0.15s ease;
    }

    #app-sidebar .nav-link .arrow-down::after,
    #app-sidebar .nav-link .arrow-down::before { content: none !important; }
    #app-sidebar .nav-link[aria-expanded="true"] .arrow-down { transform: rotate(-135deg); }

    /* grouped items open inline (accordion) */
    #app-sidebar .nav-item > .dropdown-menu {
        position: static !important;
        inset: auto !important;
        transform: none !important;
        float: none;
        width: auto;
        min-width: 0 !important;
        max-height: none !important;
        margin: 3px 0 5px 24px !important;
        padding: 2px 0 2px 10px !important;
        border: 0 !important;
        border-left: 1px solid rgba(255, 255, 255, 0.18) !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    #app-sidebar .nav-item > .dropdown-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 34px;
        padding: 6px 10px;
        color: #aeb2dc;
        font-size: 0.82rem;
        border-radius: 8px;
    }

    #app-sidebar .nav-item > .dropdown-menu .dropdown-item svg,
    #app-sidebar .nav-item > .dropdown-menu .dropdown-item .nav-icon { color: #8d92d6; }

    #app-sidebar .nav-item > .dropdown-menu .dropdown-item:hover,
    #app-sidebar .nav-item > .dropdown-menu .dropdown-item:focus { color: #fff; background: rgba(255, 255, 255, 0.1); }

    #app-sidebar .nav-item > .dropdown-menu .dropdown-item:hover svg,
    #app-sidebar .nav-item > .dropdown-menu .dropdown-item:focus svg { color: #fff; }

    #app-sidebar .nav-item > .dropdown-menu .dropdown-item.active { color: #fff; font-weight: 600; background: rgba(99, 102, 241, 0.45); }
    #app-sidebar .nav-item > .dropdown-menu .dropdown-item.active svg { color: #fff; }

    .sidebar-backdrop { display: none; }

    /* Desktop: page shifts to the right of the sidebar and uses the full width. */
    @media (min-width: 992px) {
        body[data-layout="horizontal"] #layout-wrapper .main-content {
            margin-left: var(--eg-sidebar-w) !important;
            overflow: visible;
        }

        body[data-layout="horizontal"] #layout-wrapper .main-content .page-content {
            padding-top: 14px !important;
        }

        body[data-layout="horizontal"] #layout-wrapper .main-content .page-content > .container-fluid,
        body[data-layout="horizontal"] #layout-wrapper .main-content .footer > .container-fluid {
            max-width: none !important;
            width: 100%;
            padding-left: 18px !important;
            padding-right: 18px !important;
        }

        body[data-layout="horizontal"] #layout-wrapper .footer {
            left: var(--eg-sidebar-w) !important;
        }
    }

    /* Tablet / mobile: sidebar slides in from the left (hamburger button in the header). */
    @media (max-width: 991.98px) {
        #app-sidebar {
            width: 280px;
            max-width: 86vw;
            transform: translateX(-100%);
            transition: transform 0.22s ease;
        }

        body.sidebar-open #app-sidebar { transform: none; }

        body.sidebar-open .sidebar-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1003;
            display: block;
            background: rgba(15, 23, 42, 0.5);
        }

        /* header tabs are moved here on small screens */
        #app-sidebar .header-nav {
            display: flex;
            flex-direction: column;
            margin-top: 3px;
        }
    }
</style>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside id="app-sidebar" class="app-sidebar">
    <div class="sidebar-brand">
        @php
            $__companyLogoPath = \App\Models\Setting::get('company_logo_path', '');
            $__logoUrl = $__companyLogoPath
                ? \Illuminate\Support\Facades\Storage::url($__companyLogoPath)
                : asset('logo.png');
        @endphp
        <a href="{{route('dashboard')}}" class="logo">
            <img src="{{ $__logoUrl }}" alt="Logo">
        </a>
    </div>
    <nav class="sidebar-scroll">
        <ul class="sidebar-menu" id="sidebarMenu">
            @if(Auth::user()->status)
                        @if(Auth::user()->hasAdminPermission('dashboard', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('dashboard')}}"
                                id="topnav-dashboard" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="monitor"></i>
                                <span data-key="t-dashboards">Dashboard</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('companies', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('companies.index')}}"
                                id="topnav-companies" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="briefcase"></i>
                                <span data-key="t-degrees">Company</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('sites', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('sites.index')}}"
                                id="topnav-sites" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="grid"></i>
                                <span data-key="t-sites">Sites</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('daily-tours', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('daily-tours.index') }}"
                                id="topnav-daily-tours" role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="map-pin"></i>
                                <span>Daily Tours</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('system-reports', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('chronological-reports.index') }}">
                                <i class="icon nav-icon" data-feather="bar-chart-2"></i>
                                <span>System Reports</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('reports-forms', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('reports.all')}}"
                                id="topnav-reports" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="file-text"></i>
                                <span data-key="t-reports">Reports & Forms</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('shifts-reports', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('reports.index', ['type' => 'shifts'])}}"
                                id="topnav-run-sheets" role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="clock" style="width:16px; height:16px;"></i>
                                <span data-key="t-run-sheets">Shifts reports</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('employees'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('employees.index')}}"
                                id="topnav-run-sheets" role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="users" style="width:16px; height:16px;"></i>
                                <span data-key="t-run-sheets">Employees</span>
                            </a>
                        </li>
                        @endif












                        @if(Auth::user()->hasAdminPermission('schedules', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('schedules.index') }}">
                                <i class="icon nav-icon" data-feather="calendar"></i>
                                <span>Schedules</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('attendance', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('attendance.index')}}"
                                id="topnav-attendance" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="check-circle"></i>
                                <span data-key="t-attendance">Attendance</span>
                            </a>
                        </li>
                        @endif

                        @if(Auth::user()->hasAdminPermission('site-tours', 'list'))
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('sites.tours.all')}}"
                                id="topnav-tours" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="map"></i>
                                <span data-key="t-tours">Site Tours</span>
                            </a>
                        </li> -->
                        @endif
                        <!-- @if(Auth::user()->hasAdminPermission('nfc', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('nfc.index') }}">
                                <i class="icon nav-icon" data-feather="rss"></i>
                                <span>NFC Tags</span>
                            </a>
                        </li>
                        @endif -->
                        
                        
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('nfc.index')}}" id="topnav-nfc"
                                role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="rss"></i>
                                <span data-key="t-nfc">NFC Tags</span>
                            </a>
                        </li> -->
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('schedules.index')}}"
                                id="topnav-schedules" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="calendar"></i>
                                <span data-key="t-schedules">Schedule</span>
                            </a>
                        </li> -->
                        {{-- Moved to dropdown --}}
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('employees.index')}}"
                                id="topnav-employees" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="users"></i>
                                <span data-key="t-employees">Employees</span>
                            </a>
                        </li> -->
                        @if(Auth::user()->hasAdminPermission('time-clocks', 'list'))
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('time-clocks.index')}}"
                                id="topnav-time-clocks" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="clock"></i>
                                <span data-key="t-time-clocks">Time Clock</span>
                            </a>
                        </li> -->
                        @endif
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="#" id="topnav-forms" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="file-text"></i>
                                <span data-key="t-forms">Forms</span>
                                <div class="arrow-down"></div>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="topnav-forms">
                                <a href="{{route('forms.assessments')}}" class="dropdown-item" data-key="t-assessments">
                                    <i class="icon nav-icon" data-feather="clipboard"
                                        style="width:16px; height:16px;"></i> Assessment
                                </a>
                                <a href="{{route('forms.daily-vehicle-checklist')}}" class="dropdown-item"
                                    data-key="t-daily-vehicle-checklist">
                                    <i class="icon nav-icon" data-feather="truck" style="width:16px; height:16px;"></i>
                                    Daily Vehicle Checklist
                                </a>
                            </div>
                        </li> -->
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="#" id="topnav-security-reports" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="file-text"></i>
                                <span data-key="t-reports">Security Reports</span>
                                <div class="arrow-down"></div>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="topnav-security-reports">
                                <a href="{{ route('security-reports.disciplinary') }}" class="dropdown-item" data-key="t-disciplinary">
                                    <i class="icon nav-icon" data-feather="user-x" style="width:16px; height:16px;"></i> Disciplinary Form
                                </a>
                                <a href="{{ route('security-reports.incident') }}" class="dropdown-item" data-key="t-incident">
                                    <i class="icon nav-icon" data-feather="alert-triangle" style="width:16px; height:16px;"></i> Incident Report
                                </a>
                                <a href="{{ route('security-reports.general') }}" class="dropdown-item" data-key="t-general">
                                    <i class="icon nav-icon" data-feather="file-text" style="width:16px; height:16px;"></i> General Report
                                </a>
                                <a href="{{ route('security-reports.daily-shift') }}" class="dropdown-item" data-key="t-daily-shift">
                                    <i class="icon nav-icon" data-feather="clock" style="width:16px; height:16px;"></i> Daily Shift Report
                                </a>
                            </div>
                        </li> -->
                        
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('reports.index')}}"
                                id="topnav-reports" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="bar-chart"></i>
                                <span data-key="t-reports">Reports</span>
                            </a>
                        </li> -->
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{route('numbers.index')}}"
                                id="topnav-numbers" role="button" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon nav-icon" data-feather="phone"></i>
                                <span data-key="t-numbers">Numbers</span>
                            </a>
                        </li> -->
            @endif
        </ul>
        <!-- On small screens the header tabs (Dispatch, Invoices, ...) are moved here by the script below -->
        <div id="sidebarMobileExtra"></div>
    </nav>
</aside>

<script>
    // Sidebar: open/close on small screens, move header tabs into the sidebar there,
    // highlight the current page and open the group it belongs to.
    document.addEventListener('DOMContentLoaded', function () {
        var body = document.body;
        var toggleBtn = document.getElementById('sidebarToggle');
        var backdrop = document.getElementById('sidebarBackdrop');
        var headerNav = document.getElementById('headerNav');
        var headerSlot = document.getElementById('headerNavSlot');
        var sidebarExtra = document.getElementById('sidebarMobileExtra');
        var small = window.matchMedia('(max-width: 991.98px)');

        function placeHeaderNav() {
            if (!headerNav || !headerSlot || !sidebarExtra) return;
            (small.matches ? sidebarExtra : headerSlot).appendChild(headerNav);
            if (!small.matches) body.classList.remove('sidebar-open');
        }
        placeHeaderNav();
        if (small.addEventListener) { small.addEventListener('change', placeHeaderNav); } else { small.addListener(placeHeaderNav); }

        if (toggleBtn) toggleBtn.addEventListener('click', function () { body.classList.toggle('sidebar-open'); });
        if (backdrop) backdrop.addEventListener('click', function () { body.classList.remove('sidebar-open'); });

        var links = document.querySelectorAll('#app-sidebar a[href], #headerNav a[href]');
        var current = window.location.pathname.replace(/\/+$/, '') || '/';
        var best = null, bestLen = -1;

        links.forEach(function (a) {
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript') === 0) return;
            var path;
            try { path = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') || '/'; } catch (e) { return; }
            if (path === '/') return;
            if (current === path || current.indexOf(path + '/') === 0) {
                if (path.length > bestLen) { best = a; bestLen = path.length; }
            }

            // Mobile: close the sidebar as soon as a normal page link is tapped.
            a.addEventListener('click', function (e) {
                if (a.hasAttribute('data-bs-toggle') || e.ctrlKey || e.metaKey || e.shiftKey) return;
                body.classList.remove('sidebar-open');
            });
        });

        if (!best) return;
        best.classList.add('active');

        var menu = best.closest('.dropdown-menu');
        if (menu) {
            var toggle = menu.parentElement.querySelector(':scope > .dropdown-toggle');
            if (toggle) toggle.classList.add('active');
            // Inside the sidebar groups are an accordion: keep the current group open.
            if (best.closest('#app-sidebar')) {
                menu.classList.add('show');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
            }
        }
        if (best.closest('#app-sidebar')) best.scrollIntoView({ block: 'nearest' });
    });
</script>
