<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_device_binding_authorizations', function (Blueprint $table) {
            $table->unsignedTinyInteger('review_slot')->nullable()->unique('mdba_review_slot_unique');
            $table->unsignedBigInteger('review_parent_id')->nullable()->index('mdba_review_parent_index');
            $table->dateTime('expires_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('mobile_device_binding_authorizations')->whereNull('expires_at')
            ->update(['expires_at' => now(), 'status' => 'revoked']);
        Schema::table('mobile_device_binding_authorizations', function (Blueprint $table) {
            $table->dropUnique('mdba_review_slot_unique');
            $table->dropIndex('mdba_review_parent_index');
            $table->dropColumn(['review_slot', 'review_parent_id']);
            $table->dateTime('expires_at')->nullable(false)->change();
        });
    }
};
