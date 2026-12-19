<?php

declare(strict_types=1);

namespace App\Modules\Authentication\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Authentication\Actions\RegisterOrganisationOwner;
use App\Modules\Authentication\Http\Requests\LoginRequest;
use App\Modules\Authentication\Http\Requests\RegisterRequest;
use App\Modules\Authentication\Http\Resources\OrganisationResource;
use App\Modules\Authentication\Http\Resources\UserResource;
use App\Modules\Tenants\Models\Organisation;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

final class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterOrganisationOwner $action): JsonResponse
    {
        $result = $action->handle($request->validated());

        return ApiResponse::created(
            $this->payload($result['user'], $result['organisation'], $result['token']),
            'Registration successful.'
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        // Always run one hash check so timing does not reveal whether the email exists.
        $valid = Hash::check($data['password'], $user?->password ?? Hash::make('not-a-real-password'));

        if ($user === null || ! $valid) {
            return ApiResponse::error('These credentials do not match our records.', 401, [], 'invalid_credentials');
        }

        $organisation = $user->organisation_id ? Organisation::find($user->organisation_id) : null;

        if ($user->organisation_id !== null && ($organisation === null || ! $organisation->isActive())) {
            return ApiResponse::error('Your organisation account is not active.', 403, [], 'organisation_inactive');
        }

        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;

        return ApiResponse::success($this->payload($user, $organisation, $token), 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $organisation = $user->organisation_id ? Organisation::find($user->organisation_id) : null;

        return ApiResponse::success([
            'user' => UserResource::make($user)->resolve(),
            'organisation' => $organisation ? OrganisationResource::make($organisation)->resolve() : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::success(null, 'Logged out.');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return ApiResponse::success(null, 'Logged out of all devices.');
    }

    private function payload(User $user, ?Organisation $organisation, string $token): array
    {
        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user)->resolve(),
            'organisation' => $organisation ? OrganisationResource::make($organisation)->resolve() : null,
        ];
    }
}
