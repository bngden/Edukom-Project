<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_reference_items', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            // Collation *_ci: nama unik per jenis tanpa membedakan huruf besar/kecil.
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order');
            $table->dateTime('deactivated_at', 6)->nullable();
            $table->timestamps();

            $table->unique(['kind', 'name']);
            $table->index(['kind', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_reference_items');
    }
};
