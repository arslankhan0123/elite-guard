<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'type',
        'title',
        'message',
        'shift_id',
        'user_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Notifications the given user may see. SuperAdmin sees everything; an Admin only sees the
     * types he has the "Listing" permission for (config admin_permissions.notification_types).
     * Types that are not listed in the config stay visible as before.
     */
    public function scopeVisibleTo($query, $user)
    {
        if (! $user || $user->role === 'SuperAdmin') {
            return $query;
        }

        $gated   = config('admin_permissions.notification_types', []);
        $allowed = array_values(array_filter($gated, fn ($type) => $user->hasAdminPermission($type, 'list')));

        return $query->where(function ($q) use ($gated, $allowed) {
            $q->whereNotIn('type', $gated)->orWhereIn('type', $allowed);
        });
    }

    // Scope: only unread
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
