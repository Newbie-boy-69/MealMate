<?php

use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function authorizationMeal(User $provider): Meal
{
    return Meal::create([
        'provider_id' => $provider->id,
        'name' => 'Authorization test meal',
        'category' => 'Lunch',
        'description' => null,
        'price' => 10,
        'stock' => 5,
        'available' => true,
    ]);
}

function authorizationReservation(User $customer, User $provider, Meal $meal): Reservation
{
    return Reservation::create([
        'customer_id' => $customer->id,
        'provider_id' => $provider->id,
        'meal_id' => $meal->id,
        'meal_name' => $meal->name,
        'price' => $meal->price,
        'quantity' => 1,
        'student_name' => $customer->name,
        'student_email' => $customer->email,
        'reservation_date' => now()->toDateString(),
        'reservation_time' => '12:00',
        'status' => 'Pending',
    ]);
}

test('provider registration is pending and customer registration remains unchanged', function () {
    $providerResponse = $this->postJson('/register', [
        'name' => 'New Provider',
        'email' => 'new-provider@example.test',
        'password' => 'Password123',
        'role' => 'provider',
        'provider_authorization_status' => 'Approved',
    ])->assertCreated()
        ->assertJsonPath('message', 'Account created successfully! Your Provider account is waiting for Admin authorization.')
        ->assertJsonPath('user.is_active', true)
        ->assertJsonPath('user.provider_authorization_status', 'Pending');

    $provider = User::findOrFail($providerResponse->json('user.id'));
    expect($provider->provider_authorization_status)->toBe('Pending');

    $this->getJson('/me')->assertOk()->assertJsonPath('user.provider_authorization_status', 'Pending');
    $this->getJson('/meals')->assertForbidden();

    $this->postJson('/logout')->assertOk();

    $this->postJson('/register', [
        'name' => 'New Customer',
        'email' => 'new-customer@example.test',
        'password' => 'Password123',
        'role' => 'customer',
        'provider_authorization_status' => 'Approved',
    ])->assertCreated()
        ->assertJsonPath('message', 'Registration successful!')
        ->assertJsonPath('user.provider_authorization_status', null);
});

test('migration backfills only existing providers as approved', function () {
    $provider = User::factory()->create(['role' => 'provider', 'provider_authorization_status' => null]);
    $customer = User::factory()->create(['role' => 'customer', 'provider_authorization_status' => null]);
    $admin = User::factory()->create(['role' => 'admin', 'provider_authorization_status' => null]);

    $migration = require database_path('migrations/2026_12_03_000000_add_provider_authorization_status_to_users_table.php');
    $migration->up();

    expect($provider->fresh()->provider_authorization_status)->toBe('Approved')
        ->and($customer->fresh()->provider_authorization_status)->toBeNull()
        ->and($admin->fresh()->provider_authorization_status)->toBeNull();
});

test('pending and rejected providers are blocked from provider endpoints', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    foreach (['Pending', 'Rejected'] as $status) {
        $provider = User::factory()->create([
            'role' => 'provider',
            'is_active' => true,
            'provider_authorization_status' => $status,
        ]);
        $ownedMeal = authorizationMeal($provider);
        $reservation = authorizationReservation($customer, $provider, $ownedMeal);

        $this->actingAs($provider)->getJson('/meals')->assertForbidden();
        $this->actingAs($provider)->postJson('/meals', [
            'name' => 'Blocked meal', 'category' => 'Lunch', 'price' => 1, 'stock' => 1,
        ])->assertForbidden();
        $this->actingAs($provider)->deleteJson("/meals/{$ownedMeal->id}")->assertForbidden();
        $this->actingAs($provider)->getJson('/reservations')->assertForbidden();
        $this->actingAs($provider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Confirmed'])
            ->assertForbidden();
    }
});

