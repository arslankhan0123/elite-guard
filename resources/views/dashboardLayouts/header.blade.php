<style>
    /* ───────── Top header (user menu + the tabs that are not in the sidebar) ─────────
       The left sidebar (logo + main tabs) is in dashboardLayouts/sidebar.blade.php. */
    :root {
        --eg-sidebar-w: 248px;
        --eg-topbar-h: 70px;
    }

    #page-topbar .navbar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: var(--eg-topbar-h);
        padding: 0 16px 0 12px !important;
    }

    #page-topbar .header-left {
        flex: 1 1 auto;
        min-width: 0;
        gap: 6px;
    }

    #page-topbar .header-logo img {
        height: 34px;
        width: auto;
    }

    #page-topbar .header-nav {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 4px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    #page-topbar .header-nav .nav-item {
        position: relative;
    }

    #page-topbar .header-nav .nav-link {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 0.5rem 0.7rem !important;
        font-size: 0.85rem !important;
        font-weight: 500;
        line-height: 1.2;
        color: #475569;
        white-space: nowrap;
        border-radius: 10px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #page-topbar .header-nav .nav-link .nav-icon {
        width: 17px;
        height: 17px;
        margin: 0 !important;
    }

    #page-topbar .header-nav .nav-link:hover,
    #page-topbar .header-nav .nav-link:focus,
    #page-topbar .header-nav .nav-link.active,
    #page-topbar .header-nav .nav-link[aria-expanded="true"] {
        color: #312e81;
        background: #eef2ff;
    }

    #page-topbar .header-nav .nav-link.active { font-weight: 600; }

    #page-topbar .header-nav .nav-link .arrow-down {
        display: inline-block;
        width: 6px;
        height: 6px;
        margin-left: 2px;
        border-right: 2px solid currentColor;
        border-bottom: 2px solid currentColor;
        transform: rotate(45deg) translateY(-2px);
    }

    #page-topbar .header-nav .nav-link .arrow-down::after,
    #page-topbar .header-nav .nav-link .arrow-down::before { content: none !important; }

    /* Dropdowns of the header tabs */
    #page-topbar .header-nav > .nav-item > .dropdown-menu {
        min-width: 210px;
        max-height: min(62vh, 460px);
        overflow-y: auto;
        padding: 5px;
        margin-top: 4px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.14);
        z-index: 1100;
    }

    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 32px;
        padding: 6px 9px;
        border-radius: 6px;
        color: #475569;
        font-size: 0.8rem;
        line-height: 1.2;
    }

    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item svg {
        flex: 0 0 16px;
        width: 16px;
        height: 16px;
        margin: 0;
        color: #64748b;
    }

    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item:hover,
    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item:focus { color: #312e81; background: #f3f4ff; }
    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item:hover svg,
    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item:focus svg { color: #4f46e5; }
    #page-topbar .header-nav > .nav-item > .dropdown-menu .dropdown-item.active { color: #312e81; background: #eef2ff; font-weight: 600; }

    @media (min-width: 992px) {
        /* the header starts where the sidebar ends */
        body[data-layout="horizontal"] #page-topbar {
            left: var(--eg-sidebar-w) !important;
            border-bottom: 1px solid #e5e7eb;
        }

        #page-topbar .header-hamburger { display: none; }
        #page-topbar .header-logo { display: none; }
    }

    @media (min-width: 992px) and (max-width: 1280px) {
        #page-topbar .header-nav .nav-link { padding: 0.45rem 0.5rem !important; font-size: 0.8rem !important; }
    }

    /* Small screens: the header tabs are moved into the sidebar by sidebar.blade.php's script */
    @media (max-width: 991.98px) {
        #page-topbar .header-nav { display: none; }
        #app-sidebar .header-nav { display: flex; }
    }

    /* Header options scrollable */
    /* .topnav-menu {
        overflow-x: auto;
        white-space: nowrap;
    }

    .topnav-menu::-webkit-scrollbar {
        height: 6px;
    }

    .topnav-menu::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 4px;
    }

    .topnav-menu::-webkit-scrollbar-thumb:hover {
        background: #999;
    }

    .navbar-nav {
        flex-wrap: nowrap;
    } */
</style>
<header id="page-topbar">
    <div class="navbar-header">
        <div class="d-flex align-items-center header-left">
            <!-- Sidebar toggle (small screens). The logo is part of the sidebar (sidebar.blade.php) -->
            <button type="button" class="btn btn-sm px-3 font-size-16 d-lg-none header-item header-hamburger" id="sidebarToggle" aria-label="Toggle menu">
                <i class="fa fa-fw fa-bars"></i>
            </button>
            @php
                $__companyLogoPath = \App\Models\Setting::get('company_logo_path', '');
                $__logoUrl = $__companyLogoPath
                    ? \Illuminate\Support\Facades\Storage::url($__companyLogoPath)
                    : asset('logo.png');
            @endphp
            <a href="{{route('dashboard')}}" class="header-logo d-lg-none"><img src="{{ $__logoUrl }}" alt="Logo"></a>

            <!-- Header tabs (shown in the top header on desktop, inside the sidebar on small screens) -->
            <div id="headerNavSlot">
                <ul class="header-nav" id="headerNav">
                    @if(Auth::user()->status)
                        @if(Auth::user()->hasAdminPermission('dispatches', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('dispatches.index') }}">
                                <i class="icon nav-icon" data-feather="send"></i>
                                <span>Dispatch</span>
                            </a>
                        </li>
                        @endif
                        @if(Auth::user()->hasAdminPermission('invoices', 'list') || Auth::user()->hasAdminPermission('quotations', 'list') || Auth::user()->hasAdminPermission('products', 'list') || Auth::user()->hasAdminPermission('taxes', 'list') || Auth::user()->hasAdminPermission('customers', 'list'))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="#" id="topnav-billing" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="file-text"></i>
                                <span data-key="t-billing">Invoices</span>
                                <div class="arrow-down"></div>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="topnav-billing">
                                @if(Auth::user()->hasAdminPermission('invoices', 'list'))
                                <a href="{{ route('invoices.index') }}" class="dropdown-item" data-key="t-invoices-list">
                                    <i class="icon nav-icon" data-feather="file-text" style="width:16px; height:16px;"></i> Invoices
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('quotations', 'list'))
                                <a href="{{ route('quotations.index') }}" class="dropdown-item" data-key="t-quotations-list">
                                    <i class="icon nav-icon" data-feather="clipboard" style="width:16px; height:16px;"></i> Quotations
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('customers', 'list'))
                                <a href="{{ route('customers.index') }}" class="dropdown-item" data-key="t-customers">
                                    <i class="icon nav-icon" data-feather="users" style="width:16px; height:16px;"></i> Customers
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('products', 'list'))
                                <a href="{{ route('products.index') }}" class="dropdown-item" data-key="t-products">
                                    <i class="icon nav-icon" data-feather="box" style="width:16px; height:16px;"></i> Products
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('taxes', 'list'))
                                <a href="{{ route('taxes.index') }}" class="dropdown-item" data-key="t-taxes">
                                    <i class="icon nav-icon" data-feather="percent" style="width:16px; height:16px;"></i> Tax
                                </a>
                                @endif
                            </div>
                        </li>
                        @endif

                        @if(Auth::user()->hasAdminPermission('inventory', 'list') && (Auth::user()->hasAdminPermission('cities', 'list') || Auth::user()->hasAdminPermission('uniforms', 'list') || Auth::user()->hasAdminPermission('uniform-assignments', 'list')))
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="#" id="topnav-inventory" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="package"></i>
                                <span data-key="t-inventory">Inventory</span>
                                <div class="arrow-down"></div>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="topnav-inventory">
                                @if(Auth::user()->hasAdminPermission('cities', 'list'))
                                <a href="{{ route('cities.index') }}" class="dropdown-item" data-key="t-cities">
                                    <i class="icon nav-icon" data-feather="map-pin" style="width:16px; height:16px;"></i> City
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('uniforms', 'list'))
                                <a href="{{ route('uniforms.index') }}" class="dropdown-item" data-key="t-uniform">
                                    <i class="icon nav-icon" data-feather="shopping-bag" style="width:16px; height:16px;"></i> Uniform
                                </a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('uniform-assignments', 'list'))
                                <a href="{{ route('uniform-assignments.index') }}" class="dropdown-item" data-key="t-uniform-assignments">
                                    <i class="icon nav-icon" data-feather="user-check" style="width:16px; height:16px;"></i> Assignments
                                </a>
                                @endif
                            </div>
                        </li> -->
                        @endif




                        @if(Auth::user()->hasAdminPermission('trash', 'list'))
                        <!-- <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="{{ route('trash.index') }}"
                                id="topnav-trash" role="button" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="trash-2"></i>
                                <span data-key="t-trash">Trash</span>
                            </a>
                        </li> -->
                        @endif
                        @if(Auth::user()->hasAdminPermission('panic-test', 'list'))
                        <li class="nav-item">
                            <a class="nav-link arrow-none" href="javascript:void(0);" id="panicTestBtn" title="Send a test panic alert to all guards/users">
                                <i class="icon nav-icon" data-feather="alert-triangle"></i>
                                <span>Test Panic</span>
                            </a>
                        </li>
                        @endif
                    @endif
                        @if(collect(['sites', 'policies', 'orientations', 'pay-slips', 'tax-docs', 'management-reports', 'numbers', 'notice-board', 'post-esc', 'open-shifts', 'availabilities'])->contains(fn($module) => Auth::user()->hasAdminPermission($module, 'list')))
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle arrow-none" href="#" id="topnav-components" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="icon nav-icon" data-feather="monitor"></i>
                                <span data-key="t-components">Profile</span>
                                <div class="arrow-down"></div>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="topnav-components">


                                @if(Auth::user()->hasAdminPermission('sites', 'list'))
                                <a href="{{route('weekly-run-sheets.index')}}" class="dropdown-item" data-key="t-widgets"> 
                                    <i class="icon nav-icon" data-feather="clipboard" style="width:16px; height:16px;"></i>
                                    Runsheets</a>
                                @endif

                                @if(Auth::user()->hasAdminPermission('policies'))
                                <a href="{{route('policies.index')}}" class="dropdown-item" data-key="t-widgets"> <i
                                        class="icon nav-icon" data-feather="file-text"
                                        style="width:16px; height:16px;"></i> Policies</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('orientations'))
                                <a href="{{route('orientations.index')}}" class="dropdown-item" data-key="t-widgets"> <i
                                        class="icon nav-icon" data-feather="layers"
                                        style="width:16px; height:16px;"></i> Orientations</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('pay-slips'))
                                <a href="{{route('pay-slips.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="file-text"
                                        style="width:16px; height:16px;"></i> Pay Slips</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('tax-docs'))
                                <a href="{{route('tax-docs.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="file-text"
                                        style="width:16px; height:16px;"></i> Tax Docs</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('management-reports', 'list'))
                                <a href="{{route('reports.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="bar-chart"
                                        style="width:16px; height:16px;"></i> Reports</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('numbers'))
                                <a href="{{route('numbers.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="phone" style="width:16px; height:16px;"></i>
                                    Numbers</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('notice-board'))
                                <a href="{{route('notice-board.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="file-text" style="width:16px; height:16px;"></i>
                                    Notice Board</a>
                                @endif
                                @if(Auth::user()->hasAdminPermission('post-esc'))
                                <a href="{{route('post-esc.index')}}" class="dropdown-item" data-key="t-widgets"><i
                                        class="icon nav-icon" data-feather="file" style="width:16px; height:16px;"></i>
                                    Post &amp; ESC</a>
                                @endif

                                @if(Auth::user()->hasAdminPermission('open-shifts', 'list'))
                                <a href="{{route('open-shifts.index')}}" class="dropdown-item" data-key="t-widgets">
                                    <i class="icon nav-icon" data-feather="layers" style="width:16px; height:16px;"></i>
                                    Open Shifts
                                    @php $pendingOpenShiftClaims = \App\Models\OpenShiftClaim::where('status', 'pending')->count(); @endphp
                                    @if($pendingOpenShiftClaims > 0)
                                    <span class="badge bg-danger rounded-pill ms-1" style="font-size:.65rem;">{{ $pendingOpenShiftClaims }}</span>
                                    @endif
                                </a>
                                @endif

                                @if(Auth::user()->hasAdminPermission('availabilities', 'list'))
                                <a href="{{route('availabilities.index')}}" class="dropdown-item" data-key="t-widgets">
                                    <i class="icon nav-icon" data-feather="calendar" style="width:16px; height:16px;"></i>
                                    Availability
                                    @php $pendingAvailCount = \App\Models\Availability::where('status', 'pending')->count(); @endphp
                                    @if($pendingAvailCount > 0)
                                    <span class="badge bg-warning text-dark rounded-pill ms-1" style="font-size:.65rem;">{{ $pendingAvailCount }}</span>
                                    @endif
                                </a>
                                @endif
                            </div>
                        </li>
                        @endif
                </ul>
            </div>
        </div>

        <div class="d-flex align-items-center">

            <div class="dropdown d-inline-block">
                <button type="button" class="btn header-item user text-start d-flex align-items-center"
                    id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <img class="rounded-circle header-profile-user"
                        src="{{ asset('adminDashboard/assets/images/avatar-1.jpg') }}" alt="Header Avatar">
                    <span class="ms-2 d-none d-sm-block user-item-desc">
                        <span class="user-name">{{Auth::user()->name}}</span>
                        <span class="user-sub-title"><b>Role: </b>{{ Auth::user()->role }}</span>
                    </span>
                </button>
                <div class="dropdown-menu dropdown-menu-end pt-0">
                    <div class="p-3 bg-primary border-bottom">
                        <h6 class="mb-0 text-white">{{Auth::user()->name}}</h6>
                        <p class="mb-0 font-size-11 text-white-50 fw-semibold">{{Auth::user()->email}}</p>
                    </div>
                    @if(Auth::user()->hasAdminPermission('profile', 'list'))
                    <a class="dropdown-item" href="{{ route('profile.edit') }}"><i
                            class="mdi mdi-account-circle text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Profile</span></a>
                    @endif
                    <!-- <a class="dropdown-item" href="apps-chat.html"><i
                            class="mdi mdi-message-text-outline text-muted font-size-16 align-middle me-1"></i>
                        <span class="align-middle">Messages</span></a> -->
                    <!-- <a class="dropdown-item" href="apps-kanban-board.html"><i
                            class="mdi mdi-calendar-check-outline text-muted font-size-16 align-middle me-1"></i>
                        <span class="align-middle">Taskboard</span></a> -->
                    <!-- <a class="dropdown-item" href="pages-faqs.html"><i
                            class="mdi mdi-lifebuoy text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Help</span></a> -->
                    <div class="dropdown-divider"></div>
                    <!-- <a class="dropdown-item" href="pages-profile.html"><i
                            class="mdi mdi-wallet text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Balance : <b>$6951.02</b></span></a> -->
                    <!-- <a class="dropdown-item d-flex align-items-center" href="user-settings.html"><i
                            class="mdi mdi-cog-outline text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Settings</span><span
                            class="badge badge-success-subtle ms-auto">New</span></a> -->
                    <!-- <a class="dropdown-item" href="auth-lockscreen-basic.html"><i
                            class="mdi mdi-lock text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Lock screen</span></a> -->
                    <form id="logout-form" method="POST" action="{{ route('logout') }}" style="display: none;">
                        @csrf
                    </form>

                    <a class="dropdown-item" href="javascript:void(0);"
                        onclick="document.getElementById('logout-form').submit();"><i
                            class="mdi mdi-logout text-muted font-size-16 align-middle me-1"></i><span
                            class="align-middle">Logout</span></a>

                    <!-- <a class="dropdown-item" href="auth-signout-basic.html"><i
                            class="mdi mdi-logout text-muted font-size-16 align-middle me-1"></i> <span
                            class="align-middle">Logout</span></a> -->
                </div>
            </div>
        </div>
    </div>
