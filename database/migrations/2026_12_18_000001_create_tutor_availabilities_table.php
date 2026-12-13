<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ketersediaan berversi (AC-TN-01.3): baris lama tidak dihapus, hanya diberi superseded_at.
        Schema::create('tutor_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->date('valid_from');
            $table->date('valid_until');
            $table->string('note', 500)->nullable();
            $table->timestamp('confirmed_at');
            $table->timestamp('superseded_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['tutor_id', 'weekday', 'superseded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_availabilities');
    }
};
