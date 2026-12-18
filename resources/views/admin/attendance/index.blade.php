@extends('dashboardLayouts.main')
@section('title', 'Attendance Management')

@section('breadcrumbTitle', 'Attendance Listing')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Attendance</li>
@endsection

@section('content')
@php $canDeleteAttendance = auth()->user()->hasAdminPermission('attendance','delete'); @endphp
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title shine">Filters</h4>
                @if(count($attendances) > 0)
                <div class="export-buttons">
                    <form action="{{ route('attendance.export.excel') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="attendance_ids" value="{{ $attendances->pluck('id')->implode(',') }}">
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="mdi mdi-file-excel"></i> Export Excel
                        </button>
                    </form>
                    <form action="{{ route('attendance.export.pdf') }}" method="POST" class="d-inline ms-2">
                        @csrf
                        <input type="hidden" name="attendance_ids" value="{{ $attendances->pluck('id')->implode(',') }}">
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="mdi mdi-file-pdf"></i> Export PDF
                        </button>
                    </form>
                </div>
                @endif
            </div>
            <div class="card-body">
                <form id="filterForm" action="{{ route('attendance.index') }}" method="GET" class="row">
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
                                    {{ $site->name }} ({{ $site->company->name ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 d-flex flex-column">
                        <label for="date_filter" class="form-label fw-bold">Date Range</label>
                        <select name="date_filter" id="date_filter" class="form-select" onchange="this.form.submit()">
                            <option value="">All Time</option>
                            <option value="today" {{ request('date_filter') == 'today' ? 'selected' : '' }}>Today</option>
                            <option value="yesterday" {{ request('date_filter') == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                            <option value="current_week" {{ request('date_filter') == 'current_week' ? 'selected' : '' }}>Current Week</option>
                            <option value="last_week" {{ request('date_filter') == 'last_week' ? 'selected' : '' }}>Last Week</option>
                            <option value="current_month" {{ request('date_filter') == 'current_month' ? 'selected' : '' }}>Current Month</option>
                            <option value="last_month" {{ request('date_filter') == 'last_month' ? 'selected' : '' }}>Last Month</option>
                            <option value="current_year" {{ request('date_filter') == 'current_year' ? 'selected' : '' }}>Current Year</option>
                            <option value="last_year" {{ request('date_filter') == 'last_year' ? 'selected' : '' }}>Last Year</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3 d-flex flex-column">
                        <label for="date_filter" class="form-label fw-bold">Status</label>
                        <select name="status" id="date_filter" class="form-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Clocked In (Active)</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Clocked Out (Completed)</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        @php
            $totalMinutes = 0;
            foreach($attendances as $attendance) {
                if($attendance->clock_in_at && $attendance->clock_out_at) {
                    $diff = $attendance->clock_in_at->diff($attendance->clock_out_at);
                    $minutes = ($diff->h * 60) + $diff->i + ($diff->days * 24 * 60);
                    $totalMinutes += $minutes + ($attendance->manual_adjustment ?? 0);
                }
            }
            $totalHours = floor($totalMinutes / 60);
            $totalMins = $totalMinutes % 60;
        @endphp

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title shine">Attendance Table</h4>
                <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
                @if($canDeleteAttendance)
                <form id="bulkDeleteForm" action="{{ route('attendance.bulkDelete') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" id="bulkDeleteBtn" class="btn btn-danger btn-sm" disabled>
                        <i class="mdi mdi-trash-can-outline me-1"></i> Delete Selected
                    </button>
                </form>
                @endif
                <div class="total-hours-badge">
                    <h5 class="mb-0">Total Hours: <span class="badge bg-primary" style="font-size: 1.1rem;">{{ $totalHours }}h {{ $totalMins }}m</span></h5>
                </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="custom-table" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                @if($canDeleteAttendance)<th width="30"><input type="checkbox" id="selectAll"></th>@endif
                                <th>Employee</th>
                                <th>Site (Company)</th>
                                <th>Shift Name</th>
                                <th>Clock In</th>
                                <th>Clock Out</th>
                                <th>Adj (mins)</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attendances as $attendance)
                            <tr>
                                @if($canDeleteAttendance)<td><input type="checkbox" class="row-check" value="{{ $attendance->id }}"></td>@endif
                                <td>
                                    <strong>{{ $attendance->user->name }}</strong><br>
                                    <small class="text-muted">{{ $attendance->user->email }}</small>
                                </td>
                                <td>
                                    {{ $attendance->shift->site->name ?? 'N/A' }}<br>
                                    <small class="text-muted">({{ $attendance->shift->site->company->name ?? 'N/A' }})</small>
                                </td>
                                <td>{{ $attendance->shift->shift_name ?? 'N/A' }}</td>
                                <td>
                                    {{ $attendance->clock_in_at ? $attendance->clock_in_at->format('Y-m-d H:i') : 'N/A' }}
                                    @if($attendance->clock_in_latitude)
                                        <br><small class="text-info"><i class="mdi mdi-map-marker"></i> Lat: {{ round($attendance->clock_in_latitude, 4) }}, Lng: {{ round($attendance->clock_in_longitude, 4) }}</small>
                                    @endif
                                    @if(!empty($attendance->clock_in_image))
                                        @php $ciImg = \Illuminate\Support\Str::startsWith($attendance->clock_in_image, ['http://','https://']) ? $attendance->clock_in_image : asset('storage/'.ltrim(str_replace('storage/','',$attendance->clock_in_image),'/')); @endphp
                                        <br><img src="{{ $ciImg }}" alt="Clock In Photo" class="attendance-img-thumb mt-1" data-img="{{ $ciImg }}" style="width:48px;height:48px;object-fit:cover;border-radius:6px;cursor:pointer;border:1px solid #ddd;">
                                    @endif
                                </td>
                                <td>
                                    {{ $attendance->clock_out_at ? $attendance->clock_out_at->format('Y-m-d H:i') : '-' }}
                                    @if($attendance->clock_out_latitude)
                                        <br><small class="text-info"><i class="mdi mdi-map-marker"></i> Lat: {{ round($attendance->clock_out_latitude, 4) }}, Lng: {{ round($attendance->clock_out_longitude, 4) }}</small>
                                    @endif
                                    @if(!empty($attendance->clock_out_image))
                                        @php $coImg = \Illuminate\Support\Str::startsWith($attendance->clock_out_image, ['http://','https://']) ? $attendance->clock_out_image : asset('storage/'.ltrim(str_replace('storage/','',$attendance->clock_out_image),'/')); @endphp
                                        <br><img src="{{ $coImg }}" alt="Clock Out Photo" class="attendance-img-thumb mt-1" data-img="{{ $coImg }}" style="width:48px;height:48px;object-fit:cover;border-radius:6px;cursor:pointer;border:1px solid #ddd;">
                                    @endif
                                </td>
                                <td>
                                    {{ $attendance->manual_adjustment ?? 0 }}m
                                    @if($attendance->admin_note)
                                        <br><small class="text-info" title="{{ $attendance->admin_note }}"><i class="mdi mdi-information-outline"></i> Note</small>
                                    @endif
                                </td>
                                <td>
                                    @if($attendance->clock_in_at && $attendance->clock_out_at)
                                        @php
                                            $diff = $attendance->clock_in_at->diff($attendance->clock_out_at);
                                            $mins = ($diff->h * 60) + $diff->i + ($diff->days * 24 * 60) + ($attendance->manual_adjustment ?? 0);
                                            $h = floor($mins / 60);
                                            $m = $mins % 60;
                                            echo "{$h}h {$m}m";
                                        @endphp
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($attendance->status == 'active')
                                        <span class="badge bg-success">Clocked In</span>
                                    @else
                                        <span class="badge bg-secondary">Completed</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-primary btn-sm edit-adjustment" 
                                            data-id="{{ $attendance->id }}" 
                                            data-adjustment="{{ $attendance->manual_adjustment ?? 0 }}"
                                            data-note="{{ $attendance->admin_note ?? '' }}"
                                            data-bs-toggle="modal" data-bs-target="#adjustmentModal">
                                        <i class="mdi mdi-clock-edit"></i>
                                    </button>
@if(auth()->user()->hasAdminPermission('attendance','delete'))
                                    <a href="{{ route('attendance.delete', $attendance->id) }}" class="bin-button ml-1" data-bs-toggle="tooltip" title="Delete Attendance" onclick="return confirm('Are you sure you want to delete this attendance record?')">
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
                                <td colspan="{{ $canDeleteAttendance ? 10 : 9 }}" class="text-center">No attendance records found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Adjustment Modal -->
<div class="modal fade" id="adjustmentModal" tabindex="-1" aria-labelledby="adjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('attendance.updateAdjustment') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adjustmentModalLabel">Adjust Attendance Time</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="attendance_id" id="modal_attendance_id">
                    <div class="mb-3">
                        <label for="manual_adjustment" class="form-label">Adjustment (Minutes)</label>
                        <input type="number" class="form-control" name="manual_adjustment" id="modal_manual_adjustment" required>
                        <small class="text-muted">Use positive values to add time (e.g., 30) and negative values to subtract (e.g., -15).</small>
                    </div>
                    <div class="mb-3">
                        <label for="admin_note" class="form-label">Admin Note</label>
                        <textarea class="form-control" name="admin_note" id="modal_admin_note" rows="3" placeholder="Reason for adjustment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Photo Preview Modal -->
<div class="modal fade" id="attendanceImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Attendance Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="attendanceImagePreview" alt="Attendance Photo" style="max-width:100%;max-height:70vh;border-radius:8px;">
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Auto-submit form when Select2 values change
        $('.select2').on('change', function() {
            $('#filterForm').submit();
        });

        // Attendance photo preview
        $(document).on('click', '.attendance-img-thumb', function() {
            $('#attendanceImagePreview').attr('src', $(this).data('img'));
            var modalEl = document.getElementById('attendanceImageModal');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        // ───── bulk select / delete ─────
        const $table = $('#custom-table');
        const rowBoxes = function () {
            // include rows on other DataTables pages (detached from the DOM)
            if ($.fn.dataTable && $.fn.dataTable.isDataTable($table)) {
                return $($table.DataTable().rows({ search: 'applied' }).nodes()).find('input.row-check');
            }
            return $table.find('tbody input.row-check');
        };
        const allRowBoxes = function () {
            if ($.fn.dataTable && $.fn.dataTable.isDataTable($table)) {
                return $($table.DataTable().rows().nodes()).find('input.row-check');
            }
            return $table.find('tbody input.row-check');
        };
        const syncBulk = function () {
            const $all = rowBoxes();
            const checked = $all.filter(':checked').length;
            const master = document.getElementById('selectAll');
            if (master) {
                master.checked = $all.length > 0 && checked === $all.length;
                master.indeterminate = checked > 0 && checked < $all.length;
            }
            const total = allRowBoxes().filter(':checked').length;
            $('#bulkDeleteBtn').prop('disabled', total === 0)
                .html('<i class="mdi mdi-trash-can-outline me-1"></i> Delete Selected' + (total ? ' (' + total + ')' : ''));
        };

        $(document).on('change', '#selectAll', function () {
            rowBoxes().prop('checked', this.checked);
            this.indeterminate = false;
            syncBulk();
        });
        $(document).on('change', 'input.row-check', syncBulk);
        $table.on('draw.dt', syncBulk);

        $('#bulkDeleteForm').on('submit', function (e) {
            const $checked = allRowBoxes().filter(':checked');
            if (!$checked.length) { e.preventDefault(); return; }
            if (!confirm('Delete ' + $checked.length + ' selected attendance record(s)? Their clock in / clock out photos will be removed too.')) {
                e.preventDefault();
                return;
            }
            const form = this;
            $(form).find('input[name="ids[]"]').remove();
            $checked.each(function () {
                $('<input type="hidden" name="ids[]">').val(this.value).appendTo(form);
            });
        });

        // Edit adjustment button handler
        $('.edit-adjustment').on('click', function() {
            var id = $(this).data('id');
            var adjustment = $(this).data('adjustment');
            var note = $(this).data('note');
            $('#modal_attendance_id').val(id);
            $('#modal_manual_adjustment').val(adjustment);
            $('#modal_admin_note').val(note);
        });
    });
</script>
@endsection
