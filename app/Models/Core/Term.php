<?php

namespace App\Models\Core;

use App\Models\Grading\GradingPeriod;
use App\Models\Registration\SectionSubject;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    protected $fillable = ['academic_year_id', 'name', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function academicYear(){
        return $this->belongsTo(AcademicYear::class);
    }


    public function gradingPeriods(){
        return $this->hasMany(GradingPeriod::class);
    }


    public function sectionSubjects(){
        return $this->hasMany(SectionSubject::class);
    }
}