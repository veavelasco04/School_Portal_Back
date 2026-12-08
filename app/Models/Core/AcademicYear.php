<?php

namespace App\Models\Core;

use App\Models\Registration\Enrollment;
use App\Models\Registration\Section;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'is_current'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function terms(){ 
        return $this->hasMany(Term::class);
    }

    public function sections(){ 
        return $this->hasMany(Section::class);
    }

    public function enrollments(){ 
        return $this->hasMany(Enrollment::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    public static function active(): ?self
    {
        return static::query()->where('is_current', true)->first();
    }
}