<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_objections', function (Blueprint $table) {
            $table->dateTime('withdrawn_at', 6)->nullable()->after('owner_decided_at');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_objections', fn (Blueprint $table) => $table->dropColumn('withdrawn_at'));
    }
};
