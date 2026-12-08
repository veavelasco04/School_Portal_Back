<?php

namespace App\Models\Registration;

use App\Models\Core\AcademicYear;
use App\Models\Core\Program;
use App\Models\Core\Staff;
use App\Models\Core\Student;
use App\Models\Core\Subject;
use Illuminate\Database\Eloquent\Model;
use App\Enums\EnrollmentStatus;

class Section extends Model
{
    protected $fillable = [
        'program_id',
        'academic_year_id',
        'adviser_id',
        'name',
        'room',
        'capacity',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function adviser()
    {
        return $this->belongsTo(Staff::class, 'adviser_id');
    }

    public function sectionSubjects()
    {
        return $this->hasMany(SectionSubject::class);
    }
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'section_subjects')
            ->withPivot(['id', 'term_id', 'staff_id'])
            ->withTimestamps();
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'enrollments')
            ->withPivot(['id', 'status', 'academic_year_id'])
            ->withTimestamps();
    }

    public function hasRoom(): bool
    {
        return $this->enrollments()
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->count() < $this->capacity;
    }
}