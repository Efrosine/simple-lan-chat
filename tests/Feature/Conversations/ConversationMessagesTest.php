<?php

use App\Models\Conversation;
use App\Models\User;

function createTestConversationBetweenUsers(User $first, User $second): Conversation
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

test('an authenticated user receives only their conversations ordered by latest message with preview', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $outsider = User::factory()->create();
    $olderConversation = createTestConversationBetweenUsers($user, $other);
    $newerConversation = createTestConversationBetweenUsers($user, $outsider);
    $unrelatedConversation = createTestConversationBetweenUsers(
        User::factory()->create(),
        User::factory()->create()
    );

    $olderConversation->messages()->create([
        'sender_id' => $other->id,
        'body' => 'Older preview',
        'created_at' => now()->subMinute(),
    ]);
    $newerConversation->messages()->create([
        'sender_id' => $user->id,
        'body' => 'Newest preview',
        'created_at' => now(),
    ]);
    $unrelatedConversation->messages()->create([
        'sender_id' => $unrelatedConversation->userLow->id,
        'body' => 'Private conversation',
    ]);

    $this->actingAs($user)
        ->getJson(route('conversations.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newerConversation->id)
        ->assertJsonPath('data.0.other_user.id', $outsider->id)
        ->assertJsonPath('data.0.other_user.phone_number', $outsider->phone_number)
        ->assertJsonPath('data.0.last_message.body', 'Newest preview')
        ->assertJsonPath('data.1.id', $olderConversation->id)
        ->assertJsonPath('data.1.last_message.body', 'Older preview');
});

test('guest users cannot list conversations', function () {
    $this->getJson(route('conversations.index'))->assertUnauthorized();
});

test('a member can fetch message history oldest first with sender metadata', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($sender, $recipient);

    $later = $conversation->messages()->create([
        'sender_id' => $recipient->id,
        'body' => 'Second',
    ]);
    $later->forceFill(['created_at' => now()])->save();

    $earlier = $conversation->messages()->create([
        'sender_id' => $sender->id,
        'body' => 'First',
    ]);
    $earlier->forceFill(['created_at' => now()->subMinute()])->save();

    $this->actingAs($sender)
        ->getJson(route('conversations.messages.index', $conversation))
        ->assertOk()
        ->assertJsonPath('data.0.id', $earlier->id)
        ->assertJsonPath('data.0.body', 'First')
        ->assertJsonPath('data.0.sender.name', $sender->name)
        ->assertJsonPath('data.1.id', $later->id)
        ->assertJsonPath('data.1.body', 'Second');
});

test('message history is paginated in pages of fifty', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($sender, $recipient);

    foreach (range(1, 51) as $number) {
        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => "Message {$number}",
            'created_at' => now()->addSeconds($number),
        ]);
    }

    $this->actingAs($sender)
        ->getJson(route('conversations.messages.index', $conversation))
        ->assertOk()
        ->assertJsonCount(50, 'data')
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 2);

    $this->getJson(route('conversations.messages.index', [$conversation, 'page' => 2]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.body', 'Message 51');
});

test('a non-member cannot fetch message history', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $outsider = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($first, $second);
    $conversation->messages()->create([
        'sender_id' => $first->id,
        'body' => 'Private',
    ]);

    $this->actingAs($outsider)
        ->getJson(route('conversations.messages.index', $conversation))
        ->assertNotFound();
});

test('a member can send a message and sender always comes from the session', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($sender, $recipient);

    $this->actingAs($sender)
        ->postJson(route('conversations.messages.store', $conversation), [
            'body' => '  Next message  ',
            'sender_id' => $recipient->id,
        ])
        ->assertCreated()
        ->assertJsonPath('sender_id', $sender->id)
        ->assertJsonPath('body', 'Next message')
        ->assertJsonPath('conversation_id', $conversation->id);

    $this->assertDatabaseCount('messages', 1);
    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'sender_id' => $sender->id,
        'body' => 'Next message',
    ]);
});

test('a non-member cannot send a message to a conversation', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $outsider = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($first, $second);

    $this->actingAs($outsider)
        ->postJson(route('conversations.messages.store', $conversation), ['body' => 'Intrusion'])
        ->assertNotFound();

    $this->assertDatabaseCount('messages', 0);
});

test('an empty message after trimming is rejected without persistence', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($sender, $recipient);

    $this->actingAs($sender)
        ->postJson(route('conversations.messages.store', $conversation), ['body' => " \t\n "])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('messages', 0);
});

test('guest users cannot fetch history or send messages', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $conversation = createTestConversationBetweenUsers($first, $second);

    $this->getJson(route('conversations.messages.index', $conversation))->assertUnauthorized();
    $this->postJson(route('conversations.messages.store', $conversation), ['body' => 'Hello'])
        ->assertUnauthorized();
});
