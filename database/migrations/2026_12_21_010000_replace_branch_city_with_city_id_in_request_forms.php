<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('request_forms')) {
            return;
        }

        if (! Schema::hasColumn('request_forms', 'city_id')) {
            $hasCities = Schema::hasTable('cities');

            Schema::table('request_forms', function (Blueprint $table) use ($hasCities) {
                if ($hasCities) {
                    $table->foreignId('city_id')->nullable()->after('employee_id')->constrained('cities')->nullOnDelete();
                } else {
                    $table->unsignedBigInteger('city_id')->nullable()->after('employee_id')->index();
                }
            });
        }

        if (Schema::hasColumn('request_forms', 'branch_city')) {
            Schema::table('request_forms', function (Blueprint $table) {
                $table->dropColumn('branch_city');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('request_forms')) {
            return;
        }

        if (! Schema::hasColumn('request_forms', 'branch_city')) {
            Schema::table('request_forms', function (Blueprint $table) {
                $table->string('branch_city', 150)->nullable()->after('employee_id');
            });
        }

        if (Schema::hasColumn('request_forms', 'city_id')) {
            Schema::table('request_forms', function (Blueprint $table) {
                if (Schema::hasTable('cities')) {
                    $table->dropConstrainedForeignId('city_id');
                } else {
                    $table->dropColumn('city_id');
                }
            });
        }
    }
};
