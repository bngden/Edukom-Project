<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            // Kode aset tetap seumur perangkat; label dicetak ulang dengan kode yang sama (AC-AD-30.7).
            $table->string('asset_code', 20)->unique();
            $table->foreignId('device_type_id')->constrained('device_reference_items');
            $table->string('brand', 100);
            $table->string('model_name', 100);
            $table->string('serial_number', 100)->unique();
            $table->date('acquired_on')->nullable();
            $table->string('condition', 20)->default('good');
            $table->string('status', 20)->default('available');
            // Lokasi: null = kantor Edukom, selain itu sekolah mitra (AC-AD-30.3).
            $table->foreignId('school_id')->nullable()->constrained('schools');
            $table->text('notes')->nullable();
            $table->dateTime('deactivated_at', 6)->nullable();
            $table->timestamps();

            $table->index(['device_type_id', 'status']);
            $table->index(['status', 'school_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
