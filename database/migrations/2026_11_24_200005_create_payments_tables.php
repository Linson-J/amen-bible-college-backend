<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pastor_name', 150)->nullable();
            $table->string('route', 30)->nullable(); // null for auto-created course-fee rows
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3);
            $table->string('method', 20)->nullable();
            $table->string('origin', 12)->default('student'); // student | enrollment (auto-created when a course is assigned)
            $table->string('reference', 100)->nullable();
            $table->date('paid_on');
            $table->string('student_note', 500)->nullable();
            $table->string('status', 30)->default('submitted');
            $table->string('rejection_reason', 500)->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('resubmission_of_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->char('idempotency_key', 36)->nullable()->unique();
            $table->timestamps();
            $table->index(['student_id', 'created_at']);
            $table->index('status');
        });

        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 30);
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('reason', 500)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_histories');
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('payments');
    }
};
