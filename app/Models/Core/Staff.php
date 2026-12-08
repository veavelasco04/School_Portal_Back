<?php

namespace App\Models\Core;

use App\Models\Attendance\AttendanceSession;
use App\Models\Grading\Grade;
use App\Models\Library\Loan;
use App\Models\Registration\Section;
use App\Models\Registration\SectionSubject;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use SoftDeletes;

    protected $table = 'staff';

    protected $fillable = ['user_id', 'employee_no', 'first_name', 'last_name', 'position'];

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "{$this->first_name} {$this->last_name}");
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function advisedSections(){
        return $this->hasMany(Section::class, 'adviser_id');
    }

    public function teachingAssignments(){
        return $this->hasMany(SectionSubject::class, 'staff_id');
    }

    public function attendanceSessions(){
        return $this->hasMany(AttendanceSession::class, 'taken_by');
    }

    public function encodedGrades(){
        return $this->hasMany(Grade::class, 'encoded_by');
    }

    public function issuedLoans(){
        return $this->hasMany(Loan::class, 'issued_by');
    }

}