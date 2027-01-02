<?php

namespace Database\Seeders;

use App\Support\CompanyDatabase;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo accounts (one per portal, password "password").
     * Module data seeders are added here as each module moves to the database.
     */
    public function run(): void
    {
        if (CompanyDatabase::isExternal()) {
            throw new RuntimeException('Empty COMPANY_MODULE_CONNECTION before seeding: demo data must not be written to a teammate\'s database.');
        }

        $this->call([
            DemoAccountSeeder::class,
            UniversityStaffSeeder::class,
            CompanyDirectorySeeder::class,
            StudentJourneySeeder::class,
            CompanyIntakeSeeder::class,
            SupervisorRecordsSeeder::class,
            LecturerCaseloadSeeder::class,
            AdminQueueSeeder::class,
            FtmkDummySeeder::class,
            StudentModuleDemoSeeder::class,
            CompanyPositionSeeder::class,
        ]);
    }
}
