<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Point head_track.employee_id from signatories.id to head_list.id.
     */
    public function up(): void
    {
         if (!empty($foreignKeys)) {
        Schema::table('head_track', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->foreign('employee_id')
                ->references('id')
                ->on('head_list')
                ->cascadeOnDelete();
        });
        }
    }

    /**
     * Reverse the migration back to signatories.id.
     */
    public function down(): void
    {
        Schema::table('head_track', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->foreign('employee_id')
                ->references('id')
                ->on('signatories')
                ->cascadeOnDelete();
        });
    }
};
