<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\SubjectRequest;
use App\Models\Core\Subject;
use DomainException;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $subjects = Subject::with('program:id,code,name')
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->input('search')) . '%';
                $q->where(fn ($w) => $w->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->orderBy('code')
            ->paginate($this->perPage($request));

        return $this->Paginated($subjects);
    }

    public function store(SubjectRequest $request)
    {
        return $this->Created(Subject::create($request->validated())->load('program'), 'Subject created!');
    }

    public function show(Subject $subject)
    {
        return $this->Success($subject->load('program'));
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $data = $request->validated();

        if ((int) $data['program_id'] !== (int) $subject->program_id && $subject->sectionSubjects()->exists()) {
            throw new DomainException("A subject already used in sections can't move to another program.");
        }

        $subject->update($data);

        return $this->Success($subject->load('program'), 'Subject updated!');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->sectionSubjects()->exists()) {
            throw new DomainException('This subject is already used in sections.');
        }

        $subject->delete();

        return $this->Success([], 'Subject deleted!');
    }
}