<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lecturers rank up to three supervision states:
 * FACULTY_SUPERVISOR.preferred_state is choice 1, preferred_state_2 and
 * preferred_state_3 are choices 2 and 3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('FACULTY_SUPERVISOR', function (Blueprint $table): void {
            $table->string('preferred_state_2', 50)->nullable();
            $table->string('preferred_state_3', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('FACULTY_SUPERVISOR', function (Blueprint $table): void {
            $table->dropColumn(['preferred_state_2', 'preferred_state_3']);
        });
    }
};
