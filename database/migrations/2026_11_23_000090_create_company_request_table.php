<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COMPANY_REQUEST: Student request to add a company that is not yet registered.
     */
    public function up(): void
    {
        Schema::create('COMPANY_REQUEST', function (Blueprint $table) {
            $table->increments('company_request_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('company_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('company_name', 150);
            $table->string('ssm_no', 30)->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_no', 20)->nullable();
            $table->text('reason')->nullable();
            $table->string('supporting_doc_path', 500)->nullable();
            $table->string('request_status', 20)->default('pending');
            $table->text('admin_remarks')->nullable();
            $table->dateTime('requested_at', 7)->useCurrent();
            $table->dateTime('decided_at', 7)->nullable();

            $table->foreign('student_id')->references('student_id')->on('STUDENT');
            $table->foreign('company_id')->references('company_id')->on('COMPANY');
            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('COMPANY_REQUEST');
    }
};
