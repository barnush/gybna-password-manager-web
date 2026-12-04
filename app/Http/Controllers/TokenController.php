<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TokenController extends Controller
{
    private const maxFailedAttempts = 5;

    private const lockMinutes = 15;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'authHash' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            ActivityLog::record($request, 'login_failed');

            return response()->json(['message' => 'The email or master password is wrong.'], 401);
        }

        if ($user->locked_until && $user->locked_until->isFuture()) {
            ActivityLog::record($request, 'login_locked', $user);

            return response()->json(['message' => 'Too many failed logins. Try again in 15 minutes.'], 429);
        }

        if (! Hash::check($validated['authHash'], $user->auth_hash)) {
            $user->failed_login_attempts = $user->failed_login_attempts + 1;

            if ($user->failed_login_attempts >= self::maxFailedAttempts) {
                $user->failed_login_attempts = 0;
                $user->locked_until = now()->addMinutes(self::lockMinutes);
            }

            $user->save();

            ActivityLog::record($request, 'login_failed', $user);

            return response()->json(['message' => 'The email or master password is wrong.'], 401);
        }

        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();

        ActivityLog::record($request, 'login', $user);

        $token = $user->createDeviceToken($request->ip() ?? '', 'web', $request->userAgent() ?? '');

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }
}
