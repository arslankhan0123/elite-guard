<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Site;
use App\Models\Tax;
use App\Services\CompanyProfileService;
use App\Services\QuotationMailSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    public function __construct(
        private QuotationMailSender $quotationMailSender,
        private CompanyProfileService $companyProfileService
    ) {
    }

    public function index(Request $request)
    {
        $query = Quotation::with(['company', 'customer', 'site'])->orderBy('id', 'desc');

        if ($request->filled('status')) {
            if ($request->status === 'expired') {
                $query->where('status', 'sent')->whereDate('valid_until', '<', today());
            } elseif ($request->status === 'sent') {
                $query->where('status', 'sent')->whereDate('valid_until', '>=', today());
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $quotations = $query->get();

        $totalQuotationsCount = Quotation::count();
        $totalQuotationsSum   = Quotation::sum('total');

        // "Pending" = sent and still valid
        $pending       = Quotation::where('status', 'sent')->whereDate('valid_until', '>=', today());
        $sentCount     = (clone $pending)->count();
        $sentSum       = (clone $pending)->sum('total');

        $acceptedCount = Quotation::where('status', 'accepted')->count();
        $acceptedSum   = Quotation::where('status', 'accepted')->sum('total');

        $draftCount    = Quotation::where('status', 'draft')->count();
        $draftSum      = Quotation::where('status', 'draft')->sum('total');

        return view('admin.quotations.index', compact(
            'quotations',
            'totalQuotationsCount',
            'totalQuotationsSum',
            'sentCount',
            'sentSum',
            'acceptedCount',
            'acceptedSum',
            'draftCount',
            'draftSum'
        ));
    }

    public function create()
    {
        $companies = Company::orderBy('name', 'asc')->get();
        $customers = Customer::orderBy('name', 'asc')->get();
        $nextQuotationNumber = Quotation::generateNextQuotationNumber();
        $products = Product::with('tax')->orderBy('name', 'asc')->get();
        $taxes = Tax::orderBy('name', 'asc')->get();
        $companyProfile = $this->companyProfileService->data();

        return view('admin.quotations.create', compact('companies', 'customers', 'nextQuotationNumber', 'products', 'taxes', 'companyProfile'));
    }

    public function getSitesByCompany($company_id)
    {
        $sites = Site::where('company_id', $company_id)->orderBy('name', 'asc')->get(['id', 'name']);
        return response()->json(['sites' => $sites]);
    }

    /** AJAX: next quotation number for a company. GET /quotations/next-number?company_id=5 */
    public function getNextQuotationNumber(Request $request)
    {
        $companyName = $request->filled('company_id') ? Company::find($request->company_id)?->name : null;

        return response()->json(['quotation_number' => Quotation::generateNextQuotationNumber($companyName)]);
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());
        $this->validateEmailRecipients($request);

        DB::beginTransaction();
        try {
            [$itemsData, $subtotal, $taxTotal] = $this->buildItems($request);

            $status = $request->input('action_type') === 'draft' ? 'draft' : 'sent';

            $quotation = Quotation::create([
                'quotation_number' => $request->quotation_number ?: Quotation::generateNextQuotationNumber(Company::find($request->company_id)?->name),
                'title'            => $request->title ?: 'Quotation',
                'summary'          => $request->summary,
                'company_id'       => $request->company_id,
                ...$this->customerData($request),
                'site_id'          => $request->site_id,
                'quotation_date'   => $request->quotation_date,
                'valid_until'      => $request->valid_until,
                'subtotal'         => $subtotal,
                'tax_total'        => $taxTotal,
                'total'            => $subtotal + $taxTotal,
                'notes'            => $request->notes,
                'status'           => $status,
            ]);

            foreach ($itemsData as $iData) {
                $quotation->items()->create($iData);
            }

            DB::commit();

            $emailMessage = $this->emailIfRequested($request, $quotation);

            return redirect()->route('quotations.index')->with('success', 'Quotation created successfully' . $emailMessage . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error creating quotation: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $quotation = Quotation::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $companyProfile = $this->companyProfileService->data();

        return view('admin.quotations.show', compact('quotation', 'companyProfile'));
    }

    public function downloadPdf($id)
    {
        $quotation = Quotation::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $companyProfile = $this->companyProfileService->data();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.quotations.pdf', compact('quotation', 'companyProfile'));

        return $pdf->download('Quotation_' . str_replace('/', '-', $quotation->quotation_number) . '.pdf');
    }

    public function edit($id)
    {
        $quotation = Quotation::with(['company', 'customer', 'site', 'items'])->findOrFail($id);
        $customers = Customer::orderBy('name', 'asc')->get();
        $companies = Company::orderBy('name', 'asc')->get();
        $sites = Site::where('company_id', $quotation->company_id)->orderBy('name', 'asc')->get();
        $products = Product::with('tax')->orderBy('name', 'asc')->get();
        $taxes = Tax::orderBy('name', 'asc')->get();
        $companyProfile = $this->companyProfileService->data();

        return view('admin.quotations.edit', compact('quotation', 'companies', 'customers', 'sites', 'products', 'taxes', 'companyProfile'));
    }

    public function update(Request $request, $id)
    {
        $quotation = Quotation::findOrFail($id);

        $request->validate($this->rules($quotation->id));
        $this->validateEmailRecipients($request);

        DB::beginTransaction();
        try {
            [$itemsData, $subtotal, $taxTotal] = $this->buildItems($request);

            if ($request->input('action_type') === 'draft') {
                $status = 'draft';
            } elseif (in_array($request->status, ['draft', 'sent', 'accepted', 'rejected'], true)) {
                $status = $request->status;
            } else {
                $status = 'sent';
            }

            $quotation->update([
                'quotation_number' => $request->quotation_number,
                'title'            => $request->title ?: 'Quotation',
                'summary'          => $request->summary,
                'company_id'       => $request->company_id,
                ...$this->customerData($request),
                'site_id'          => $request->site_id,
                'quotation_date'   => $request->quotation_date,
                'valid_until'      => $request->valid_until,
                'subtotal'         => $subtotal,
                'tax_total'        => $taxTotal,
                'total'            => $subtotal + $taxTotal,
                'notes'            => $request->notes,
                'status'           => $status,
            ]);

            $quotation->items()->delete();
            foreach ($itemsData as $iData) {
                $quotation->items()->create($iData);
            }

            DB::commit();

            $emailMessage = $this->emailIfRequested($request, $quotation);

            return redirect()->route('quotations.index')->with('success', 'Quotation updated successfully' . $emailMessage . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating quotation: ' . $e->getMessage());
        }
    }

    public function sendEmail($id)
    {
        $quotation = Quotation::with(['company', 'customer', 'site', 'items'])->findOrFail($id);

        $recipientEmail = $quotation->display_customer_email;
        if (! $recipientEmail) {
            return redirect()->back()->with('error', 'Unable to send quotation: the customer does not have an email address configured.');
        }

        try {
            $this->quotationMailSender->send($quotation, $recipientEmail);
            if ($quotation->status === 'draft') {
                $quotation->update(['status' => 'sent']);
            }
            return redirect()->back()->with('success', 'Quotation #' . $quotation->quotation_number . ' successfully emailed to ' . $recipientEmail . '.');
        } catch (\Exception $e) {
            logger()->error('Failed to send quotation email: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to send email to ' . $recipientEmail . ': ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        Quotation::findOrFail($id)->delete();

        return redirect()->route('quotations.index')->with('success', 'Quotation deleted successfully.');
    }

    // ───────────────────────── helpers ─────────────────────────

    private function rules(?int $ignoreId = null): array
    {
        return [
            'quotation_number' => 'required|string|unique:quotations,quotation_number' . ($ignoreId ? ',' . $ignoreId : ''),
            'title'            => 'required|string|max:255',
            'summary'          => 'nullable|string',
            'company_id'       => 'nullable|exists:companies,id',
            'customer_mode'    => 'nullable|in:existing,manual',
            'customer_id'      => 'required_unless:customer_mode,manual|nullable|exists:customers,id',
            'customer_name'    => 'required_if:customer_mode,manual|nullable|string|max:255',
            'customer_email'   => 'nullable|email|max:255',
            'customer_phone'   => 'nullable|string|max:50',
            'customer_address' => 'nullable|string|max:500',
            'site_id'          => 'nullable|exists:sites,id',
            'quotation_date'   => 'required|date',
            'valid_until'      => 'required|date|after_or_equal:quotation_date',
            'status'           => 'nullable|in:draft,sent,accepted,rejected,expired',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.product_service' => 'required|string',
            'items.*.description'     => 'nullable|string',
            'items.*.quantity'        => 'required|numeric|min:0',
            'items.*.rate'            => 'required|numeric|min:0',
            'items.*.tax'             => 'nullable|numeric|min:0',
            'items.*.tax_rate'        => 'nullable|numeric|min:0|max:100',
        ];
    }

    private function validateEmailRecipients(Request $request): void
    {
        if (! $request->boolean('send_email')) {
            return;
        }

        if ($request->input('customer_mode') === 'manual') {
            // Manually typed customer: the quotation goes to the typed email address.
            $request->validate([
                'email_recipient_email'   => 'required|email',
                'email_cc_customer_ids'   => 'nullable|array',
                'email_cc_customer_ids.*' => 'distinct|exists:customers,id',
            ]);
        } else {
            $request->validate([
                'email_recipient_id'      => 'required|exists:customers,id',
                'email_cc_customer_ids'   => 'nullable|array',
                'email_cc_customer_ids.*' => 'distinct|exists:customers,id',
            ]);

            if (! Customer::whereKey($request->email_recipient_id)->whereNotNull('email')->where('email', '<>', '')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_recipient_id' => 'The selected recipient does not have an email address.',
                ]);
            }
        }

        if (Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email_cc_customer_ids' => 'Every selected CC customer must have an email address.',
            ]);
        }
    }

    /** Either a saved customer, or the manually typed customer details. */
    private function customerData(Request $request): array
    {
        if ($request->input('customer_mode') === 'manual') {
            return [
                'customer_id'      => null,
                'customer_name'    => trim((string) $request->customer_name),
                'customer_email'   => $request->customer_email ?: null,
                'customer_phone'   => $request->customer_phone ?: null,
                'customer_address' => $request->customer_address ?: null,
            ];
        }

        return [
            'customer_id'      => $request->customer_id,
            'customer_name'    => null,
            'customer_email'   => null,
            'customer_phone'   => null,
            'customer_address' => null,
        ];
    }

    /** @return array{0: array, 1: float, 2: float} items, subtotal, tax total */
    private function buildItems(Request $request): array
    {
        $subtotal = 0;
        $taxTotal = 0;
        $itemsData = [];

        foreach ($request->items as $item) {
            $qty     = (float) ($item['quantity'] ?? 0);
            $rate    = (float) ($item['rate'] ?? 0);
            $taxRate = (float) ($item['tax_rate'] ?? 0);

            $itemSub = $qty * $rate;
            // Tax is always calculated on the full line amount (qty × rate)
            $itemTax = $taxRate > 0 ? round($itemSub * ($taxRate / 100), 2) : (float) ($item['tax'] ?? 0);

            $subtotal += $itemSub;
            $taxTotal += $itemTax;

            $itemsData[] = [
                'product_service' => $item['product_service'],
                'description'     => $this->itemDescription($item),
                'uom'             => $item['uom'] ?? null,
                'quantity'        => $qty,
                'rate'            => $rate,
                'tax'             => $itemTax,
                'tax_rate'        => $taxRate,
                'amount'          => $itemSub + $itemTax,
            ];
        }

        return [$itemsData, $subtotal, $taxTotal];
    }

    private function emailIfRequested(Request $request, Quotation $quotation): string
    {
        if (! $request->boolean('send_email')) {
            return '';
        }

        $quotation->load(['company', 'customer', 'site', 'items']);
        $recipientEmail = $request->input('customer_mode') === 'manual'
            ? $request->email_recipient_email
            : Customer::whereKey($request->email_recipient_id)->value('email');
        $ccEmails = Customer::whereIn('id', $request->input('email_cc_customer_ids', []))->whereNotNull('email')->pluck('email')->all();

        if (! $recipientEmail) {
            return ' (Note: Quotation saved, but the customer has no email address configured)';
        }

        try {
            $this->quotationMailSender->send($quotation, $recipientEmail, $ccEmails);
            if ($quotation->status === 'draft') {
                $quotation->update(['status' => 'sent']);
            }
            return ' and emailed to ' . $recipientEmail;
        } catch (\Exception $e) {
            logger()->error('Failed to send quotation email: ' . $e->getMessage());
            return ' (Note: Quotation saved, but email was not sent: ' . $e->getMessage() . ')';
        }
    }

    private function itemDescription(array $item): ?string
    {
        $productDescription = Product::where('name', $item['product_service'])->value('description');

        return filled($productDescription) ? $productDescription : ($item['description'] ?? null);
    }
}
