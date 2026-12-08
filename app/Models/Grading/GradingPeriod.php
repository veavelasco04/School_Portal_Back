<?php

namespace App\Models\Grading;

use App\Models\Core\Term;
use Illuminate\Database\Eloquent\Model;

class GradingPeriod extends Model
{
    protected $fillable = ['term_id', 'name', 'start_date', 'end_date', 'is_locked'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_locked' => 'boolean',
        ];
    }

    public function term(){
        return $this->belongsTo(Term::class);
    }
    public function grades(){
        return $this->hasMany(Grade::class);
    }
}