<?php

namespace App\Interfaces;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Collection;

interface AnnouncementInterface
{
    /**
     * The function get all Announcements
     */
    public function all(): Collection;

    /**
     * The function find a single Announcement
     *
     * @param  int  $id
     */
    public function find($id): Announcement;

    /**
     * The function to save Announcement
     *
     * @param  array  $request
     */
    public function create(array $data): Announcement;

    /**
     * The function updates records
     *
     * @param  array  $request
     */
    public function update(int $id, array $data): Announcement;

    /**
     * The function delete a record
     */
    public function delete(int $id): Announcement;

    /**
     * What visitors may see on one church's website
     */
    public function publicFor(int $churchId): Collection;
}
