<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Http\Requests\Core\AcademicYearRequest;
use App\Models\Core\AcademicYear;
use DomainException;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index()
    {
        return $this->Success(AcademicYear::orderByDesc('start_date')->get());
    }

    public function store(AcademicYearRequest $request)
    {
        $year = DB::transaction(function () use ($request) {
            $year = AcademicYear::create($request->validated());
            $this->keepSingleCurrent($year);

            return $year;
        });

        return $this->Created($year, 'Academic year created!');
    }

    public function show(AcademicYear $academicYear)
    {
        return $this->Success($academicYear->load('terms.gradingPeriods'));
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear)
    {
        DB::transaction(function () use ($request, $academicYear) {
            $academicYear->update($request->validated());
            $this->keepSingleCurrent($academicYear);
        });

        return $this->Success($academicYear, 'Academic year updated!');
    }

    public function setCurrent(AcademicYear $academicYear)
    {
        DB::transaction(function () use ($academicYear) {
            $academicYear->update(['is_current' => true]);
            $this->keepSingleCurrent($academicYear);
        });

        return $this->Success($academicYear, 'Academic year set as current!');
    }

    public function destroy(AcademicYear $academicYear)
    {
        if ($academicYear->terms()->exists() || $academicYear->sections()->exists() || $academicYear->enrollments()->exists()) {
            throw new DomainException('This academic year already has terms, sections, or enrollments.');
        }

        $academicYear->delete();

        return $this->Success([], 'Academic year deleted!');
    }

    // Only one year may be current at a time.
    private function keepSingleCurrent(AcademicYear $year): void
    {
        if ($year->is_current) {
            AcademicYear::where('id', '!=', $year->id)->where('is_current', true)->update(['is_current' => false]);
        }
    }
}