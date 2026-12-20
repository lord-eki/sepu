<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberDividend extends Model
{
    use HasFactory;

    protected $fillable = [
        'dividend_id', 'member_id', 'shares_balance', 'dividend_amount',
        'status', 'payment_date', 'transaction_id', 'metadata',
    ];

    protected $casts = [
        'shares_balance' => 'decimal:2',
        'dividend_amount' => 'decimal:2',
        'payment_date' => 'date',
        'metadata' => 'array',
    ];

    public function dividend()
    {
        return $this->belongsTo(Dividend::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
