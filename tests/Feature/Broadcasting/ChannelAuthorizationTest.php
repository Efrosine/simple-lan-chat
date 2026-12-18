<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

function registeredBroadcastChannel(string $name): Closure
{
    $callback = Broadcast::getChannels()->get($name);

    expect($callback)->toBeCallable();

    return $callback;
}

test('a user can authorize only their own private user channel', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $authorize = registeredBroadcastChannel('users.{id}');

    expect($authorize($owner, (string) $owner->id))->toBeTrue()
        ->and($authorize($other, (string) $owner->id))->toBeFalse();
});

test('only conversation members can authorize a private conversation channel', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $outsider = User::factory()->create();

    $ids = [$first->id, $second->id];
    sort($ids, SORT_NUMERIC);

    $conversation = Conversation::create([
        'user_low_id' => $ids[0],
        'user_high_id' => $ids[1],
    ]);
    $conversation->members()->attach($ids);

    $authorize = registeredBroadcastChannel('conversations.{conversationId}');

    expect($authorize($first, (string) $conversation->id))->toBeTrue()
        ->and($authorize($second, (string) $conversation->id))->toBeTrue()
        ->and($authorize($outsider, (string) $conversation->id))->toBeFalse()
        ->and($authorize($outsider, '999999'))->toBeFalse();
});
