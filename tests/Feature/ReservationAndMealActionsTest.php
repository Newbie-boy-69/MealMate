<?php

use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function actionUser(string $role): User
{
    return User::factory()->create([
        'role' => $role,
        'is_active' => true,
        'provider_authorization_status' => $role === 'provider' ? 'Approved' : null,
    ]);
}

function actionMeal(User $provider, int $stock = 10): Meal
{
    return Meal::create([
        'provider_id' => $provider->id,
        'name' => 'Test meal',
        'category' => 'Lunch',
        'description' => null,
        'price' => 10,
        'stock' => $stock,
        'available' => true,
    ]);
}

function actionReservation(User $customer, User $provider, Meal $meal, string $status = 'Pending', int $quantity = 2): Reservation
{
    return Reservation::create([
        'customer_id' => $customer->id,
        'provider_id' => $provider->id,
        'meal_id' => $meal->id,
        'meal_name' => $meal->name,
        'price' => $meal->price,
        'quantity' => $quantity,
        'student_name' => $customer->name,
        'student_email' => $customer->email,
        'reservation_date' => now()->addDay()->toDateString(),
        'reservation_time' => '12:00',
        'status' => $status,
    ]);
}

test('only the assigned provider or admin can change a reservation status', function () {
    $provider = actionUser('provider');
    $otherProvider = actionUser('provider');
    $customer = actionUser('customer');
    $meal = actionMeal($provider);
    $reservation = actionReservation($customer, $provider, $meal);

    $this->actingAs($otherProvider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Confirmed'])
        ->assertForbidden();
    $this->actingAs($provider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Confirmed'])
        ->assertOk();

    expect($reservation->fresh()->status)->toBe('Confirmed');
});

test('declining and cancelling restore stock once and reject invalid transitions', function () {
    $provider = actionUser('provider');
    $customer = actionUser('customer');
    $meal = actionMeal($provider, 8);
    $reservation = actionReservation($customer, $provider, $meal);
    $meal->decrement('stock', 2);

    $this->actingAs($provider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Declined'])->assertOk();
    $this->actingAs($provider)->patchJson("/reservations/{$reservation->id}/status", ['status' => 'Declined'])->assertUnprocessable();
    expect($meal->fresh()->stock)->toBe(8);

    $another = actionReservation($customer, $provider, $meal);
    $meal->decrement('stock', 2);
    $this->actingAs($customer)->patchJson("/reservations/{$another->id}/cancel")->assertOk();
    $this->actingAs($customer)->patchJson("/reservations/{$another->id}/cancel")->assertUnprocessable();
    expect($meal->fresh()->stock)->toBe(8)
        ->and($another->fresh()->status)->toBe('Cancelled');
});

test('only the reservation owner can cancel and only pending reservations can be cancelled', function () {
    $provider = actionUser('provider');
    $customer = actionUser('customer');
    $otherCustomer = actionUser('customer');
    $meal = actionMeal($provider);
    $reservation = actionReservation($customer, $provider, $meal, 'Confirmed');

    $this->actingAs($otherCustomer)->patchJson("/reservations/{$reservation->id}/cancel")->assertForbidden();
    $this->actingAs($customer)->patchJson("/reservations/{$reservation->id}/cancel")->assertUnprocessable();
});

test('providers can list meals that customers can see in the food menu', function () {
    $provider = actionUser('provider');
    $otherProvider = actionUser('provider');
    $customer = actionUser('customer');
    $existingMeal = actionMeal($otherProvider);
    $outOfStockMeal = actionMeal($otherProvider, 0);
    $outOfStockMeal->update(['available' => false]);

    $response = $this->actingAs($provider)->postJson('/meals', [
        'name' => 'Freshly listed meal',
        'category' => 'Lunch',
        'description' => 'Available for customers',
        'price' => 12.50,
        'stock' => 6,
    ])->assertCreated()
        ->assertJsonPath('meal.name', 'Freshly listed meal')
        ->assertJsonPath('meal.provider_id', $provider->id);

    $newMealId = $response->json('meal.id');

    expect(Meal::find($newMealId))->not->toBeNull()
        ->and(Meal::find($newMealId)->provider_id)->toBe($provider->id);

    $this->actingAs($provider)->getJson('/meals')
        ->assertOk()
        ->assertJsonCount(1, 'meals')
        ->assertJsonPath('meals.0.id', $newMealId);

    $this->actingAs($customer)->getJson('/meals')
        ->assertOk()
        ->assertJsonCount(3, 'meals')
        ->assertJsonFragment(['name' => 'Freshly listed meal'])
        ->assertJsonFragment(['name' => $existingMeal->name])
        ->assertJsonFragment(['id' => $outOfStockMeal->id, 'available' => false, 'stock' => 0]);

    $this->actingAs($customer)->postJson('/meals', [
        'name' => 'Customer listing',
        'category' => 'Lunch',
        'price' => 1,
        'stock' => 1,
    ])->assertForbidden();
});

test('meal deletion is provider owned, blocks active reservations, and preserves historical reservations', function () {
    $provider = actionUser('provider');
    $otherProvider = actionUser('provider');
    $customer = actionUser('customer');
    $meal = actionMeal($provider);
    $activeReservation = actionReservation($customer, $provider, $meal, 'Pending');

    $this->actingAs($otherProvider)->deleteJson("/meals/{$meal->id}")->assertForbidden();
    $this->actingAs($provider)->deleteJson("/meals/{$meal->id}")->assertUnprocessable();

    $activeReservation->update(['status' => 'Completed']);
    $this->actingAs($provider)->deleteJson("/meals/{$meal->id}")->assertOk();

    expect(Meal::find($meal->id))->toBeNull()
        ->and($activeReservation->fresh())->not->toBeNull()
        ->and($activeReservation->fresh()->meal_id)->toBeNull();
});

test('admin deletion cancels all active customer reservations and restores stock without deleting history', function () {
    $admin = actionUser('admin');
    $customer = actionUser('customer');
    $otherCustomer = actionUser('customer');
    $provider = actionUser('provider');
    $meal = actionMeal($provider, 50);

    $pending = actionReservation($customer, $provider, $meal, 'Pending', 2);
    $confirmed = actionReservation($customer, $provider, $meal, 'Confirmed', 3);
    $ready = actionReservation($customer, $provider, $meal, 'Ready', 4);
    $completed = actionReservation($customer, $provider, $meal, 'Completed', 5);
    $declined = actionReservation($customer, $provider, $meal, 'Declined', 6);
    $cancelled = actionReservation($customer, $provider, $meal, 'Cancelled', 7);
    $otherPending = actionReservation($otherCustomer, $provider, $meal, 'Pending', 8);

    $meal->decrement('stock', 22);
    $stockBeforeDeletion = $meal->fresh()->stock;

    $this->actingAs($admin)->deleteJson("/admin/users/{$customer->id}")->assertOk();

    expect(User::find($customer->id))->toBeNull()
        ->and($pending->fresh()->status)->toBe('Cancelled')
        ->and($confirmed->fresh()->status)->toBe('Cancelled')
        ->and($ready->fresh()->status)->toBe('Cancelled')
        ->and($completed->fresh()->status)->toBe('Completed')
        ->and($declined->fresh()->status)->toBe('Declined')
        ->and($cancelled->fresh()->status)->toBe('Cancelled')
        ->and($otherPending->fresh()->status)->toBe('Pending')
        ->and($pending->fresh()->customer_id)->toBeNull()
        ->and($pending->fresh()->student_name)->toBe($customer->name)
        ->and($otherPending->fresh()->customer_id)->toBe($otherCustomer->id)
        ->and($meal->fresh()->stock)->toBe($stockBeforeDeletion + 9);

    $this->actingAs($provider)->getJson('/reservations')
        ->assertOk()
        ->assertJsonFragment([
            'customer_id' => null,
            'customer' => null,
            'student_name' => $customer->name,
            'status' => 'Cancelled',
        ]);
});

test('admin deactivation cancels all active customer reservations exactly once and exposes inactive customer status', function () {
    $admin = actionUser('admin');
    $customer = actionUser('customer');
    $otherCustomer = actionUser('customer');
    $provider = actionUser('provider');
    $meal = actionMeal($provider, 30);

    $pending = actionReservation($customer, $provider, $meal, 'Pending', 2);
    $confirmed = actionReservation($customer, $provider, $meal, 'Confirmed', 3);
    $ready = actionReservation($customer, $provider, $meal, 'Ready', 4);
    $completed = actionReservation($customer, $provider, $meal, 'Completed', 5);
    $declined = actionReservation($customer, $provider, $meal, 'Declined', 6);
    $cancelled = actionReservation($customer, $provider, $meal, 'Cancelled', 7);
    $otherPending = actionReservation($otherCustomer, $provider, $meal, 'Pending', 8);

    $meal->decrement('stock', 22);
    $stockBeforeDeactivation = $meal->fresh()->stock;

    $this->actingAs($admin)->patchJson("/admin/users/{$customer->id}", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('user.is_active', false);

    expect($customer->fresh()->is_active)->toBeFalse()
        ->and($pending->fresh()->status)->toBe('Cancelled')
        ->and($confirmed->fresh()->status)->toBe('Cancelled')
        ->and($ready->fresh()->status)->toBe('Cancelled')
        ->and($completed->fresh()->status)->toBe('Completed')
        ->and($declined->fresh()->status)->toBe('Declined')
        ->and($cancelled->fresh()->status)->toBe('Cancelled')
        ->and($otherPending->fresh()->status)->toBe('Pending')
        ->and($pending->fresh()->customer_id)->toBe($customer->id)
        ->and($meal->fresh()->stock)->toBe($stockBeforeDeactivation + 9);

    $this->actingAs($admin)->patchJson("/admin/users/{$customer->id}", ['is_active' => false])->assertOk();

    expect($meal->fresh()->stock)->toBe($stockBeforeDeactivation + 9);

    $this->actingAs($provider)->getJson('/reservations')
        ->assertOk()
        ->assertJsonFragment([
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'is_active' => false,
        ]);

    $this->actingAs($customer->fresh())->postJson('/reservations', [
        'meal_id' => $meal->id,
        'quantity' => 1,
        'reservation_date' => now()->addDay()->toDateString(),
        'reservation_time' => '12:00',
    ])->assertForbidden();
});
