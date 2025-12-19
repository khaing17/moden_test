<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatSessionStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_state_and_meta_with_valid_payload(): void
    {
        $session = ChatSession::factory()->create([
            'meta' => ['step' => 1],
        ]);

        $payload = [
            'state' => 'collecting_contact',
            'meta' => [
                'step' => 2,
            ],
        ];

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.current_state', 'collecting_contact')
            ->assertJsonPath('data.meta.step', 2);
    }

    public function test_updates_state_without_meta_keeps_existing_meta(): void
    {
        $session = ChatSession::factory()->create([
            'meta' => ['step' => 1, 'source' => 'web'],
        ]);

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'state' => 'collecting_contact',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.meta.step', 1)
            ->assertJsonPath('data.meta.source', 'web');
    }

    public function test_meta_merges_and_overwrites_existing_keys(): void
    {
        $session = ChatSession::factory()->create([
            'meta' => ['step' => 1, 'source' => 'web'],
        ]);

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'state' => 'collecting_contact',
            'meta' => ['step' => 2, 'attempt' => 1],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.meta.step', 2)
            ->assertJsonPath('data.meta.source', 'web')
            ->assertJsonPath('data.meta.attempt', 1);
    }

    public function test_missing_state_returns_validation_error(): void
    {
        $session = ChatSession::factory()->create();

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'meta' => ['step' => 2],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Invalid request payload')
            ->assertJsonValidationErrors(['state']);
    }

    public function test_non_string_state_returns_validation_error(): void
    {
        $session = ChatSession::factory()->create();

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'state' => 123,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Invalid request payload')
            ->assertJsonValidationErrors(['state']);
    }

    public function test_non_array_meta_returns_validation_error(): void
    {
        $session = ChatSession::factory()->create();

        $response = $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'state' => 'collecting_contact',
            'meta' => 'not-an-array',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Invalid request payload')
            ->assertJsonValidationErrors(['meta']);
    }

    public function test_session_not_found_returns_404(): void
    {
        $missingUuid = (string) Str::uuid();

        $response = $this->postJson("/api/chat-sessions/{$missingUuid}/state", [
            'state' => 'collecting_contact',
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Session not found');
    }

    public function test_updated_at_changes_after_update(): void
    {
        $session = ChatSession::factory()->create();
        $oldUpdatedAt = $session->updated_at;

        Carbon::setTestNow($oldUpdatedAt->copy()->addSecond());

        $this->postJson("/api/chat-sessions/{$session->session_uuid}/state", [
            'state' => 'collecting_contact',
        ])->assertStatus(200);

        $session->refresh();
        Carbon::setTestNow();

        $this->assertTrue($session->updated_at->greaterThan($oldUpdatedAt));
    }
}
