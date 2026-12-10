<?php

use App\Support\RunSheetOccurrenceSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        RunSheetOccurrenceSchema::apply();
    }

    public function down(): void
    {
        RunSheetOccurrenceSchema::revert();
    }
};
