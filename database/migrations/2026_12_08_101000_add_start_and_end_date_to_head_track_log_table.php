<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add start_date and end_date columns to head_track_log.
     */
    public function up(): void
    {
        Schema::table('head_track_log', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('head_track_status_id');
            $table->date('end_date')->nullable()->after('start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('head_track_log', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
