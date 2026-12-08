<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('title', 150);
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_value');
            $table->string('duration_unit', 10);
            $table->decimal('fee_amount', 10, 2)->nullable();
            $table->char('fee_currency', 3)->default('CHF');
            $table->string('thumbnail_path')->nullable();
            $table->text('eligibility')->nullable();
            $table->string('status', 20)->default('draft');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('course_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_modules');
        Schema::dropIfExists('courses');
    }
};
