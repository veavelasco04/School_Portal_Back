<?php

namespace App\Models\Library;

use App\Enums\CopyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes;

    protected $fillable = ['category_id', 'isbn', 'title', 'publisher', 'published_year'];

    public function category(){
        return $this->belongsTo(Category::class);
    }
    public function authors(){
        return $this->belongsToMany(Author::class, 'book_author');
    }
    public function copies(){
        return $this->hasMany(BookCopy::class);
    }
    public function reservations(){
        return $this->hasMany(Reservation::class);
    }

    public function availableCopies()
    {
        return $this->copies()->where('status', CopyStatus::Available);
    }
}