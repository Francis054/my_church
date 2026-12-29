<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\DuesResource;
use App\Interfaces\DuesInterface;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DuesAPIController extends AppBaseController
{
    public function __construct(private DuesInterface $dues_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(DuesResource::collection($this->dues_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        return $this->successResponse(new DuesResource($this->dues_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $due): JsonResponse
    {
        return $this->successResponse(new DuesResource($this->dues_interface->find($due)), APIActions::GET);
    }

    public function update(Request $request, int $due): JsonResponse
    {
        $this->dues_interface->find($due);
        $data = $request->validate($this->rules($due));

        return $this->successResponse(new DuesResource($this->dues_interface->update($due, $data)), APIActions::UPDATED);
    }

    public function destroy(int $due): JsonResponse
    {
        $this->dues_interface->delete($due);

        return $this->successResponse(null, APIActions::DELETED);
    }

    /** What every member has paid and still owes. */
    public function statement(int $due): JsonResponse
    {
        return $this->successResponse($this->dues_interface->statement($due), APIActions::GET);
    }

    private function rules(?int $id = null): array
    {
        $oncePerYear = Rule::unique('dues')->where('church_id', Auth::user()->church_id)->withoutTrashed()->ignore($id);

        return [
            'amount' => Money::RULE,
            'year' => ['required', 'integer', 'between:2000,2100', $oncePerYear],
        ];
    }
}
