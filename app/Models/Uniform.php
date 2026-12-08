<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Tenant-scoped (default connection is the logged-in tenant's DB). */
class Uniform extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'description', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function stocks()
    {
        return $this->hasMany(UniformStock::class);
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->stocks->sum('quantity');
    }
}
