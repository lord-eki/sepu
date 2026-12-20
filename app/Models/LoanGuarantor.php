<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanGuarantor extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'guarantor_member_id',
        'guaranteed_amount',
        'status',
        'response_date',
        'comments',
    ];

    protected $casts = [
        'guaranteed_amount' => 'decimal:2',
        'response_date' => 'datetime',
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function guarantorMember()
    {
        return $this->belongsTo(Member::class, 'guarantor_member_id');
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'guarantor_member_id');
    }

    public function lock()
    {
        return $this->hasOne(GuaranteeLock::class, 'loan_guarantor_id');
    }
}
