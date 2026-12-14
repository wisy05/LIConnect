<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns the UI collects that the original ERD does not have.
     * Kept in one migration so the ERD additions are easy to document.
     *
     * @var array<string, list<string>>
     */
    private const ADDED_COLUMNS = [
        'STUDENT' => ['session'],
        'FACULTY_SUPERVISOR' => ['office'],
        'COMPANY' => ['logo_path', 'certificate_path', 'hr_contact_name'],
        'INTERNSHIP_POSITION' => ['programmes', 'start_date', 'end_date'],
        'PERFORMANCE_EVALUATION' => ['job_offer', 'evaluation_status'],
        'SUPERVISOR_VISIT' => ['distance_km'],
        'EXPENSE_CLAIM' => ['lecturer_remarks'],
        'PLACEMENT_CHANGE_REQUEST' => ['new_company_id', 'new_supervisor_name', 'report_date'],
    ];

    public function up(): void
    {
        Schema::table('STUDENT', function (Blueprint $table) {
            $table->string('session', 20)->nullable();
        });

        Schema::table('FACULTY_SUPERVISOR', function (Blueprint $table) {
            $table->string('office', 150)->nullable();
        });

        Schema::table('COMPANY', function (Blueprint $table) {
            $table->string('logo_path', 500)->nullable();
            $table->string('certificate_path', 500)->nullable();
            $table->string('hr_contact_name', 100)->nullable();
        });

        Schema::table('INTERNSHIP_POSITION', function (Blueprint $table) {
            $table->json('programmes')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
        });

        Schema::table('PERFORMANCE_EVALUATION', function (Blueprint $table) {
            $table->string('job_offer', 20)->nullable();
            $table->string('evaluation_status', 20)->default('submitted');
        });

        Schema::table('SUPERVISOR_VISIT', function (Blueprint $table) {
            $table->decimal('distance_km', 6, 1)->nullable();
        });

        Schema::table('EXPENSE_CLAIM', function (Blueprint $table) {
            $table->text('lecturer_remarks')->nullable();
        });

        Schema::table('PLACEMENT_CHANGE_REQUEST', function (Blueprint $table) {
            $table->unsignedInteger('new_company_id')->nullable();
            $table->string('new_supervisor_name', 100)->nullable();
            $table->date('report_date')->nullable();

            $table->foreign('new_company_id')->references('company_id')->on('COMPANY');
        });
    }

    public function down(): void
    {
        Schema::table('PLACEMENT_CHANGE_REQUEST', function (Blueprint $table) {
            $table->dropForeign(['new_company_id']);
        });

        foreach (self::ADDED_COLUMNS as $tableName => $columns) {
            // SQL Server's grammar drops default constraints together with the column.
            Schema::table($tableName, function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
