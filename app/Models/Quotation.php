<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = ['draft', 'sent', 'accepted', 'rejected', 'expired'];

    protected $fillable = [
        'quotation_number',
        'title',
        'summary',
        'company_id',
        'customer_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'site_id',
        'quotation_date',
        'valid_until',
        'subtotal',
        'tax_total',
        'total',
        'notes',
        'status',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    /**
     * Status shown to the user. A "sent" quotation whose validity date has
     * passed is displayed as "expired" (the stored status is left untouched).
     */
    public function getCalculatedStatusAttribute(): string
    {
        $status = strtolower($this->status ?? 'draft');

        if ($status === 'sent' && $this->valid_until
            && \Carbon\Carbon::parse($this->valid_until)->startOfDay()->lt(\Carbon\Carbon::today())) {
            return 'expired';
        }

        return in_array($status, self::STATUSES, true) ? $status : 'sent';
    }

    /** Customer name: saved customer, else the manually typed one, else the company. */
    public function getDisplayCustomerNameAttribute(): string
    {
        return $this->customer?->name ?: ($this->customer_name ?: ($this->company?->name ?: 'N/A'));
    }

    public function getDisplayCustomerCompanyAttribute(): ?string
    {
        return $this->customer?->company_name;
    }

    public function getDisplayCustomerEmailAttribute(): ?string
    {
        return $this->customer?->email ?: ($this->customer_email ?: null);
    }

    public function getDisplayCustomerPhoneAttribute(): ?string
    {
        return $this->customer?->phone ?: ($this->customer_phone ?: null);
    }

    public function getDisplayCustomerAddressAttribute(): ?string
    {
        return $this->customer?->address ?: ($this->customer_address ?: null);
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * Generate next quotation number: QT/AL/01, QT/AL/02 ... (QT/GEN/01 without a company).
     */
    public static function generateNextQuotationNumber(?string $companyName = null): string
    {
        $initials = $companyName ? Invoice::generateInitials($companyName) : 'GEN';
        $prefix   = 'QT/' . $initials . '/';

        $latest = self::withTrashed()->where('quotation_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if (! $latest) {
            return $prefix . '01';
        }

        $numberPart = str_replace($prefix, '', $latest->quotation_number);
        $next = is_numeric($numberPart) ? (int) $numberPart + 1 : 1;

        return $prefix . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }
}
