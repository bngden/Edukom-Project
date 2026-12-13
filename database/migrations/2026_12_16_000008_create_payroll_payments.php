<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->date('planned_pay_on')->nullable();
        });
        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->date('paid_on');
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 150)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_note')->nullable();
            $table->string('batch_ref', 40)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at', 6)->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->index(['payroll_period_id', 'tutor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
        Schema::table('payroll_periods', fn (Blueprint $t) => $t->dropColumn('planned_pay_on'));
    }
};
