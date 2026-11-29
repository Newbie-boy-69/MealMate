<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Meal;
use App\Models\Reservation;

class MealReservationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // Verify the actual MySQL accounts
            $provider = User::where('id', 4)
                ->where('email', 'canteen@mealmate.test')
                ->where('role', 'provider')
                ->firstOrFail();

            $student = User::where('id', 3)
                ->where('email', 'juan@mealmate.test')
                ->where('role', 'customer')
                ->firstOrFail();

            // Original backup food listings
            $foods = [
                [
                    'id' => 'xr8md1m',
                    'name' => 'Chicken Adobo Rice',
                    'category' => 'Lunch',
                    'description' => 'Braised chicken in soy-vinegar sauce with steamed rice.',
                    'price' => 75,
                    'stock' => 20,
                    'available' => true,
                ],
                [
                    'id' => 'nqkkvx1',
                    'name' => 'Tapsilog',
                    'category' => 'Breakfast',
                    'description' => 'Beef tapa, garlic rice and fried egg.',
                    'price' => 70,
                    'stock' => 15,
                    'available' => true,
                ],
                [
                    'id' => 'wp1w3ni',
                    'name' => 'Pancit Canton',
                    'category' => 'Lunch',
                    'description' => 'Stir-fried noodles with vegetables and pork.',
                    'price' => 60,
                    'stock' => 12,
                    'available' => true,
                ],
                [
                    'id' => 'dx664mf',
                    'name' => 'Sinigang na Baboy',
                    'category' => 'Dinner',
                    'description' => 'Pork in sour tamarind broth with vegetables.',
                    'price' => 90,
                    'stock' => 10,
                    'available' => true,
                ],
                [
                    'id' => 'q7y8vvi',
                    'name' => 'Banana Cue (3pcs)',
                    'category' => 'Snacks',
                    'description' => 'Caramelized fried saba bananas.',
                    'price' => 25,
                    'stock' => 30,
                    'available' => true,
                ],
                [
                    'id' => '2dvg1uk',
                    'name' => 'Iced Tea',
                    'category' => 'Drinks',
                    'description' => 'Freshly brewed, lightly sweetened.',
                    'price' => 20,
                    'stock' => 40,
                    'available' => true,
                ],
                [
                    'id' => 'sb7l9r5',
                    'name' => 'Longsilog',
                    'category' => 'Breakfast',
                    'description' => 'Sweet native sausage, garlic rice and egg.',
                    'price' => 65,
                    'stock' => 0,
                    'available' => true,
                ],
                [
                    'id' => 'd2puemc',
                    'name' => 'Fried Chicken Meal',
                    'category' => 'Dinner',
                    'description' => 'Crispy chicken, rice and gravy.',
                    'price' => 85,
                    'stock' => 18,
                    'available' => true,
                ],
            ];

            // Map original backup IDs to new MySQL meal IDs
            $mealIds = [];

            foreach ($foods as $food) {
                $originalId = $food['id'];

                unset($food['id']);

                $meal = Meal::firstOrCreate(
                    [
                        'provider_id' => $provider->id,
                        'name' => $food['name'],
                    ],
                    $food
                );

                $mealIds[$originalId] = $meal->id;
            }

            // Import the original reservation
            $originalMealId = 'xr8md1m';

            Reservation::firstOrCreate(
                [
                    'customer_id' => $student->id,
                    'provider_id' => $provider->id,
                    'meal_id' => $mealIds[$originalMealId],
                    'reservation_date' => '2026-11-07',
                    'reservation_time' => '12:00',
                ],
                [
                    'meal_name' => 'Chicken Adobo Rice',
                    'price' => 75,
                    'quantity' => 1,
                    'student_name' => 'Juan Dela Cruz',
                    'student_email' => 'juan@mealmate.test',
                    'notes' => '',
                    'status' => 'Pending',
                ]
            );
        });

        $this->command->info('Meal and reservation import completed!');
    }
}
