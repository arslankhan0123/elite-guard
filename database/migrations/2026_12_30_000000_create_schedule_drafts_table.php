<?php

use App\Support\ScheduleDraftSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ScheduleDraftSchema::apply();
    }

    public function down(): void
    {
        ScheduleDraftSchema::revert();
    }
};
