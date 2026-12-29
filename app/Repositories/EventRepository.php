<?php

namespace App\Repositories;

use App\Interfaces\EventInterface;
use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;

class EventRepository implements EventInterface
{
    private Event $event;

    /**
     * Create a new class instance.
     */
    public function __construct(Event $event)
    {
        $this->event = $event;
    }

    /**
     * {@inheritDoc}
     */
    public function all(): Collection
    {
        return $this->event->orderByDesc('starts_at')->get();
    }

    public function find($id): Event
    {
        return $this->event->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): Event
    {
        $event = $this->event->create($data);

        return $event;
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): Event
    {
        $event = $this->find($id);
        $event->update($data);

        return $event;
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): Event
    {
        $event = $this->find($id);
        $event->delete();

        return $event;
    }

    /**
     * {@inheritDoc}
     */
    public function publicFor(int $churchId): Collection
    {
        // Kept until the day after it starts, so an evening event does not vanish at noon.
        return $this->event->withoutGlobalScope('church')->where('church_id', $churchId)->where('is_public', true)
            ->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(12)->get();
    }
}
