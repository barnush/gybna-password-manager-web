<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VaultItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VaultItemTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $user->createDeviceToken('127.0.0.1', 'web', 'test')->plainTextToken;
    }

    private function createVaultItemFor(User $user): VaultItem
    {
        return $user->vaultItems()->create([
            'ciphertext' => 'secretCiphertext',
            'iv' => 'randomIv',
            'version' => 1,
        ]);
    }

    public function testIndexReturnsOnlyOwnItems(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $ownItem = $this->createVaultItemFor($userA);
        $this->createVaultItemFor($userB);

        $response = $this->withToken($this->tokenFor($userA))->getJson('/api/vault-items');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownItem->id);
    }

    public function testStoreCreatesItemAndReturns201(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken($this->tokenFor($user))->postJson('/api/vault-items', [
            'ciphertext' => 'newCiphertext',
            'iv' => 'newIv',
            'version' => 1,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.ciphertext', 'newCiphertext')
            ->assertJsonPath('data.iv', 'newIv')
            ->assertJsonStructure(['data' => ['id', 'ciphertext', 'iv', 'version', 'createdAt', 'updatedAt']]);

        $this->assertDatabaseHas('vault_items', ['user_id' => $user->id, 'ciphertext' => 'newCiphertext']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'event' => 'vault_item_created']);
    }

    public function testStoreWithInvalidInputReturns422(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken($this->tokenFor($user))->postJson('/api/vault-items', [
            'iv' => 'newIv',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['ciphertext', 'version']);
    }

    public function testShowReturnsOwnItem(): void
    {
        $user = User::factory()->create();
        $vaultItem = $this->createVaultItemFor($user);

        $this->withToken($this->tokenFor($user))->getJson("/api/vault-items/{$vaultItem->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $vaultItem->id);
    }

    public function testUpdateReplacesItem(): void
    {
        $user = User::factory()->create();
        $vaultItem = $this->createVaultItemFor($user);

        $response = $this->withToken($this->tokenFor($user))->putJson("/api/vault-items/{$vaultItem->id}", [
            'ciphertext' => 'changedCiphertext',
            'iv' => 'changedIv',
            'version' => 1,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.ciphertext', 'changedCiphertext');

        $this->assertDatabaseHas('vault_items', ['id' => $vaultItem->id, 'ciphertext' => 'changedCiphertext']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'event' => 'vault_item_updated']);
    }

    public function testDestroyDeletesItemAndReturns204(): void
    {
        $user = User::factory()->create();
        $vaultItem = $this->createVaultItemFor($user);

        $this->withToken($this->tokenFor($user))->deleteJson("/api/vault-items/{$vaultItem->id}")
            ->assertStatus(204)
            ->assertNoContent();

        $this->assertDatabaseMissing('vault_items', ['id' => $vaultItem->id]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'event' => 'vault_item_deleted']);
    }

    public function testUserCannotReachAnotherUsersItem(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $itemOfB = $this->createVaultItemFor($userB);
        $tokenOfA = $this->tokenFor($userA);

        $this->withToken($tokenOfA)->getJson("/api/vault-items/{$itemOfB->id}")->assertStatus(404);

        $this->withToken($tokenOfA)->putJson("/api/vault-items/{$itemOfB->id}", [
            'ciphertext' => 'hackedCiphertext',
            'iv' => 'hackedIv',
            'version' => 1,
        ])->assertStatus(404);

        $this->withToken($tokenOfA)->deleteJson("/api/vault-items/{$itemOfB->id}")->assertStatus(404);

        $this->assertDatabaseHas('vault_items', ['id' => $itemOfB->id, 'ciphertext' => 'secretCiphertext']);
    }

    public function testRequestsWithoutTokenReturn401(): void
    {
        $this->getJson('/api/vault-items')->assertStatus(401);
        $this->postJson('/api/vault-items', [])->assertStatus(401);
    }
}
