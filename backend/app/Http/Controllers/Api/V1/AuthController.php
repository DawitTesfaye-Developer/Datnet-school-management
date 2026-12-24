<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Requests\Concerns\HasAbilities;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated.'],
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        AuditLogger::log('auth.login', $user);

        return new UserResource($user->load('roles', 'permissions', 'school'));
    }

    public function logout(Request $request)
    {
        AuditLogger::log('auth.logout', $request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return new UserResource($request->user()->load('roles', 'permissions', 'school'));
    }


    /**
     * Token-based login for mobile apps (React Native / Expo).
     * Returns a Sanctum personal access token the app stores and sends as Bearer.
     */
    public function mobileLogin(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated.'],
            ]);
        }

        $deviceName = $request->input('device_name', 'mobile-app');
        $token = $user->createToken($deviceName)->plainTextToken;

        AuditLogger::log('auth.mobile_login', $user, ['device' => $deviceName]);

        return response()->json([
            'data' => [
                'user' => new UserResource($user->load('roles', 'permissions', 'school')),
                'token' => $token,
            ],
        ]);
    }

    public function mobileLogout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

}