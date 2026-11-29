<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MealController extends Controller
{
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
}
