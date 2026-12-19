<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Riwayat status tiket perbaikan (TK-01, AD-33.6). Tiket yang sudah ada diisi dari kolom waktu yang tersedia. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_ticket_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_ticket_id')->constrained('repair_tickets');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->text('note')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['repair_ticket_id', 'created_at']);
        });

        foreach (DB::table('repair_tickets')->orderBy('id')->get() as $t) {
            $rows = [['repair_ticket_id' => $t->id, 'from_status' => null, 'to_status' => 'open', 'actor_id' => null, 'note' => null, 'created_at' => $t->created_at]];
            if ($t->proposed_at) {
                $rows[] = ['repair_ticket_id' => $t->id, 'from_status' => 'open', 'to_status' => 'unrepairable_proposed', 'actor_id' => null, 'note' => $t->technician_note, 'created_at' => $t->proposed_at];
            }
            if ($t->decided_at && $t->status === 'unrepairable') {
                $rows[] = ['repair_ticket_id' => $t->id, 'from_status' => 'unrepairable_proposed', 'to_status' => 'unrepairable', 'actor_id' => null, 'note' => null, 'created_at' => $t->decided_at];
            }
            DB::table('repair_ticket_status_changes')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_ticket_status_changes');
    }
};