</header>

<script>
(function () {
    'use strict';

    // ── Notification Bell JS ─────────────────────────────────────────────
    const POLL_INTERVAL = 15000; // realtime: poll every 15s (only on pages that show the notification list)

    function timeAgo(dateStr) {
        const d = new Date(dateStr);
        const diff = Math.floor((Date.now() - d) / 1000);
        if (diff < 60)  return diff + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    }

    function renderNotifications(data) {
        const list      = document.getElementById('notificationList');
        const badge     = document.getElementById('notif-badge');
        const hdrCount  = document.getElementById('notif-header-count');
        const emptyEl   = document.getElementById('notif-empty');

        if (!list) return;

        const count = data.unread_count || 0;
        // Badge
        if (badge) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';
        }
        if (hdrCount) {
            hdrCount.textContent = count + ' unread';
            hdrCount.style.display = count > 0 ? 'inline-block' : 'none';
        }

        const notifications = data.notifications || [];
        if (notifications.length === 0) {
            if (emptyEl) emptyEl.style.display = 'block';
            list.querySelectorAll('.notif-item').forEach(el => el.remove());
            return;
        }
        if (emptyEl) emptyEl.style.display = 'none';

        // Rebuild list
        list.querySelectorAll('.notif-item').forEach(el => el.remove());
        notifications.forEach(function (n) {
            const isRead = !!n.read_at;
            const li = document.createElement('li');
            li.className = 'notif-item border-bottom';
            li.dataset.id = n.id;
            li.style.cssText = 'cursor:pointer;transition:background 0.15s;';
            if (!isRead) li.style.background = '#f0f4ff';
            li.innerHTML = `
                <div class="d-flex align-items-center px-3 gap-2" style="padding-top:5px;padding-bottom:5px;">
                    <div style="flex-shrink:0;width:22px;height:22px;border-radius:50%;
                        background:${isRead ? '#e5e7eb' : '#4f46e5'};
                        display:flex;align-items:center;justify-content:center;">
                        <i class="mdi mdi-bell" style="font-size:12px;color:${isRead ? '#9ca3af' : '#fff'};"></i>
                    </div>
                    <div style="flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3;">
                        <span style="font-size:0.8rem;font-weight:${isRead ? '400' : '600'};color:#111827;">${n.title}</span>
                        <span style="font-size:0.74rem;color:#6b7280;margin-left:6px;">${n.message}</span>
                    </div>
                    <div style="flex-shrink:0;font-size:0.68rem;color:#9ca3af;white-space:nowrap;">
                        ${timeAgo(n.created_at)}
                        ${!isRead ? '<span class="badge bg-primary ms-1" style="font-size:0.55rem;">New</span>' : ''}
                    </div>
                </div>`;

            li.addEventListener('click', function () {
                if (!n.read_at) {
                    fetch('/notifications/' + n.id + '/read', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Content-Type': 'application/json'
                        }
                    }).then(() => {
                        n.read_at = new Date().toISOString();
                        li.style.background = '';
                        li.querySelector('[style*="font-weight"]').style.fontWeight = '400';
                        fetchNotifications();
                    });
                }
            });

            list.appendChild(li);
        });
    }

    function fetchNotifications() {
        if (!document.getElementById('notificationList')) return;
        fetch('/notifications?limit=10')
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) renderNotifications(data); })
            .catch(function () {});
    }

    document.addEventListener('DOMContentLoaded', function () {
        fetchNotifications();
        setInterval(function () { if (!document.hidden) fetchNotifications(); }, POLL_INTERVAL);

        // ── Manual bell toggle (fully responsive) ──────────────────────
        const bellBtn      = document.getElementById('notif-bell-btn');
        const notifDropdown = document.getElementById('notif-dropdown');

        function positionDropdown() {
            const vw = window.innerWidth;
            const dropW = Math.min(360, vw - 20);
            notifDropdown.style.width = dropW + 'px';
            notifDropdown.style.right = '10px';
            notifDropdown.style.left  = 'auto';
            // position just below the header bar
            const btnRect = bellBtn.getBoundingClientRect();
            notifDropdown.style.top = (btnRect.bottom + 6) + 'px';
        }

        if (bellBtn && notifDropdown) {
            bellBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const isVisible = notifDropdown.style.display === 'block';
                if (isVisible) {
                    notifDropdown.style.display = 'none';
                } else {
                    positionDropdown();
                    notifDropdown.style.display = 'block';
                }
            });

            // close when clicking outside
            document.addEventListener('click', function (e) {
                if (!notifDropdown.contains(e.target) && e.target !== bellBtn) {
                    notifDropdown.style.display = 'none';
                }
            });

            // reposition on resize
            window.addEventListener('resize', function () {
                if (notifDropdown.style.display === 'block') positionDropdown();
            });
        }

        // ── Mark all read ──────────────────────────────────────────────
        const markAllBtn = document.getElementById('notif-mark-all-read');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                fetch('/notifications/read-all', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Content-Type': 'application/json'
                    }
                }).then(() => fetchNotifications());
            });
        }
    });
    // ────────────────────────────────────────────────────────────────────
})();
</script>

<script>
(function () {
    const btn = document.getElementById('panicTestBtn');
    if (!btn) return;
    btn.addEventListener('click', function () {
        if (btn.dataset.busy) return;
        if (!confirm('Send a TEST panic alert to all guards/users?\n\nThe message will say it is only a test, not a real emergency.')) return;
        btn.dataset.busy = '1';
        const label = btn.querySelector('span');
        const old = label.textContent;
        label.textContent = 'Sending...';
        fetch("{{ route('panic-test.send') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .then(r => r.json().then(d => ({ ok: r.ok, d })))
        .then(res => alert(res.ok && res.d.status ? res.d.message : 'Could not send the test alert.'))
        .catch(() => alert('Could not send the test alert.'))
        .finally(() => { label.textContent = old; delete btn.dataset.busy; });
    });
})();
</script>
