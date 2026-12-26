<?php

namespace App\Support;

class EventCatalog
{
    public static function all(): array
    {
        return [
            1 => ['id' => 1, 'title' => 'Intro to Web Development Workshop', 'description' => 'A two-hour hands-on session on HTML basics.', 'starts_at' => '2027-01-12 10:00', 'venue' => 'Lab 3', 'capacity' => 30],
            2 => ['id' => 2, 'title' => 'Robotics Club Open Day', 'description' => 'Meet the team and try driving the line-following robots.', 'starts_at' => '2027-01-15 14:00', 'venue' => 'Engineering Hall', 'capacity' => 50],
            3 => ['id' => 3, 'title' => 'Cultural Night Showcase', 'description' => 'Food, music and performances from student societies.', 'starts_at' => '2027-01-20 19:00', 'venue' => 'Main Auditorium', 'capacity' => 200],
        ];
    }

    public static function find(int $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    public static function ids(): array
    {
        return array_keys(self::all());
    }
}
