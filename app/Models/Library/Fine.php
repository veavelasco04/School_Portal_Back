<?php

namespace App\Models\Library;

use Illuminate\Database\Eloquent\Model;

class Fine extends Model
{
    protected $fillable = ['loan_id', 'amount', 'reason', 'paid_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function loan(){
        return $this->belongsTo(Loan::class);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereNull('paid_at');
    }
}