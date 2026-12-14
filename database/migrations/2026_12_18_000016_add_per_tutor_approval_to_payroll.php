<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6);
            $table->timestamps();
            $table->unique(['payroll_period_id', 'tutor_id']);
        });

        Schema::table('payroll_slips', function (Blueprint $table) {
            $table->dateTime('withdrawn_at', 6)->nullable(); // slip ditarik karena persetujuan dibatalkan Owner (OW-07.6)
            $table->text('withdrawn_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_slips', function (Blueprint $table) {
            $table->dropColumn(['withdrawn_at', 'withdrawn_reason']);
        });
        Schema::dropIfExists('payroll_approvals');
    }
};
