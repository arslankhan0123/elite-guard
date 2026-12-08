<?php

use App\Support\QuotationManualCustomerSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        QuotationManualCustomerSchema::apply();
    }

    public function down(): void
    {
        QuotationManualCustomerSchema::revert();
    }
};
