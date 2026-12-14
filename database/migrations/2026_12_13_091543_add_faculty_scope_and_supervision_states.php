<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Faculty-based LI administration and state-based supervision:
 * - ADMINISTRATOR.faculty: the faculty an LI admin manages (NULL = every faculty).
 *   Existing admins become FTMK admins.
 * - FACULTY_SUPERVISOR.preferred_state: the state the lecturer would like to supervise in.
 * - FACULTY_SUPERVISOR.assigned_state: the state (zone) the LI admin gave the lecturer;
 *   every student the lecturer supervises is placed in this state.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ADMINISTRATOR', function (Blueprint $table): void {
            $table->string('faculty', 10)->nullable();
        });

        Schema::table('FACULTY_SUPERVISOR', function (Blueprint $table): void {
            $table->string('preferred_state', 50)->nullable();
            $table->string('assigned_state', 50)->nullable();
        });

        DB::table('ADMINISTRATOR')->whereNull('faculty')->update(['faculty' => 'FTMK']);
    }

    public function down(): void
    {
        Schema::table('ADMINISTRATOR', function (Blueprint $table): void {
            $table->dropColumn('faculty');
        });

        Schema::table('FACULTY_SUPERVISOR', function (Blueprint $table): void {
            $table->dropColumn(['preferred_state', 'assigned_state']);
        });
    }
};
