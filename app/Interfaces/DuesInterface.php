<?php

namespace App\Interfaces;

use App\Models\Dues;
use Illuminate\Database\Eloquent\Collection;

interface DuesInterface
{
    /**
     * The function get all Dues
     */
    public function all(): Collection;

    /**
     * The function find a single Dues
     *
     * @param  int  $id
     */
    public function find($id): Dues;

    /**
     * The function to save Dues
     *
     * @param  array  $request
     */
    public function create(array $data): Dues;

    /**
     * The function updates records
     *
     * @param  array  $request
     */
    public function update(int $id, array $data): Dues;

    /**
     * The function delete a record
     */
    public function delete(int $id): Dues;

    /**
     * What every member has paid and still owes for one year's dues
     *
     * @return array<int, array{member_id: int, member_name: string, paid: string, balance: string}>
     */
    public function statement(int $id): array;
}
