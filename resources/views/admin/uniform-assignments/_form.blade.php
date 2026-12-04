@php
    $isEdit = isset($assignment);
    $val = fn ($key, $default = null) => old($key, $isEdit ? data_get($assignment, $key, $default) : $default);

    $assignType = old('assign_type', $isEdit ? $assignment->assign_type : 'employee');
    $dateVal = old('assignment_date', $isEdit ? $assignment->assignment_date?->format('Y-m-d') : now()->format('Y-m-d'));
    $returnVal = old('expected_return_date', $isEdit ? $assignment->expected_return_date?->format('Y-m-d') : '');
    $ackVal = session()->hasOldInput() ? old('require_acknowledgment') : ($isEdit ? $assignment->require_acknowledgment : true);
    $photoVal = session()->hasOldInput() ? old('require_handover_photo') : ($isEdit ? $assignment->require_handover_photo : false);
    $itemsStart = old('items', $initialItems->all());
@endphp

<style>
    /* read-only (auto-filled) fields: slightly different shade so they look locked */
    .field-locked,
    .field-locked:focus {
        background-color: #e8ecf4 !important;
        color: #5b6478 !important;
        border-style: dashed;
        cursor: not-allowed;
        box-shadow: none !important;
    }
</style>

<form action="{{ $isEdit ? route('uniform-assignments.update', $assignment->id) : route('uniform-assignments.store') }}" method="POST" id="assignmentForm">
    @csrf

    <h5 class="text-primary mb-2">Assign to</h5>
    <div class="d-flex gap-4 mb-3">
        <div class="form-check">
            <input class="form-check-input" type="radio" name="assign_type" id="type_employee" value="employee" {{ $assignType === 'employee' ? 'checked' : '' }}>
            <label class="form-check-label" for="type_employee">Employee</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="assign_type" id="type_site" value="site" {{ $assignType === 'site' ? 'checked' : '' }}>
            <label class="form-check-label" for="type_site">Site</label>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">City / Branch <span class="text-danger">*</span></label>
            <select name="city_id" class="form-select" required>
                <option value="">Select city</option>
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" {{ (string) $val('city_id') === (string) $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                @endforeach
            </select>
            @error('city_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Assignment date <span class="text-danger">*</span></label>
            <input type="date" name="assignment_date" class="form-control" value="{{ $dateVal }}" required>
            @error('assignment_date') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
    </div>

    {{-- Employee mode --}}
    <div class="row type-group" data-type="employee">
        <div class="col-md-6 mb-3">
            <label class="form-label">Employee name <span class="text-danger">*</span></label>
            <select name="user_id" class="form-select js-select2" data-placeholder="Search employee...">
                <option value=""></option>
                @foreach($employees as $employee)
                    <option value="{{ $employee->id }}" {{ (string) $val('user_id') === (string) $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                @endforeach
            </select>
            @error('user_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Assigned site</label>
            <select name="site_id" class="form-select js-select2" data-placeholder="Select site" data-allow-clear="1">
                <option value=""></option>
                @foreach($sites as $site)
                    <option value="{{ $site->id }}" {{ (string) $val('site_id') === (string) $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                @endforeach
            </select>
            @error('site_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
    </div>

    {{-- Site mode --}}
    <div class="row type-group" data-type="site">
        <div class="col-md-6 mb-3">
            <label class="form-label">Site name <span class="text-danger">*</span></label>
            <select name="site_id" class="form-select js-select2" data-placeholder="Search site...">
                <option value=""></option>
                @foreach($sites as $site)
                    <option value="{{ $site->id }}" {{ (string) $val('site_id') === (string) $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                @endforeach
            </select>
            @error('site_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Responsible employee / Supervisor</label>
            <select name="responsible_user_id" class="form-select js-select2" data-placeholder="Select employee" data-allow-clear="1">
                <option value=""></option>
                @foreach($employees as $employee)
                    <option value="{{ $employee->id }}" {{ (string) $val('responsible_user_id') === (string) $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                @endforeach
            </select>
            @error('responsible_user_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
    </div>

    <hr>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="text-primary mb-0">Items to assign</h5>
        <small class="text-muted">Quantity is taken out of Uniform stock when you confirm.</small>
    </div>
    @error('items') <div class="text-danger mb-2">{{ $message }}</div> @enderror

    <div id="itemRows"></div>

    <button type="button" class="btn btn-outline-secondary w-100 mb-3" id="addItemRow"><i class="mdi mdi-plus"></i> Add another item</button>

    <hr>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Issued by</label>
            <input type="text" class="form-control field-locked" value="{{ ($isEdit && $assignment->issued_by) ? $assignment->issued_by : (auth()->user()->name ?? '') }}" readonly tabindex="-1" title="Automatically set to the logged-in user">
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Expected return date</label>
            <input type="date" name="expected_return_date" class="form-control" value="{{ $returnVal }}">
            @error('expected_return_date') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-12 mb-3">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" rows="3" class="form-control" placeholder="Additional instructions or notes">{{ $val('remarks') }}</textarea>
            @error('remarks') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="form-check mb-2">
        <input type="checkbox" class="form-check-input" name="require_acknowledgment" id="require_acknowledgment" value="1" {{ $ackVal ? 'checked' : '' }}>
        <label class="form-check-label" for="require_acknowledgment">Require receiving employee acknowledgment</label>
    </div>
    <div class="form-check mb-4">
        <input type="checkbox" class="form-check-input" name="require_handover_photo" id="require_handover_photo" value="1" {{ $photoVal ? 'checked' : '' }}>
        <label class="form-check-label" for="require_handover_photo">Require handover photo</label>
    </div>

    <button type="submit" class="btn btn-primary px-4">{{ $isEdit ? 'Update Assignment' : 'Confirm Assignment' }}</button>
    <a href="{{ route('uniform-assignments.index') }}" class="btn btn-light px-4">Cancel</a>
</form>

@section('scripts')
<script>
(function () {
    const stock = @json($stockOptions);
    const conditions = @json($conditions);
    const startItems = @json(array_values($itemsStart));
    const rowsBox = document.getElementById('itemRows');
    let idx = 0;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    // ── Assign to: Employee / Site ─────────────────────────────
    function applyType() {
        const type = document.querySelector('input[name="assign_type"]:checked').value;
        document.querySelectorAll('.type-group').forEach(group => {
            const on = group.dataset.type === type;
            group.style.display = on ? '' : 'none';
            group.querySelectorAll('select, input').forEach(el => el.disabled = !on); // hidden group is not submitted
        });
    }
    document.querySelectorAll('input[name="assign_type"]').forEach(r => r.addEventListener('change', applyType));

    // ── Item rows ──────────────────────────────────────────────
    function addRow(data) {
        data = data || {};
        const i = idx++;
        const options = stock.map(s =>
            '<option value="' + s.id + '" data-available="' + s.available + '" data-size="' + esc(s.size) + '"' +
            (String(data.uniform_stock_id) === String(s.id) ? ' selected' : '') +
            (s.available <= 0 && String(data.uniform_stock_id) !== String(s.id) ? ' disabled' : '') + '>' +
            esc(s.label) + ' (' + s.available + ' in stock)</option>').join('');
        const conds = conditions.map(c => '<option value="' + c + '"' + ((data.condition || 'New') === c ? ' selected' : '') + '>' + c + '</option>').join('');

        const card = document.createElement('div');
        card.className = 'border rounded-3 p-3 mb-3 item-row';
        card.innerHTML =
            '<div class="d-flex justify-content-between align-items-center mb-2">' +
                '<strong class="item-title text-muted"></strong>' +
                '<button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="mdi mdi-close"></i></button>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-12 mb-3"><select name="items[' + i + '][uniform_stock_id]" class="form-select item-select" required>' +
                    '<option value=""></option>' + options + '</select></div>' +
                '<div class="col-md-4 mb-2"><label class="form-label">Quantity</label>' +
                    '<input type="number" min="1" name="items[' + i + '][quantity]" class="form-control item-qty" value="' + esc(data.quantity || 1) + '" required>' +
                    '<small class="text-muted item-hint"></small></div>' +
                '<div class="col-md-4 mb-2"><label class="form-label">Size / Asset ID</label>' +
                    '<input type="text" class="form-control item-size field-locked" value="" placeholder="Auto from item" readonly tabindex="-1" title="Comes from the selected item"></div>' +
                '<div class="col-md-4 mb-2"><label class="form-label">Condition</label>' +
                    '<select name="items[' + i + '][condition]" class="form-select">' + conds + '</select></div>' +
            '</div>';
        rowsBox.appendChild(card);

        const select = card.querySelector('.item-select');
        const qty = card.querySelector('.item-qty');
        const size = card.querySelector('.item-size');
        const hint = card.querySelector('.item-hint');

        $(select).select2({ placeholder: 'Select inventory item', width: '100%' });

        function refresh(fromUser) {
            const opt = select.options[select.selectedIndex];
            const available = opt && opt.dataset.available ? parseInt(opt.dataset.available, 10) : null;
            if (available !== null) {
                qty.max = available;
                hint.textContent = 'Available: ' + available;
                if (parseInt(qty.value || '0', 10) > available) qty.value = Math.max(available, 1);
                size.value = opt.dataset.size || '';
            } else {
                qty.removeAttribute('max');
                hint.textContent = '';
                size.value = '';
            }
        }
        $(select).on('change', () => refresh(true));
        refresh(false);

        card.querySelector('.remove-item').addEventListener('click', function () {
            if (rowsBox.querySelectorAll('.item-row').length <= 1) return;
            $(select).select2('destroy');
            card.remove();
            renumber();
        });
        renumber();
    }

    function renumber() {
        rowsBox.querySelectorAll('.item-row .item-title').forEach((el, n) => el.textContent = 'Item ' + (n + 1));
    }

    document.getElementById('addItemRow').addEventListener('click', () => addRow());

    $(function () {
        $('.js-select2').each(function () {
            $(this).select2({
                placeholder: $(this).data('placeholder') || '',
                allowClear: !!$(this).data('allow-clear'),
                width: '100%'
            });
        });
        (startItems.length ? startItems : [{}]).forEach(addRow);
        applyType();
    });
})();
</script>
@endsection
