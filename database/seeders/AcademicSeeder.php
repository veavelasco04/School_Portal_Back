<?php

namespace Database\Seeders;

use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Core\Subject;
use App\Models\Core\Term;
use App\Models\Grading\GradingPeriod;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::updateOrCreate(
            ['name' => '2026-2027'],
            ['start_date' => '2026-08-10', 'end_date' => '2027-05-28', 'is_current' => true]
        );

        $terms = [
            ['name' => '1st Semester', 'start_date' => '2026-08-10', 'end_date' => '2026-12-18'],
            ['name' => '2nd Semester', 'start_date' => '2027-01-11', 'end_date' => '2027-05-28'],
        ];

        foreach ($terms as $data) {
            $term = Term::updateOrCreate(
                ['academic_year_id' => $year->id, 'name' => $data['name']],
                ['start_date' => $data['start_date'], 'end_date' => $data['end_date']]
            );

            $this->createGradingPeriods($term);
        }

        $program = Program::updateOrCreate(
            ['code' => 'BSIT'],
            ['name' => 'Bachelor of Science in Information Technology']
        );

        $subjects = [
            ['IT101',   'Introduction to Computing', 3],
            ['IT102',   'Programming Fundamentals',  3],
            ['NET101',  'Networking Fundamentals',   3],
            ['MATH101', 'Discrete Mathematics',      3],
            ['ENG101',  'Communication Skills',      3],
        ];

        foreach ($subjects as [$code, $name, $units]) {
            Subject::updateOrCreate(
                ['code' => $code],
                ['program_id' => $program->id, 'name' => $name, 'units' => $units]
            );
        }
    }

    private function createGradingPeriods(Term $term): void
    {
        $names = ['Prelim', 'Midterm', 'Final'];
        $start = $term->start_date->copy();
        $span  = (int) floor($term->start_date->diffInDays($term->end_date) / 3);

        foreach ($names as $i => $name) {
            GradingPeriod::updateOrCreate(
                ['term_id' => $term->id, 'name' => $name],
                [
                    'start_date' => $start->copy()->addDays($i * $span),
                    'end_date'   => $i === 2
                        ? $term->end_date
                        : $start->copy()->addDays(($i + 1) * $span - 1),
                    'is_locked'  => false,
                ]
            );
        }
    }
}