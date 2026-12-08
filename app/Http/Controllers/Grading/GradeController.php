<?php

namespace App\Http\Controllers\Grading;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Grading\SaveGradesRequest;
use App\Http\Requests\Grading\SelectPeriodRequest;
use App\Models\Grading\GradingPeriod;
use App\Models\Registration\Enrollment;
use App\Models\Registration\SectionSubject;
use App\Services\Grading\GradeService;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    use ControllerHelpers;

    public function sheet(Request $request, SectionSubject $sectionSubject)
    {
        $this->assertClassAccess($request, $sectionSubject, 'grades.view');

        $periodId = $request->validate([
            'grading_period_id' => ['required', 'integer', 'exists:grading_periods,id'],
        ])['grading_period_id'];

        $rows = Enrollment::where('section_id', $sectionSubject->section_id)
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->with([
                'student:id,student_no,first_name,last_name',
                'grades' => fn($q) => $q
                    ->where('section_subject_id', $sectionSubject->id)
                    ->where('grading_period_id', $periodId),
            ])
            ->get()
            ->sortBy(fn($e) => $e->student->last_name . $e->student->first_name)
            ->values()
            ->map(function ($e) {
                $grade = $e->grades->first();

                return [
                    'enrollment_id' => $e->id,
                    'student' => $e->student,
                    'score' => $grade?->score,
                    'remarks' => $grade?->remarks,
                    'status' => $grade?->status->value,
                ];
            });

        return $this->Success($rows);
    }

    public function save(SaveGradesRequest $request, SectionSubject $sectionSubject, GradeService $service)
    {
        $period = GradingPeriod::findOrFail($request->integer('grading_period_id'));

        $scores = collect($request->input('scores'))
            ->mapWithKeys(fn($row) => [$row['enrollment_id'] => $row['score'] ?? null])
            ->all();

        $service->saveMany($sectionSubject, $period, $scores, $this->actingStaff($request));

        return $this->Success([], 'Grades saved!');
    }

    public function submit(SelectPeriodRequest $request, SectionSubject $sectionSubject, GradeService $service)
    {
        $period = GradingPeriod::findOrFail($request->integer('grading_period_id'));
        $count = $service->submit($sectionSubject, $period, $this->actingStaff($request));

        return $this->Success(['submitted' => $count], 'Grades submitted!');
    }

    public function finalize(SelectPeriodRequest $request, SectionSubject $sectionSubject, GradeService $service)
    {
        $period = GradingPeriod::findOrFail($request->integer('grading_period_id'));
        $count = $service->finalize($sectionSubject, $period);

        return $this->Success(['finalized' => $count], 'Grades finalized!');
    }

    public function forEnrollment(Enrollment $enrollment, GradeService $service)
    {
        return $this->Success([
            'student' => $enrollment->student()->select('id', 'student_no', 'first_name', 'last_name')->first(),
            'subjects' => $service->report($enrollment),
        ]);
    }
}