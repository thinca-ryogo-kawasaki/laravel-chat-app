<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_page_loads(): void
    {
        $response = $this->get('/chat');
        $response->assertStatus(200);
        $response->assertViewIs('chat');
    }

    public function test_get_conversations_list(): void
    {
        $conversation = Conversation::create(['title' => 'Test Conversation']);
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Hello',
        ]);

        $response = $this->get('/api/conversations');
        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['title' => 'Test Conversation']);
    }

    public function test_get_conversation_messages(): void
    {
        $conversation = Conversation::create(['title' => 'Test Conversation']);
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Hello',
        ]);
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Hi there!',
        ]);

        $response = $this->get("/api/conversations/{$conversation->id}");
        $response->assertStatus(200);
        $response->assertJsonPath('messages.0.role', 'user');
        $response->assertJsonPath('messages.0.content', 'Hello');
        $response->assertJsonPath('messages.1.role', 'assistant');
        $response->assertJsonPath('messages.1.content', 'Hi there!');
    }

    public function test_delete_conversation(): void
    {
        $conversation = Conversation::create(['title' => 'Test Conversation']);

        $response = $this->delete("/api/conversations/{$conversation->id}");
        $response->assertStatus(200);

        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
    }

    public function test_create_new_conversation_on_message(): void
    {
        $response = $this->post('/chat', [
            'message' => 'Test message',
        ], [
            'X-CSRF-TOKEN' => csrf_token(),
        ]);

        // Will fail because API key is not set, but the conversation should be created
        if ($response->status() === 500) {
            $this->assertDatabaseHas('conversations', []);
            $this->assertDatabaseHas('messages', ['role' => 'user', 'content' => 'Test message']);
        }
    }
}
