<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniformAssignmentItem extends Model
{
    protected $fillable = [
        'uniform_assignment_id', 'uniform_id', 'uniform_stock_id', 'uniform_name',
        'color', 'size', 'size_asset_id', 'quantity', 'condition',
    ];

    public function assignment() { return $this->belongsTo(UniformAssignment::class, 'uniform_assignment_id'); }
    public function uniform()    { return $this->belongsTo(Uniform::class); }
    public function stock()      { return $this->belongsTo(UniformStock::class, 'uniform_stock_id'); }

    public function getLabelAttribute(): string
    {
        return trim($this->uniform_name . ' — ' . collect([$this->color, $this->size])->filter()->implode(' / '), ' —');
    }
}
