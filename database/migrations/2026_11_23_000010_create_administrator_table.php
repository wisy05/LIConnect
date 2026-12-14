<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ADMINISTRATOR: LI administrator profile linked to a login account.
     */
    public function up(): void
    {
        Schema::create('ADMINISTRATOR', function (Blueprint $table) {
            $table->increments('admin_id');
            $table->unsignedInteger('user_id')->unique();
            $table->string('full_name', 100);

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ADMINISTRATOR');
    }
};
