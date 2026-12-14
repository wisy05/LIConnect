<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\FacultySupervisor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Extra lecturers (faculty supervisors): FTMK staff from the Figma screens plus one per other UTeM faculty.
 * Dr. Safiza Kamal is created by DemoAccountSeeder.
 */
class UniversityStaffSeeder extends Seeder
{
    public const ROSMIZA_EMAIL = 'rosmiza@utem.example.my';

    public const ROSMIZA_PASSWORD = 'abcd1234';

    /**
     * Supervision state each FTMK lecturer would like (the admin decides by quota).
     *
     * @var array<string, string>
     */
    private const PREFERRED_STATES = [
        'ahmad.fadzli@utem.example.my' => 'Johor',
        'norhayati@utem.example.my' => 'Selangor',
        'rosmiza@utem.example.my' => 'Melaka',
    ];

    public function run(): void
    {
        foreach ([
            // FTMK (same faculty as the demo lecturer, Dr. Safiza Kamal)
            ['ahmad.fadzli@utem.example.my', 'Dr. Ahmad Fadzli', 'FTMK', '06-270 2412'],
            ['norhayati@utem.example.my', 'Ts. Norhayati Ismail', 'FTMK', '06-270 2413'],
            ['rosmiza@utem.example.my', 'Pn. Rosmiza', 'FTMK', '06-270 2414'],
            // Other faculties (fictional demo staff)
            ['hafiz.elektrik@utem.example.my', 'Ir. Dr. Hafiz Rahmat', 'FTKE', '06-270 4101'],
            ['suraya.ftkek@utem.example.my', 'Dr. Suraya Mokhtar', 'FTKEK', '06-270 4201'],
            ['kamal.mekanikal@utem.example.my', 'Ts. Kamal Ariffin', 'FTKM', '06-270 4301'],
            ['wong.ftkip@utem.example.my', 'Dr. Wong Kar Seng', 'FTKIP', '06-270 4401'],
            ['zulaikha.faix@utem.example.my', 'Dr. Zulaikha Hassan', 'FAIX', '06-270 4501'],
            ['ravindran.fptt@utem.example.my', 'Dr. Ravindran Muthu', 'FPTT', '06-270 4601'],
        ] as [$email, $name, $faculty, $phone]) {
            FacultySupervisor::create([
                'user_id' => User::factory()->role(UserRole::FacultySupervisor)->create([
                    'email' => $email,
                    // Pn. Rosmiza's password was chosen by the project owner.
                    'password_hash' => $email === self::ROSMIZA_EMAIL ? self::ROSMIZA_PASSWORD : DemoAccountSeeder::PASSWORD,
                ])->user_id,
                'full_name' => $name,
                'faculty' => $faculty,
                'phone_no' => $phone,
                'preferred_state' => self::PREFERRED_STATES[$email] ?? null,
            ]);
        }
    }
}
