<?php

namespace App\Http\Controllers\Grading;

use App\Http\Controllers\Controller;
use App\Http\Requests\Grading\GradingPeriodRequest;
use App\Models\Core\Term;
use App\Models\Grading\GradingPeriod;
use App\Services\Grading\GradeService;
use DomainException;

class GradingPeriodController extends Controller
{
    public function index(Term $term)
    {
        return $this->Success($term->gradingPeriods()->orderBy('start_date')->get());
    }

    public function store(GradingPeriodRequest $request, Term $term)
    {
        return $this->Created($term->gradingPeriods()->create($request->validated()), 'Grading period created!');
    }

    public function update(GradingPeriodRequest $request, GradingPeriod $gradingPeriod)
    {
        $gradingPeriod->update($request->validated());

        return $this->Success($gradingPeriod, 'Grading period updated!');
    }

    public function destroy(GradingPeriod $gradingPeriod)
    {
        if ($gradingPeriod->grades()->exists()) {
            throw new DomainException('Grades were already entered for this period.');
        }

        $gradingPeriod->delete();

        return $this->Success([], 'Grading period deleted!');
    }

    public function lock(GradingPeriod $gradingPeriod, GradeService $service)
    {
        $service->lockPeriod($gradingPeriod);

        return $this->Success($gradingPeriod->fresh(), 'Grading period locked!');
    }

    public function unlock(GradingPeriod $gradingPeriod, GradeService $service)
    {
        $service->unlockPeriod($gradingPeriod);

        return $this->Success($gradingPeriod->fresh(), 'Grading period unlocked!');
    }
}