<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\ChurchResource;
use App\Http\Resources\EventResource;
use App\Interfaces\AnnouncementInterface;
use App\Interfaces\EventInterface;
use App\Models\Church;
use Illuminate\Http\JsonResponse;

/** What visitors see on a church's website. Nobody is signed in here. */
class PublicSiteAPIController extends AppBaseController
{
    public function __construct(private EventInterface $event_interface, private AnnouncementInterface $announcement_interface) {}

    public function show(string $slug): JsonResponse
    {
        $church = Church::where('slug', $slug)->firstOrFail();

        return $this->successResponse([
            'church' => new ChurchResource($church),
            'events' => EventResource::collection($this->event_interface->publicFor($church->id)),
            'announcements' => AnnouncementResource::collection($this->announcement_interface->publicFor($church->id)),
        ], APIActions::GET);
    }
}
