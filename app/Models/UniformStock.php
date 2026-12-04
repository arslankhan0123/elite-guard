<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniformStock extends Model
{
    protected $fillable = ['uniform_id', 'color', 'size', 'quantity'];

    public function uniform()
    {
        return $this->belongsTo(Uniform::class);
    }
}
