<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function createLogFor(User $user, string $event): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $user->id,
            'event' => $event,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'testBrowser',
        ]);
    }

    public function testIndexReturnsOnlyOwnLogs(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $ownLog = $this->createLogFor($userA, 'login_success');
        $this->createLogFor($userB, 'login_failed');

        $response = $this->withToken($userA->createToken('web')->plainTextToken)->getJson('/api/activity-logs');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownLog->id)
            ->assertJsonPath('data.0.event', 'login_success')
            ->assertJsonStructure(['data' => [['id', 'event', 'ipAddress', 'userAgent', 'createdAt']]]);
    }

    public function testIndexReturnsTheLast50LogsNewestFirst(): void
    {
        $user = User::factory()->create();
        for ($number = 1; $number <= 55; $number++) {
            $this->createLogFor($user, 'event'.$number);
        }

        $response = $this->withToken($user->createToken('web')->plainTextToken)->getJson('/api/activity-logs');

        $response->assertStatus(200)
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('data.0.event', 'event55')
            ->assertJsonPath('data.49.event', 'event6');
    }

    public function testIndexReturns401WithoutToken(): void
    {
        $this->getJson('/api/activity-logs')->assertStatus(401);
    }
}
