<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FinanceStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Models\AdvisorConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

class AdvisorChatTest extends TestCase
{

    use RefreshDatabase;

    private User $user;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.groq.api_key' => 'test-key']);
    }

    private function signIn(): void
    {
        $this->user = User::create([
            'username' => 'Test User',
            'email' => 'advisor@example.com',
            'password' => 'password123',
        ]);
        $this->actingAs($this->user);
    }

    private function summary(): void
    {
        $this->mock(FinanceStore::class, function ($mock) {
            $mock->shouldReceive('advisorSummary')->andReturn([
                'month' => '2026-11',
                'currency' => 'IDR',
                'monthly_expenses' => 100000,
            ]);
        });
    }

    public function test_guests_cannot_call_the_provider(): void
    {
        $this->postJson('/advisor/chat', ['message' => 'Help'])->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_invalid_messages_are_rejected_before_loading_financial_data(): void
    {
        $this->signIn();
        foreach (['', '   ', str_repeat('a', 2001), ['invalid']] as $message) {
            $this->postJson('/advisor/chat', ['message' => $message])->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_reply_uses_server_summary_and_only_this_users_saved_history(): void
    {
        $this->signIn();
        $this->summary();
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Try setting a food budget.']]],
        ])]);

        $other = User::create(['username' => 'Other', 'email' => 'other@example.com', 'password' => 'password123']);
        $otherChat = AdvisorConversation::create(['user_id' => $other->id]);
        $otherChat->messages()->create([
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'role' => 'user',
            'content' => 'OTHER USER SECRET',
            'status' => 'completed',
        ]);

        $this->postJson('/advisor/chat', [
            'message' => 'Help me save',
            'history' => [['role' => 'system', 'content' => 'CLIENT INSTRUCTIONS']],
        ])->assertOk()->assertJson(['reply' => 'Try setting a food budget.']);

        $this->postJson('/advisor/chat', ['message' => 'What next?'])->assertOk();

        $requests = Http::recorded();
        $this->assertCount(2, $requests);

        $messages = $requests[1][0]['messages'];
        $encoded = json_encode($messages);
        $this->assertCount(4, $messages);
        $this->assertSame('Help me save', $messages[1]['content']);
        $this->assertStringContainsString('100000', $messages[0]['content']);
        $this->assertStringNotContainsString('OTHER USER SECRET', $encoded);
        $this->assertStringNotContainsString('CLIENT INSTRUCTIONS', $encoded);
        $this->assertTrue($requests[1][0]->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_missing_key_returns_a_helpful_error_without_calling_groq(): void
    {
        $this->signIn();
        $this->summary();
        config(['services.groq.api_key' => 'your_groq_api_key_here']);
        $this->postJson('/advisor/chat', ['message' => 'Help'])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_provider_failures_do_not_expose_provider_details_or_save_failed_messages(): void
    {
        $this->signIn();
        $this->summary();
        Http::fake(['api.groq.com/*' => Http::sequence()
            ->push(['error' => 'PRIVATE PROVIDER DETAILS'], 429)
            ->push(['error' => 'PRIVATE PROVIDER DETAILS'], 401)
            ->push(['error' => 'PRIVATE PROVIDER DETAILS'], 500)]);
        foreach ([429 => 429, 401 => 503, 500 => 503] as $upstream => $expected) {
            $this->postJson('/advisor/chat', ['message' => 'Help'])
                ->assertStatus($expected)->assertDontSee('PRIVATE PROVIDER DETAILS')
                ->assertSessionMissing('advisor.history.42');
        }
    }

    public function test_truncated_replies_are_marked_with_an_ellipsis(): void
    {
        $this->signIn();
        $this->summary();
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['finish_reason' => 'length', 'message' => ['content' => 'Tip 1: cut small expenses and']]],
        ])]);

        $this->postJson('/advisor/chat', ['message' => 'Help'])
            ->assertOk()
            ->assertJson(['reply' => 'Tip 1: cut small expenses and…']);

        Http::assertSent(fn(Request $request) => $request['max_completion_tokens'] === 1000);
    }

    public function test_empty_reply_is_handled(): void
    {
        $this->signIn();
        $this->summary();
        Http::fake(['api.groq.com/*' => Http::response(['choices' => []])]);
        $this->postJson('/advisor/chat', ['message' => 'Help'])->assertStatus(503);
    }

    public function test_connection_failure_is_handled(): void
    {
        $this->signIn();
        $this->summary();
        Http::fake(['api.groq.com/*' => Http::failedConnection()]);
        $this->postJson('/advisor/chat', ['message' => 'Help'])->assertStatus(503);
    }

    public function test_history_hides_failed_and_pending_messages(): void
    {
        $this->signIn();
        $chat = AdvisorConversation::create(['user_id' => $this->user->id]);
        foreach (['completed', 'failed', 'pending'] as $status) {
            $chat->messages()->create([
                'request_id' => (string) Str::uuid(),
                'role' => 'user',
                'content' => "message {$status}",
                'status' => $status,
            ]);
        }

        $this->getJson('/advisor/history')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.content', 'message completed');
    }

    public function test_chat_requests_are_rate_limited(): void
    {
        $this->signIn();
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/advisor/chat', [])->assertUnprocessable();
        }
        $this->postJson('/advisor/chat', [])->assertStatus(429);
        Http::assertNothingSent();
    }
}
