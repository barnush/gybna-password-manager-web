<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KdfSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function testReturnsSettingsOfExistingUser(): void
    {
        $user = User::factory()->create(['email' => 'known@example.com']);

        $response = $this->getJson('/api/kdf-settings?email=known@example.com');

        $response->assertStatus(200)
            ->assertExactJson([
                'kdfSalt' => $user->kdf_salt,
                'kdfIterations' => 3,
                'kdfMemory' => 65536,
                'kdfParallelism' => 4,
            ]);
    }

    public function testUnknownEmailGetsSameFakeSaltEveryTime(): void
    {
        $firstResponse = $this->getJson('/api/kdf-settings?email=nobody@example.com');
        $secondResponse = $this->getJson('/api/kdf-settings?email=nobody@example.com');
        $otherResponse = $this->getJson('/api/kdf-settings?email=someone@example.com');

        $firstResponse->assertStatus(200)
            ->assertJsonStructure(['kdfSalt', 'kdfIterations', 'kdfMemory', 'kdfParallelism']);

        $fakeSalt = $firstResponse->json('kdfSalt');
        $this->assertSame(16, strlen(base64_decode($fakeSalt)));
        $this->assertSame($fakeSalt, $secondResponse->json('kdfSalt'));
        $this->assertNotSame($fakeSalt, $otherResponse->json('kdfSalt'));
    }

    public function testRejectsMissingEmail(): void
    {
        $this->getJson('/api/kdf-settings')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
