<?php

namespace Tests\Unit;

use App\Models\CompanySupervisor;
use App\Models\EvaluationScore;
use App\Models\PerformanceEvaluation;
use App\Models\Placement;
use Tests\TestCase;

class CompanySupervisorDatabaseTest extends TestCase
{
    public function test_module_tables_use_the_main_database_by_default(): void
    {
        config(['database.modules.company_supervisor' => null]);

        $this->assertNull((new CompanySupervisor)->getConnectionName());
        $this->assertNull((new PerformanceEvaluation)->getConnectionName());
        $this->assertNull((new EvaluationScore)->getConnectionName());
    }

    public function test_module_tables_use_the_configured_connection(): void
    {
        config(['database.modules.company_supervisor' => 'company_supervisor']);

        $this->assertSame('company_supervisor', (new CompanySupervisor)->getConnectionName());
        $this->assertSame('company_supervisor', (new PerformanceEvaluation)->getConnectionName());
        $this->assertSame('company_supervisor', (new EvaluationScore)->getConnectionName());
        $this->assertSame('company_supervisor', (new Placement)->evaluations()->getRelated()->getConnectionName());
        $this->assertNull((new Placement)->getConnectionName());
    }

    public function test_related_main_tables_stay_on_the_main_database(): void
    {
        config(['database.modules.company_supervisor' => 'company_supervisor']);
        $main = config('database.default');

        $this->assertSame($main, (new CompanySupervisor)->company()->getRelated()->getConnectionName());
        $this->assertSame($main, (new CompanySupervisor)->user()->getRelated()->getConnectionName());
        $this->assertSame($main, (new PerformanceEvaluation)->placement()->getRelated()->getConnectionName());
        $this->assertSame('company_supervisor', (new PerformanceEvaluation)->scores()->getRelated()->getConnectionName());
    }
}
