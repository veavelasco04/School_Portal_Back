<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\AttachGuardianRequest;
use App\Http\Requests\Core\GuardianRequest;
use App\Models\Core\Guardian;
use App\Models\Core\Student;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $guardians = Guardian::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->input('search')) . '%';
                $q->where(fn ($w) => $w
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->orderBy('last_name')
            ->paginate($this->perPage($request));

        return $this->Paginated($guardians);
    }

    public function store(GuardianRequest $request)
    {
        return $this->Created(Guardian::create($this->cleanNames($request->validated())), 'Guardian created!');
    }

    public function show(Guardian $guardian)
    {
        return $this->Success($guardian->load('students:id,student_no,first_name,last_name'));
    }

    public function update(GuardianRequest $request, Guardian $guardian)
    {
        $guardian->update($this->cleanNames($request->validated()));

        return $this->Success($guardian, 'Guardian updated!');
    }

    public function destroy(Guardian $guardian)
    {
        $guardian->delete();   // the links to students are removed automatically (cascade)

        return $this->Success([], 'Guardian deleted!');
    }

    // Link an existing guardian to a student (or update the relationship if already linked).
    public function attach(AttachGuardianRequest $request, Student $student)
    {
        $student->guardians()->syncWithoutDetaching([
            $request->integer('guardian_id') => ['relationship' => $request->input('relationship')],
        ]);

        return $this->Success($student->load('guardians'), 'Guardian linked!');
    }

    public function detach(Student $student, Guardian $guardian)
    {
        $student->guardians()->detach($guardian->id);

        return $this->Success($student->load('guardians'), 'Guardian unlinked!');
    }

    private function cleanNames(array $data): array
    {
        $data['first_name'] = $this->Sanitizer($data['first_name']);
        $data['last_name']  = $this->Sanitizer($data['last_name']);

        return $data;
    }
}