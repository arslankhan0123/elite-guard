<?php

use App\Support\NfcTagTourPatternSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        NfcTagTourPatternSchema::apply();
    }

    public function down(): void
    {
        NfcTagTourPatternSchema::revert();
    }
};
