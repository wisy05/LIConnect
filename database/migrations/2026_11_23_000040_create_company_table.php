<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COMPANY: Registered company (only the LI administrator can add one).
     */
    public function up(): void
    {
        Schema::create('COMPANY', function (Blueprint $table) {
            $table->increments('company_id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('company_name', 150);
            $table->string('ssm_no', 30)->nullable()->unique();
            $table->string('industry', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_no', 20)->nullable();
            $table->string('website', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('approval_status', 20)->default('pending');

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('COMPANY');
    }
};
