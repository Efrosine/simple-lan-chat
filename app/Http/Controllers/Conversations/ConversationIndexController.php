<?php

namespace App\Http\Controllers\Conversations;

use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationIndexController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()))
            ->with([
                'members' => fn ($query) => $query
                    ->where('users.id', '!=', $user->getKey())
                    ->select(['users.id', 'users.name', 'users.phone_number']),
                'latestMessage:id,conversation_id,body,created_at',
            ])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $conversations->map(function (Conversation $conversation): array {
                $otherUser = $conversation->members->first();
                $lastMessage = $conversation->latestMessage;

                return [
                    'id' => $conversation->getKey(),
                    'other_user' => [
                        'id' => $otherUser->getKey(),
                        'name' => $otherUser->name,
                        'phone_number' => $otherUser->phone_number,
                    ],
                    'last_message' => [
                        'id' => $lastMessage->getKey(),
                        'body' => $lastMessage->body,
                        'created_at' => $lastMessage->created_at,
                    ],
                ];
            }),
        ]);
    }
}
