<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organizer_id' => User::factory()->organizer(),
            'title' => fake()->randomElement([
                'Intro to Web Development Workshop', 'Laravel Study Group', 'Career Fair Prep Talk',
                'Cultural Night Showcase', 'Campus Fun Run', 'Photography Walk', 'Hackathon Kick-off',
                'Debate Club Finals', 'Mental Health Awareness Talk', 'Futsal Friendly Match',
                'Open Source Contribution Day', 'Public Speaking Clinic', 'UI Design Critique Session',
            ]),
            'description' => fake()->randomElement([
                'A relaxed session open to all students. No experience needed.',
                'Bring your laptop and a friend. Snacks provided.',
                'Hosted by student volunteers with guest speakers from industry.',
                'Meet new people and learn something practical in two hours.',
            ]),
            'category' => fake()->randomElement(Event::CATEGORIES),
            'starts_at' => fake()->dateTimeBetween('+1 week', '+3 months'),
            'venue' => fake()->randomElement(['Lab 3', 'Engineering Hall', 'Main Auditorium', 'Library Room 2', 'Sports Complex']),
            'capacity' => fake()->numberBetween(5, 60),
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }
}
