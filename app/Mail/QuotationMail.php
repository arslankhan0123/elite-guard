<?php

namespace App\Mail;

use App\Models\Quotation;
use App\Services\CompanyProfileService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class QuotationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $quotation;

    public function __construct(Quotation $quotation)
    {
        $this->quotation = $quotation;
    }

    public function build()
    {
        $quotation = $this->quotation;
        $companyProfile = app(CompanyProfileService::class)->data();
        $pdf = Pdf::loadView('admin.quotations.pdf', compact('quotation', 'companyProfile'));

        return $this->subject('Quotation #' . $quotation->quotation_number . ' from ' . $companyProfile['name'])
                    ->view('emails.quotation', compact('quotation', 'companyProfile'))
                    ->attachData($pdf->output(), 'Quotation_' . str_replace('/', '-', $quotation->quotation_number) . '.pdf', [
                        'mime' => 'application/pdf',
                    ]);
    }
}
