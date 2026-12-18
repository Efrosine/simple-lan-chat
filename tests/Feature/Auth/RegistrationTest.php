<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a guest can register with a unique 16 digit phone number', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User', 'email' => 'test@example.com', 'phone_number' => '0812345678901234',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ]);
    $user = User::where('email', 'test@example.com')->first();
    $response->assertRedirect(route('chat'));
    $this->assertAuthenticatedAs($user);
    expect($user)->not->toBeNull();
    expect(Hash::check('password123', $user->password))->toBeTrue();
    expect($user->phone_number)->toBe('0812345678901234');
});
test('registration rejects duplicate email and phone number', function () {
    User::factory()->create(['email' => 'existing@example.com', 'phone_number' => '0812345678901234']);
    $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Another User', 'email' => 'existing@example.com', 'phone_number' => '0812345678901234',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertSessionHasErrors(['email', 'phone_number']);
});
test('registration rejects phone numbers that are not exactly 16 numeric digits', function (string $phoneNumber) {
    $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Test User', 'email' => 'test@example.com', 'phone_number' => $phoneNumber,
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('phone_number');
})->with(['too short' => '123456789012345', 'too long' => '12345678901234567', 'contains letters' => '12345678901234ab']);
test('registration requires password confirmation', function () {
    $this->post(route('register.store'), [
        'name' => 'Test User', 'email' => 'test@example.com', 'phone_number' => '0812345678901234',
        'password' => 'password123', 'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');
});
