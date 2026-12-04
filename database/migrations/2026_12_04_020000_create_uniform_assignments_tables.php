<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('uniform_assignments')) {
            Schema::create('uniform_assignments', function (Blueprint $table) {
                $table->id();
                // employee => user_id is the employee's user id; site => site_id is the site
                $table->string('assign_type', 20)->default('employee');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
                // site assignments: responsible employee / supervisor (user id)
                $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
                $table->date('assignment_date');
                $table->string('issued_by')->nullable();
                $table->date('expected_return_date')->nullable();
                $table->text('remarks')->nullable();
                $table->boolean('require_acknowledgment')->default(true);
                $table->boolean('require_handover_photo')->default(false);
                $table->string('status', 30)->default('assigned');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uniform_assignment_items')) {
            Schema::create('uniform_assignment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('uniform_assignment_id')->constrained('uniform_assignments')->cascadeOnDelete();
                $table->foreignId('uniform_id')->nullable()->constrained('uniforms')->nullOnDelete();
                $table->foreignId('uniform_stock_id')->nullable()->constrained('uniform_stocks')->nullOnDelete();
                // snapshot so history survives if the uniform is renamed / deleted later
                $table->string('uniform_name');
                $table->string('color', 100)->nullable();
                $table->string('size', 50)->nullable();
                $table->string('size_asset_id', 100)->nullable();
                $table->unsignedInteger('quantity');
                $table->string('condition', 30)->default('New');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uniform_assignment_items');
        Schema::dropIfExists('uniform_assignments');
    }
};
