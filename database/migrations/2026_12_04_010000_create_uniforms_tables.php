<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('uniforms')) {
            Schema::create('uniforms', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();      // e.g. Shirt, Pant, Cap
                $table->text('description')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uniform_stocks')) {
            Schema::create('uniform_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('uniform_id')->constrained('uniforms')->cascadeOnDelete();
                $table->string('color', 100)->nullable();
                $table->string('size', 50)->nullable();
                $table->unsignedInteger('quantity')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uniform_stocks');
        Schema::dropIfExists('uniforms');
    }
};
