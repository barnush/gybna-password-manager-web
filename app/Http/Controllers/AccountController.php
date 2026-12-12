<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'authHash' => ['required', 'string', 'max:255'],
            'kdfSalt' => ['required', 'string', 'max:255'],
            'kdfIterations' => ['required', 'integer', 'min:1'],
            'kdfMemory' => ['required', 'integer', 'min:1024'],
            'kdfParallelism' => ['required', 'integer', 'min:1'],
            'protectedVaultKey' => ['required', 'string', 'max:255'],
            'protectedVaultKeyIv' => ['required', 'string', 'max:255'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'auth_hash' => Hash::make($validated['authHash']),
            'kdf_salt' => $validated['kdfSalt'],
            'kdf_iterations' => $validated['kdfIterations'],
            'kdf_memory' => $validated['kdfMemory'],
            'kdf_parallelism' => $validated['kdfParallelism'],
            'protected_vault_key' => $validated['protectedVaultKey'],
            'protected_vault_key_iv' => $validated['protectedVaultKeyIv'],
        ]);

        ActivityLog::record($request, 'register', $user);

        $token = $user->createDeviceToken($request->ip() ?? '', 'web', $request->userAgent() ?? '');

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }

    public function destroy(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'authHash' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['authHash'], $user->auth_hash)) {
            ActivityLog::record($request, 'account_delete_failed');

            return response()->json(['message' => 'The master password is wrong.'], 401);
        }

        ActivityLog::record($request, 'account_deleted');

        $user->delete();

        return response()->noContent();
    }
}
