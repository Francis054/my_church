<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\ChurchResource;
use App\Models\Church;
use Illuminate\Http\JsonResponse;

/** What visitors see on a church's website. Nobody is signed in here. */
class PublicSiteAPIController extends AppBaseController
{
    public function show(string $slug): JsonResponse
    {
        $church = Church::where('slug', $slug)->firstOrFail();

        return $this->successResponse(['church' => new ChurchResource($church)], APIActions::GET);
    }
}
