@extends('dashboardLayouts.main')
@section('title', 'Invoices')

@section('breadcrumbTitle', 'Invoice Listing')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Invoices</li>
@endsection

@section('content')
<style>
    .stat-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 10px 12px;
        text-align: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
    }
    .stat-card .stat-value {
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 0;
    }
    .stat-card .stat-label {
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 2px;
    }
    .stat-card .stat-count {
        font-size: 0.85rem;
        color: #6b7280;
        font-weight: 500;
    }
    
    .invoice-control-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 12px;
    }

    .status-badge-active {
        background-color: #e0f2fe;
        color: #0284c7;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .status-badge-overdue {
        background-color: #fee2e2;
        color: #ef4444;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .status-badge-paid {
        background-color: #d1fae5;
        color: #10b981;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .status-badge-waiting {
        background-color: #fef3c7;
        color: #d97706;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 6px;
        white-space: nowrap;
    }
    .status-badge-draft {
        background-color: #f3f4f6;
        color: #6b7280;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .btn-create-invoice {
        background-color: #2563eb;
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 16px;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
    }
    .btn-create-invoice:hover {
        background-color: #1d4ed8;
        color: #ffffff;
    }
</style>

@php
    function formatStatAmount($num) {
        if ($num >= 1000000) {
            return '$ ' . number_format($num / 1000000, 1) . 'M';
        } elseif ($num >= 1000) {
            return '$ ' . number_format($num / 1000, 1) . 'K';
        }
        return '$ ' . number_format($num, 2);
    }
@endphp

