<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penanganan perbaikan oleh Teknisi (TK-02): tanggal, biaya, tindakan, suku cadang, satu tiket aktif per perangkat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dateTime('arrived_at_office_at', 6)->nullable()->after('status');
            $table->date('started_at')->nullable()->after('arrived_at_office_at');
            $table->date('finished_at')->nullable()->after('started_at');
            $table->unsignedBigInteger('cost')->nullable()->after('finished_at');
            $table->foreignId('handled_by')->nullable()->after('cost')->constrained('users');
            // Terisi selama tiket aktif, kosong saat ditutup: indeks unik menjamin satu tiket aktif per perangkat (AC-TK-02.4).
            $table->foreignId('active_device_id')->nullable()->unique()->after('handled_by')->constrained('devices');
        });

        Schema::create('repair_ticket_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_ticket_id')->constrained('repair_tickets')->restrictOnDelete();
            $table->date('performed_on');
            $table->text('description');
            $table->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['repair_ticket_id', 'performed_on']);
        });

        Schema::create('repair_ticket_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_ticket_id')->constrained('repair_tickets')->restrictOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('quantity');
            $table->string('note', 255)->nullable();
            $table->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('repair_ticket_id');
        });

        // Tiket yang sudah ada: aktif = belum ditutup; tiba di kantor = perangkat sudah di kantor.
        DB::statement("update repair_tickets set active_device_id = device_id where status in ('open', 'in_progress', 'unrepairable_proposed')");
        DB::statement('update repair_tickets t join devices d on d.id = t.device_id set t.arrived_at_office_at = coalesce(d.arrived_at_office_at, t.created_at) where d.school_id is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_ticket_parts');
        Schema::dropIfExists('repair_ticket_actions');
        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_device_id');
            $table->dropConstrainedForeignId('handled_by');
            $table->dropColumn(['arrived_at_office_at', 'started_at', 'finished_at', 'cost']);
        });
    }
};
