<?php

namespace App\Models\Registration;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = ['section_subject_id', 'day_of_week', 'start_time', 'end_time'];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    public function sectionSubject(){
        return $this->belongsTo(SectionSubject::class);
    }
}