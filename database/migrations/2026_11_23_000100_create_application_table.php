<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * APPLICATION: Student application to an internship position.
     */
    public function up(): void
    {
        Schema::create('APPLICATION', function (Blueprint $table) {
            $table->increments('application_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('position_id');
            $table->unsignedInteger('document_id')->nullable();
            $table->unsignedInteger('letter_id')->nullable();
            $table->dateTime('applied_date', 7)->useCurrent();
            $table->string('application_status', 20)->default('pending');
            $table->text('company_feedback')->nullable();
            $table->text('message_to_company')->nullable();
            $table->dateTime('interview_date', 7)->nullable();

            $table->foreign('student_id')->references('student_id')->on('STUDENT');
            $table->foreign('position_id')->references('position_id')->on('INTERNSHIP_POSITION');
            $table->foreign('document_id')->references('document_id')->on('STUDENT_DOCUMENT');
            $table->foreign('letter_id')->references('document_id')->on('STUDENT_DOCUMENT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('APPLICATION');
    }
};
