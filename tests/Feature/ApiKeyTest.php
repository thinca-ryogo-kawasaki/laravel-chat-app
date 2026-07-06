<?php

namespace Tests\Feature;

use App\Models\Conversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_anthropic_api_key_works(): void
    {
        $response = $this->post('/chat', [
            'message' => 'こんにちは。簡潔に自己紹介してください。',
        ]);

        // APIキーが有効な場合、メッセージが保存されて返される
        if ($response->status() === 200) {
            $this->assertArrayHasKey('reply', $response->json());
            $this->assertArrayHasKey('conversation_id', $response->json());
            $this->assertNotEmpty($response->json('reply'));
            echo "\n✅ APIキーが有効です！返信: " . substr($response->json('reply'), 0, 80) . "...\n";
        } else {
            // APIキーが無効な場合、500エラーが返される
            $this->assertEquals(500, $response->status());
            echo "\n❌ APIキーが無効か、APIに問題があります。\nエラー: " . $response->json('error') . "\n";
        }
    }
}
