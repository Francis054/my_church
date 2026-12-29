<?php

namespace App\Repositories;

use App\Interfaces\DuesPaymentInterface;
use App\Models\DuesPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DuesPaymentRepository implements DuesPaymentInterface
{
    public function __construct(private DuesPayment $dues_payment, private DuesBalances $balances) {}

    /**
     * {@inheritDoc}
     */
    public function all(): Collection
    {
        return $this->dues_payment->with(['member', 'dues'])->orderByDesc('paid_on')->orderByDesc('id')->get();
    }

    public function find($id): DuesPayment
    {
        return $this->dues_payment->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): DuesPayment
    {
        return DB::transaction(function () use ($data) {
            $dues = $this->balances->lock($data['dues_id']);
            $payment = $this->dues_payment->create([...$data, 'balance' => 0]);
            $this->balances->recalculate($dues, $payment->member_id);

            return $payment->refresh();
        });
    }

    /**
     * Corrects the amount or date. A payment entered for the wrong member or
     * year is deleted and entered again.
     */
    public function update(int $id, array $data): DuesPayment
    {
        return DB::transaction(function () use ($id, $data) {
            $payment = $this->find($id);
            $dues = $this->balances->lock($payment->dues_id);
            $payment->update($data);
            $this->balances->recalculate($dues, $payment->member_id);

            return $payment->refresh();
        });
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): DuesPayment
    {
        return DB::transaction(function () use ($id) {
            $payment = $this->find($id);
            $dues = $this->balances->lock($payment->dues_id);
            $payment->delete();
            $this->balances->recalculate($dues, $payment->member_id);

            return $payment;
        });
    }
}
