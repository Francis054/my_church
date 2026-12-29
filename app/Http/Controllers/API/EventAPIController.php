<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\EventResource;
use App\Interfaces\EventInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventAPIController extends AppBaseController
{
    public function __construct(private EventInterface $event_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(EventResource::collection($this->event_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        return $this->successResponse(new EventResource($this->event_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $event): JsonResponse
    {
        return $this->successResponse(new EventResource($this->event_interface->find($event)), APIActions::GET);
    }

    public function update(Request $request, int $event): JsonResponse
    {
        $this->event_interface->find($event);
        $data = $request->validate($this->rules());

        return $this->successResponse(new EventResource($this->event_interface->update($event, $data)), APIActions::UPDATED);
    }

    public function destroy(int $event): JsonResponse
    {
        $this->event_interface->delete($event);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:3000',
            'location' => 'nullable|string|max:255',
            // Times are the church's local clock, so there is no time zone to convert.
            'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i|after:starts_at',
            'is_public' => 'required|boolean',
        ];
    }
}
