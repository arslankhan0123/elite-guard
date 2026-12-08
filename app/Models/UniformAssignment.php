<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

/** Tenant-scoped: lives in the logged-in tenant's database. */
class UniformAssignment extends Model
{
    use SoftDeletes;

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

    public function user()        { return $this->belongsTo(User::class, 'user_id')->withTrashed(); }
    public function responsible() { return $this->belongsTo(User::class, 'responsible_user_id')->withTrashed(); }
    public function site()        { return $this->belongsTo(Site::class)->withTrashed(); }
    public function city()        { return $this->belongsTo(City::class)->withTrashed(); }
    public function items()       { return $this->hasMany(UniformAssignmentItem::class); }

    /**
     * Called by the Trash page after the record is restored (inside a DB transaction):
     * the quantities were returned to stock when it was deleted, so take them out again.
     */
    public function onTrashRestore(): void
    {
        $this->load('items');

        foreach ($this->items as $item) {
            $stock = $item->uniform_stock_id ? UniformStock::lockForUpdate()->find($item->uniform_stock_id) : null;

            if (! $stock && $item->uniform_id) {
                $stock = UniformStock::lockForUpdate()
                    ->where('uniform_id', $item->uniform_id)
                    ->where('color', $item->color)
                    ->where('size', $item->size)
                    ->first();
            }

            if (! $stock || (int) $stock->quantity < (int) $item->quantity) {
                throw new \RuntimeException('Not enough stock to restore this assignment (' . $item->label . ').');
            }

            $stock->decrement('quantity', (int) $item->quantity);
        }
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
