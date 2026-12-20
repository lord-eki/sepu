<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanMigrationGuarantor extends Model
{
    protected $fillable = ['record_id', 'guarantor_member_id', 'guarantor_member_number', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    // Returns the migration record this guarantee belongs to.
    public function record(): BelongsTo
    {
        return $this->belongsTo(LoanMigrationRecord::class, 'record_id');
    }

    // Returns the member standing as guarantor, when the number matched one.
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'guarantor_member_id');
    }
}
