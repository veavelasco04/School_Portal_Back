<?php

namespace Tests\Feature\Registration;

use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Grading\Grade;
use App\Models\Registration\Enrollment;
use App\Models\Registration\Section;
use Tests\ApiTestCase;

class EnrollmentTest extends ApiTestCase
{
    // Registers a brand-new student (not enrolled anywhere yet) and returns their id.
    private function newStudent(array $overrides = []): int
    {
        return $this->asRegistrar()
            ->postJson('/api/students', array_merge([
                'first_name' => 'Frank',
                'last_name' => 'Lopez',
                'program_id' => Program::where('code', 'BSIT')->value('id'),
                'student_no' => 'STU-2026-0099',
                'email' => 'frank@school.test',
                'password' => 'password123',
            ], $overrides))
            ->assertCreated()
            ->json('data.id');
    }

    public function test_a_student_can_be_enrolled(): void
    {
        $studentId = $this->newStudent();

        $this->postJson('/api/enrollments', ['student_id' => $studentId, 'section_id' => 1])
            ->assertCreated();

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $studentId,
            'section_id' => 1,
            'status' => 'enrolled',
        ]);
    }

    public function test_a_student_cannot_be_enrolled_twice_in_the_same_year(): void
    {
        $this->asRegistrar()
            ->postJson('/api/enrollments', ['student_id' => 1, 'section_id' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The student is already enrolled for this academic year.');
    }

    public function test_a_full_section_refuses_new_enrollments(): void
    {
        $studentId = $this->newStudent();

        Section::first()->update(['capacity' => 5]);   // the 5 seeded students already fill it

        $this->postJson('/api/enrollments', ['student_id' => $studentId, 'section_id' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The section is full.');
    }

    public function test_a_dropped_enrollment_frees_a_seat(): void
    {
        $studentId = $this->newStudent();

        Section::first()->update(['capacity' => 5]);

        $enrollment = Enrollment::where('student_id', 1)->first();
        $this->postJson("/api/enrollments/{$enrollment->id}/drop")->assertOk();

        $this->postJson('/api/enrollments', ['student_id' => $studentId, 'section_id' => 1])
            ->assertCreated();
    }

    public function test_a_student_from_another_program_cannot_join_the_section(): void
    {
        $other = Program::create(['code' => 'BSCS', 'name' => 'Computer Science']);

        $studentId = $this->newStudent(['program_id' => $other->id]);

        $this->postJson('/api/enrollments', ['student_id' => $studentId, 'section_id' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This student belongs to a different program than the section.');
    }

    public function test_dropping_and_enrolling_again_reuses_the_same_row(): void
    {
        $enrollment = Enrollment::where('student_id', 1)->first();

        $this->asRegistrar()->postJson("/api/enrollments/{$enrollment->id}/drop")
            ->assertOk();
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'dropped']);

        $this->postJson('/api/enrollments', ['student_id' => 1, 'section_id' => 1])
            ->assertCreated();

        // The unique (student, academic year) index means there must still be exactly one row.
        $this->assertSame(1, Enrollment::where('student_id', 1)->count());
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'enrolled']);
    }

    public function test_a_student_can_be_transferred_to_another_section(): void
    {
        $newSection = $this->asRegistrar()->postJson('/api/sections', [
            'program_id' => Program::where('code', 'BSIT')->value('id'),
            'academic_year_id' => AcademicYear::where('is_current', true)->value('id'),
            'name' => 'BSIT 1-B',
            'capacity' => 40,
        ])->assertCreated()->json('data.id');

        $enrollment = Enrollment::where('student_id', 1)->first();

        $this->postJson("/api/enrollments/{$enrollment->id}/transfer", ['section_id' => $newSection])
            ->assertOk();

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'section_id' => $newSection]);
    }

    public function test_a_student_with_grades_cannot_be_transferred(): void
    {
        $newSection = $this->asRegistrar()->postJson('/api/sections', [
            'program_id' => Program::where('code', 'BSIT')->value('id'),
            'academic_year_id' => AcademicYear::where('is_current', true)->value('id'),
            'name' => 'BSIT 1-B',
            'capacity' => 40,
        ])->assertCreated()->json('data.id');

        $enrollment = Enrollment::where('student_id', 1)->first();

        Grade::create([
            'enrollment_id' => $enrollment->id,
            'section_subject_id' => 1,
            'grading_period_id' => 1,
            'score' => 80,
        ]);

        $this->postJson("/api/enrollments/{$enrollment->id}/transfer", ['section_id' => $newSection])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This student already has grades and cannot be transferred.');
    }

    public function test_a_student_with_an_active_enrollment_cannot_be_removed(): void
    {
        $this->asRegistrar()
            ->deleteJson('/api/students/1')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Drop the active enrollment before removing this student.');
    }

    public function test_a_student_can_be_removed_after_dropping(): void
    {
        $enrollment = Enrollment::where('student_id', 1)->first();

        $this->asRegistrar()->postJson("/api/enrollments/{$enrollment->id}/drop")->assertOk();
        $this->deleteJson('/api/students/1')->assertOk();

        $this->assertSoftDeleted('students', ['id' => 1]);
        $this->assertDatabaseHas('users', ['email' => 'student1@school.test', 'is_active' => false]);
    }
}