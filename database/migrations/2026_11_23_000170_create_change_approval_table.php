<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CHANGE_APPROVAL: One approval step (lecturer / admin / company) of a placement change request.
     */
    public function up(): void
    {
        Schema::create('CHANGE_APPROVAL', function (Blueprint $table) {
            $table->increments('approval_id');
            $table->unsignedInteger('request_id');
            $table->unsignedInteger('user_id');
            $table->string('approver_role', 30);
            $table->string('decision', 20)->default('pending');
            $table->text('remarks')->nullable();
            $table->dateTime('decided_at', 7)->nullable();

            $table->foreign('request_id')->references('request_id')->on('PLACEMENT_CHANGE_REQUEST');
            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('CHANGE_APPROVAL');
    }
};
