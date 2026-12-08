<?php

use App\Support\InvoiceEmailLogSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        InvoiceEmailLogSchema::apply();
    }

    public function down(): void
    {
        InvoiceEmailLogSchema::revert();
    }
};
