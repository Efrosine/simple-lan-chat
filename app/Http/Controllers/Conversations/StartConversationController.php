<?php

namespace App\Http\Controllers\Conversations;

use App\Events\ConversationCreated;
use App\Events\MessageSent;
use App\Http\Requests\StartConversationRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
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

        $userIds = [$sender->getKey(), $recipient->getKey()];
        sort($userIds, SORT_NUMERIC);

        $pair = [
            'user_low_id' => $userIds[0],
            'user_high_id' => $userIds[1],
        ];

        $conversation = Conversation::query()->where($pair)->first();
        $created = false;

        if (! $conversation) {
            try {
                [$conversation, $message] = DB::transaction(function () use ($pair, $userIds, $sender, $request): array {
                    $conversation = Conversation::create($pair);
                    $conversation->members()->attach($userIds);

                    $message = $conversation->messages()->create([
                        'sender_id' => $sender->getKey(),
                        'body' => $request->validated('body'),
                    ]);

                    return [$conversation, $message];
                });

                $created = true;
            } catch (UniqueConstraintViolationException $exception) {
                // Another request created this pair after the lookup. Query again
                // outside the failed transaction so MySQL's snapshot cannot hide it.
                $conversation = Conversation::query()->where($pair)->first();

                if (! $conversation) {
                    throw $exception;
                }

                $message = $this->storeMessage($conversation, $sender, $request);
            }
        } else {
            $message = $this->storeMessage($conversation, $sender, $request);
        }

        if ($created) {
            $lastMessage = [
                'id' => $message->getKey(),
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'created_at' => $message->created_at?->toISOString(),
            ];

            foreach ([$sender, $recipient] as $member) {
                $otherUser = $member->is($sender) ? $recipient : $sender;

                event(new ConversationCreated(
                    conversationId: $conversation->getKey(),
                    recipientId: $member->getKey(),
                    otherUser: [
                        'id' => $otherUser->getKey(),
                        'name' => $otherUser->name,
                        'phone_number' => $otherUser->phone_number,
                    ],
                    lastMessage: $lastMessage,
                ));
            }
        }

        event(new MessageSent($message));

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

    private function storeMessage(Conversation $conversation, User $sender, StartConversationRequest $request): Message
    {
        return DB::transaction(fn () => $conversation->messages()->create([
            'sender_id' => $sender->getKey(),
            'body' => $request->validated('body'),
        ]));
    }
}
