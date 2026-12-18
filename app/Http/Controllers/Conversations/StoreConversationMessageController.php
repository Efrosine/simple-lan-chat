<?php

namespace App\Http\Controllers\Conversations;

use App\Events\MessageSent;
use App\Http\Requests\StoreConversationMessageRequest;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StoreConversationMessageController
{
    public function __invoke(StoreConversationMessageRequest $request, Conversation $conversation): JsonResponse
    {
        abort_unless(
            $conversation->members()->whereKey($request->user()->getKey())->exists(),
            404
        );

        $message = DB::transaction(fn () => $conversation->messages()->create([
            'sender_id' => $request->user()->getKey(),
            'body' => $request->validated('body'),
        ]));

        event(new MessageSent($message));

        return response()->json([
            'id' => $message->getKey(),
            'conversation_id' => $message->conversation_id,
            'sender_id' => $message->sender_id,
            'body' => $message->body,
            'created_at' => $message->created_at,
        ], 201);
    }
}
