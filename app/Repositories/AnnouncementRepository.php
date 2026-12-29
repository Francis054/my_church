<?php

namespace App\Repositories;

use App\Interfaces\AnnouncementInterface;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Collection;

class AnnouncementRepository implements AnnouncementInterface
{
    private Announcement $announcement;

    /**
     * Create a new class instance.
     */
    public function __construct(Announcement $announcement)
    {
        $this->announcement = $announcement;
    }

    /**
     * {@inheritDoc}
     */
    public function all(): Collection
    {
        return $this->announcement->orderByDesc('id')->get();
    }

    public function find($id): Announcement
    {
        return $this->announcement->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): Announcement
    {
        $announcement = $this->announcement->create($data);

        return $announcement;
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): Announcement
    {
        $announcement = $this->find($id);
        $announcement->update($data);

        return $announcement;
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): Announcement
    {
        $announcement = $this->find($id);
        $announcement->delete();

        return $announcement;
    }

    /**
     * {@inheritDoc}
     */
    public function publicFor(int $churchId): Collection
    {
        return $this->announcement->withoutGlobalScope('church')->where('church_id', $churchId)->where('is_public', true)
            ->orderByDesc('id')->limit(6)->get();
    }
}
