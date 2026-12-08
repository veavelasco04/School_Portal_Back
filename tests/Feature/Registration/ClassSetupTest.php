<?php

namespace Tests\Feature\Registration;

use App\Models\Attendance\AttendanceSession;
use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Core\Subject;
use App\Models\Core\Term;
use App\Models\Registration\Section;
use App\Models\Registration\SectionSubject;
use Tests\ApiTestCase;

class ClassSetupTest extends ApiTestCase
{
    // The seeded class for a subject code, e.g. 'ENG101' (Mondays 08:00-09:00, teacher 1).
    private function offering(string $code): SectionSubject
    {
        return SectionSubject::whereHas('subject', fn($q) => $q->where('code', $code))->firstOrFail();
    }

    // A second, empty BSIT section.
    private function secondSection(): Section
    {
        return Section::create([
            'program_id' => Program::where('code', 'BSIT')->value('id'),
            'academic_year_id' => AcademicYear::where('is_current', true)->value('id'),
            'name' => 'BSIT 1-B',
            'capacity' => 40,
        ]);
    }

    public function test_a_subject_from_another_program_is_rejected(): void
    {
        $other = Program::create(['code' => 'BSCS', 'name' => 'Computer Science']);
        $subject = Subject::create(['program_id' => $other->id, 'code' => 'CS101', 'name' => 'Intro to CS', 'units' => 3]);

        $this->asRegistrar()
            ->postJson('/api/sections/1/subjects', ['subject_id' => $subject->id, 'term_id' => 1])
            ->assertStatus(400)
            ->assertJsonPath('errors.subject_id.0', "That subject doesn't belong to this section's program.");
    }

    public function test_a_term_from_another_academic_year_is_rejected(): void
    {
        $year = AcademicYear::create([
            'name' => '2027-2028',
            'start_date' => '2027-08-09',
            'end_date' => '2028-05-26',
            'is_current' => false,
        ]);
        $term = Term::create([
            'academic_year_id' => $year->id,
            'name' => '1st Semester',
            'start_date' => '2027-08-09',
            'end_date' => '2027-12-17',
        ]);

        $this->asRegistrar()
            ->postJson('/api/sections/1/subjects', [
                'subject_id' => Subject::where('code', 'IT101')->value('id'),
                'term_id' => $term->id,
            ])
            ->assertStatus(400)
            ->assertJsonPath('errors.term_id.0', "That term isn't part of this section's academic year.");
    }

    public function test_the_same_subject_cannot_be_added_twice_in_a_term(): void
    {
        $this->asRegistrar()
            ->postJson('/api/sections/1/subjects', [
                'subject_id' => Subject::where('code', 'IT101')->value('id'),   // already in the seeded section
                'term_id' => 1,
            ])
            ->assertStatus(400)
            ->assertJsonPath('errors.subject_id.0', 'That subject is already assigned to this section for this term.');
    }

    public function test_a_subject_can_be_added_to_a_new_section(): void
    {
        $section = $this->secondSection();

        $this->asRegistrar()
            ->postJson("/api/sections/{$section->id}/subjects", [
                'subject_id' => Subject::where('code', 'IT101')->value('id'),
                'term_id' => 1,
                'staff_id' => 2,
            ])
            ->assertCreated();
    }

    public function test_two_classes_in_one_section_cannot_overlap(): void
    {
        // ENG101 already meets Monday 08:00-09:00
        $this->asRegistrar()
            ->postJson("/api/section-subjects/{$this->offering('IT101')->id}/schedules", [
                'day_of_week' => 1,
                'start_time' => '08:30',
                'end_time' => '09:30',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This section already has a class at that time.');
    }

    public function test_a_teacher_cannot_be_in_two_sections_at_once(): void
    {
        $section = $this->secondSection();

        // Same teacher (staff 2) as the seeded ENG101 class, but in a different section.
        $offeringId = $this->asRegistrar()
            ->postJson("/api/sections/{$section->id}/subjects", [
                'subject_id' => Subject::where('code', 'IT101')->value('id'),
                'term_id' => 1,
                'staff_id' => 2,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->postJson("/api/section-subjects/{$offeringId}/schedules", [
            'day_of_week' => 1,
            'start_time' => '08:30',
            'end_time' => '09:30',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The assigned teacher already has a class at that time.');
    }

    public function test_back_to_back_classes_are_allowed(): void
    {
        // ENG101 ends Monday 09:00, so IT101 may start at 09:00.
        $this->asRegistrar()
            ->postJson("/api/section-subjects/{$this->offering('IT101')->id}/schedules", [
                'day_of_week' => 1,
                'start_time' => '09:00',
                'end_time' => '10:00',
            ])
            ->assertCreated();
    }

    public function test_a_class_with_attendance_cannot_be_removed(): void
    {
        $offering = $this->offering('ENG101');

        AttendanceSession::create([
            'section_subject_id' => $offering->id,
            'session_date' => '2026-09-01',
            'status' => 'open',
        ]);

        $this->asRegistrar()
            ->deleteJson("/api/section-subjects/{$offering->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This class already has attendance or grades and cannot be removed.');
    }

    public function test_the_teacher_can_still_be_changed_after_attendance_exists(): void
    {
        $offering = $this->offering('ENG101');

        AttendanceSession::create([
            'section_subject_id' => $offering->id,
            'session_date' => '2026-09-01',
            'status' => 'open',
        ]);

        $this->asRegistrar()
            ->putJson("/api/section-subjects/{$offering->id}", [
                'subject_id' => $offering->subject_id,
                'term_id' => $offering->term_id,
                'staff_id' => 3,
            ])
            ->assertOk();

        $this->assertDatabaseHas('section_subjects', ['id' => $offering->id, 'staff_id' => 3]);
    }
}