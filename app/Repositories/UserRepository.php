<?php

namespace App\Repositories;

use App\Interfaces\UserInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class UserRepository implements UserInterface
{
    public function __construct(private User $user) {}

    /**
     * {@inheritDoc}
     */
    public function all(): Collection
    {
        return $this->ofMyChurch()->orderBy('first_name')->get();
    }

    /**
     * {@inheritDoc}
     */
    public function find($id): User
    {
        return $this->ofMyChurch()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): User
    {
        $user = $this->user->newInstance($data);
        $user->church()->associate(Auth::user()->church_id)->save();

        return $user;
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): User
    {
        $user = $this->find($id);
        $user->update($data);

        return $user;
    }

    /**
     * Closes the account but keeps the row, because payments name who recorded them.
     * The email and phone number are released so they can be used again.
     */
    public function delete(int $id): User
    {
        $user = $this->find($id);
        $user->tokens()->delete();
        $user->update(['email' => "removed-$id", 'phone_number' => "removed-$id"]);
        $user->delete();

        return $user;
    }

    /** User cannot use the BelongsToChurch scope: reading the signed-in user would call itself. */
    private function ofMyChurch(): Builder
    {
        return $this->user->newQuery()->where('church_id', Auth::user()?->church_id ?? 0);
    }
}
