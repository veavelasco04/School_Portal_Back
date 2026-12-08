<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Http\Requests\Core\TermRequest;
use App\Models\Core\AcademicYear;
use App\Models\Core\Term;
use DomainException;

class TermController extends Controller
{
    public function index(AcademicYear $academicYear)
    {
        return $this->Success($academicYear->terms()->with('gradingPeriods')->orderBy('start_date')->get());
    }

    public function store(TermRequest $request, AcademicYear $academicYear)
    {
        return $this->Created($academicYear->terms()->create($request->validated()), 'Term created!');
    }

    public function show(Term $term)
    {
        return $this->Success($term->load(['academicYear', 'gradingPeriods']));
    }

    public function update(TermRequest $request, Term $term)
    {
        $term->update($request->validated());

        return $this->Success($term, 'Term updated!');
    }

    public function destroy(Term $term)
    {
        if ($term->sectionSubjects()->exists() || $term->gradingPeriods()->exists()) {
            throw new DomainException('This term already has classes or grading periods.');
        }

        $term->delete();

        return $this->Success([], 'Term deleted!');
    }
}