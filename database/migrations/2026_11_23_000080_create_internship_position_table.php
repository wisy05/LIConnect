<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * INTERNSHIP_POSITION: Internship position offered by a company.
     */
    public function up(): void
    {
        Schema::create('INTERNSHIP_POSITION', function (Blueprint $table) {
            $table->increments('position_id');
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('branch_id')->nullable();
            $table->string('position_title', 150);
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->integer('vacancies')->default(1);
            $table->decimal('allowance', 10, 2)->nullable();
            $table->date('application_deadline')->nullable();
            $table->string('position_status', 20)->default('open');

            $table->foreign('company_id')->references('company_id')->on('COMPANY');
            $table->foreign('branch_id')->references('branch_id')->on('COMPANY_BRANCH');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE INTERNSHIP_POSITION ADD CONSTRAINT CK_INTERNSHIP_POSITION_vacancies CHECK (vacancies >= 0)');
            DB::statement('ALTER TABLE INTERNSHIP_POSITION ADD CONSTRAINT CK_INTERNSHIP_POSITION_allowance CHECK (allowance >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('INTERNSHIP_POSITION');
    }
};
