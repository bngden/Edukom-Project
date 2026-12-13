<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_slips', function (Blueprint $table) {
            $table->dateTime('receipt_confirmed_at', 6)->nullable()->after('opened_at');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_slips', fn (Blueprint $table) => $table->dropColumn('receipt_confirmed_at'));
    }
};
