<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo accounts (one per portal, password "password").
     * Module data seeders are added here as each module moves to the database.
     */
    public function run(): void
    {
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
