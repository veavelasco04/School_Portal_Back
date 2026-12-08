<?php

namespace App\Models\Library;

use App\Enums\LoanStatus;
use App\Models\Core\Staff;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    protected $fillable = [
        'book_copy_id',
        'user_id',
        'issued_by',
        'loan_date',
        'due_date',
        'returned_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'returned_at' => 'date',
            'status' => LoanStatus::class,
        ];
    }

    public function bookCopy()
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function borrower()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function issuer()
    {
        return $this->belongsTo(Staff::class, 'issued_by');
    }

    public function fines()
    {
        return $this->hasMany(Fine::class);
    }


    public function scopeActive($query)
    {
        return $query->whereNull('returned_at');
    }

    public function scopeOverdue($query)
    {
        return $query->whereNull('returned_at')->whereDate('due_date', '<', today());
    }

    public function isOverdue(): bool
    {
        return $this->returned_at === null
            && $this->due_date !== null
            && Carbon::parse((string) $this->due_date)->lt(today());
    }

    public function daysOverdue(): int
    {
        if ($this->returned_at === null) {
            return max(0, (int) Carbon::parse((string) $this->due_date)->diffInDays(today(), false));
        }

        return max(0, (int) Carbon::parse((string) $this->due_date)->diffInDays($this->returned_at, false));
    }

}