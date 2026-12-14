<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COMPANY_SUPERVISOR: Company supervisor profile linked to a login account.
     */
    public function up(): void
    {
        Schema::create('COMPANY_SUPERVISOR', function (Blueprint $table) {
            $table->increments('company_sv_id');
            $table->unsignedInteger('user_id')->unique();
            $table->unsignedInteger('company_id');
            $table->string('full_name', 100);
            $table->string('job_title', 100)->nullable();
            $table->string('phone_no', 20)->nullable();

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
            $table->foreign('company_id')->references('company_id')->on('COMPANY');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('COMPANY_SUPERVISOR');
    }
};
