<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_offline_marking_captures', function (Blueprint $table) {
            $table->timestamp('dismissed_at')->nullable();
            $table->foreignId('dismissed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_offline_marking_captures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dismissed_by_user_id');
            $table->dropColumn('dismissed_at');
        });
    }
};
