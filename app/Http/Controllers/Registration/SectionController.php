<?php

namespace App\Http\Controllers\Registration;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\SectionRequest;
use App\Models\Registration\Section;
use DomainException;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $sections = Section::with(['program:id,code,name', 'adviser:id,first_name,last_name'])
            ->withCount([
                'enrollments as enrolled_count' => fn($q) => $q
                    ->where('status', EnrollmentStatus::Enrolled->value)
            ])
            ->when($request->filled('academic_year_id'), fn($q) => $q->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('program_id'), fn($q) => $q->where('program_id', $request->integer('program_id')))
            ->orderBy('name')
            ->paginate($this->perPage($request));

        return $this->Paginated($sections);
    }

    public function store(SectionRequest $request)
    {
        $section = Section::create($request->validated());

        return $this->Created($section->load(['program', 'adviser']), 'Section created!');
    }

    public function show(Section $section)
    {
        return $this->Success($section->load([
            'program',
            'academicYear',
            'adviser',
            'sectionSubjects.subject',
            'sectionSubjects.teacher',
            'enrollments' => fn($q) => $q
                ->where('status', EnrollmentStatus::Enrolled->value)
                ->with('student:id,student_no,first_name,last_name'),
        ]));
    }

    public function update(SectionRequest $request, Section $section)
    {
        $data = $request->validated();

        $enrolled = $section->enrollments()
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->count();

        if ($data['capacity'] < $enrolled) {
            throw new DomainException("Capacity can't be lower than the {$enrolled} students already enrolled.");
        }

        $changedKey = (int) $data['program_id'] !== (int) $section->program_id
            || (int) $data['academic_year_id'] !== (int) $section->academic_year_id;

        if ($changedKey && $section->enrollments()->exists()) {
            throw new DomainException("Program and academic year can't change once students have enrolled.");
        }

        $section->update($data);

        return $this->Success($section->load(['program', 'adviser']), 'Section updated!');
    }

    public function destroy(Section $section)
    {
        if ($section->enrollments()->exists() || $section->sectionSubjects()->exists()) {
            throw new DomainException('Remove its enrollments and subjects before deleting this section.');
        }

        $section->delete();

        return $this->Success([], 'Section deleted!');
    }
}