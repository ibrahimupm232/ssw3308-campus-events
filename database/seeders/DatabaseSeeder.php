<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $organizerA = User::factory()->organizer()->create(['name' => 'Organizer Aisha', 'email' => 'organizer.a@example.test']);
        $organizerB = User::factory()->organizer()->create(['name' => 'Organizer Ben', 'email' => 'organizer.b@example.test']);
        User::factory()->create(['name' => 'Student Chen', 'email' => 'student.a@example.test']);
        User::factory()->create(['name' => 'Student Dina', 'email' => 'student.b@example.test']);

        $events = collect()
            ->merge(Event::factory()->count(5)->for($organizerA, 'organizer')->create())
            ->merge(Event::factory()->count(3)->for($organizerB, 'organizer')->create())
            ->merge(Event::factory()->count(2)->draft()->for($organizerA, 'organizer')->create())
            ->merge(Event::factory()->count(2)->cancelled()->for($organizerB, 'organizer')->create());

        $events->push(Event::factory()->for($organizerB, 'organizer')->create([
            'title' => 'Robotics Club Open Day', 'capacity' => 3, 'category' => 'club',
        ]));

        foreach ($events->where('status', 'published') as $event) {
            $count = $event->title === 'Robotics Club Open Day'
                ? $event->capacity
                : fake()->numberBetween(0, (int) floor($event->capacity / 3));

            Registration::factory()->count($count)->create(['event_id' => $event->id]);
        }
    }
}
