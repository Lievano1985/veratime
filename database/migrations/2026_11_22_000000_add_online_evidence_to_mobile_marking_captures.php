<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_offline_marking_captures', function (Blueprint $table) {
            $table->string('capture_mode', 16)->default('offline');
            $table->uuid('time_reference_public_id')->nullable();
            $table->string('trace_id', 64)->nullable();
            $table->json('original_payload')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_offline_marking_captures', function (Blueprint $table) {
            $table->dropColumn(['capture_mode', 'time_reference_public_id', 'trace_id', 'original_payload']);
        });
    }
};
