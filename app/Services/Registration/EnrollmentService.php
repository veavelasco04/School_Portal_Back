<?php

namespace App\Services\Registration;

use App\Enums\EnrollmentStatus;
use App\Models\Core\Student;
use App\Models\Registration\Enrollment;
use App\Models\Registration\Section;
use DomainException;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function enroll(Student $student, Section $section): Enrollment
    {
        return DB::transaction(function () use ($student, $section) {
            // Lock the section row so two requests can't both take the last seat.
            $section = Section::lockForUpdate()->findOrFail($section->id);

            if ($student->status !== 'active') {
                throw new DomainException('Only active students can be enrolled.');
            }

            if ((int) $student->program_id !== (int) $section->program_id) {
                throw new DomainException('This student belongs to a different program than the section.');
            }

            $existing = Enrollment::where('student_id', $student->id)
                ->where('academic_year_id', $section->academic_year_id)
                ->first();

            if ($existing?->status === EnrollmentStatus::Enrolled) {
                throw new DomainException('The student is already enrolled for this academic year.');
            }

            if ($existing?->status === EnrollmentStatus::Completed) {
                throw new DomainException('The student already completed this academic year.');
            }

            $this->assertHasRoom($section);

            // The unique index allows one enrollment per student per year,
            // so a dropped student is reactivated instead of getting a second row.
            if ($existing) {
                $existing->update([
                    'section_id'  => $section->id,
                    'status'      => EnrollmentStatus::Enrolled,
                    'enrolled_at' => now(),
                ]);

                return $existing->fresh();
            }

            return Enrollment::create([
                'student_id'       => $student->id,
                'section_id'       => $section->id,
                'academic_year_id' => $section->academic_year_id,
                'status'           => EnrollmentStatus::Enrolled,
                'enrolled_at'      => now(),
            ]);
        });
    }

    public function drop(Enrollment $enrollment): Enrollment
    {
        if ($enrollment->status !== EnrollmentStatus::Enrolled) {
            throw new DomainException('Only an active enrollment can be dropped.');
        }

        $enrollment->update(['status' => EnrollmentStatus::Dropped]);

        return $enrollment;
    }

    public function transfer(Enrollment $enrollment, Section $target): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $target) {
            $target = Section::lockForUpdate()->findOrFail($target->id);

            if ($enrollment->status !== EnrollmentStatus::Enrolled) {
                throw new DomainException('Only an active enrollment can be transferred.');
            }

            if ((int) $target->academic_year_id !== (int) $enrollment->academic_year_id) {
                throw new DomainException('Transfers must stay within the same academic year.');
            }

            if ((int) $target->program_id !== (int) $enrollment->student->program_id) {
                throw new DomainException('The target section belongs to a different program.');
            }

            if ((int) $target->id === (int) $enrollment->section_id) {
                throw new DomainException('The student is already in that section.');
            }

            // Grades point at the old section's subjects, so moving would orphan them.
            if ($enrollment->grades()->exists()) {
                throw new DomainException('This student already has grades and cannot be transferred.');
            }

            $this->assertHasRoom($target);

            $enrollment->update(['section_id' => $target->id]);

            return $enrollment->fresh();
        });
    }

    private function assertHasRoom(Section $section): void
    {
        $taken = Enrollment::where('section_id', $section->id)
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->count();

        if ($taken >= $section->capacity) {
            throw new DomainException('The section is full.');
        }
    }
}