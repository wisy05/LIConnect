<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Placement;
use App\Models\ProgressReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgressReport>
 */
class ProgressReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'report_title' => 'Progress Report 1',
            'file_path' => 'reports/ProgressReport1.pdf',
            'submitted_date' => now(),
            'report_status' => ReportStatus::Submitted,
        ];
    }
}
