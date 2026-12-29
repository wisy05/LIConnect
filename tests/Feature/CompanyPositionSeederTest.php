<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\InternshipPosition;
use Database\Seeders\CompanyPositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPositionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_each_seeded_company_has_one_open_position(): void
    {
        foreach (CompanyPositionSeeder::POSITIONS as $row) {
            $company = Company::query()->where('company_name', $row['company'])->sole();
            $position = InternshipPosition::query()->where('company_id', $company->company_id)->sole();

            $this->assertSame($row['title'], $position->position_title);
            $this->assertSame('open', $position->position_status->value);
            $this->assertSame($row['state'], $position->branch->state);
        }
    }

    public function test_running_the_seeder_again_does_not_duplicate_companies_or_positions(): void
    {
        $companies = Company::query()->count();
        $positions = InternshipPosition::query()->count();

        $this->seed(CompanyPositionSeeder::class);

        $this->assertSame($companies, Company::query()->count());
        $this->assertSame($positions, InternshipPosition::query()->count());
    }
}
