<?php

use App\Support\SoftDeleteSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SoftDeleteSchema::apply();
    }

    public function down(): void
    {
        SoftDeleteSchema::revert();
    }
};
