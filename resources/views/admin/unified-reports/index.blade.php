@extends('dashboardLayouts.main')
@section('title', 'Reports & Forms Listing')

@section('breadcrumbTitle', 'Reports & Forms Listing')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Reports & Forms</li>
@endsection

@section('content')
    @if(Auth::user()->role === 'Admin')
        <style>
            @if(!Auth::user()->hasAdminPermission('reports-forms', 'view'))
                .view_btn, a[title="Download PDF"] { display: none !important; }
            @endif
            @if(!Auth::user()->hasAdminPermission('reports-forms', 'update'))
                .editBtn { display: none !important; }
            @endif
        </style>
    @endif
    <div class="row">
        <div class="col-lg-12">
            <!-- Selection Card -->
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Select Report or Form</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Security Reports</label>
                            <select class="form-select select2"
                                onchange="window.location.href='{{ route('reports.all') }}?type=' + this.value">
                                <option value="">Choose a Security Report...</option>
                                <option value="general" {{ $type == 'general' ? 'selected' : '' }}>General Report</option>
                                <option value="incident" {{ $type == 'incident' ? 'selected' : '' }}>Incident Report</option>
                                <option value="disciplinary" {{ $type == 'disciplinary' ? 'selected' : '' }}>Disciplinary Form</option>
                                <option value="daily-shift" {{ $type == 'daily-shift' ? 'selected' : '' }}>Daily Shift Report</option>
                                <option value="fire-watch" {{ $type == 'fire-watch' ? 'selected' : '' }}>Fire Watch Report Form</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Forms</label>
                            <select class="form-select select2"
                                onchange="window.location.href='{{ route('reports.all') }}?type=' + this.value">
                                <option value="">Choose a Form...</option>
                                <option value="assessments" {{ $type == 'assessments' ? 'selected' : '' }}>Assessment Form</option>
                                <option value="vehicle-checklist" {{ $type == 'vehicle-checklist' ? 'selected' : '' }}>Daily Vehicle Checklist Form</option>
                                <option value="shift-adjustment" {{ $type == 'shift-adjustment' ? 'selected' : '' }}>Shift Adjustment Form</option>
                                <option value="request-form" {{ $type == 'request-form' ? 'selected' : '' }}>Request Form</option>
                            </select>
                        </div>
                    </div>

                    @if($type)
                        <hr>
                        <form id="filterForm" action="{{ route('reports.all') }}" method="GET" class="row">
                            <input type="hidden" name="type" value="{{ $type }}">
                            <div class="col-md-3 mb-3 d-flex flex-column">
                                <label for="user_id" class="form-label fw-bold">Employee</label>
                                <select name="user_id" id="user_id" class="form-select select2" onchange="this.form.submit()">
                                    <option value="">All Employees</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3 d-flex flex-column">
                                <label for="site_id" class="form-label fw-bold">Site</label>
                                <select name="site_id" id="site_id" class="form-select select2" onchange="this.form.submit()">
                                    <option value="">All Sites</option>
                                    @foreach($sites as $site)
                                        <option value="{{ $site->id }}" {{ request('site_id') == $site->id ? 'selected' : '' }}>
                                            {{ $site->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3 d-flex flex-column">
                                <label for="date_range" class="form-label fw-bold">Date Range</label>
                                <select name="date_range" id="date_range" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Time</option>
                                    <option value="today" {{ request('date_range') == 'today' ? 'selected' : '' }}>Today</option>
                                    <option value="yesterday" {{ request('date_range') == 'yesterday' ? 'selected' : '' }}>
                                        Yesterday</option>
                                    <option value="current_week" {{ request('date_range') == 'current_week' ? 'selected' : '' }}>
                                        Current Week</option>
                                    <option value="last_week" {{ request('date_range') == 'last_week' ? 'selected' : '' }}>Last
                                        Week</option>
                                    <option value="current_month" {{ request('date_range') == 'current_month' ? 'selected' : '' }}>Current Month</option>
                                    <option value="last_month" {{ request('date_range') == 'last_month' ? 'selected' : '' }}>Last
                                        Month</option>
                                    <option value="current_year" {{ request('date_range') == 'current_year' ? 'selected' : '' }}>
                                        Current Year</option>
                                    <option value="last_year" {{ request('date_range') == 'last_year' ? 'selected' : '' }}>Last
                                        Year</option>
                                </select>
                            </div>
                            @if($type == 'vehicle-checklist')
                                <div class="col-md-3 mb-3 d-flex flex-column">
                                    <label for="document_status" class="form-label fw-bold">Document Status</label>
                                    <select name="document_status" id="document_status" class="form-select"
                                        onchange="this.form.submit()">
                                        <option value="">All</option>
                                        <option value="uploaded" {{ request('document_status') == 'uploaded' ? 'selected' : '' }}>
                                            Uploaded</option>
                                        <option value="not_uploaded" {{ request('document_status') == 'not_uploaded' ? 'selected' : '' }}>Not Uploaded</option>
                                    </select>
                                </div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>

            @if($type)
                <!-- Data Card -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{{ ucwords(str_replace('-', ' ', $type)) }} Data</h4>
                    </div>
                    <div class="card-body">
                        <div id="report-data" class="table-responsive" aria-live="polite">
                            @include('admin.unified-reports.partials.table')
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
<script>
    $(function () {
        const reportData = $('#report-data');
        const filterForm = $('#filterForm');

        function loadReportPage(url, updateHistory = true) {
            reportData.addClass('opacity-50 pe-none').attr('aria-busy', 'true');

            $.ajax({
                url: url,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function (html) {
                reportData.html(html);

                if (updateHistory) {
                    window.history.pushState({}, '', url);
                }
            }).fail(function () {
                // Keep the listing usable if an AJAX request is interrupted or fails.
                window.location.assign(url);
            }).always(function () {
                reportData.removeClass('opacity-50 pe-none').removeAttr('aria-busy');
            });
        }

        // Every pagination link is generated with the active type and filters by
        // Laravel's withQueryString(), so the next page always matches this listing.
        $(document).on('click', '#report-data .server-pagination a', function (event) {
            event.preventDefault();
            loadReportPage(this.href);
        });

        // Filters also refresh only the records area and always start from page 1.
        filterForm.on('submit', function (event) {
            event.preventDefault();
            const url = new URL(this.action, window.location.origin);
            const params = new URLSearchParams($(this).serialize());
            params.delete('page');
            url.search = params.toString();
            loadReportPage(url.toString());
        });

        window.addEventListener('popstate', function () {
            loadReportPage(window.location.href, false);
        });

        // Select All Checkbox Handler
        $(document).on('change', '#selectAll', function () {
            const isChecked = $(this).is(':checked');
            $('.record-checkbox').prop('checked', isChecked);
            toggleBulkDeleteBtn();
        });

        // Individual Record Checkbox Handler
        $(document).on('change', '.record-checkbox', function () {
            const total = $('.record-checkbox').length;
            const checked = $('.record-checkbox:checked').length;
            $('#selectAll').prop('checked', total > 0 && total === checked);
            toggleBulkDeleteBtn();
        });

        function toggleBulkDeleteBtn() {
            const count = $('.record-checkbox:checked').length;
            const btn = $('#bulkDeleteBtn');
            if (count > 0) {
                btn.prop('disabled', false).html(`<i class="mdi mdi-trash-can-outline me-1"></i> Delete Selected (${count})`);
            } else {
                btn.prop('disabled', true).html('<i class="mdi mdi-trash-can-outline me-1"></i> Delete Selected');
            }
        }
    });
</script>
@endsection
