<?php

namespace App\Repositories;

use App\Models\Dues;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/** Keeps the running balance on each dues payment correct. */
class DuesBalances
{
    /**
     * Holds the dues row until the transaction ends, so two payments entered at
     * the same moment cannot both pass the overpayment check.
     */
    public function lock(int $duesId): Dues
    {
        return Dues::lockForUpdate()->findOrFail($duesId);
    }

    /**
     * Rewrites the balance after each of a member's payments, oldest first.
     * Call it inside a transaction: an overpayment throws and undoes the change.
     */
    public function recalculate(Dues $dues, int $memberId, string $field = 'amount_paid'): void
    {
        $balance = Money::toPesewas($dues->amount);

        foreach ($dues->payments()->where('member_id', $memberId)->orderBy('paid_on')->orderBy('id')->get() as $payment) {
            $balance -= Money::toPesewas($payment->amount_paid);
            if ($balance < 0) {
                throw ValidationException::withMessages([
                    $field => 'A member would have paid '.Money::toCedis(-$balance)." more than the {$dues->year} dues.",
                ]);
            }
            $payment->update(['balance' => Money::toCedis($balance)]);
        }
    }
}
