<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'designation',
        'dob',
        'sin',
        'phone',
        'email',
        'address',
        'city',
        'city_id',
        'province',
        'postal_code',
        'emergency_contact_name',
        'emergency_contact_phone',
        'profile_picture',
    ];

    public function cityRecord()
    {
        return $this->belongsTo(City::class, 'city_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
