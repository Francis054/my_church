<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Enum\Role;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\ChurchResource;
use App\Http\Resources\UserResource;
use App\Interfaces\ChurchInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthAPIController extends AppBaseController
{
    public function __construct(private ChurchInterface $church_interface) {}

    /**
     * Open an account for a new church. The person who does it becomes its admin.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...ChurchAPIController::rules('church.'),
            'first_name' => 'required|string|min:2|max:45',
            'last_name' => 'required|string|min:2|max:45',
            'email' => 'required|email|max:255|unique:users',
            'phone_number' => 'required|digits:10|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $church = $this->church_interface->create($data['church']);
            $user = new User([...$data, 'role' => Role::ADMIN]);
            $user->church()->associate($church)->save();

            return $user;
        });

        return $this->signIn($request, $user, false, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        $user = User::where('email', $credentials['email'])->first();
        // An unknown email is checked against a spare hash, so it takes as long as
        // a wrong password and the timing does not reveal who has an account.
        $hash = $user->password ?? Cache::rememberForever('spare-password-hash', fn () => Hash::make(Str::random(40)));
        if (! Hash::check($credentials['password'], $hash) || ! $user) {
            throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse($this->account($request->user()), APIActions::GET);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is not correct.']);
        }

        // Sessions on other devices end by themselves once the password changes.
        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return $this->successResponse(null, APIActions::UPDATED);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->successResponse(null, APIActions::DELETED);
    }

    /** The website gets a session cookie. Any other client gets a bearer token. */
    private function signIn(Request $request, User $user, bool $remember, int $status = 200): JsonResponse
    {
        $data = $this->account($user);

        if ($request->hasSession()) {
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
        } else {
            $data['access_token'] = $user->createToken('api')->plainTextToken;
            $data['token_type'] = 'bearer';
        }

        return response()->json(['data' => $data, 'message' => 'Signed in'], $status);
    }

    private function account(User $user): array
    {
        return [
            'user' => new UserResource($user),
            'church' => $user->church ? new ChurchResource($user->church) : null,
        ];
    }
}
