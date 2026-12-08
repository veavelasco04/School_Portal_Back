<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Core\Staff;
use App\Models\Core\Student;
use App\Models\Core\Subject;
use App\Models\Core\Term;
use App\Models\Registration\Enrollment;
use App\Models\Registration\Schedule;
use App\Models\Registration\Section;
use App\Models\Registration\SectionSubject;
use Illuminate\Database\Seeder;

class SectionSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $term = Term::where('academic_year_id', $year->id)->where('name', '1st Semester')->firstOrFail();
        $program = Program::where('code', 'BSIT')->firstOrFail();

        $teachers = Staff::whereIn('employee_no', ['EMP-0002', 'EMP-0003'])->orderBy('employee_no')->get();

        $section = Section::updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'BSIT 1-A'],
            [
                'program_id' => $program->id,
                'adviser_id' => $teachers->first()->id,
                'room' => 'Room 101',
                'capacity' => 40,
            ]
        );

        $subjects = Subject::where('program_id', $program->id)->orderBy('code')->get();

        foreach ($subjects as $i => $subject) {
            $offering = SectionSubject::updateOrCreate(
                ['section_id' => $section->id, 'subject_id' => $subject->id, 'term_id' => $term->id],
                ['staff_id' => $teachers[$i % $teachers->count()]->id]
            );

            Schedule::updateOrCreate(
                ['section_subject_id' => $offering->id, 'day_of_week' => ($i % 5) + 1],
                ['start_time' => sprintf('%02d:00:00', 8 + $i), 'end_time' => sprintf('%02d:00:00', 9 + $i)]
            );
        }

        foreach (Student::all() as $student) {
            Enrollment::updateOrCreate(
                ['student_id' => $student->id, 'academic_year_id' => $year->id],
                ['section_id' => $section->id, 'status' => EnrollmentStatus::Enrolled, 'enrolled_at' => now()]
            );
        }
    }
}