<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_reference_items', function (Blueprint $table) {
            $table->string('code_prefix', 5)->nullable()->after('sort_order');
            $table->unique(['kind', 'code_prefix'])->after('code_prefix');
        });
    }

    public function down(): void
    {
        Schema::table('device_reference_items', function (Blueprint $table) {
            $table->dropUnique(['kind', 'code_prefix']);
            $table->dropColumn('code_prefix');
        });
    }
};
