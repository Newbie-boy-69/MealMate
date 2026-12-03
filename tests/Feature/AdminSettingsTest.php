<?php

use App\Http\Controllers\AdminSettingsController;
use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use App\Support\SystemSettings;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function settingsTestUser(string $role): User
{
    return User::factory()->create([
        'role' => $role,
        'is_active' => true,
        'provider_authorization_status' => $role === 'provider' ? 'Approved' : null,
    ]);
}

function settingsTestMeal(User $provider, int $stock = 10): Meal
{
    return Meal::create([
        'provider_id' => $provider->id,
        'name' => 'Settings test meal',
        'category' => 'Lunch',
        'description' => null,
        'price' => 10,
        'stock' => $stock,
        'available' => true,
    ]);
}

function settingsTestReservation(User $customer, User $provider, Meal $meal, string $status = 'Pending', string $date = '2030-06-15', string $time = '12:00'): Reservation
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
        'reservation_date' => $date,
        'reservation_time' => $time,
        'status' => $status,
    ]);
}

test('MySQL backup table discovery is scoped to the connected database', function () {
    $schema = Mockery::mock(SchemaBuilder::class);
    $schema->shouldReceive('getTableListing')->once()->with('mealmate_db', false)
        ->andReturn(['meals', 'migrations', 'users']);

    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->andReturn('mysql');
    $connection->shouldReceive('getDatabaseName')->andReturn('mealmate_db');
    $connection->shouldReceive('getSchemaBuilder')->once()->andReturn($schema);
    DB::shouldReceive('connection')->once()->andReturn($connection);

    $method = new ReflectionMethod(AdminSettingsController::class, 'backupTables');
    $method->setAccessible(true);

    expect($method->invoke(new AdminSettingsController()))->toBe(['meals', 'users']);
});

test('Admin settings are protected and category preferences persist', function () {
    $admin = settingsTestUser('admin');
    $customer = settingsTestUser('customer');

    $this->actingAs($customer)->getJson('/admin/settings')->assertForbidden();

    $this->actingAs($admin)->getJson('/admin/settings')
        ->assertOk()
        ->assertJsonPath('settings.system_name', 'MealMate')
        ->assertJsonPath('database.status', 'connected');

    $this->actingAs($admin)->putJson('/admin/settings', [
        'category' => 'general',
        'system_name' => 'MealMate Campus',
        'system_description' => 'Campus meal reservations.',
        'application_timezone' => 'Asia/Manila',
        'support_email' => 'help@example.test',
        'system_logo_url' => '',
    ])->assertOk()->assertJsonPath('settings.system_name', 'MealMate Campus');

    $this->actingAs($admin)->putJson('/admin/settings', [
        'category' => 'notifications',
        'notify_provider_applications' => false,
        'notify_new_reservations' => true,
        'notify_reservation_cancellations' => false,
        'notify_account_deactivation' => true,
    ])->assertOk()->assertJsonPath('settings.notify_provider_applications', false);

    expect(SystemSettings::get('support_email'))->toBe('help@example.test')
        ->and(SystemSettings::get('notify_reservation_cancellations'))->toBeFalse();
});

