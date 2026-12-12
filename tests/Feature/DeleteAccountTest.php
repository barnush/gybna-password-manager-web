<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    private string $authHash;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authHash = base64_encode(random_bytes(32));
        $this->user = $this->createUserWithVaultItem();
        $this->token = $this->user->createDeviceToken('127.0.0.1', 'web', 'test')->plainTextToken;
    }

    private function createUserWithVaultItem(): User
    {
        $user = User::factory()->create(['auth_hash' => Hash::make($this->authHash)]);
        $user->vaultItems()->create(['ciphertext' => 'ciphertext', 'iv' => 'iv', 'version' => 1]);

        return $user;
    }

    public function testCorrectAuthHashDeletesTheAccountWithItemsAndTokens(): void
    {
        $this->user->createDeviceToken('127.0.0.1', 'web', 'other device');

        $this->withToken($this->token)
            ->deleteJson('/api/account', ['authHash' => $this->authHash])
            ->assertStatus(204)
            ->assertNoContent();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('vault_items', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('activity_logs', ['user_id' => null, 'event' => 'account_deleted']);

        $this->app['auth']->forgetGuards();

        $this->withToken($this->token)->getJson('/api/account')->assertStatus(401);
    }

    public function testOtherUsersAreNotDeleted(): void
    {
        $otherUser = $this->createUserWithVaultItem();
        $otherUser->createDeviceToken('127.0.0.1', 'web', 'test');

        $this->withToken($this->token)
            ->deleteJson('/api/account', ['authHash' => $this->authHash])
            ->assertStatus(204);

        $this->assertDatabaseHas('users', ['id' => $otherUser->id]);
        $this->assertDatabaseHas('vault_items', ['user_id' => $otherUser->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $otherUser->id]);
    }

    public function testWrongAuthHashReturns401AndKeepsTheAccount(): void
    {
        $this->withToken($this->token)
            ->deleteJson('/api/account', ['authHash' => 'wrong'])
            ->assertStatus(401)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
        $this->assertDatabaseCount('vault_items', 1);
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->user->id, 'event' => 'account_delete_failed']);
    }

    public function testMissingAuthHashReturns422(): void
    {
        $this->withToken($this->token)
            ->deleteJson('/api/account')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['authHash']);
    }

    public function testWithoutTokenReturns401(): void
    {
        $this->deleteJson('/api/account', ['authHash' => $this->authHash])->assertStatus(401);
    }
}
