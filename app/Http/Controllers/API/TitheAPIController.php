<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\TitheResource;
use App\Interfaces\TitheInterface;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TitheAPIController extends AppBaseController
{
    public function __construct(private TitheInterface $tithe_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(TitheResource::collection($this->tithe_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $data['user_id'] = $request->user()->id;

        return $this->successResponse(new TitheResource($this->tithe_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $tithe): JsonResponse
    {
        return $this->successResponse(new TitheResource($this->tithe_interface->find($tithe)), APIActions::GET);
    }

    public function update(Request $request, int $tithe): JsonResponse
    {
        $this->tithe_interface->find($tithe);
        $data = $request->validate($this->amountAndDate());

        return $this->successResponse(new TitheResource($this->tithe_interface->update($tithe, $data)), APIActions::UPDATED);
    }

    public function destroy(int $tithe): JsonResponse
    {
        $this->tithe_interface->delete($tithe);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('church_id', Auth::user()->church_id)->withoutTrashed()],
            ...$this->amountAndDate(),
        ];
    }

    /** The member of a saved tithe cannot change, only the amount and date. */
    private function amountAndDate(): array
    {
        return ['amount_paid' => Money::RULE, 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today'];
    }
}
