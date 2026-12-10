<?php

use App\Support\RunSheetEntryQuantitySchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        RunSheetEntryQuantitySchema::apply();
    }

    public function down(): void
    {
        RunSheetEntryQuantitySchema::revert();
    }
};