test('reservation settings constrain bookings and provider status transitions', function () {
    $admin = settingsTestUser('admin');
    $customer = settingsTestUser('customer');
    $provider = settingsTestUser('provider');
    $meal = settingsTestMeal($provider, 10);
    $maxDate = now('Asia/Manila')->addDays(2)->toDateString();

    $this->actingAs($admin)->putJson('/admin/settings', [
        'category' => 'reservations',
        'max_advance_booking_days' => 2,
        'cancellation_rule' => 'pending_confirmed',
        'cancellation_cutoff_hours' => 0,
        'reservation_start_time' => '08:00',
        'reservation_end_time' => '10:00',
        'min_reservation_quantity' => 2,
        'max_reservation_quantity' => 3,
        'reservation_workflow' => 'confirmation_only',
    ])->assertOk();

    $this->actingAs($customer)->postJson('/reservations', [
        'meal_id' => $meal->id, 'quantity' => 1, 'reservation_date' => $maxDate, 'reservation_time' => '08:00',
    ])->assertUnprocessable();
    $this->actingAs($customer)->postJson('/reservations', [
        'meal_id' => $meal->id, 'quantity' => 2, 'reservation_date' => $maxDate, 'reservation_time' => '07:00',
    ])->assertUnprocessable();
    $this->actingAs($customer)->postJson('/reservations', [
        'meal_id' => $meal->id, 'quantity' => 2, 'reservation_date' => now('Asia/Manila')->addDays(3)->toDateString(), 'reservation_time' => '08:00',
    ])->assertUnprocessable();

    $created = $this->actingAs($customer)->postJson('/reservations', [
        'meal_id' => $meal->id, 'quantity' => 2, 'reservation_date' => now('Asia/Manila')->addDay()->toDateString(), 'reservation_time' => '08:00',
    ])->assertCreated()->json('reservation');

    $this->actingAs($provider)->patchJson("/reservations/{$created['id']}/status", ['status' => 'Confirmed'])->assertOk();
    $this->actingAs($provider)->patchJson("/reservations/{$created['id']}/status", ['status' => 'Ready'])->assertUnprocessable();

    $this->actingAs($customer)->patchJson("/reservations/{$created['id']}/cancel")->assertOk();
    expect(Reservation::find($created['id'])->status)->toBe('Cancelled')
        ->and($meal->fresh()->stock)->toBe(10);
});

test('password policy is enforced and Admin password changes require the current password', function () {
    $admin = settingsTestUser('admin');

    $this->actingAs($admin)->putJson('/admin/settings', [
        'category' => 'security',
        'session_timeout_minutes' => 10,
        'password_min_length' => 12,
        'password_require_mixed_case' => true,
        'password_require_numbers' => true,
        'password_require_symbols' => false,
    ])->assertOk();

    $this->actingAs($admin)->postJson('/admin/settings/password', [
        'current_password' => 'incorrect',
        'password' => 'StrongPassword123',
        'password_confirmation' => 'StrongPassword123',
    ])->assertUnprocessable();

    $this->actingAs($admin)->postJson('/admin/settings/password', [
        'current_password' => 'password',
        'password' => 'StrongPassword123',
        'password_confirmation' => 'StrongPassword123',
    ])->assertOk();

    expect(Hash::check('StrongPassword123', $admin->fresh()->password))->toBeTrue();

    $this->withSession(['_mealmate_last_activity' => now()->subMinutes(11)->timestamp])
        ->actingAs($admin->fresh())->getJson('/admin/settings')->assertUnauthorized();
});

test('Admin database backups contain data privately and restore only after explicit confirmation', function () {
    $admin = settingsTestUser('admin');
    $customer = settingsTestUser('customer');
    $existingNames = array_map('basename', glob(storage_path('app/private/mealmate-backups/backup_*.json')) ?: []);

    try {
        $this->actingAs($customer)->postJson('/admin/settings/backups')->assertForbidden();

        $response = $this->actingAs($admin)->postJson('/admin/settings/backups')->assertCreated();
        $name = $response->json('backup.name');
        $path = storage_path('app/private/mealmate-backups/'.$name);
        expect(is_file($path))->toBeTrue()
            ->and(str_starts_with($path, public_path()))->toBeFalse();

        $contents = file_get_contents($path);
        expect($contents)->toContain($customer->email)->not->toContain('DB_PASSWORD');
        $this->actingAs($admin)->getJson("/admin/settings/backups/{$name}/download")->assertOk();

        $customer->update(['name' => 'Changed After Backup']);
        $this->actingAs($admin)->postJson('/admin/settings/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('snapshot.json', $contents),
            'confirmation' => 'yes',
        ])->assertUnprocessable();

        $upload = UploadedFile::fake()->createWithContent('backup.json', $contents);
        $this->actingAs($admin)->postJson('/admin/settings/backups/restore', [
            'backup_file' => $upload,
            'confirmation' => 'RESTORE',
        ])->assertOk();

        expect($customer->fresh()->name)->not->toBe('Changed After Backup');
    } finally {
        foreach (glob(storage_path('app/private/mealmate-backups/backup_*.json')) ?: [] as $file) {
            if (! in_array(basename($file), $existingNames, true)) {
                @unlink($file);
            }
        }
    }
});
