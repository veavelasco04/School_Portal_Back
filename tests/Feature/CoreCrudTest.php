<?php

namespace Tests\Feature;

use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Core\Staff;
use App\Models\Core\Subject;
use App\Models\Registration\Section;
use App\Models\User;
use Tests\ApiTestCase;

class CoreCrudTest extends ApiTestCase
{
    private function bsit(): int
    {
        return Program::where('code', 'BSIT')->value('id');
    }

    private function currentYear(): int
    {
        return AcademicYear::where('is_current', true)->value('id');
    }

    /* -------------------------------- programs -------------------------------- */

    public function test_a_program_code_is_stored_in_uppercase(): void
    {
        $this->asAdmin()
            ->postJson('/api/programs', ['code' => 'bscs', 'name' => 'Computer Science'])
            ->assertCreated();

        $this->assertDatabaseHas('programs', ['code' => 'BSCS']);
    }

    public function test_duplicate_program_codes_are_refused(): void
    {
        $this->asAdmin()
            ->postJson('/api/programs', ['code' => 'bsit', 'name' => 'Another'])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['code']]);
    }

    public function test_a_program_can_be_updated_without_changing_its_code(): void
    {
        $this->asAdmin()
            ->putJson('/api/programs/' . $this->bsit(), ['code' => 'BSIT', 'name' => 'Information Technology'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Information Technology');
    }

    public function test_a_program_in_use_cannot_be_deleted(): void
    {
        $this->asAdmin()
            ->deleteJson('/api/programs/' . $this->bsit())
            ->assertStatus(422)
            ->assertJsonPath('message', 'This program still has students, subjects, or sections.');
    }

    public function test_an_unused_program_can_be_deleted(): void
    {
        $id = Program::create(['code' => 'TEMP', 'name' => 'Temporary'])->id;

        $this->asAdmin()->deleteJson("/api/programs/{$id}")->assertOk();

        $this->assertDatabaseMissing('programs', ['code' => 'TEMP']);
    }

    /* -------------------------------- subjects -------------------------------- */

    public function test_a_used_subject_cannot_move_to_another_program(): void
    {
        $other = Program::create(['code' => 'BSCS', 'name' => 'Computer Science']);
        $subject = Subject::where('code', 'IT101')->first();

        $this->asAdmin()
            ->putJson("/api/subjects/{$subject->id}", [
                'program_id' => $other->id,
                'code' => 'IT101',
                'name' => 'Intro',
                'units' => 3,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', "A subject already used in sections can't move to another program.");
    }

    public function test_a_used_subject_cannot_be_deleted(): void
    {
        $this->asAdmin()
            ->deleteJson('/api/subjects/' . Subject::where('code', 'IT101')->value('id'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'This subject is already used in sections.');
    }

    public function test_subject_units_are_validated(): void
    {
        $this->asAdmin()
            ->postJson('/api/subjects', ['program_id' => $this->bsit(), 'code' => 'X1', 'name' => 'X', 'units' => 20])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['units']]);
    }

    /* ----------------------------- academic years ----------------------------- */

    public function test_creating_a_current_year_makes_every_other_year_not_current(): void
    {
        $this->asRegistrar()->postJson('/api/academic-years', [
            'name' => '2027-2028',
            'start_date' => '2027-08-09',
            'end_date' => '2028-05-26',
            'is_current' => true,
        ])->assertCreated();

        $this->assertSame(1, AcademicYear::where('is_current', true)->count());
        $this->assertSame('2027-2028', AcademicYear::where('is_current', true)->value('name'));
    }

    public function test_set_current_switches_the_active_year(): void
    {
        $year = AcademicYear::create([
            'name' => '2027-2028',
            'start_date' => '2027-08-09',
            'end_date' => '2028-05-26',
            'is_current' => false,
        ]);

        $this->asRegistrar()->postJson("/api/academic-years/{$year->id}/set-current")->assertOk();

        $this->assertSame(1, AcademicYear::where('is_current', true)->count());
        $this->assertTrue((bool) $year->fresh()->is_current);
    }

    public function test_the_end_date_must_come_after_the_start_date(): void
    {
        $this->asRegistrar()->postJson('/api/academic-years', [
            'name' => '2030-2031',
            'start_date' => '2031-05-01',
            'end_date' => '2030-08-01',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['end_date']]);
    }

    public function test_a_year_with_data_cannot_be_deleted(): void
    {
        $this->asRegistrar()->deleteJson('/api/academic-years/' . $this->currentYear())
            ->assertStatus(422)
            ->assertJsonPath('message', 'This academic year already has terms, sections, or enrollments.');
    }

    /* ---------------------------------- terms ---------------------------------- */

    public function test_a_term_inside_the_year_is_created(): void
    {
        $this->asRegistrar()->postJson('/api/academic-years/' . $this->currentYear() . '/terms', [
            'name' => 'Midyear',
            'start_date' => '2026-12-19',
            'end_date' => '2027-01-10',
        ])->assertCreated();
    }

    public function test_a_term_must_fall_inside_its_academic_year(): void
    {
        $this->asRegistrar()->postJson('/api/academic-years/' . $this->currentYear() . '/terms', [
            'name' => 'Too Early',
            'start_date' => '2026-01-01',
            'end_date' => '2026-02-01',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['start_date']]);
    }

    public function test_a_term_with_classes_cannot_be_deleted(): void
    {
        $this->asRegistrar()->deleteJson('/api/terms/1')
            ->assertStatus(422)
            ->assertJsonPath('message', 'This term already has classes or grading periods.');
    }

    /* --------------------------------- sections --------------------------------- */

    public function test_the_section_list_shows_enrolled_counts(): void
    {
        $this->asRegistrar()->getJson('/api/sections')
            ->assertOk()
            ->assertJsonPath('data.0.enrolled_count', 5);
    }

    public function test_section_names_are_unique_within_a_year(): void
    {
        $this->asRegistrar()->postJson('/api/sections', [
            'program_id' => $this->bsit(),
            'academic_year_id' => $this->currentYear(),
            'name' => 'BSIT 1-A',
            'capacity' => 30,
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_capacity_cannot_drop_below_the_enrolled_count(): void
    {
        $this->asRegistrar()->putJson('/api/sections/1', [
            'program_id' => $this->bsit(),
            'academic_year_id' => $this->currentYear(),
            'name' => 'BSIT 1-A',
            'capacity' => 3,
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', "Capacity can't be lower than the 5 students already enrolled.");
    }

    public function test_a_section_with_students_cannot_be_deleted(): void
    {
        $this->asRegistrar()->deleteJson('/api/sections/1')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Remove its enrollments and subjects before deleting this section.');
    }

    public function test_an_empty_section_can_be_deleted(): void
    {
        $section = Section::create([
            'program_id' => $this->bsit(),
            'academic_year_id' => $this->currentYear(),
            'name' => 'BSIT 1-B',
            'capacity' => 30,
        ]);

        $this->asRegistrar()->deleteJson("/api/sections/{$section->id}")->assertOk();
    }

    /* --------------------------------- students --------------------------------- */

    public function test_registering_a_student_creates_the_account_and_tidies_the_name(): void
    {
        $this->asRegistrar()->postJson('/api/students', [
            'first_name' => 'maria',
            'last_name' => 'DELA   cruz',
            'program_id' => $this->bsit(),
            'student_no' => 'STU-2026-0200',
            'email' => 'maria@school.test',
            'password' => 'password123',
        ])->assertCreated();

        $this->assertDatabaseHas('students', ['student_no' => 'STU-2026-0200', 'first_name' => 'Maria', 'last_name' => 'Dela Cruz']);
        $this->assertDatabaseHas('users', ['email' => 'maria@school.test', 'name' => 'Maria Dela Cruz']);
        $this->assertTrue(User::where('email', 'maria@school.test')->first()->hasRole('student'));
    }

    public function test_duplicate_student_numbers_and_emails_are_refused(): void
    {
        $this->asRegistrar()->postJson('/api/students', [
            'first_name' => 'Zed',
            'last_name' => 'Zane',
            'program_id' => $this->bsit(),
            'student_no' => 'STU-2026-0001',
            'email' => 'student1@school.test',
            'password' => 'password123',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['student_no', 'email']]);
    }

    public function test_a_new_student_needs_a_password(): void
    {
        $this->asRegistrar()->postJson('/api/students', [
            'first_name' => 'Zed',
            'last_name' => 'Zane',
            'program_id' => $this->bsit(),
            'student_no' => 'STU-2026-0300',
            'email' => 'zed@school.test',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_updating_a_student_needs_no_password_and_keeps_the_account_in_step(): void
    {
        $this->asRegistrar()->putJson('/api/students/1', [
            'first_name' => 'Anna',
            'last_name' => 'Reyes',
            'program_id' => $this->bsit(),
            'student_no' => 'STU-2026-0001',
            'email' => 'student1@school.test',
        ])->assertOk();

        $this->assertDatabaseHas('students', ['id' => 1, 'first_name' => 'Anna']);
        $this->assertDatabaseHas('users', ['email' => 'student1@school.test', 'name' => 'Anna Reyes']);
    }

    public function test_students_can_be_searched(): void
    {
        $this->asRegistrar()->getJson('/api/students?search=reyes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student_no', 'STU-2026-0001');
    }

    /* --------------------------------- guardians --------------------------------- */

    public function test_a_guardian_can_be_linked_to_a_student_and_unlinked(): void
    {
        $guardianId = $this->asRegistrar()
            ->postJson('/api/guardians', ['first_name' => 'tom', 'last_name' => 'reyes', 'phone' => '09170000002'])
            ->assertCreated()
            ->assertJsonPath('data.first_name', 'Tom')
            ->json('data.id');

        $this->postJson('/api/students/2/guardians', ['guardian_id' => $guardianId, 'relationship' => 'father'])
            ->assertOk();
        $this->assertDatabaseHas('guardian_student', ['student_id' => 2, 'guardian_id' => $guardianId, 'relationship' => 'father']);

        $this->deleteJson("/api/students/2/guardians/{$guardianId}")->assertOk();
        $this->assertDatabaseMissing('guardian_student', ['student_id' => 2, 'guardian_id' => $guardianId]);
    }

    /* ----------------------------------- staff ----------------------------------- */

    public function test_registering_staff_assigns_the_chosen_role(): void
    {
        $this->asAdmin()->postJson('/api/staff', [
            'first_name' => 'Lena',
            'last_name' => 'Cruz',
            'employee_no' => 'EMP-0100',
            'position' => 'Instructor',
            'role' => 'teacher',
            'email' => 'lena@school.test',
            'password' => 'password123',
        ])->assertCreated();

        $this->assertTrue(User::where('email', 'lena@school.test')->first()->hasRole('teacher'));
    }

    public function test_staff_cannot_be_given_the_admin_role(): void
    {
        $this->asAdmin()->postJson('/api/staff', [
            'first_name' => 'Lena',
            'last_name' => 'Cruz',
            'employee_no' => 'EMP-0100',
            'role' => 'admin',
            'email' => 'lena@school.test',
            'password' => 'password123',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['role']]);
    }

    public function test_staff_can_be_filtered_by_role(): void
    {
        $this->asAdmin()->getJson('/api/staff?role=teacher')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_a_teacher_with_classes_cannot_be_removed(): void
    {
        $teacherId = Staff::where('employee_no', 'EMP-0002')->value('id');

        $this->asAdmin()->deleteJson("/api/staff/{$teacherId}")
            ->assertStatus(422)
            ->assertJsonPath('message', "Reassign this staff member's classes and advised sections first.");
    }

    public function test_removing_staff_deactivates_the_account_and_ends_their_sessions(): void
    {
        $librarian = User::where('email', 'librarian@school.test')->first();
        $librarian->createToken('phone');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $staffId = Staff::where('employee_no', 'EMP-0004')->value('id');

        $this->asAdmin()->deleteJson("/api/staff/{$staffId}")->assertOk();

        $this->assertSoftDeleted('staff', ['id' => $staffId]);
        $this->assertDatabaseHas('users', ['email' => 'librarian@school.test', 'is_active' => false]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}