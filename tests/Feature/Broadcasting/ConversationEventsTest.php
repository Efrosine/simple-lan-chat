<?php

use App\Events\ConversationCreated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

function createConversationForBroadcastTest(User $first, User $second): Conversation
{
    $ids = [$first->getKey(), $second->getKey()];
    sort($ids, SORT_NUMERIC);

    $conversation = Conversation::create([
        'user_low_id' => $ids[0],
        'user_high_id' => $ids[1],
    ]);

    $conversation->members()->attach($ids);

    return $conversation;
}

test('first message broadcasts conversation to both members and message to its private channel after commit', function () {
    Broadcast::fake([ConversationCreated::class, MessageSent::class]);

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $transactionLevel = DB::transactionLevel();

    $response = $this->actingAs($sender)
        ->postJson(route('conversations.start'), [
            'phone_number' => $recipient->phone_number,
            'body' => 'First message',
        ])
        ->assertCreated();

    $conversationId = $response->json('conversation.id');
    $messageId = $response->json('message.id');

    Broadcast::assertBroadcasted(ConversationCreated::class, 2);

    Broadcast::assertBroadcasted(ConversationCreated::class, function (ConversationCreated $event) use ($sender, $recipient, $conversationId, $transactionLevel): bool {
        return $event->conversationId === $conversationId
            && $event->recipientId === $sender->id
            && $event->otherUser === [
                'id' => $recipient->id,
                'name' => $recipient->name,
                'phone_number' => $recipient->phone_number,
            ]
            && $event->broadcastOn()[0] instanceof PrivateChannel
            && $event->broadcastOn()[0]->name === 'private-users.'.$sender->id
            && $event->broadcastWith()['last_message']['body'] === 'First message'
            && DB::transactionLevel() === $transactionLevel;
    });

    Broadcast::assertBroadcasted(ConversationCreated::class, function (ConversationCreated $event) use ($sender, $recipient, $conversationId): bool {
        return $event->conversationId === $conversationId
            && $event->recipientId === $recipient->id
            && $event->otherUser['id'] === $sender->id
            && $event->broadcastOn()[0]->name === 'private-users.'.$recipient->id;
    });

    Broadcast::assertBroadcasted(MessageSent::class, function (MessageSent $event) use ($messageId, $conversationId, $sender, $transactionLevel): bool {
        $payload = $event->broadcastWith();

        return $payload === [
            'id' => $messageId,
            'conversation_id' => $conversationId,
            'sender_id' => $sender->id,
            'sender_name' => $sender->name,
            'body' => 'First message',
            'created_at' => $event->message->created_at->toISOString(),
        ]
            && $event->broadcastOn()[0] instanceof PrivateChannel
            && $event->broadcastOn()[0]->name === 'private-conversations.'.$conversationId
            && DB::transactionLevel() === $transactionLevel;
    });

    expect($response->json('created'))->toBeTrue();
});

test('sending another message to an existing conversation broadcasts only MessageSent', function () {
    Broadcast::fake([ConversationCreated::class, MessageSent::class]);

    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = createConversationForBroadcastTest($sender, $recipient);
    $transactionLevel = DB::transactionLevel();

    $this->actingAs($sender)
        ->postJson(route('conversations.messages.store', $conversation), [
            'body' => 'Follow-up',
        ])
        ->assertCreated();

    Broadcast::assertNotBroadcasted(ConversationCreated::class);
    Broadcast::assertBroadcasted(MessageSent::class, function (MessageSent $event) use ($conversation, $sender, $transactionLevel): bool {
        return $event->message->conversation_id === $conversation->id
            && $event->message->sender_id === $sender->id
            && $event->broadcastOn()[0]->name === 'private-conversations.'.$conversation->id
            && $event->broadcastWith()['body'] === 'Follow-up'
            && DB::transactionLevel() === $transactionLevel;
    });
});

test('a failed first-message transaction does not dispatch realtime events', function () {
    Broadcast::fake([ConversationCreated::class, MessageSent::class]);
    $this->withoutExceptionHandling();

    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    Message::creating(function () {
        throw new RuntimeException('Simulated message persistence failure.');
    });

    expect(fn () => $this->actingAs($sender)->postJson(route('conversations.start'), [
        'phone_number' => $recipient->phone_number,
        'body' => 'Must roll back',
    ]))->toThrow(RuntimeException::class, 'Simulated message persistence failure.');

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('conversation_members', 0);
    $this->assertDatabaseCount('messages', 0);

    Broadcast::assertNotBroadcasted(ConversationCreated::class);
    Broadcast::assertNotBroadcasted(MessageSent::class);
});
