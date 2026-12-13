<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_objections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_slip_id')->constrained('payroll_slips');
            $table->foreignId('payroll_period_id')->constrained('payroll_periods');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->string('subject', 20);
            $table->text('reason');
            $table->string('evidence_note')->nullable();
            $table->text('extra_info')->nullable();
            $table->string('status', 20)->default('pending');
            $table->dateTime('due_at', 6);
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6)->nullable();
            $table->bigInteger('proposed_amount')->nullable();
            $table->foreignId('target_period_id')->nullable()->constrained('payroll_periods');
            $table->text('owner_note')->nullable();
            $table->dateTime('owner_decided_at', 6)->nullable();
            $table->timestamps();
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_objections');
    }
};
