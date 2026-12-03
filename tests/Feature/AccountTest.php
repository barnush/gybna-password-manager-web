<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function registerData(): array
    {
        return [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'authHash' => base64_encode(random_bytes(32)),
            'kdfSalt' => base64_encode(random_bytes(16)),
            'kdfIterations' => 3,
            'kdfMemory' => 65536,
            'kdfParallelism' => 4,
            'protectedVaultKey' => base64_encode(random_bytes(48)),
            'protectedVaultKeyIv' => base64_encode(random_bytes(12)),
        ];
    }

    public function testRegisterCreatesAccountAndReturnsToken(): void
    {
        $registerData = $this->registerData();

        $response = $this->postJson('/api/account', $registerData);

        $response->assertStatus(201)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'kdfSalt', 'protectedVaultKey']])
            ->assertJsonPath('user.email', 'test@example.com')
            ->assertJsonMissingPath('user.authHash');

        $user = User::where('email', 'test@example.com')->first();
        $this->assertTrue(Hash::check($registerData['authHash'], $user->auth_hash));
        $this->assertStringStartsWith('$argon2id$', $user->auth_hash);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'event' => 'register']);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function testRegisterRejectsInvalidInput(): void
    {
        $response = $this->postJson('/api/account', ['email' => 'not-an-email']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'authHash', 'kdfSalt']);
    }

    public function testRegisterRejectsTakenEmail(): void
    {
        $this->postJson('/api/account', $this->registerData())->assertStatus(201);

        $response = $this->postJson('/api/account', $this->registerData());

        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }
}
