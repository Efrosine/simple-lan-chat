<?php

use App\Models\User;

test('an authenticated user can open the chat interface', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('chat'))
        ->assertOk()
        ->assertSee('Messages')
        ->assertSee('Start a conversation')
        ->assertSee($user->name);
});

test('guests are redirected to login before opening the chat interface', function () {
    $this->get(route('chat'))
        ->assertRedirect(route('login'));
});
