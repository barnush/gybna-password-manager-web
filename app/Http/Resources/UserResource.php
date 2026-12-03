<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'kdfSalt' => $this->kdf_salt,
            'kdfIterations' => $this->kdf_iterations,
            'kdfMemory' => $this->kdf_memory,
            'kdfParallelism' => $this->kdf_parallelism,
            'protectedVaultKey' => $this->protected_vault_key,
            'protectedVaultKeyIv' => $this->protected_vault_key_iv,
            'createdAt' => $this->created_at,
        ];
    }
}
