<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detailed notifications: NOTIFICATION gets structured details (label =>
 * value pairs, JSON) and a link to the related page. APPLICATION gets the
 * interview venue / meeting link so students know where to attend.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('NOTIFICATION', function (Blueprint $table): void {
            $table->text('details')->nullable();
            $table->string('action_url', 500)->nullable();
        });

        Schema::table('APPLICATION', function (Blueprint $table): void {
            $table->string('interview_location', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('NOTIFICATION', function (Blueprint $table): void {
            $table->dropColumn(['details', 'action_url']);
        });

        Schema::table('APPLICATION', function (Blueprint $table): void {
            $table->dropColumn('interview_location');
        });
    }
};
