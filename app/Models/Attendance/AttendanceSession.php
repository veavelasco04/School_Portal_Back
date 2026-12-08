<?php

namespace App\Models\Attendance;

use App\Models\Core\Staff;
use App\Models\Registration\SectionSubject;
use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    protected $fillable = ['section_subject_id', 'taken_by', 'session_date', 'status'];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function sectionSubject(){ 
        return $this->belongsTo(SectionSubject::class);
    }

    public function takenBy(){
        return $this->belongsTo(Staff::class, 'taken_by');
    }

    public function records(){ 
        return $this->hasMany(AttendanceRecord::class);
    }
    
}