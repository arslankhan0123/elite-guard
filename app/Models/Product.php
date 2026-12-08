<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'price',
        'tax_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function tax()
    {
        return $this->belongsTo(Tax::class)->withTrashed();
    }
}
