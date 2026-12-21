<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('request_forms')) {
            Schema::create('request_forms', function (Blueprint $table) {
                $table->id();
                // the employee is stored by user id (the name can change later)
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('employee_id', 100)->nullable();
                $table->string('branch_city', 150)->nullable();
                $table->string('request_type', 100);
                $table->string('priority', 20)->default('Normal');
                $table->date('required_date')->nullable();
                $table->string('subject');
                $table->text('description');
                $table->boolean('declaration_confirmed')->default(false);
                $table->string('status', 30)->default('Pending');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('request_form_attachments')) {
            Schema::create('request_form_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_form_id')->constrained('request_forms')->cascadeOnDelete();
                $table->string('file_path', 500);
                $table->string('original_name')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('request_form_attachments');
        Schema::dropIfExists('request_forms');
    }
};
