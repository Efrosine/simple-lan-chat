<?php

namespace App\Http\Controllers\Conversations;

use App\Http\Requests\StartConversationRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StartConversationController
{
    public function __invoke(StartConversationRequest $request): JsonResponse
    {
        $sender = $request->user();
        $recipient = User::query()
            ->where('phone_number', $request->validated('phone_number'))
            ->first();

        if (! $recipient) {
            return response()->json([
                'message' => 'Nomor tersebut belum terdaftar.',
                'errors' => ['phone_number' => ['Nomor tersebut belum terdaftar.']],
            ], 422);
        }

        if ($recipient->is($sender)) {
            return response()->json([
                'message' => 'Anda tidak dapat memulai chat dengan nomor sendiri.',
                'errors' => ['phone_number' => ['Anda tidak dapat memulai chat dengan nomor sendiri.']],
            ], 422);
        }

        [$conversation, $message, $created] = DB::transaction(function () use ($sender, $recipient, $request): array {
            $userIds = [$sender->getKey(), $recipient->getKey()];
            sort($userIds, SORT_NUMERIC);

            $conversation = Conversation::firstOrCreate([
                'user_low_id' => $userIds[0],
                'user_high_id' => $userIds[1],
            ]);

            if ($conversation->wasRecentlyCreated) {
                $conversation->members()->attach($userIds);
            }

            $message = $conversation->messages()->create([
                'sender_id' => $sender->getKey(),
                'body' => $request->validated('body'),
            ]);

            return [$conversation, $message, $conversation->wasRecentlyCreated];
        });

        return response()->json([
            'conversation' => ['id' => $conversation->getKey()],
            'message' => [
                'id' => $message->getKey(),
                'conversation_id' => $conversation->getKey(),
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'created_at' => $message->created_at,
            ],
            'created' => $created,
        ], 201);
    }
}
