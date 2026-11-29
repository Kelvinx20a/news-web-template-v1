<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('activity_log_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index('activity_log_id');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['activity_log_id']);
            $table->dropConstrainedForeignId('activity_log_id');
        });
    }
};
