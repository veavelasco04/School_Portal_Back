<?php

namespace Tests\Feature;

use App\Models\Attendance\AttendanceRecord;
use Tests\ApiTestCase;

class AttendanceTest extends ApiTestCase
{
    private const DATE = '2026-09-01';   // inside the seeded 1st Semester

    // Teacher 1 owns class 1 (ENG101). Opens a session and returns its id.
    private function openSession(string $date = self::DATE): int
    {
        return $this->asTeacher(1)
            ->postJson('/api/section-subjects/1/attendance-sessions', ['session_date' => $date])
            ->assertCreated()
            ->json('data.id');
    }

    public function test_opening_a_session_marks_everyone_present(): void
    {
        $this->asTeacher(1)
            ->postJson('/api/section-subjects/1/attendance-sessions', ['session_date' => self::DATE])
            ->assertCreated()
            ->assertJsonCount(5, 'data.records');

        $this->assertSame(5, AttendanceRecord::where('status', 'present')->count());
    }

    public function test_opening_the_same_day_twice_is_safe(): void
    {
        $this->openSession();

        $this->postJson('/api/section-subjects/1/attendance-sessions', ['session_date' => self::DATE])
            ->assertOk();   // 200, not 201: the session already existed

        $this->assertDatabaseCount('attendance_sessions', 1);
        $this->assertDatabaseCount('attendance_records', 5);
    }

    public function test_another_teacher_cannot_open_the_session(): void
    {
        $this->asTeacher(2)
            ->postJson('/api/section-subjects/1/attendance-sessions', ['session_date' => self::DATE])
            ->assertForbidden()
            ->assertJsonPath('message', 'You are not assigned to this class.');
    }

    public function test_a_date_outside_the_term_is_refused(): void
    {
        $this->asTeacher(1)
            ->postJson('/api/section-subjects/1/attendance-sessions', ['session_date' => '2027-03-01'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'That date is outside the term of this class.');
    }

    public function test_marking_changes_only_the_listed_students(): void
    {
        $id = $this->openSession();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'absent'],
                ['student_id' => 2, 'status' => 'late'],
            ]
        ])->assertOk();

        $this->assertDatabaseHas('attendance_records', ['attendance_session_id' => $id, 'student_id' => 1, 'status' => 'absent']);
        $this->assertDatabaseHas('attendance_records', ['attendance_session_id' => $id, 'student_id' => 2, 'status' => 'late']);
        $this->assertDatabaseHas('attendance_records', ['attendance_session_id' => $id, 'student_id' => 3, 'status' => 'present']);
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $id = $this->openSession();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'sleeping'],
            ]
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['records.0.status']]);
    }

    public function test_a_student_who_is_not_on_the_list_is_refused(): void
    {
        $id = $this->openSession();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 99, 'status' => 'absent'],
            ]
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', "Student 99 is not on this session's list.");
    }

    public function test_a_closed_session_cannot_be_edited(): void
    {
        $id = $this->openSession();

        $this->postJson("/api/attendance-sessions/{$id}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'absent'],
            ]
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This attendance session is closed.');
    }

    public function test_a_registrar_can_view_but_not_mark(): void
    {
        $id = $this->openSession();

        $this->asRegistrar()->getJson("/api/attendance-sessions/{$id}")->assertOk();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'absent'],
            ]
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Permission not granted!');
    }

    public function test_the_summary_counts_each_status(): void
    {
        $id = $this->openSession();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'absent'],
            ]
        ])->assertOk();

        $this->getJson('/api/section-subjects/1/attendance-summary/1')
            ->assertOk()
            ->assertJsonPath('data.absent', 1)
            ->assertJsonPath('data.present', 0);
    }

    public function test_a_student_sees_only_their_own_counts(): void
    {
        $id = $this->openSession();

        $this->putJson("/api/attendance-sessions/{$id}/records", [
            'records' => [
                ['student_id' => 1, 'status' => 'absent'],
            ]
        ])->assertOk();

        // Look the class up by subject code instead of trusting the order of the list.
        $absences = fn(int $student) => collect(
            $this->asStudent($student)->getJson('/api/me/attendance')->assertOk()->json('data')
        )->firstWhere('subject.code', 'ENG101')['summary']['absent'];

        $this->assertSame(1, $absences(1));   // student 1 was marked absent
        $this->assertSame(0, $absences(2));   // student 2 was not
    }
}