<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-01: profil sekolah mitra, catatan kerja sama per periode, dan versi berkas MoU.
 * Satu sekolah = satu profil, banyak catatan kerja sama (AC-AD-01.5); MoU berversi (AC-AD-01.7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // NPSN 8 digit, unik bila diisi: profil baru dengan NPSN terdaftar ditolak (AC-AD-01.2).
            $table->char('npsn', 8)->nullable()->unique();
            $table->string('address', 255);
            $table->string('regency', 100);
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_phone', 30)->nullable();
            // Titik lokasi dan batas area presensi (AC-AD-01.3). Derajat desimal, 7 desimal (~1 cm).
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('geofence_radius_m')->nullable();
            // edukom_laptop: butuh pengantaran perangkat. school_computer: tidak dihitung kebutuhan laptop (AC-AD-01.4).
            $table->string('device_source', 20);
            $table->boolean('requires_physical_sheet')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('deactivated_at', 6)->nullable();
            // Alasan wajib bila Admin tetap membuat profil walau ada sekolah mirip (AC-AD-01.2).
            $table->string('duplicate_override_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'name']);
            $table->index('regency');
            $table->index('name');
        });

        Schema::create('school_cooperations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);           // contoh: 2026/2027
            $table->string('semester_scope', 10);        // odd | even | full
            $table->date('start_date');
            $table->date('end_date');
            $table->string('pic_name', 150)->nullable();
            $table->string('pic_phone', 30)->nullable();
            // Status Direncanakan/Aktif/Berakhir dihitung dari tanggal (AC-AD-01.6); yang disimpan hanya pembatalan.
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            // Pemeriksaan tanggal beririsan per sekolah (AC-AD-01.5).
            $table->index(['school_id', 'start_date', 'end_date']);
        });

        Schema::create('school_cooperation_mous', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_cooperation_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // Versi naik per kerja sama; versi lama tetap tersimpan dan dapat dibuka (AC-AD-01.7).
            $table->unsignedSmallInteger('version');
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('note', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_cooperation_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_cooperation_mous');
        Schema::dropIfExists('school_cooperations');
        Schema::dropIfExists('schools');
    }
};
