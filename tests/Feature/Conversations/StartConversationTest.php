<?php

use App\Models\Message;
use App\Models\User;

test('an authenticated user can look up a registered phone number without exposing private fields', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create([
        'name' => 'Recipient',
        'email' => 'private@example.com',
        'phone_number' => '0812345678901234',
    ]);

    $this->actingAs($sender)
        ->getJson(route('users.lookup', ['phone_number' => $recipient->phone_number]))
        ->assertOk()
        ->assertExactJson([
            'user' => [
                'name' => 'Recipient',
                'phone_number' => '0812345678901234',
            ],
        ]);

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('conversation_members', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('lookup rejects the authenticated user phone number', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('users.lookup', ['phone_number' => $user->phone_number]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone_number');
});

test('lookup rejects an unregistered phone number', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('users.lookup', ['phone_number' => '0812345678901234']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone_number');
});

test('lookup validates exactly 16 numeric digits', function (string $phoneNumber) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('users.lookup', ['phone_number' => $phoneNumber]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone_number');
})->with([
    'too short' => '123456789012345',
    'too long' => '12345678901234567',
    'contains letters' => '12345678901234ab',
]);

test('the first message atomically creates one conversation and its two memberships', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create(['phone_number' => '0812345678901234']);

    $this->actingAs($sender)
        ->postJson(route('conversations.start'), [
            'phone_number' => $recipient->phone_number,
            'body' => '  First message  ',
            'sender_id' => $recipient->id,
        ])
        ->assertCreated()
        ->assertJsonPath('message.sender_id', $sender->id)
        ->assertJsonPath('message.body', 'First message')
        ->assertJsonPath('created', true);

    $this->assertDatabaseCount('conversations', 1);
    $this->assertDatabaseCount('conversation_members', 2);
    $this->assertDatabaseCount('messages', 1);
    $this->assertDatabaseHas('messages', [
        'sender_id' => $sender->id,
        'body' => 'First message',
    ]);
});

test('repeated start requests in either direction reuse the direct conversation', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $first = $this->actingAs($sender)->postJson(route('conversations.start'), [
        'phone_number' => $recipient->phone_number,
        'body' => 'First',
    ])->assertCreated();

    $second = $this->actingAs($recipient)->postJson(route('conversations.start'), [
        'phone_number' => $sender->phone_number,
        'body' => 'Reply',
    ])->assertCreated();

    expect($second->json('conversation.id'))->toBe($first->json('conversation.id'));
    $second->assertJsonPath('created', false)
        ->assertJsonPath('message.sender_id', $recipient->id);

    $this->assertDatabaseCount('conversations', 1);
    $this->assertDatabaseCount('conversation_members', 2);
    $this->assertDatabaseCount('messages', 2);
});

test('start conversation rejects self and unknown recipients', function () {
    $sender = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('conversations.start'), [
            'phone_number' => $sender->phone_number,
            'body' => 'Hello',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone_number');

    $this->postJson(route('conversations.start'), [
        'phone_number' => '0812345678901234',
        'body' => 'Hello',
    ])->assertUnprocessable()->assertJsonValidationErrors('phone_number');

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('conversation_members', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('start conversation rejects an empty body after trimming', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('conversations.start'), [
            'phone_number' => $recipient->phone_number,
            'body' => " \t\n ",
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('conversation_members', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('a failed first message rolls back the conversation and memberships', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $this->withoutExceptionHandling();

    Message::creating(function () {
        throw new RuntimeException('Simulated message persistence failure.');
    });

    expect(fn () => $this->actingAs($sender)->postJson(route('conversations.start'), [
        'phone_number' => $recipient->phone_number,
        'body' => 'Hello',
    ]))->toThrow(RuntimeException::class, 'Simulated message persistence failure.');

    $this->assertDatabaseCount('conversations', 0);
    $this->assertDatabaseCount('conversation_members', 0);
    $this->assertDatabaseCount('messages', 0);
});

test('guest users cannot look up numbers or start conversations', function () {
    $this->getJson(route('users.lookup', ['phone_number' => '0812345678901234']))
        ->assertUnauthorized();

    $this->postJson(route('conversations.start'), [
        'phone_number' => '0812345678901234',
        'body' => 'Hello',
    ])->assertUnauthorized();
});
