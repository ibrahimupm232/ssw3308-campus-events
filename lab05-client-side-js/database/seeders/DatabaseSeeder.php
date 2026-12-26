<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $events = collect()
            ->merge(Event::factory()->count(8)->create())
            ->merge(Event::factory()->count(2)->draft()->create())
            ->merge(Event::factory()->count(2)->cancelled()->create());

        $events->push(Event::factory()->create(['title' => 'Robotics Club Open Day', 'capacity' => 3, 'category' => 'club']));

        foreach ($events->where('status', 'published') as $event) {
            $count = $event->title === 'Robotics Club Open Day'
                ? $event->capacity
                : fake()->numberBetween(0, (int) floor($event->capacity / 2));

            Registration::factory()->count($count)->create(['event_id' => $event->id]);
        }
    }
}
