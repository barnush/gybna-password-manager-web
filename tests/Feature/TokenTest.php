<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    private string $authHash;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authHash = base64_encode(random_bytes(32));
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'auth_hash' => Hash::make($this->authHash),
        ]);
    }

    public function testLoginWithCorrectAuthHashReturnsToken(): void
    {
        $response = $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'authHash' => $this->authHash,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'protectedVaultKey']])
            ->assertJsonPath('user.email', 'test@example.com');

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->user->id, 'event' => 'login']);
    }

    public function testWrongAuthHashReturns401(): void
    {
        $response = $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'authHash' => 'wrong',
        ]);

        $response->assertStatus(401)->assertJsonStructure(['message']);

        $this->assertSame(1, $this->user->fresh()->failed_login_attempts);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->user->id, 'event' => 'login_failed']);
    }

    public function testUnknownEmailReturns401(): void
    {
        $this->postJson('/api/tokens', [
            'email' => 'nobody@example.com',
            'authHash' => $this->authHash,
        ])->assertStatus(401);

        $this->assertDatabaseHas('activity_logs', ['user_id' => null, 'event' => 'login_failed']);
    }

    public function testFiveFailedLoginsLockTheAccount(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/tokens', [
                'email' => 'test@example.com',
                'authHash' => 'wrong',
            ])->assertStatus(401);
        }

        $this->assertTrue($this->user->fresh()->locked_until->isFuture());

        $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'authHash' => $this->authHash,
        ])->assertStatus(429);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function testLoginWorksAgainAfterLockExpires(): void
    {
        $this->user->locked_until = now()->subMinute();
        $this->user->save();

        $this->postJson('/api/tokens', [
            'email' => 'test@example.com',
            'authHash' => $this->authHash,
        ])->assertStatus(201);

        $this->assertNull($this->user->fresh()->locked_until);
    }

    public function testRejectsInvalidInput(): void
    {
        $this->postJson('/api/tokens', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'authHash']);
    }
}
