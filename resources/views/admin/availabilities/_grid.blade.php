{{--
    Weekly availability grid + add / edit popup. Used on the Availability page and below the weekly schedule.
    Data: AvailabilityRepository::gridData(). Optional $gridWeek (Carbon, a Monday): show the dates of that week.
--}}
@php
    $gridWeek  = $gridWeek ?? null;
    $authUser  = auth()->user();
    $canCreate = $authUser->hasAdminPermission('availabilities', 'create');
    $canUpdate = $authUser->hasAdminPermission('availabilities', 'update');
    $canDelete = $authUser->hasAdminPermission('availabilities', 'delete');
    $statusLabels = ['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected', '' => 'Missing'];
    // data for the add / edit popup
    $guardData = $guards->mapWithKeys(fn ($g) => [$g->id => [
        'name' => $g->name, 'role' => $g->role, 'status' => $g->status, 'shifts' => (object) $g->shifts,
        'user_notes' => $g->user_notes, 'admin_notes' => $g->admin_notes,
    ]]);
@endphp

<style>
    .ga { --ga-line: #dfe6ef; --ga-soft: #edf2f9; --ga-ink: #1f2d4d; --ga-mute: #64748b; color: var(--ga-ink); }
    .ga-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .ga-head h2 { font-size: 1.35rem; font-weight: 700; margin: 0; color: #1e3a6e; }
    .ga-head p { margin: 0; color: var(--ga-mute); font-size: .88rem; }
    .ga-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .ga-tools form { margin: 0; }
    .ga-btn { background: #fff; border: 1px solid var(--ga-line); border-radius: 8px; padding: 7px 14px; font-size: .84rem; font-weight: 600; color: var(--ga-ink); line-height: 1.3; }
    .ga-btn:hover, .ga-btn:focus-visible { background: var(--ga-soft); color: var(--ga-ink); }
    .ga-btn.primary { background: #1d5fae; border-color: #1d5fae; color: #fff; }
    .ga-btn.primary:hover { background: #174d8f; }

    .ga-cards { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .ga-card { background: #fff; border: 1px solid var(--ga-line); border-radius: 12px; padding: 12px 14px; font-size: .78rem; color: var(--ga-mute); }
    .ga-card strong { display: block; font-size: 1.45rem; line-height: 1.25; color: var(--ga-ink); font-variant-numeric: tabular-nums; }
    .ga-card.warn { background: #fffaeb; border-color: #f3d98b; }
    .ga-card.bad { background: #fff5f5; border-color: #f3b9b9; }

    .ga-panel { background: #fff; border: 1px solid var(--ga-line); border-radius: 12px; overflow: hidden; }
    .ga-filters { display: flex; flex-wrap: wrap; gap: 8px 10px; align-items: center; padding: 12px 14px; font-size: .82rem; }
    .ga-filters select, .ga-filters input { border: 1px solid var(--ga-line); border-radius: 8px; padding: 6px 10px; font-size: .82rem; color: var(--ga-ink); background: #fff; }
    .ga-key { display: inline-flex; align-items: center; gap: 6px; color: var(--ga-mute); }
    .ga-key i { width: 12px; height: 12px; border-radius: 3px; border: 1px solid; }

    .ga-scroll { overflow-x: auto; }
    .ga-table { width: 100%; min-width: 1120px; border-collapse: separate; border-spacing: 0; font-size: .8rem; }
    .ga-table th { background: var(--ga-soft); font-weight: 600; text-align: center; padding: 7px 4px; border-bottom: 1px solid var(--ga-line); white-space: nowrap; }
    .ga-table td { text-align: center; padding: 4px 3px; border-bottom: 1px solid #eef2f7; }
    .ga-table .day-start { border-left: 1px solid var(--ga-line); }
    .ga-table .night { background-color: #f7f9fc; }
    .ga-table th.night { background-color: var(--ga-soft); }
    .ga-table .who { position: sticky; left: 0; z-index: 2; background: #fff; text-align: left; padding: 6px 12px; min-width: 190px; }
    .ga-table th.who, .ga-table tfoot .who { background: var(--ga-soft); }
    .ga-table tbody tr:hover td, .ga-table tbody tr:hover .who { background-color: #f3f7fd; }
    .ga-who { display: flex; align-items: center; gap: 10px; }
    .ga-who b { display: block; font-weight: 600; line-height: 1.25; }
    .ga-who small { color: var(--ga-mute); }
    .ga-av { flex: 0 0 30px; height: 30px; border-radius: 50%; background: #2b5797; color: #fff; font-size: .68rem; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .ga-yes, .ga-no { display: flex; align-items: center; justify-content: center; gap: 4px; min-height: 30px; border-radius: 6px; font-weight: 600; white-space: nowrap; }
    .ga-yes { background: #c9ebd6; border: 1px solid #8ccba5; color: #14532d; }
    .ga-no { background: #fbeaea; border: 1px solid #fbeaea; color: #8a5a5a; font-weight: 500; }
    .ga-rejected .ga-yes { background: #eef0f3; border-color: #d5dae1; color: #64748b; text-decoration: line-through; }
    .ga-busy { display: block; max-width: 130px; margin: 0 auto; padding: 1px 6px 3px; border-radius: 6px; background: #e6e9ef; border: 1px solid #cfd6e0; color: #475569; font-weight: 600; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: not-allowed; }
    .ga-busy small { display: block; font-size: .66rem; font-weight: 700; color: #64748b; }
    .ga-busy.draft { background: #fff7e0; border: 1px dashed #dba93a; color: #7a5200; }
    .ga-busy.draft small { color: #8a5a00; }
    .ga-dash { color: #94a3b8; }
    .ga-pill { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: .75rem; font-weight: 700; }
    .ga-pill.approved { background: #e2f5e9; color: #166534; }
    .ga-pill.pending { background: #fef3cd; color: #8a5a00; }
    .ga-pill.rejected { background: #e9ecf1; color: #475569; }
    .ga-pill.missing { background: #fde4e4; color: #b42318; }
    .ga-table tfoot td, .ga-table tfoot th { background: var(--ga-soft); font-weight: 700; padding: 9px 4px; border-bottom: 0; font-variant-numeric: tabular-nums; }
    .ga-table tfoot td.night:not(.low) { background-color: var(--ga-soft); }
    .ga-table tfoot td.low { background: #fde7b0; }
    .ga-act { display: inline-flex; gap: 4px; }
    .ga-act form { margin: 0; }
    .ga-act button { border: 1px solid var(--ga-line); background: #fff; border-radius: 6px; padding: 4px 9px; font-size: .76rem; font-weight: 600; color: #1d5fae; }
    .ga-act button.del { color: #b42318; }
    .ga-act button:hover { background: var(--ga-soft); }
    .ga-table.only-day .night, .ga-table.only-night .day { display: none; }
    .ga-table.only-night .night { border-left: 1px solid var(--ga-line); }

    .ga-form-day { display: grid; grid-template-columns: 96px 1fr 1fr; gap: 6px 14px; align-items: start; padding: 9px 0; border-bottom: 1px solid #eef2f7; }
    .ga-form-day.head { font-size: .78rem; font-weight: 700; color: #64748b; padding-top: 0; }
    .ga-form-day > b { font-size: .86rem; padding-top: 5px; }
    .ga-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .ga-chips label { margin: 0; cursor: pointer; }
    .ga-chips input { position: absolute; opacity: 0; }
    .ga-chips span { display: inline-block; border: 1px solid #d5dce6; border-radius: 8px; padding: 5px 10px; font-size: .78rem; font-weight: 600; color: #475569; background: #fff; }
    .ga-chips input:checked + span { background: #c9ebd6; border-color: #8ccba5; color: #14532d; }
    .ga-chips input:checked + span::before { content: '✓ '; }
    .ga-chips input:focus-visible + span { outline: 2px solid #1d5fae; outline-offset: 2px; }

    @media (max-width: 991.98px) { .ga-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) {
        .ga-form-day { grid-template-columns: 1fr; }
        .ga-form-day.head { display: none; }
        .ga-table .who { min-width: 150px; }
        .ga-av { display: none; }
    }
    @media print {
        body.ga-printing * { visibility: hidden; }
        body.ga-printing .ga, body.ga-printing .ga * { visibility: visible; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body.ga-printing .ga { position: absolute; left: 0; top: 0; width: 100%; }
        .ga-tools, .ga-filters, .ga .col-act { display: none !important; }
        .ga-scroll { overflow: visible; }
        .ga-table { min-width: 0; font-size: 8pt; }
        .ga-table .who { position: static; min-width: 0; }
    }
</style>

<div class="ga" id="availability">
    <div class="ga-head">
        <div>
            <h2>Guard availability</h2>
            <p>{{ $gridWeek ? $gridWeek->format('d M') . ' – ' . $gridWeek->copy()->addDays(6)->format('d M, Y') : 'Monday to Sunday' }} · the same every week until it is updated</p>
        </div>
        <div class="ga-tools">
            <button type="button" class="ga-btn" id="gaPrint">Print</button>
            <a class="ga-btn" href="{{ route('availabilities.export') }}">Export</a>

            @if($canUpdate && $stats['missing'] > 0)
                <form action="{{ route('availabilities.update.remind') }}" method="POST"
                      onsubmit="return confirm('Send an app notification to {{ $stats['missing'] }} guard(s) who have not submitted their availability?')">
                    @csrf
                    <button type="submit" class="ga-btn">Remind {{ $stats['missing'] }} {{ Str::plural('guard', $stats['missing']) }}</button>
                </form>
            @endif
            @if($canUpdate && $stats['pending'] > 0)
                <button type="button" class="ga-btn primary" id="gaReview">Review {{ $stats['pending'] }} pending</button>
            @endif
        </div>
    </div>

    <div class="ga-cards">
        <div class="ga-card">Submitted <strong>{{ $stats['submitted'] }} / {{ $stats['total'] }}</strong> guards</div>
        <div class="ga-card">Approved <strong>{{ $stats['approved'] }}</strong> ready to schedule</div>
        <div class="ga-card {{ $stats['pending'] ? 'warn' : '' }}">Pending approval <strong>{{ $stats['pending'] }}</strong> need your review</div>
        <div class="ga-card {{ $stats['missing'] ? 'bad' : '' }}">Not submitted <strong>{{ $stats['missing'] }}</strong> no availability yet</div>
        <div class="ga-card {{ $stats['low'] ? 'warn' : '' }}">Low cover <strong>{{ $stats['low'] }}</strong> shifts with under {{ $minGuards }} guards</div>
    </div>

    <div class="ga-panel">
        <div class="ga-filters">
            <input type="search" id="gaSearch" placeholder="Search guard..." aria-label="Search guard">
            <select id="gaRole" aria-label="Role">
                <option value="">Role: All roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role }}">{{ $role }}</option>
                @endforeach
            </select>
            <select id="gaStatus" aria-label="Status">
                <option value="">Status: All</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value ?: 'missing' }}">{{ $label }}</option>
                @endforeach
            </select>
            <select id="gaShift" aria-label="Shift">
                <option value="">Shift: Day and night</option>
                <option value="only-day">Day only</option>
                <option value="only-night">Night only</option>
            </select>
            <span class="ga-key"><i style="background:#c9ebd6;border-color:#8ccba5"></i> Available</span>
            <span class="ga-key"><i style="background:#fbeaea;border-color:#f0c9c9"></i> Not available</span>
            <span class="ga-key">– Not submitted</span>
            @if($gridWeek)
                <span class="ga-key"><i style="background:#e6e9ef;border-color:#cfd6e0"></i> Assigned</span>
                <span class="ga-key"><i style="background:#fff7e0;border:1px dashed #dba93a"></i> Draft</span>
            @endif
        </div>

        <div class="ga-scroll">
            <table class="ga-table" id="gaTable">
                <thead>
                    <tr>
                        <th class="who" rowspan="2">Guard</th>
                        @foreach($days as $day => $label)
                            <th colspan="2" class="day-start ga-date">{{ $label }}@if($gridWeek) <b>{{ $gridWeek->copy()->addDays($loop->index)->format('j') }}</b>@endif</th>
                        @endforeach
                        <th class="day-start" rowspan="2">Status</th>
                        @if($canCreate || $canUpdate || $canDelete)<th class="col-act" rowspan="2">Actions</th>@endif
                    </tr>
                    <tr>
                        @foreach($days as $day => $label)
                            <th class="day day-start">Day</th>
                            <th class="night">Night</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($guards as $guard)
                        <tr data-name="{{ Str::lower($guard->name) }}" data-role="{{ $guard->role }}" data-status="{{ $guard->status ?? 'missing' }}"
                            class="{{ $guard->status === 'rejected' ? 'ga-rejected' : '' }}">
                            <td class="who">
                                <div class="ga-who">
                                    <span class="ga-av">{{ collect(preg_split('/\s+/', trim($guard->name)))->filter()->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('') }}</span>
                                    <span><b>{{ $guard->name }}</b><small>{{ $guard->role }}</small></span>
                                </div>
                            </td>
                            @foreach($days as $day => $label)
                                @if($assigned = $busy[$guard->id][$day] ?? null)
                                    <td colspan="2" class="day-start ga-busy-cell">
                                        <span class="ga-busy {{ $assigned['draft'] ? 'draft' : '' }}" title="{{ $assigned['draft'] ? 'Draft' : 'Assigned' }}: {{ $assigned['site'] }}">
                                            <small>{{ $assigned['draft'] ? 'Draft' : 'Assigned' }}</small>{{ $assigned['site'] }}
                                        </span>
                                    </td>
                                    @continue
                                @endif
                                @foreach(['day', 'night'] as $period)
                                    @php $shifts = $guard->slots[$day][$period] ?? []; @endphp
                                    <td class="{{ $period }} {{ $period === 'day' ? 'day-start' : '' }}">
                                        @if($guard->status === null)
                                            <span class="ga-dash">–</span>
                                        @elseif($shifts)
                                            <span class="ga-yes" title="{{ implode(', ', $shifts) }}">✓ Yes</span>
                                        @else
                                            <span class="ga-no">× No</span>
                                        @endif
                                    </td>
                                @endforeach
                            @endforeach
                            <td class="day-start"><span class="ga-pill {{ $guard->status ?? 'missing' }}">{{ $statusLabels[$guard->status ?? ''] }}</span></td>
                            @if($canCreate || $canUpdate || $canDelete)
                                <td class="col-act">
                                    <div class="ga-act">
                                        @if($guard->status === null)
                                            @if($canCreate)
                                                <button type="button" data-bs-toggle="modal" data-bs-target="#weekModal" data-id="{{ $guard->id }}">Add</button>
                                            @endif
                                        @else
                                            @if($canUpdate)
                                                <button type="button" data-bs-toggle="modal" data-bs-target="#weekModal" data-id="{{ $guard->id }}">{{ $guard->status === 'pending' ? 'Review' : 'Edit' }}</button>
                                            @endif
                                            @if($canDelete)
                                                <form action="{{ route('availabilities.destroy') }}" method="POST" onsubmit="return confirm('Delete this guard\'s weekly availability?')">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="user_id" value="{{ $guard->id }}">
                                                    <button type="submit" class="del" title="Delete" aria-label="Delete availability">✕</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="17" class="py-5 text-muted">No employees found.</td></tr>
                    @endforelse
                    <tr id="gaNone" hidden><td colspan="17" class="py-4 text-muted">No guard matches these filters.</td></tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th class="who">Guards available</th>
                        @foreach($days as $day => $label)
                            @foreach(['day', 'night'] as $period)
                                <td class="{{ $period }} {{ $period === 'day' ? 'day-start' : '' }} {{ $totals[$day][$period] < $minGuards ? 'low' : '' }}">{{ $totals[$day][$period] }}</td>
                            @endforeach
                        @endforeach
                        <td class="day-start"></td>
                        @if($canCreate || $canUpdate || $canDelete)<td class="col-act"></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

{{-- Weekly availability: add / edit --}}
<div class="modal fade" id="weekModal" tabindex="-1" aria-labelledby="weekModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content border-0 rounded-4 shadow" id="weekForm" method="POST">
            @csrf
            <input type="hidden" name="_method" id="weekMethod" value="PUT">
            <input type="hidden" name="user_id" id="weekUser">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold" id="weekModalTitle"></h5>
                    <small class="text-muted">Select the shifts this guard can work. This repeats every week.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="ga-form-day head"><span></span><span>Day</span><span>Night</span></div>
                <div id="weekDays"></div>
                <div id="weekUserNotes" class="bg-light rounded-3 p-2 mt-3 small" hidden><strong>Employee notes:</strong> <span style="white-space:pre-line"></span></div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small" for="weekStatus">Status</label>
                        <select name="status" id="weekStatus" class="form-select rounded-3">
                            <option value="approved">Approved</option>
                            <option value="pending">Pending</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold small" for="weekNotes">Admin notes</label>
                        <textarea name="admin_notes" id="weekNotes" class="form-control rounded-3" rows="2" maxlength="2000" placeholder="Notes for the employee..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold" id="weekSave">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const guards  = @json($guardData);
    const days    = @json(array_keys($days));
    const options = @json($shiftOptions);
    const urls    = { POST: @json(route('availabilities.store')), PUT: @json(route('availabilities.update')) };
    const $       = id => document.getElementById(id);

    /* ---- add / edit popup ---- */
    $('weekModal').addEventListener('show.bs.modal', function (event) {
        const id     = event.relatedTarget.dataset.id;
        const guard  = guards[id];
        const isNew  = guard.status === null;

        $('weekModalTitle').textContent = (isNew ? 'Add availability: ' : 'Edit availability: ') + guard.name;
        $('weekMethod').value = isNew ? 'POST' : 'PUT';
        $('weekForm').action  = isNew ? urls.POST : urls.PUT;
        $('weekUser').value   = id;
        $('weekStatus').value = guard.status || 'approved';
        $('weekNotes').value  = guard.admin_notes || '';
        $('weekSave').textContent = isNew ? 'Save availability' : 'Update availability';
        $('weekUserNotes').hidden = !guard.user_notes;
        $('weekUserNotes').querySelector('span').textContent = guard.user_notes || '';

        $('weekDays').replaceChildren(...days.map(function (day) {
            const row  = document.createElement('div');
            const name = document.createElement('b');
            row.className = 'ga-form-day';
            name.textContent = day.charAt(0).toUpperCase() + day.slice(1);
            row.append(name);

            ['day', 'night'].forEach(function (period) {
                const chips = document.createElement('div');
                chips.className = 'ga-chips';
                options[period].forEach(function (shift) {
                    const label = document.createElement('label');
                    const input = document.createElement('input');
                    const text  = document.createElement('span');
                    input.type    = 'checkbox';
                    input.name    = 'shifts[' + day + '][]';
                    input.value   = shift;
                    input.checked = (guard.shifts[day] || []).includes(shift);
                    text.textContent = shift;
                    label.append(input, text);
                    chips.append(label);
                });
                row.append(chips);
            });
            return row;
        }));
    });

    $('weekForm').addEventListener('submit', () => { $('weekSave').disabled = true; });

    /* ---- filters ---- */
    function applyFilters() {
        const search = $('gaSearch').value.trim().toLowerCase();
        const role   = $('gaRole').value;
        const status = $('gaStatus').value;
        const rows   = [...document.querySelectorAll('#gaTable tbody tr[data-status]')];
        let shown = 0;

        rows.forEach(function (row) {
            const match = row.dataset.name.includes(search)
                && (!role || row.dataset.role === role)
                && (!status || row.dataset.status === status);
            row.hidden = !match;
            shown += match;
        });
        $('gaNone').hidden = shown > 0 || rows.length === 0;
    }

    ['gaSearch', 'gaRole', 'gaStatus'].forEach(id => $(id).addEventListener('input', applyFilters));

    function applyShift() {
        const shift = $('gaShift').value;
        $('gaTable').classList.remove('only-day', 'only-night');
        if (shift) $('gaTable').classList.add(shift);
        document.querySelectorAll('.ga-date, .ga-busy-cell').forEach(cell => { cell.colSpan = shift ? 1 : 2; });
    }

    $('gaShift').addEventListener('change', applyShift);

    // the Schedules page replaced the table rows: apply the chosen filters again
    document.addEventListener('availability:updated', function () {
        applyFilters();
        applyShift();
    });

    $('gaReview')?.addEventListener('click', function () {
        $('gaStatus').value = 'pending';
        applyFilters();
    });

    /* ---- print only the grid, in landscape ---- */
    const pageStyle = document.createElement('style');
    pageStyle.textContent = '@page { size: landscape; margin: 8mm; }';

    $('gaPrint').addEventListener('click', function () {
        document.body.classList.add('ga-printing');
        document.head.append(pageStyle);
        window.print();
    });
    window.addEventListener('afterprint', function () {
        document.body.classList.remove('ga-printing');
        pageStyle.remove();
    });

    applyShift();
    applyFilters(); // the browser may restore old filter values on reload
});
</script>
