<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Enum\Role;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\UserResource;
use App\Interfaces\UserInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The church's staff accounts. Only an admin reaches these. */
class UserAPIController extends AppBaseController
{
    public function __construct(private UserInterface $user_interface) {}

    public function index(): JsonResponse
    {
        return $this->successResponse(UserResource::collection($this->user_interface->all()), APIActions::GET);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->user_interface->create($request->validate($this->rules()));

        return $this->successResponse(new UserResource($user), APIActions::CREATED);
    }

    public function show(int $user): JsonResponse
    {
        return $this->successResponse(new UserResource($this->user_interface->find($user)), APIActions::GET);
    }

    public function update(Request $request, int $user): JsonResponse
    {
        $this->user_interface->find($user);
        $data = $request->validate($this->rules($user));

        // Otherwise an admin could lock the whole church out of its settings.
        abort_if($user === $request->user()->id && $data['role'] !== Role::ADMIN->value, 409, 'You cannot remove your own admin role.');

        return $this->successResponse(new UserResource($this->user_interface->update($user, $data)), APIActions::UPDATED);
    }

    public function destroy(Request $request, int $user): JsonResponse
    {
        abort_if($user === $request->user()->id, 409, 'You cannot delete your own account.');
        $this->user_interface->delete($user);

        return $this->successResponse(null, APIActions::DELETED);
    }

    private function rules(?int $id = null): array
    {
        return [
            'first_name' => 'required|string|min:2|max:45',
            'last_name' => 'required|string|min:2|max:45',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'phone_number' => ['required', 'digits:10', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::enum(Role::class)],
            // Staff change their own password; an admin only sets the first one.
            ...($id ? [] : ['password' => ['required', Password::defaults()]]),
        ];
    }
}
