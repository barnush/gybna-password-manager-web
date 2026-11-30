<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'auth_hash' => Hash::make(base64_encode(random_bytes(32))),
            'kdf_salt' => base64_encode(random_bytes(16)),
            'kdf_iterations' => 3,
            'kdf_memory' => 65536,
            'kdf_parallelism' => 4,
            'protected_vault_key' => base64_encode(random_bytes(48)),
            'protected_vault_key_iv' => base64_encode(random_bytes(12)),
        ];
    }
}
