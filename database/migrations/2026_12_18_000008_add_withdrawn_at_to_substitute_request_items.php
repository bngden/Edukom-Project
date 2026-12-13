<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('substitute_request_items', fn (Blueprint $t) => $t->dateTime('withdrawn_at', 6)->nullable());
    }

    public function down(): void
    {
        Schema::table('substitute_request_items', fn (Blueprint $t) => $t->dropColumn('withdrawn_at'));
    }
};
