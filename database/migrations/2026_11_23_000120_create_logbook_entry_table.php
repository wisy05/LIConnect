<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * LOGBOOK_ENTRY: Daily logbook entry verified by the company supervisor.
     */
    public function up(): void
    {
        Schema::create('LOGBOOK_ENTRY', function (Blueprint $table) {
            $table->increments('entry_id');
            $table->unsignedInteger('placement_id');
            $table->date('entry_date');
            $table->decimal('working_hours', 4, 1)->nullable();
            $table->text('tasks_description')->nullable();
            $table->text('skills_learned')->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('entry_status', 20)->default('draft');
            $table->text('sv_comment')->nullable();
            $table->dateTime('submitted_at', 7)->nullable();
            $table->dateTime('verified_at', 7)->nullable();

            $table->foreign('placement_id')->references('placement_id')->on('PLACEMENT');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE LOGBOOK_ENTRY ADD CONSTRAINT CK_LOGBOOK_ENTRY_hours CHECK (working_hours >= 0 AND working_hours <= 24)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('LOGBOOK_ENTRY');
    }
};
