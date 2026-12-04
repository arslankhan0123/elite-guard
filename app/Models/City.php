<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Lives in the tenant database (default connection is switched to "tenant"
 * by SetTenantConnection), so every query is automatically scoped to the
 * logged-in tenant.
 */
class City extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'province', 'country', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }
}
