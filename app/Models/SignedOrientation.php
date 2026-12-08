<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SignedOrientation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'orientation_id',
        'agreed',
        'document',
        'signature',
    ];

    /**
     * Get the user that signed the orientation.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the orientation that was signed.
     */
    public function orientation()
    {
        return $this->belongsTo(Orientation::class)->withTrashed();
    }

    /**
     * Get the answers for this signed orientation.
     */
    public function answers()
    {
        return $this->hasMany(SignedOrientationAnswer::class, 'signed_orientation_id');
    }
}
