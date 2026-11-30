<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;

#[Fillable([
    'name',
    'email',
    'auth_hash',
    'kdf_salt',
    'kdf_iterations',
    'kdf_memory',
    'kdf_parallelism',
    'protected_vault_key',
    'protected_vault_key_iv',
])]
#[Hidden(['auth_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $user->tokens()->delete();
        });
    }

    public function vaultItems(): HasMany
    {
        return $this->hasMany(VaultItem::class);
    }

    public function createDeviceToken(string $ipAddress, string $deviceType, string $userAgent): NewAccessToken
    {
        $plainTextToken = $this->generateTokenString();

        $token = $this->tokens()->forceCreate([
            'name' => $deviceType,
            'token' => hash('sha256', $plainTextToken),
            'abilities' => ['*'],
            'ip_address' => $ipAddress,
            'device_type' => $deviceType,
            'user_agent' => $userAgent,
        ]);

        return new NewAccessToken($token, $token->getKey().'|'.$plainTextToken);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kdf_iterations' => 'integer',
            'kdf_memory' => 'integer',
            'kdf_parallelism' => 'integer',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
        ];
    }
}
