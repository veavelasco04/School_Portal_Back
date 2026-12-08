<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Models\Core\Student;
use App\Models\Registration\SectionSubject;
use App\Services\Attendance\AttendanceService;
use App\Services\Grading\GradeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

class StudentPortalController extends Controller
{
    public function attendance(Request $request, AttendanceService $service)
    {
        $student    = $this->student($request);
        $enrollment = $student->currentEnrollment;

        if (! $enrollment) {
            return $this->Success([], 'No current enrollment.');
        }

        $classes = SectionSubject::where('section_id', $enrollment->section_id)
            ->with('subject:id,code,name')
            ->orderBy('id')
            ->get()
            ->map(fn ($offering) => [
                'subject' => $offering->subject,
                'summary' => $service->summaryFor($student, $offering),  
            ]);

        return $this->Success($classes);
    }

    public function grades(Request $request, GradeService $service)
    {
        $enrollment = $this->student($request)->currentEnrollment;

        return $this->Success($enrollment ? $service->report($enrollment, finalOnly: true) : []);
    }

    private function student(Request $request): Student
    {
        return $request->user()->student
            ?? throw new AuthorizationException('Only students can do this.');
    }
}