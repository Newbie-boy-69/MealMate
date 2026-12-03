<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\Reservation;
use App\Models\User;
use App\Support\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $settings = SystemSettings::all();
        $passwordRule = Password::min((int) $settings['password_min_length']);

        if ($settings['password_require_mixed_case']) {
            $passwordRule->mixedCase();
        }

        if ($settings['password_require_numbers']) {
            $passwordRule->numbers();
        }

        if ($settings['password_require_symbols']) {
            $passwordRule->symbols();
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', $passwordRule],
            'role' => 'required|in:customer,provider',
        ]);

        $user = new User();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = $validated['password'];
        $user->role = $validated['role'];
        $user->is_active = true;
        $user->provider_authorization_status = $validated['role'] === 'provider' ? 'Pending' : null;

        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => $user->role === 'provider'
                ? 'Account created successfully! Your Provider account is waiting for Admin authorization.'
                : 'Registration successful!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'provider_authorization_status' => $user->provider_authorization_status,
            ],
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials['is_active'] = true;

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['Incorrect email or password, or account is inactive.'],
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        return response()->json([
            'message' => 'Login successful!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'provider_authorization_status' => $user->provider_authorization_status,
            ],
        ]);
    }

    // Retrieve the currently logged-in user
    public function currentUser()
    {
        $user = Auth::user();

        if (!$user || !$user->is_active) {
            Auth::logout();

            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'provider_authorization_status' => $user->provider_authorization_status,
            ],
        ]);
    }

    // Retrieve users from MySQL for the Admin dashboard
    public function adminUsers()
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 403);
        }

        $users = User::select(
            'id',
            'name',
            'email',
            'role',
            'is_active',
            'provider_authorization_status'
        )->orderBy('name')->get();

        return response()->json([
            'users' => $users,
        ]);
    }

    // Activate or deactivate a user
    public function updateUserStatus(Request $request, User $user)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 403);
        }

        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        if (Auth::id() === $user->id && !$validated['is_active']) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 403);
        }

        $user = DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role === 'customer' && !$validated['is_active']) {
                $this->cancelActiveCustomerReservations($lockedUser);
            }

            $lockedUser->is_active = $validated['is_active'];
            $lockedUser->save();

            return $lockedUser;
        }, 3);

        return response()->json([
            'message' => 'User status updated successfully!',
            'user' => $user,
        ]);
    }

    // Approve or reject a Provider application without changing account activity.
    public function updateProviderAuthorization(Request $request, User $user)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 403);
        }

        $validated = $request->validate([
            'provider_authorization_status' => ['required', 'in:Approved,Rejected'],
        ]);

        $updatedUser = DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role !== 'provider') {
                throw ValidationException::withMessages([
                    'user' => ['Only Provider accounts can receive Provider authorization.'],
                ]);
            }

            $lockedUser->provider_authorization_status = $validated['provider_authorization_status'];
            $lockedUser->save();

            return $lockedUser;
        }, 3);

        return response()->json([
            'message' => 'Provider authorization updated successfully.',
            'user' => $updatedUser,
        ]);
    }

    // Delete a user
    public function deleteUser(User $user)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (Auth::id() === $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        DB::transaction(function () use ($user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->role === 'customer') {
                $this->cancelActiveCustomerReservations($lockedUser);
            }

            $lockedUser->delete();
        }, 3);

        return response()->json([
            'message' => 'User deleted successfully!',
        ]);
    }

    /**
     * Cancel in-flight reservations and release their reserved meal stock once.
     */
    private function cancelActiveCustomerReservations(User $customer): void
    {
        $reservations = Reservation::where('customer_id', $customer->id)
            ->whereIn('status', ['Pending', 'Confirmed', 'Ready'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $stockToRestore = [];

        foreach ($reservations as $reservation) {
            $reservation->status = 'Cancelled';
            $reservation->save();

            if ($reservation->meal_id !== null) {
                $mealId = (int) $reservation->meal_id;
                $stockToRestore[$mealId] = ($stockToRestore[$mealId] ?? 0) + (int) $reservation->quantity;
            }
        }

        ksort($stockToRestore, SORT_NUMERIC);

        foreach ($stockToRestore as $mealId => $quantity) {
            $meal = Meal::whereKey($mealId)->lockForUpdate()->first();

            if ($meal) {
                $meal->increment('stock', $quantity);
            }
        }
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logged out successfully!',
        ]);
    }
}