<div class="row mb-2">
    <div class="col-12">
        <div class="card shadow-sm border-0 rounded-3 mb-0">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-primary">{{ formatStatAmount($totalInvoicesSum) }}</div>
                            <div class="stat-label text-primary">Total Invoices</div>
                            <div class="stat-count">{{ $totalInvoicesCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-info">{{ formatStatAmount($activeSum) }}</div>
                            <div class="stat-label text-info">Active / Pending</div>
                            <div class="stat-count">{{ $activeCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-warning">{{ formatStatAmount($waitingSum) }}</div>
                            <div class="stat-label text-warning">Waiting For PO</div>
                            <div class="stat-count">{{ $waitingCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-danger">{{ formatStatAmount($totalOverdueSum) }}</div>
                            <div class="stat-label text-danger">Overdue</div>
                            <div class="stat-count">{{ $totalOverdueCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-success">{{ formatStatAmount($paidSum) }}</div>
                            <div class="stat-label text-success">Paid</div>
                            <div class="stat-count">{{ $paidCount }}</div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="stat-card">
                            <div class="stat-value text-secondary">{{ formatStatAmount($draftSum) }}</div>
                            <div class="stat-label text-secondary">Draft</div>
                            <div class="stat-count">{{ $draftCount }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-check-all me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-alert-circle me-2"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @php
                    $filterKeys = ['search','status','customer_id','company_id','site_id','invoice_from','invoice_to','due_from','due_to','min_amount','max_amount','email_status'];
                    $activeFilters = collect($filterKeys)->filter(fn ($k) => request()->filled($k))->count();
                @endphp
                <div class="invoice-control-bar">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-outline-primary btn-sm rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#invoiceFilters" aria-expanded="{{ $activeFilters ? 'true' : 'false' }}" aria-controls="invoiceFilters">
                            <i class="mdi mdi-filter-variant me-1"></i> Filters
                            @if($activeFilters)<span class="badge bg-primary ms-1">{{ $activeFilters }}</span>@endif
                        </button>
                        @if($activeFilters)
                        <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="mdi mdi-close me-1"></i> Clear</a>
                        @endif
                    </div>
                    @if(Auth::user()->hasAdminPermission('invoices', 'list'))
                    <div class="d-flex align-items-center gap-2 ms-auto me-2">
                        <a href="{{ route('invoices.exportExcel') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 js-invoice-export" data-base="{{ route('invoices.exportExcel') }}" title="Export to Excel (selected rows, or all rows matching the filters)">
                            <i class="mdi mdi-file-excel me-1"></i> Excel
                        </a>
                        <a href="{{ route('invoices.exportPdf') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 js-invoice-export" data-base="{{ route('invoices.exportPdf') }}" title="Export to PDF (selected rows, or all rows matching the filters)">
                            <i class="mdi mdi-file-pdf-box me-1"></i> PDF
                        </a>
                    </div>
                    @endif
                    @if(Auth::user()->hasAdminPermission('invoices', 'create'))
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('invoices.create') }}" class="btn-create-invoice">
                            <i class="fa fa-plus"></i> Create Invoice
                        </a>
                    </div>
                    @endif
                </div>
                <div class="collapse {{ $activeFilters ? 'show' : '' }}" id="invoiceFilters">
                <form method="GET" action="{{ route('invoices.index') }}" class="border rounded-3 p-2 mb-2" style="background:#f9fafb;">
                    <div class="row g-2">
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Search</label>
                            <input type="text" placeholder="Invoice no, title, PO, customer..." name="search" value="{{ request('search') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All statuses</option>
                                @foreach(['active' => 'Active / Pending', 'waiting_for_po' => 'Waiting For PO', 'overdue' => 'Overdue', 'paid' => 'Paid', 'draft' => 'Draft'] as $val => $label)
                                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Customer</label>
                            <select name="customer_id" class="form-select form-select-sm">
                                <option value="">All customers</option>
                                @foreach($filterCustomers as $o)
                                    <option value="{{ $o->id }}" @selected((string) request('customer_id') === (string) $o->id)>{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Company</label>
                            <select name="company_id" class="form-select form-select-sm">
                                <option value="">All companies</option>
                                @foreach($filterCompanies as $o)
                                    <option value="{{ $o->id }}" @selected((string) request('company_id') === (string) $o->id)>{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Site</label>
                            <select name="site_id" class="form-select form-select-sm">
                                <option value="">All sites</option>
                                @foreach($filterSites as $o)
                                    <option value="{{ $o->id }}" @selected((string) request('site_id') === (string) $o->id)>{{ $o->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Email</label>
                            <select name="email_status" class="form-select form-select-sm">
                                <option value="">All</option>
                                <option value="sent" @selected(request('email_status') === 'sent')>Email sent</option>
                                <option value="not_sent" @selected(request('email_status') === 'not_sent')>Not sent</option>
                            </select>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Invoice date - from</label>
                            <input type="date" name="invoice_from" value="{{ request('invoice_from') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Invoice date - to</label>
                            <input type="date" name="invoice_to" value="{{ request('invoice_to') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Due date - from</label>
                            <input type="date" name="due_from" value="{{ request('due_from') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Due date - to</label>
                            <input type="date" name="due_to" value="{{ request('due_to') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Min total ($)</label>
                            <input type="number" step="0.01" min="0" name="min_amount" value="{{ request('min_amount') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label small mb-1">Max total ($)</label>
                            <input type="number" step="0.01" min="0" name="max_amount" value="{{ request('max_amount') }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mt-2 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-filter me-1"></i> Apply</button>
                        <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-refresh me-1"></i> Reset</a>
                    </div>
                </form>
                </div>

                <div class="table-responsive">
                    <table id="custom-table" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th width="30"><input type="checkbox" id="selectAll"></th>
                                <th>Date</th>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>PO/SO Number</th>
                                <th>Total</th>
                                <th>Amount Due</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Last Email</th>
                                <th width="80">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices as $invoice)
                            <tr>
                                <td><input type="checkbox" name="selected_invoices[]" value="{{ $invoice->id }}"></td>
                                <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('M d, Y') }}</td>
                                <td class="fw-bold text-dark">
                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="text-decoration-none text-dark">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td>
                                    {{ $invoice->customer?->name ?: ($invoice->company?->name ?: 'N/A') }}
                                    @if($invoice->site)
                                        <br><small class="text-muted"><i class="fa fa-map-marker-alt me-1"></i>{{ $invoice->site->name }}</small>
                                    @endif
                                </td>
                                <td>{{ $invoice->po_so_number ?: '-' }}</td>
                                <td class="fw-semibold">$ {{ number_format($invoice->total, 2) }}</td>
                                <td class="fw-semibold text-danger">$ {{ number_format($invoice->amount_due, 2) }}</td>
                                <td>{{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}</td>
                                <td>
                                    @php $st = strtolower($invoice->calculated_status); @endphp
                                    @if($st === 'paid')
                                        <span class="status-badge-paid">Paid</span>
                                    @elseif($st === 'draft')
                                        <span class="status-badge-draft">Draft</span>
                                    @elseif($st === 'overdue')
                                        <span class="status-badge-overdue">Overdue</span>
                                    @elseif($st === 'waiting_for_po')
                                        <span class="status-badge-waiting">Waiting For PO</span>
                                    @else
                                        <span class="status-badge-active">Active</span>
                                    @endif
                                </td>
                                <td data-order="{{ $invoice->last_emailed_at?->timestamp ?? 0 }}">
                                    @if($invoice->last_emailed_at)
                                        <span class="text-success fw-semibold"><i class="mdi mdi-email-check-outline me-1"></i>Sent</span>
                                        <div class="small">{{ $invoice->last_emailed_at->format('M d, Y h:i A') }}</div>
                                        @if($invoice->last_emailed_to)
                                            <div class="small text-muted">{{ $invoice->last_emailed_to }}</div>
                                        @endif
                                    @else
                                        <span class="badge bg-light text-muted border"><i class="mdi mdi-email-off-outline me-1"></i>Not sent</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group" aria-label="Invoice Actions">
                                        @if(Auth::user()->hasAdminPermission('invoices', 'view'))
                                        <a class="text-decoration-none text-dark me-2" href="{{ route('invoices.show', $invoice->id) }}" data-bs-toggle="tooltip" title="View Invoice">
                                            <button class="view_btn">
                                            </button>
                                        </a>
                                        <a class="text-decoration-none text-dark me-2" href="{{ route('invoices.downloadPdf', $invoice->id) }}" data-bs-toggle="tooltip" title="Download PDF">
                                            <button class="btn btn-sm btn-danger d-flex align-items-center justify-content-center" style="width: 1.875rem; height: 1.875rem; padding: 0; border-radius: 7px;" type="button">
                                                <i data-feather="file-text" style="width: 14px; height: 14px;"></i>
                                            </button>
                                        </a>
                                        <a class="text-decoration-none text-dark me-2" href="{{ route('invoices.sendEmail', $invoice->id) }}" data-bs-toggle="tooltip" title="Send Email to Customer" onclick="return confirm('Send invoice email to {{ $invoice->customer?->email ?: ($invoice->company?->email ?: 'customer') }}?')">
                                            <button class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 1.875rem; height: 1.875rem; padding: 0; border-radius: 7px; background-color: #2563eb; border-color: #2563eb;" type="button">
                                                <i data-feather="mail" style="width: 14px; height: 14px;"></i>
                                            </button>
                                        </a>
                                        @endif
                                        @if(Auth::user()->hasAdminPermission('invoices', 'create'))
                                        <form method="POST" action="{{ route('invoices.duplicateCreate', $invoice->id) }}" class="d-inline me-2" onsubmit="return confirm('Create a duplicate of invoice {{ $invoice->invoice_number }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-warning d-flex align-items-center justify-content-center" style="width: 1.875rem; height: 1.875rem; padding: 0; border-radius: 7px;" data-bs-toggle="tooltip" title="Duplicate Invoice">
                                                <i data-feather="copy" style="width: 14px; height: 14px; color:#fff;"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @if(Auth::user()->hasAdminPermission('invoices', 'update'))
                                        <a class="text-decoration-none me-2 text-dark ml-1" href="{{ route('invoices.edit', $invoice->id) }}" data-bs-toggle="tooltip" title="Edit Invoice">
                                            <button class="editBtn">
                                                <svg height="1em" viewBox="0 0 512 512">
                                                    <path d="M410.3 231l11.3-11.3-33.9-33.9-62.1-62.1L291.7 89.8l-11.3 11.3-22.6 22.6L58.6 322.9c-10.4 10.4-18 23.3-22.2 37.4L1 480.7c-2.5 8.4-.2 17.5 6.1 23.7s15.3 8.5 23.7 6.1l120.3-35.4c14.1-4.2 27-11.8 37.4-22.2L387.7 253.7 410.3 231zM160 399.4l-9.1 22.7c-4 3.1-8.5 5.4-13.3 6.9L59.4 452l23-78.1c1.4-4.9 3.8-9.4 6.9-13.3l22.7-9.1v32c0 8.8 7.2 16 16 16h32zM362.7 18.7L348.3 33.2 325.7 55.8 314.3 67.1l33.9 33.9 62.1 62.1 33.9 33.9 11.3-11.3 22.6-22.6 14.5-14.5c25-25 25-65.5 0-90.5L453.3 18.7c-25-25-65.5-25-90.5 0zm-47.4 168l-144 144c-6.2 6.2-16.4 6.2-22.6 0s-6.2-16.4 0-22.6l144-144c6.2-6.2 16.4-6.2 22.6 0s6.2 16.4 0 22.6z"></path>
                                                </svg>
                                            </button>
                                        </a>
                                        @endif
                                        @if(Auth::user()->hasAdminPermission('invoices', 'delete'))
                                        <a href="{{ route('invoices.delete', $invoice->id) }}" class="bin-button ml-1" data-bs-toggle="tooltip" title="Delete Invoice" onclick="return confirm('Are you sure you want to delete this invoice?')">
                                            <svg class="bin-top" viewBox="0 0 39 7" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <line y1="5" x2="39" y2="5" stroke="white" stroke-width="4"></line>
                                                <line x1="12" y1="1.5" x2="26.0357" y2="1.5" stroke="white" stroke-width="3"></line>
                                            </svg>
                                            <svg class="bin-bottom" viewBox="0 0 33 39" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <mask id="path-1-inside-1_8_19" fill="white">
                                                    <path d="M0 0H33V35C33 37.2091 31.2091 39 29 39H4C1.79086 39 0 37.2091 0 35V0Z"></path>
                                                </mask>
                                                <path d="M0 0H33H0ZM37 35C37 39.4183 33.4183 43 29 43H4C-0.418278 43 -4 39.4183 -4 35H4H29H37ZM4 43C-0.418278 43 -4 39.4183 -4 35V0H4V35V43ZM37 0V35C37 39.4183 33.4183 43 29 43V35V0H37Z" fill="white" mask="url(#path-1-inside-1_8_19)"></path>
                                                <path d="M12 6L12 29" stroke="white" stroke-width="4"></path>
                                                <path d="M21 6V29" stroke="white" stroke-width="4"></path>
                                            </svg>
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    <i class="fa fa-file-invoice fa-2x mb-2 d-block text-secondary"></i>
                                    No invoices found. <a href="{{ route('invoices.create') }}">Create your first invoice</a>.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        const $table = $('#custom-table');
        const rowBoxes = function () {
            // Include rows on other DataTables pages (they are detached from the DOM)
            if ($.fn.dataTable && $.fn.dataTable.isDataTable($table)) {
                return $($table.DataTable().rows({ search: 'applied' }).nodes()).find('input[name="selected_invoices[]"]');
            }
            return $table.find('tbody input[name="selected_invoices[]"]');
        };
        const syncMaster = function () {
            const $all = rowBoxes();
            const checked = $all.filter(':checked').length;
            const master = document.getElementById('selectAll');
            if (!master) return;
            master.checked = $all.length > 0 && checked === $all.length;
            master.indeterminate = checked > 0 && checked < $all.length;
        };

        $(document).on('change', '#selectAll', function () {
            rowBoxes().prop('checked', this.checked);
            this.indeterminate = false;
        });
        $(document).on('change', 'input[name="selected_invoices[]"]', syncMaster);
        $table.on('draw.dt', syncMaster);

        // Export buttons: respect current filters + selected rows (or the DataTables search result)
        $(document).on('click', '.js-invoice-export', function (e) {
            e.preventDefault();
            let ids = [];
            const boxName = 'input[name="selected_invoices[]"]';
            if ($.fn.dataTable && $.fn.dataTable.isDataTable($table)) {
                const dt = $table.DataTable();
                const allNodes = $(dt.rows().nodes()).find(boxName);
                const shown = $(dt.rows({ search: 'applied' }).nodes()).find(boxName);
                const checked = allNodes.filter(':checked');
                if (checked.length) ids = checked.map(function () { return this.value; }).get();
                else if (shown.length !== allNodes.length) ids = shown.map(function () { return this.value; }).get();
            } else {
                ids = $table.find(boxName + ':checked').map(function () { return this.value; }).get();
            }
            const params = new URLSearchParams(window.location.search);
            if (ids.length) params.set('ids', ids.join(','));
            window.location.href = $(this).data('base') + '?' + params.toString();
        });
    });
</script>
@endsection
