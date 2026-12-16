<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jejak serah terima per unit (KR-02/KR-03, dibaca AD-32). Upaya yang ditolak ikut dicatat (`result` != delivered).
        Schema::create('handover_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('distribution_assignment_id');
            $table->foreign('distribution_assignment_id', 'hr_assignment_fk')->references('id')->on('distribution_assignments')->cascadeOnDelete();
            $table->unsignedBigInteger('unit_id')->nullable()->index();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->foreignId('courier_id')->constrained('users');
            $table->string('direction', 10);
            $table->string('result', 30);
            $table->string('reason_code', 40)->nullable();
            $table->text('reason')->nullable();
            $table->string('scan_method', 10);
            $table->string('scanned_code', 300);
            $table->dateTime('scanned_at', 6);
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->boolean('location_ok')->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_role', 120)->nullable();
            $table->string('client_token', 64)->nullable();
            $table->json('client_info')->nullable();
            $table->timestamps();

            $table->unique(['client_token', 'device_id'], 'hr_token_device_unique');
            $table->index(['distribution_assignment_id', 'result']);
            $table->index(['device_id', 'scanned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_records');
    }
};
