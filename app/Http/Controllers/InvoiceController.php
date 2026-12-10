<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Site;
use App\Models\Tax;
use App\Services\InvoiceMailSender;
use App\Services\CompanyProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function __construct(
        private InvoiceMailSender $invoiceMailSender,
        private CompanyProfileService $companyProfileService
    )
    {
    }

    public function index(Request $request)
    {
        // Auto-update status for invoices based on due date & payment
        $allNonFinalInvoices = Invoice::whereNotIn('status', ['draft', 'paid', 'waiting_for_po'])->get();
        foreach ($allNonFinalInvoices as $inv) {
            $expected = $inv->calculated_status;
            if ($inv->status !== $expected) {
                $inv->update(['status' => $expected]);
            }
        }

        $query = $this->filteredQuery($request);

        $filterCustomers = Customer::orderBy('name', 'asc')->get(['id', 'name']);
        $filterCompanies = Company::orderBy('name', 'asc')->get(['id', 'name']);
        $filterSites = Site::when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->orderBy('name', 'asc')->get(['id', 'name']);

        $invoices = $query->get();

        // Calculate Dashboard Stats matching Screenshot 1
        $totalInvoicesCount = Invoice::count();
        $totalInvoicesSum = Invoice::sum('total');

        $totalOverdueCount = Invoice::where('status', 'overdue')->count();
        $totalOverdueSum = Invoice::where('status', 'overdue')->sum('amount_due');

        $paidCount = Invoice::where('status', 'paid')->count();
        $paidSum = Invoice::where('status', 'paid')->sum('total');

        $draftCount = Invoice::where('status', 'draft')->count();
        $draftSum = Invoice::where('status', 'draft')->sum('total');

        $activeCount = Invoice::where('status', 'active')->count();
        $activeSum = Invoice::where('status', 'active')->sum('amount_due');

        $waitingCount = Invoice::where('status', 'waiting_for_po')->count();
        $waitingSum = Invoice::where('status', 'waiting_for_po')->sum('amount_due');

        return view('admin.invoices.index', compact(
            'invoices',
            'totalInvoicesCount',
            'totalInvoicesSum',
            'totalOverdueCount',
            'totalOverdueSum',
            'paidCount',
            'paidSum',
            'draftCount',
            'draftSum',
            'activeCount',
            'activeSum',
            'waitingCount',
            'waitingSum',
            'filterCustomers',
            'filterCompanies',
            'filterSites'
        ));
    }

    public function create()
    {
        $companies = Company::orderBy('name', 'asc')->get();
        $customers = Customer::orderBy('name', 'asc')->get();
        // No company selected yet — use generic prefix; JS will update on company select
        $nextInvoiceNumber = Invoice::generateNextInvoiceNumber();
        $products = Product::with('tax')->orderBy('name', 'asc')->get();
        $taxes = Tax::orderBy('name', 'asc')->get();

        $companyProfile = $this->companyProfileService->data();

        return view('admin.invoices.create', compact('companies', 'customers', 'nextInvoiceNumber', 'products', 'taxes', 'companyProfile'));
    }

    public function getSitesByCompany($company_id)
    {
        $sites = Site::where('company_id', $company_id)->orderBy('name', 'asc')->get(['id', 'name']);
        return response()->json(['sites' => $sites]);
    }

    /**
     * AJAX: return the next invoice number for a given company.
     * GET /invoices/next-number?company_id=5
     */
    public function getNextInvoiceNumber(Request $request)
    {
        $companyName = null;
        if ($request->filled('company_id')) {
            $company = Company::find($request->company_id);
            $companyName = $company?->name;
        }

        $number = Invoice::generateNextInvoiceNumber($companyName);
        return response()->json(['invoice_number' => $number]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_number' => 'required|string|unique:invoices,invoice_number',
            'title'          => 'required|string|max:255',
            'summary'        => 'nullable|string',
            'company_id'     => 'nullable|exists:companies,id',
            'customer_id'    => 'required|exists:customers,id',
            'site_id'        => 'nullable|exists:sites,id',
            'invoice_date'   => 'required|date',
            'due_date'       => 'required|date',
            'po_so_number'   => 'nullable|string|max:255',
            'status'         => 'nullable|in:active,overdue,paid,draft,waiting_for_po',
            'notes'          => 'nullable|string',
            'items'          => 'required|array|min:1',
            'items.*.product_service' => 'required|string',
            'items.*.description'    => 'nullable|string',
            'items.*.quantity'        => 'required|numeric|min:0',
            'items.*.rate'            => 'required|numeric|min:0',
            'items.*.tax'             => 'nullable|numeric|min:0',
            'items.*.tax_rate'        => 'nullable|numeric|min:0|max:100',
        ]);

        if ($request->boolean('send_email')) {
            $request->validate([
                'email_recipient_id' => 'required|exists:customers,id',
                'email_cc_customer_ids' => 'nullable|array',
                'email_cc_customer_ids.*' => 'distinct|exists:customers,id',
            ]);
            if (! Customer::whereKey($request->email_recipient_id)->whereNotNull('email')->where('email', '<>', '')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_recipient_id' => 'The selected recipient does not have an email address.',
                ]);
            }
            if (Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_cc_customer_ids' => 'Every selected CC customer must have an email address.',
                ]);
            }
        }

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $taxTotal = 0;

            $itemsData = [];
            foreach ($request->items as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                $taxRate = (float) ($item['tax_rate'] ?? 0);

                $itemSub = $qty * $rate;
                // Tax is always calculated on full line amount (qty × rate)
                $itemTax = $taxRate > 0 ? round($itemSub * ($taxRate / 100), 2) : (float) ($item['tax'] ?? 0);
                $itemAmount = $itemSub + $itemTax;

                $subtotal += $itemSub;
                $taxTotal += $itemTax;

                $itemsData[] = [
                    'product_service' => $item['product_service'],
                    'description'    => $this->invoiceItemDescription($item),
                    'uom'             => $item['uom'] ?? null,
                    'quantity'        => $qty,
                    'rate'            => $rate,
                    'tax'             => $itemTax,
                    'tax_rate'        => $taxRate,
                    'amount'          => $itemAmount,
                ];
            }

            $grandTotal = $subtotal + $taxTotal;
            if ($request->input('action_type') === 'draft') {
                $status = 'draft';
            } else {
                $dueDate = \Carbon\Carbon::parse($request->due_date)->startOfDay();
                $status = $dueDate->lt(\Carbon\Carbon::today()) ? 'overdue' : 'active';
            }
            $invoiceNumber = $request->invoice_number ?: Invoice::generateNextInvoiceNumber(
                Company::find($request->company_id)?->name
            );

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'title'          => $request->title ?: 'Invoice',
                'summary'        => $request->summary,
                'company_id'     => $request->company_id,
                'customer_id'    => $request->customer_id,
                'site_id'        => $request->site_id,
                'invoice_date'   => $request->invoice_date,
                'due_date'       => $request->due_date,
                'po_so_number'   => $request->po_so_number,
                'subtotal'       => $subtotal,
                'tax_total'      => $taxTotal,
                'total'          => $grandTotal,
                'amount_due'     => $status === 'paid' ? 0.00 : $grandTotal,
                'notes'          => $request->notes,
                'status'         => $status,
            ]);

            foreach ($itemsData as $iData) {
                $invoice->items()->create($iData);
            }

            DB::commit();

            $emailMessage = '';
            if ($request->has('send_email') && $request->send_email == '1') {
                $invoice->load(['company', 'customer', 'site', 'items']);
                $recipientEmail = Customer::whereKey($request->email_recipient_id)->value('email');
                $ccEmails = Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->whereNotNull('email')->pluck('email')->all();
                if ($recipientEmail) {
                    try {
                        $this->invoiceMailSender->send($invoice, $recipientEmail, $ccEmails);
                        $emailMessage = ' and emailed to ' . $recipientEmail;
                    } catch (\Exception $e) {
                        logger()->error('Failed to send invoice email on create: ' . $e->getMessage());
                        $emailMessage = ' (Note: Invoice saved, but email was not sent: ' . $e->getMessage() . ')';
                    }
                } else {
                    $emailMessage = ' (Note: Invoice saved, but the selected customer has no email address configured)';
                }
            }

            return redirect()->route('invoices.index')->with('success', 'Invoice created successfully' . $emailMessage . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error creating invoice: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $invoice = Invoice::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $companyProfile = $this->companyProfileService->data();

        return view('admin.invoices.show', compact('invoice', 'companyProfile'));
    }

    private function filteredQuery(Request $request)
    {
        $query = Invoice::with(['company', 'customer', 'site'])->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('site_id')) {
            $query->where('site_id', $request->site_id);
        }

        if ($request->filled('invoice_from')) {
            $query->whereDate('invoice_date', '>=', $request->invoice_from);
        }
        if ($request->filled('invoice_to')) {
            $query->whereDate('invoice_date', '<=', $request->invoice_to);
        }

        if ($request->filled('due_from')) {
            $query->whereDate('due_date', '>=', $request->due_from);
        }
        if ($request->filled('due_to')) {
            $query->whereDate('due_date', '<=', $request->due_to);
        }

        if ($request->filled('min_amount')) {
            $query->where('total', '>=', (float) $request->min_amount);
        }
        if ($request->filled('max_amount')) {
            $query->where('total', '<=', (float) $request->max_amount);
        }

        if ($request->input('email_status') === 'sent') {
            $query->whereNotNull('last_emailed_at');
        } elseif ($request->input('email_status') === 'not_sent') {
            $query->whereNull('last_emailed_at');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('po_so_number', 'like', "%{$search}%")
                  ->orWhereHas('company', function ($c) use ($search) {
                      $c->where('name', 'like', "%{$search}%");
                  })->orWhereHas('customer', function ($c) use ($search) {
                      $c->where('name', 'like', "%{$search}%");
                  });
            });
        }

        return $query;
    }

    private function exportRows(Request $request)
    {
        $query = $this->filteredQuery($request);

        if ($request->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->input('ids'))));
            $query->whereIn('id', $ids);
        }

        return $query->get()->map(function ($inv) {
            $status = strtolower($inv->calculated_status);
            $statusLabel = match ($status) {
                'paid' => 'Paid',
                'draft' => 'Draft',
                'overdue' => 'Overdue',
                'waiting_for_po' => 'Waiting For PO',
                default => 'Active',
            };

            return [
                'Date'          => \Carbon\Carbon::parse($inv->invoice_date)->format('M d, Y'),
                'Invoice'       => $inv->invoice_number,
                'Customer'      => $inv->customer?->name ?: ($inv->company?->name ?: 'N/A'),
                'Site'          => $inv->site?->name ?: '',
                'PO/SO Number'  => $inv->po_so_number ?: '',
                'Total'         => (float) $inv->total,
                'Amount Due'    => (float) $inv->amount_due,
                'Due Date'      => \Carbon\Carbon::parse($inv->due_date)->format('M d, Y'),
                'Status'        => $statusLabel,
                'Last Email'    => $inv->last_emailed_at
                    ? $inv->last_emailed_at->format('M d, Y h:i A') . ($inv->last_emailed_to ? ' (' . $inv->last_emailed_to . ')' : '')
                    : 'Not sent',
            ];
        });
    }

    public function exportExcel(Request $request)
    {
        $rows = $this->exportRows($request);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\InvoicesExport($rows),
            'Invoices_' . now()->format('Y-m-d_His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->exportRows($request);
        $generatedAt = now()->format('d M Y, h:i A');
        $companyProfile = $this->companyProfileService->data();

        $statusLabels = ['active' => 'Active', 'overdue' => 'Overdue', 'paid' => 'Paid', 'draft' => 'Draft', 'waiting_for_po' => 'Waiting For PO'];
        $filters = [];
        if ($request->filled('status')) {
            $filters['Status'] = $statusLabels[$request->status] ?? ucfirst((string) $request->status);
        }
        if ($request->filled('customer_id')) {
            $filters['Customer'] = Customer::find($request->customer_id)?->name ?? '-';
        }
        if ($request->filled('company_id')) {
            $filters['Company'] = Company::find($request->company_id)?->name ?? '-';
        }
        if ($request->filled('site_id')) {
            $filters['Site'] = Site::find($request->site_id)?->name ?? '-';
        }
        if ($request->filled('invoice_from') || $request->filled('invoice_to')) {
            $filters['Invoice Date'] = ($request->invoice_from ?: 'Any') . ' - ' . ($request->invoice_to ?: 'Any');
        }
        if ($request->filled('due_from') || $request->filled('due_to')) {
            $filters['Due Date'] = ($request->due_from ?: 'Any') . ' - ' . ($request->due_to ?: 'Any');
        }
        if ($request->filled('min_amount') || $request->filled('max_amount')) {
            $filters['Amount'] = ($request->min_amount ?: 'Any') . ' - ' . ($request->max_amount ?: 'Any');
        }
        if ($request->input('email_status') === 'sent') {
            $filters['Email'] = 'Sent';
        } elseif ($request->input('email_status') === 'not_sent') {
            $filters['Email'] = 'Not sent';
        }
        if ($request->filled('search')) {
            $filters['Search'] = $request->search;
        }
        if ($request->filled('ids')) {
            $filters['Selection'] = 'Selected / searched rows only';
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.invoices.export-pdf', compact('rows', 'generatedAt', 'companyProfile', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('invoice-listing-' . now()->format('Ymd-His') . '.pdf');
    }

    public function downloadPdf($id)
    {
        $invoice = Invoice::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $companyProfile = $this->companyProfileService->data();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.invoices.pdf', compact('invoice', 'companyProfile'));
        $safeNumber = str_replace('/', '-', $invoice->invoice_number);
        return $pdf->download('Invoice_' . $safeNumber . '.pdf');
    }

    public function edit($id)
    {
        $invoice = Invoice::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $customers = Customer::orderBy('name', 'asc')->get();
        $companies = Company::orderBy('name', 'asc')->get();
        $sites = Site::where('company_id', $invoice->company_id)->orderBy('name', 'asc')->get();
        $products = Product::with('tax')->orderBy('name', 'asc')->get();
        $taxes = Tax::orderBy('name', 'asc')->get();
        $companyProfile = $this->companyProfileService->data();

        return view('admin.invoices.edit', compact('invoice', 'companies', 'customers', 'sites', 'products', 'taxes', 'companyProfile'));
    }

    public function update(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);

        $request->validate([
            'invoice_number' => 'required|string|unique:invoices,invoice_number,' . $invoice->id,
            'title'          => 'required|string|max:255',
            'summary'        => 'nullable|string',
            'company_id'     => 'nullable|exists:companies,id',
            'customer_id'    => 'required|exists:customers,id',
            'site_id'        => 'nullable|exists:sites,id',
            'invoice_date'   => 'required|date',
            'due_date'       => 'required|date',
            'po_so_number'   => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
            'items'          => 'required|array|min:1',
            'items.*.product_service' => 'required|string',
            'items.*.description'    => 'nullable|string',
            'items.*.quantity'        => 'required|numeric|min:0',
            'items.*.rate'            => 'required|numeric|min:0',
            'items.*.tax'             => 'nullable|numeric|min:0',
            'items.*.tax_rate'        => 'nullable|numeric|min:0|max:100',
        ]);

        if ($request->boolean('send_email')) {
            $request->validate([
                'email_recipient_id' => 'required|exists:customers,id',
                'email_cc_customer_ids' => 'nullable|array',
                'email_cc_customer_ids.*' => 'distinct|exists:customers,id',
            ]);
            if (! Customer::whereKey($request->email_recipient_id)->whereNotNull('email')->where('email', '<>', '')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_recipient_id' => 'The selected recipient does not have an email address.',
                ]);
            }
            if (Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_cc_customer_ids' => 'Every selected CC customer must have an email address.',
                ]);
            }
        }

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $taxTotal = 0;

            $itemsData = [];
            foreach ($request->items as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                $taxRate = (float) ($item['tax_rate'] ?? 0);

                $itemSub = $qty * $rate;
                // Tax is always calculated on full line amount (qty × rate)
                $itemTax = $taxRate > 0 ? round($itemSub * ($taxRate / 100), 2) : (float) ($item['tax'] ?? 0);
                $itemAmount = $itemSub + $itemTax;

                $subtotal += $itemSub;
                $taxTotal += $itemTax;

                $itemsData[] = [
                    'product_service' => $item['product_service'],
                    'description'    => $this->invoiceItemDescription($item),
                    'uom'             => $item['uom'] ?? null,
                    'quantity'        => $qty,
                    'rate'            => $rate,
                    'tax'             => $itemTax,
                    'tax_rate'        => $taxRate,
                    'amount'          => $itemAmount,
                ];
            }

            $grandTotal = $subtotal + $taxTotal;
            if ($request->input('action_type') === 'draft') {
                $status = 'draft';
            } elseif ($request->filled('status') && in_array($request->status, ['paid', 'waiting_for_po'], true)) {
                $status = $request->status;
            } else {
                $dueDate = \Carbon\Carbon::parse($request->due_date)->startOfDay();
                $status = $dueDate->lt(\Carbon\Carbon::today()) ? 'overdue' : 'active';
            }

            $invoice->update([
                'invoice_number' => $request->invoice_number,
                'title'          => $request->title ?: 'Invoice',
                'summary'        => $request->summary,
                'company_id'     => $request->company_id,
                'customer_id'    => $request->customer_id,
                'site_id'        => $request->site_id,
                'invoice_date'   => $request->invoice_date,
                'due_date'       => $request->due_date,
                'po_so_number'   => $request->po_so_number,
                'subtotal'       => $subtotal,
                'tax_total'      => $taxTotal,
                'total'          => $grandTotal,
                'amount_due'     => $status === 'paid' ? 0.00 : $grandTotal,
                'notes'          => $request->notes,
                'status'         => $status,
            ]);

            $invoice->items()->delete();
            foreach ($itemsData as $iData) {
                $invoice->items()->create($iData);
            }

            DB::commit();

            $emailMessage = '';
            if ($request->has('send_email') && $request->send_email == '1') {
                $invoice->load(['company', 'customer', 'site', 'items']);
                $recipientEmail = Customer::whereKey($request->email_recipient_id)->value('email');
                $ccEmails = Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->whereNotNull('email')->pluck('email')->all();
                if ($recipientEmail) {
                    try {
                        $this->invoiceMailSender->send($invoice, $recipientEmail, $ccEmails);
                        $emailMessage = ' and emailed to ' . $recipientEmail;
                    } catch (\Exception $e) {
                        logger()->error('Failed to send invoice email on update: ' . $e->getMessage());
                        $emailMessage = ' (Note: Invoice saved, but email was not sent: ' . $e->getMessage() . ')';
                    }
                } else {
                    $emailMessage = ' (Note: Invoice saved, but the selected customer has no email address configured)';
                }
            }

            return redirect()->route('invoices.index')->with('success', 'Invoice updated successfully' . $emailMessage . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating invoice: ' . $e->getMessage());
        }
    }

    public function sendEmail($id)
    {
        $invoice = Invoice::with(['company', 'customer', 'site', 'items'])->findOrFail($id);

        $recipientEmail = $invoice->customer?->email;
        if (!$recipientEmail) {
            return redirect()->back()->with('error', 'Unable to send invoice: selected customer does not have an email address configured.');
        }

        try {
            $this->invoiceMailSender->send($invoice, $recipientEmail);
            return redirect()->back()->with('success', 'Invoice #' . $invoice->invoice_number . ' successfully emailed to ' . $recipientEmail . '.');
        } catch (\Exception $e) {
            logger()->error('Failed to send invoice email: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to send email to ' . $recipientEmail . ': ' . $e->getMessage());
        }
    }

    /**
     * Create an independent copy of an invoice (new number, new dates, own copies of the items).
     */
    public function duplicate($id)
    {
        $source = Invoice::with('items')->findOrFail($id);

        DB::beginTransaction();
        try {
            $today = \Carbon\Carbon::today();
            $termDays = 0;
            if ($source->invoice_date && $source->due_date) {
                $termDays = max(0, (int) $source->invoice_date->diffInDays($source->due_date, false));
            }
            $dueDate = $today->copy()->addDays($termDays);

            $copy = Invoice::create([
                'invoice_number' => Invoice::generateNextInvoiceNumber($source->company?->name),
                'title'          => $source->title,
                'summary'        => $source->summary,
                'company_id'     => $source->company_id,
                'customer_id'    => $source->customer_id,
                'site_id'        => $source->site_id,
                'invoice_date'   => $today,
                'due_date'       => $dueDate,
                'po_so_number'   => $source->po_so_number,
                'subtotal'       => $source->subtotal,
                'tax_total'      => $source->tax_total,
                'total'          => $source->total,
                'amount_due'     => $source->total,
                'notes'          => $source->notes,
                'status'         => 'active',
            ]);

            foreach ($source->items as $item) {
                $copy->items()->create($item->only([
                    'product_service', 'description', 'uom', 'quantity', 'rate', 'tax', 'tax_rate', 'amount',
                ]));
            }

            DB::commit();

            return redirect()->route('invoices.index')
                ->with('success', 'Invoice duplicated as ' . $copy->invoice_number . '. You can edit its dates or items now.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('invoices.index')->with('error', 'Error duplicating invoice: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice deleted successfully.');
    }

    private function invoiceItemDescription(array $item): ?string
    {
        $productDescription = Product::where('name', $item['product_service'])->value('description');

        return filled($productDescription) ? $productDescription : ($item['description'] ?? null);
    }
}
