<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use App\Support\SystemSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    // Get reservations based on the logged-in user's role.
    public function index()
    {
        $user = Auth::user();

        $query = Reservation::with([
            'customer:id,name,email,is_active',
            'provider:id,name,email',
            'meal:id,name'
        ]);

        if ($user->role === 'customer') {
            $query->where('customer_id', $user->id);
        } elseif ($user->role === 'provider') {
            $query->where('provider_id', $user->id);
        } elseif ($user->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        return response()->json([
            'reservations' => $query->latest()->get()
        ]);
    }

    // Save a student's reservation to MySQL.
    public function store(Request $request)
    {
        if (Auth::user()->role !== 'customer') {
            return response()->json([
                'message' => 'Only students can make reservations.'
            ], 403);
        }

        $options = SystemSettings::reservationOptions();
        $timezone = SystemSettings::get('application_timezone');
        $minimumDate = CarbonImmutable::now($timezone)->toDateString();
        $maximumDate = CarbonImmutable::now($timezone)->addDays($options['max_advance_booking_days'])->toDateString();
        $availableTimes = [];

        for ($minutes = $this->timeToMinutes($options['reservation_start_time']); $minutes <= $this->timeToMinutes($options['reservation_end_time']); $minutes += 30) {
            $availableTimes[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        $validated = $request->validate([
            'meal_id' => ['required', 'exists:meals,id'],
            'quantity' => ['required', 'integer', 'min:'.$options['min_reservation_quantity'], 'max:'.$options['max_reservation_quantity']],
            'reservation_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$minimumDate, 'before_or_equal:'.$maximumDate],
            'reservation_time' => ['required', 'date_format:H:i', 'in:'.implode(',', $availableTimes)],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $reservation = DB::transaction(function () use ($validated) {
            $customer = User::whereKey(Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($customer->role !== 'customer' || !$customer->is_active) {
                abort(403, 'Only active customers can make reservations.');
            }

            $meal = Meal::whereKey($validated['meal_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$meal->available || $meal->stock < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'meal_id' => ['This meal is unavailable or has insufficient stock.']
                ]);
            }

            $duplicate = Reservation::where('customer_id', Auth::id())
                ->where('meal_id', $meal->id)
                ->where('reservation_date', $validated['reservation_date'])
                ->where('reservation_time', $validated['reservation_time'])
                ->whereNotIn('status', ['Declined', 'Cancelled'])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'meal_id' => ['You already reserved this meal for that date and time.']
                ]);
            }

            $reservation = Reservation::create([
                'customer_id' => Auth::id(),
                'provider_id' => $meal->provider_id,
                'meal_id' => $meal->id,
                'meal_name' => $meal->name,
                'price' => $meal->price,
                'quantity' => $validated['quantity'],
                'student_name' => Auth::user()->name,
                'student_email' => Auth::user()->email,
                'reservation_date' => $validated['reservation_date'],
                'reservation_time' => $validated['reservation_time'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'Pending',
            ]);

            $meal->stock -= $validated['quantity'];
            $meal->save();

            return $reservation;
        });

        return response()->json([
            'message' => 'Reservation submitted successfully!',
            'reservation' => $reservation
        ], 201);
    }

    // Update reservation status (provider or admin).
    public function updateStatus(Request $request, Reservation $reservation)
    {
        $user = Auth::user();

        if (
            $user->role !== 'admin' &&
            !($user->role === 'provider' && $reservation->provider_id == $user->id)
        ) {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Confirmed,Ready,Completed,Declined'],
        ]);

        DB::transaction(function () use ($reservation, $validated) {
            $lockedReservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransitions = SystemSettings::reservationOptions()['status_transitions'];

            if (!in_array($validated['status'], $allowedTransitions[$lockedReservation->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => ['This reservation status transition is not allowed.']
                ]);
            }

            if (
                $validated['status'] === 'Declined' &&
                $lockedReservation->meal_id
            ) {
                $meal = Meal::whereKey($lockedReservation->meal_id)
                    ->lockForUpdate()
                    ->first();

                if ($meal) {
                    $meal->stock += $lockedReservation->quantity;
                    $meal->save();
                }
            }

            $lockedReservation->status = $validated['status'];
            $lockedReservation->save();
        });

        return response()->json([
            'message' => 'Reservation status updated successfully!'
        ]);
    }

    // Allow a student to cancel their pending reservation.
    public function cancel(Reservation $reservation)
    {
        if (
            Auth::user()->role !== 'customer' ||
            $reservation->customer_id != Auth::id()
        ) {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        DB::transaction(function () use ($reservation) {
            $lockedReservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $options = SystemSettings::reservationOptions();

            if (! in_array($lockedReservation->status, $options['cancellation_statuses'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['This reservation status cannot be cancelled.']
                ]);
            }

            $timezone = SystemSettings::get('application_timezone');
            $scheduledAt = CarbonImmutable::createFromFormat(
                'Y-m-d H:i',
                $lockedReservation->reservation_date->format('Y-m-d').' '.substr((string) $lockedReservation->reservation_time, 0, 5),
                $timezone,
            );

            if ($scheduledAt->lessThanOrEqualTo(CarbonImmutable::now($timezone)->addHours($options['cancellation_cutoff_hours']))) {
                throw ValidationException::withMessages([
                    'status' => ['The cancellation cutoff for this reservation has passed.'],
                ]);
            }

            if ($lockedReservation->meal_id) {
                $meal = Meal::whereKey($lockedReservation->meal_id)
                    ->lockForUpdate()
                    ->first();

                if ($meal) {
                    $meal->stock += $lockedReservation->quantity;
                    $meal->save();
                }
            }

            $lockedReservation->status = 'Cancelled';
            $lockedReservation->save();
        });

        return response()->json([
            'message' => 'Reservation cancelled successfully!'
        ]);
    }

    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
