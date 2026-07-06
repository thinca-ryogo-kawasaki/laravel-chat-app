<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Prism チャットサンプル
Route::get('/chat', [ChatController::class, 'index'])->name('chat');
Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:10,1')->name('chat.send');
Route::get('/api/conversations', [ChatController::class, 'conversations'])->name('conversations');
Route::get('/api/conversations/{conversation}', [ChatController::class, 'show'])->name('conversation.show');
Route::delete('/api/conversations/{conversation}', [ChatController::class, 'destroy'])->name('conversation.destroy');
