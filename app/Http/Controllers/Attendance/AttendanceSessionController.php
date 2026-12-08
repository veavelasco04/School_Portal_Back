<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Concerns\ControllerHelpers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\MarkAttendanceRequest;
use App\Http\Requests\Attendance\OpenAttendanceRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Core\Student;
use App\Models\Registration\SectionSubject;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\Request;

class AttendanceSessionController extends Controller
{
    use ControllerHelpers;

    // All sessions for one class, newest first, with a count of absences.
    public function index(Request $request, SectionSubject $sectionSubject)
    {
        $this->assertClassAccess($request, $sectionSubject, 'attendance.view');

        $sessions = $sectionSubject->attendanceSessions()
            ->withCount([
                'records',
                'records as absent_count' => fn ($q) => $q->where('status', 'absent'),
            ])
            ->orderByDesc('session_date')
            ->paginate($this->perPage($request));

        return $this->Paginated($sessions);
    }

    // Opens the day's session, or returns it if it already exists. Everyone starts as present.
    public function store(OpenAttendanceRequest $request, SectionSubject $sectionSubject, AttendanceService $service)
    {
        $session = $service->open(
            $sectionSubject,
            $this->actingStaff($request),
            $request->input('session_date')
        );

        $session->load('records.student:id,student_no,first_name,last_name');

        return $session->wasRecentlyCreated
            ? $this->Created($session, 'Attendance session opened!')
            : $this->Success($session, 'Attendance session already exists.');
    }

    public function show(Request $request, AttendanceSession $attendanceSession)
    {
        $this->assertClassAccess($request, $attendanceSession->sectionSubject, 'attendance.view');

        return $this->Success($attendanceSession->load([
            'sectionSubject.subject:id,code,name',
            'records.student:id,student_no,first_name,last_name',
        ]));
    }

    // Save the statuses the teacher changed.
    public function mark(MarkAttendanceRequest $request, AttendanceSession $attendanceSession, AttendanceService $service)
    {
        // The service expects [student_id => status], so reshape the request body.
        $statuses = collect($request->input('records'))
            ->mapWithKeys(fn ($row) => [$row['student_id'] => $row['status']])
            ->all();

        $service->mark($attendanceSession, $statuses, $this->actingStaff($request));

        return $this->Success($attendanceSession->load('records'), 'Attendance saved!');
    }

    public function close(Request $request, AttendanceSession $attendanceSession, AttendanceService $service)
    {
        $session = $service->close($attendanceSession, $this->actingStaff($request));

        return $this->Success($session, 'Attendance session closed!');
    }

    // One student's present/absent/late/excused counts for one class.
    public function summary(Request $request, SectionSubject $sectionSubject, Student $student, AttendanceService $service)
    {
        $this->assertClassAccess($request, $sectionSubject, 'attendance.view');

        return $this->Success($service->summaryFor($student, $sectionSubject));
    }
}