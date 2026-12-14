<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentDocument>
 */
class StudentDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'document_type' => 'resume',
            'file_name' => 'Resume.pdf',
            'file_path' => 'students/documents/Resume.pdf',
        ];
    }
}
