<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-05: profil tentor, riwayat perubahan status keaktifan, dan jarak domisili ke sekolah.
 *
 * Status disimpan sebagai riwayat perubahan bertanggal berlaku, bukan satu kolom, karena status
 * pada suatu tanggal adalah status dari perubahan terakhir yang berlakunya <= tanggal itu
 * (AC-ADM-05.5). Jarak disimpan per pasangan tentor-sekolah beserta tanggal penentuannya (KU-01.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            // Surel wajib dan unik: dipakai sebagai alamat undangan aktivasi dan nama masuk akun Tentor (AC-AD-05.2).
            $table->string('email', 150)->unique();
            $table->string('address', 255);
            // Koordinat domisili: hanya Admin yang boleh melihat/mengubah (AC-ADM-05.3).
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            // Rekening: hanya Admin dan Owner (AC-ADM-05.9); opsional saat profil dibuat.
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 150)->nullable();
            // Akun Tentor dibuat otomatis saat tentor disimpan (AC-AD-05.2). Satu tentor satu akun.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->dateTime('invited_at', 6)->nullable();
            $table->dateTime('activated_at', 6)->nullable();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('tutor_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // active | inactive
            $table->string('status', 20);
            $table->date('effective_from');
            // Hanya untuk inactive: resign | leave | other (AC-ADM-05.4).
            $table->string('reason_code', 20)->nullable();
            $table->string('reason_note', 255)->nullable();
            // Wajib bila reason_code = leave; tentor otomatis aktif kembali pada tanggal ini.
            $table->date('return_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Dua perubahan dengan tanggal berlaku sama untuk tentor yang sama ditolak (AC-ADM-05.5).
            $table->unique(['tutor_id', 'effective_from']);
            $table->index(['tutor_id', 'effective_from', 'id']);
        });

        Schema::create('tutor_school_distances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // Kilometer dengan satu angka desimal (KU-01, sama seperti tingkatan jarak transport).
            $table->decimal('km', 5, 1);
            // manual | straight_line — perkiraan garis lurus ditandai agar tidak dianggap jarak jalan.
            $table->string('source', 20);
            $table->string('note', 255)->nullable();
            $table->date('determined_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tutor_id', 'school_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_school_distances');
        Schema::dropIfExists('tutor_status_changes');
        Schema::dropIfExists('tutors');
    }
};
