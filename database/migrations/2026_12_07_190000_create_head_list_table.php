<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('head_list', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number');
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('place_of_assignment')->nullable();
            $table->string('status')->default('Active');
            $table->string('position');
            $table->timestamps();

            $table->foreign('employee_number')
                ->references('employee_number')
                ->on('employee_masterlists')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->index(['department_id', 'division_id']);
            $table->index(['position', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('head_list');
    }
};
