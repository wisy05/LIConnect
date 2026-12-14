<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * NOTIFICATION: In-app notification for a user.
     */
    public function up(): void
    {
        Schema::create('NOTIFICATION', function (Blueprint $table) {
            $table->increments('notification_id');
            $table->unsignedInteger('user_id');
            $table->string('title', 150);
            $table->text('message')->nullable();
            $table->string('notif_type', 50)->nullable();
            $table->integer('reference_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->dateTime('created_at', 7)->useCurrent();

            $table->foreign('user_id')->references('user_id')->on('USER_ACCOUNT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('NOTIFICATION');
    }
};
