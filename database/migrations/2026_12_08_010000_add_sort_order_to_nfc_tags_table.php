<?php

use App\Support\NfcSortOrderSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        NfcSortOrderSchema::apply();
    }

    public function down(): void
    {
        NfcSortOrderSchema::revert();
    }
};
