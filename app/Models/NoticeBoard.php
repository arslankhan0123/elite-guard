<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NoticeBoard extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'date',
        'subject',
        'long_description',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
