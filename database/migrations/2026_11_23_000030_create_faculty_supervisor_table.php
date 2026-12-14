<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FACULTY_SUPERVISOR: Lecturer (faculty supervisor) profile linked to a login account.
     */
    public function up(): void
    {
        Schema::create('FACULTY_SUPERVISOR', function (Blueprint $table) {
            $table->increments('lecturer_id');
            $table->unsignedInteger('user_id')->unique();
            $table->string('full_name', 100);
            $table->string('faculty', 100)->nullable();
            $table->string('phone_no', 20)->nullable();

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('FACULTY_SUPERVISOR');
    }
};
