
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('provider_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('meal_id')
                ->nullable()
                ->constrained('meals')
                ->nullOnDelete();

            // Preserve original meal details
            $table->string('meal_name');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('quantity');

            // Preserve student information
            $table->string('student_name');
            $table->string('student_email');

            $table->date('reservation_date');
            $table->time('reservation_time');
            $table->text('notes')->nullable();

            $table->string('status')->default('Pending');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
