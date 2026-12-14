<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INTERNSHIP_POSITION.programmes ("eligible programmes") is no longer used:
 * companies state programme requirements in the requirements text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('INTERNSHIP_POSITION', function (Blueprint $table): void {
            $table->dropColumn('programmes');
        });
    }

    public function down(): void
    {
        Schema::table('INTERNSHIP_POSITION', function (Blueprint $table): void {
            $table->json('programmes')->nullable();
        });
    }
};
