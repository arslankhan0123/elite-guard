<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $modules = ['schedule-previous', 'schedule-next', 'schedule-filters'];

    /**
     * Existing admins who can already list Schedules keep their current access
     * (previous / next weeks and filters). New switches are off for everyone else.
     */
    public function up(): void
    {
        DB::table('users')->where('role', 'Admin')->whereNotNull('admin_permissions')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                $permissions = json_decode($user->admin_permissions, true) ?: [];
                $canList = (bool) ($permissions['schedules']['list'] ?? false);

                foreach ($this->modules as $module) {
                    $permissions[$module] = [
                        'list' => $canList, 'view' => false, 'create' => false, 'update' => false, 'delete' => false,
                    ];
                }

                DB::table('users')->where('id', $user->id)->update(['admin_permissions' => json_encode($permissions)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'Admin')->whereNotNull('admin_permissions')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                $permissions = json_decode($user->admin_permissions, true) ?: [];
                foreach ($this->modules as $module) {
                    unset($permissions[$module]);
                }
                DB::table('users')->where('id', $user->id)->update(['admin_permissions' => json_encode($permissions)]);
            }
        });
    }
};
