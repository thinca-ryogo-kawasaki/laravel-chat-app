<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Throwable;

class ChatController extends Controller
{
    /**
     * チャット画面を表示する。
     */
    public function index(): View
    {
        $conversations = Conversation::latest()->get();
        return view('chat', compact('conversations'));
    }

    /**
     * ユーザーのメッセージを受け取り、LLM の返信を返す。
     */
    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
        ]);

        $message = $request->string('message')->toString();
        $conversationId = $request->integer('conversation_id');

        // 会話を取得または作成
        if ($conversationId) {
            $conversation = Conversation::findOrFail($conversationId);
        } else {
            $conversation = Conversation::create([
                'title' => mb_substr($message, 0, 50),
            ]);
        }

        // ユーザーメッセージを保存
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $message,
        ]);

        $model = config('services.prism.model');
        if (! is_string($model) || $model === '') {
            $model = 'claude-3-5-haiku-latest';
        }

        try {
            $response = Prism::text()
                ->using(Provider::Anthropic, $model)
                ->withSystemPrompt('あなたは親切で丁寧な日本語のアシスタントです。簡潔に回答してください。')
                ->withPrompt($message)
                ->asText();

            $replyText = $response->text;

            // アシスタントの返信を保存
            Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $replyText,
            ]);

            return response()->json([
                'reply' => $replyText,
                'conversation_id' => $conversation->id,
            ]);
        } catch (Throwable $e) {
            // エラー詳細はログ（storage/logs/laravel.log）にのみ記録する
            report($e);

            return response()->json([
                'error' => 'LLM への問い合わせに失敗しました。管理者にご確認ください。',
            ], 500);
        }
    }

    /**
     * 会話一覧を取得する。
     */
    public function conversations(): JsonResponse
    {
        $conversations = Conversation::latest()->get();
        return response()->json($conversations);
    }

    /**
     * 特定の会話のメッセージを取得する。
     */
    public function show(Conversation $conversation): JsonResponse
    {
        $messages = Message::where('conversation_id', $conversation->id)->orderBy('created_at')->get();

        return response()->json([
            'conversation' => $conversation,
            'messages' => $messages,
        ]);
    }

    /**
     * 会話を削除する。
     */
    public function destroy(Conversation $conversation): JsonResponse
    {
        $conversation->delete();
        return response()->json(['message' => 'Conversation deleted.']);
    }
}
