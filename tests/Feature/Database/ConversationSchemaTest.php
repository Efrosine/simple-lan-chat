<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('a direct conversation requires an ordered unique user pair', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $lowId = min($first->id, $second->id);
    $highId = max($first->id, $second->id);

    $conversation = Conversation::create([
        'user_low_id' => $lowId,
        'user_high_id' => $highId,
    ]);

    expect($conversation->user_low_id)->toBe($lowId);
    expect($conversation->user_high_id)->toBe($highId);

    expect(fn () => DB::table('conversations')->insert([
        'user_low_id' => $lowId,
        'user_high_id' => $highId,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('conversations')->insert([
        'user_low_id' => $highId,
        'user_high_id' => $lowId,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('conversation and message foreign keys reject missing records', function () {
    expect(fn () => DB::table('conversations')->insert([
        'user_low_id' => 999999,
        'user_high_id' => 1000000,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('messages')->insert([
        'conversation_id' => 999999,
        'sender_id' => 999999,
        'body' => 'orphaned',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('a conversation cannot contain the same member more than once', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $conversation = Conversation::create([
        'user_low_id' => min($first->id, $second->id),
        'user_high_id' => max($first->id, $second->id),
    ]);

    $conversation->members()->attach($first);
    expect(fn () => $conversation->members()->attach($first))->toThrow(QueryException::class);
});

test('conversation and message relationships resolve their related models', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $conversation = Conversation::create([
        'user_low_id' => min($first->id, $second->id),
        'user_high_id' => max($first->id, $second->id),
    ]);
    $conversation->members()->attach([$first->id, $second->id]);

    $message = $conversation->messages()->create([
        'sender_id' => $first->id,
        'body' => 'Hello from the schema test',
    ]);

    expect($conversation->fresh()->members)->toHaveCount(2);
    expect($conversation->fresh()->userLow->id)->toBe($conversation->user_low_id);
    expect($conversation->fresh()->userHigh->id)->toBe($conversation->user_high_id);
    expect($message->fresh()->conversation->id)->toBe($conversation->id);
    expect($message->fresh()->sender->id)->toBe($first->id);
    expect($first->fresh()->conversations->modelKeys())->toContain($conversation->id);
    expect($first->fresh()->sentMessages->modelKeys())->toContain($message->id);
});
