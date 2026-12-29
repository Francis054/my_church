<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\MemberResource;
use App\Interfaces\MemberInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberAPIController extends AppBaseController
{
    public function __construct(private MemberInterface $member_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(MemberResource::collection($this->member_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        return $this->successResponse(new MemberResource($this->member_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $member): JsonResponse
    {
        return $this->successResponse(new MemberResource($this->member_interface->find($member)), APIActions::GET);
    }

    public function update(Request $request, int $member): JsonResponse
    {
        $this->member_interface->find($member);
        $data = $request->validate($this->rules());

        return $this->successResponse(new MemberResource($this->member_interface->update($member, $data)), APIActions::UPDATED);
    }

    public function destroy(int $member): JsonResponse
    {
        $this->member_interface->delete($member);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(): array
    {
        return [
            'first_name' => 'required|string|min:2|max:45',
            'last_name' => 'required|string|min:2|max:45',
            'middle_name' => 'nullable|string|max:45',
            'phone_number' => 'required|digits:10',
            'email' => 'nullable|email|max:255',
            'home_town' => 'required|string|max:255',
            'place_of_stay' => 'required|string|max:255',
            'parent_status' => 'nullable|boolean',
            'parent_name' => 'nullable|string|max:90',
            'parent_number' => 'nullable|digits:10',
            'marriage_status' => 'nullable|in:single,married,divorced,widowed',
            'spouse_name' => 'nullable|string|max:90',
            'spouse_number' => 'nullable|digits:10',
            'number_of_children' => 'integer|min:0|max:50',
            'position' => 'string|max:60',
        ];
    }
}
