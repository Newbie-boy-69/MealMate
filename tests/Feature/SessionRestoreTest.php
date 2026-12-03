<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated session survives a subsequent request and logout ends it', function () {
    $user = User::factory()->create([
        'role' => 'provider',
        'is_active' => true,
        'provider_authorization_status' => 'Approved',
    ]);

    $this->postJson('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    $this->getJson('/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.role', 'provider');

    $this->postJson('/logout')->assertOk();

    $this->getJson('/me')->assertUnauthorized();
});

test('unauthenticated session check returns unauthorized', function () {
    $this->getJson('/me')->assertUnauthorized();
});
