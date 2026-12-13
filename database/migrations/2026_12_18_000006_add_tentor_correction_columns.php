<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table) {
            $table->string('group_key', 36)->nullable()->after('tutor_id')->index();
            $table->dateTime('withdrawn_at', 6)->nullable();
            $table->unsignedTinyInteger('evidence_uploads')->default(0);
            $table->dateTime('evidence_first_at', 6)->nullable();
            $table->string('evidence_name')->nullable();
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dateTime('clarification_reminded_at', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn('clarification_reminded_at'));
        Schema::table('attendance_corrections', fn (Blueprint $t) => $t->dropColumn(['group_key', 'withdrawn_at', 'evidence_uploads', 'evidence_first_at', 'evidence_name']));
    }
};
