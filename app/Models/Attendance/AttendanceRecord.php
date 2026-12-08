<?php

namespace App\Models\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Core\Student;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'attendance_session_id', 'student_id', 'status', 'time_in', 'remarks',
    ];

    protected function casts(): array
    {
        return ['status' => AttendanceStatus::class];
    }

    public function session(){
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }
    public function student(){
        return $this->belongsTo(Student::class);
    }
}