<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('replacement_cases', function (Blueprint $table) {
            $table->dateTime('escalated_at', 6)->nullable();
            $table->boolean('escalated_auto')->default(false);
            $table->text('escalation_note')->nullable();
            $table->string('owner_decision', 12)->nullable(); // reschedule | cancel (dicatat modul Owner, OW-05)
            $table->text('owner_decision_note')->nullable();
            $table->foreignId('owner_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('owner_decided_at', 6)->nullable();
            $table->text('outcome_note')->nullable();
            $table->dateTime('outcome_at', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('replacement_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_decided_by');
            $table->dropColumn(['escalated_at', 'escalated_auto', 'escalation_note', 'owner_decision', 'owner_decision_note', 'owner_decided_at', 'outcome_note', 'outcome_at']);
        });
    }
};
