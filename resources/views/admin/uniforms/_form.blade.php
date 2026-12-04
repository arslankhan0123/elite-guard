@php
    $isEdit = isset($uniform);
    $stockRows = old('stocks', $isEdit
        ? $uniform->stocks->map(fn ($s) => ['color' => $s->color, 'size' => $s->size, 'quantity' => $s->quantity])->all()
        : [['color' => '', 'size' => '', 'quantity' => 0]]);
    if (empty($stockRows)) { $stockRows = [['color' => '', 'size' => '', 'quantity' => 0]]; }
    $stockRows = array_values($stockRows);
@endphp
<form action="{{ $isEdit ? route('uniforms.update', $uniform->id) : route('uniforms.store') }}" method="POST">
    @csrf

    <h5 class="text-primary">Uniform Information</h5>
    <div class="row mt-3">
        <div class="col-md-6 mb-3">
            <label class="form-label">Uniform Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $isEdit ? $uniform->name : '') }}" required placeholder="e.g. Shirt, Pant, Jacket, Cap">
            @error('name') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label">Status <span class="text-danger">*</span></label>
            @php $statusVal = old('status', $isEdit ? (int) $uniform->status : 1); @endphp
            <select name="status" class="form-select" required>
                <option value="1" {{ (string) $statusVal === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ (string) $statusVal === '0' ? 'selected' : '' }}>Inactive</option>
            </select>
            @error('status') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-12 mb-3">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" value="{{ old('description', $isEdit ? $uniform->description : '') }}" placeholder="Optional note">
            @error('description') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 mb-2">
        <h5 class="text-primary mb-0">Stock (Color / Size / Quantity)</h5>
        <button type="button" class="btn btn-sm btn-success" id="addStockRow"><i class="mdi mdi-plus"></i> Add Row</button>
    </div>
    @error('stocks') <div class="text-danger mb-2">{{ $message }}</div> @enderror

    <div class="table-responsive">
        <table class="table table-bordered align-middle" id="stockTable">
            <thead class="table-light">
                <tr>
                    <th>Color</th>
                    <th>Size</th>
                    <th style="width:160px;">Quantity</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody id="stockRows">
                @foreach($stockRows as $i => $row)
                <tr>
                    <td>
                        <input type="text" name="stocks[{{ $i }}][color]" class="form-control" list="colorOptions" value="{{ $row['color'] ?? '' }}" placeholder="e.g. Black">
                        @error("stocks.$i.color") <span class="text-danger">{{ $message }}</span> @enderror
                    </td>
                    <td>
                        <input type="text" name="stocks[{{ $i }}][size]" class="form-control" list="sizeOptions" value="{{ $row['size'] ?? '' }}" placeholder="e.g. M">
                        @error("stocks.$i.size") <span class="text-danger">{{ $message }}</span> @enderror
                    </td>
                    <td>
                        <input type="number" min="0" name="stocks[{{ $i }}][quantity]" class="form-control" value="{{ $row['quantity'] ?? 0 }}" required>
                        @error("stocks.$i.quantity") <span class="text-danger">{{ $message }}</span> @enderror
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-stock-row" title="Remove row"><i class="mdi mdi-close"></i></button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <small class="text-muted">Same color + size twice? Quantities are added together on save.</small>

    <datalist id="colorOptions">
        @foreach(['Black','White','Blue','Navy Blue','Light Blue','Grey','Green','Red','Khaki','Brown','Yellow'] as $c)<option value="{{ $c }}">@endforeach
    </datalist>
    <datalist id="sizeOptions">
        @foreach(['XS','S','M','L','XL','XXL','3XL','4XL'] as $sz)<option value="{{ $sz }}">@endforeach
    </datalist>

    <div class="row mt-4">
        <div class="col-12">
            <button type="submit" class="btn btn-primary px-4">{{ $isEdit ? 'Update Uniform' : 'Create Uniform' }}</button>
            <a href="{{ route('uniforms.index') }}" class="btn btn-light px-4">Cancel</a>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const body = document.getElementById('stockRows');
    let next = {{ count($stockRows) }};

    document.getElementById('addStockRow').addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" name="stocks[' + next + '][color]" class="form-control" list="colorOptions" placeholder="e.g. Black"></td>' +
            '<td><input type="text" name="stocks[' + next + '][size]" class="form-control" list="sizeOptions" placeholder="e.g. M"></td>' +
            '<td><input type="number" min="0" name="stocks[' + next + '][quantity]" class="form-control" value="0" required></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-stock-row" title="Remove row"><i class="mdi mdi-close"></i></button></td>';
        body.appendChild(tr);
        next++;
    });

    body.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-stock-row');
        if (!btn) return;
        if (body.querySelectorAll('tr').length <= 1) return; // keep at least one row
        btn.closest('tr').remove();
    });
});
</script>
