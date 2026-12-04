<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tenant-scoped: lives in the logged-in tenant's database. */
class UniformAssignment extends Model
{
    protected $fillable = [
        'assign_type', 'user_id', 'site_id', 'responsible_user_id', 'city_id',
        'assignment_date', 'issued_by', 'expected_return_date', 'remarks',
        'require_acknowledgment', 'require_handover_photo', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'assignment_date'        => 'date',
            'expected_return_date'   => 'date',
            'require_acknowledgment' => 'boolean',
            'require_handover_photo' => 'boolean',
        ];
    }

    public function user()        { return $this->belongsTo(User::class, 'user_id'); }
    public function responsible() { return $this->belongsTo(User::class, 'responsible_user_id'); }
    public function site()        { return $this->belongsTo(Site::class); }
    public function city()        { return $this->belongsTo(City::class); }
    public function items()       { return $this->hasMany(UniformAssignmentItem::class); }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
