<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RequestForm extends Model
{
    use HasFactory, SoftDeletes;

    public const REQUEST_TYPES = [
        'Time-Off / Leave Request',
        'Shift Change / Swap Request',
        'Overtime Request',
        'Availability Update',
        'Uniform Request',
        'Equipment Request',
        'Vehicle Maintenance / Repair Request',
        'Fuel / Expense Reimbursement',
        'Payroll / Missing Hours Correction',
        'Employment Documents Request',
        'Complaint / Workplace Concern',
        'Other / General Request',
    ];

    public const PRIORITIES = ['Normal', 'Urgent'];

    public const STATUSES = ['Pending', 'Approved', 'Rejected'];

    protected $fillable = [
        'user_id',
        'employee_id',
        'city_id',
        'request_type',
        'priority',
        'required_date',
        'subject',
        'description',
        'declaration_confirmed',
        'status',
    ];

    protected $casts = [
        'required_date'         => 'date',
        'declaration_confirmed' => 'boolean',
    ];

    protected $appends = ['request_number'];

    public function getRequestNumberAttribute(): string
    {
        return 'REQ-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function city()
    {
        return $this->belongsTo(City::class)->withTrashed();
    }

    public function attachments()
    {
        return $this->hasMany(RequestFormAttachment::class);
    }
}
