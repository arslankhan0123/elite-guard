<div class="modal fade" id="deleteTenantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="deleteTenantForm" class="modal-content" style="background:#1a1d27;border:1px solid #2a2d3e;">
            @csrf @method('DELETE')
            <div class="modal-header" style="border-color:#2a2d3e;">
                <h6 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Delete tenant permanently</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">This will permanently delete <strong id="dtName"></strong>:</p>
                <ul class="small text-muted">
                    <li>its database <code class="text-warning" id="dtDb"></code> (all data)</li>
                    <li>its master record and logins</li>
                    <li>its uploaded media files (files also used by any other tenant are kept)</li>
                </ul>
                <p class="small text-danger fw-semibold">This cannot be undone.</p>
                <label class="form-label small">Type the tenant name to confirm</label>
                <input type="text" name="confirm_name" id="dtConfirm" class="form-control" autocomplete="off" required>
            </div>
            <div class="modal-footer" style="border-color:#2a2d3e;">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="dtSubmit" class="btn btn-sm btn-danger" disabled>
                    <i class="bi bi-trash me-1"></i>Delete forever
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('deleteTenantModal');
    if (!modal) return;
    var expected = '';
    var input = document.getElementById('dtConfirm');
    var submit = document.getElementById('dtSubmit');

    modal.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget;
        expected = b.getAttribute('data-name');
        document.getElementById('deleteTenantForm').action = b.getAttribute('data-action');
        document.getElementById('dtName').textContent = expected;
        document.getElementById('dtDb').textContent = b.getAttribute('data-db');
        input.value = '';
        submit.disabled = true;
    });

    input.addEventListener('input', function () {
        submit.disabled = input.value.trim() !== expected;
    });
});
</script>
