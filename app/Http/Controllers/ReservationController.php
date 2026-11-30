<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\Reservation;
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
            'customer:id,name,email',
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

        $validated = $request->validate([
            'meal_id' => ['required', 'exists:meals,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reservation_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reservation_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $reservation = DB::transaction(function () use ($validated) {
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

            $allowedTransitions = [
                'Pending' => ['Confirmed', 'Declined'],
                'Confirmed' => ['Ready'],
                'Ready' => ['Completed'],
            ];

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

            if ($lockedReservation->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'status' => ['Only pending reservations can be cancelled.']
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
}
