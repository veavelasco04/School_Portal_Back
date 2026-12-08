<?php

namespace App\Models\Library;

use App\Enums\CopyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCopy extends Model
{
    use SoftDeletes;

    protected $fillable = ['book_id', 'accession_no', 'book_condition', 'status'];

    protected function casts(): array
    {
        return ['status' => CopyStatus::class];
    }

    public function book(){
        return $this->belongsTo(Book::class);
    }
    public function loans(){
        return $this->hasMany(Loan::class);
    }

    public function activeLoan()
    {
        return $this->hasOne(Loan::class)->whereNull('returned_at');
    }

    public function isAvailable(): bool
    {
        return $this->status === CopyStatus::Available;
    }
}