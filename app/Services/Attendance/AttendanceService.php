<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance\AttendanceRecord;
use App\Models\Attendance\AttendanceSession;
use App\Models\Core\Staff;
use App\Models\Core\Student;
use App\Models\Registration\Enrollment;
use App\Models\Registration\SectionSubject;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Open (or fetch) the session for a class on a date and pre-fill a
     * "present" record for every enrolled student.
     */
    public function open(SectionSubject $offering, Staff $teacher, Carbon|string $date): AttendanceSession
    {
        $this->assertAssigned($offering, $teacher);

        $date = Carbon::parse($date)->startOfDay();
        $term = $offering->term;

        if ($date->lt($term->start_date) || $date->gt($term->end_date)) {
            throw new DomainException('That date is outside the term of this class.');
        }

        return DB::transaction(function () use ($offering, $teacher, $date) {
            $session = $this->findOrCreateSession($offering, $teacher, $date);;

            $now = now();
            $rows = Enrollment::where('section_id', $offering->section_id)
                ->where('status', EnrollmentStatus::Enrolled->value)
                ->pluck('student_id')
                ->map(fn ($studentId) => [
                    'attendance_session_id' => $session->id,
                    'student_id'            => $studentId,
                    'status'                => AttendanceStatus::Present->value,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ])
                ->all();

            // The unique index on (session, student) skips students already listed.
            AttendanceRecord::insertOrIgnore($rows);

            return $session;
        });
    }

    /**
     * @param array<int, AttendanceStatus|string> $statuses  [student_id => status]
     */
    public function mark(AttendanceSession $session, array $statuses, Staff $by): void
    {
        $this->assertAssigned($session->sectionSubject, $by);

        if ($session->status === 'closed') {
            throw new DomainException('This attendance session is closed.');
        }

        DB::transaction(function () use ($session, $statuses) {
            foreach ($statuses as $studentId => $status) {
                $status = $status instanceof AttendanceStatus
                    ? $status
                    : AttendanceStatus::tryFrom((string) $status);

                if ($status === null) {
                    throw new DomainException("Invalid attendance status for student {$studentId}.");
                }

                $updated = $session->records()
                    ->where('student_id', $studentId)
                    ->update(['status' => $status->value]);

                if ($updated === 0) {
                    throw new DomainException("Student {$studentId} is not on this session's list.");
                }
            }
        });
    }

    public function close(AttendanceSession $session, Staff $by): AttendanceSession
    {
        $this->assertAssigned($session->sectionSubject, $by);

        $session->update(['status' => 'closed']);

        return $session;
    }

    /**
     * Counts per status for one student in one class, e.g. ['present' => 12, 'absent' => 1, ...]
     */
    public function summaryFor(Student $student, SectionSubject $offering): array
    {
        $counts = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $q->where('section_subject_id', $offering->id))
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(AttendanceStatus::cases())
            ->mapWithKeys(fn ($case) => [$case->value => (int) ($counts[$case->value] ?? 0)])
            ->all();
    }

    private function assertAssigned(SectionSubject $offering, Staff $teacher): void
    {
        if ((int) $offering->staff_id !== (int) $teacher->id) {
            throw new AuthorizationException('You are not assigned to this class.');
        }
    }

    // Looks the session up with whereDate so it matches however the database stores the date.
private function findOrCreateSession(SectionSubject $offering, Staff $teacher, Carbon $date): AttendanceSession
{
    $find = fn () => AttendanceSession::where('section_subject_id', $offering->id)
        ->whereDate('session_date', $date->toDateString())
        ->first();

    if ($session = $find()) {
        return $session;
    }

    try {
        return DB::transaction(fn () => AttendanceSession::create([
            'section_subject_id' => $offering->id,
            'session_date'       => $date->toDateString(),
            'taken_by'           => $teacher->id,
            'status'             => 'open',
        ]));
    } catch (UniqueConstraintViolationException) {
        // Two requests opened the same day at the same moment; use the one that won.
        return $find();
    }
}
}