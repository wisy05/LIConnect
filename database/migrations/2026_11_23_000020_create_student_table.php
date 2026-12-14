<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * STUDENT: Student profile linked to a login account.
     */
    public function up(): void
    {
        Schema::create('STUDENT', function (Blueprint $table) {
            $table->increments('student_id');
            $table->unsignedInteger('user_id')->unique();
            $table->string('matric_no', 20)->unique();
            $table->string('full_name', 100);
            $table->string('programme', 100)->nullable();
            $table->string('faculty', 100)->nullable();
            $table->string('phone_no', 20)->nullable();
            $table->decimal('cgpa', 3, 2)->nullable();

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE STUDENT ADD CONSTRAINT CK_STUDENT_cgpa CHECK (cgpa >= 0 AND cgpa <= 4)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('STUDENT');
    }
};
