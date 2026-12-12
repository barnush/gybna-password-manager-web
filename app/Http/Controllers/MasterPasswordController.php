<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MasterPasswordController extends Controller
{
    public function update(Request $request): UserResource|JsonResponse
    {
        $validated = $request->validate([
            'currentAuthHash' => ['required', 'string', 'max:255'],
            'newAuthHash' => ['required', 'string', 'max:255'],
            'protectedVaultKey' => ['required', 'string', 'max:255'],
            'protectedVaultKeyIv' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['currentAuthHash'], $user->auth_hash)) {
            ActivityLog::record($request, 'master_password_change_failed');

            return response()->json(['message' => 'The current master password is wrong.'], 401);
        }

        $user->auth_hash = Hash::make($validated['newAuthHash']);
        $user->protected_vault_key = $validated['protectedVaultKey'];
        $user->protected_vault_key_iv = $validated['protectedVaultKeyIv'];
        $user->save();

        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        ActivityLog::record($request, 'master_password_changed');

        return new UserResource($user);
    }
}
