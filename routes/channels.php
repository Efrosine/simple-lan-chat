<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('users.{id}', function (User $user, string $id): bool {
    return (string) $user->getKey() === $id;
});

Broadcast::channel('conversations.{conversationId}', function (User $user, string $conversationId): bool {
    return Conversation::query()
        ->whereKey($conversationId)
        ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()))
        ->exists();
});
