<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\DuesPaymentResource;
use App\Interfaces\DuesPaymentInterface;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DuesPaymentAPIController extends AppBaseController
{
    public function __construct(private DuesPaymentInterface $dues_payment_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(DuesPaymentResource::collection($this->dues_payment_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $data['user_id'] = $request->user()->id;

        return $this->successResponse(new DuesPaymentResource($this->dues_payment_interface->create($data)), APIActions::CREATED);
    }

    public function show(int $dues_payment): JsonResponse
    {
        return $this->successResponse(new DuesPaymentResource($this->dues_payment_interface->find($dues_payment)), APIActions::GET);
    }

    public function update(Request $request, int $dues_payment): JsonResponse
    {
        $this->dues_payment_interface->find($dues_payment);
        $data = $request->validate($this->amountAndDate());

        return $this->successResponse(new DuesPaymentResource($this->dues_payment_interface->update($dues_payment, $data)), APIActions::UPDATED);
    }

    public function destroy(int $dues_payment): JsonResponse
    {
        $this->dues_payment_interface->delete($dues_payment);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(): array
    {
        $church = Auth::user()->church_id;

        return [
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('church_id', $church)->withoutTrashed()],
            'dues_id' => ['required', 'integer', Rule::exists('dues', 'id')->where('church_id', $church)->withoutTrashed()],
            ...$this->amountAndDate(),
        ];
    }

    private function amountAndDate(): array
    {
        return ['amount_paid' => Money::RULE, 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today'];
    }
}
