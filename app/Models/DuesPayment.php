<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChurch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DuesPayment extends Model
{
    use BelongsToChurch, HasFactory, SoftDeletes;

    public $table = 'dues_payments';

    protected $fillable = [
        'user_id',
        'member_id',
        'dues_id',
        'amount_paid',
        'paid_on',
        'balance',
    ];

    protected function casts(): array
    {
        return ['amount_paid' => 'decimal:2', 'balance' => 'decimal:2', 'paid_on' => 'date:Y-m-d'];
    }

    /** Includes removed members, so old payments still show a name. */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    public function dues(): BelongsTo
    {
        return $this->belongsTo(Dues::class)->withTrashed();
    }
}
