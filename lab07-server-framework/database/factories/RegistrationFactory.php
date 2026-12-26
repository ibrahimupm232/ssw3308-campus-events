<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        $user = User::factory()->create();

        return [
            'event_id' => Event::factory(),
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'attendance_mode' => fake()->randomElement(['in_person', 'online']),
        ];
    }
}
