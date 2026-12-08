<?php

namespace App\Models\Grading;

use App\Enums\GradeStatus;
use App\Models\Core\Staff;
use App\Models\Registration\Enrollment;
use App\Models\Registration\SectionSubject;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    protected $fillable = [
        'enrollment_id', 'section_subject_id', 'grading_period_id',
        'encoded_by', 'score', 'remarks', 'status',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'status' => GradeStatus::class,
        ];
    }

    public function enrollment(){
        return $this->belongsTo(Enrollment::class);
    }
    
    public function sectionSubject(){
        return $this->belongsTo(SectionSubject::class);
    }
    
    public function gradingPeriod(){
        return $this->belongsTo(GradingPeriod::class);
    }
    
    public function encoder(){
        return $this->belongsTo(Staff::class, 'encoded_by');
    }
    
}