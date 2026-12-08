<?php

namespace App\Models\Registration;

use App\Enums\EnrollmentStatus;
use App\Models\Core\AcademicYear;
use App\Models\Core\Student;
use App\Models\Grading\Grade;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $fillable = [
        'student_id', 'section_id', 'academic_year_id', 'status', 'enrolled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'enrolled_at' => 'datetime',
        ];
    }

    public function student(){
        return $this->belongsTo(Student::class);
    }
    public function section(){
        return $this->belongsTo(Section::class);
    }
    public function academicYear(){
        return $this->belongsTo(AcademicYear::class);
    }
    public function grades(){
        return $this->hasMany(Grade::class);
    }
}