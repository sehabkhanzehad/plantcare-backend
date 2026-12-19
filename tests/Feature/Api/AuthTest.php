<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user can register and receives a token', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Maya',
        'email' => 'maya@example.com',
        'password' => 'secret12',
        'password_confirmation' => 'secret12',
    ]);

    $response
        ->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
        ->assertJsonPath('user.email', 'maya@example.com')
        ->assertJsonPath('user.role', 'user');

    $this->assertDatabaseHas('users', ['email' => 'maya@example.com']);
});

test('register rejects duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Other',
        'email' => 'taken@example.com',
        'password' => 'secret12',
        'password_confirmation' => 'secret12',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

test('user can login with valid credentials', function () {
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => Hash::make('secret12'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'login@example.com',
        'password' => 'secret12',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['token', 'user'])
        ->assertJsonPath('user.email', 'login@example.com');
});

test('login rejects invalid password', function () {
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => Hash::make('secret12'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'login@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

test('unauthenticated user cannot fetch profile', function () {
    $this->getJson('/api/auth/user')->assertUnauthorized();
});

test('authenticated user can fetch profile and logout revokes token', function () {
    $user = User::factory()->create([
        'email' => 'session@example.com',
        'password' => Hash::make('secret12'),
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'session@example.com',
        'password' => 'secret12',
    ]);

    $plainText = $login->json('token');

    $this->withToken($plainText)
        ->getJson('/api/auth/user')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);

    $tokenId = $user->tokens()->first()?->id;
    expect($tokenId)->not->toBeNull();

    $this->withToken($plainText)
        ->postJson('/api/auth/logout')
        ->assertOk();

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
});

test('admin email receives admin role in auth payload', function () {
    config(['plantcare.admin_email' => 'admin@plantcare.app']);

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Admin',
        'email' => 'admin@plantcare.app',
        'password' => 'secret12',
        'password_confirmation' => 'secret12',
    ]);

    $response->assertCreated()->assertJsonPath('user.role', 'admin');
});
