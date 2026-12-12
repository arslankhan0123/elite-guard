<?php

use App\Support\EmployeeCandidateCitySchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        EmployeeCandidateCitySchema::apply();
    }

    public function down(): void
    {
        EmployeeCandidateCitySchema::revert();
    }
};