test('approved active providers retain provider functionality while inactive providers are denied', function () {
    $provider = User::factory()->create([
        'role' => 'provider', 'is_active' => true, 'provider_authorization_status' => 'Approved',
    ]);
    $customer = User::factory()->create(['role' => 'customer']);
    $meal = authorizationMeal($provider);
    $reservation = authorizationReservation($customer, $provider, $meal);

    $this->actingAs($provider)->getJson('/meals')->assertOk()->assertJsonCount(1, 'meals');
    $this->actingAs($provider)->getJson('/reservations')->assertOk()->assertJsonCount(1, 'reservations');
    $this->actingAs($provider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Confirmed'])->assertOk();
    $this->actingAs($provider)->postJson('/meals', [
        'name' => 'New approved listing', 'category' => 'Lunch', 'price' => 1, 'stock' => 1,
    ])->assertCreated();

    $provider->update(['is_active' => false]);
    $this->actingAs($provider)->getJson('/meals')->assertForbidden();
    $this->actingAs($provider)->getJson('/reservations')->assertForbidden();
});

test('only admins can approve or reject provider accounts and status is separate from activity', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $provider = User::factory()->create([
        'role' => 'provider', 'is_active' => true, 'provider_authorization_status' => 'Pending',
    ]);
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($provider)->patchJson("/admin/users/{$provider->id}/provider-authorization", [
        'provider_authorization_status' => 'Approved',
    ])->assertForbidden();

    $this->actingAs($admin)->patchJson("/admin/users/{$customer->id}/provider-authorization", [
        'provider_authorization_status' => 'Approved',
    ])->assertUnprocessable();

    $this->actingAs($admin)->patchJson("/admin/users/{$provider->id}/provider-authorization", [
        'provider_authorization_status' => 'Invalid',
    ])->assertUnprocessable();

    $this->actingAs($admin)->patchJson("/admin/users/{$provider->id}/provider-authorization", [
        'provider_authorization_status' => 'Approved',
    ])->assertOk()->assertJsonPath('user.is_active', true);

    $this->actingAs($admin)->getJson('/admin/users')
        ->assertOk()
        ->assertJsonFragment([
            'id' => $provider->id,
            'provider_authorization_status' => 'Approved',
        ]);

    $this->actingAs($admin)->patchJson("/admin/users/{$provider->id}/provider-authorization", [
        'provider_authorization_status' => 'Rejected',
    ])->assertOk()->assertJsonPath('user.provider_authorization_status', 'Rejected');

    $provider->update(['is_active' => false]);
    $this->actingAs($admin)->patchJson("/admin/users/{$provider->id}", ['is_active' => true])->assertOk();
    expect($provider->fresh()->provider_authorization_status)->toBe('Rejected');
});

test('provider login and existing sessions use current authorization status', function () {
    $provider = User::factory()->create([
        'role' => 'provider', 'is_active' => true, 'provider_authorization_status' => 'Pending',
    ]);

    $this->postJson('/login', ['email' => $provider->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.provider_authorization_status', 'Pending');
    $this->getJson('/me')->assertOk()->assertJsonPath('user.provider_authorization_status', 'Pending');
    $this->getJson('/meals')->assertForbidden();

    $provider->update(['provider_authorization_status' => 'Approved']);
    $this->getJson('/meals')->assertOk();

    $provider->update(['provider_authorization_status' => 'Rejected']);
    $this->getJson('/meals')->assertForbidden();
});

test('customers and admins retain shared meal and reservation access', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $provider = User::factory()->create([
        'role' => 'provider', 'is_active' => true, 'provider_authorization_status' => 'Approved',
    ]);
    $admin = User::factory()->create(['role' => 'admin']);
    authorizationMeal($provider);

    $this->actingAs($customer)->getJson('/meals')->assertOk()->assertJsonCount(1, 'meals');
    $this->actingAs($customer)->getJson('/reservations')->assertOk();
    $this->actingAs($admin)->getJson('/meals')->assertOk()->assertJsonCount(1, 'meals');
    $this->actingAs($admin)->getJson('/reservations')->assertOk();
});
