<?php

namespace App\Models\Core;

use App\Models\Attendance\AttendanceRecord;
use App\Models\Registration\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'program_id', 'student_no',
        'first_name', 'last_name', 'birth_date', 'status',
    ];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "{$this->first_name} {$this->last_name}");
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function program(){
        return $this->belongsTo(Program::class);
    }


    public function guardians()
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    public function enrollments(){
        return $this->hasMany(Enrollment::class);
    }
    
    public function attendanceRecords(){
        return $this->hasMany(AttendanceRecord::class);
    }
    

    public function currentEnrollment()
    {
        return $this->hasOne(Enrollment::class)
            ->whereHas('academicYear', fn ($q) => $q->where('is_current', true));
    }
}