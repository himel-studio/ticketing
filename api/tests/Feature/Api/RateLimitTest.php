<?php

namespace Tests\Feature\Api;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_by_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'unknown@example.com',
                'password' => 'invalid-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'invalid-password',
        ])->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_api_reads_are_rate_limited_per_account(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/auth/me')->assertOk();
        }

        $this->getJson('/api/auth/me')->assertTooManyRequests()->assertHeader('Retry-After');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_api_writes_have_a_stricter_limit_without_blocking_reads(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
        Sanctum::actingAs($agent);

        for ($i = 0; $i < 30; $i++) {
            $this->patchJson("/api/tickets/{$ticket->id}", [
                'title' => 'Rate limit test '.$i,
            ])->assertOk();
        }

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'title' => 'Blocked update',
        ])->assertTooManyRequests()->assertHeader('Retry-After');

        $this->getJson("/api/tickets/{$ticket->id}")->assertOk()
            ->assertJsonPath('data.title', 'Rate limit test 29');

        Sanctum::actingAs(User::factory()->agent()->create());
        $this->patchJson("/api/tickets/{$ticket->id}", [
            'title' => 'Other agent update',
        ])->assertOk();
    }
}
