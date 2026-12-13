<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('reason_type', 8)->default('other')->after('reason'); // sick | other
            $table->string('attachment_name')->nullable()->after('attachment_path');
            $table->dateTime('withdrawn_at', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', fn (Blueprint $t) => $t->dropColumn(['reason_type', 'attachment_name', 'withdrawn_at']));
    }
};
