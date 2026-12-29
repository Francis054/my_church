<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\AnnouncementResource;
use App\Interfaces\AnnouncementInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementAPIController extends AppBaseController
{
    public function __construct(private AnnouncementInterface $announcement_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(AnnouncementResource::collection($this->announcement_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        return $this->successResponse(new AnnouncementResource($this->announcement_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $announcement): JsonResponse
    {
        return $this->successResponse(new AnnouncementResource($this->announcement_interface->find($announcement)), APIActions::GET);
    }

    public function update(Request $request, int $announcement): JsonResponse
    {
        $this->announcement_interface->find($announcement);
        $data = $request->validate($this->rules());

        return $this->successResponse(new AnnouncementResource($this->announcement_interface->update($announcement, $data)), APIActions::UPDATED);
    }

    public function destroy(int $announcement): JsonResponse
    {
        $this->announcement_interface->delete($announcement);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:3000',
            'is_public' => 'required|boolean',
        ];
    }
}
