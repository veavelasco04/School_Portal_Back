<?php

namespace App\Models\Core;

use App\Models\Registration\SectionSubject;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = ['program_id', 'code', 'name', 'units'];

    public function program(){ 
        return $this->belongsTo(Program::class);
    }
    
    public function sectionSubjects(){ 
        return $this->hasMany(SectionSubject::class);
    }
}