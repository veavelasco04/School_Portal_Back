<?php

namespace App\Models\Registration;

use App\Models\Attendance\AttendanceSession;
use App\Models\Core\Staff;
use App\Models\Core\Subject;
use App\Models\Core\Term;
use App\Models\Grading\Grade;
use Illuminate\Database\Eloquent\Model;

class SectionSubject extends Model
{
    protected $fillable = ['section_id', 'subject_id', 'term_id', 'staff_id'];

    public function section(){
        return $this->belongsTo(Section::class);
    }
    
    public function subject(){
        return $this->belongsTo(Subject::class);
    }
    
    public function term(){
        return $this->belongsTo(Term::class);
    }
    
    public function teacher(){
        return $this->belongsTo(Staff::class, 'staff_id');
    }
    

    public function schedules(){
        return $this->hasMany(Schedule::class);
    }
    
    public function attendanceSessions(){ 
        return $this->hasMany(AttendanceSession::class);
    }
    
    public function grades(){ 
        return $this->hasMany(Grade::class);
    }
    
}