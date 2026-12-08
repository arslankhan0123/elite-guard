@extends('dashboardLayouts.main')
@section('title', 'Create Quotation')

@section('breadcrumbTitle', 'Create Quotation')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('quotations.index') }}">Quotations</a></li>
<li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
<style>
    .quotation-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 24px;
        margin-bottom: 24px;
    }

    .billed-by-info {
        font-size: 0.85rem;
        color: #4b5563;
        line-height: 1.5;
        text-align: right;
    }

    .billed-by-info strong {
        font-weight: 700;
        color: #1f2937;
    }

    .form-control-custom {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.95rem;
        transition: border-color 0.15s ease-in-out;
    }
    .form-control-custom:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        outline: none;
    }

    .field-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 6px;
        display: block;
    }

    .table-products-services th {
        background-color: #f9fafb;
        color: #374151;
        font-weight: 600;
        font-size: 0.85rem;
        border-bottom: 1px solid #e5e7eb;
        padding: 12px 16px;
    }
    .table-products-services td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f3f4f6;
    }

    .btn-add-new-item {
        background-color: #eff6ff;
        color: #2563eb;
        border: 1px dashed #93c5fd;
        border-radius: 20px;
        padding: 6px 18px;
        font-size: 0.875rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .btn-add-new-item:hover {
        background-color: #dbeafe;
        border-color: #2563eb;
    }

    .summary-totals-box {
        text-align: right;
    }
    .summary-row {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }
    .summary-row .label {
        width: 120px;
        color: #6b7280;
        font-weight: 500;
        text-align: right;
        margin-right: 24px;
    }
    .summary-row .value {
        width: 100px;
        font-weight: 600;
        color: #111827;
        text-align: right;
    }
    .summary-row.total-row .label,
    .summary-row.total-row .value {
        font-size: 1.15rem;
        font-weight: 700;
        color: #111827;
    }

    .bottom-actions-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin-top: 30px;
    }
    .cc-customer-menu { max-height: 260px; overflow-y: auto; }
    .cc-customer-option { display: flex; align-items: flex-start; gap: 9px; padding: 8px 12px; cursor: pointer; }
    .cc-customer-option:hover { background: #f3f6fb; }
    .cc-customer-option input { margin-top: 4px; }
</style>

<form action="{{ route('quotations.store') }}" method="POST" id="quotationForm">
    @csrf

    <!-- Quotation Header Box -->
    <div class="quotation-card">
        <h5 class="fw-bold text-dark mb-0" id="quotationHeaderNumber">Quotation #{{ $nextQuotationNumber }}</h5>
    </div>

    <!-- Business Information Box -->
    <div class="quotation-card">
        <h6 class="fw-bold text-dark mb-4">Business Information</h6>
        <div class="row align-items-center">
            <div class="col-md-6">
                <img src="{{ $companyProfile['logo_url'] }}" alt="{{ $companyProfile['name'] }} Logo" height="60" style="object-fit: contain;">
            </div>
            <div class="col-md-6">
                <div class="billed-by-info">
                    <strong>Quoted By:</strong><br>
                    <strong>{{ $companyProfile['name'] }}</strong><br>
                    @if($companyProfile['address']){{ $companyProfile['address'] }}<br>@endif
                    @if($companyProfile['email']){{ $companyProfile['email'] }}<br>@endif
                    @if($companyProfile['phone']){{ $companyProfile['phone'] }}<br>@endif
                    @if($companyProfile['website'])<a href="{{ $companyProfile['website'] }}">{{ $companyProfile['website'] }}</a>@endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quotation title and summary Box -->
    <div class="quotation-card">
        <h6 class="fw-bold text-dark mb-4">Quotation title and summary</h6>
        
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="field-label">Quotation Title *</label>
                <input type="text" name="title" class="form-control form-control-custom" value="Quotation" required>
            </div>
            <div class="col-md-6">
                <label class="field-label">Subject</label>
                <input type="text" name="summary" class="form-control form-control-custom" placeholder="e.g. Proposal for security guard services at your site">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="field-label">Quotation Date *</label>
                <input type="date" name="quotation_date" class="form-control form-control-custom" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-6">
                <label class="field-label">Valid Until *</label>
                <input type="date" name="valid_until" class="form-control form-control-custom" value="{{ date('Y-m-d') }}" required>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="field-label">Quotation Number *</label>
                <input type="text" name="quotation_number" id="quotationNumberInput" class="form-control form-control-custom bg-light" value="{{ $nextQuotationNumber }}" readonly required>
            </div>
        </div>
    </div>

    <!-- Quoted To Box -->
    <div class="quotation-card">
        <h6 class="fw-bold text-dark mb-4">Quoted To</h6>
        @php $customerMode = old('customer_mode', 'existing'); @endphp
        <div class="row g-3">
            <div class="col-12">
                <div class="btn-group btn-group-sm" role="group" aria-label="Customer type">
                    <input type="radio" class="btn-check" name="customer_mode" id="cmExisting" value="existing" {{ $customerMode === 'existing' ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary" for="cmExisting"><i class="fa fa-users me-1"></i> Select existing customer</label>
                    <input type="radio" class="btn-check" name="customer_mode" id="cmManual" value="manual" {{ $customerMode === 'manual' ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary" for="cmManual"><i class="fa fa-pen me-1"></i> Enter customer manually</label>
                </div>
            </div>
            <div class="col-md-6" id="existingCustomerBox">
                <label class="field-label">Customer *</label>
                <select name="customer_id" id="customer_id" class="form-select form-control-custom">
                    <option value="">Select Customer *</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }}{{ $customer->company_name ? ' — ' . $customer->company_name : '' }}</option>
                    @endforeach
                </select>
                @if($customers->isEmpty())<small class="text-muted">No saved customers yet. Use "Enter customer manually" or <a href="{{ route('customers.index') }}">add a customer</a>.</small>@endif
            </div>
            <div class="col-12 d-none" id="manualCustomerBox">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="field-label">Customer Name *</label>
                        <input type="text" name="customer_name" id="customer_name" class="form-control form-control-custom" maxlength="255" placeholder="e.g. John Smith / ABC Trading" value="{{ old('customer_name') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Email (optional)</label>
                        <input type="email" name="customer_email" id="customer_email" class="form-control form-control-custom" maxlength="255" placeholder="client@example.com" value="{{ old('customer_email') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Phone (optional)</label>
                        <input type="text" name="customer_phone" id="customer_phone" class="form-control form-control-custom" maxlength="50" value="{{ old('customer_phone') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Address (optional)</label>
                        <input type="text" name="customer_address" id="customer_address" class="form-control form-control-custom" maxlength="500" value="{{ old('customer_address') }}">
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <label class="field-label">Company (optional)</label>
                <select name="company_id" id="company_id" class="form-select form-control-custom">
                    <option value="">Select Company</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="field-label">Site</label>
                <select name="site_id" id="site_id" class="form-select form-control-custom">
                    <option value="">Site</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Products & Services Box -->
    <div class="quotation-card">
        <h6 class="fw-bold text-dark mb-4">Products & Services</h6>
        
        <div class="table-responsive mb-3">
            <table class="table table-products-services" id="itemsTable">
                <thead>
                    <tr>
                        <th width="30%">Product/Service</th>
                        <th width="10%">UOM</th>
                        <th width="12%">Quantity</th>
                        <th width="12%">Rate</th>
                        <th width="12%">Tax</th>
                        <th width="12%">Amount</th>
                        <th width="40"></th>
                    </tr>
                </thead>
                <tbody id="itemsContainer">
                    <!-- Rows will be dynamically added here -->
                </tbody>
            </table>
        </div>

        <div class="text-center py-2">
            <button type="button" class="btn-add-new-item" id="addNewItemBtn">
                <i class="fa fa-plus-circle"></i> Add New
            </button>
        </div>
    </div>

    <!-- Note & Summary Totals Box -->
    <div class="quotation-card">
        <div class="row g-4">
            <div class="col-md-6">
                <h6 class="fw-bold text-dark mb-3">Note</h6>
                <textarea name="notes" class="form-control form-control-custom" rows="4" placeholder="Notes"></textarea>
            </div>
            <div class="col-md-6">
                <div class="summary-totals-box pt-4">
                    <div class="summary-row">
                        <span class="label">Subtotal</span>
                        <span class="value" id="subtotalDisplay">$ 0.00</span>
                    </div>
                    <div class="summary-row">
                        <span class="label">Tax</span>
                        <span class="value" id="taxDisplay">$ 0.00</span>
                    </div>
                    <div class="summary-row total-row border-top pt-2">
                        <span class="label">Total</span>
                        <span class="value" id="totalDisplay">$ 0.00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Actions Bar -->
    <div class="bottom-actions-bar mb-5 flex-wrap">
        <div class="form-check form-switch me-3 d-inline-flex align-items-center">
            <input class="form-check-input me-2" type="checkbox" name="send_email" value="1" id="sendEmail" style="width: 2.2em; height: 1.2em; cursor: pointer;">
            <label class="form-check-label fw-semibold text-dark" for="sendEmail" style="cursor: pointer;">
                <i class="fa fa-envelope text-primary me-1"></i> Send email to client
            </label>
        </div>
        <div id="emailRecipients" class="row g-2 w-100 mt-2 d-none">
            <div class="col-md-6">
                <div id="emailRecipientSelectBox">
                <label class="field-label" for="email_recipient_id">Send quotation to *</label>
                <select name="email_recipient_id" id="email_recipient_id" class="form-select form-control-custom" disabled>
                    <option value="">Select recipient</option>
                    @foreach($customers as $customer)
                        @if(filled($customer->email))<option value="{{ $customer->id }}" {{ old('email_recipient_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }} — {{ $customer->email }}</option>@endif
                    @endforeach
                </select>
                </div>
                <div id="emailRecipientManualBox" class="d-none">
                    <label class="field-label" for="email_recipient_email">Send quotation to (email) *</label>
                    <input type="email" name="email_recipient_email" id="email_recipient_email" class="form-control form-control-custom" disabled value="{{ old('email_recipient_email') }}" placeholder="client@example.com">
                </div>
            </div>
            <div class="col-md-6">
                <label class="field-label">CC (optional)</label>
                <div class="dropdown cc-customer-dropdown" id="ccCustomerDropdown">
                    <button class="form-select form-control-custom text-start bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" disabled id="ccCustomerToggle">Select CC recipients</button>
                    <div class="dropdown-menu w-100 p-0 shadow-sm">
                        <div class="p-2 border-bottom"><input type="search" class="form-control form-control-sm" id="ccCustomerSearch" placeholder="Search customers..."></div>
                        <div class="cc-customer-menu">
                            @foreach($customers as $customer)
                                @if(filled($customer->email))<label class="cc-customer-option" data-search="{{ strtolower($customer->name.' '.$customer->email) }}"><input type="checkbox" name="email_cc_customer_ids[]" value="{{ $customer->id }}" {{ in_array($customer->id, old('email_cc_customer_ids', [])) ? 'checked' : '' }} disabled><span>{{ $customer->name }}<small class="d-block text-muted">{{ $customer->email }}</small></span></label>@endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-light rounded-pill px-4" id="previewBtn">Preview</button>
        <button type="submit" name="action_type" value="draft" class="btn btn-outline-secondary rounded-pill px-4">Save As Draft</button>
        <button type="submit" name="action_type" value="save" class="btn btn-primary rounded-pill px-4" style="background-color: #2563eb; border-color: #2563eb;">Save and Continue</button>
    </div>
</form>

<!-- New Product or Service Modal (Screenshot 1) -->
<div class="modal fade" id="newProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-3">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">New Product or Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="newProductForm">
                    @csrf
                    <div class="mb-3">
                        <input type="text" name="name" id="modalProductName" class="form-control form-control-custom" placeholder="Name*" required>
                    </div>
                    <div class="mb-3">
                        <textarea name="description" id="modalProductDescription" class="form-control form-control-custom" rows="3" placeholder="Description*" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-size-12 text-muted mb-1">Price ($)</label>
                        <input type="number" step="0.01" min="0" name="price" id="modalProductPrice" class="form-control form-control-custom" value="0" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label font-size-12 text-muted mb-1">Tax</label>
                        <select name="tax_id" id="modalProductTax" class="form-select form-control-custom">
                            <option value="">Tax</option>
                            <option value="add_new_tax">Add New Tax</option>
                            @foreach($taxes as $tax)
                                <option value="{{ $tax->id }}" data-rate="{{ $tax->rate }}">{{ $tax->name }} ({{ number_format($tax->rate, 2) }}%)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #2563eb; border-color: #2563eb;">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add New Tax Modal (Screenshot 2) -->
<div class="modal fade" id="newTaxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content rounded-3">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Add New Tax</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="newTaxForm">
                    @csrf
                    <div class="mb-3">
                        <label class="field-label">Tax Name *</label>
                        <input type="text" name="name" id="modalTaxName" class="form-control form-control-custom" placeholder="e.g. GST" required>
                    </div>
                    <div class="mb-3">
                        <label class="field-label">Tax Rate (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" name="rate" id="modalTaxRate" class="form-control form-control-custom" placeholder="e.g. 5" required>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #2563eb; border-color: #2563eb;">Create Tax</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="quotationPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Quotation Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="modalPreviewBody">
                <!-- Live preview injected by JS -->
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let itemIndex = 0;
    let productsList = @json($products);
    let taxesList = @json($taxes);
    let $activeRowSelect = null;

    function isManualCustomer() { return $('input[name="customer_mode"]:checked').val() === 'manual'; }

    function toggleEmailRecipients() {
        const enabled = $('#sendEmail').is(':checked');
        const manual = isManualCustomer();
        $('#emailRecipients').toggleClass('d-none', !enabled);
        $('#emailRecipientSelectBox').toggleClass('d-none', manual);
        $('#emailRecipientManualBox').toggleClass('d-none', !manual);
        $('#email_recipient_id').prop('disabled', !enabled || manual).prop('required', enabled && !manual);
        $('#email_recipient_email').prop('disabled', !enabled || !manual).prop('required', enabled && manual);
        $('#ccCustomerToggle, .cc-customer-option input').prop('disabled', !enabled);
    }
    $('#sendEmail').on('change', toggleEmailRecipients);

    function toggleCustomerMode() {
        const manual = isManualCustomer();
        $('#existingCustomerBox').toggleClass('d-none', manual);
        $('#manualCustomerBox').toggleClass('d-none', !manual);
        $('#customer_id').prop('disabled', manual).prop('required', !manual);
        $('#manualCustomerBox :input').prop('disabled', !manual);
        $('#customer_name').prop('required', manual);
        if (manual && !$('#email_recipient_email').val()) { $('#email_recipient_email').val($('#customer_email').val()); }
        toggleEmailRecipients();
    }
    $('input[name="customer_mode"]').on('change', toggleCustomerMode);
    $('#customer_email').on('input', function() {
        if (isManualCustomer()) { $('#email_recipient_email').val(this.value); }
    });
    toggleCustomerMode();
    function updateCcCustomerLabel() {
        const selected = $('.cc-customer-option input:checked').map(function() { return $(this).closest('label').find('span').contents().first().text().trim(); }).get();
        $('#ccCustomerToggle').text(selected.length ? selected.join(', ') : 'Select CC recipients');
    }
    $('.cc-customer-option input').on('change', updateCcCustomerLabel);
    $('#ccCustomerSearch').on('input', function() {
        const search = this.value.toLowerCase();
        $('.cc-customer-option').each(function() { $(this).toggle($(this).data('search').includes(search)); });
    });
    updateCcCustomerLabel();

    // Update Header Quotation Number live
    $('#quotationNumberInput').on('input', function() {
        const val = $(this).val() || '{{ $nextQuotationNumber }}';
        $('#quotationHeaderNumber').text('Quotation #' + val);
    });

    // Dynamic Client -> Site Dropdown + Quotation Number Update
    $('#company_id').on('change', function() {
        const companyId = $(this).val();
        const $siteDropdown = $('#site_id');
        $siteDropdown.html('<option value="">Site</option>');

        if (companyId) {
            // Load sites for selected company
            $.ajax({
                url: '{{ url("quotations/sites-by-company") }}/' + companyId,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.sites && response.sites.length > 0) {
                        $.each(response.sites, function(index, site) {
                            $siteDropdown.append('<option value="' + site.id + '">' + site.name + '</option>');
                        });
                    }
                }
            });

            // Auto-generate quotation number based on selected company
            $.ajax({
                url: '{{ route("quotations.nextNumber") }}',
                type: 'GET',
                data: { company_id: companyId },
                dataType: 'json',
                success: function(response) {
                    if (response.quotation_number) {
                        $('#quotationNumberInput').val(response.quotation_number);
                        $('#quotationHeaderNumber').text('Quotation #' + response.quotation_number);
                    }
                }
            });
        } else {
            // No company selected — reset to generic number
            $.ajax({
                url: '{{ route("quotations.nextNumber") }}',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.quotation_number) {
                        $('#quotationNumberInput').val(response.quotation_number);
                        $('#quotationHeaderNumber').text('Quotation #' + response.quotation_number);
                    }
                }
            });
        }
    });

    function renderProductOptions(selectedName = '') {
        let optionsHtml = '<option value="">Select Product or Service</option>';
        productsList.forEach(function(prod) {
            const selected = (prod.name === selectedName) ? 'selected' : '';
            const taxRate = prod.tax ? prod.tax.rate : 0;
            optionsHtml += `<option value="${prod.name}" data-price="${prod.price}" data-tax-rate="${taxRate}" ${selected}>${prod.name}</option>`;
        });
        optionsHtml += `<option value="create_new">Create New</option>`;
        return optionsHtml;
    }

    function addRow(selectedProduct = '', qty = 1, rate = 0, tax = 0, taxRate = 0, uom = '') {
        const optionsHtml = renderProductOptions(selectedProduct);
        const taxPlaceholder = parseFloat(taxRate) > 0 ? parseFloat(taxRate) + '%' : 'No Tax';
        const rowId = `item_row_${itemIndex}`;
        const rowHtml = `
            <tr id="${rowId}" class="item-row">
                <td>
                    <select name="items[${itemIndex}][product_service]" class="form-select form-control-custom product-service-select" required>
                        ${optionsHtml}
                    </select>
                    <input type="hidden" name="items[${itemIndex}][description]" class="description-input" value="">
                    <input type="hidden" name="items[${itemIndex}][tax_rate]" class="tax-rate-input" value="${taxRate}">
                </td>
                <td>
                    <select name="items[${itemIndex}][uom]" class="form-select form-control-custom uom-select">
                        <option value="" ${uom === '' ? 'selected' : ''}>-- UOM --</option>
                        <option value="Hour" ${uom === 'Hour' ? 'selected' : ''}>Hour</option>
                        <option value="Patrol" ${uom === 'Patrol' ? 'selected' : ''}>Patrol</option>
                        <option value="Call" ${uom === 'Call' ? 'selected' : ''}>Call</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="items[${itemIndex}][quantity]" class="form-control form-control-custom qty-input" value="${qty}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="items[${itemIndex}][rate]" class="form-control form-control-custom rate-input" value="${rate}">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="items[${itemIndex}][tax]" class="form-control form-control-custom tax-input" value="${tax}" readonly style="background:#f8f9fa;cursor:not-allowed;" placeholder="${taxPlaceholder}">
                </td>
                <td>
                    <input type="text" readonly name="items[${itemIndex}][amount]" class="form-control form-control-custom amount-input fw-semibold" value="0.00">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm text-danger remove-row-btn"><i class="fa fa-times font-size-16"></i></button>
                </td>
            </tr>
        `;

        $('#itemsContainer').append(rowHtml);
        itemIndex++;
        recalculateTotals();
    }

    // Handle selection change in Product/Service dropdown
    $(document).on('change', '.product-service-select', function() {
        const val = $(this).val();
        const $row = $(this).closest('tr');

        if (val === 'create_new') {
            $activeRowSelect = $(this);
            $('#newProductForm')[0].reset();
            const modal = new bootstrap.Modal(document.getElementById('newProductModal'));
            modal.show();
            $(this).val('');
            return;
        }

        const selectedOption = $(this).find('option:selected');
        const selectedProduct = productsList.find(prod => prod.name === val);
        $row.find('.description-input').val(selectedProduct ? (selectedProduct.description || '') : '');
        const price = parseFloat(selectedOption.data('price')) || 0;
        const taxRate = parseFloat(selectedOption.data('tax-rate')) || 0;
        const qty = parseFloat($row.find('.qty-input').val()) || 1;

        $row.find('.rate-input').val(price.toFixed(2));
        $row.find('.tax-rate-input').val(taxRate);
        const calculatedTax = (qty * price) * (taxRate / 100);
        $row.find('.tax-input').val(calculatedTax.toFixed(2));
        // Show tax rate % as placeholder
        $row.find('.tax-input').attr('placeholder', taxRate > 0 ? taxRate + '%' : 'No Tax');

        const rowAmount = (qty * price) + calculatedTax;
        $row.find('.amount-input').val(rowAmount.toFixed(2));

        recalculateTotals();
    });

    // Handle "Add New Tax" selection inside Product Modal
    $('#modalProductTax').on('change', function() {
        if ($(this).val() === 'add_new_tax') {
            $('#newTaxForm')[0].reset();
            const newTaxModal = new bootstrap.Modal(document.getElementById('newTaxModal'));
            newTaxModal.show();
            $(this).val('');
        }
    });

    // Save Tax via AJAX
    $('#newTaxForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '{{ route("taxes.storeAjax") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success && response.tax) {
                    const tax = response.tax;
                    taxesList.push(tax);
                    const newOption = `<option value="${tax.id}" data-rate="${tax.rate}" selected>${tax.name} (${parseFloat(tax.rate).toFixed(2)}%)</option>`;
                    $('#modalProductTax option[value="add_new_tax"]').after(newOption);
                    
                    const taxModalEl = document.getElementById('newTaxModal');
                    const modalObj = bootstrap.Modal.getInstance(taxModalEl);
                    if (modalObj) modalObj.hide();
                }
            },
            error: function(err) {
                alert('Error creating tax. Please try again.');
            }
        });
    });

    // Save Product via AJAX
    $('#newProductForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '{{ route("products.storeAjax") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success && response.product) {
                    const prod = response.product;
                    productsList.push(prod);

                    // Update all product dropdowns
                    $('.product-service-select').each(function() {
                        const currentVal = $(this).val();
                        $(this).html(renderProductOptions(currentVal));
                    });

                    // Select product in active row and trigger calculations
                    if ($activeRowSelect) {
                        $activeRowSelect.val(prod.name).trigger('change');
                    }

                    const prodModalEl = document.getElementById('newProductModal');
                    const modalObj = bootstrap.Modal.getInstance(prodModalEl);
                    if (modalObj) modalObj.hide();
                }
            },
            error: function(err) {
                alert('Error creating product. Please ensure the name is unique.');
            }
        });
    });

    // Add initial row automatically on page load
    addRow();

    $('#addNewItemBtn').on('click', function() {
        addRow();
    });

    $(document).on('click', '.remove-row-btn', function() {
        $(this).closest('tr').remove();
        recalculateTotals();
    });

    $(document).on('input change', '.qty-input, .rate-input', function() {
        const $row = $(this).closest('tr');
        const qty = parseFloat($row.find('.qty-input').val()) || 0;
        const rate = parseFloat($row.find('.rate-input').val()) || 0;
        const taxRate = parseFloat($row.find('.tax-rate-input').val()) || 0;

        // Recalculate tax on full amount (qty × rate) when qty or rate changes
        if (taxRate > 0) {
            const recalcTax = (qty * rate) * (taxRate / 100);
            $row.find('.tax-input').val(recalcTax.toFixed(2));
        }

        const tax = parseFloat($row.find('.tax-input').val()) || 0;
        const rowAmount = (qty * rate) + tax;
        $row.find('.amount-input').val(rowAmount.toFixed(2));

        recalculateTotals();
    });



    function recalculateTotals() {
        let subtotal = 0;
        let totalTax = 0;

        $('.item-row').each(function() {
            const qty = parseFloat($(this).find('.qty-input').val()) || 0;
            const rate = parseFloat($(this).find('.rate-input').val()) || 0;
            const tax = parseFloat($(this).find('.tax-input').val()) || 0;

            subtotal += (qty * rate);
            totalTax += tax;
        });

        const grandTotal = subtotal + totalTax;

        $('#subtotalDisplay').text('$ ' + subtotal.toFixed(2));
        $('#taxDisplay').text('$ ' + totalTax.toFixed(2));
        $('#totalDisplay').text('$ ' + grandTotal.toFixed(2));
    }

    // Modal Preview Handler
    $('#previewBtn').on('click', function() {
        const quotationNum = $('#quotationNumberInput').val();
        const clientName = isManualCustomer() ? ($('#customer_name').val() || '').trim() : ($('#customer_id').val() ? $('#customer_id option:selected').text() : '');
        const siteName = $('#site_id option:selected').text();
        const quotationDate = $('input[name="quotation_date"]').val();
        const validUntil = $('input[name="valid_until"]').val();
        const subtotal = $('#subtotalDisplay').text();
        const tax = $('#taxDisplay').text();
        const total = $('#totalDisplay').text();

        let itemsPreviewHtml = '';
        $('.item-row').each(function() {
            const svc = $(this).find('.product-service-select').val() || 'N/A';
            const qty = $(this).find('.qty-input').val() || 0;
            const rate = $(this).find('.rate-input').val() || 0;
            const amt = $(this).find('.amount-input').val() || 0.00;

            itemsPreviewHtml += `
                <tr>
                    <td>${svc}</td>
                    <td class="text-center">${qty}</td>
                    <td class="text-end">$ ${parseFloat(rate).toFixed(2)}</td>
                    <td class="text-end">$ ${parseFloat(amt).toFixed(2)}</td>
                </tr>
            `;
        });

        const previewHtml = `
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <img src="{{ asset('logo.png') }}" height="50">
                </div>
                <div class="text-end">
                    <h4 class="fw-bold mb-0">QUOTATION</h4>
                    <span class="text-muted">#${quotationNum}</span>
                </div>
            </div>
            <hr>
            <div class="row mb-4">
                <div class="col-6">
                    <strong class="text-dark">Quoted To:</strong><br>
                    ${clientName || 'Customer Name'}<br>
                    ${siteName !== 'Site' ? siteName : ''}
                </div>
                <div class="col-6 text-end">
                    <strong>Quotation Date:</strong> ${quotationDate}<br>
                    <strong>Valid Until:</strong> ${validUntil}
                </div>
            </div>
            <table class="table table-bordered mb-4">
                <thead>
                    <tr class="table-light">
                        <th>Product/Service</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Rate</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${itemsPreviewHtml}
                </tbody>
            </table>
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <table class="table table-borderless">
                        <tr><td><strong>Subtotal:</strong></td><td class="text-end">${subtotal}</td></tr>
                        <tr><td><strong>Tax:</strong></td><td class="text-end">${tax}</td></tr>
                        <tr class="table-light fs-5"><td><strong>Total:</strong></td><td class="text-end"><strong>${total}</strong></td></tr>
                    </table>
                </div>
            </div>
        `;

        $('#modalPreviewBody').html(previewHtml);
        const modal = new bootstrap.Modal(document.getElementById('quotationPreviewModal'));
        modal.show();
    });
});
</script>
@endsection
