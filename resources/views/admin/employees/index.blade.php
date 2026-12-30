@extends('dashboardLayouts.main')
@section('title', 'Manage Employees')

@section('breadcrumbTitle', 'Employee Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Employees</li>
@endsection

@section('content')
@php
    $authUser = auth()->user();
    $canAssignSites   = $authUser->hasAdminPermission('employee-assign-sites', 'list');
    $canAssignSitesSave = $authUser->hasAdminPermission('employee-assign-sites', 'update');
    $canShifts        = $authUser->hasAdminPermission('employee-shifts', 'list');
    $canShiftSave     = $authUser->hasAdminPermission('employee-shifts', 'update');
    $canShiftAdd      = $authUser->hasAdminPermission('employee-shifts', 'create');
    $canShiftRemove   = $authUser->hasAdminPermission('employee-shifts', 'delete');
    $canShiftPrev     = $authUser->hasAdminPermission('employee-shifts-previous', 'list');
    $canShiftNext     = $authUser->hasAdminPermission('employee-shifts-next', 'list');
    $canOffer         = $authUser->hasAdminPermission('employee-offer-letter', 'list');
    $canOfferSave     = $authUser->hasAdminPermission('employee-offer-letter', 'update');
    $canPaySlip       = $authUser->hasAdminPermission('employee-pay-slip', 'list');
    $canPaySlipSave   = $authUser->hasAdminPermission('employee-pay-slip', 'update');

    // Filter options come from the listed employees ("calgary" and "Calgary" are one option)
    $filterOptions = fn ($values) => $values->map(fn ($v) => trim((string) $v))->filter()
        ->sortByDesc(fn ($v) => $v)->keyBy(fn ($v) => Str::lower($v))
        ->map(fn ($v) => Str::ucfirst($v))->sortKeys();
    $employeeFilters = [
        'role'        => ['All roles', $filterOptions($employees->pluck('user.role'))],
        'designation' => ['All designations', $filterOptions($employees->pluck('user.candidate.designation'))],
        'city'        => ['All cities', $filterOptions($employees->pluck('user.candidate.city'))],
        'status'      => ['All statuses', ['active' => 'Active', 'inactive' => 'Inactive']],
        'profile'     => ['Any profile %', ['0-49' => 'Below 50%', '50-79' => '50% - 79%', '80-99' => '80% - 99%', '100-100' => 'Complete (100%)']],
        'email'       => ['Email: all', ['sent' => 'Email sent', 'not-sent' => 'Email not sent']],
    ];
    $filterLabels = ['role' => 'Role', 'designation' => 'Designation', 'city' => 'City', 'status' => 'Status', 'profile' => 'Profile complete', 'email' => 'Email sent'];
@endphp
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h4 class="fw-bold mb-1">Elite Personnel</h4>
                            <p class="text-muted mb-0">Total of {{ count($employees) }} registered employees & guards.</p>
                        </div>
@if(auth()->user()->hasAdminPermission('employees','create'))
                        <a href="{{ route('employees.create') }}"
                            class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i data-feather="plus" class="me-1"></i> Add Employee
                        </a>
@endif
                    </div>

                    <div id="employeeFilters" class="row g-2 align-items-end mb-4">
                        @foreach($employeeFilters as $key => [$allLabel, $options])
                            @continue(count($options) === 0)
                            <div class="col-6 col-md-4 col-xl-2">
                                <label class="form-label small fw-bold text-muted mb-1" for="filter-{{ $key }}">{{ $filterLabels[$key] }}</label>
                                <select id="filter-{{ $key }}" data-filter="{{ $key }}" class="form-select rounded-3">
                                    <option value="">{{ $allLabel }}</option>
                                    @foreach($options as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <div class="col-12 d-flex align-items-center gap-3">
                            <span class="text-muted small" id="employeeFilterCount" aria-live="polite"></span>
                            <button type="button" class="btn btn-sm btn-light rounded-pill px-3" id="employeeFilterReset" hidden>Clear filters</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="custom-table" class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Phone</th>
                                    <th>Profile Complete</th>
                                    <!-- <th>Assigned Sites</th> -->
                                    <!-- <th>Joining Date</th> -->
                                    <th>Status</th>
                                    <th class="text-center">Email Sent</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($employees as $employee)
                                    @php
                                        $weeklyNote = '';
                                        if ($employee->user && $employee->user->schedules->isNotEmpty()) {
                                            $weeklyNote = $employee->user->schedules->where('notes', '!=', null)->where('notes', '!=', '')->first()->notes ?? '';
                                        }
                                    @endphp
                                    <tr data-role="{{ Str::lower(trim((string) $employee->user->role)) }}"
                                        data-designation="{{ Str::lower(trim((string) $employee->user->candidate?->designation)) }}"
                                        data-city="{{ Str::lower(trim((string) $employee->user->candidate?->city)) }}"
                                        data-status="{{ $employee->status ? 'active' : 'inactive' }}"
                                        data-profile="{{ $employee->user->profile_completion['percentage'] }}"
                                        data-email="{{ $employee->is_email_sent ? 'sent' : 'not-sent' }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle bg-soft-primary text-primary p-2 me-3 d-flex align-items-center justify-content-center"
                                                    style="width: 40px; height: 40px;">
                                                    <i data-feather="user" style="width: 18px;"></i>
                                                </div>
                                                <span class="fw-bold text-dark">{{ $employee->user->name }}</span>
                                            </div>
                                        </td>
                                        <td>{{ $employee->user->email }}</td>
                                        <td>
                                            <span
                                                class="badge rounded-pill {{ $employee->user->role == 'SuperAdmin' ? 'bg-soft-danger text-danger' : 'bg-soft-info text-info' }} px-3">
                                                {{ $employee->user->role }}
                                            </span>
                                        </td>
                                        <td style="white-space: nowrap;">{{ $employee->user->candidate?->phone ?: ($employee->phone ?: 'N/A') }}@if($employee->user->candidate?->city)<div class="small text-muted"><i class="mdi mdi-map-marker-outline"></i> {{ $employee->user->candidate->city }}</div>@endif</td>
                                        <td style="min-width: 130px;">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span>{{ $employee->user->profile_completion['percentage'] }}%</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar bg-success" style="width: {{ $employee->user->profile_completion['percentage'] }}%" role="progressbar" aria-valuenow="{{ $employee->user->profile_completion['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </td>
                                        <!-- <td>
                                            @php
                                                $currentSchedule = $employee->user->schedules->where('week_start_date', $currentMonday)->first();
                                                $assignedSites = $currentSchedule ? $currentSchedule->shifts->pluck('site.name')->unique() : collect();
                                                $weeklyNote = $currentSchedule->notes ?? '';
                                            @endphp
                                            @if($assignedSites->isNotEmpty())
                                                <div class="d-flex flex-wrap gap-1 mb-1">
                                                    @foreach($assignedSites as $siteName)
                                                        <span class="badge bg-soft-primary text-primary rounded-pill px-2 py-1"
                                                            style="font-size: 0.75rem;">
                                                            <i data-feather="map-pin" style="width: 10px; height: 10px;"></i>
                                                            {{ $siteName }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                                @if($weeklyNote)
                                                    <div class="text-muted small italic" style="font-size: 0.7rem;">
                                                        <i data-feather="file-text" style="width: 10px; height: 10px;"></i>
                                                        {{ Str::limit($weeklyNote, 30) }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="text-muted small">No sites assigned this week</span>
                                            @endif
                                        </td> -->
                                        <!-- <td>{{ $employee->user->offerLetter ? \Carbon\Carbon::parse($employee->user->offerLetter->joining_date)->format('d M, Y') : 'N/A' }} -->
                                        </td>
                                        <td>
                                            @if($employee->status)
                                                <span class="badge bg-success px-3 py-1 rounded-pill">Active</span>
                                            @else
                                                <span class="badge bg-danger px-3 py-1 rounded-pill">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($employee->is_email_sent)
                                                <span class="badge bg-success text-white fw-bold px-3 rounded-pill">
                                                    <i data-feather="mail" style="width: 11px; height: 11px;"></i> Sent
                                                </span>
                                            @else
                                                <span class="badge bg-soft-secondary text-secondary fw-bold px-3 rounded-pill">
                                                    <i data-feather="mail" style="width: 11px; height: 11px;"></i> Not Sent
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group" aria-label="Employee Actions">
                                                @if($canAssignSites)
                                                <button type="button" class="btn btn-sm me-2 btn-outline-dark rounded-pill px-3"
                                                    title="Direct Assign Sites" data-bs-toggle="modal"
                                                    data-bs-target="#assignUserSitesModal"
                                                    data-user-id="{{ $employee->user->id }}"
                                                    data-name="{{ $employee->user->name }}"
                                                    data-assigned-sites="{{ $employee->user->sites->pluck('id')->toJson() }}">
                                                    <i data-feather="map-pin" style="width: 14px; height: 14px;"></i>
                                                </button>
@endif
                                                @if($canShifts)
                                                <button type="button" class="btn btn-sm me-2 btn-outline-primary rounded-pill px-3"
                                                    title="Assign Shifts/Schedules" data-bs-toggle="modal"
                                                    data-bs-target="#assignSitesModal"
                                                    data-employee-id="{{ $employee->user->id }}"
                                                    data-employee-name="{{ $employee->user->name }}"
                                                    data-schedules="{{ $currentSchedule ? $currentSchedule->toJson() : '[]' }}"
                                                    data-notes="{{ $weeklyNote }}">
                                                    <i data-feather="map" style="width: 14px; height: 14px;"></i>
                                                </button>
@endif
                                                @if($canOffer)
                                                <button type="button" class="btn btn-sm me-2 btn-outline-success rounded-pill px-3"
                                                    title="Offer Letter" data-bs-toggle="modal"
                                                    data-bs-target="#offerLetterModal"
                                                    data-user-id="{{ $employee->user->id }}"
                                                    data-name="{{ $employee->user->name }}"
                                                    data-job-title="{{ $employee->user->offerLetter->job_title ?? '' }}"
                                                    data-joining-date="{{ $employee->user->offerLetter->joining_date ?? '' }}"
                                                    data-salary="{{ $employee->user->offerLetter->salary ?? '' }}"
                                                    data-description="{{ $employee->user->offerLetter->description ?? '' }}"
                                                    data-is-email-sent="{{ ($employee->user->offerLetter->is_email_sent ?? false) ? '1' : '0' }}"
                                                    data-is-accepted="{{ ($employee->user->offerLetter->is_accepted ?? false) ? '1' : '0' }}"
                                                    data-signed-at="{{ $employee->user->offerLetter->signed_at ?? '' }}"
                                                    data-signature="{{ $employee->user->offerLetter->signature ?? '' }}">
                                                    <i data-feather="mail" style="width: 14px; height: 14px;"></i>
                                                </button>
@endif
                                                @if($canPaySlip)
                                                <button type="button" class="btn btn-sm me-2 btn-outline-info rounded-pill px-3"
                                                    title="Pay Slip" data-bs-toggle="modal"
                                                    data-bs-target="#paySlipModal"
                                                    data-user-id="{{ $employee->user->id }}"
                                                    data-name="{{ $employee->user->name }}">
                                                    <i data-feather="file-text" style="width: 14px; height: 14px;"></i>
                                                </button>
@endif
                                                <!-- <button type="button" class="btn btn-sm me-2 btn-outline-warning rounded-pill px-3"
                                                    title="Assign Weekly Runsheets" data-bs-toggle="modal"
                                                    data-bs-target="#assignWeeklyRunSheetsModal"
                                                    data-user-id="{{ $employee->user->id }}"
                                                    data-name="{{ $employee->user->name }}"
                                                    data-assigned-run-sheets="{{ $employee->user->weeklyRunSheets->pluck('id')->toJson() }}">
                                                    <i data-feather="clipboard" style="width: 14px; height: 14px;"></i>
                                                </button> -->
@if(auth()->user()->hasAdminPermission('employees','view'))
                                                <a class="text-decoration-none text-dark me-2" href="{{ route('employees.show', $employee->id) }}" data-bs-toggle="tooltip" title="View Details">
                                                    <button class="view_btn"></button>
                                                </a>
@endif
@if(auth()->user()->hasAdminPermission('employees','update'))
                                                <a class="text-decoration-none me-2 text-dark ml-1" href="{{ route('employees.edit', $employee->id) }}" data-bs-toggle="tooltip" title="Edit Employee">
                                                    <button class="editBtn">
                                                        <svg height="1em" viewBox="0 0 512 512">
                                                            <path d="M410.3 231l11.3-11.3-33.9-33.9-62.1-62.1L291.7 89.8l-11.3 11.3-22.6 22.6L58.6 322.9c-10.4 10.4-18 23.3-22.2 37.4L1 480.7c-2.5 8.4-.2 17.5 6.1 23.7s15.3 8.5 23.7 6.1l120.3-35.4c14.1-4.2 27-11.8 37.4-22.2L387.7 253.7 410.3 231zM160 399.4l-9.1 22.7c-4 3.1-8.5 5.4-13.3 6.9L59.4 452l23-78.1c1.4-4.9 3.8-9.4 6.9-13.3l22.7-9.1v32c0 8.8 7.2 16 16 16h32zM362.7 18.7L348.3 33.2 325.7 55.8 314.3 67.1l33.9 33.9 62.1 62.1 33.9 33.9 11.3-11.3 22.6-22.6 14.5-14.5c25-25 25-65.5 0-90.5L453.3 18.7c-25-25-65.5-25-90.5 0zm-47.4 168l-144 144c-6.2 6.2-16.4 6.2-22.6 0s-6.2-16.4 0-22.6l144-144c6.2-6.2 16.4-6.2 22.6 0s6.2 16.4 0 22.6z"></path>
                                                        </svg>
                                                    </button>
                                                </a>
@endif
@if(auth()->user()->hasAdminPermission('employees','delete'))
                                                <a href="{{ route('employees.delete', $employee->id) }}" class="bin-button ml-1" data-bs-toggle="tooltip" title="Delete Employee" onclick="return confirm('Are you sure you want to delete this employee?')">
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
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Employee filters: work together with the table's own search and paging --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const table   = document.getElementById('custom-table');
            const selects = [...document.querySelectorAll('#employeeFilters select')];
            const count   = document.getElementById('employeeFilterCount');
            const reset   = document.getElementById('employeeFilterReset');

            $.fn.dataTable.ext.search.push(function (settings, data, index) {
                if (settings.nTable !== table) {
                    return true;
                }
                const row = settings.aoData[index].nTr.dataset;

                return selects.every(function (select) {
                    if (!select.value) {
                        return true;
                    }
                    if (select.dataset.filter === 'profile') {
                        const [min, max] = select.value.split('-').map(Number);
                        const percent = Math.floor(Number(row.profile));
                        return percent >= min && percent <= max;
                    }
                    return row[select.dataset.filter] === select.value;
                });
            });

            // runs after every search, filter or page change
            $(table).on('draw.dt', function () {
                const info = $(table).DataTable().page.info();
                count.textContent = 'Showing ' + info.recordsDisplay + ' of ' + info.recordsTotal + ' employees';
                reset.hidden = !selects.some(select => select.value);
            });

            selects.forEach(select => select.addEventListener('change', () => $(table).DataTable().draw()));

            reset.addEventListener('click', function () {
                selects.forEach(select => { select.value = ''; });
                $(table).DataTable().draw();
            });
        });
    </script>

    <!-- Assign Sites Modal -->
    <div class="modal fade" id="assignSitesModal" tabindex="-1" aria-labelledby="assignSitesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="assignSitesModalLabel">
                        <i data-feather="map-pin" class="me-2 text-primary"></i> Assign Sites
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="assignSitesForm" action="{{ route('schedules.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="user_id" id="modal_user_id">
                    <input type="hidden" name="from_employees" value="1">
                    <input type="hidden" name="week_start_date" value="{{ $currentMonday }}">

                    <div class="modal-body p-0">
                        <div class="px-4 pt-3 pb-2 bg-light border-bottom">
                            <p class="text-muted mb-2">Manage shifts for <strong id="modalEmployeeName" class="text-dark"></strong></p>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                @if($canShiftPrev)
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="changeWeek(-1)" style="padding: 0.2rem 0.5rem;" title="Previous Week">
                                    <i data-feather="chevron-left" style="width: 16px; height: 16px;"></i>
                                </button>
@endif
                                <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill" id="week-date-range">
                                    <i data-feather="calendar" class="me-1" style="width: 14px;"></i>
                                    {{ \Carbon\Carbon::parse($currentMonday)->format('d M') }} - {{ \Carbon\Carbon::parse($currentMonday)->addDays(6)->format('d M, Y') }}
                                </span>
                                @if($canShiftNext)
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="changeWeek(1)" style="padding: 0.2rem 0.5rem;" title="Next Week">
                                    <i data-feather="chevron-right" style="width: 16px; height: 16px;"></i>
                                </button>
@endif
                                <span id="weekly-total-time" class="ms-auto badge bg-primary px-3 py-2 rounded-pill">
                                    Total Weekly Time: 0h
                                </span>
                            </div>
                        </div>
                        
                        <div class="modal-body-scroll" style="max-height: 60vh; overflow-y: auto; padding: 1.5rem;">
                            <div id="days-container">
                                <!-- Day sections will be generated here -->
                            </div>

                            <div class="mt-4 p-3 bg-soft-secondary rounded-4">
                                <label class="form-label fw-bold small text-secondary uppercase tracking-wider">
                                    <i data-feather="file-text" class="me-1" style="width: 14px;"></i> Weekly Notes
                                </label>
                                <textarea name="notes" id="modal_notes_employee" class="form-control border-0 rounded-3" rows="2"
                                    placeholder="Add any general instructions for the employee this week..."></textarea>
                            </div>

                            <!-- Notification Toggles -->
                            <div class="mt-3 p-3 rounded-4" style="background-color: #f5f3ff; border: 1px dashed #7c3aed;">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-check form-switch d-flex align-items-center gap-3">
                                            <input class="form-check-input" type="checkbox" name="send_email" id="modal_send_email" value="1" style="width: 45px; height: 22px; cursor: pointer;">
                                            <label class="form-check-label fw-bold text-primary mb-0" for="modal_send_email" style="cursor: pointer;">
                                                <i data-feather="mail" class="me-1" style="width: 14px;"></i> Email Notification
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check form-switch d-flex align-items-center gap-3">
                                            <input class="form-check-input" type="checkbox" name="send_notification" id="modal_send_notification" value="1" style="width: 45px; height: 22px; cursor: pointer;">
                                            <label class="form-check-label fw-bold text-primary mb-0" for="modal_send_notification" style="cursor: pointer;">
                                                <i data-feather="bell" class="me-1" style="width: 14px;"></i> Mobile Push Alert
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2 ms-5">Choose how to notify the employee about their weekly schedule.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light p-3">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold"
                            data-bs-dismiss="modal">Cancel</button>
                        @if($canShiftSave)
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i data-feather="check" style="width: 18px; height: 18px;" class="me-1"></i> Save Schedule
                        </button>
@endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Offer Letter Modal -->
    <div class="modal fade" id="offerLetterModal" tabindex="-1" aria-labelledby="offerLetterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="offerLetterModalLabel">
                        <i data-feather="mail" class="me-2 text-success"></i> Employee Offer Letter
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="offerLetterForm" action="{{ route('employees.updateOfferLetter') }}" method="POST">
                    @csrf
                    <input type="hidden" name="user_id" id="offer_user_id">
                    
                    <div class="modal-body">
                        <p class="text-muted">Managing offer letter details for <strong id="offerEmployeeName"></strong></p>

                        <!-- Accepted Details (Signature & Signed At) -->
                        <div id="offer_accepted_section" class="col-12 mt-3 d-none">
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-success">
                                            <i data-feather="check-circle" class="me-1" style="width: 14px;"></i> Signed At
                                        </label>
                                        <input type="text" id="offer_signed_at" class="form-control rounded-3 bg-white" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-success">
                                            <i data-feather="edit-3" class="me-1" style="width: 14px;"></i> Signature
                                        </label>
                                        <input type="text" id="offer_signature" class="form-control rounded-3 bg-white" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Joining Date</label>
                                <input type="date" name="joining_date" id="offer_joining_date" class="form-control rounded-3">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Job Title</label>
                                <input type="text" name="job_title" id="offer_job_title" class="form-control rounded-3" placeholder="e.g. Security Guard">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold small">Salary / Wage</label>
                                <input type="text" name="salary" id="offer_salary" class="form-control rounded-3" placeholder="e.g. $20/hr or $4000/month">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Description / Terms & Conditions</label>
                                <textarea name="description" id="offer_description" class="form-control rounded-3" rows="6" placeholder="Detailed job description and terms..."></textarea>
                            </div>
                            
                            <!-- Send Email Checkbox -->
                            <div class="col-12 mt-3 p-3 rounded-4" style="background-color: #f5f3ff; border: 1px dashed #7c3aed;">
                                <div class="form-check form-switch d-flex align-items-center gap-3">
                                    <input class="form-check-input" type="checkbox" name="send_email" id="offer_send_email" value="1" style="width: 45px; height: 22px; cursor: pointer;">
                                    <label class="form-check-label fw-bold text-primary mb-0" for="offer_send_email" style="cursor: pointer;">
                                        <i data-feather="send" class="me-1" style="width: 14px;"></i> Send Offer Letter to Employee via Email
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-2 ms-5">If enabled, the employee will receive a professional offer email with the details above.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        @if($canOfferSave)
                        <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i data-feather="save" style="width: 16px; height: 16px;" class="me-1"></i> Save Offer Details
                        </button>
@endif
                    </div>
                </form>
            </div>
        </div>
    </div>

        </div>
    </div>

    <!-- Pay Slip Modal -->
    <div class="modal fade" id="paySlipModal" tabindex="-1" aria-labelledby="paySlipModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="paySlipModalLabel">
                        <i data-feather="file-text" class="me-2 text-info"></i> Employee Pay Slip
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="paySlipForm" action="{{ route('employees.updatePaySlip') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="user_id" id="payslip_user_id">
                    
                    <div class="modal-body">
                        <p class="text-muted mb-4">Upload monthly pay slip for <strong id="payslipEmployeeName"></strong> (<strong id="userIdText"></strong>)</p>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Select Month</label>
                                <select name="month" id="payslip_month" class="form-select rounded-3">
                                    @for($i = 1; $i <= 12; $i++)
                                        <option value="{{ $i }}" {{ date('n') == $i ? 'selected' : '' }}>
                                            {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Select Year</label>
                                <select name="year" id="payslip_year" class="form-select rounded-3">
                                    <option value="{{ date('Y') }}" selected>{{ date('Y') }}</option>
                                    <option value="{{ date('Y') - 1 }}">{{ date('Y') - 1 }}</option>
                                    <option value="{{ date('Y') + 1 }}">{{ date('Y') + 1 }}</option>
                                </select>
                            </div>
                            <div class="col-12 mt-3">
                                <label class="form-label fw-bold small">Pay Slip File (PDF, DOC, PNG, JPG)</label>
                                <div class="input-group">
                                    <input type="file" name="file" id="payslip_file" class="form-control rounded-3" required
                                        accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                                </div>
                                <small class="text-muted d-block mt-2">
                                    <i data-feather="info" style="width: 12px; height: 12px;"></i>
                                    If a pay slip already exists for the selected month/year, it will be updated.
                                </small>
                            </div>
                            <div class="col-12 mt-3" id="existingPayslipContainer" style="display: none;">
                                <a href="#" id="existingPayslipLink" target="_blank" class="btn btn-outline-primary w-100 fw-bold">
                                    <i data-feather="external-link" style="width: 16px; height: 16px;" class="me-1"></i> View Uploaded Payslip
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        @if($canPaySlipSave)
                        <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-bold">
                            <i data-feather="upload" style="width: 16px; height: 16px;" class="me-1"></i> Upload Pay Slip
                        </button>
@endif
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Assign Run Sheets Modal -->
    <div class="modal fade" id="assignRunSheetsModal" tabindex="-1" aria-labelledby="assignRunSheetsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="assignRunSheetsModalLabel">
                        <i data-feather="clipboard" class="me-2 text-warning"></i> Assign Run Sheets
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="assignRunSheetsForm" action="{{ route('run-sheets.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="user_id" id="run_modal_user_id">
                    <input type="hidden" name="week_start_date" value="{{ $currentMonday }}">

                    <div class="modal-body p-0">
                        <div class="px-4 pt-3 pb-2 bg-light border-bottom">
                            <p class="text-muted mb-2">Manage run sheets for <strong id="runModalEmployeeName" class="text-dark"></strong></p>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-soft-warning text-warning px-3 py-2 rounded-pill">
                                    <i data-feather="calendar" class="me-1" style="width: 14px;"></i>
                                    {{ \Carbon\Carbon::parse($currentMonday)->format('d M') }} - {{ \Carbon\Carbon::parse($currentMonday)->addDays(6)->format('d M, Y') }}
                                </span>
                            </div>
                        </div>
                        
                        <div class="modal-body-scroll" style="max-height: 60vh; overflow-y: auto; padding: 1.5rem;">
                            <div id="run-days-container">
                                <!-- Day sections for run sheets will be generated here -->
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light p-3">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm">
                            <i data-feather="check" style="width: 18px; height: 18px;" class="me-1"></i> Save Run Sheets
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign Weekly Runsheets Modal -->
    <div class="modal fade" id="assignWeeklyRunSheetsModal" tabindex="-1" aria-labelledby="assignWeeklyRunSheetsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="assignWeeklyRunSheetsModalLabel">
                        <i data-feather="clipboard" class="me-2 text-warning"></i> Assign Weekly Runsheets
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="assignWeeklyRunSheetsForm" action="" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted">Assign multiple runsheets to <strong id="assignRunsheetsEmployeeName"></strong></p>
                        <div class="d-flex flex-column gap-2 mt-3" style="max-height: 340px; overflow-y: auto; padding-right: 10px;">
                            @forelse($weeklyRunSheets as $weeklyRunSheet)
                                <div class="p-2 rounded-3 border bg-light d-flex align-items-start gap-3">
                                    <input class="form-check-input flex-shrink-0 weekly-runsheet-checkbox" type="checkbox" name="weekly_run_sheet_ids[]" value="{{ $weeklyRunSheet->id }}" id="weekly_runsheet_{{ $weeklyRunSheet->id }}" style="width:20px; height:20px; margin-top:3px; cursor:pointer;">
                                    <label class="flex-grow-1 mb-0" for="weekly_runsheet_{{ $weeklyRunSheet->id }}" style="cursor:pointer; line-height:1.4;">
                                        <span class="fw-bold d-block text-dark" style="font-size:.9rem;">{{ $weeklyRunSheet->name }}</span>
                                        <small class="text-muted d-block" style="font-size:.75rem;">
                                            Recurring Schedule · {{ $weeklyRunSheet->entries_count }} tours
                                        </small>
                                    </label>
                                </div>
                            @empty
                                <div class="text-center text-muted py-4">No weekly runsheets available.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light p-3 mt-3">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        @if($canAssignSitesSave)
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm">
                            <i data-feather="check" style="width:18px; height:18px" class="me-1"></i> Update Assignments
                        </button>
@endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign User Sites Modal (Direct Assignment) -->
    <div class="modal fade" id="assignUserSitesModal" tabindex="-1" aria-labelledby="assignUserSitesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="assignUserSitesModalLabel">
                        <i data-feather="map-pin" class="me-2 text-primary"></i> Direct Assign Sites
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="assignUserSitesForm" action="" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted">Assign multiple sites to <strong id="assignSitesEmployeeName"></strong></p>
                        
                        <div class="row g-3 mt-2">
                            <div class="col-12">
                                <label class="form-label fw-bold small">Select Sites</label>
                                <div class="d-flex flex-column gap-2" style="max-height: 300px; overflow-y: auto; padding-right: 10px;">
                                    @foreach($sites as $site)
                                        <div class="p-2 rounded-3 border bg-light d-flex align-items-start gap-3">
                                            <input class="form-check-input flex-shrink-0 site-checkbox" type="checkbox" name="site_ids[]" value="{{ $site->id }}" id="site_{{ $site->id }}" style="width: 20px; height: 20px; margin-top: 3px; cursor: pointer;">
                                            <label class="flex-grow-1 mb-0" for="site_{{ $site->id }}" style="cursor: pointer; line-height: 1.4;">
                                                <span class="fw-bold d-block text-dark" style="font-size: 0.9rem;">{{ $site->name }}</span>
                                                <small class="text-muted d-block" style="font-size: 0.75rem;">{{ $site->address }}</small>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light p-3 mt-3">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i data-feather="check" style="width: 18px; height: 18px;" class="me-1"></i> Update Assignments
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .day-section {
            background: #ffffff;
            border: 1px solid #edf2f7;
            border-radius: 1.25rem;
            margin-bottom: 1.25rem;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .day-section:hover {
            border-color: #cbd5e0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .modal-xl {
            max-width: 90%;
        }

        .day-header {
            padding: 0.75rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #edf2f7;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .day-title {
            font-weight: 700;
            font-size: 0.9rem;
            color: #2d3748;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .day-date {
            font-weight: 500;
            font-size: 0.75rem;
            color: #718096;
        }

        .shifts-list {
            padding: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .shift-item {
            background: #fdfcff;
            border: 1px solid #e9ecef;
            border-radius: 1rem;
            padding: 1rem;
            flex: 0 0 calc(33.33% - 0.7rem);
            position: relative;
            animation: slideIn 0.3s ease-out;
        }

        @media (max-width: 992px) {
            .shift-item {
                flex: 0 0 calc(50% - 0.5rem);
            }
        }

        @media (max-width: 768px) {
            .shift-item {
                flex: 0 0 100%;
            }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .btn-remove-shift {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ef4444;
            background: #fee2e2;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-remove-shift:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.1);
        }

        .add-shift-btn {
            color: #7c3aed;
            background: #f5f3ff;
            border: 1px dashed #c4b5fd;
            border-radius: 0.75rem;
            padding: 0.5rem;
            width: 100%;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.2s;
        }

        .add-shift-btn:hover {
            background: #ede9fe;
            border-style: solid;
        }

        .empty-day-placeholder {
            text-align: center;
            padding: 1rem;
            color: #a0aec0;
            font-size: 0.8rem;
            font-style: italic;
        }

        .run-sheet-item {
            background: #fffdf5;
            border: 1px solid #ffecb3;
            border-radius: 1rem;
            padding: 1rem;
            flex: 0 0 100%;
            position: relative;
            margin-bottom: 0.75rem;
            animation: slideIn 0.3s ease-out;
        }

        .run-sheet-item .form-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: #856404;
            text-transform: uppercase;
            margin-bottom: 0.25rem;
        }

        .btn-remove-run-sheet {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #856404;
            background: #fff3cd;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-remove-run-sheet:hover {
            background: #ffc107;
            color: white;
            transform: scale(1.1);
        }

        .add-run-sheet-btn {
            color: #d97706;
            background: #fffbeb;
            border: 1px dashed #fcd34d;
            border-radius: 0.75rem;
            padding: 0.5rem;
            width: 100%;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.2s;
        }

        .add-run-sheet-btn:hover {
            background: #fef3c7;
            border-style: solid;
        }
    </style>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script>
        const SHIFT_CAN_ADD = @json($canShiftAdd);
        const SHIFT_CAN_REMOVE = @json($canShiftRemove);
        let shiftIndex = 0;
        const currentMonday = "{{ $currentMonday }}";
        let activeWeekMonday = currentMonday;
        const sites = @json($sites);
        const weeklyRunSheets = @json($weeklyRunSheets);

        function updateModalDateUI() {
            const start = moment(activeWeekMonday);
            const end = moment(activeWeekMonday).add(6, 'days');
            document.getElementById('week-date-range').innerHTML = `
                <i data-feather="calendar" class="me-1" style="width: 14px;"></i>
                ${start.format('DD MMM')} - ${end.format('DD MMM, YYYY')}
            `;
            const form = document.getElementById('assignSitesForm');
            const weekInput = form.querySelector('input[name="week_start_date"]');
            if(weekInput) weekInput.value = start.format('YYYY-MM-DD');

            document.getElementById('modal_notes_employee').disabled = false;
            document.getElementById('modal_send_email').disabled = false;
            document.getElementById('modal_send_notification').disabled = false;
            
            const submitBtn = form.querySelector('button[type="submit"]');
            if(submitBtn) {
                submitBtn.style.display = 'block';
            }

            feather.replace();
        }

        async function changeWeek(offset) {
            activeWeekMonday = moment(activeWeekMonday).add(offset, 'weeks').format('YYYY-MM-DD');
            updateModalDateUI();
            
            shiftIndex = 0;
            generateDaySections();
            
            const userId = document.getElementById('modal_user_id').value;
            try {
                const response = await fetch(`/schedules/ajax/${userId}?date=${activeWeekMonday}&from_employees=1`);
                const data = await response.json();
                
                const scheduleData = data.schedule || {};
                
                document.getElementById('modal_notes_employee').value = scheduleData.notes || '';
                document.getElementById('modal_send_email').checked = scheduleData.is_email_sent == 1;
                document.getElementById('modal_send_notification').checked = scheduleData.is_notification_sent == 1;

                if (scheduleData && scheduleData.shifts && scheduleData.shifts.length > 0) {
                    scheduleData.shifts.forEach(s => {
                        addShiftToDay(s.date, s);
                    });
                }
            } catch (error) {
                console.error("Error fetching schedule:", error);
            }
        }

        function generateDaySections() {
            const container = document.getElementById('days-container');
            container.innerHTML = '';
            
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            
            days.forEach((day, i) => {
                const date = moment(activeWeekMonday).add(i, 'days').format('YYYY-MM-DD');
                const isToday = moment().format('YYYY-MM-DD') === date;
                
                const section = document.createElement('div');
                section.className = 'day-section';
                section.id = `day-section-${date}`;
                
                section.innerHTML = `
                    <div class="day-header ${isToday ? 'bg-soft-primary' : ''}">
                        <h6 class="day-title">
                            <i data-feather="calendar" style="width: 14px; height: 14px;" class="${isToday ? 'text-primary' : 'text-muted'}"></i>
                            ${day} ${isToday ? '<span class="badge bg-primary ms-2" style="font-size: 0.6rem;">TODAY</span>' : ''}
                        </h6>
                        <span class="day-date">${moment(date).format('DD MMM, YYYY')}</span>
                    </div>
                    <div class="shifts-list" id="shifts-for-${date}">
                        <div class="empty-day-placeholder">No shifts assigned for this day</div>
                    </div>
                    ${SHIFT_CAN_ADD ? `<div class="px-3 pb-3">
                        <button type="button" class="btn add-shift-btn" onclick="addShiftToDay('${date}')">
                            <i data-feather="plus" style="width: 14px; height: 14px;" class="me-1"></i> Add Shift
                        </button>
                    </div>` : ''}
                `;
                container.appendChild(section);
            });
            updateWeeklyTotalTime();
            feather.replace();
        }

        // Auto-build shift name: "{DayName} {Type} {Site/Runsheet name}"
        function applyAutoShiftName(shiftItem) {
            if (!shiftItem || !shiftItem.classList || !shiftItem.classList.contains('shift-item')) return;
            const dateInput = shiftItem.querySelector('input[name*="[date]"]');
            const typeSelect = shiftItem.querySelector('.shift-type-select');
            const nameInput = shiftItem.querySelector('.shift-name-input');
            if (!dateInput || !typeSelect || !nameInput) return;

            const dayName = dateInput.value ? moment(dateInput.value).format('dddd') : '';
            const type = typeSelect.value;
            let place = '';

            if (type === 'runsheet') {
                const rs = shiftItem.querySelector('.runsheet-select-input');
                if (rs && rs.value) place = rs.options[rs.selectedIndex].text.trim();
            } else {
                const st = shiftItem.querySelector('.site-select-input');
                if (st && st.value) place = st.options[st.selectedIndex].text.trim();
            }

            // Format: "Regular Shift (DayName site/runsheet name)" — "Regular Shift" is static
            const inner = [dayName, place].filter(Boolean).join(' ');
            nameInput.value = inner ? ('Regular Shift (' + inner + ')') : 'Regular Shift';
        }

        function addShiftToDay(date, data = null) {
            const container = document.getElementById(`shifts-for-${date}`);
            const placeholder = container.querySelector('.empty-day-placeholder');
            if (placeholder) placeholder.remove();
            
            const index = shiftIndex++;
            const shiftItem = document.createElement('div');
            shiftItem.className = 'shift-item';
            
            const isRunsheet = data && data.type === 'runsheet';
            
            let sitesHtml = `<option value="">Select Site</option>`;
            sites.forEach(site => {
                sitesHtml += `<option value="${site.id}" ${data && !isRunsheet && data.site_id == site.id ? 'selected' : ''}>${site.name}</option>`;
            });

            let weeklyRunSheetsHtml = `<option value="">Select Runsheet</option>`;
            weeklyRunSheets.forEach(rs => {
                weeklyRunSheetsHtml += `<option value="${rs.id}" ${data && data.weekly_run_sheet_id == rs.id ? 'selected' : ''}>${rs.name}</option>`;
            });

            shiftItem.innerHTML = `
                ${SHIFT_CAN_REMOVE ? `<button type="button" class="btn-remove-shift" onclick="removeShift(this, '${date}')">
                    <i data-feather="x" style="width: 12px; height: 12px;"></i>
                </button>` : ''}
                <input type="hidden" name="shifts[${index}][id]" value="${data ? data.id : ''}">
                <input type="hidden" name="shifts[${index}][date]" value="${date}">

                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="small fw-bold text-muted mb-1">Shift Type</label>
                        <select name="shifts[${index}][type]" class="form-select form-select-sm rounded-3 border-0 bg-light shift-type-select" required onchange="onShiftTypeChange(this, '${date}')">
                            <option value="site" ${!isRunsheet ? 'selected' : ''}>Assigned Site</option>
                            <option value="runsheet" ${isRunsheet ? 'selected' : ''}>Runsheet</option>
                        </select>
                    </div>
                    <div class="col-md-4 site-select-container" style="${isRunsheet ? 'display:none;' : ''}">
                        <label class="small fw-bold text-muted mb-1">Assigned Site</label>
                        <select name="shifts[${index}][site_id]" class="form-select form-select-sm rounded-3 border-0 bg-light site-select-input" ${!isRunsheet ? 'required' : ''} onchange="onSiteSelectChange(this)">
                            ${sitesHtml}
                        </select>
                    </div>
                    <div class="col-md-4 runsheet-select-container" style="${!isRunsheet ? 'display:none;' : ''}">
                        <label class="small fw-bold text-muted mb-1">Select Runsheet</label>
                        <select name="shifts[${index}][weekly_run_sheet_id]" class="form-select form-select-sm rounded-3 border-0 bg-light runsheet-select-input" ${isRunsheet ? 'required' : ''} onchange="onRunsheetSelectChange(this, '${date}')">
                            ${weeklyRunSheetsHtml}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-bold text-muted mb-1">Shift Name</label>
                        <input type="text" name="shifts[${index}][shift_name]" class="form-control form-control-sm rounded-3 border-0 bg-light shift-name-input" 
                               value="${data ? data.shift_name : ''}" placeholder="Auto from day + site/runsheet (editable)">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="small fw-bold text-muted mb-1">Start Time</label>
                        <input type="time" name="shifts[${index}][start_time]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? (data.start_time ? data.start_time.substring(0,5) : '08:00') : '08:00'}" required
                               oninput="updateShiftTotalTime(this)" onchange="updateShiftTotalTime(this)">
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="small fw-bold text-muted mb-0">End Time</label>
                            <span class="shift-total-time small fw-bold text-primary"></span>
                        </div>
                        <input type="time" name="shifts[${index}][end_time]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? (data.end_time ? data.end_time.substring(0,5) : '16:00') : '16:00'}" required
                               oninput="updateShiftTotalTime(this)" onchange="updateShiftTotalTime(this)">
                    </div>
                </div>
            `;
            
            container.appendChild(shiftItem);
            updateShiftTotalTime(shiftItem);
            applyAutoShiftName(shiftItem);
            feather.replace();
        }

        function onShiftTypeChange(selectElement, date) {
            const shiftItem = selectElement.closest('.shift-item');
            if (!shiftItem) return;

            const type = selectElement.value;
            const siteContainer = shiftItem.querySelector('.site-select-container');
            const runsheetContainer = shiftItem.querySelector('.runsheet-select-container');
            const siteSelect = shiftItem.querySelector('.site-select-input');
            const runsheetSelect = shiftItem.querySelector('.runsheet-select-input');

            if (type === 'runsheet') {
                siteContainer.style.display = 'none';
                siteSelect.removeAttribute('required');
                siteSelect.value = '';
                runsheetContainer.style.display = 'block';
                runsheetSelect.setAttribute('required', 'required');
                if (runsheetSelect.value) {
                    onRunsheetSelectChange(runsheetSelect, date);
                }
            } else {
                runsheetContainer.style.display = 'none';
                runsheetSelect.removeAttribute('required');
                siteContainer.style.display = 'block';
                siteSelect.setAttribute('required', 'required');
            }

            applyAutoShiftName(shiftItem);
        }

        function onRunsheetSelectChange(selectElement, date) {
            const weeklyRunSheetId = selectElement.value;
            const shiftItem = selectElement.closest('.shift-item');
            if (!shiftItem) return;

            const siteSelect = shiftItem.querySelector('.site-select-input');
            const shiftNameInput = shiftItem.querySelector('.shift-name-input');
            const startTimeInput = shiftItem.querySelector('input[type="time"][name*="[start_time]"]');
            const endTimeInput = shiftItem.querySelector('input[type="time"][name*="[end_time]"]');

            if (!weeklyRunSheetId) return;

            const runsheet = weeklyRunSheets.find(rs => rs.id == weeklyRunSheetId);
            if (runsheet) {
                const dayOfWeek = moment(date).isoWeekday();
                const entry = (runsheet.entries || []).find(e => e.day_of_week == dayOfWeek) || (runsheet.entries || [])[0];
                const dayTime = (runsheet.day_times || {})[dayOfWeek] || (runsheet.day_times || {})[1] || {};

                const startTimeVal = (entry && entry.start_time) ? entry.start_time : (dayTime.start_time || '08:00');
                const endTimeVal = (entry && entry.end_time) ? entry.end_time : (dayTime.end_time || '16:00');

                if (siteSelect) siteSelect.value = '';

                applyAutoShiftName(shiftItem);

                if (startTimeInput) startTimeInput.value = startTimeVal.substring(0, 5);
                if (endTimeInput) endTimeInput.value = endTimeVal.substring(0, 5);

                updateShiftTotalTime(shiftItem);
            }
        }

        function updateShiftTotalTime(element) {
            const shiftItem = element.closest ? element.closest('.shift-item') : element;
            if (!shiftItem) return;

            const startInput = shiftItem.querySelector('input[type="time"][name*="[start_time]"]');
            const endInput = shiftItem.querySelector('input[type="time"][name*="[end_time]"]');
            const totalTime = shiftItem.querySelector('.shift-total-time');

            if (!startInput || !endInput || !totalTime || !startInput.value || !endInput.value) {
                if (totalTime) {
                    totalTime.textContent = '';
                    delete shiftItem.dataset.durationMinutes;
                    updateWeeklyTotalTime();
                }
                return;
            }

            const [startHour, startMinute] = startInput.value.split(':').map(Number);
            const [endHour, endMinute] = endInput.value.split(':').map(Number);
            const startMinutes = (startHour * 60) + startMinute;
            let durationMinutes = ((endHour * 60) + endMinute) - startMinutes;

            // An end time before the start time means the shift ends the next day.
            if (durationMinutes < 0) durationMinutes += 24 * 60;

            const hours = Math.floor(durationMinutes / 60);
            const minutes = durationMinutes % 60;
            const formattedDuration = minutes > 0 ? `${hours}h ${minutes}m` : `${hours}h`;
            shiftItem.dataset.durationMinutes = durationMinutes;
            totalTime.textContent = `Total Time: ${formattedDuration}`;
            updateWeeklyTotalTime();
        }

        function updateWeeklyTotalTime() {
            const weeklyTotal = document.getElementById('weekly-total-time');
            if (!weeklyTotal) return;

            const totalMinutes = Array.from(document.querySelectorAll('#days-container .shift-item'))
                .reduce((total, shiftItem) => {
                    return total + Number(shiftItem.dataset.durationMinutes || 0);
                }, 0);

            const hours = Math.floor(totalMinutes / 60);
            const minutes = totalMinutes % 60;
            const formattedDuration = minutes > 0 ? `${hours}h ${minutes}m` : `${hours}h`;
            weeklyTotal.textContent = `Total Weekly Time: ${formattedDuration}`;
        }

        function removeShift(btn, date) {
            const item = btn.closest('.shift-item');
            const container = document.getElementById(`shifts-for-${date}`);
            item.remove();
            
            if (container.children.length === 0) {
                container.innerHTML = `<div class="empty-day-placeholder">No shifts assigned for this day</div>`;
            }

            updateWeeklyTotalTime();
        }

        function onSiteSelectChange(selectElement) {
            const siteId = selectElement.value;
            if (!siteId) return;

            const site = sites.find(s => s.id == siteId);
            if (site) {
                const parentItem = selectElement.closest('.shift-item') || selectElement.closest('.run-sheet-item');
                if (parentItem) {
                    const isShift = parentItem.classList.contains('shift-item');
                    const defaultStartTime = isShift ? '08:00' : '10:00';
                    const defaultEndTime = isShift ? '16:00' : '15:00';

                    const startTimeInput = parentItem.querySelector('input[type="time"][name*="[start_time]"]');
                    const endTimeInput = parentItem.querySelector('input[type="time"][name*="[end_time]"]');
                    
                    if (startTimeInput) {
                        startTimeInput.value = site.start_time ? site.start_time.substring(0, 5) : defaultStartTime;
                    }
                    if (endTimeInput) {
                        endTimeInput.value = site.end_time ? site.end_time.substring(0, 5) : defaultEndTime;
                    }

                    if (isShift) {
                        updateShiftTotalTime(parentItem);
                        applyAutoShiftName(parentItem);
                    }
                }
            }
        }

        let runSheetIndex = 0;

        function generateRunSheetDaySections() {
            const container = document.getElementById('run-days-container');
            container.innerHTML = '';
            
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            
            days.forEach((day, i) => {
                const date = moment(currentMonday).add(i, 'days').format('YYYY-MM-DD');
                const isToday = moment().format('YYYY-MM-DD') === date;
                
                const section = document.createElement('div');
                section.className = 'day-section';
                section.id = `run-day-section-${date}`;
                
                section.innerHTML = `
                    <div class="day-header ${isToday ? 'bg-soft-warning' : ''}">
                        <h6 class="day-title">
                            <i data-feather="calendar" style="width: 14px; height: 14px;" class="${isToday ? 'text-warning' : 'text-muted'}"></i>
                            ${day} ${isToday ? '<span class="badge bg-warning text-dark ms-2" style="font-size: 0.6rem;">TODAY</span>' : ''}
                        </h6>
                        <span class="day-date">${moment(date).format('DD MMM, YYYY')}</span>
                    </div>
                    <div class="shifts-list" id="run-sheets-for-${date}">
                        <div class="empty-day-placeholder">No run sheets assigned for this day</div>
                    </div>
                    <div class="px-3 pb-3">
                        <button type="button" class="btn add-run-sheet-btn" onclick="addRunSheetToDay('${date}')">
                            <i data-feather="plus" style="width: 14px; height: 14px;" class="me-1"></i> Add Run Sheet
                        </button>
                    </div>
                `;
                container.appendChild(section);
            });
            feather.replace();
        }

        function addRunSheetToDay(date, data = null) {
            const container = document.getElementById(`run-sheets-for-${date}`);
            const placeholder = container.querySelector('.empty-day-placeholder');
            if (placeholder) placeholder.remove();
            
            const index = runSheetIndex++;
            const runSheetItem = document.createElement('div');
            runSheetItem.className = 'run-sheet-item';
            
            let sitesHtml = `<option value="">Select Site</option>`;
            sites.forEach(site => {
                sitesHtml += `<option value="${site.id}" ${data && data.site_id == site.id ? 'selected' : ''}>${site.name}</option>`;
            });

            runSheetItem.innerHTML = `
                <button type="button" class="btn-remove-run-sheet" onclick="removeRunSheet(this, '${date}')">
                    <i data-feather="x" style="width: 12px; height: 12px;"></i>
                </button>
                <input type="hidden" name="run_sheets[${index}][id]" value="${data ? data.id : ''}">
                <input type="hidden" name="run_sheets[${index}][date]" value="${date}">
                
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Site</label>
                        <select name="run_sheets[${index}][site_id]" class="form-select form-select-sm rounded-3 border-0 bg-light" required onchange="onSiteSelectChange(this)">
                            ${sitesHtml}
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Guard Tour Name</label>
                        <input type="text" name="run_sheets[${index}][run_sheet_name]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? data.run_sheet_name : 'Mobile Patrol Check'}" placeholder="e.g. Mobile Patrol Check">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Job Type</label>
                        <input type="text" name="run_sheets[${index}][job_type]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? data.job_type : 'Mobile Patrol'}" placeholder="e.g. Mobile Patrol">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="run_sheets[${index}][start_time]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? (data.start_time ? data.start_time.substring(0,5) : '10:00') : '10:00'}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End Time</label>
                        <input type="time" name="run_sheets[${index}][end_time]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? (data.end_time ? data.end_time.substring(0,5) : '15:00') : '15:00'}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Duration</label>
                        <input type="text" name="run_sheets[${index}][duration]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? data.duration : '15 Min.'}" placeholder="e.g. 15 Min.">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sequence</label>
                        <input type="text" name="run_sheets[${index}][sequence]" class="form-control form-control-sm rounded-3 border-0 bg-light" 
                               value="${data ? data.sequence : '1 of 1'}" placeholder="e.g. 1 of 2">
                    </div>
                </div>
            `;
            
            container.appendChild(runSheetItem);
            feather.replace();
        }

        function removeRunSheet(btn, date) {
            const item = btn.closest('.run-sheet-item');
            const container = document.getElementById(`run-sheets-for-${date}`);
            item.remove();
            
            if (container.children.length === 0) {
                container.innerHTML = `<div class="empty-day-placeholder">No run sheets assigned for this day</div>`;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('assignSitesModal');

            modal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const employeeId = button.getAttribute('data-employee-id');
                const employeeName = button.getAttribute('data-employee-name');
                const scheduleData = JSON.parse(button.getAttribute('data-schedules') || '[]');
                const notes = button.getAttribute('data-notes')?.trim() || '';

                document.getElementById('modalEmployeeName').textContent = employeeName;
                document.getElementById('modal_user_id').value = employeeId;
                document.getElementById('modal_notes_employee').value = notes;

                activeWeekMonday = currentMonday;
                updateModalDateUI();

                // Reset and generate day sections
                shiftIndex = 0;
                generateDaySections();

                if (scheduleData && scheduleData.shifts && scheduleData.shifts.length > 0) {
                    scheduleData.shifts.forEach(s => {
                        addShiftToDay(s.date, s);
                    });
                }

                // Set toggle states
                document.getElementById('modal_send_email').checked = scheduleData.is_email_sent == 1;
                document.getElementById('modal_send_notification').checked = scheduleData.is_notification_sent == 1;

                feather.replace();
            });

            const offerModal = document.getElementById('offerLetterModal');
            offerModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const userId = button.getAttribute('data-user-id');
                const employeeName = button.getAttribute('data-name');
                const jobTitle = button.getAttribute('data-job-title');
                const joiningDate = button.getAttribute('data-joining-date');
                const salary = button.getAttribute('data-salary');
                const description = button.getAttribute('data-description');
                const isEmailSent = button.getAttribute('data-is-email-sent') === '1';
                const isAccepted = button.getAttribute('data-is-accepted') === '1';
                const signedAt = button.getAttribute('data-signed-at');
                const signature = button.getAttribute('data-signature');

                document.getElementById('offer_user_id').value = userId;
                document.getElementById('offerEmployeeName').textContent = employeeName;
                document.getElementById('offer_job_title').value = jobTitle;
                document.getElementById('offer_joining_date').value = joiningDate;
                document.getElementById('offer_salary').value = salary;
                document.getElementById('offer_description').value = description;
                document.getElementById('offer_send_email').checked = isEmailSent;

                // Handle Accepted Section
                const acceptedSection = document.getElementById('offer_accepted_section');
                if (isAccepted || signedAt || signature) {
                    acceptedSection.classList.remove('d-none');
                    document.getElementById('offer_signed_at').value = signedAt || 'N/A';
                    document.getElementById('offer_signature').value = signature || 'Digital Signature N/A';
                } else {
                    acceptedSection.classList.add('d-none');
                }

                feather.replace();
            });

            const payslipModal = document.getElementById('paySlipModal');

            async function checkExistingPayslip() {
                const userId = document.getElementById('payslip_user_id').value;
                const month = document.getElementById('payslip_month').value;
                const year = document.getElementById('payslip_year').value;
                
                if(!userId) return;

                try {
                    const response = await fetch(`{{ route('employees.checkPaySlip') }}?user_id=${userId}&month=${month}&year=${year}`);
                    const data = await response.json();
                    
                    const container = document.getElementById('existingPayslipContainer');
                    const link = document.getElementById('existingPayslipLink');
                    
                    if (data.exists && data.url) {
                        link.href = data.url;
                        container.style.display = 'block';
                    } else {
                        container.style.display = 'none';
                    }
                } catch (error) {
                    console.error('Error checking payslip:', error);
                    document.getElementById('existingPayslipContainer').style.display = 'none';
                }
            }

            document.getElementById('payslip_month').addEventListener('change', checkExistingPayslip);
            document.getElementById('payslip_year').addEventListener('change', checkExistingPayslip);

            payslipModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const userId = button.getAttribute('data-user-id');
                const employeeName = button.getAttribute('data-name');

                document.getElementById('payslip_user_id').value = userId;
                document.getElementById('userIdText').textContent = userId;
                document.getElementById('payslipEmployeeName').textContent = employeeName;
                document.getElementById('existingPayslipContainer').style.display = 'none';

                checkExistingPayslip();

                feather.replace();
            });

            const assignUserSitesModal = document.getElementById('assignUserSitesModal');
            assignUserSitesModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const userId = button.getAttribute('data-user-id');
                const employeeName = button.getAttribute('data-name');
                const assignedSites = JSON.parse(button.getAttribute('data-assigned-sites') || '[]');

                document.getElementById('assignSitesEmployeeName').textContent = employeeName;
                
                // Set form action
                const form = document.getElementById('assignUserSitesForm');
                let routeUrl = "{{ route('employees.assignSites', ':id') }}";
                form.action = routeUrl.replace(':id', userId);

                // Reset and check checkboxes
                const checkboxes = assignUserSitesModal.querySelectorAll('.site-checkbox');
                checkboxes.forEach(cb => {
                    cb.checked = assignedSites.includes(parseInt(cb.value));
                });

                feather.replace();
            });

            const assignWeeklyRunSheetsModal = document.getElementById('assignWeeklyRunSheetsModal');
            assignWeeklyRunSheetsModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const userId = button.getAttribute('data-user-id');
                const employeeName = button.getAttribute('data-name');
                const assignedRunSheets = JSON.parse(button.getAttribute('data-assigned-run-sheets') || '[]');

                document.getElementById('assignRunsheetsEmployeeName').textContent = employeeName;

                const form = document.getElementById('assignWeeklyRunSheetsForm');
                let routeUrl = "{{ route('employees.assignWeeklyRunSheets', ':id') }}";
                form.action = routeUrl.replace(':id', userId);

                assignWeeklyRunSheetsModal.querySelectorAll('.weekly-runsheet-checkbox').forEach(checkbox => {
                    checkbox.checked = assignedRunSheets.includes(parseInt(checkbox.value));
                });

                feather.replace();
            });

            const assignRunSheetsModal = document.getElementById('assignRunSheetsModal');
            assignRunSheetsModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const userId = button.getAttribute('data-user-id');
                const employeeName = button.getAttribute('data-name');
                const runSheetData = JSON.parse(button.getAttribute('data-run-sheets') || '[]');

                document.getElementById('runModalEmployeeName').textContent = employeeName;
                document.getElementById('run_modal_user_id').value = userId;

                // Reset and generate day sections
                runSheetIndex = 0;
                generateRunSheetDaySections();

                if (runSheetData && runSheetData.length > 0) {
                    runSheetData.forEach(rs => {
                        addRunSheetToDay(rs.date, rs);
                    });
                }

                feather.replace();
            });
        });
    </script>
@endsection
