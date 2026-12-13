<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->unique()->constrained('payroll_periods');
            $table->unsignedInteger('calculation_count')->default(1);
            $table->dateTime('calculated_at', 6);
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('submitted_at', 6)->nullable(); // diisi pengajuan ke Owner (AD-25)
            $table->timestamps();
        });

        Schema::create('payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->foreignId('honor_component_id')->constrained('honor_components');
            $table->string('component_code', 100);
            $table->string('component_name');
            $table->string('basis', 30);
            $table->foreignId('school_id')->nullable()->constrained('schools');
            $table->foreignId('meeting_id')->nullable()->constrained('meetings');
            $table->date('work_date');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->decimal('distance_km', 5, 1)->nullable();
            $table->boolean('is_substitute')->default(false);
            $table->boolean('missing_distance')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['payroll_run_id', 'tutor_id']);
        });

        Schema::create('payroll_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->bigInteger('amount'); // rupiah, bertanda
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['payroll_period_id', 'tutor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
    }
};
