<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MealController extends Controller
{
    // Create a food listing for the authenticated provider.
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'provider') {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:Breakfast,Lunch,Dinner,Snacks,Drinks'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $meal = Meal::create([
            ...$validated,
            'provider_id' => $user->id,
            'available' => true,
        ])->load('provider:id,name');

        return response()->json([
            'message' => 'Meal listed successfully.',
            'meal' => $meal,
        ], 201);
    }

    // Get meals from MySQL.
    public function index()
    {
        $user = Auth::user();

        $query = Meal::with('provider:id,name');

        if ($user->role === 'provider') {
            $query->where('provider_id', $user->id);
        } elseif ($user->role === 'customer' || $user->role === 'admin') {
            // Customers and admins can see all meals.
        } else {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        return response()->json([
            'meals' => $query->orderBy('id')->get()
        ]);
    }

    // Delete a provider's meal only when no active reservations depend on it.
    public function destroy(Meal $meal)
    {
        $user = Auth::user();

        if ($user->role !== 'provider' || (int) $meal->provider_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 403);
        }

        DB::transaction(function () use ($meal) {
            $lockedMeal = Meal::whereKey($meal->id)->lockForUpdate()->firstOrFail();

            if ($lockedMeal->reservations()->whereIn('status', ['Pending', 'Confirmed', 'Ready'])->exists()) {
                throw ValidationException::withMessages([
                    'meal' => ['This meal cannot be deleted while active reservations depend on it.']
                ]);
            }

            // Historical reservations are retained; their nullable meal_id is set to null by the FK.
            $lockedMeal->delete();
        }, 3);

        return response()->json([
            'message' => 'Meal deleted successfully.'
        ]);
    }
}
