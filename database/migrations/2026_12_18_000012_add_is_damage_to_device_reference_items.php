<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_reference_items', function (Blueprint $table) {
            // Hanya berarti untuk kategori kendala: true = kerusakan (perangkat langsung Rusak), false = kendala biasa.
            $table->boolean('is_damage')->default(true)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('device_reference_items', fn (Blueprint $table) => $table->dropColumn('is_damage'));
    }
};
