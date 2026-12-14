<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COMPANY_BRANCH: Branch / location of a company.
     */
    public function up(): void
    {
        Schema::create('COMPANY_BRANCH', function (Blueprint $table) {
            $table->increments('branch_id');
            $table->unsignedInteger('company_id');
            $table->string('branch_name', 150);
            $table->string('address', 255)->nullable();
            $table->string('state', 50)->nullable();
            $table->boolean('is_hq')->default(false);
            $table->string('branch_status', 20)->default('active');

            $table->foreign('company_id')->references('company_id')->on('COMPANY');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('COMPANY_BRANCH');
    }
};
