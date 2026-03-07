<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('students')->cascadeOnDelete();
            $table->timestamp('log_time');
            $table->enum('log_type', ['time_in', 'time_out']);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['intern_id', 'log_time']);
        });

        Schema::create('intern_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->time('start_am')->default('08:00:00');
            $table->time('end_am')->default('12:00:00');
            $table->time('start_pm')->default('13:00:00');
            $table->time('end_pm')->default('17:00:00');

            $table->unique(['intern_id']);
        });

        Schema::create('dtr_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_id')->constrained('students')->cascadeOnDelete();
            $table->date('date');
            $table->time('am_in')->nullable();
            $table->time('am_out')->nullable();
            $table->time('pm_in')->nullable();
            $table->time('pm_out')->nullable();
            $table->decimal('total_hours', 6, 2)->default(0);
            $table->decimal('overtime_hours', 6, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->enum('status', ['generated', 'incomplete', 'approved', 'rejected'])->default('generated');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['intern_id', 'date']);
            $table->index(['date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dtr_records');
        Schema::dropIfExists('intern_schedules');
        Schema::dropIfExists('attendance_logs');
    }
};

