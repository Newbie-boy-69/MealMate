<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSettings
{
    public static function defaults(): array
    {
        return [
            'system_name' => 'MealMate',
            'system_description' => 'Meal planning and food reservation for the campus community.',
            'application_timezone' => 'Asia/Manila',
            'support_email' => '',
            'system_logo_url' => '',
            'max_advance_booking_days' => 30,
            'cancellation_rule' => 'pending_only',
            'cancellation_cutoff_hours' => 0,
            'reservation_start_time' => '07:00',
            'reservation_end_time' => '20:30',
            'min_reservation_quantity' => 1,
            'max_reservation_quantity' => 20,
            'reservation_workflow' => 'standard',
            'notify_provider_applications' => true,
            'notify_new_reservations' => true,
            'notify_reservation_cancellations' => true,
            'notify_account_deactivation' => true,
            'session_timeout_minutes' => min(120, (int) config('session.lifetime', 120)),
            'password_min_length' => 8,
            'password_require_mixed_case' => true,
            'password_require_numbers' => true,
            'password_require_symbols' => false,
        ];
    }

    public static function all(): array
    {
        $settings = self::defaults();

        if (! Schema::hasTable('system_settings')) {
            return $settings;
        }

        foreach (DB::table('system_settings')->get(['key', 'value']) as $row) {
            $value = json_decode($row->value, true);

            if (json_last_error() === JSON_ERROR_NONE && array_key_exists($row->key, $settings)) {
                $settings[$row->key] = $value;
            }
        }

        return $settings;
    }

    public static function get(string $key): mixed
    {
        $defaults = self::defaults();

        return self::all()[$key] ?? $defaults[$key] ?? null;
    }

    public static function save(array $values): array
    {
        $now = now();

        foreach ($values as $key => $value) {
            DB::table('system_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value, JSON_THROW_ON_ERROR), 'updated_at' => $now, 'created_at' => $now],
            );
        }

        return self::all();
    }

    public static function reservationOptions(): array
    {
        $settings = self::all();
        $transitions = $settings['reservation_workflow'] === 'confirmation_only'
            ? ['Pending' => ['Confirmed', 'Declined'], 'Confirmed' => [], 'Ready' => []]
            : ['Pending' => ['Confirmed', 'Declined'], 'Confirmed' => ['Ready'], 'Ready' => ['Completed']];

        return [
            'max_advance_booking_days' => (int) $settings['max_advance_booking_days'],
            'cancellation_rule' => $settings['cancellation_rule'],
            'cancellation_cutoff_hours' => (int) $settings['cancellation_cutoff_hours'],
            'cancellation_statuses' => $settings['cancellation_rule'] === 'pending_confirmed'
                ? ['Pending', 'Confirmed'] : ['Pending'],
            'reservation_start_time' => $settings['reservation_start_time'],
            'reservation_end_time' => $settings['reservation_end_time'],
            'min_reservation_quantity' => (int) $settings['min_reservation_quantity'],
            'max_reservation_quantity' => (int) $settings['max_reservation_quantity'],
            'status_transitions' => $transitions,
        ];
    }
}
