<?php

namespace App\Interfaces;

use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;

interface EventInterface
{
    /**
     * The function get all Events
     */
    public function all(): Collection;

    /**
     * The function find a single Event
     *
     * @param  int  $id
     */
    public function find($id): Event;

    /**
     * The function to save Event
     *
     * @param  array  $request
     */
    public function create(array $data): Event;

    /**
     * The function updates records
     *
     * @param  array  $request
     */
    public function update(int $id, array $data): Event;

    /**
     * The function delete a record
     */
    public function delete(int $id): Event;

    /**
     * What visitors may see on one church's website
     */
    public function publicFor(int $churchId): Collection;
}
