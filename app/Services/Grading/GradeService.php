<?php

namespace App\Services\Grading;

use App\Enums\EnrollmentStatus;
use App\Enums\GradeStatus;
use App\Models\Core\Staff;
use App\Models\Grading\Grade;
use App\Models\Grading\GradingPeriod;
use App\Models\Registration\Enrollment;
use App\Models\Registration\SectionSubject;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GradeService
{
    // Change these to match your school's grading scale.
    public const MIN_SCORE = 0;
    public const MAX_SCORE = 100;

    public function save(
        SectionSubject $offering,
        Enrollment $enrollment,
        GradingPeriod $period,
        float $score,
        Staff $by,
        ?string $remarks = null
    ): Grade {
        $this->assertAssigned($offering, $by);
        $this->assertPeriodOpen($period, $offering);

        if ((int) $enrollment->section_id !== (int) $offering->section_id) {
            throw new DomainException("This student is not in the class's section.");
        }

        if ($enrollment->status !== EnrollmentStatus::Enrolled) {
            throw new DomainException('Grades can only be entered for actively enrolled students.');
        }

        if ($score < self::MIN_SCORE || $score > self::MAX_SCORE) {
            throw new DomainException('Score must be between ' . self::MIN_SCORE . ' and ' . self::MAX_SCORE . '.');
        }

        $keys = [
            'enrollment_id' => $enrollment->id,
            'section_subject_id' => $offering->id,
            'grading_period_id' => $period->id,
        ];

        $existing = Grade::where($keys)->first();

        if ($existing && $existing->status !== GradeStatus::Draft) {
            throw new DomainException('This grade was already submitted and can no longer be edited.');
        }

        return Grade::updateOrCreate($keys, [
            'score' => $score,
            'remarks' => $remarks,
            'encoded_by' => $by->id,
            'status' => GradeStatus::Draft,
        ]);
    }

    /**
     * Save a whole grade sheet at once. All rows succeed or none do.
     *
     * @param array<int, float|string|null> $scores  [enrollment_id => score]; blank scores are skipped
     */
    public function saveMany(SectionSubject $offering, GradingPeriod $period, array $scores, Staff $by): void
    {
        DB::transaction(function () use ($offering, $period, $scores, $by) {
            $enrollments = Enrollment::whereIn('id', array_keys($scores))->get()->keyBy('id');

            foreach ($scores as $enrollmentId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $enrollment = $enrollments[$enrollmentId]
                    ?? throw new DomainException("Enrollment {$enrollmentId} does not exist.");

                $this->save($offering, $enrollment, $period, (float) $score, $by);
            }
        });
    }

    /**
     * Teacher hands in the grades for one class and period.
     * Every enrolled student must have a grade first.
     */
    public function submit(SectionSubject $offering, GradingPeriod $period, Staff $by): int
    {
        $this->assertAssigned($offering, $by);
        $this->assertPeriodOpen($period, $offering);

        $enrolled = Enrollment::where('section_id', $offering->section_id)
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->count();

        $drafts = Grade::where('section_subject_id', $offering->id)
            ->where('grading_period_id', $period->id)
            ->where('status', GradeStatus::Draft->value)
            ->whereNotNull('score');

        $missing = $enrolled - (clone $drafts)->count();

        if ($missing > 0) {
            throw new DomainException("{$missing} student(s) still have no grade.");
        }

        return $drafts->update(['status' => GradeStatus::Submitted->value]);
    }

    /**
     * Registrar/admin approval. Guard the route with a role or permission.
     */
    public function finalize(SectionSubject $offering, GradingPeriod $period): int
    {
        return Grade::where('section_subject_id', $offering->id)
            ->where('grading_period_id', $period->id)
            ->where('status', GradeStatus::Submitted->value)
            ->update(['status' => GradeStatus::Final ->value]);
    }

    public function lockPeriod(GradingPeriod $period): void
    {
        $period->update(['is_locked' => true]);
    }

    public function unlockPeriod(GradingPeriod $period): void
    {
        $period->update(['is_locked' => false]);
    }

    /**
     * Plain average of the entered period scores, or null if there are none.
     */
    public function average(Enrollment $enrollment, SectionSubject $offering): ?float
    {
        $avg = Grade::where('enrollment_id', $enrollment->id)
            ->where('section_subject_id', $offering->id)
            ->whereNotNull('score')
            ->avg('score');

        return $avg === null ? null : round((float) $avg, 2);
    }

    private function assertPeriodOpen(GradingPeriod $period, SectionSubject $offering): void
    {
        if ($period->is_locked) {
            throw new DomainException('This grading period is locked.');
        }

        if ((int) $period->term_id !== (int) $offering->term_id) {
            throw new DomainException("This grading period belongs to a different term than the class.");
        }
    }

    private function assertAssigned(SectionSubject $offering, Staff $teacher): void
    {
        if ((int) $offering->staff_id !== (int) $teacher->id) {
            throw new AuthorizationException('You are not assigned to this class.');
        }
    }

    public function report(Enrollment $enrollment, bool $finalOnly = false): Collection
    {
        return $enrollment->grades()
            ->with(['sectionSubject.subject:id,code,name', 'gradingPeriod:id,name,start_date'])
            ->when($finalOnly, fn($q) => $q->where('status', GradeStatus::Final ->value))
            ->get()
            ->groupBy('section_subject_id')
            ->map(function ($rows) {
                $avg = $rows->whereNotNull('score')->avg('score');

                return [
                    'subject' => $rows->first()->sectionSubject->subject,
                    'periods' => $rows->sortBy('gradingPeriod.start_date')->map(fn($g) => [
                        'period' => $g->gradingPeriod->name,
                        'score' => $g->score,
                        'status' => $g->status->value,
                    ])->values(),
                    'average' => $avg === null ? null : round((float) $avg, 2),
                ];
            })
            ->values();
    }
}