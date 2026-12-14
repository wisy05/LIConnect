<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SUPERVISOR_VISIT: Faculty supervisor visit (physical or online) to an intern.
     */
    public function up(): void
    {
        Schema::create('SUPERVISOR_VISIT', function (Blueprint $table) {
            $table->increments('visit_id');
            $table->unsignedInteger('placement_id');
            $table->unsignedInteger('lecturer_id');
            $table->dateTime('visit_date', 7);
            $table->string('visit_mode', 20)->default('physical');
            $table->string('visit_status', 20)->default('scheduled');
            $table->string('meeting_link', 500)->nullable();
            $table->text('visit_notes')->nullable();

            $table->foreign('placement_id')->references('placement_id')->on('PLACEMENT');
            $table->foreign('lecturer_id')->references('lecturer_id')->on('FACULTY_SUPERVISOR');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE SUPERVISOR_VISIT ADD CONSTRAINT CK_SUPERVISOR_VISIT_mode CHECK (visit_mode = 'online' OR visit_mode = 'physical')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('SUPERVISOR_VISIT');
    }
};
