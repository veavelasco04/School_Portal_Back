<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\EnrollStudentRequest;
use App\Http\Requests\Registration\TransferEnrollmentRequest;
use App\Models\Core\Student;
use App\Models\Registration\Enrollment;
use App\Models\Registration\Section;
use App\Services\Registration\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    use ControllerHelpers;

    public function index(Request $request)
    {
        $enrollments = Enrollment::with([
            'student:id,student_no,first_name,last_name',
            'section:id,name',
        ])
            ->when($request->filled('section_id'), fn($q) => $q->where('section_id', $request->integer('section_id')))
            ->when($request->filled('student_id'), fn($q) => $q->where('student_id', $request->integer('student_id')))
            ->when($request->filled('academic_year_id'), fn($q) => $q->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->input('status')))
            ->latest('enrolled_at')
            ->paginate($this->perPage($request));

        return $this->Paginated($enrollments);
    }

    public function store(EnrollStudentRequest $request, EnrollmentService $service)
    {
        $enrollment = $service->enroll(
            Student::findOrFail($request->integer('student_id')),
            Section::findOrFail($request->integer('section_id'))
        );

        return $this->Created($enrollment->load(['student', 'section']), 'Student enrolled!');
    }

    public function drop(Enrollment $enrollment, EnrollmentService $service)
    {
        return $this->Success($service->drop($enrollment), 'Enrollment dropped!');
    }

    public function transfer(TransferEnrollmentRequest $request, Enrollment $enrollment, EnrollmentService $service)
    {
        $enrollment = $service->transfer(
            $enrollment,
            Section::findOrFail($request->integer('section_id'))
        );

        return $this->Success($enrollment->load('section'), 'Student transferred!');
    }
}