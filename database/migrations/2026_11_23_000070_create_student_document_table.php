<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * STUDENT_DOCUMENT: Resume, application letter and other student documents.
     */
    public function up(): void
    {
        Schema::create('STUDENT_DOCUMENT', function (Blueprint $table) {
            $table->increments('document_id');
            $table->unsignedInteger('student_id');
            $table->string('document_type', 50);
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->dateTime('uploaded_at', 7)->useCurrent();

            $table->foreign('student_id')->references('student_id')->on('STUDENT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('STUDENT_DOCUMENT');
    }
};
