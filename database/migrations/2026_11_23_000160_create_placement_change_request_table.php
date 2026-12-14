<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PLACEMENT_CHANGE_REQUEST: Request to change company / branch during the internship.
     */
    public function up(): void
    {
        Schema::create('PLACEMENT_CHANGE_REQUEST', function (Blueprint $table) {
            $table->increments('request_id');
            $table->unsignedInteger('placement_id');
            $table->unsignedInteger('new_branch_id')->nullable();
            $table->string('change_type', 50);
            $table->text('justification')->nullable();
            $table->string('supporting_document', 500)->nullable();
            $table->date('effective_date')->nullable();
            $table->dateTime('request_date', 7)->useCurrent();
            $table->string('request_status', 20)->default('pending');

            $table->foreign('placement_id')->references('placement_id')->on('PLACEMENT');
            $table->foreign('new_branch_id')->references('branch_id')->on('COMPANY_BRANCH');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('PLACEMENT_CHANGE_REQUEST');
    }
};
