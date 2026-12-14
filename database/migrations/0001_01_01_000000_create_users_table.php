<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * USER_ACCOUNT (ERD) replaces Laravel's default "users" table: one login
     * account per person, with the role deciding which portal they use.
     */
    public function up(): void
    {
        Schema::create('USER_ACCOUNT', function (Blueprint $table) {
            $table->increments('user_id');
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->string('role', 30);
            $table->string('account_status', 20)->default('active');
            // Not in the ERD: needed by Laravel's "Remember me" login.
            $table->string('remember_token', 100)->nullable();
            $table->dateTime('created_at', 7)->useCurrent();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE USER_ACCOUNT ADD CONSTRAINT CK_USER_ACCOUNT_role CHECK (role IN ('student', 'faculty_supervisor', 'company', 'company_supervisor', 'admin'))");
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('USER_ACCOUNT');
    }
};
