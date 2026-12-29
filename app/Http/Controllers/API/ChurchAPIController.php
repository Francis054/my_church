<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\ChurchResource;
use App\Interfaces\ChurchInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in person's own church. New churches are made by registering. */
class ChurchAPIController extends AppBaseController
{
    public function __construct(private ChurchInterface $church_interface) {}

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => 'required|string|min:3|max:120',
            $prefix.'head_pastor' => 'required|string|min:2|max:90',
            $prefix.'phone_number' => 'required|digits:10',
            $prefix.'email' => 'nullable|email|max:255',
            $prefix.'location' => 'required|string|max:255',
            $prefix.'address' => 'required|string|max:255',
            $prefix.'mission_statement' => 'nullable|string|max:250',
        ];
    }

    public function show(Request $request): JsonResponse
    {
        $church = $this->church_interface->find($request->user()->church_id);

        return $this->successResponse(new ChurchResource($church), APIActions::GET);
    }

    public function update(Request $request): JsonResponse
    {
        $church = $this->church_interface->update($request->user()->church_id, $request->validate(self::rules()));

        return $this->successResponse(new ChurchResource($church), APIActions::UPDATED);
    }
}
