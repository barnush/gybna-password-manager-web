<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterPasswordTest extends TestCase
{
    use RefreshDatabase;

    private string $authHash;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authHash = base64_encode(random_bytes(32));
        $this->user = User::factory()->create([
            'auth_hash' => Hash::make($this->authHash),
        ]);
        $this->token = $this->user->createDeviceToken('127.0.0.1', 'web', 'test')->plainTextToken;
    }

    private function changeRequest(string $currentAuthHash): array
    {
        return [
            'currentAuthHash' => $currentAuthHash,
            'newAuthHash' => 'newAuthHashValue',
            'protectedVaultKey' => 'newProtectedVaultKey',
            'protectedVaultKeyIv' => 'newProtectedVaultKeyIv',
        ];
    }

    public function testCorrectCurrentAuthHashChangesThePassword(): void
    {
        $response = $this->withToken($this->token)
            ->putJson('/api/account/master-password', $this->changeRequest($this->authHash));

        $response->assertStatus(200)
            ->assertJsonPath('data.protectedVaultKey', 'newProtectedVaultKey')
            ->assertJsonPath('data.protectedVaultKeyIv', 'newProtectedVaultKeyIv');

        $freshUser = $this->user->fresh();
        $this->assertTrue(Hash::check('newAuthHashValue', $freshUser->auth_hash));
        $this->assertFalse(Hash::check($this->authHash, $freshUser->auth_hash));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->user->id, 'event' => 'master_password_changed']);
    }

    public function testWrongCurrentAuthHashReturns401(): void
    {
        $this->withToken($this->token)
            ->putJson('/api/account/master-password', $this->changeRequest('wrong'))
            ->assertStatus(401)
            ->assertJsonStructure(['message']);

        $this->assertTrue(Hash::check($this->authHash, $this->user->fresh()->auth_hash));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->user->id, 'event' => 'master_password_change_failed']);
    }

    public function testOtherTokensAreRevoked(): void
    {
        $otherToken = $this->user->createDeviceToken('127.0.0.1', 'web', 'other device')->plainTextToken;

        $this->withToken($this->token)
            ->putJson('/api/account/master-password', $this->changeRequest($this->authHash))
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)->getJson('/api/account')->assertStatus(401);
        $this->withToken($this->token)->getJson('/api/account')->assertStatus(200);
    }

    public function testMissingFieldsReturn422(): void
    {
        $this->withToken($this->token)
            ->putJson('/api/account/master-password', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['currentAuthHash', 'newAuthHash', 'protectedVaultKey', 'protectedVaultKeyIv']);
    }

    public function testWithoutTokenReturns401(): void
    {
        $this->putJson('/api/account/master-password', $this->changeRequest($this->authHash))
            ->assertStatus(401);
    }
}
