<?php

use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function actionUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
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

function actionReservation(User $customer, User $provider, Meal $meal, string $status = 'Pending'): Reservation
{
    return Reservation::create([
        'customer_id' => $customer->id,
        'provider_id' => $provider->id,
        'meal_id' => $meal->id,
        'meal_name' => $meal->name,
        'price' => $meal->price,
        'quantity' => 2,
        'student_name' => $customer->name,
        'student_email' => $customer->email,
        'reservation_date' => now()->toDateString(),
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
