<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KdfSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            return response()->json([
                'kdfSalt' => $user->kdf_salt,
                'kdfIterations' => $user->kdf_iterations,
                'kdfMemory' => $user->kdf_memory,
                'kdfParallelism' => $user->kdf_parallelism,
            ]);
        }

        return response()->json([
            'kdfSalt' => $this->fakeSalt($validated['email']),
            'kdfIterations' => 3,
            'kdfMemory' => 65536,
            'kdfParallelism' => 4,
        ]);
    }

    private function fakeSalt(string $email): string
    {
        $appKey = base64_decode(Str::after(config('app.key'), 'base64:'));
        $secretSalt = substr($appKey, 0, SODIUM_CRYPTO_PWHASH_SALTBYTES);

        $fakeSaltBytes = sodium_crypto_pwhash(
            16,
            Str::lower($email),
            $secretSalt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13,
        );

        return base64_encode($fakeSaltBytes);
    }
}
