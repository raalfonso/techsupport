<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('head_track_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('head_track_id')->constrained('head_track')->onDelete('cascade');
            $table->foreignId('head_track_status_id')->constrained('head_track_status')->onDelete('cascade');
            $table->time('time_start')->nullable();
            $table->time('time_end')->nullable();
            $table->boolean('is_cancel')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('head_track_log');
    }
};
