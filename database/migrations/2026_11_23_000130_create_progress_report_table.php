<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PROGRESS_REPORT: Progress report reviewed by the faculty supervisor.
     */
    public function up(): void
    {
        Schema::create('PROGRESS_REPORT', function (Blueprint $table) {
            $table->increments('report_id');
            $table->unsignedInteger('placement_id');
            $table->string('report_title', 200);
            $table->string('file_path', 500)->nullable();
            $table->text('student_notes')->nullable();
            $table->dateTime('submitted_date', 7)->nullable();
            $table->string('report_status', 20)->default('submitted');
            $table->text('lecturer_feedback')->nullable();
            $table->dateTime('reviewed_at', 7)->nullable();

            $table->foreign('placement_id')->references('placement_id')->on('PLACEMENT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('PROGRESS_REPORT');
    }
};
