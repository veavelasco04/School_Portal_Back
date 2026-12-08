<?php

namespace App\Models\Core;

use App\Models\Registration\Section;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = ['code', 'name'];

    public function students() { return $this->hasMany(Student::class); }
    public function subjects() { return $this->hasMany(Subject::class); }
    public function sections() { return $this->hasMany(Section::class); }
}