<?php

use App\Models\User;

test('a user can log in with valid credentials', function () {
    $user = User::factory()->create(['email' => 'member@example.com', 'password' => 'password123']);
    $this->post(route('login.store'), ['email' => 'member@example.com', 'password' => 'password123'])->assertRedirect(route('chat'));
    $this->assertAuthenticatedAs($user);
});
test('invalid credentials are rejected', function () {
    User::factory()->create(['email' => 'member@example.com', 'password' => 'password123']);
    $this->from(route('login'))->post(route('login.store'), ['email' => 'member@example.com', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
test('authenticated users can log out and their session is ended', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});
test('guests cannot access the chat page', function () {
    $this->get(route('chat'))->assertRedirect(route('login'));
});
test('authenticated users can access the chat page and see their identity', function () {
    $user = User::factory()->create(['name' => 'Chat Member', 'phone_number' => '0812345678901234']);
    $this->actingAs($user)->get(route('chat'))->assertOk()->assertSee('Chat Member')->assertSee('0812345678901234');
});
