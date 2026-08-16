<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            return $this->error('This account is inactive.', status: 403);
        }

        $user->load('project');
        if ($user->role->value === 'client' && $user->project?->status !== 'active') {
            return $this->error('This client account is paused.', status: 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $deviceName = $credentials['device_name'] ?? 'android-app';
        $token = $user->createToken($deviceName, ["role:{$user->role->value}"])->plainTextToken;

        return $this->success([
            'token' => $token,
            'user' => $this->userData($user),
        ], 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->userData($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(message: 'Logout successful');
    }

    /**
     * @return array<string, mixed>
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toISOString(),
        ];
    }
}
