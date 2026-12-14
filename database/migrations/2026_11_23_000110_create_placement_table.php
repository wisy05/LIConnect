<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PLACEMENT: Confirmed internship placement of a student.
     */
    public function up(): void
    {
        Schema::create('PLACEMENT', function (Blueprint $table) {
            $table->increments('placement_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('branch_id')->nullable();
            $table->unsignedInteger('application_id')->nullable()->unique();
            $table->unsignedInteger('company_sv_id')->nullable();
            $table->unsignedInteger('lecturer_id')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('placement_status', 20)->default('active');

            $table->foreign('student_id')->references('student_id')->on('STUDENT');
            $table->foreign('company_id')->references('company_id')->on('COMPANY');
            $table->foreign('branch_id')->references('branch_id')->on('COMPANY_BRANCH');
            $table->foreign('application_id')->references('application_id')->on('APPLICATION');
            $table->foreign('company_sv_id')->references('company_sv_id')->on('COMPANY_SUPERVISOR');
            $table->foreign('lecturer_id')->references('lecturer_id')->on('FACULTY_SUPERVISOR');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE PLACEMENT ADD CONSTRAINT CK_PLACEMENT_dates CHECK (end_date >= start_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('PLACEMENT');
    }
};
