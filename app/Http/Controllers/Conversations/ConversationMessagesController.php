<?php

namespace App\Http\Controllers\Conversations;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationMessagesController
{
    public function __invoke(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless(
            $conversation->members()->whereKey($request->user()->getKey())->exists(),
            404
        );

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(50)
            ->through(fn (Message $message): array => [
                'id' => $message->getKey(),
                'conversation_id' => $message->conversation_id,
                'sender' => [
                    'id' => $message->sender->getKey(),
                    'name' => $message->sender->name,
                ],
                'body' => $message->body,
                'created_at' => $message->created_at,
            ]);

        return response()->json($messages);
    }
}
