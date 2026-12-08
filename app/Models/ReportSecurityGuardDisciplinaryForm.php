<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportSecurityGuardDisciplinaryForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'site_id',
        'supervisor_id',
        'employee_id',
        'employee_name',
        'employee_id_license',
        'site_property',
        'warning_date',
        'supervisor',
        'shift_time',
        'department_client',
        'reference_number',
        'violation_type',
        'classification_severity',
        'classification_severity_other',
        'incident_date',
        'incident_time',
        'location',
        'reported_by',
        'reported_by_id',
        'incident_summary',
        'corrective_action',
        'action_taken',
        'issued_by',
        'issued_by_title',
        'employee_signature',
        'signature_date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed();
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withTrashed();
    }
}
