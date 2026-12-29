<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\EvaluationStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Http\Requests\Supervisor\StoreEvaluationRequest;
use App\Models\Application;
use App\Models\CompanySupervisor;
use App\Models\FacultySupervisor;
use App\Models\PerformanceEvaluation;
use App\Models\Placement;
use App\Models\Student;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\EvaluationScore;
use Illuminate\Database\Seeder;

/**
 * Farah Lim's past interns with submitted evaluations and her
 * notifications (Figma CSV-01, CSV-06, CSV-08).
 */
class SupervisorRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $farah = CompanySupervisor::query()->where('full_name', 'Farah Lim Wei Ying')->firstOrFail();
        $lecturer = FacultySupervisor::query()->where('full_name', 'Dr. Safiza Kamal')->firstOrFail();
        $engineer = $farah->company->positions()->where('position_title', 'Software Engineer Intern')->firstOrFail();
        $analyst = $farah->company->positions()->where('position_title', 'Data Analyst Intern')->firstOrFail();
        $hq = $farah->company->headquarters;

        foreach ([
            ['Nurul Ain', 'B032310021', 'BITS', $engineer, '2026-02-01', '2026-07-31', '2026-08-02', [5, 4, 5, 4, 5, 4, 4], 'full-time'],
            ['Daniel Koh', 'B032310034', 'BAXI', $analyst, '2026-02-01', '2026-07-31', '2026-08-01', [4, 4, 4, 4, 4, 4, 4], 'maybe'],
            ['Aiman Hakimi', 'B032210045', 'BITC', $engineer, '2025-09-01', '2026-02-14', '2026-02-16', [4, 5, 4, 4, 4, 4, 5], 'contract'],
        ] as [$name, $matric, $programme, $position, $start, $end, $submitted, $ratings, $offer]) {
            $student = Student::create([
                'user_id' => User::factory()->role(UserRole::Student)->create(['email' => strtolower($matric).'@student.utem.edu.my', 'password_hash' => DemoAccountSeeder::STUDENT_PASSWORD])->user_id,
                'matric_no' => $matric,
                'full_name' => $name,
                'programme' => $programme,
                'cgpa' => 3.5,
            ]);

            $application = Application::forceCreate([
                'student_id' => $student->student_id,
                'position_id' => $position->position_id,
                'applied_date' => date('Y-m-d', strtotime($start.' -2 months')),
                'application_status' => ApplicationStatus::Accepted,
            ]);

            $placement = Placement::create([
                'student_id' => $student->student_id,
                'company_id' => $position->company_id,
                'branch_id' => $hq->branch_id,
                'application_id' => $application->application_id,
                'company_sv_id' => $farah->company_sv_id,
                'lecturer_id' => $lecturer->lecturer_id,
                'start_date' => $start,
                'end_date' => $end,
                'placement_status' => PlacementStatus::Completed,
            ]);

            $criteria = array_keys(StoreEvaluationRequest::CRITERIA);
            $scores = array_combine($criteria, $ratings);

            $evaluation = PerformanceEvaluation::forceCreate([
                'placement_id' => $placement->placement_id,
                'company_sv_id' => $farah->company_sv_id,
                'performance_score' => EvaluationScore::score($scores, count($criteria)),
                'strengths' => 'Quick learner who takes ownership of tasks.',
                'improvements' => 'Document work in more detail for the team.',
                'job_offer' => $offer,
                'evaluation_status' => EvaluationStatus::Submitted,
                'submitted_date' => $submitted,
            ]);

            foreach ($scores as $criterion => $score) {
                $evaluation->scores()->create(['criteria_name' => $criterion, 'score' => $score]);
            }
        }

        foreach ([
            ['New logbook from Haziq', '21 Nov · requires verification', 'logbook_submitted', 1],
            ['Haziq resubmitted 20 Nov entry', 'After correction', 'logbook_submitted', 20],
            ['Evaluation due', 'Adam Rizal ended the internship on 30 Nov', 'evaluation_due', 24],
        ] as [$title, $message, $type, $hoursAgo]) {
            UserNotification::forceCreate([
                'user_id' => $farah->user_id,
                'title' => $title,
                'message' => $message,
                'notif_type' => $type,
                'is_read' => false,
                'created_at' => now()->subHours($hoursAgo),
            ]);
        }
    }
}
