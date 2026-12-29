<?php

namespace App\Repositories;

use App\Interfaces\DuesInterface;
use App\Models\Dues;
use App\Models\Member;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DuesRepository implements DuesInterface
{
    public function __construct(private Dues $dues, private DuesBalances $balances) {}

    /**
     * {@inheritDoc}
     */
    public function all(): Collection
    {
        return $this->dues->withSum('payments', 'amount_paid')->orderByDesc('year')->get();
    }

    public function find($id): Dues
    {
        return $this->dues->withSum('payments', 'amount_paid')->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): Dues
    {
        return $this->dues->create($data);
    }

    /**
     * Changing the amount changes what everyone still owes.
     */
    public function update(int $id, array $data): Dues
    {
        return DB::transaction(function () use ($id, $data) {
            $dues = $this->balances->lock($id);
            $dues->update($data);
            foreach ($dues->payments()->distinct()->pluck('member_id') as $memberId) {
                $this->balances->recalculate($dues, $memberId, 'amount');
            }

            return $this->find($id);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): Dues
    {
        return DB::transaction(function () use ($id) {
            $dues = $this->balances->lock($id);
            abort_if($dues->payments()->exists(), 409, 'These dues already have payments, so they cannot be deleted.');
            $dues->delete();

            return $dues;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function statement(int $id): array
    {
        $dues = $this->find($id);
        $paid = $dues->payments()->groupBy('member_id')->selectRaw('member_id, sum(amount_paid) as total')->pluck('total', 'member_id');

        return Member::orderBy('first_name')->orderBy('last_name')->get()->map(function (Member $member) use ($dues, $paid) {
            $total = Money::toPesewas($paid[$member->id] ?? 0);

            return [
                'member_id' => $member->id,
                'member_name' => $member->full_name,
                'paid' => Money::toCedis($total),
                'balance' => Money::toCedis(Money::toPesewas($dues->amount) - $total),
            ];
        })->all();
    }
}
