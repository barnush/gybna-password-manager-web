<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentAccountTest extends TestCase
{
    use RefreshDatabase;

    public function testShowReturnsLoggedInUser(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $token = $user->createToken('web')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/account');

        $response->assertStatus(200)
            ->assertJsonPath('data.email', 'me@example.com')
            ->assertJsonMissingPath('data.authHash');
    }

    public function testShowWithoutTokenReturns401(): void
    {
        $this->getJson('/api/account')->assertStatus(401);
    }

    public function testLogoutDeletesOnlyTheCurrentToken(): void
    {
        $user = User::factory()->create();
        $currentToken = $user->createToken('web')->plainTextToken;
        $user->createToken('web');

        $this->withToken($currentToken)->deleteJson('/api/tokens/current')
            ->assertStatus(204)
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->withToken($currentToken)->getJson('/api/account')->assertStatus(401);
    }

    public function testLogoutWithoutTokenReturns401(): void
    {
        $this->deleteJson('/api/tokens/current')->assertStatus(401);
    }
}
