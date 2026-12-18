<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Conversations\ConversationIndexController;
use App\Http\Controllers\Conversations\ConversationMessagesController;
use App\Http\Controllers\Conversations\StartConversationController;
use App\Http\Controllers\Conversations\StoreConversationMessageController;
use App\Http\Controllers\Conversations\UserLookupController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('chat') : redirect()->route('login'));
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::middleware('auth')->group(function () {
    Route::get('/chat', fn () => view('chat.index'))->name('chat');
    Route::get('/users/lookup', UserLookupController::class)->name('users.lookup');
    Route::get('/conversations', ConversationIndexController::class)->name('conversations.index');
    Route::get('/conversations/{conversation}/messages', ConversationMessagesController::class)->name('conversations.messages.index');
    Route::post('/conversations/start', StartConversationController::class)->name('conversations.start');
    Route::post('/conversations/{conversation}/messages', StoreConversationMessageController::class)->name('conversations.messages.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
