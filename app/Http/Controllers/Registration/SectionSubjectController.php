<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\SectionSubjectRequest;
use App\Models\Registration\Section;
use App\Models\Registration\SectionSubject;
use DomainException;

class SectionSubjectController extends Controller
{
    public function index(Section $section)
    {
        return $this->Success($section->sectionSubjects()
            ->with(['subject:id,code,name,units', 'teacher:id,first_name,last_name', 'term:id,name', 'schedules'])
            ->get());
    }

    public function store(SectionSubjectRequest $request, Section $section)
    {
        $offering = $section->sectionSubjects()->create($request->validated());

        return $this->Created($offering->load(['subject', 'teacher', 'term']), 'Subject added to the section!');
    }

    public function show(SectionSubject $sectionSubject)
    {
        return $this->Success($sectionSubject->load(['section', 'subject', 'term', 'teacher', 'schedules']));
    }

    public function update(SectionSubjectRequest $request, SectionSubject $sectionSubject)
    {
        $data = $request->validated();

        $changedClass = (int) $data['subject_id'] !== (int) $sectionSubject->subject_id
            || (int) $data['term_id'] !== (int) $sectionSubject->term_id;

        // Changing only the teacher is always allowed.
        // Changing the subject or term is not once attendance or grades exist.
        if ($changedClass && $this->hasHistory($sectionSubject)) {
            throw new DomainException("This class already has attendance or grades, so its subject and term can't change.");
        }

        $sectionSubject->update($data);

        return $this->Success($sectionSubject->load(['subject', 'teacher', 'term']), 'Class updated!');
    }

    public function destroy(SectionSubject $sectionSubject)
    {
        if ($this->hasHistory($sectionSubject)) {
            throw new DomainException('This class already has attendance or grades and cannot be removed.');
        }

        $sectionSubject->delete();   // its schedules are removed automatically (cascade)

        return $this->Success([], 'Subject removed from the section!');
    }

    private function hasHistory(SectionSubject $offering): bool
    {
        return $offering->grades()->exists() || $offering->attendanceSessions()->exists();
    }
}