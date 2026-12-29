<?php

namespace App\Http\Controllers;

use App\Enum\APIActions;
use Illuminate\Http\JsonResponse;

/**
 * Parent of every API controller. Errors are turned into JSON in bootstrap/app.php.
 */
class AppBaseController extends Controller
{
    protected function successResponse(mixed $data, APIActions $action): JsonResponse
    {
        [$message, $status] = match ($action) {
            APIActions::GET => ['Data retrieved successfully', 200],
            APIActions::CREATED => ['Data created successfully', 201],
            APIActions::UPDATED => ['Data updated successfully', 200],
            APIActions::DELETED => ['Data deleted successfully', 200],
            default => ['', 200],
        };

        return response()->json(['data' => $data, 'message' => $message], $status);
    }

    protected function errorResponse(mixed $data, APIActions $action): JsonResponse
    {
        return response()->json(['error' => $data], $action === APIActions::VALIDATION ? 422 : 500);
    }
}
