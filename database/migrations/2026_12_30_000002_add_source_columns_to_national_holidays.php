<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('national_holidays', function (Blueprint $table) {
            // nasional | keagamaan | cuti_bersama: hanya pembeda tampilan; semuanya meliburkan jadwal.
            $table->string('type', 20)->default('nasional')->after('name');
            // Terisi hanya untuk baris hasil sinkronisasi API Indonesia; baris manual tetap null dan tidak pernah ditimpa.
            $table->string('external_id', 64)->nullable()->unique()->after('type');
            $table->timestamp('synced_at')->nullable()->after('external_id');
        });
    }

    public function down(): void
    {
        Schema::table('national_holidays', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn(['type', 'external_id', 'synced_at']);
        });
    }
};
