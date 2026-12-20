<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanPaymentAllocation extends Model
{
    protected $fillable = [
        'loan_id', 'loan_repayment_id', 'journal_entry_id', 'transaction_id',
        'amount', 'principal_amount', 'interest_amount', 'penalty_amount',
        'reversed_at', 'reversed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'reversed_at' => 'datetime',
    ];
}
