<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\StudentRequest;
use App\Models\Core\Student;
use App\Services\Core\StudentService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $students = Student::with('program:id,code,name')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->input('search')) . '%';
                $q->where(fn($w) => $w
                    ->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('student_no', 'like', $term));
            })
            ->when($request->filled('program_id'), fn($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->input('status')))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($this->perPage($request));

        return $this->Paginated($students);
    }

    public function store(StudentRequest $request, StudentService $service)
    {
        $student = $service->register($this->cleanNames($request->validated()));

        return $this->Created($student, 'Student registered!');
    }

    public function show(Student $student)
    {
        return $this->Success($student->load([
            'program',
            'user:id,name,email,is_active',
            'guardians',
            'currentEnrollment.section',
        ]));
    }

    public function update(StudentRequest $request, Student $student, StudentService $service)
    {
        $student = $service->update($student, $this->cleanNames($request->validated()));

        return $this->Success($student, 'Student updated!');
    }

    public function destroy(Student $student, StudentService $service)
    {
        $service->remove($student);

        return $this->Success([], 'Student removed!');
    }

    // Uses your Sanitizer to tidy capitalization and spaces in names.
    private function cleanNames(array $data): array
    {
        $data['first_name'] = $this->Sanitizer($data['first_name']);
        $data['last_name'] = $this->Sanitizer($data['last_name']);

        return $data;
    }
}