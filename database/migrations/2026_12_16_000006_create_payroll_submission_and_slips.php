<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('withdrawn_at', 6)->nullable();
            $table->dateTime('decided_at', 6)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
        });

        Schema::create('payroll_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->boolean('is_revision')->default(false);
            $table->text('revision_reason')->nullable();
            $table->bigInteger('total');
            $table->json('content');
            $table->dateTime('issued_at', 6);
            $table->dateTime('opened_at', 6)->nullable(); // diisi saat tentor membuka (TN-17)
            $table->timestamps();
            $table->unique(['payroll_period_id', 'tutor_id', 'version']);
            $table->index(['tutor_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_slips');
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['withdrawn_at', 'decided_at', 'rejection_reason']);
        });
    }
};
