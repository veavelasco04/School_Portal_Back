<?php

namespace App\Models\Library;

use Illuminate\Database\Eloquent\Model;

class Author extends Model
{
    protected $fillable = ['name'];

    public function books(){
        return $this->belongsToMany(Book::class, 'book_author');
    }
}